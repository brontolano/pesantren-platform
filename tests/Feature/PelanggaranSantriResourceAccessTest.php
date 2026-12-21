<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Modules\Kesantrian\Filament\Resources\PelanggaranSantri\Pages\ListPelanggaranSantri;
use Modules\Kesantrian\Filament\Resources\PelanggaranSantri\PelanggaranSantriResource;
use Modules\Kesantrian\Models\JenisPelanggaran;
use Modules\Kesantrian\Models\PelanggaranSantri;
use Modules\Kesantrian\Models\Santri;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PelanggaranSantriResourceAccessTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenant;

    private string $host;

    /** @var array<string, PelanggaranSantri> */
    private array $pelanggaran = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'users', 'roles', 'permissions', 'role_has_permissions', 'model_has_roles', 'model_has_permissions',
            'santri', 'jenis_pelanggaran', 'pelanggaran_santri', 'sanksi_santri',
        ]);
        $this->truncatePpdbTables(['domains', 'tenants']);

        $this->tenant = $this->createRuntimeTenant('pelanggaran-access', 'Pesantren Akses Catatan Kedisiplinan');
        $this->host = "{$this->tenant->id}.pesantren.online";
        $this->tenant->domains()->update(['domain' => $this->host]);
        tenancy()->initialize($this->tenant);
        $this->seedTenantRow($this->tenant);
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('tenant'));

        $santri = Santri::create([
            'tenant_id' => $this->tenant->id,
            'nis' => 'SIS-AUTH-001',
            'nama' => 'Santri Sintetis Akses',
            'tanggal_lahir' => '2011-01-01',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);
        $jenis = JenisPelanggaran::create([
            'tenant_id' => $this->tenant->id,
            'nama' => 'Jenis Sintetis Akses',
            'kategori' => 'ringan',
            'poin' => 1,
            'aktif' => true,
        ]);
        $pencatat = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Pencatat Sintetis',
            'email' => 'pencatat@pelanggaran-access.test',
            'password' => 'password',
        ]);

        foreach (['verifikasi' => 'dicatat', 'sanksi' => 'diverifikasi', 'selesaikan' => 'sanksi_dijalankan', 'batalkan' => 'dicatat'] as $label => $status) {
            $this->pelanggaran[$label] = PelanggaranSantri::create([
                'tenant_id' => $this->tenant->id,
                'santri_id' => $santri->getKey(),
                'jenis_pelanggaran_id' => $jenis->getKey(),
                'waktu_kejadian' => now(),
                'kronologi' => 'Catatan uji sintetis '.$label,
                'pencatat_id' => $pencatat->getKey(),
                'status' => $status,
            ]);
        }
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        parent::tearDown();
    }

    public function test_read_only_user_cannot_invoke_discipline_mutations_by_direct_action_request(): void
    {
        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Viewer Kedisiplinan',
            'email' => 'viewer@pelanggaran-access.test',
            'password' => 'password',
        ]);
        $viewer->givePermissionTo('view_kedisiplinan');
        $this->actingAs($viewer);

        foreach ([
            'verifikasi' => $this->pelanggaran['verifikasi'],
            'catatSanksi' => $this->pelanggaran['sanksi'],
            'selesaikan' => $this->pelanggaran['selesaikan'],
            'batalkan' => $this->pelanggaran['batalkan'],
        ] as $action => $record) {
            Livewire::test(ListPelanggaranSantri::class)
                ->call('mountTableAction', $action, (string) $record->getKey())
                ->assertSet('mountedActions', [])
                ->call('callMountedTableAction');
        }

        $this->assertSame('dicatat', $this->pelanggaran['verifikasi']->fresh()->status);
        $this->assertSame('diverifikasi', $this->pelanggaran['sanksi']->fresh()->status);
        $this->assertSame('sanksi_dijalankan', $this->pelanggaran['selesaikan']->fresh()->status);
        $this->assertSame('dicatat', $this->pelanggaran['batalkan']->fresh()->status);
        $this->assertDatabaseCount('sanksi_santri', 0, 'tenant');
    }

    public function test_read_only_user_can_read_discipline_records_but_cannot_open_create_route(): void
    {
        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Viewer Kedisiplinan Route',
            'email' => 'viewer-route@pelanggaran-access.test',
            'password' => 'password',
        ]);
        $viewer->givePermissionTo('view_kedisiplinan');
        $this->actingAs($viewer);

        $this->getResourcePath('index')->assertOk();
        $this->actingAs($viewer);
        $this->getResourcePath('view', ['record' => $this->pelanggaran['verifikasi']])->assertOk();
        $this->actingAs($viewer);
        $this->getResourcePath('create')->assertRedirect("http://{$this->host}/admin");
    }

    public function test_discipline_manager_can_open_discipline_create_route(): void
    {
        $manager = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Pengelola Kedisiplinan Route',
            'email' => 'manager-route@pelanggaran-access.test',
            'password' => 'password',
        ]);
        $manager->givePermissionTo('manage_kedisiplinan');
        $this->actingAs($manager);

        $this->getResourcePath('index')->assertOk();
        $this->actingAs($manager);
        $this->getResourcePath('create')->assertOk();
    }

    /** @param array<string, mixed> $parameters */
    private function getResourcePath(string $page, array $parameters = []): TestResponse
    {
        $path = parse_url(PelanggaranSantriResource::getUrl($page, $parameters), PHP_URL_PATH);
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
