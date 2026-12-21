<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Testing\TestResponse;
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

    private Kelas $kelas;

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

        $this->kelas = Kelas::create([
            'tenant_id' => $this->tenant->id,
            'nama_kelas' => 'VII-ACCESS',
            'tingkat' => '7',
            'capacity' => 30,
        ]);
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

        $this->getTenantUrl(parse_url(KelasResource::getUrl('index'), PHP_URL_PATH))->assertOk();
        $this->getTenantUrl(parse_url(KelasResource::getUrl('create'), PHP_URL_PATH))
            ->assertRedirect("http://{$this->host}/admin");
        $this->getTenantUrl(parse_url(KelasResource::getUrl('edit', ['record' => $this->kelas]), PHP_URL_PATH))
            ->assertRedirect("http://{$this->host}/admin");

        tenancy()->initialize($this->tenant);

        Livewire::test(ListKelas::class)
            ->call('mountAction', 'terapkanTemplateKesetaraan')
            ->assertSet('mountedActions', []);

        foreach (['edit', 'delete'] as $action) {
            Livewire::test(ListKelas::class)
                ->call('mountTableAction', $action, (string) $this->kelas->getKey())
                ->assertSet('mountedActions', [])
                ->call('callMountedTableAction');
        }

        $this->assertDatabaseHas('kelas', ['id' => $this->kelas->getKey()], 'tenant');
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

        $this->getTenantUrl(parse_url(KelasResource::getUrl('create'), PHP_URL_PATH))->assertOk();
        $this->getTenantUrl(parse_url(KelasResource::getUrl('edit', ['record' => $this->kelas]), PHP_URL_PATH))->assertOk();
    }

    private function getTenantUrl(string|false|null $path): TestResponse
    {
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
