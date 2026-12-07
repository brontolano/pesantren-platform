<?php

namespace Tests\Feature;

use Tests\TestCase;

class ModuleCatalogStatusContractTest extends TestCase
{
    public function test_katalog_menampilkan_modul_yang_belum_didukung_tanpa_membuka_pemasangan(): void
    {
        $page = (string) file_get_contents(base_path('app/Filament/Pages/PusatModul.php'));
        $view = (string) file_get_contents(base_path('resources/views/filament/pages/pusat-modul.blade.php'));
        $card = (string) file_get_contents(base_path('resources/views/filament/pages/partials/modul-kartu.blade.php'));

        $this->assertStringContainsString('$belumDidukung = [];', $page);
        $this->assertStringContainsString('ModuleService::STATUS_LOCKED => $belumDidukung[] = $kartu', $page);
        $this->assertStringContainsString("'belumDidukung' => \$belumDidukung", $page);
        $this->assertStringContainsString('Modul belum didukung untuk tenant ini.', $page);
        $this->assertStringContainsString('Belum didukung', $view);
        $this->assertStringContainsString("'mode' => 'tidak-didukung'", $view);
        $this->assertStringContainsString("\$mode === 'tidak-didukung'", $card);
        $this->assertStringContainsString('Belum tersedia untuk tenant ini', $card);

        $unsupportedStart = strpos($card, "@elseif (\$mode === 'tidak-didukung')");
        $activeStart = strpos($card, '@else {{-- aktif --}}', $unsupportedStart ?: 0);
        $unsupportedBranch = ($unsupportedStart !== false && $activeStart !== false)
            ? substr($card, $unsupportedStart, $activeStart - $unsupportedStart)
            : '';

        $this->assertNotSame('', $unsupportedBranch);
        $this->assertStringNotContainsString('wire:click="pasang', $unsupportedBranch);
    }
}
