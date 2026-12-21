<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Testing\TestResponse;
use Modules\Kesantrian\Filament\Resources\PenempatanKelas\PenempatanKelasResource;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PenempatanKelasResourceAccessTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenant;

    private string $host;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'users', 'roles', 'permissions', 'role_has_permissions', 'model_has_roles', 'model_has_permissions',
            'santri', 'kelas', 'penempatan_kelas',
        ]);
        $this->truncatePpdbTables(['domains', 'tenants']);

        $this->tenant = $this->createRuntimeTenant('penempatan-access', 'Pesantren Akses Penempatan');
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

    public function test_read_only_santri_role_cannot_open_penempatan_route_directly(): void
    {
        $viewer = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Viewer Santri',
            'email' => 'viewer@penempatan-access.test',
            'password' => 'password',
        ]);
        $viewer->givePermissionTo('view_santri');
        $this->actingAs($viewer);

        $this->assertFalse(PenempatanKelasResource::canAccess());
        $response = $this->getTenantUrl(parse_url(PenempatanKelasResource::getUrl(), PHP_URL_PATH));
        $response->assertRedirect("http://{$this->host}/admin");

        $createPath = parse_url(PenempatanKelasResource::getUrl('create'), PHP_URL_PATH);
        $this->assertIsString($createPath);
        $this->getTenantUrl($createPath)->assertRedirect("http://{$this->host}/admin");
    }

    public function test_santri_manager_can_open_penempatan_route(): void
    {
        $manager = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Pengelola Santri',
            'email' => 'manager@penempatan-access.test',
            'password' => 'password',
        ]);
        $manager->givePermissionTo('manage_santri');
        $this->actingAs($manager);

        $this->assertTrue(PenempatanKelasResource::canAccess());
        $response = $this->getTenantUrl(parse_url(PenempatanKelasResource::getUrl(), PHP_URL_PATH));
        $response->assertOk();

        $createPath = parse_url(PenempatanKelasResource::getUrl('create'), PHP_URL_PATH);
        $this->assertIsString($createPath);
        $this->getTenantUrl($createPath)->assertOk();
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
