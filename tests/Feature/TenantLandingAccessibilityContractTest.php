<?php

namespace Tests\Feature;

use Tests\TestCase;

class TenantLandingAccessibilityContractTest extends TestCase
{
    public function test_tema_landing_tenant_memiliki_skip_link_dan_target_konten(): void
    {
        foreach ([
            'resources/js/Pages/CMS/LandingPage.vue',
            'resources/js/Pages/CMS/AlbaKidsLandingV2.vue',
        ] as $relativePath) {
            $source = (string) file_get_contents(base_path($relativePath));

            $this->assertStringContainsString('href="#main-content"', $source, $relativePath);
            $this->assertStringContainsString('Lewati ke konten utama', $source, $relativePath);
            $this->assertStringContainsString('<main id="main-content" tabindex="-1"', $source, $relativePath);
            $this->assertStringContainsString('focus:not-sr-only', $source, $relativePath);
        }
    }

    public function test_tema_bawaan_menjaga_target_minimum_tautan_navigasi_dan_footer(): void
    {
        $source = (string) file_get_contents(base_path('resources/js/Pages/CMS/LandingPage.vue'));

        $this->assertSame(6, substr_count($source, 'inline-flex min-h-6 items-center transition hover:text-[color:var(--brand-primary)]'));
        $this->assertSame(3, substr_count($source, 'inline-flex min-h-6 items-center font-semibold text-white transition hover:opacity-80 sm:justify-end'));
        $this->assertStringContainsString('mt-2 inline-flex min-h-6 items-center font-semibold text-white transition hover:opacity-80 sm:justify-end', $source);
    }

    public function test_tema_albakids_menjaga_target_minimum_tautan_footer(): void
    {
        $source = (string) file_get_contents(base_path('resources/js/Pages/CMS/AlbaKidsLandingV2.vue'));

        $this->assertSame(2, substr_count($source, 'inline-flex min-h-6 items-center transition hover:text-white'));
        $this->assertStringContainsString('inline-flex min-h-6 items-center rounded-full px-3 py-1 font-semibold text-[#F5A623] transition hover:text-[#ffc75f]', $source);
    }
}
