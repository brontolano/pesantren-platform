<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Menghitung akun login yang aktif pada lima menit terakhir.
 *
 * Session guest tidak dihitung. Scan tenant dilakukan satu per satu dalam
 * konteks tenancy lalu selalu diakhiri kembali agar query pusat berikutnya
 * tidak berjalan pada database tenant.
 */
final class PlatformOnlineAccountsCollector
{
    public const WINDOW_SECONDS = 300;

    /** @return array<string, mixed> */
    public function capture(?Carbon $now = null): array
    {
        $measuredAt = $now ?? now();
        $unknown = static fn (string $detail): array => [
            'status' => 'unknown',
            'detail' => $detail,
            'value' => null,
            'unit' => 'akun',
            'source' => 'session telemetry',
            'measured_at' => $measuredAt,
            'metadata' => ['window_seconds' => self::WINDOW_SECONDS],
        ];

        if ((string) config('session.driver') !== 'database') {
            return $unknown('Session driver bukan database; telemetry akun online belum tersedia.');
        }

        if (function_exists('tenancy') && tenancy()->initialized) {
            return $unknown('Collector akun online hanya berjalan dari konteks pusat.');
        }

        $table = (string) config('session.table', 'sessions');
        $cutoff = $measuredAt->timestamp - self::WINDOW_SECONDS;
        $centralConnection = (string) config('tenancy.database.central_connection', config('database.default'));

        try {
            $centralCount = $this->countSessions($centralConnection, $table, $cutoff);
        } catch (Throwable) {
            return $unknown('Tabel sesi pusat belum tersedia atau tidak dapat dibaca.');
        }

        $tenantIds = [];
        try {
            $tenantIds = Tenant::query()
                ->where('is_active', true)
                ->pluck('id')
                ->map(static fn ($id): string => (string) $id)
                ->all();
        } catch (Throwable) {
            return [
                'status' => 'warning',
                'detail' => "{$centralCount} akun pusat aktif; daftar tenant tidak dapat dipindai.",
                'value' => $centralCount,
                'unit' => 'akun',
                'source' => 'central sessions',
                'measured_at' => $measuredAt,
                'metadata' => ['window_seconds' => self::WINDOW_SECONDS, 'tenant_scan_complete' => false],
            ];
        }

        $tenantCount = 0;
        $unavailable = 0;
        foreach ($tenantIds as $tenantId) {
            $tenant = null;
            try {
                $tenant = Tenant::query()->find($tenantId);
                if ($tenant === null || ! function_exists('tenancy')) {
                    $unavailable++;
                    continue;
                }

                if (! $this->tenantDatabaseExists($tenant)) {
                    $unavailable++;
                    continue;
                }

                tenancy()->initialize($tenant);
                $tenantCount += $this->countSessions('tenant', $table, $cutoff);
            } catch (Throwable) {
                $unavailable++;
            } finally {
                if (function_exists('tenancy') && tenancy()->initialized) {
                    tenancy()->end();
                }
            }
        }

        $total = $centralCount + $tenantCount;
        $detail = $unavailable > 0
            ? "{$total} akun aktif terukur; {$unavailable} tenant tidak dapat dipindai."
            : "{$total} akun aktif dalam 5 menit terakhir.";

        return [
            'status' => $unavailable > 0 ? 'warning' : 'ok',
            'detail' => $detail,
            'value' => $total,
            'unit' => 'akun',
            'source' => 'database sessions',
            'measured_at' => $measuredAt,
            'metadata' => [
                'window_seconds' => self::WINDOW_SECONDS,
                'central_count' => $centralCount,
                'tenant_count' => $tenantCount,
                'tenant_scanned' => count($tenantIds) - $unavailable,
                'tenant_unavailable' => $unavailable,
                'tenant_scan_complete' => $unavailable === 0,
            ],
        ];
    }

    private function tenantDatabaseExists(Tenant $tenant): bool
    {
        try {
            $database = $tenant->database();

            return $database->manager()->databaseExists((string) $database->getName());
        } catch (Throwable) {
            return false;
        }
    }

    private function countSessions(string $connection, string $table, int $cutoff): int
    {
        if (! Schema::connection($connection)->hasTable($table)) {
            throw new \RuntimeException("Tabel sesi {$table} belum tersedia pada koneksi {$connection}.");
        }

        return (int) DB::connection($connection)
            ->table($table)
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', $cutoff)
            ->distinct()
            ->count('user_id');
    }
}
