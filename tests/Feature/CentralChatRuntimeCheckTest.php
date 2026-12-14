<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Modules\AI\Services\Gateway\OllamaProvider;
use Tests\TestCase;

class CentralChatRuntimeCheckTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Runtime lokal dapat mengaktifkan provider kompatibel melalui .env.
        // Fixture test ini sengaja hanya menguji provider yang dipilih pada
        // chain, sehingga router defaults harus dikosongkan agar provider
        // environment tidak ikut terdeteksi secara implisit.
        Config::set('ai.router.defaults', []);
    }

    public function test_runtime_local_disabled_tidak_gagal(): void
    {
        Config::set([
            'ai.central_chat.enabled' => false,
            'ai.central_chat.ai_enabled' => false,
        ]);

        $exitCode = Artisan::call('platform:chat-runtime-check');

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Live Chat pusat: disabled', Artisan::output());
    }

    public function test_mode_strict_menolak_ai_pusat_yang_disabled(): void
    {
        Config::set([
            'ai.central_chat.enabled' => true,
            'ai.central_chat.ai_enabled' => false,
        ]);

        $exitCode = Artisan::call('platform:chat-runtime-check', ['--strict' => true]);

        $this->assertNotSame(0, $exitCode);
        $this->assertStringContainsString('AI pusat: disabled', Artisan::output());
    }

    public function test_provider_sehat_lulus_tanpa_menjalankan_inferensi(): void
    {
        Config::set([
            'ai.central_chat.enabled' => true,
            'ai.central_chat.ai_enabled' => true,
            'ai.gateway.chain' => ['ollama'],
            'ai.ollama.base_url' => 'http://ollama.test',
        ]);
        Http::fake(['http://ollama.test/api/tags' => Http::response([
            'models' => [['name' => 'llama3.2:latest']],
        ], 200)]);

        $exitCode = Artisan::call('platform:chat-runtime-check', ['--strict' => true]);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Provider ollama: OK', Artisan::output());
        Http::assertSentCount(1);
        Http::assertNotSent(fn ($request): bool => str_ends_with($request->url(), '/api/generate'));
    }

    public function test_provider_gagal_menghasilkan_exit_failure(): void
    {
        Config::set([
            'ai.central_chat.enabled' => true,
            'ai.central_chat.ai_enabled' => true,
            'ai.gateway.chain' => ['ollama'],
            'ai.ollama.base_url' => 'http://ollama.test',
        ]);
        Http::fake(['http://ollama.test/api/tags' => Http::response([], 503)]);

        $exitCode = Artisan::call('platform:chat-runtime-check', ['--strict' => true]);

        $this->assertNotSame(0, $exitCode);
        $this->assertStringContainsString('Provider ollama: GAGAL', Artisan::output());
    }

    public function test_provider_tanpa_model_menghasilkan_exit_failure(): void
    {
        Config::set([
            'ai.central_chat.enabled' => true,
            'ai.central_chat.ai_enabled' => true,
            'ai.gateway.chain' => ['ollama'],
            'ai.ollama.base_url' => 'http://ollama.test',
        ]);
        Http::fake(['http://ollama.test/api/tags' => Http::response([
            'models' => [],
        ], 200)]);

        $report = app(OllamaProvider::class)->health();
        $this->assertFalse($report['ok']);
        $this->assertSame('Terhubung, tetapi tidak ada model tersedia', $report['detail']);

        $exitCode = Artisan::call('platform:chat-runtime-check', ['--strict' => true]);

        $this->assertNotSame(0, $exitCode);
        $this->assertStringContainsString('Provider ollama: GAGAL', Artisan::output());
        Http::assertNotSent(fn ($request): bool => str_ends_with($request->url(), '/api/generate'));
    }
}
