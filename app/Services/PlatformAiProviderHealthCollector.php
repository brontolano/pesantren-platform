<?php

namespace App\Services;

use Modules\AI\Models\AiTenantProviderConfig;
use Modules\AI\Services\Gateway\AiGateway;
use Throwable;

/**
 * Probe endpoint kesehatan provider AI tanpa menjalankan inferensi.
 * Hasil disimpan scheduler agar halaman dashboard tidak menunggu jaringan.
 */
final class PlatformAiProviderHealthCollector
{
    /** @return array<string, mixed> */
    public function capture(): array
    {
        if (! (bool) config('platform.metrics.ai_provider_probe_enabled', true)) {
            return $this->unknown(
                'Probe provider AI dinonaktifkan oleh konfigurasi.',
                $this->tenantProviderRows(),
            );
        }

        try {
            $gateway = app(AiGateway::class);
            $health = $gateway->providerHealth();
            $circuits = $gateway->circuitStates();
        } catch (Throwable) {
            return $this->unknown(
                'Probe provider AI gagal dijalankan.',
                $this->tenantProviderRows(),
            );
        }

        $tenantProviders = $this->tenantProviderRows();

        if ($health === [] && $tenantProviders === []) {
            return $this->unknown('Belum ada provider AI nyata yang terdaftar.');
        }

        $providers = [];
        foreach ($health as $name => $result) {
            $ok = (bool) ($result['ok'] ?? false);
            $providers[(string) $name] = [
                'status' => $ok ? 'ok' : 'error',
                'detail' => $ok
                    ? (string) ($result['detail'] ?? 'Provider merespons.')
                    : 'Provider tidak terjangkau atau mengembalikan error.',
                'latency_ms' => isset($result['latency_ms']) ? (int) $result['latency_ms'] : null,
                'models_count' => count((array) ($result['models'] ?? [])),
                'circuit' => (string) ($circuits[$name] ?? 'unknown'),
            ];
        }

        $healthy = collect($providers)->where('status', 'ok')->count();
        $failed = count($providers) - $healthy;

        $tenantHealthy = collect($tenantProviders)->where('status', 'ok')->count();

        return [
            'status' => $healthy === count($providers) ? 'ok' : ($healthy > 0 ? 'warning' : 'error'),
            'value' => $healthy,
            'unit' => 'provider',
            'source' => 'AI provider health probe',
            'detail' => $healthy.' dari '.count($providers).' provider pusat merespons; '.count($tenantProviders).' provider mandiri tenant memakai status probe terakhir; probe tidak menjalankan inferensi dari dashboard.',
            'measured_at' => now(),
            'metadata' => [
                'providers' => $providers,
                'healthy_count' => $healthy,
                'failed_count' => $failed,
                'circuit_states' => $circuits,
                'tenant_providers' => $tenantProviders,
                'tenant_provider_healthy_count' => $tenantHealthy,
                'tenant_provider_count' => count($tenantProviders),
            ],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function tenantProviderRows(): array
    {
        try {
            return AiTenantProviderConfig::query()
                ->with('tenant')
                ->orderBy('tenant_id')
                ->get()
                ->map(function (AiTenantProviderConfig $config): array {
                    $health = is_array($config->last_health) ? $config->last_health : [];
                    $status = (string) ($health['status'] ?? 'unknown');
                    $lastHealthAt = $config->last_health_at;
                    $staleAfterSeconds = max(1, (int) config('platform.metrics.stale_after_seconds', 180));

                    if (
                        $status === 'ok'
                        && $lastHealthAt !== null
                        && $lastHealthAt->isPast()
                        && $lastHealthAt->lt(now()->subSeconds($staleAfterSeconds))
                    ) {
                        $status = 'stale';
                    }

                    return [
                        'tenant_id' => (string) $config->tenant_id,
                        'tenant_name' => (string) ($config->tenant?->name ?: $config->tenant_id),
                        'provider' => (string) ($config->provider ?: 'compatible'),
                        'status' => $status,
                        'detail' => (string) ($health['detail'] ?? 'Belum ada probe provider mandiri.'),
                        'models_count' => count((array) ($health['models'] ?? [])),
                        'latency_ms' => isset($health['latency_ms']) ? (int) $health['latency_ms'] : null,
                        'scope' => (string) ($health['scope'] ?? 'tenant_independent'),
                        'last_health_at' => $config->last_health_at?->toIso8601String(),
                    ];
                })
                ->values()
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /** @return array<string, mixed> */
    private function unknown(string $detail, array $tenantProviders = []): array
    {
        $tenantHealthy = collect($tenantProviders)->where('status', 'ok')->count();

        return [
            'status' => 'unknown',
            'value' => null,
            'unit' => 'provider',
            'source' => 'AI provider health probe',
            'detail' => $detail,
            'measured_at' => now(),
            'metadata' => [
                'providers' => [],
                'healthy_count' => 0,
                'failed_count' => 0,
                'circuit_states' => [],
                'tenant_providers' => $tenantProviders,
                'tenant_provider_healthy_count' => $tenantHealthy,
                'tenant_provider_count' => count($tenantProviders),
            ],
        ];
    }
}
