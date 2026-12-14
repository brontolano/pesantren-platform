<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicLandingAccessibilityContractTest extends TestCase
{
    public function test_landing_memiliki_jalur_skip_dan_target_konten_utama(): void
    {
        $landing = (string) file_get_contents(base_path('resources/views/landing.blade.php'));
        $register = (string) file_get_contents(base_path('resources/views/public/register.blade.php'));
        $styles = (string) file_get_contents(base_path('resources/css/public-home.css'));
        $module = (string) file_get_contents(base_path('resources/views/module.blade.php'));

        $this->assertStringContainsString('class="skip-link" href="#konten"', $landing);
        $this->assertStringContainsString('<main id="konten"', $landing);
        $this->assertStringContainsString('tabindex="-1"', $landing);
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

        $this->assertStringContainsString('class="skip-link" href="#konten"', $register);
        $this->assertStringContainsString('<main id="konten"', $register);
        $this->assertStringContainsString('tabindex="-1"', $register);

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
