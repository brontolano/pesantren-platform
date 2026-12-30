<?php

namespace Tests\Feature;

use App\Models\ModuleRegistry;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use Database\Seeders\ModuleRegistrySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformTenantModuleActivationUiTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'roles', 'permissions', 'model_has_roles', 'role_has_permissions',
            'tenants', 'tenant_modules', 'module_registry', 'audit_logs', 'platform_operator_sessions',
        ]);
        $this->truncatePpdbTables([
            'tenant_modules', 'module_registry', 'model_has_roles', 'role_has_permissions',
            'tenants', 'users', 'roles', 'permissions', 'audit_logs', 'platform_operator_sessions',
        ]);
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(ModuleRegistrySeeder::class);
    }

    public function test_workspace_aktivasi_theme_1_merender_katalog_tiga_kategori(): void
    {
        $admin = $this->makeUser('modules-ui-admin-'.bin2hex(random_bytes(3)).'@pesantren.test', null, 'super_admin');
        $tenant = $this->makeTenant('modules-ui-'.bin2hex(random_bytes(3)), 'Mitra Modul Uji');

        $this->actingAs($admin)->get('/platform/tenants/'.$tenant->getKey().'/modules')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/ModuleActivation')
                ->where('tenant.name', 'Mitra Modul Uji')
                ->where('modules.0.key', 'core')
                ->where('modules.0.active', true)
                ->where('modules.0.editable', false)
                ->where('modules.5.key', 'ppdb')
                ->where('modules.5.editable', true)
                ->where('modules', function ($modules): bool {
                    $pajak = collect($modules)->firstWhere('key', 'pajak');

                    return in_array('Buku Besar (Akuntansi)', $pajak['prerequisites'] ?? [], true)
                        && is_array($pajak['required_steps'] ?? null);
                }));

        $this->assertSame(5, ModuleRegistry::query()->where('is_core', true)->count());
        $this->assertSame(1, ModuleRegistry::query()->where('status', 'development')->count());
    }

    public function test_server_hanya_menyimpan_modul_released_dan_mengabaikan_core_development(): void
    {
        $admin = $this->makeUser('modules-save-admin-'.bin2hex(random_bytes(3)).'@pesantren.test', null, 'super_admin');
        $tenant = $this->makeTenant('modules-save-'.bin2hex(random_bytes(3)), 'Mitra Simpan Modul');

        $this->authenticateSensitiveActions($admin);
        $this->withTestingCsrfToken()->actingAs($admin)->patch('/platform/tenants/'.$tenant->getKey().'/modules', [
            'modules' => [
                'ppdb' => true,
                'ai' => true,
                'core' => false,
                'file_storage' => true,
            ],
        ])->assertRedirect('/platform/tenants/'.$tenant->getKey().'/modules');

        $this->assertDatabaseHas('tenant_modules', ['tenant_id' => $tenant->getKey(), 'module_name' => 'ppdb', 'is_active' => true]);
        $this->assertDatabaseHas('tenant_modules', ['tenant_id' => $tenant->getKey(), 'module_name' => 'ai', 'is_active' => true]);
        $this->assertDatabaseMissing('tenant_modules', ['tenant_id' => $tenant->getKey(), 'module_name' => 'core']);
        $this->assertDatabaseMissing('tenant_modules', ['tenant_id' => $tenant->getKey(), 'module_name' => 'file_storage']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'tenant.modules_synced', 'subject_id' => $tenant->getKey()]);
    }

    public function test_akun_tenant_dan_operator_biasa_tidak_dapat_mengatur_modul_pusat(): void
    {
        $tenant = $this->makeTenant('modules-guard-'.bin2hex(random_bytes(3)), 'Mitra Guard Modul');
        $tenantUser = $this->makeUser('modules-tenant-'.bin2hex(random_bytes(3)).'@pesantren.test', $tenant->getKey(), 'super_admin');
        $operator = $this->makeUser('modules-operator-'.bin2hex(random_bytes(3)).'@pesantren.test', null, 'customer_service');

        $this->actingAs($tenantUser)->get('/platform/tenants/'.$tenant->getKey().'/modules')->assertForbidden();
        $this->app['session']->invalidate();
        $this->app['session']->regenerateToken();
        $this->withTestingCsrfToken()->actingAs($operator)->patch('/platform/tenants/'.$tenant->getKey().'/modules', ['modules' => ['ppdb' => true]])->assertForbidden();
    }

    public function test_menonaktifkan_modul_tidak_menghapus_jejak_tanggal_instalasi(): void
    {
        $admin = $this->makeUser('modules-toggle-admin-'.bin2hex(random_bytes(3)).'@pesantren.test', null, 'super_admin');
        $tenant = $this->makeTenant('modules-toggle-'.bin2hex(random_bytes(3)), 'Mitra Toggle Modul');

        $this->authenticateSensitiveActions($admin);
        $this->withTestingCsrfToken()->actingAs($admin)->patch('/platform/tenants/'.$tenant->getKey().'/modules', ['modules' => ['ppdb' => true]])->assertRedirect();
        $installedAt = TenantModule::query()->where('tenant_id', $tenant->getKey())->where('module_name', 'ppdb')->firstOrFail()->installed_at?->toIso8601String();
        $this->assertNotNull($installedAt);

        $this->withTestingCsrfToken()->actingAs($admin)->patch('/platform/tenants/'.$tenant->getKey().'/modules', ['modules' => ['ppdb' => false]])->assertRedirect();
        $this->assertDatabaseHas('tenant_modules', ['tenant_id' => $tenant->getKey(), 'module_name' => 'ppdb', 'is_active' => false]);
        $this->assertSame($installedAt, TenantModule::query()->where('tenant_id', $tenant->getKey())->where('module_name', 'ppdb')->firstOrFail()->installed_at?->toIso8601String());
    }

    public function test_aktivasi_modul_ditolak_bila_prasyarat_belum_aktif_dan_diterima_bila_dikirim_bersama(): void
    {
        $admin = $this->makeUser('modules-dependency-admin-'.bin2hex(random_bytes(3)).'@pesantren.test', null, 'super_admin');
        $tenant = $this->makeTenant('modules-dependency-'.bin2hex(random_bytes(3)), 'Mitra Dependency Modul');

        $this->authenticateSensitiveActions($admin);
        $this->withTestingCsrfToken()->actingAs($admin)
            ->patch('/platform/tenants/'.$tenant->getKey().'/modules', ['modules' => ['pajak' => true]])
            ->assertRedirect('/platform/tenants/'.$tenant->getKey().'/modules')
            ->assertSessionHas('warning', fn (string $message): bool => str_contains($message, 'Pajak') && str_contains($message, 'Buku Besar (Akuntansi)'));
        $this->assertDatabaseMissing('tenant_modules', ['tenant_id' => $tenant->getKey(), 'module_name' => 'pajak', 'is_active' => true]);

        $this->withTestingCsrfToken()->actingAs($admin)
            ->patch('/platform/tenants/'.$tenant->getKey().'/modules', ['modules' => ['ledger' => true, 'pajak' => true]])
            ->assertRedirect('/platform/tenants/'.$tenant->getKey().'/modules');
        $this->assertDatabaseHas('tenant_modules', ['tenant_id' => $tenant->getKey(), 'module_name' => 'ledger', 'is_active' => true]);
        $this->assertDatabaseHas('tenant_modules', ['tenant_id' => $tenant->getKey(), 'module_name' => 'pajak', 'is_active' => true]);
    }

    public function test_prasyarat_tidak_dapat_dimatikan_selama_modul_turunannya_tetap_aktif(): void
    {
        $admin = $this->makeUser('modules-dependency-disable-'.bin2hex(random_bytes(3)).'@pesantren.test', null, 'super_admin');
        $tenant = $this->makeTenant('modules-dependency-disable-'.bin2hex(random_bytes(3)), 'Mitra Prasyarat Modul');

        foreach (['ledger', 'pajak'] as $key) {
            TenantModule::query()->create([
                'tenant_id' => $tenant->getKey(),
                'module_name' => $key,
                'is_active' => true,
                'installed_at' => now(),
                'configured_at' => now(),
            ]);
        }

        $this->authenticateSensitiveActions($admin);
        $this->withTestingCsrfToken()->actingAs($admin)
            ->patch('/platform/tenants/'.$tenant->getKey().'/modules', [
                'modules' => ['ledger' => false, 'pajak' => true],
            ])
            ->assertRedirect('/platform/tenants/'.$tenant->getKey().'/modules')
            ->assertSessionHas('warning', fn (string $message): bool => str_contains($message, 'Buku Besar (Akuntansi)') && str_contains($message, 'Pajak'));

        $this->assertDatabaseHas('tenant_modules', ['tenant_id' => $tenant->getKey(), 'module_name' => 'ledger', 'is_active' => true]);
        $this->assertDatabaseHas('tenant_modules', ['tenant_id' => $tenant->getKey(), 'module_name' => 'pajak', 'is_active' => true]);

        $this->withTestingCsrfToken()->actingAs($admin)
            ->patch('/platform/tenants/'.$tenant->getKey().'/modules', [
                'modules' => ['ledger' => false, 'pajak' => false],
            ])
            ->assertRedirect('/platform/tenants/'.$tenant->getKey().'/modules');

        $this->assertDatabaseHas('tenant_modules', ['tenant_id' => $tenant->getKey(), 'module_name' => 'ledger', 'is_active' => false]);
        $this->assertDatabaseHas('tenant_modules', ['tenant_id' => $tenant->getKey(), 'module_name' => 'pajak', 'is_active' => false]);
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
            'name' => 'Operator Modul Uji',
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
