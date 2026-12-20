<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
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
    }
}
