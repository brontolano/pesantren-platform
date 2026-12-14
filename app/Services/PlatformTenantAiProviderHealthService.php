<?php

namespace App\Services;

use App\Models\Tenant;
use Modules\AI\Models\AiTenantProviderConfig;
use Modules\AI\Services\Gateway\AiGateway;
use Modules\AI\Services\Gateway\AiRuntimeResolver;
use Throwable;

/** Probe provider mandiri tenant melalui gateway, tanpa menjalankan inferensi. */
final class PlatformTenantAiProviderHealthService
{
    /**
     * @return array{
     *     status: 'ok'|'error'|'skipped'|'unknown',
     *     provider: string,
     *     detail: string,
     *     models: list<string>,
     *     latency_ms: int|null,
     *     scope: string|null,
     *     checked_at: string
     * }
     */
    public function check(AiTenantProviderConfig $config): array
    {
        $tenant = $config->tenant;
        $provider = (string) ($config->provider ?: 'compatible');

        if (! $config->is_enabled) {
            return $this->record($config, $this->result(
                status: 'skipped',
                provider: $provider,
                detail: 'Konfigurasi provider dinonaktifkan.',
            ));
        }

        if (! $tenant instanceof Tenant) {
            return $this->record($config, $this->result(
                status: 'error',
                provider: $provider,
                detail: 'Tenant konfigurasi tidak ditemukan.',
            ));
        }

        if (! $this->tenantDatabaseExists($tenant)) {
            return $this->record($config, $this->result(
                status: 'unknown',
                provider: $provider,
                detail: 'Database tenant belum tersedia.',
            ));
        }

        try {
            $reading = $tenant->run(function () use ($provider): array {
                $runtime = app(AiRuntimeResolver::class)->resolve();

                if (! $runtime->isIndependent()) {
                    return $this->result(
                        status: 'skipped',
                        provider: $provider,
                        scope: $runtime->scope,
                        detail: 'Tenant masih memakai AI pusat; provider mandiri tidak diprobe.',
                    );
                }

                $health = app(AiGateway::class)->providerHealth()[$provider] ?? null;
                if (! is_array($health)) {
                    return $this->result(
                        status: 'error',
                        provider: $provider,
                        scope: $runtime->scope,
                        detail: 'Provider mandiri tidak terdaftar pada gateway.',
                    );
                }

                $models = array_values(array_filter(
                    (array) ($health['models'] ?? []),
                    static fn ($model): bool => is_string($model) && trim($model) !== '',
                ));

                return $this->result(
                    status: (bool) ($health['ok'] ?? false) ? 'ok' : 'error',
                    provider: $provider,
                    scope: $runtime->scope,
                    detail: (string) ($health['detail'] ?? 'Provider tidak memberikan detail.'),
                    models: $models,
                    latencyMs: isset($health['latency_ms']) ? (int) $health['latency_ms'] : null,
                );
            });
        } catch (Throwable) {
            $reading = $this->result(
                status: 'error',
                provider: $provider,
                detail: 'Probe provider tenant gagal dijalankan.',
            );
        }

        return $this->record($config, $reading);
    }

    /** @param list<string> $models */
    private function result(
        string $status,
        string $provider,
        string $detail,
        array $models = [],
        ?int $latencyMs = null,
        ?string $scope = null,
    ): array {
        return [
            'status' => $status,
            'provider' => $provider,
            'detail' => $detail,
            'models' => $models,
            'latency_ms' => $latencyMs,
            'scope' => $scope,
            'checked_at' => now()->toISOString(),
        ];
    }

    /** @param array<string, mixed> $reading */
    private function record(AiTenantProviderConfig $config, array $reading): array
    {
        $config->forceFill([
            'last_health_at' => now(),
            'last_health' => $reading,
        ])->save();

        return $reading;
    }

    private function tenantDatabaseExists(Tenant $tenant): bool
    {
        try {
            $database = $tenant->database();

            return (bool) $database->manager()->databaseExists((string) $database->getName());
        } catch (Throwable) {
            return false;
        }
    }
}
