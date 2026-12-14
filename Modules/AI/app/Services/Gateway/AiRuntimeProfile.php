<?php

namespace Modules\AI\Services\Gateway;

/** Sumber runtime AI yang dipakai satu request. */
final readonly class AiRuntimeProfile
{
    public const CENTRAL = 'central';

    public const TENANT_CENTRAL = 'tenant_central';

    public const TENANT_INDEPENDENT = 'tenant_independent';

    public function __construct(
        public string $scope,
        public ?string $tenantId = null,
        public ?string $provider = null,
        public array $models = [],
        public array $options = [],
        public bool $ready = true,
        public string $detail = '',
    ) {}

    public function isIndependent(): bool
    {
        return $this->scope === self::TENANT_INDEPENDENT;
    }

    public function status(): string
    {
        if ($this->isIndependent()) {
            return $this->ready ? 'ready' : 'not_configured';
        }

        return $this->scope === self::CENTRAL ? 'central' : 'using_central';
    }

    /** @return array<string, mixed> */
    public function toStatusArray(): array
    {
        return [
            'scope' => $this->scope,
            'tenant_id' => $this->tenantId,
            'status' => $this->status(),
            'provider' => $this->provider,
            'detail' => $this->detail,
            'fallback' => $this->isIndependent()
                ? 'AI mandiri berhenti saat gagal; rekomendasi diarahkan ke AI pusat.'
                : 'Permintaan memakai AI pusat melalui gateway platform.',
        ];
    }

    public function selection(ModelRouter $router, string $agent, string $tier): ?ModelSelection
    {
        if (! $this->isIndependent()) {
            return $router->resolve($agent, $tier);
        }

        if (! $this->ready || $this->provider === null) {
            return null;
        }

        $model = $this->models[$tier] ?? null;
        if (! is_string($model) || trim($model) === '') {
            return null;
        }

        return new ModelSelection(
            provider: $this->provider,
            model: $model,
            maxContextTokens: (int) ($this->options['max_context_tokens'] ?? 4096),
            options: (array) ($this->options['inference'] ?? []),
            source: 'tenant-provider-config',
            tier: $tier,
        );
    }
}
