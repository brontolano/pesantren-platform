<?php

namespace Tests\Feature;

use App\Filament\Resources\Santri\Pages\ListSantri;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Kesantrian\Models\Santri;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

/**
 * Regresi untuk keluhan owner "kenapa di santri tidak ada import?".
 *
 * Empty-state SantriResource menjanjikan "Mulai dengan mengimpor data dari
 * Excel" tetapi tombolnya hilang setelah refactor PR #206 (trait dipasang ke 21
 * resource lain, Santri terlewat). Tes ini memastikan aksi Import + Unduh
 * Template benar-benar terpasang di halaman List Santri dan modal/template-nya
 * terbangun tanpa error — bukan hanya trait-nya yang benar secara terpisah.
 */
class SantriImportUiTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'users', 'roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'santri', 'kelas',
        ]);
        $this->truncatePpdbTables(['domains', 'tenants']);

        $this->tenant = $this->createRuntimeTenant('santriui', 'Pesantren Import Santri');
        tenancy()->initialize($this->tenant);
        $this->seedTenantRow($this->tenant);
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('tenant'));

        $admin = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id, 'name' => 'Admin', 'email' => 'a@santriui.test', 'password' => 'x12345678',
        ]);
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        parent::tearDown();
    }

    public function test_aksi_import_santri_terpasang_di_halaman_list(): void
    {
        Livewire::test(ListSantri::class)
            ->assertActionExists('importSantri')
            ->assertActionExists('importSantriTemplate');
    }

    public function test_unduh_template_santri_menghasilkan_xlsx(): void
    {
        Livewire::test(ListSantri::class)
            ->callAction('importSantriTemplate')
            ->assertFileDownloaded('template-import-santri.xlsx');
    }

    public function test_modal_import_santri_mount_tanpa_error(): void
    {
        // Mount modal import → membangun schema termasuk Section pemetaan kolom
        // (closure visible/options dieksekusi) — memastikan tak ada error konstruksi.
        Livewire::test(ListSantri::class)
            ->mountAction('importSantri')
            ->assertActionMounted('importSantri');
    }

    public function test_role_baca_tidak_dapat_memasang_aksi_import_santri(): void
    {
        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Petugas Baca Impor',
            'email' => 'viewer-import@santriui.test',
            'password' => 'x12345678',
        ]);
        $viewer->givePermissionTo('view_santri');
        $this->actingAs($viewer);

        Livewire::test(ListSantri::class)
            ->assertActionHidden('importSantri')
            ->assertActionHidden('importSantriTemplate')
            // Panggil method Livewire langsung untuk melewati visibility tombol.
            ->call('mountAction', 'importSantri')
            ->assertSet('mountedActions', [])
            ->call('mountAction', 'importSantriTemplate')
            ->assertSet('mountedActions', []);

        $this->assertSame(0, Santri::count());
    }

    public function test_export_lengkap_santri_hanya_tersedia_untuk_pengelola(): void
    {
        $santri = Santri::create([
            'tenant_id' => $this->tenant->id,
            'nis' => 'SEC-001',
            'nama' => 'Santri Sintetis Akses',
            'tanggal_lahir' => '2012-01-01',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);

        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Petugas Baca Santri',
            'email' => 'viewer@santriui.test',
            'password' => 'x12345678',
        ]);
        $viewer->givePermissionTo('view_santri');
        $this->actingAs($viewer);

        Livewire::test(ListSantri::class)
            ->assertActionHidden('exportSantri')
            ->assertActionHidden(TestAction::make('kirim_kredensial')->table($santri))
            ->assertActionHidden(TestAction::make('ubah_status_aktif_cuti')->table($santri))
            ->assertActionHidden(TestAction::make('mutasi_keluar')->table($santri));

        // Lewati visibility UI dan panggil method server secara langsung.
        Livewire::test(ListSantri::class)
            ->call('mountAction', 'exportSantri')
            ->assertSet('mountedActions', []);
        foreach (['edit', 'delete', 'kirim_kredensial', 'ubah_status_aktif_cuti', 'mutasi_keluar'] as $action) {
            Livewire::test(ListSantri::class)
                ->call('mountTableAction', $action, (string) $santri->getKey())
                ->assertSet('mountedActions', [])
                ->call('callMountedTableAction');
        }
        $this->assertDatabaseHas('santri', ['id' => $santri->getKey()]);

        $manager = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Pengelola Santri',
            'email' => 'manager@santriui.test',
            'password' => 'x12345678',
        ]);
        $manager->givePermissionTo('manage_santri');
        $this->actingAs($manager);

        Livewire::test(ListSantri::class)
            ->assertActionVisible('exportSantri')
            ->assertActionVisible(TestAction::make('kirim_kredensial')->table($santri))
            ->assertActionVisible(TestAction::make('ubah_status_aktif_cuti')->table($santri))
            ->assertActionVisible(TestAction::make('mutasi_keluar')->table($santri));
    }
}
