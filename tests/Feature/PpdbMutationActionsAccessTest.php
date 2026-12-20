<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\ModuleRegistrySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\PPDB\Filament\Resources\CalonSantriDokumenResource;
use Modules\PPDB\Filament\Resources\CalonSantriResource;
use Modules\PPDB\Filament\Resources\TagihanPpdbResource;
use Modules\PPDB\Filament\Resources\CalonSantri\Pages\ListCalonSantri;
use Modules\PPDB\Filament\Resources\CalonSantriDokumen\Pages\ListCalonSantriDokumen;
use Modules\PPDB\Filament\Resources\TagihanPpdb\Pages\ListTagihanPpdb;
use Modules\PPDB\Models\CalonSantri;
use Modules\PPDB\Models\CalonSantriDokumen;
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

    private function getTenantUrl(string $path): \Illuminate\Testing\TestResponse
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
