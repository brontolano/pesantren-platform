<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\InitializeTenancyForApiRequests;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

/**
 * API tema tenant harus menginisialisasi tenancy sebelum Sanctum dan model
 * Setting berjalan. Central host dan token tenant lain tidak boleh menembus
 * endpoint yang hanya ditujukan untuk tenant aktif.
 */
class ThemeApiTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    /** @var list<string> */
    private array $createdTenantIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'users', 'roles', 'permissions',
            'model_has_roles', 'model_has_permissions', 'personal_access_tokens', 'settings',
        ]);
        $this->truncatePpdbTables(['domains', 'tenants']);
    }

    protected function tearDown(): void
    {
        try {
            if (tenancy()->initialized) {
                tenancy()->end();
            }

            foreach (array_unique($this->createdTenantIds) as $tenantId) {
                $this->cleanupProvisionedTenantDatabase($tenantId);
            }

            if ($this->createdTenantIds !== []) {
                $tenantIds = array_unique($this->createdTenantIds);
                DB::table('domains')->whereIn('tenant_id', $tenantIds)->delete();
                DB::table('tenants')->whereIn('id', $tenantIds)->delete();
            }
        } finally {
            parent::tearDown();
        }
    }

    public function test_theme_api_resolves_tenant_before_auth_and_writes_only_active_tenant(): void
    {
        [$tenantA, $tokenA] = $this->createTenantApiUser('theme-api-a');
        [$tenantB] = $this->createTenantApiUser('theme-api-b');

        $headers = [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer '.$tokenA,
        ];
        $hostA = $tenantA->id.'.localhost';
        $hostB = $tenantB->id.'.localhost';

        $this->assertFalse(tenancy()->initialized);
        $this->assertSame('pgsql', config('database.default'));
        $this->assertContains(
            InitializeTenancyForApiRequests::class,
            app('router')->getMiddlewareGroups()['api'],
        );

        $tenantThemes = $this->getJson("http://{$hostA}/api/tenant/themes", $headers);
        $this->assertSame(200, $tenantThemes->status(), $tenantThemes->getContent());
        $tenantThemes->assertJsonStructure([
            'current_theme', 'current_color', 'themes', 'categories', 'applicable_colors',
        ]);

        // Central host tidak boleh mengakses endpoint tenant meskipun token
        // valid; konteks tenant harus ditentukan oleh host sebelum auth.
        $this->getJson('http://localhost/api/tenant/themes', $headers)
            ->assertNotFound();

        // Token yang dibuat di database tenant A tidak berlaku pada tenant B.
        $this->getJson("http://{$hostB}/api/tenant/themes", $headers)
            ->assertUnauthorized();

        $this->putJson("http://{$hostA}/api/tenant/theme-settings", [
            'theme' => 'nord',
            'color' => 'bawaan',
        ], $headers)
            ->assertOk()
            ->assertJsonPath('current_theme', 'nord')
            ->assertJsonPath('current_color', 'nord');

        tenancy()->initialize($tenantA);
        $themeSetting = Setting::query()->where('key', 'panel_theme')->firstOrFail();
        $this->assertSame(
            'nord',
            $themeSetting->value['text'] ?? null,
        );
        tenancy()->end();
    }

    /** @return array{0: Tenant, 1: string} */
    private function createTenantApiUser(string $prefix): array
    {
        $tenant = $this->createRuntimeTenant($prefix, 'Pesantren '.strtoupper($prefix));
        $this->createdTenantIds[] = $tenant->id;
        tenancy()->initialize($tenant);
        $this->assertSame('tenant', config('database.default'));
        $this->assertTrue(Schema::connection('tenant')->hasTable('personal_access_tokens'));
        $this->seedTenantRow($tenant);
        Artisan::call('db:seed', [
            '--class' => RolesAndPermissionsSeeder::class,
            '--force' => true,
        ]);

        $user = User::create([
            'name' => 'Admin '.strtoupper($prefix),
            'email' => $prefix.'@theme-api.test',
            'password' => 'password',
        ]);
        $user->assignRole('admin_pesantren');
        $token = $user->createToken('theme-api')->plainTextToken;
        tenancy()->end();

        return [$tenant, $token];
    }
}
