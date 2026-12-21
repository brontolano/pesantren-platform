<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Modules\Kesantrian\Filament\Resources\Alumni\AlumniResource;
use Modules\Kesantrian\Filament\Resources\Alumni\Pages\ListAlumni;
use Modules\Kesantrian\Models\Alumni;
use Modules\Kesantrian\Models\Santri;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class AlumniResourceAccessTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenant;

    private string $host;

    private Alumni $alumni;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'users', 'roles', 'permissions', 'role_has_permissions',
            'model_has_roles', 'model_has_permissions', 'santri', 'alumni', 'lembaga',
        ]);
        $this->truncatePpdbTables(['domains', 'tenants']);

        $this->tenant = $this->createRuntimeTenant('alumni-access', 'Pesantren Alumni Akses');
        $this->host = "{$this->tenant->id}.pesantren.online";
        $this->tenant->domains()->update(['domain' => $this->host]);
        tenancy()->initialize($this->tenant);
        $this->seedTenantRow($this->tenant);
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('tenant'));

        $santri = Santri::create([
            'tenant_id' => $this->tenant->id,
            'nis' => 'ALM-001',
            'nama' => 'Santri Alumni Sintetis',
            'tanggal_lahir' => '2010-01-01',
            'jenis_kelamin' => 'L',
            'status' => 'lulus',
        ]);
        $this->alumni = Alumni::create([
            'tenant_id' => $this->tenant->id,
            'santri_id' => $santri->id,
            'tahun_lulus' => '2026',
        ]);
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        parent::tearDown();
    }

    public function test_read_only_alumni_role_cannot_edit_or_run_mutating_actions(): void
    {
        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Petugas Baca Alumni',
            'email' => 'viewer@alumni-access.test',
            'password' => 'x12345678',
        ]);
        $viewer->givePermissionTo('view_alumni');
        $this->actingAs($viewer);

        $this->assertTrue(AlumniResource::canAccess());
        $this->assertFalse(AlumniResource::canEdit($this->alumni));
        $this->assertFalse(AlumniResource::canCreate());
        $this->assertFalse(AlumniResource::canDelete($this->alumni));

        Livewire::test(ListAlumni::class)
            ->assertActionHidden('proses_kelulusan')
            ->assertActionHidden(TestAction::make('terbitkan_syahadah')->table($this->alumni));

        // Uji request server langsung agar otorisasi tidak bergantung pada
        // tombol yang disembunyikan di UI.
        Livewire::test(ListAlumni::class)
            ->call('mountAction', 'proses_kelulusan')
            ->assertSet('mountedActions', []);
        Livewire::test(ListAlumni::class)
            ->call('mountTableAction', 'terbitkan_syahadah', (string) $this->alumni->getKey())
            ->assertSet('mountedActions', []);
        Livewire::test(ListAlumni::class)
            ->call('mountTableAction', 'edit', (string) $this->alumni->getKey())
            ->assertSet('mountedActions', [])
            ->call('callMountedTableAction');
        $this->assertDatabaseHas('alumni', ['id' => $this->alumni->getKey()], 'tenant');

        $indexPath = parse_url(AlumniResource::getUrl('index'), PHP_URL_PATH);
        $editPath = parse_url(AlumniResource::getUrl('edit', ['record' => $this->alumni]), PHP_URL_PATH);
        $this->assertIsString($indexPath);
        $this->assertIsString($editPath);
        $this->getTenantUrl($indexPath)->assertOk();
        $this->getTenantUrl($editPath)->assertRedirect("http://{$this->host}/admin");
    }

    public function test_alumni_manager_can_run_graduation_and_certificate_actions(): void
    {
        $manager = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Pengelola Alumni',
            'email' => 'manager@alumni-access.test',
            'password' => 'x12345678',
        ]);
        $manager->givePermissionTo('manage_alumni');
        $this->actingAs($manager);

        $this->assertTrue(AlumniResource::canAccess());
        $this->assertTrue(AlumniResource::canEdit($this->alumni));
        $this->assertFalse(AlumniResource::canCreate());
        $this->assertFalse(AlumniResource::canDelete($this->alumni));

        Livewire::test(ListAlumni::class)
            ->assertActionVisible('proses_kelulusan')
            ->assertActionVisible(TestAction::make('terbitkan_syahadah')->table($this->alumni));

        $editPath = parse_url(AlumniResource::getUrl('edit', ['record' => $this->alumni]), PHP_URL_PATH);
        $this->assertIsString($editPath);
        $this->getTenantUrl($editPath)->assertOk();
    }

    public function test_alumni_document_routes_use_alumni_permissions(): void
    {
        $this->alumni->forceFill([
            'nomor_syahadah' => 'SYH/2026/001',
            'nomor_ijazah' => 'IJ/2026/001',
        ])->save();

        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Pembaca Dokumen Alumni',
            'email' => 'viewer-docs@alumni-access.test',
            'password' => 'x12345678',
        ]);
        $viewer->givePermissionTo('view_alumni');
        $this->actingAs($viewer);

        $syahadah = $this->getTenantUrl("/admin/akademik/export/syahadah/{$this->alumni->getKey()}/print");
        $syahadah->assertOk();
        $this->actingAs($viewer);
        $ijazah = $this->getTenantUrl("/admin/akademik/export/ijazah/{$this->alumni->getKey()}/print?jenis=muadalah&jenjang=ula");

        $ijazah->assertOk();
    }

    public function test_santri_view_permission_alone_cannot_print_alumni_documents(): void
    {
        $this->alumni->forceFill([
            'nomor_syahadah' => 'SYH/2026/002',
            'nomor_ijazah' => 'IJ/2026/002',
        ])->save();

        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Pembaca Santri Tanpa Izin Alumni',
            'email' => 'viewer-santri@alumni-access.test',
            'password' => 'x12345678',
        ]);
        $viewer->givePermissionTo('view_santri');
        $this->actingAs($viewer);

        $syahadah = $this->getTenantUrl("/admin/akademik/export/syahadah/{$this->alumni->getKey()}/print");
        $syahadah->assertRedirect("http://{$this->host}/admin");
        $this->actingAs($viewer);
        $ijazah = $this->getTenantUrl("/admin/akademik/export/ijazah/{$this->alumni->getKey()}/print?jenis=muadalah&jenjang=ula");

        $ijazah->assertRedirect("http://{$this->host}/admin");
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
