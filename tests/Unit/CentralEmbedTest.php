<?php

namespace Tests\Unit;

use App\Support\CentralEmbed;
use Tests\TestCase;

class CentralEmbedTest extends TestCase
{
    public function test_google_maps_embed_url_hanya_menerima_path_embed_https(): void
    {
        $url = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d123';

        $this->assertSame($url, CentralEmbed::toEmbedUrl('google_maps', $url));
        $this->assertStringContainsString('<iframe', CentralEmbed::toIframeHtml('google_maps', $url));
    }

    public function test_google_maps_url_legacy_dengan_output_embed_didukung(): void
    {
        $url = 'https://maps.google.com/maps?q=Pesantren&output=embed';

        $this->assertSame($url, CentralEmbed::toEmbedUrl('google_maps', $url));
    }

    public function test_google_maps_menolak_host_path_scheme_dan_query_yang_tidak_sesuai(): void
    {
        $urls = [
            'http://www.google.com/maps/embed?pb=abc',
            'https://www.google.com/maps?q=Pesantren',
            'https://evil.example.com/maps/embed?pb=abc',
            'https://www.google.com/maps/embed',
        ];

        foreach ($urls as $url) {
            $this->assertNull(CentralEmbed::toEmbedUrl('google_maps', $url), $url);
            $this->assertStringNotContainsString('<iframe', CentralEmbed::toIframeHtml('google_maps', $url));
        }
    }

    public function test_provider_yang_tidak_disetujui_tidak_menghasilkan_iframe(): void
    {
        $html = CentralEmbed::toIframeHtml('html', 'https://evil.example.com/embed');

        $this->assertStringContainsString(CentralEmbed::UNSUPPORTED_MESSAGE, $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringContainsString('https://evil.example.com/embed', $html);
    }
}
