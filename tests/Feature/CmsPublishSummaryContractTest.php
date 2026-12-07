<?php

namespace Tests\Feature;

use Tests\TestCase;

class CmsPublishSummaryContractTest extends TestCase
{
    public function test_konfirmasi_publish_menampilkan_ringkasan_perubahan(): void
    {
        $page = (string) file_get_contents(base_path('Modules/CMS/app/Filament/Pages/WebsiteBuilder.php'));

        $this->assertStringContainsString('publishSummary', $page);
        $this->assertStringContainsString('changedSections', $page);
        $this->assertStringContainsString('metadata SEO', $page);
        $this->assertStringContainsString('versi lama tetap tersimpan di riwayat', $page);
        $this->assertStringContainsString("->modalDescription(fn (): string => \$this->publishSummary())", $page);
    }
}
