<?php

namespace Tests\Feature;

use App\Http\Controllers\KeuanganExportController;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\Request;
use Modules\Kesantrian\Models\Santri;
use Modules\Keuangan\Services\TagihanService;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformExportIsolationTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'users', 'roles', 'permissions',
            'model_has_roles', 'model_has_permissions', 'module_registry',
            'tenant_modules', 'tenant_storage', 'settings',
        ]);
    }

    public function test_tagihan_csv_tidak_mengekspos_data_tenant_lain(): void
    {
        $tenantA = $this->createRuntimeTenant('export-iso-a', 'Pesantren Export A');
        $tenantB = $this->createRuntimeTenant('export-iso-b', 'Pesantren Export B');

        $this->seedPrivateBill($tenantA, 'admin@export-iso-a.test', 'Santri Export A', 'Tagihan privat A', 100000);
        $this->seedPrivateBill($tenantB, 'admin@export-iso-b.test', 'Santri Export B', 'Tagihan privat B', 200000);

        $tenantA->run(function () use ($tenantA): void {
            $admin = User::withoutGlobalScopes()
                ->where('email', 'admin@export-iso-a.test')
                ->firstOrFail();
            $this->actingAs($admin);

            $response = app(KeuanganExportController::class)->tagihanCsv(new Request);
            $content = $this->streamedContent($response);

            $this->assertStringContainsString('Santri Export A', $content);
            $this->assertStringContainsString('Tagihan privat A', $content);
            $this->assertStringNotContainsString('Santri Export B', $content);
            $this->assertStringNotContainsString('Tagihan privat B', $content);

            $print = app(KeuanganExportController::class)->tagihanPrint(new Request);
            $html = (string) $print->getContent();
            $this->assertStringContainsString('Santri Export A', $html);
            $this->assertStringNotContainsString('Santri Export B', $html);

            auth()->logout();
        });
    }

    private function seedPrivateBill(
        Tenant $tenant,
        string $adminEmail,
        string $santriName,
        string $description,
        int $nominal,
    ): void {
        $tenant->run(function () use ($tenant, $adminEmail, $santriName, $description, $nominal): void {
            $this->seedTenantRow($tenant);
            $this->seed(RolesAndPermissionsSeeder::class);

            $admin = User::withoutGlobalScopes()->create([
                'name' => 'Admin '.$santriName,
                'email' => $adminEmail,
                'password' => 'kata-sandi-uji',
            ]);
            $admin->assignRole('super_admin');

            $santri = Santri::create([
                'nis' => 'NIS-'.str()->upper(str()->random(8)),
                'nama' => $santriName,
                'tanggal_lahir' => '2012-01-01',
                'jenis_kelamin' => 'L',
                'status' => 'aktif',
            ]);

            (new TagihanService)->buatTagihanUntukSantri($santri, [
                'jenis_tagihan' => 'spp',
                'keterangan' => $description,
                'nominal' => $nominal,
                'jatuh_tempo' => '2026-08-10',
                'periode_akademik' => '2026/2027',
                'bulan_masehi' => '2026-08',
            ]);
        });
    }

    private function streamedContent(\Symfony\Component\HttpFoundation\StreamedResponse $response): string
    {
        ob_start();
        $response->sendContent();

        return (string) ob_get_clean();
    }
}
