<?php

namespace Tests\Feature;

use Tests\TestCase;

class TenantWebsiteContactContractTest extends TestCase
{
    public function test_link_lokasi_kontak_mengalir_dengan_allowlist_http(): void
    {
        $service = (string) file_get_contents(base_path('Modules/CMS/app/Services/TenantWebsiteService.php'));
        $builder = (string) file_get_contents(base_path('Modules/CMS/app/Filament/Pages/WebsiteBuilder.php'));
        $landing = (string) file_get_contents(base_path('resources/js/Pages/CMS/LandingPage.vue'));

        $this->assertStringContainsString("'mapsUrl' => \$mapsUrl", $service);
        $this->assertStringContainsString("preg_match('/^https?:\\/\\//i'", $service);
        $this->assertStringContainsString("'contact.maps_url'", $builder);
        $this->assertStringContainsString("regex:/^https?:\\/\\//i", $builder);
        $this->assertStringContainsString('websiteContact.mapsUrl', $landing);
        $this->assertStringContainsString('noopener noreferrer', $landing);
    }
}
