<?php

namespace Tests\Feature;

use Tests\TestCase;

class ModuleActivationImpactContractTest extends TestCase
{
    public function test_katalog_modul_menjelaskan_dampak_sebelum_pemasangan(): void
    {
        $page = (string) file_get_contents(base_path('app/Filament/Pages/PusatModul.php'));
        $card = (string) file_get_contents(base_path('resources/views/filament/pages/partials/modul-kartu.blade.php'));

        $this->assertStringContainsString("'dampak' => \$this->dampakPemasangan", $page);
        $this->assertStringContainsString('ringkasanPemasanganDisarankan', $page);
        $this->assertStringContainsString('Dampak pemasangan:', $card);
        $this->assertStringContainsString('wire:confirm="Pasang fitur', $card);
        $this->assertStringContainsString("{{ \$m['dampak'] }}", $card);
    }
}
