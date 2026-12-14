<?php

namespace Modules\AI\Services\Gateway;

use Illuminate\Database\QueryException;
use Modules\AI\Models\AiTenantProviderConfig;
use Modules\AI\Models\AiTenantSetting;
use Throwable;

/** Menentukan sumber AI tanpa mencampur konfigurasi antar tenant. */
class AiRuntimeResolver
{
    public function __construct(private readonly AiProviderEndpointPolicy $endpointPolicy) {}

    public function resolve(): AiRuntimeProfile
    {
        if (! tenancy()->initialized) {
            return new AiRuntimeProfile(
                scope: AiRuntimeProfile::CENTRAL,
                detail: 'AI pusat untuk layanan platform.',
            );
        }

        $tenantId = (string) tenant()->getTenantKey();
        $mode = $this->modeTenant();

        if ($mode !== 'mandiri') {
            return new AiRuntimeProfile(
                scope: AiRuntimeProfile::TENANT_CENTRAL,
                tenantId: $tenantId,
                detail: 'Tenant memakai AI pusat melalui gateway platform.',
            );
        }

        $config = $this->providerConfig($tenantId);
        $provider = $config?->provider ?: 'compatible';
        $models = is_array($config?->models)
            ? array_filter(
                $config->models,
                static fn ($model): bool => is_string($model) && trim($model) !== '',
            )
            : [];
        $endpointCheck = is_string($config?->endpoint)
            ? $this->endpointPolicy->check($config->endpoint)
            : ['allowed' => false, 'reason' => 'Endpoint provider belum diisi.'];
        $ready = $config !== null
            && $config->is_enabled
            && is_string(config("ai.gateway.providers.{$provider}"))
            && is_string($config->endpoint)
            && trim($config->endpoint) !== ''
            && $endpointCheck['allowed']
            && $models !== [];

        return new AiRuntimeProfile(
            scope: AiRuntimeProfile::TENANT_INDEPENDENT,
            tenantId: $tenantId,
            provider: $provider,
            models: $models,
            options: is_array($config?->options) ? $config->options : [],
            ready: $ready,
            detail: $ready
                ? 'AI mandiri tenant dikonfigurasi; fallback otomatis ke AI pusat tidak dilakukan.'
                : 'AI mandiri belum memenuhi konfigurasi atau kebijakan endpoint; layanan berhenti fail-closed dan merekomendasikan AI pusat.',
        );
    }

    /** @return array<string, mixed> */
    public function status(): array
    {
        return $this->resolve()->toStatusArray();
    }

    private function modeTenant(): string
    {
        try {
            $payload = AiTenantSetting::query()
                ->where('status', AiTenantSetting::STATUS_AKTIF)
                ->value('payload');

            return (string) data_get($payload, 'sumber_ai', 'central');
        } catch (Throwable) {
            // Tanpa setting aktif, mode mandiri tidak pernah aktif.
            return 'central';
        }
    }

    private function providerConfig(string $tenantId): ?AiTenantProviderConfig
    {
        try {
            return AiTenantProviderConfig::query()->where('tenant_id', $tenantId)->first();
        } catch (QueryException) {
            return null;
        }
    }

}
