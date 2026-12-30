<?php

namespace Tests\Feature;

use App\Models\ModuleRegistry;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Services\ModuleService;
use Database\Seeders\ModuleRegistrySeeder;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformModuleCatalogUiTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'roles', 'permissions', 'model_has_roles', 'role_has_permissions',
            'tenants', 'tenant_modules', 'module_registry', 'audit_logs',
        ]);
        $this->truncatePpdbTables([
            'tenant_modules', 'module_registry', 'model_has_roles', 'role_has_permissions',
            'tenants', 'users', 'roles', 'permissions', 'audit_logs',
        ]);
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(ModuleRegistrySeeder::class);
    }

    public function test_superadmin_melihat_versi_prasyarat_dan_tenant_terdampak(): void
    {
        $admin = $this->makeUser('catalog-admin-'.bin2hex(random_bytes(3)).'@pesantren.test', null, 'super_admin');
        $tenant = $this->makeTenant('catalog-tenant-'.bin2hex(random_bytes(3)), 'Mitra Katalog Uji');
        $module = ModuleRegistry::query()->where('key', 'pajak')->firstOrFail();
        TenantModule::query()->create([
            'tenant_id' => $tenant->getKey(),
            'module_name' => 'pajak',
            'is_active' => true,
            'installed_at' => now(),
            'configured_at' => now(),
        ]);

        $this->actingAs($admin)->get('/platform/katalog-modul')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/ModuleCatalog')
                ->where('navigation.2.label', 'Katalog Modul')
                ->where('modules', function ($modules) use ($tenant, $module): bool {
                    $pajak = collect($modules)->firstWhere('key', 'pajak');

                    return (int) $pajak['id'] === (int) $module->getKey()
                        && $pajak['version'] === '1.0.0'
                        && str_contains($pajak['description'], 'pajak')
                        && str_contains($pajak['primary_users'], 'Bendahara')
                        && $pajak['specification_status'] === 'partial'
                        && $pajak['specification_status_label'] === 'Sebagian'
                        && $pajak['support_profile'] === 'Belum ditetapkan per profil pesantren.'
                        && str_contains($pajak['delivery_decision'], 'Belum ditetapkan')
                        && count($pajak['known_gaps']) === 3
                        && in_array('Buku Besar (Akuntansi)', $pajak['prerequisites'], true)
                        && $pajak['affected_tenants']['count'] === 1
                        && $pajak['affected_tenants']['items'][0]['id'] === $tenant->getKey();
                }));
    }

    public function test_perubahan_katalog_membutuhkan_konfirmasi_server(): void
    {
        $admin = $this->makeUser('catalog-confirm-'.bin2hex(random_bytes(3)).'@pesantren.test', null, 'super_admin');
        $module = ModuleRegistry::query()->where('key', 'ppdb')->firstOrFail();
        $this->authenticateSensitiveActions($admin);

        $this->withTestingCsrfToken()->actingAs($admin)
            ->patch('/platform/katalog-modul/'.$module->getKey(), [
                'status' => 'development',
                'version' => '2.0.0',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('confirmation');

        $this->assertSame('released', $module->fresh()->status);
        $this->assertSame('1.0.0', $module->fresh()->version);
    }

    public function test_perubahan_katalog_mencatat_audit_dan_tidak_mematikan_tenant_otomatis(): void
    {
        $admin = $this->makeUser('catalog-update-'.bin2hex(random_bytes(3)).'@pesantren.test', null, 'super_admin');
        $tenant = $this->makeTenant('catalog-update-'.bin2hex(random_bytes(3)), 'Mitra Dampak Katalog');
        $module = ModuleRegistry::query()->where('key', 'ppdb')->firstOrFail();
        TenantModule::query()->create([
            'tenant_id' => $tenant->getKey(),
            'module_name' => 'ppdb',
            'is_active' => true,
            'installed_at' => now(),
            'configured_at' => now(),
        ]);
        $this->authenticateSensitiveActions($admin);

        $this->withTestingCsrfToken()->actingAs($admin)
            ->patch('/platform/katalog-modul/'.$module->getKey(), [
                'status' => 'development',
                'version' => '2.0.0',
                'availability_note' => 'Pilot internal sampai verifikasi selesai.',
                'confirmation' => 'TERAPKAN',
            ])
            ->assertRedirect('/platform/katalog-modul')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('module_registry', [
            'id' => $module->getKey(),
            'status' => 'development',
            'version' => '2.0.0',
        ]);
        $this->assertDatabaseHas('tenant_modules', [
            'tenant_id' => $tenant->getKey(),
            'module_name' => 'ppdb',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'module_registry.updated',
            'subject_id' => $module->getKey(),
        ]);
    }

    public function test_status_modul_inti_tidak_dapat_diturunkan(): void
    {
        $admin = $this->makeUser('catalog-core-'.bin2hex(random_bytes(3)).'@pesantren.test', null, 'super_admin');
        $module = ModuleRegistry::query()->where('key', 'core')->firstOrFail();
        $this->authenticateSensitiveActions($admin);

        $this->withTestingCsrfToken()->actingAs($admin)
            ->patch('/platform/katalog-modul/'.$module->getKey(), [
                'status' => 'planned',
                'version' => '2.0.0',
                'confirmation' => 'TERAPKAN',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('status');

        $this->assertSame('released', $module->fresh()->status);
    }

    public function test_status_pilot_hanya_terlihat_di_sandbox_dan_tidak_membuka_tenant_nyata(): void
    {
        $admin = $this->makeUser('catalog-pilot-'.bin2hex(random_bytes(3)).'@pesantren.test', null, 'super_admin');
        $tenant = $this->makeTenant('catalog-pilot-'.bin2hex(random_bytes(3)), 'Mitra Pilot Nyata');
        $sandbox = $this->makeTenant('demo', 'Sandbox Demo');
        $module = ModuleRegistry::query()->where('key', 'ppdb')->firstOrFail();
        $this->authenticateSensitiveActions($admin);

        $this->withTestingCsrfToken()->actingAs($admin)
            ->patch('/platform/katalog-modul/'.$module->getKey(), [
                'status' => 'pilot',
                'version' => 'pilot-2026-12',
                'confirmation' => 'TERAPKAN',
            ])
            ->assertRedirect('/platform/katalog-modul');

        $service = app(ModuleService::class);
        $this->assertFalse($service->isVisibleForTenant('ppdb', $tenant));
        $this->assertTrue($service->isVisibleForTenant('ppdb', $sandbox));
    }

    public function test_staf_tenant_tidak_dapat_mengelola_katalog_pusat(): void
    {
        $tenant = $this->makeTenant('catalog-guard-'.bin2hex(random_bytes(3)), 'Mitra Guard Katalog');
        $tenantUser = $this->makeUser('catalog-tenant-user-'.bin2hex(random_bytes(3)).'@pesantren.test', $tenant->getKey(), 'super_admin');

        $this->actingAs($tenantUser)->get('/platform/katalog-modul')->assertForbidden();
    }

    private function makeTenant(string $id, string $name): Tenant
    {
        return Tenant::withoutEvents(fn () => Tenant::query()->create([
            'id' => $id,
            'name' => $name,
            'is_active' => true,
            'status' => 'active',
            'data' => json_encode([]),
        ]));
    }

    private function makeUser(string $email, ?string $tenantId, string $role): User
    {
        $user = User::withoutGlobalScopes()->create([
            'name' => 'Operator Katalog Uji',
            'email' => $email,
            'tenant_id' => $tenantId,
            'password' => 'kata-sandi-uji',
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function authenticateSensitiveActions(User $operator): void
    {
        $this->from('/platform')->actingAs($operator)->withTestingCsrfToken()
            ->post('/platform/security/step-up/verify', ['current_password' => 'kata-sandi-uji'])
            ->assertRedirect('/platform');
    }
}
