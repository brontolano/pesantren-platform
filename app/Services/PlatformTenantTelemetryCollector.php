<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Mengambil metrik yang hanya dapat dibaca dari database tenant.
 *
 * Collector ini dipanggil oleh scheduler, bukan oleh request dashboard. Setiap
 * tenant diinisialisasi satu per satu dan selalu diakhiri kembali agar data
 * tenant tidak bocor ke query berikutnya.
 */
final class PlatformTenantTelemetryCollector
{
    private const BYTES_PER_GB = 1073741824;

    /** @return array<string, array<string, mixed>> */
    public function capture(): array
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        if (! (bool) config('platform.metrics.tenant_telemetry_enabled', true)) {
            return [
                'storage_per_tenant' => $this->emptyReading(
                    'Telemetry tenant dinonaktifkan oleh konfigurasi.',
                    'GB',
                    'tenant telemetry',
                ),
                'tokens_per_tenant' => $this->emptyReading(
                    'Telemetry tenant dinonaktifkan oleh konfigurasi.',
                    'token',
                    'tenant telemetry',
                ),
            ];
        }

        $tenants = Tenant::query()
            ->orderBy('name')
            ->get(['id', 'name', 'status', 'is_active']);

        $storage = $this->emptyReading(
            'Belum ada data storage lintas tenant.',
            'GB',
            'tenant storage telemetry',
        );
        $tokens = $this->emptyReading(
            'Belum ada data token AI lintas tenant.',
            'token',
            'tenant AI usage telemetry',
        );

        if ($tenants->isEmpty()) {
            $storage = $this->reading(0, 'GB', 'tenant storage telemetry', 'Belum ada mitra untuk diukur.', [
                'tenants' => [],
                'scanned_count' => 0,
                'unavailable_count' => 0,
            ]);
            $tokens = $this->reading(0, 'token', 'tenant AI usage telemetry', 'Belum ada mitra untuk diukur.', [
                'tenants' => [],
                'scanned_count' => 0,
                'unavailable_count' => 0,
                'period' => $this->tokenPeriod(),
            ]);

            return [
                'storage_per_tenant' => $storage,
                'tokens_per_tenant' => $tokens,
            ];
        }

        $storageRows = [];
        $tokenRows = [];
        $storageUnavailable = 0;
        $tokenUnavailable = 0;

        foreach ($tenants as $tenant) {
            $storageRow = [
                'tenant_id' => (string) $tenant->getKey(),
                'tenant_name' => (string) $tenant->name,
                'tenant_status' => (string) ($tenant->status ?: ($tenant->is_active ? 'active' : 'inactive')),
                'status' => 'unknown',
                'detail' => 'Database tenant belum dapat diukur.',
            ];
            $tokenRow = [
                'tenant_id' => (string) $tenant->getKey(),
                'tenant_name' => (string) $tenant->name,
                'tenant_status' => (string) ($tenant->status ?: ($tenant->is_active ? 'active' : 'inactive')),
                'status' => 'unknown',
                'detail' => 'Database tenant belum dapat diukur.',
                'central_tokens' => 0,
                'independent_tokens' => 0,
                'ai_source' => 'unknown',
            ];

            if (! $this->tenantDatabaseExists($tenant)) {
                $storageUnavailable++;
                $tokenUnavailable++;
                $storageRow['detail'] = 'Database tenant belum tersedia.';
                $tokenRow['detail'] = 'Database tenant belum tersedia.';
                $storageRows[] = $storageRow;
                $tokenRows[] = $tokenRow;
                continue;
            }

            try {
                tenancy()->initialize($tenant);

                [$storageRow, $storageOk] = $this->captureStorageRow($tenant, $storageRow);
                [$tokenRow, $tokenOk] = $this->captureTokenRow($tenant, $tokenRow);
                $storageUnavailable += $storageOk ? 0 : 1;
                $tokenUnavailable += $tokenOk ? 0 : 1;
            } catch (Throwable $e) {
                $storageUnavailable++;
                $tokenUnavailable++;
                $storageRow['detail'] = 'Database tenant gagal dihubungi.';
                $tokenRow['detail'] = 'Database tenant gagal dihubungi.';
            } finally {
                if (function_exists('tenancy') && tenancy()->initialized) {
                    tenancy()->end();
                }
            }

            $storageRows[] = $storageRow;
            $tokenRows[] = $tokenRow;
        }

        $storageKnown = collect($storageRows)->where('status', 'ok');
        $tokenKnown = collect($tokenRows)->where('status', 'ok');

        $storage = $this->aggregateReading(
            $storageKnown->sum('footprint_bytes'),
            'GB',
            $storageRows,
            $storageUnavailable,
            'storage',
        );
        $tokens = $this->aggregateReading(
            $tokenKnown->sum('total_tokens'),
            'token',
            $tokenRows,
            $tokenUnavailable,
            'token AI',
            [
                'period' => $this->tokenPeriod(),
                'central_tokens' => (int) $tokenKnown->sum('central_tokens'),
                'independent_tokens' => (int) $tokenKnown->sum('independent_tokens'),
                'unclassified_tokens' => (int) $tokenKnown->sum('unclassified_tokens'),
            ],
        );
        $tokens['detail'] = 'AI pusat '.number_format((int) ($tokens['metadata']['central_tokens'] ?? 0), 0, ',', '.')
            .' token; AI mandiri '.number_format((int) ($tokens['metadata']['independent_tokens'] ?? 0), 0, ',', '.')
            .' token pada bulan berjalan, dihitung dari sumber runtime setiap event.';

        if (($tokens['metadata']['unclassified_tokens'] ?? 0) > 0) {
            $tokens['detail'] .= ' '.number_format((int) $tokens['metadata']['unclassified_tokens'], 0, ',', '.')
                .' token lama belum terklasifikasi.';
        }

        return [
            'storage_per_tenant' => $storage,
            'tokens_per_tenant' => $tokens,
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

    /** @param array<string, mixed> $fallback @return array{0:array<string,mixed>,1:bool} */
    private function captureStorageRow(Tenant $tenant, array $fallback): array
    {
        $quota = app(StorageQuotaService::class);
        $breakdown = $quota->telemetryBreakdown();
        try {
            $quotaGb = $quota->quotaGb((string) $tenant->getKey());
        } catch (Throwable) {
            $quotaGb = null;
        }

        $quotaBytes = $quotaGb !== null && $quotaGb > 0 ? $quotaGb * self::BYTES_PER_GB : null;
        $quotaUsedBytes = $breakdown['media_bytes'];
        $missing = [];
        foreach ([
            'media_bytes' => 'pemakaian media',
            'disk_bytes' => 'disk',
            'db_bytes' => 'database',
        ] as $key => $label) {
            if ($breakdown[$key] === null) {
                $missing[] = $label;
            }
        }
        if ($quotaGb === null || $quotaGb <= 0) {
            $missing[] = 'kuota tenant';
        }

        $footprint = $breakdown['footprint_bytes'];
        $detail = [];
        if ($footprint !== null) {
            $detail[] = 'Footprint '.StorageQuotaService::humanBytes($footprint);
        }
        if ($quotaUsedBytes !== null && $quotaGb !== null && $quotaGb > 0) {
            $detail[] = 'kuota terpakai '.round($quotaUsedBytes / self::BYTES_PER_GB, 2).' GB';
        }
        if ($missing !== []) {
            $detail[] = 'Belum dapat mengukur '.implode(', ', $missing);
        }
        $complete = $missing === [];

        return [[
            ...$fallback,
            'status' => $complete ? 'ok' : 'warning',
            'media_bytes' => $breakdown['media_bytes'],
            'disk_bytes' => $breakdown['disk_bytes'],
            'db_bytes' => $breakdown['db_bytes'],
            'footprint_bytes' => $footprint,
            'quota_gb' => $quotaGb,
            'quota_used_bytes' => $quotaUsedBytes,
            'quota_percent' => $quotaBytes !== null && $quotaUsedBytes !== null && $quotaBytes > 0
                ? min(100, round($quotaUsedBytes / $quotaBytes * 100, 1))
                : null,
            'detail' => implode('; ', $detail).'.',
        ], $complete];
    }

    /** @param array<string, mixed> $fallback @return array{0:array<string,mixed>,1:bool} */
    private function captureTokenRow(Tenant $tenant, array $fallback): array
    {
        if (! Schema::hasTable('ai_usage_event') || ! Schema::hasColumn('ai_usage_event', 'runtime_scope')) {
            return [$fallback, false];
        }

        $period = $this->tokenPeriod();
        $summary = DB::table('ai_usage_event')
            ->whereBetween('created_at', [$period['start'], $period['end']])
            ->selectRaw('COUNT(*) AS requests')
            ->selectRaw('COALESCE(SUM(token_masuk), 0) AS input_tokens')
            ->selectRaw('COALESCE(SUM(token_keluar), 0) AS output_tokens')
            ->selectRaw("COALESCE(SUM(CASE WHEN runtime_scope IN ('central', 'tenant_central') THEN COALESCE(token_masuk, 0) + COALESCE(token_keluar, 0) ELSE 0 END), 0) AS central_tokens")
            ->selectRaw("COALESCE(SUM(CASE WHEN runtime_scope = 'tenant_independent' THEN COALESCE(token_masuk, 0) + COALESCE(token_keluar, 0) ELSE 0 END), 0) AS independent_tokens")
            ->selectRaw("COALESCE(SUM(CASE WHEN runtime_scope IS NULL OR runtime_scope NOT IN ('central', 'tenant_central', 'tenant_independent') THEN COALESCE(token_masuk, 0) + COALESCE(token_keluar, 0) ELSE 0 END), 0) AS unclassified_tokens")
            ->first();
        $input = (int) ($summary->input_tokens ?? 0);
        $output = (int) ($summary->output_tokens ?? 0);
        $total = $input + $output;
        $central = (int) ($summary->central_tokens ?? 0);
        $independent = (int) ($summary->independent_tokens ?? 0);
        $unclassified = (int) ($summary->unclassified_tokens ?? 0);
        $source = match (true) {
            $central > 0 && $independent > 0 => 'campuran',
            $independent > 0 => 'mandiri',
            $central > 0 => 'pusat',
            $unclassified > 0 => 'belum_terklasifikasi',
            default => 'tidak_ada_penggunaan',
        };

        return [[
            ...$fallback,
            'status' => 'ok',
            'requests' => (int) ($summary->requests ?? 0),
            'input_tokens' => $input,
            'output_tokens' => $output,
            'total_tokens' => $total,
            'central_tokens' => $central,
            'independent_tokens' => $independent,
            'unclassified_tokens' => $unclassified,
            'ai_source' => $source,
            'detail' => number_format($total, 0, ',', '.').' token pada bulan berjalan; sumber '.$source.'.',
        ], true];
    }

    /** @param array<int, array<string,mixed>> $rows @param array<string,mixed> $extra */
    private function aggregateReading(int|float $value, string $unit, array $rows, int $unavailable, string $label, array $extra = []): array
    {
        $known = count($rows) - $unavailable;
        $status = $known === 0 ? 'unknown' : ($unavailable > 0 ? 'warning' : 'ok');
        $detail = $known === 0
            ? 'Belum ada data '.$label.' yang dapat diukur.'
            : $known.' dari '.count($rows).' mitra terukur; total '.number_format((float) $value, 0, ',', '.').' '.$unit.'.';

        return [
            'status' => $status,
            'value' => $status === 'unknown' ? null : $value,
            'unit' => $unit,
            'source' => 'tenant telemetry scheduler',
            'detail' => $detail,
            'measured_at' => now(),
            'metadata' => [
                'tenants' => $rows,
                'scanned_count' => count($rows),
                'measured_count' => $known,
                'unavailable_count' => $unavailable,
                ...$extra,
            ],
        ];
    }

    /** @return array{start:string,end:string,label:string} */
    private function tokenPeriod(): array
    {
        $start = now()->startOfMonth();
        $end = now()->endOfMonth();

        return [
            'start' => $start->toDateTimeString(),
            'end' => $end->toDateTimeString(),
            'label' => $start->translatedFormat('F Y'),
        ];
    }

    /** @return array<string, mixed> */
    private function emptyReading(string $detail, string $unit, string $source): array
    {
        return [
            'status' => 'unknown',
            'value' => null,
            'unit' => $unit,
            'source' => $source,
            'detail' => $detail,
            'measured_at' => now(),
            'metadata' => [],
        ];
    }

    /** @param array<string, mixed> $metadata @return array<string, mixed> */
    private function reading(int|float $value, string $unit, string $source, string $detail, array $metadata): array
    {
        return [
            'status' => 'ok',
            'value' => $value,
            'unit' => $unit,
            'source' => $source,
            'detail' => $detail,
            'measured_at' => now(),
            'metadata' => $metadata,
        ];
    }
}
