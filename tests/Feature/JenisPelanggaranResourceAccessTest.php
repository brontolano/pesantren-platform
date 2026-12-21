<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Modules\Kesantrian\Filament\Resources\JenisPelanggaran\JenisPelanggaranResource;
use Modules\Kesantrian\Filament\Resources\JenisPelanggaran\Pages\ListJenisPelanggaran;
use Modules\Kesantrian\Models\JenisPelanggaran;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class JenisPelanggaranResourceAccessTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenant;

    private string $host;

    private JenisPelanggaran $jenis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'users', 'roles', 'permissions', 'role_has_permissions', 'model_has_roles', 'model_has_permissions',
            'jenis_pelanggaran',
        ]);
        $this->truncatePpdbTables(['domains', 'tenants']);

        $this->tenant = $this->createRuntimeTenant('jenis-pelanggaran-access', 'Pesantren Akses Kedisiplinan');
        $this->host = "{$this->tenant->id}.pesantren.online";
        $this->tenant->domains()->update(['domain' => $this->host]);
        tenancy()->initialize($this->tenant);
        $this->seedTenantRow($this->tenant);
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('tenant'));

        $this->jenis = JenisPelanggaran::create([
            'tenant_id' => $this->tenant->id,
            'nama' => 'Jenis Sintetis Akses',
            'kategori' => 'ringan',
            'poin' => 1,
            'aktif' => true,
        ]);
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        parent::tearDown();
    }

    public function test_read_only_user_cannot_edit_or_delete_a_violation_type_by_direct_action_request(): void
    {
        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Viewer Kedisiplinan',
            'email' => 'viewer@jenis-pelanggaran.test',
            'password' => 'password',
        ]);
        $viewer->givePermissionTo('view_kedisiplinan');
        $this->actingAs($viewer);

        $this->assertTrue(JenisPelanggaranResource::canAccess());
        $this->assertFalse(JenisPelanggaranResource::canEdit($this->jenis));
        $this->assertFalse(JenisPelanggaranResource::canDelete($this->jenis));

        foreach (['edit', 'delete'] as $action) {
            Livewire::test(ListJenisPelanggaran::class)
                ->call('mountTableAction', $action, (string) $this->jenis->getKey())
                ->assertSet('mountedActions', [])
                ->call('callMountedTableAction');
        }

        $this->assertDatabaseHas('jenis_pelanggaran', ['id' => $this->jenis->getKey()], 'tenant');
    }

    public function test_read_only_user_can_open_the_list_but_not_create_or_edit_a_violation_type(): void
    {
        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Viewer Kedisiplinan Route',
            'email' => 'viewer-route@jenis-pelanggaran.test',
            'password' => 'password',
        ]);
        $viewer->givePermissionTo('view_kedisiplinan');
        $this->actingAs($viewer);

        $this->getResourcePath('index')->assertOk();
        $this->actingAs($viewer);
        $this->getResourcePath('create')->assertRedirect("http://{$this->host}/admin");
        $this->actingAs($viewer);
        $this->getResourcePath('edit', ['record' => $this->jenis])->assertRedirect("http://{$this->host}/admin");
    }

    public function test_discipline_manager_can_open_violation_type_mutation_routes(): void
    {
        $manager = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Pengelola Kedisiplinan Route',
            'email' => 'manager-route@jenis-pelanggaran.test',
            'password' => 'password',
        ]);
        $manager->givePermissionTo('manage_kedisiplinan');
        $this->actingAs($manager);

        $this->getResourcePath('index')->assertOk();
        $this->actingAs($manager);
        $this->getResourcePath('create')->assertOk();
        $this->actingAs($manager);
        $this->getResourcePath('edit', ['record' => $this->jenis])->assertOk();
    }

    /** @param array<string, mixed> $parameters */
    private function getResourcePath(string $page, array $parameters = []): TestResponse
    {
        $path = parse_url(JenisPelanggaranResource::getUrl($page, $parameters), PHP_URL_PATH);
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
