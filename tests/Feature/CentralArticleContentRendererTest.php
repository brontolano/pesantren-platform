<?php

namespace Tests\Feature;

use App\Models\CentralArticle;
use App\Services\CentralArticleContentRenderer;
use Tests\TestCase;

class CentralArticleContentRendererTest extends TestCase
{
    public function test_embed_video_pusat_menggunakan_host_yang_diizinkan(): void
    {
        $html = CentralArticleContentRenderer::render($this->article(), $this->embedDocument('youtube', 'https://youtu.be/dQw4w9WgXcQ'));

        $this->assertStringContainsString('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $html);
        $this->assertStringContainsString('<iframe', $html);
        $this->assertStringContainsString('href="https://youtu.be/dQw4w9WgXcQ"', $html);
        $this->assertStringContainsString('Buka embed di penyedia', $html);
        $this->assertStringNotContainsString('youtube.com/watch', $html);
    }

    public function test_embed_video_pusat_menolak_host_yang_tidak_dikenal(): void
    {
        $html = CentralArticleContentRenderer::render($this->article(), $this->embedDocument('vimeo', 'https://vimeo.com/123456789'));

        $this->assertStringContainsString('Embed tidak didukung', $html);
        $this->assertStringContainsString('href="https://vimeo.com/123456789"', $html);
        $this->assertStringContainsString('Buka embed di penyedia', $html);
        $this->assertStringNotContainsString('<iframe', $html);
    }

    public function test_embed_video_pusat_dapat_menjadi_tautan_tanpa_iframe(): void
    {
        $html = CentralArticleContentRenderer::render($this->article(), $this->embedDocument('vimeo',
            'https://video.example.com/panduan',
            ['show_as_link' => true],
        ));

        $this->assertStringContainsString('href="https://video.example.com/panduan"', $html);
        $this->assertStringContainsString('video.example.com/panduan', $html);
        $this->assertStringNotContainsString('<iframe', $html);
    }

    public function test_embed_google_maps_pusat_menggunakan_path_dan_host_yang_diizinkan(): void
    {
        $html = CentralArticleContentRenderer::render($this->article(), [
            'type' => 'doc',
            'content' => [[
                'type' => 'customBlock',
                'attrs' => [
                    'id' => 'central_embed',
                    'config' => [
                        'provider' => 'google_maps',
                        'url' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d123',
                    ],
                ],
            ]],
        ]);

        $this->assertStringContainsString('https://www.google.com/maps/embed?pb', $html);
        $this->assertStringContainsString('<iframe', $html);
    }

    public function test_tautan_embed_tidak_meneruskan_skema_berbahaya(): void
    {
        $html = CentralArticleContentRenderer::render($this->article(), $this->embedDocument('vimeo',
            'javascript:alert(1)',
            ['show_as_link' => true],
        ));

        $this->assertStringNotContainsString('Embed tidak didukung', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('<iframe', $html);
    }

    public function test_html_berbahaya_tidak_diteruskan_ke_halaman_publik(): void
    {
        $html = CentralArticleContentRenderer::render($this->article(), '<p>Aman</p><script>alert(1)</script>');

        $this->assertStringContainsString('Aman', $html);
        $this->assertStringNotContainsString('<script', $html);
    }

    private function article(): CentralArticle
    {
        return new CentralArticle([
            'id' => 1,
            'title' => 'Artikel renderer',
            'slug' => 'artikel-renderer',
            'status' => 'published',
        ]);
    }

    /** @return array<string, mixed> */
    /** @param array<string, mixed> $config */
    private function embedDocument(string $provider, string $url, array $config = []): array
    {
        return [
            'type' => 'doc',
            'content' => [[
                'type' => 'customBlock',
                'attrs' => [
                    'id' => 'central_embed',
                    'config' => ['provider' => $provider, 'url' => $url, ...$config],
                ],
            ]],
        ];
    }
}
