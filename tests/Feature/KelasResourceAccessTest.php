<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Kesantrian\Filament\Resources\Kelas\KelasResource;
use Modules\Kesantrian\Filament\Resources\Kelas\Pages\ListKelas;
use Modules\Kesantrian\Models\Kelas;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class KelasResourceAccessTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenant;

    private string $host;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'users', 'roles', 'permissions', 'role_has_permissions', 'model_has_roles', 'model_has_permissions',
            'kelas', 'santri', 'lembaga',
        ]);
        $this->truncatePpdbTables(['domains', 'tenants']);

        $this->tenant = $this->createRuntimeTenant('kelas-access', 'Pesantren Akses Kelas');
        $this->host = "{$this->tenant->id}.pesantren.online";
        $this->tenant->domains()->update(['domain' => $this->host]);
        tenancy()->initialize($this->tenant);
        $this->seedTenantRow($this->tenant);
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('tenant'));
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        parent::tearDown();
    }

    public function test_read_only_academic_user_cannot_delete_a_class_or_invoke_template_mutation(): void
    {
        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Viewer Akademik',
            'email' => 'viewer@kelas-access.test',
            'password' => 'password',
        ]);
        $viewer->givePermissionTo('view_akademik');
        $this->actingAs($viewer);

        $kelas = new Kelas;
        $this->assertTrue(KelasResource::canAccess());
        $this->assertFalse(KelasResource::canCreate());
        $this->assertFalse(KelasResource::canEdit($kelas));
        $this->assertFalse(KelasResource::canDelete($kelas));

        Livewire::test(ListKelas::class)
            ->call('mountAction', 'terapkanTemplateKesetaraan')
            ->assertSet('mountedActions', []);
    }

    public function test_academic_manager_can_create_edit_and_delete_a_class(): void
    {
        $manager = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Pengelola Akademik',
            'email' => 'manager@kelas-access.test',
            'password' => 'password',
        ]);
        $manager->givePermissionTo('manage_akademik');
        $this->actingAs($manager);

        $kelas = new Kelas;
        $this->assertTrue(KelasResource::canAccess());
        $this->assertTrue(KelasResource::canCreate());
        $this->assertTrue(KelasResource::canEdit($kelas));
        $this->assertTrue(KelasResource::canDelete($kelas));
    }
}
