<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Kesantrian\Filament\Resources\PenugasanPengabdianSantri\Pages\CreatePenugasanPengabdianSantri;
use Modules\Kesantrian\Filament\Resources\PenugasanPengabdianSantri\Pages\EditPenugasanPengabdianSantri;
use Modules\Kesantrian\Filament\Resources\PenugasanPengabdianSantri\PenugasanPengabdianSantriResource;
use Modules\Kesantrian\Models\PenugasanPengabdianSantri;
use Modules\Kesantrian\Models\Santri;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PenugasanPengabdianSantriTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenant;

    private string $host;

    private Santri $santri;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'users', 'roles', 'permissions', 'role_has_permissions',
            'model_has_roles', 'model_has_permissions', 'santri', 'kelas', 'penempatan_kelas',
            'penugasan_pengabdian_santri',
        ]);
        $this->truncatePpdbTables(['domains', 'tenants']);

        $this->tenant = $this->createRuntimeTenant('pengabdian-access', 'Pesantren Pengabdian Uji');
        $this->host = $this->tenant->id.'.pesantren.online';
        $this->tenant->domains()->update(['domain' => $this->host]);
        tenancy()->initialize($this->tenant);
        $this->seedTenantRow($this->tenant);
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('tenant'));

        $this->santri = Santri::create([
            'nis' => 'PGD-001',
            'nama' => 'Santri Pengabdian Uji',
            'tanggal_lahir' => '2010-01-01',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        parent::tearDown();
    }

    public function test_satu_santri_dapat_mempunyai_beberapa_periode_penugasan_bergiliran(): void
    {
        $awal = PenugasanPengabdianSantri::create([
            'santri_id' => $this->santri->id,
            'jenis_tugas' => 'Pengasuh',
            'unit' => 'Asrama A',
            'periode_mulai' => now()->subYear()->toDateString(),
            'periode_selesai' => now()->subMonth()->toDateString(),
            'aktif' => true,
        ]);
        $lanjut = PenugasanPengabdianSantri::create([
            'santri_id' => $this->santri->id,
            'jenis_tugas' => 'Pengajar',
            'unit' => 'Madrasah Diniyah',
            'periode_mulai' => now()->subDays(10)->toDateString(),
            'periode_selesai' => null,
            'aktif' => true,
        ]);

        $this->assertNotSame($awal->getKey(), $lanjut->getKey());
        $this->assertCount(2, $this->santri->penugasanPengabdian()->get());
        $this->assertSame([$lanjut->getKey()], PenugasanPengabdianSantri::berlaku()->pluck('id')->all());
        $this->assertSame('aktif', $this->santri->fresh()->status);
    }

    public function test_periode_selesai_tidak_boleh_sebelum_periode_mulai(): void
    {
        $this->expectException(ValidationException::class);

        PenugasanPengabdianSantri::create([
            'santri_id' => $this->santri->id,
            'jenis_tugas' => 'Pengurus',
            'periode_mulai' => now()->toDateString(),
            'periode_selesai' => now()->subDay()->toDateString(),
            'aktif' => true,
        ]);
    }

    public function test_tenant_aktif_tidak_dapat_menyimpan_penugasan_milik_tenant_lain(): void
    {
        $santriTenantA = $this->santri;
        PenugasanPengabdianSantri::create([
            'santri_id' => $santriTenantA->id,
            'jenis_tugas' => 'Pengasuh',
            'periode_mulai' => now()->toDateString(),
            'aktif' => true,
        ]);
        tenancy()->end();

        $tenantB = $this->createRuntimeTenant('pengabdian-tenant-b', 'Tenant B Pengabdian');
        $tenantB->domains()->update(['domain' => $tenantB->id.'.pesantren.online']);
        tenancy()->initialize($tenantB);
        $this->seedTenantRow($tenantB);
        $santriTenantB = Santri::create([
            'nis' => 'PGD-B-001',
            'nama' => 'Santri Tenant B',
            'tanggal_lahir' => '2010-01-01',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);
        $penugasanB = PenugasanPengabdianSantri::create([
            'santri_id' => $santriTenantB->id,
            'jenis_tugas' => 'Pengurus',
            'periode_mulai' => now()->toDateString(),
            'aktif' => true,
        ]);

        tenancy()->end();
        tenancy()->initialize($this->tenant);

        $this->assertSame([$santriTenantA->id], PenugasanPengabdianSantri::query()->pluck('santri_id')->all());
        $this->assertNotNull($penugasanB->getKey());

        $this->expectException(ModelNotFoundException::class);
        PenugasanPengabdianSantri::create([
            'tenant_id' => $tenantB->id,
            'santri_id' => $santriTenantB->id,
            'jenis_tugas' => 'Pengajar',
            'periode_mulai' => now()->toDateString(),
            'aktif' => true,
        ]);
    }

    public function test_viewer_dapat_membaca_tetapi_tidak_dapat_mengelola_penugasan(): void
    {
        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Viewer Pengabdian',
            'email' => 'viewer@pengabdian.test',
            'password' => 'password',
        ]);
        $viewer->givePermissionTo('view_santri');
        $this->actingAs($viewer);

        $this->assertTrue(PenugasanPengabdianSantriResource::canAccess());
        $this->assertFalse(PenugasanPengabdianSantriResource::canCreate());
        $this->assertFalse(PenugasanPengabdianSantriResource::canEdit(new PenugasanPengabdianSantri));

        $this->getResourcePath()->assertOk();
        $this->getResourcePath('create')->assertRedirect("http://{$this->host}/admin");
    }

    public function test_route_edit_menolak_id_penugasan_milik_tenant_lain(): void
    {
        tenancy()->end();

        $tenantB = $this->createRuntimeTenant('pengabdian-route-tenant-b', 'Tenant B Route Pengabdian');
        $tenantB->domains()->update(['domain' => $tenantB->id.'.pesantren.online']);
        tenancy()->initialize($tenantB);
        $this->seedTenantRow($tenantB);

        $santriTenantB = Santri::create([
            'nis' => 'PGD-ROUTE-B-001',
            'nama' => 'Santri Route Tenant B',
            'tanggal_lahir' => '2010-01-01',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);
        $penugasanTenantB = PenugasanPengabdianSantri::create([
            'santri_id' => $santriTenantB->getKey(),
            'jenis_tugas' => 'Pengasuh',
            'periode_mulai' => now()->toDateString(),
            'aktif' => true,
        ]);

        tenancy()->end();
        tenancy()->initialize($this->tenant);

        $managerTenantA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Pengelola Tenant A',
            'email' => 'manager-a-route@pengabdian.test',
            'password' => 'password',
        ]);
        $managerTenantA->givePermissionTo('manage_santri');
        $this->actingAs($managerTenantA);

        $this->getResourcePath('edit', ['record' => $penugasanTenantB->getKey()])->assertNotFound();
    }

    public function test_pengelola_santri_dapat_membuat_mengubah_dan_tidak_menghapus_hard(): void
    {
        $manager = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Pengelola Pengabdian',
            'email' => 'manager@pengabdian.test',
            'password' => 'password',
        ]);
        $manager->givePermissionTo('manage_santri');
        $this->actingAs($manager);
        $record = PenugasanPengabdianSantri::create([
            'santri_id' => $this->santri->id,
            'jenis_tugas' => 'Pengajar',
            'periode_mulai' => now()->toDateString(),
            'aktif' => true,
        ]);

        $this->assertTrue(PenugasanPengabdianSantriResource::canCreate());
        $this->assertTrue(PenugasanPengabdianSantriResource::canEdit($record));
        $this->assertFalse(PenugasanPengabdianSantriResource::canDelete($record));
        $this->getResourcePath('create')->assertOk();
        $this->getResourcePath('edit', ['record' => $record])->assertOk();

        tenancy()->initialize($this->tenant);
        Livewire::test(CreatePenugasanPengabdianSantri::class)
            ->fillForm([
                'santri_id' => $this->santri->getKey(),
                'jenis_tugas' => 'Pengajar',
                'unit' => 'Madrasah Diniyah',
                'periode_mulai' => '2027-01-01',
                'periode_selesai' => null,
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = PenugasanPengabdianSantri::query()
            ->where('jenis_tugas', 'Pengajar')
            ->where('unit', 'Madrasah Diniyah')
            ->firstOrFail();
        $this->assertSame($this->santri->getKey(), $created->santri_id);

        Livewire::test(EditPenugasanPengabdianSantri::class, ['record' => $created->getKey()])
            ->fillForm([
                'jenis_tugas' => 'Pengasuh',
                'unit' => 'Asrama A',
                'periode_mulai' => '2027-01-01',
                'periode_selesai' => '2027-06-30',
                'aktif' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Pengasuh', $created->fresh()->jenis_tugas);
        $this->assertSame('Asrama A', $created->fresh()->unit);
    }

    /** @param array<string, mixed> $parameters */
    private function getResourcePath(string $page = 'index', array $parameters = []): TestResponse
    {
        $url = PenugasanPengabdianSantriResource::getUrl($page, $parameters);
        $path = parse_url($url, PHP_URL_PATH);
        $this->assertIsString($path);

        if (tenancy()->initialized) {
            tenancy()->end();
        }

        $response = $this->call('GET', "http://{$this->host}{$path}", [], [], [], [
            'HTTP_HOST' => $this->host,
            'SERVER_NAME' => $this->host,
        ]);

        if (tenancy()->initialized) {
            tenancy()->end();
        }

        return $response;
    }
}
