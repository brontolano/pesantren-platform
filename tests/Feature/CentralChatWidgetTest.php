<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class CentralChatWidgetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_widget_tidak_dirender_saat_chat_pusat_disabled(): void
    {
        Config::set([
            'ai.central_chat.enabled' => false,
            'ai.central_chat.ai_enabled' => false,
        ]);

        $host = (string) config('tenancy.central_domains.0');

        $this->get("http://{$host}/jelajahi-platform")
            ->assertOk()
            ->assertDontSee('data-central-chat');

        $this->get("http://{$host}/")
            ->assertOk()
            ->assertDontSee('data-central-chat');

        $this->get("http://{$host}/daftar")
            ->assertOk()
            ->assertDontSee('data-central-chat');

        $this->get("http://{$host}/chat")
            ->assertOk()
            ->assertSee('Live Chat AI sedang disiapkan')
            ->assertDontSee('data-central-chat');
    }

    public function test_widget_global_aktif_dan_halaman_chat_tidak_menduplikasi_widget(): void
    {
        Config::set([
            'ai.central_chat.enabled' => true,
            'ai.central_chat.ai_enabled' => false,
        ]);

        $host = (string) config('tenancy.central_domains.0');

        $global = $this->get("http://{$host}/jelajahi-platform");
        $global->assertOk()
            ->assertSee('data-central-chat')
            ->assertSee('Tanya AI')
            ->assertSee('assets/brand/mascot-ai.png')
            ->assertSee('central-chat-mascot')
            ->assertSee('data-chat-mascot-status')
            ->assertSee('data-chat-typing')
            ->assertSee('data-greeting=')
            ->assertSee('Konsultasikan kebutuhan')
            ->assertSee('Lanjut bersama AI')
            ->assertSee('href="http://'.$host.'/daftar"', false)
            ->assertSee('/chat/central/session')
            ->assertSee('data-handoff-issue-url=')
            ->assertSee('data-handoff-accept-url=')
            ->assertSee('data-demo-url=');
        $this->assertSame(1, substr_count((string) $global->getContent(), 'data-central-chat'));

        $home = $this->get("http://{$host}/");
        $home->assertOk()->assertSee('data-central-chat')->assertSee('khadim-path')->assertSee('data-chat-mascot aria-label');
        $this->assertSame(1, substr_count((string) $home->getContent(), 'data-central-chat'));

        $register = $this->get("http://{$host}/daftar");
        $register->assertOk()->assertSee('data-central-chat');
        $this->assertSame(1, substr_count((string) $register->getContent(), 'data-central-chat'));

        $full = $this->get("http://{$host}/chat");
        $full->assertOk()
            ->assertSee('central-chat--full-page')
            ->assertSee('khadim-path')
            ->assertDontSee('data-chat-toggle');
        $this->assertSame(1, substr_count((string) $full->getContent(), 'data-central-chat'));
    }

    public function test_maskot_chat_memiliki_animasi_ringan_dan_menghormati_reduced_motion(): void
    {
        $styles = (string) file_get_contents(base_path('resources/css/public-home.css'));

        $this->assertStringContainsString('@keyframes central-chat-mascot-float', $styles);
        $this->assertStringContainsString('@keyframes central-chat-mascot-thinking', $styles);
        $this->assertStringContainsString('@keyframes central-chat-typing-bounce', $styles);
        $this->assertStringContainsString('.central-chat[data-chat-state="thinking"]', $styles);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $styles);
        $this->assertStringContainsString('.central-chat-mascot-orbit', $styles);
        $this->assertStringContainsString('z-index: 10002', $styles);
        $this->assertStringContainsString('z-index: 10001', $styles);
    }

    public function test_maskot_chat_memiliki_animasi_lottie_drag_dan_perpindahan_area(): void
    {
        $script = (string) file_get_contents(resource_path('js/central-chat.js'));
        $template = (string) file_get_contents(resource_path('views/partials/central-chat.blade.php'));
        $styles = (string) file_get_contents(base_path('resources/css/public-home.css'));

        $this->assertStringContainsString('khadim-actions-frames.json', $script);
        $this->assertStringContainsString('pointerdown', $script);
        $this->assertStringContainsString('setPointerCapture', $script);
        $this->assertStringContainsString('lostpointercapture', $script);
        $this->assertStringContainsString('is-walking', $script);
        $this->assertStringContainsString('focusReturnTarget', $script);
        $this->assertStringContainsString('central-chat-motion-change', $script);
        $this->assertStringContainsString('event.metaKey', $script);
        $this->assertStringContainsString('!fullPage && !panel.hidden', $script);
        $this->assertStringContainsString('nearBottom', $script);
        $this->assertStringContainsString('data-full-page=', $template);
        $this->assertStringContainsString('data-chat-motion-toggle', $template);
        $this->assertStringContainsString('central-chat-mascot-help', $template);
        $this->assertStringContainsString('touch-action: none', $styles);
        $this->assertStringContainsString('pointer-events: none', $styles);
        $this->assertStringContainsString('central-chat-mascot-stage[data-bubble-side="left"]', $styles);
        $this->assertStringContainsString('.central-chat[data-motion="reduced"]', $styles);
    }
}
