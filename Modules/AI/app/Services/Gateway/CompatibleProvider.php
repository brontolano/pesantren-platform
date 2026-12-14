<?php

namespace Modules\AI\Services\Gateway;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Modules\AI\Models\AiTenantProviderConfig;

/**
 * Provider endpoint kompatibel OpenAI untuk AI pusat maupun AI mandiri tenant.
 * Semua pemanggilan tetap melewati AiGateway.
 */
class CompatibleProvider implements LlmProvider
{
    public function __construct(private readonly AiRuntimeResolver $runtime) {}

    public function name(): string
    {
        return 'compatible';
    }

    public function generate(AiGenerateRequest $request, ModelSelection $selection): AiGenerateResult
    {
        $config = $this->config();
        $start = hrtime(true);
        $messages = [];

        if ($request->system !== null && trim($request->system) !== '') {
            $messages[] = ['role' => 'system', 'content' => $request->system];
        }

        $messages[] = ['role' => 'user', 'content' => $request->prompt];

        $response = $this->http($config, $request->timeoutSeconds)->post('/chat/completions', [
            'model' => $selection->model,
            'messages' => $messages,
            'stream' => false,
            ...$selection->options,
            ...$request->options,
        ]);

        $this->guardResponse($response, '/chat/completions');
        $json = (array) $response->json();
        $content = data_get($json, 'choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new AiProviderException(
                'Respons provider kompatibel tidak memuat choices.0.message.content.',
                provider: $this->name(),
            );
        }

        return new AiGenerateResult(
            text: $content,
            provider: $this->name(),
            model: $selection->model,
            degraded: false,
            promptTokens: $this->nullableInt(data_get($json, 'usage.prompt_tokens')),
            completionTokens: $this->nullableInt(data_get($json, 'usage.completion_tokens')),
            latencyMs: (int) ((hrtime(true) - $start) / 1_000_000),
            raw: $json,
        );
    }

    public function embed(array $inputs, ModelSelection $selection): array
    {
        $config = $this->config();
        $response = $this->http($config, null)->post('/embeddings', [
            'model' => $selection->model,
            'input' => array_values($inputs),
        ]);

        $this->guardResponse($response, '/embeddings');
        $rows = (array) $response->json('data', []);
        $vectors = [];

        foreach ($rows as $row) {
            if (is_array($row) && is_array($row['embedding'] ?? null)) {
                $vectors[] = array_values($row['embedding']);
            }
        }

        if (count($vectors) !== count($inputs)) {
            throw new AiProviderException(
                'Respons provider kompatibel tidak memuat embedding lengkap.',
                provider: $this->name(),
            );
        }

        return $vectors;
    }

    public function health(): array
    {
        try {
            $config = $this->config();
            $start = hrtime(true);
            $response = $this->http($config, 5)->get('/models');

            if ($response->failed()) {
                return [
                    'ok' => false,
                    'detail' => 'HTTP '.$response->status(),
                    'models' => [],
                    'latency_ms' => null,
                ];
            }

            $models = collect((array) $response->json('data', []))
                ->pluck('id')
                ->filter(fn ($model): bool => is_string($model) && trim($model) !== '')
                ->values()
                ->all();

            return [
                'ok' => $models !== [],
                'detail' => $models === []
                    ? 'Terhubung, tetapi tidak ada model tersedia'
                    : 'Terhubung, '.count($models).' model tersedia',
                'models' => $models,
                'latency_ms' => (int) ((hrtime(true) - $start) / 1_000_000),
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'detail' => 'Provider mandiri belum siap.',
                'models' => [],
                'latency_ms' => null,
            ];
        }
    }

    /** @return array{endpoint: string, api_key: ?string} */
    private function config(): array
    {
        if (! $this->runtime->resolve()->isIndependent()) {
            $endpoint = trim((string) config('ai.central_provider.endpoint', ''));
            if ($endpoint === '') {
                throw new AiProviderException(
                    'Endpoint provider AI pusat belum dikonfigurasi.',
                    provider: $this->name(),
                );
            }

            $endpointPolicy = app(AiProviderEndpointPolicy::class)->checkCentral($endpoint);
            if (! $endpointPolicy['allowed']) {
                throw new AiProviderException(
                    'Endpoint provider AI pusat ditolak oleh kebijakan keamanan platform.',
                    provider: $this->name(),
                );
            }

            return [
                'endpoint' => $endpoint,
                'api_key' => is_string(config('ai.central_provider.api_key'))
                    ? config('ai.central_provider.api_key')
                    : null,
            ];
        }

        $config = AiTenantProviderConfig::query()
            ->where('tenant_id', (string) tenant()->getTenantKey())
            ->where('is_enabled', true)
            ->first();

        if ($config === null || trim((string) $config->endpoint) === '') {
            throw new AiProviderException(
                'Konfigurasi provider mandiri tenant belum tersedia.',
                provider: $this->name(),
            );
        }

        $endpointPolicy = app(AiProviderEndpointPolicy::class)->check((string) $config->endpoint);
        if (! $endpointPolicy['allowed']) {
            throw new AiProviderException(
                'Endpoint provider mandiri ditolak oleh kebijakan keamanan platform.',
                provider: $this->name(),
            );
        }

        return [
            'endpoint' => (string) $config->endpoint,
            'api_key' => is_string($config->api_key) ? $config->api_key : null,
        ];
    }

    /** @param array{endpoint: string, api_key: ?string} $config */
    private function http(array $config, ?int $timeout): PendingRequest
    {
        $request = Http::baseUrl(rtrim($config['endpoint'], '/'))
            ->connectTimeout((int) config('ai.gateway.connect_timeout', 5))
            ->timeout($timeout ?? (int) config('ai.gateway.timeout_chat', 120))
            ->acceptJson()
            ->asJson()
            ->withOptions(['allow_redirects' => false]);

        $apiKey = $config['api_key'];

        return is_string($apiKey) && trim($apiKey) !== ''
            ? $request->withToken($apiKey)
            : $request;
    }

    private function guardResponse(\Illuminate\Http\Client\Response $response, string $endpoint): void
    {
        if ($response->failed()) {
            throw new AiProviderException(
                sprintf('Provider kompatibel %s gagal (HTTP %d).', $endpoint, $response->status()),
                provider: $this->name(),
                statusCode: $response->status(),
            );
        }
    }

    private function nullableInt(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
