<?php

namespace Tests\Feature;

use Tests\TestCase;

class TenantWebsitePreviewAccessContractTest extends TestCase
{
    public function test_preview_draf_mewajibkan_sesi_dan_izin_tenant(): void
    {
        $route = (string) file_get_contents(base_path('routes/web.php'));
        $controller = (string) file_get_contents(base_path('Modules/CMS/app/Http/Controllers/TenantLandingPageController.php'));

        $this->assertStringContainsString("'auth'", $route);
        $this->assertStringContainsString("'signed:relative'", $route);
        $this->assertStringContainsString('isTenantStaff()', $controller);
        $this->assertStringContainsString("can('manage_tenant_settings')", $controller);
        $this->assertStringContainsString('tenant()?->getTenantKey()', $controller);
    }
}
