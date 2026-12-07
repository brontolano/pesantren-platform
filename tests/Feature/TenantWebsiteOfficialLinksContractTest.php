<?php

namespace Tests\Feature;

use Tests\TestCase;

class TenantWebsiteOfficialLinksContractTest extends TestCase
{
    public function test_tautan_resmi_tenant_divalidasi_dan_dirender_dari_payload_terbit(): void
    {
        $service = (string) file_get_contents(base_path('Modules/CMS/app/Services/TenantWebsiteService.php'));
        $builder = (string) file_get_contents(base_path('Modules/CMS/app/Filament/Pages/WebsiteBuilder.php'));
        $form = (string) file_get_contents(base_path('resources/views/filament/pages/cms/website-builder.blade.php'));
        $landing = (string) file_get_contents(base_path('resources/js/Pages/CMS/LandingPage.vue'));
        $alba = (string) file_get_contents(base_path('resources/js/Pages/CMS/AlbaKidsLandingV2.vue'));

        $this->assertStringContainsString('buildOfficialLinks', $service);
        $this->assertStringContainsString("'officialLinks' => \$officialLinks", $service);
        $this->assertStringContainsString("'sameAs' => array_column(\$officialLinks, 'url')", $service);
        $this->assertStringContainsString("preg_match('/^https?:\\/\\//i', \$url)", $service);

        foreach (['website_url', 'instagram_url', 'facebook_url', 'youtube_url'] as $key) {
            $this->assertStringContainsString("contact.$key", $builder);
            $this->assertStringContainsString("contact.$key", $form);
        }

        $this->assertStringContainsString('websiteContact.officialLinks', $landing);
        $this->assertStringContainsString('websiteContact.officialLinks', $alba);
        $this->assertStringContainsString('sameAs: (websiteContact.value.officialLinks ?? [])', $alba);
        $this->assertStringContainsString('noopener noreferrer', $landing);
        $this->assertStringContainsString('noopener noreferrer', $alba);
    }
}
