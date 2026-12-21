<?php

namespace Tests\Feature;

use App\Filament\Resources\Santri\SantriResource;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Testing\TestResponse;
use Modules\Kesantrian\Models\Santri;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class SantriResourceAccessTest extends TestCase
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
            'model_has_roles', 'model_has_permissions', 'santri', 'kelas', 'lembaga',
        ]);
        $this->truncatePpdbTables(['domains', 'tenants']);

        $this->tenant = $this->createRuntimeTenant('santri-access', 'Pesantren Akses Santri');
        $this->host = "{$this->tenant->id}.pesantren.online";
        $this->tenant->domains()->update(['domain' => $this->host]);
        tenancy()->initialize($this->tenant);
        $this->seedTenantRow($this->tenant);
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('tenant'));

        $this->santri = Santri::create([
            'tenant_id' => $this->tenant->id,
            'nis' => 'SAN-ACCESS-001',
            'nama' => 'Santri Sintetis Akses Halaman',
            'tanggal_lahir' => '2012-01-01',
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

    public function test_read_only_santri_role_can_read_but_cannot_open_mutation_pages_directly(): void
    {
        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Viewer Santri',
            'email' => 'viewer@santri-access.test',
            'password' => 'password',
        ]);
        $viewer->givePermissionTo('view_santri');
        $this->actingAs($viewer);

        $this->assertTrue(SantriResource::canAccess());
        $this->assertFalse(SantriResource::canCreate());
        $this->assertFalse(SantriResource::canEdit($this->santri));

        $this->getResourcePath()->assertOk();
        $this->getResourcePath('view', ['record' => $this->santri])->assertOk();
        $this->getResourcePath('create')->assertRedirect("http://{$this->host}/admin");
        $this->getResourcePath('edit', ['record' => $this->santri])->assertRedirect("http://{$this->host}/admin");
    }

    public function test_santri_manager_can_open_create_and_edit_pages(): void
    {
        $manager = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Pengelola Santri',
            'email' => 'manager@santri-access.test',
            'password' => 'password',
        ]);
        $manager->givePermissionTo('manage_santri');
        $this->actingAs($manager);

        $this->assertTrue(SantriResource::canAccess());
        $this->assertTrue(SantriResource::canCreate());
        $this->assertTrue(SantriResource::canEdit($this->santri));

        $this->getResourcePath('create')->assertOk();
        $this->getResourcePath('edit', ['record' => $this->santri])->assertOk();
    }

    /** @param array<string, mixed> $parameters */
    private function getResourcePath(string $page = 'index', array $parameters = []): TestResponse
    {
        $url = SantriResource::getUrl($page, $parameters);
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
