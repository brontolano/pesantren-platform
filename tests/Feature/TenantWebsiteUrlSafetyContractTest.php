<?php

namespace Tests\Feature;

use Tests\TestCase;

class TenantWebsiteUrlSafetyContractTest extends TestCase
{
    public function test_editor_cta_url_dibatasi_sebelum_masuk_ke_landing(): void
    {
        $service = (string) file_get_contents(base_path('Modules/CMS/app/Services/TenantWebsiteService.php'));

        $this->assertStringContainsString('normalizePublicHref', $service);
        $this->assertStringContainsString("str_starts_with(\$value, '//')", $service);
        $this->assertStringContainsString("preg_match('/^https?:\\/\\//i'", $service);
        $this->assertStringContainsString("FILTER_VALIDATE_URL", $service);
        $this->assertStringContainsString('(?:mailto|tel)', $service);
        $this->assertStringContainsString("'primaryCtaHref' => \$this->normalizePublicHref", $service);
        $this->assertStringContainsString("'buttonHref' => \$this->normalizePublicHref", $service);
        $this->assertStringContainsString("'ctaHref' => \$this->normalizePublicHref", $service);
    }
}
