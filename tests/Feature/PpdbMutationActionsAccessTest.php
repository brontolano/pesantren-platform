<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\ModuleRegistrySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Modules\PPDB\Filament\Pages\PpdbReport;
use Modules\PPDB\Filament\Resources\CalonSantri\Pages\CreateCalonSantri;
use Modules\PPDB\Filament\Resources\CalonSantri\Pages\EditCalonSantri;
use Modules\PPDB\Filament\Resources\CalonSantri\Pages\ListCalonSantri;
use Modules\PPDB\Filament\Resources\CalonSantriDokumen\Pages\CreateCalonSantriDokumen;
use Modules\PPDB\Filament\Resources\CalonSantriDokumen\Pages\EditCalonSantriDokumen;
use Modules\PPDB\Filament\Resources\CalonSantriDokumen\Pages\ListCalonSantriDokumen;
use Modules\PPDB\Filament\Resources\CalonSantriDokumenResource;
use Modules\PPDB\Filament\Resources\CalonSantriResource;
use Modules\PPDB\Filament\Resources\GelombangPpdbResource;
use Modules\PPDB\Filament\Resources\HasilUjianResource;
use Modules\PPDB\Filament\Resources\PaketSoal\PaketSoalResource;
use Modules\PPDB\Filament\Resources\TagihanPpdb\Pages\ListTagihanPpdb;
use Modules\PPDB\Filament\Resources\TagihanPpdbResource;
use Modules\PPDB\Filament\Resources\UjianAttempt\UjianAttemptResource;
use Modules\PPDB\Models\CalonSantri;
use Modules\PPDB\Models\CalonSantriDokumen;
use Modules\PPDB\Models\GelombangPpdb;
use Modules\PPDB\Models\HasilUjian;
use Modules\PPDB\Models\PaketSoal;
use Modules\PPDB\Models\TagihanPpdb;
use Modules\PPDB\Policies\CalonSantriPolicy;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PpdbMutationActionsAccessTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenant;

    private string $host;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'users', 'roles', 'permissions', 'role_has_permissions', 'model_has_roles', 'model_has_permissions',
            'module_registry', 'tenant_modules', 'calon_santri', 'calon_santri_dokumen', 'tagihan_ppdb',
            'hasil_ujian', 'gelombang_ppdb', 'jadwal_ujian', 'soal_ujian', 'paket_soal', 'soal', 'ujian_attempt',
        ]);
        $this->truncatePpdbTables(['tenant_modules', 'module_registry', 'domains', 'tenants']);

        $this->tenant = $this->createRuntimeTenant('ppdb-actions', 'Pesantren Akses Action PPDB');
        $this->host = "{$this->tenant->id}.pesantren.online";
        $this->tenant->domains()->update(['domain' => $this->host]);
        config(['tenancy.database.central_connection' => 'pgsql']);
        tenancy()->initialize($this->tenant);
        $this->seedTenantRow($this->tenant);
        (new RolesAndPermissionsSeeder)->run();
        $this->seed(ModuleRegistrySeeder::class);
        DB::connection('pgsql')->table('tenant_modules')->insert([
            'tenant_id' => $this->tenant->id,
            'module_name' => 'ppdb',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        app()->forgetInstance('__active_modules_'.$this->tenant->id);
        Filament::setCurrentPanel(Filament::getPanel('tenant'));
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        parent::tearDown();
    }

    public function test_view_only_ppdb_user_cannot_invoke_mutating_table_actions(): void
    {
        $calon = CalonSantri::create([
            'tenant_id' => $this->tenant->id,
            'nomor_pendaftaran' => 'AUTH-PPDB-001',
            'nama' => 'Calon Uji Otorisasi',
            'tanggal_lahir' => '2012-01-01',
            'jenis_kelamin' => 'L',
            'status_pendaftaran' => 'menunggu_verifikasi',
        ]);
        $dokumen = CalonSantriDokumen::create([
            'tenant_id' => $this->tenant->id,
            'calon_santri_id' => $calon->getKey(),
            'jenis_dokumen' => 'akta',
            'file_url' => 'ppdb-doc/akta.pdf',
            'status' => CalonSantriDokumen::STATUS_PENDING,
        ]);
        $tagihan = TagihanPpdb::create([
            'tenant_id' => $this->tenant->id,
            'calon_santri_id' => $calon->getKey(),
            'tipe' => 'registrasi_ulang',
            'nominal' => 100000,
            'jatuh_tempo' => now()->toDateString(),
            'status' => 'menunggu_verifikasi',
        ]);

        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Viewer PPDB',
            'email' => 'viewer@ppdb-actions.test',
            'password' => 'password',
        ]);
        $viewer->givePermissionTo('view_ppdb');
        $this->actingAs($viewer);

        Livewire::test(ListCalonSantri::class)
            ->call('mountTableAction', 'luluskan', (string) $calon->getKey())
            ->assertSet('mountedActions', []);
        Livewire::test(ListCalonSantriDokumen::class)
            ->call('mountTableAction', 'verifikasi', (string) $dokumen->getKey())
            ->assertSet('mountedActions', []);
        Livewire::test(ListTagihanPpdb::class)
            ->call('mountTableAction', 'konfirmasiLunas', (string) $tagihan->getKey())
            ->assertSet('mountedActions', []);
        foreach ([
            [ListCalonSantri::class, 'edit', $calon],
            [ListCalonSantri::class, 'delete', $calon],
            [ListCalonSantriDokumen::class, 'edit', $dokumen],
            [ListCalonSantriDokumen::class, 'delete', $dokumen],
        ] as [$page, $action, $record]) {
            Livewire::test($page)
                ->call('mountTableAction', $action, (string) $record->getKey())
                ->assertSet('mountedActions', [])
                ->call('callMountedTableAction');
        }

        $this->assertSame('menunggu_verifikasi', $calon->fresh()->status_pendaftaran);
        $this->assertSame(CalonSantriDokumen::STATUS_PENDING, $dokumen->fresh()->status);
        $this->assertSame('menunggu_verifikasi', $tagihan->fresh()->status);
        $this->assertDatabaseHas('calon_santri', ['id' => $calon->getKey()]);
        $this->assertDatabaseHas('calon_santri_dokumen', ['id' => $dokumen->getKey()]);

        foreach ([CalonSantriResource::class, CalonSantriDokumenResource::class, TagihanPpdbResource::class] as $resourceClass) {
            $path = parse_url($resourceClass::getUrl('index', panel: 'tenant'), PHP_URL_PATH);
            $this->assertIsString($path);
            $this->getTenantUrl($path)->assertOk();
        }
    }

    public function test_ppdb_policy_uses_ppdb_permissions_for_staff_and_keeps_viewers_read_only(): void
    {
        $calon = CalonSantri::create([
            'tenant_id' => $this->tenant->id,
            'nomor_pendaftaran' => 'AUTH-PPDB-POLICY-001',
            'nama' => 'Calon Uji Policy PPDB',
            'tanggal_lahir' => '2012-04-01',
            'jenis_kelamin' => 'L',
            'status_pendaftaran' => 'menunggu_verifikasi',
        ]);
        $policy = new CalonSantriPolicy;

        $manager = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Manager Policy PPDB',
            'email' => 'manager-policy@ppdb-actions.test',
            'password' => 'password',
        ]);
        $manager->assignRole('panitia_ppdb');

        $this->assertTrue($policy->viewAny($manager));
        $this->assertTrue($policy->view($manager, $calon));
        $this->assertTrue($policy->create($manager));
        $this->assertTrue($policy->update($manager, $calon));
        $this->assertTrue($policy->delete($manager, $calon));

        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Viewer Policy PPDB',
            'email' => 'viewer-policy@ppdb-actions.test',
            'password' => 'password',
        ]);
        $viewer->givePermissionTo('view_ppdb');

        $this->assertTrue($policy->viewAny($viewer));
        $this->assertTrue($policy->view($viewer, $calon));
        $this->assertFalse($policy->create($viewer));
        $this->assertFalse($policy->update($viewer, $calon));
        $this->assertFalse($policy->delete($viewer, $calon));
    }

    public function test_panitia_ppdb_can_open_resource_routes_with_a_fresh_session(): void
    {
        $calon = CalonSantri::create([
            'tenant_id' => $this->tenant->id,
            'nomor_pendaftaran' => 'AUTH-PPDB-MANAGER-ROUTE-001',
            'nama' => 'Calon Uji Route Panitia',
            'tanggal_lahir' => '2012-03-02',
            'jenis_kelamin' => 'L',
            'status_pendaftaran' => 'menunggu_verifikasi',
        ]);
        $dokumen = CalonSantriDokumen::create([
            'tenant_id' => $this->tenant->id,
            'calon_santri_id' => $calon->getKey(),
            'jenis_dokumen' => 'akta',
            'file_url' => 'ppdb-doc/akta-manager-route.pdf',
            'status' => CalonSantriDokumen::STATUS_PENDING,
        ]);
        $manager = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Manager PPDB Route Terpisah',
            'email' => 'manager-route-isolated@ppdb-actions.test',
            'password' => 'password',
        ]);
        $manager->assignRole('panitia_ppdb');
        $this->actingAs($manager);

        foreach ([CalonSantriResource::class, CalonSantriDokumenResource::class, TagihanPpdbResource::class] as $resourceClass) {
            $indexPath = parse_url($resourceClass::getUrl('index', panel: 'tenant'), PHP_URL_PATH);
            $this->assertIsString($indexPath);
            $this->getTenantUrl($indexPath)->assertOk();
        }

        foreach ([
            [CalonSantriResource::class, $calon],
            [CalonSantriDokumenResource::class, $dokumen],
        ] as [$resourceClass, $record]) {
            $createPath = parse_url($resourceClass::getUrl('create', panel: 'tenant'), PHP_URL_PATH);
            $editPath = parse_url($resourceClass::getUrl('edit', ['record' => $record], panel: 'tenant'), PHP_URL_PATH);
            $this->assertIsString($createPath);
            $this->assertIsString($editPath);
            $this->getTenantUrl($createPath)->assertOk();
            $this->getTenantUrl($editPath)->assertOk();
        }
    }

    public function test_panitia_ppdb_can_open_remaining_registered_ppdb_resource_pages_directly(): void
    {
        $records = $this->createRemainingPpdbResourceRecords();
        $manager = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Manager PPDB Resource Lengkap',
            'email' => 'manager-resource-lengkap@ppdb-actions.test',
            'password' => 'password',
        ]);
        $manager->assignRole('panitia_ppdb');
        $this->actingAs($manager);

        $reportPath = parse_url(PpdbReport::getUrl(panel: 'tenant'), PHP_URL_PATH);
        $this->assertIsString($reportPath);
        $this->getTenantUrl($reportPath)->assertOk();

        foreach ([
            GelombangPpdbResource::class,
            HasilUjianResource::class,
            PaketSoalResource::class,
            UjianAttemptResource::class,
        ] as $resourceClass) {
            $indexPath = parse_url($resourceClass::getUrl('index', panel: 'tenant'), PHP_URL_PATH);
            $this->assertIsString($indexPath);
            $this->getTenantUrl($indexPath)->assertOk();
        }

        foreach ([
            GelombangPpdbResource::class,
            HasilUjianResource::class,
            PaketSoalResource::class,
        ] as $resourceClass) {
            $createPath = parse_url($resourceClass::getUrl('create', panel: 'tenant'), PHP_URL_PATH);
            $editPath = parse_url($resourceClass::getUrl('edit', ['record' => $records[$resourceClass]], panel: 'tenant'), PHP_URL_PATH);
            $this->assertIsString($createPath);
            $this->assertIsString($editPath);
            $this->getTenantUrl($createPath)->assertOk();
            $this->getTenantUrl($editPath)->assertOk();
        }
    }

    public function test_ppdb_viewer_can_read_registered_resources_but_cannot_open_mutation_pages(): void
    {
        $records = $this->createRemainingPpdbResourceRecords();
        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Viewer PPDB Resource Lengkap',
            'email' => 'viewer-resource-lengkap@ppdb-actions.test',
            'password' => 'password',
        ]);
        $viewer->givePermissionTo('view_ppdb');
        $this->actingAs($viewer);

        $reportPath = parse_url(PpdbReport::getUrl(panel: 'tenant'), PHP_URL_PATH);
        $this->assertIsString($reportPath);
        $this->getTenantUrl($reportPath)->assertOk();

        foreach ([
            GelombangPpdbResource::class,
            HasilUjianResource::class,
        ] as $resourceClass) {
            $indexPath = parse_url($resourceClass::getUrl('index', panel: 'tenant'), PHP_URL_PATH);
            $createPath = parse_url($resourceClass::getUrl('create', panel: 'tenant'), PHP_URL_PATH);
            $editPath = parse_url($resourceClass::getUrl('edit', ['record' => $records[$resourceClass]], panel: 'tenant'), PHP_URL_PATH);
            $this->assertIsString($indexPath);
            $this->assertIsString($createPath);
            $this->assertIsString($editPath);
            $this->getTenantUrl($indexPath)->assertOk();
            $this->getTenantUrl($createPath)->assertRedirect("http://{$this->host}/admin");
            $this->getTenantUrl($editPath)->assertRedirect("http://{$this->host}/admin");
        }

        foreach ([PaketSoalResource::class, UjianAttemptResource::class] as $resourceClass) {
            $indexPath = parse_url($resourceClass::getUrl('index', panel: 'tenant'), PHP_URL_PATH);
            $this->assertIsString($indexPath);
            $this->getTenantUrl($indexPath)->assertRedirect("http://{$this->host}/admin");
        }
    }

    /** @return array<class-string, Model> */
    private function createRemainingPpdbResourceRecords(): array
    {
        $calon = CalonSantri::create([
            'tenant_id' => $this->tenant->id,
            'nomor_pendaftaran' => 'AUTH-PPDB-RESOURCE-'.str()->random(8),
            'nama' => 'Calon Uji Resource PPDB',
            'tanggal_lahir' => '2012-03-01',
            'jenis_kelamin' => 'L',
            'status_pendaftaran' => 'menunggu_verifikasi',
        ]);

        return [
            GelombangPpdbResource::class => GelombangPpdb::create([
                'tenant_id' => $this->tenant->id,
                'nama' => 'Gelombang Uji '.str()->random(6),
                'tahun_ajaran' => '2026/2027',
            ]),
            HasilUjianResource::class => HasilUjian::create([
                'tenant_id' => $this->tenant->id,
                'calon_santri_id' => $calon->getKey(),
                'kategori_ujian' => 'Tulis',
                'nilai' => 80,
            ]),
            PaketSoalResource::class => PaketSoal::create([
                'tenant_id' => $this->tenant->id,
                'nama' => 'Paket Uji '.str()->random(6),
                'kategori_ujian' => 'Tulis',
            ]),
        ];
    }

    public function test_viewer_is_denied_ppdb_create_edit_routes_while_manager_pages_are_authorized(): void
    {
        $calon = CalonSantri::create([
            'tenant_id' => $this->tenant->id,
            'nomor_pendaftaran' => 'AUTH-PPDB-ROUTE-001',
            'nama' => 'Calon Uji Route PPDB',
            'tanggal_lahir' => '2012-03-01',
            'jenis_kelamin' => 'P',
            'status_pendaftaran' => 'menunggu_verifikasi',
        ]);
        $dokumen = CalonSantriDokumen::create([
            'tenant_id' => $this->tenant->id,
            'calon_santri_id' => $calon->getKey(),
            'jenis_dokumen' => 'akta',
            'file_url' => 'ppdb-doc/akta-route.pdf',
            'status' => CalonSantriDokumen::STATUS_PENDING,
        ]);

        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Viewer PPDB Route',
            'email' => 'viewer-route@ppdb-actions.test',
            'password' => 'password',
        ]);
        $viewer->givePermissionTo('view_ppdb');
        $this->actingAs($viewer);

        foreach ([
            [CalonSantriResource::class, $calon],
            [CalonSantriDokumenResource::class, $dokumen],
        ] as [$resourceClass, $record]) {
            $createPath = parse_url($resourceClass::getUrl('create', panel: 'tenant'), PHP_URL_PATH);
            $editPath = parse_url($resourceClass::getUrl('edit', ['record' => $record], panel: 'tenant'), PHP_URL_PATH);
            $this->assertIsString($createPath);
            $this->assertIsString($editPath);
            $this->getTenantUrl($createPath)->assertRedirect("http://{$this->host}/admin");
            $this->getTenantUrl($editPath)->assertRedirect("http://{$this->host}/admin");
        }

        tenancy()->initialize($this->tenant);
        $manager = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Manager PPDB Route',
            'email' => 'manager-route@ppdb-actions.test',
            'password' => 'password',
        ]);
        $manager->assignRole('panitia_ppdb');
        $this->assertTrue($manager->can('manage_ppdb'));
        $this->actingAs($manager);

        $this->assertTrue(CalonSantriResource::canAccess());
        $this->assertTrue(CalonSantriResource::canCreate());
        $this->assertTrue(CalonSantriResource::canEdit($calon));
        $this->assertTrue(CalonSantriDokumenResource::canAccess());
        $this->assertTrue(CalonSantriDokumenResource::canCreate());
        $this->assertTrue(CalonSantriDokumenResource::canEdit($dokumen));
        $this->assertTrue(TagihanPpdbResource::canAccess());

        Livewire::test(CreateCalonSantri::class)->assertOk();
        Livewire::test(EditCalonSantri::class, ['record' => $calon->getKey()])->assertOk();
        Livewire::test(CreateCalonSantriDokumen::class)->assertOk();
        Livewire::test(EditCalonSantriDokumen::class, ['record' => $dokumen->getKey()])->assertOk();
    }

    private function getTenantUrl(string $path): TestResponse
    {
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
