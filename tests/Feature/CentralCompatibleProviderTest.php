<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Modules\AI\Services\Gateway\AiGenerateRequest;
use Modules\AI\Services\Gateway\CompatibleProvider;
use Modules\AI\Services\Gateway\ModelSelection;
use Tests\TestCase;

class CentralCompatibleProviderTest extends TestCase
{
    public function test_provider_compatible_dapat_dipakai_oleh_runtime_pusat(): void
    {
        config()->set([
            'ai.central_provider.endpoint' => 'https://ai.example.test/v1',
            'ai.central_provider.api_key' => 'central-test-secret',
            'ai.central_provider.allowed_hosts' => ['ai.example.test'],
            'ai.central_provider.allow_http' => false,
            'ai.central_provider.allow_private_hosts' => false,
        ]);

        Http::fake([
            'https://ai.example.test/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'Jawaban dari AI pusat.']]],
                'usage' => ['prompt_tokens' => 4, 'completion_tokens' => 6],
            ], 200),
        ]);

        $result = app(CompatibleProvider::class)->generate(
            new AiGenerateRequest(
                prompt: 'Tes provider pusat',
                agent: 'platform_chat',
                tier: 'ekonomis',
                channel: 'web',
            ),
            new ModelSelection(
                provider: 'compatible',
                model: 'hamdan-lite',
                tier: 'ekonomis',
            ),
        );

        $this->assertSame('Jawaban dari AI pusat.', $result->text);
        $this->assertSame('compatible', $result->provider);
        $this->assertSame('hamdan-lite', $result->model);
        $this->assertSame(4, $result->promptTokens);
        $this->assertSame(6, $result->completionTokens);
        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://ai.example.test/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer central-test-secret')
                && data_get($request->data(), 'model') === 'hamdan-lite';
        });
    }
}
