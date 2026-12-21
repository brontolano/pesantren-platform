<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicLandingAccessibilityContractTest extends TestCase
{
    public function test_landing_memiliki_jalur_skip_dan_target_konten_utama(): void
    {
        $landing = (string) file_get_contents(base_path('resources/views/landing.blade.php'));
        $register = (string) file_get_contents(base_path('resources/views/public/register.blade.php'));
        $platform = (string) file_get_contents(base_path('resources/views/public/platform.blade.php'));
        $contact = (string) file_get_contents(base_path('resources/views/public/contact.blade.php'));
        $about = (string) file_get_contents(base_path('resources/views/public/about.blade.php'));
        $activation = (string) file_get_contents(base_path('resources/views/public/activation.blade.php'));
        $brand = (string) file_get_contents(base_path('resources/views/brand/index.blade.php'));
        $chat = (string) file_get_contents(base_path('resources/views/public/chat.blade.php'));
        $blogIndex = (string) file_get_contents(base_path('resources/views/public/blog/index.blade.php'));
        $blogShow = (string) file_get_contents(base_path('resources/views/public/blog/show.blade.php'));
        $explore = (string) file_get_contents(base_path('resources/views/platform-explore.blade.php'));
        $styles = (string) file_get_contents(base_path('resources/css/public-home.css'));
        $module = (string) file_get_contents(base_path('resources/views/module.blade.php'));
        $header = (string) file_get_contents(base_path('resources/views/partials/public-header.blade.php'));
        $structuredData = (string) file_get_contents(base_path('resources/views/partials/public-structured-data.blade.php'));
        $dashboard = (string) file_get_contents(base_path('resources/js/Pages/Platform/Dashboard.vue'));

        $this->assertStringContainsString('class="skip-link" href="#konten"', $landing);
        $this->assertStringContainsString("@include('partials.public-header', ['renderCentralChat' => false])", $landing);
        $this->assertSame(1, substr_count($landing, "@include('partials.central-chat')"));
        $this->assertLessThan(
            strpos($landing, "@include('partials.central-chat')"),
            strpos($landing, '</main>'),
            'The chat widget must follow the main content in keyboard and reading order.',
        );
        $this->assertStringContainsString('<main id="konten"', $landing);
        $this->assertStringContainsString('tabindex="-1"', $landing);
        $this->assertStringContainsString('Bertumbuh sesuai kesiapan', $landing);
        $this->assertStringContainsString('preload="none"', $landing);
        $this->assertStringContainsString('aria-describedby="landing-video-summary"', $landing);
        $this->assertStringContainsString('id="landing-video-summary"', $landing);
        $this->assertStringContainsString('Baca ringkasan video', $landing);
        $this->assertStringContainsString("route('public.register')", $landing);
        $this->assertStringNotContainsString('Siaga 24/7', $landing);
        $this->assertStringNotContainsString('uptime 99%', strtolower($landing));
        $this->assertStringNotContainsString('24/7', $landing);
        $this->assertStringNotContainsString('demo.pesantren.online', $landing);
        $this->assertStringNotContainsString('Lihat Demo', $landing);
        $this->assertStringNotContainsString('class="landing-modules"', $landing);
        $this->assertStringNotContainsString('id="ruang-kerja"', $landing);
        $this->assertStringNotContainsString('landing-module-card', $landing);
        $this->assertStringNotContainsString('Jelajahi semua ruang', $landing);
        $this->assertStringNotContainsString('.landing-modules', $styles);
        $this->assertStringNotContainsString('.landing-module-card', $styles);
        $this->assertStringContainsString('.skip-link:focus', $styles);
        $this->assertStringContainsString('a:focus-visible', $styles);
        $this->assertStringContainsString('.public-header-nav a {', $styles);
        $this->assertStringContainsString('.public-header-login {', $styles);
        $this->assertStringContainsString('min-height: 24px;', $styles);
        $this->assertStringContainsString('.landing-footer-nav a,', $styles);
        $this->assertStringContainsString('.landing-footer-legal a {', $styles);
        $this->assertStringContainsString('.site-footer.landing-footer .landing-footer-nav,', $styles);
        $this->assertStringContainsString('max-width: 100%;', $styles);

        $this->assertStringContainsString('class="skip-link" href="#konten"', $register);
        $this->assertStringContainsString('<main id="konten"', $register);
        $this->assertStringContainsString('tabindex="-1"', $register);
        $this->assertStringContainsString('rel="canonical"', $register);
        $this->assertStringContainsString('property="og:type"', $register);
        $this->assertStringContainsString("@include('partials.public-structured-data'", $register);
        $this->assertStringContainsString('min-height:24px;align-items:center', $register);
        $this->assertStringContainsString('width:24px;min-width:24px;height:24px;min-height:24px', $register);
        $this->assertStringContainsString("route('public.register')", $header);
        $this->assertStringContainsString("route('public.register')", $platform);
        $this->assertStringContainsString("route('public.register')", $contact);
        $this->assertStringContainsString('Roadmap — perlu validasi', $explore);
        $this->assertStringContainsString('dalam katalog', $explore);
        $this->assertStringContainsString('rel="canonical"', $explore);
        $this->assertStringContainsString('property="og:type"', $explore);
        $this->assertStringContainsString('Roadmap — perlu validasi', $module);
        $this->assertStringContainsString('rencanakan langkah berikutnya', $module);
        $this->assertStringContainsString("route('public.register')", $module);
        $this->assertStringContainsString('rel="canonical"', $module);
        $this->assertStringContainsString('property="og:type"', $module);
        $this->assertStringContainsString("route('public.module.'.\$slug)", $module);
        $this->assertStringContainsString("route('public.module.'.\$key)", $module);
        $this->assertStringContainsString("route('public.module.'.\$relatedKey)", $module);
        $this->assertStringNotContainsString('public.module.catalog.', $module);
        $this->assertStringNotContainsString("url('/modul/'", $module);
        $this->assertStringContainsString("route('public.module.'.\$slug)", $explore);
        $this->assertStringNotContainsString("url('/modul/'", $explore);
        $this->assertStringContainsString('Str::squish(strip_tags($article->content))', $landing);
        $this->assertStringContainsString('Str::squish(strip_tags($article->content))', $blogIndex);
        $this->assertStringContainsString("asset('images/landing/hero-workspace-social.jpg')", $blogIndex);
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $activation);
        $this->assertStringContainsString('class="skip-link" href="#main"', $brand);
        $this->assertStringContainsString('<main id="main"', $brand);
        $this->assertStringContainsString('tabindex="-1"', $brand);
        $this->assertStringContainsString('name="description"', $brand);
        $this->assertStringContainsString("route('brand.guidelines')", $brand);
        $this->assertStringContainsString('assets/brand/mascot-manifest.json', $brand);
        $this->assertStringContainsString("asset(\$mascot['src'])", $brand);
        $this->assertStringContainsString('rel="canonical"', $brand);
        $this->assertStringContainsString('property="og:type"', $brand);
        $this->assertStringContainsString('property="og:url"', $brand);
        $this->assertStringContainsString('property="og:image"', $brand);
        $this->assertStringContainsString("@include('partials.public-structured-data'", $brand);
        $this->assertStringContainsString("route('public.chat.central.full')", $chat);
        $this->assertStringContainsString("config('ai.central_chat.enabled', false) ? 'index, follow' : 'noindex, nofollow'", $chat);
        $this->assertStringContainsString('rel="canonical"', $chat);
        $this->assertStringContainsString('property="og:type"', $chat);
        $this->assertStringContainsString('property="og:url"', $chat);
        $this->assertStringContainsString('property="og:image"', $chat);
        $this->assertStringContainsString("@include('partials.public-structured-data'", $chat);
        $this->assertStringContainsString("route('public.about')", $about);
        $this->assertStringContainsString("route('public.contact')", $contact);
        $this->assertStringContainsString('google.com/maps?q=Pesantren.online&amp;output=embed', $contact);
        $this->assertStringContainsString('share.google/Z2tWZIdp6XLGVYUVR', $contact);
        $this->assertStringContainsString('<iframe', $contact);
        $this->assertStringContainsString('loading="lazy"', $contact);
        $this->assertStringContainsString('rel="canonical"', $about);
        $this->assertStringContainsString('property="og:url"', $about);
        $this->assertStringContainsString('rel="canonical"', $contact);
        $this->assertStringContainsString('property="og:url"', $contact);
        $this->assertStringNotContainsString('url()->current()', $about);
        $this->assertStringNotContainsString('url()->current()', $contact);
        $this->assertStringNotContainsString("@elseif(\$page === 'tentang')", $platform);
        $this->assertStringNotContainsString("@elseif(\$page === 'kontak')", $platform);
        $this->assertStringContainsString("@include('partials.public-structured-data'", $landing);
        $this->assertStringContainsString("@include('partials.public-structured-data'", $platform);
        $this->assertStringContainsString("@include('partials.public-structured-data'", $explore);
        $this->assertStringContainsString("@include('partials.public-structured-data'", $module);
        $this->assertStringContainsString("@include('partials.public-structured-data'", $contact);
        $this->assertStringContainsString("@include('partials.public-structured-data'", $about);
        $this->assertStringContainsString("@include('partials.public-structured-data'", $blogIndex);
        $this->assertStringContainsString("@include('partials.public-structured-data'", $blogShow);
        $this->assertStringContainsString('content="article"', $blogShow);
        $this->assertStringContainsString('noindex, nofollow', $blogShow);
        foreach ([$landing, $header, $explore, $module, $platform, $contact, $register] as $surface) {
            $this->assertStringContainsString('Konsultasikan kebutuhan', $surface);
        }
        $this->assertStringContainsString('type="application/ld+json"', $structuredData);
        $this->assertStringContainsString("'@type' => 'Organization'", $structuredData);
        $this->assertStringContainsString("'@type' => 'WebSite'", $structuredData);
        $this->assertStringContainsString("'@type' => 'WebPage'", $structuredData);
        $this->assertStringContainsString('Roadmap — perlu validasi', $platform);
        $this->assertStringNotContainsString('Dalam pengembangan', $platform);
        $this->assertStringContainsString('rel="canonical"', $platform);
        $this->assertStringContainsString('property="og:type"', $platform);
        $this->assertStringContainsString('Website pusat &amp; Panel Admin Pusat', $dashboard);
        $this->assertStringContainsString('demo publik ditunda', $dashboard);
        $this->assertStringContainsString('/platform/katalog-modul', $dashboard);

        $this->assertStringContainsString('class="skip-link" href="#main"', $module);
        $this->assertStringContainsString('<main id="main"', $module);
        $this->assertStringContainsString('tabindex="-1"', $module);

        $centralSurfaces = [
            base_path('resources/views/platform-explore.blade.php'),
            base_path('resources/views/public/platform.blade.php'),
            base_path('resources/views/public/about.blade.php'),
            base_path('resources/views/public/contact.blade.php'),
            base_path('resources/views/public/blog/index.blade.php'),
            base_path('resources/views/public/blog/show.blade.php'),
            base_path('resources/views/legal/layout.blade.php'),
        ];
        foreach ($centralSurfaces as $surface) {
            $source = (string) file_get_contents($surface);
            $this->assertStringContainsString('href="#main"', $source, $surface);
            $this->assertStringContainsString('<main id="main"', $source, $surface);
            $this->assertStringContainsString('tabindex="-1"', $source, $surface);
        }
    }
}
