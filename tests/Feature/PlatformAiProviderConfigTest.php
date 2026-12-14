<?php

namespace Tests\Feature;

use App\Filament\Resources\PlatformAiProviderConfigs\PlatformAiProviderConfigResource;
use App\Filament\Resources\PlatformAiProviderConfigs\Pages\CreatePlatformAiProviderConfig;
use App\Filament\Resources\PlatformAiProviderConfigs\Pages\EditPlatformAiProviderConfig;
use App\Filament\Resources\PlatformAiProviderConfigs\Pages\ListPlatformAiProviderConfigs;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\AI\Models\AiTenantProviderConfig;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

/** Akses server-side registry provider AI tenant tetap khusus platform. */
class PlatformAiProviderConfigTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady([
            'users',
            'tenants',
            'domains',
            'ai_tenant_provider_config',
            'roles',
            'permissions',
            'model_has_roles',
            'model_has_permissions',
            'role_has_permissions',
        ]);
        $this->truncatePpdbTables([
            'ai_tenant_provider_config',
            'model_has_permissions',
            'model_has_roles',
            'domains',
            'tenants',
            'users',
            'role_has_permissions',
            'roles',
            'permissions',
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function tearDown(): void
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        parent::tearDown();
    }

    public function test_platform_superadmin_dapat_mengelola_registry_provider(): void
    {
        $role = Role::findOrCreate('super_admin', 'web');
        $user = $this->centralUser('ai-provider-super@platform.test');
        $user->assignRole($role);

        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->assertTrue($user->isPlatformSuperAdmin());
        $this->assertTrue(PlatformAiProviderConfigResource::canAccess());
        $this->assertTrue(PlatformAiProviderConfigResource::canCreate());
        // Surface user-facing pusat sudah memakai Theme 1; resource Filament
        // lama sengaja tidak didaftarkan pada panel admin.
        $this->assertNotContains(
            PlatformAiProviderConfigResource::class,
            app('filament')->getPanel('admin')->getResources(),
        );

        $this->get('/platform/platform-ai-provider-configs')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/AiProviderConfigs')
                ->where('mode', 'list'));

        Livewire::test(ListPlatformAiProviderConfigs::class)
            ->assertSee('Buat provider AI tenant');
    }

    public function test_akun_non_superadmin_dan_tenant_ditolak(): void
    {
        $platformStaff = $this->centralUser('ai-provider-staff@platform.test');
        $this->actingAs($platformStaff);
        $this->assertFalse(PlatformAiProviderConfigResource::canAccess());

        $tenant = $this->createTestTenant('ai-provider-tenant', 'Tenant AI Provider', 'ai-provider-tenant.localhost');
        $tenantUser = User::withoutGlobalScopes()->create([
            'name' => 'Admin Tenant',
            'email' => 'ai-provider-tenant@test.local',
            'password' => 'kata-sandi-uji',
            'tenant_id' => $tenant->id,
        ]);

        $this->actingAs($tenantUser);
        $this->assertFalse($tenantUser->isPlatformSuperAdmin());
        $this->assertFalse(PlatformAiProviderConfigResource::canAccess());
    }

    public function test_form_menolak_endpoint_di_luar_allowlist_tanpa_membuat_registry(): void
    {
        $this->signInPlatformSuperadmin('ai-provider-policy@platform.test');
        $tenant = $this->createTestTenant('ai-provider-policy-tenant', 'Tenant Policy AI');

        $component = Livewire::test(CreatePlatformAiProviderConfig::class)
            ->fillForm([
                'tenant_id' => $tenant->id,
                'provider' => 'compatible',
                'endpoint' => 'https://evil.example.net/v1',
                'api_key' => 'secret-provider-key',
                'models' => ['ekonomis' => 'tenant-model'],
                'is_enabled' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['endpoint']);

        $this->assertDatabaseMissing('ai_tenant_provider_config', [
            'tenant_id' => $tenant->id,
        ], 'pgsql');
    }

    public function test_form_menyimpan_endpoint_yang_diizinkan_dan_api_key_terenkripsi(): void
    {
        config()->set('ai.gateway.tenant_provider.allowed_hosts', ['*.example.test']);
        $this->signInPlatformSuperadmin('ai-provider-allowed@platform.test');
        $tenant = $this->createTestTenant('ai-provider-allowed-tenant', 'Tenant Allowed AI');

        $component = Livewire::test(CreatePlatformAiProviderConfig::class)
            ->set('data.tenant_id', $tenant->id)
            ->set('data.provider', 'compatible')
            ->set('data.endpoint', 'https://provider.example.test/v1')
            ->set('data.api_key', 'secret-provider-key')
            ->set('data.models', ['ekonomis' => 'tenant-model'])
            ->set('data.is_enabled', true);

        $component
            ->assertFormSet([
                'tenant_id' => $tenant->id,
                'endpoint' => 'https://provider.example.test/v1',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $config = AiTenantProviderConfig::query()->where('tenant_id', $tenant->id)->firstOrFail();

        $this->assertSame('https://provider.example.test/v1', $config->endpoint);
        $this->assertSame('secret-provider-key', $config->api_key);
        $this->assertNotSame('secret-provider-key', (string) DB::connection('pgsql')->table('ai_tenant_provider_config')->where('tenant_id', $tenant->id)->value('api_key'));
    }

    public function test_edit_provider_mempertahankan_api_key_dan_perubahan_tidak_kembali_ke_default(): void
    {
        config()->set('ai.gateway.tenant_provider.allowed_hosts', ['*.example.test']);
        $this->signInPlatformSuperadmin('ai-provider-edit@platform.test');
        $tenant = $this->createTestTenant('ai-provider-edit-tenant', 'Tenant Edit AI');

        $config = AiTenantProviderConfig::create([
            'tenant_id' => $tenant->id,
            'provider' => 'compatible',
            'endpoint' => 'https://provider.example.test/v1',
            'api_key' => 'secret-provider-key',
            'models' => ['ekonomis' => 'model-awal'],
            'is_enabled' => true,
        ]);

        Livewire::test(EditPlatformAiProviderConfig::class, ['record' => $config->getKey()])
            ->set('data.endpoint', 'https://provider-baru.example.test/v1')
            ->set('data.models', ['ekonomis' => 'model-baru'])
            ->set('data.is_enabled', false)
            ->set('data.api_key', null)
            ->call('save')
            ->assertHasNoFormErrors();

        $saved = $config->fresh();

        $this->assertNotNull($saved);
        $this->assertSame('https://provider-baru.example.test/v1', $saved->endpoint);
        $this->assertSame(['ekonomis' => 'model-baru'], $saved->models);
        $this->assertFalse($saved->is_enabled);
        $this->assertSame('secret-provider-key', $saved->api_key);
    }

    public function test_list_provider_memuat_nama_tenant_tanpa_lazy_loading(): void
    {
        $this->signInPlatformSuperadmin('ai-provider-list@platform.test');
        $tenant = $this->createTestTenant('ai-provider-list-tenant', 'Tenant List AI');

        AiTenantProviderConfig::create([
            'tenant_id' => $tenant->id,
            'provider' => 'compatible',
            'endpoint' => 'https://provider.example.test/v1',
            'api_key' => 'secret-provider-key',
            'models' => ['ekonomis' => 'model-list'],
            'is_enabled' => true,
        ]);

        Livewire::test(ListPlatformAiProviderConfigs::class)
            ->assertSee('Tenant List AI');
    }

    public function test_workspace_provider_custom_menyimpan_konfigurasi_dan_mempertahankan_api_key(): void
    {
        config()->set('ai.gateway.tenant_provider.allowed_hosts', ['*.example.test']);
        $admin = $this->signInPlatformSuperadmin('ai-provider-workspace@platform.test');
        $tenant = $this->createTestTenant('ai-provider-workspace-tenant', 'Tenant Workspace AI');

        $this->actingAs($admin)->get('/platform/platform-ai-provider-configs')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/AiProviderConfigs')
                ->where('mode', 'list'));

        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/platform-ai-provider-configs', [
            'tenant_id' => $tenant->id,
            'provider' => 'compatible',
            'endpoint' => 'https://provider.example.test/v1',
            'api_key' => 'workspace-secret-key',
            'models' => ['ekonomis' => 'model-ekonomis', 'standar' => 'model-standar'],
            'is_enabled' => true,
        ])->assertRedirect('/platform/platform-ai-provider-configs');

        $config = AiTenantProviderConfig::query()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame('workspace-secret-key', $config->api_key);

        $this->actingAs($admin)->get('/platform/platform-ai-provider-configs/'.$config->id.'/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/AiProviderConfigs')
                ->where('mode', 'edit')
                ->where('record.has_api_key', true)
                ->missing('record.api_key'));

        $this->withTestingCsrfToken()->actingAs($admin)->patch('/platform/platform-ai-provider-configs/'.$config->id, [
            'tenant_id' => $tenant->id,
            'provider' => 'compatible',
            'endpoint' => 'https://provider-baru.example.test/v1',
            'models' => ['ekonomis' => 'model-baru'],
            'is_enabled' => false,
        ])->assertRedirect('/platform/platform-ai-provider-configs/'.$config->id.'/edit');

        $saved = $config->fresh();
        $this->assertSame('https://provider-baru.example.test/v1', $saved->endpoint);
        $this->assertSame(['ekonomis' => 'model-baru'], $saved->models);
        $this->assertSame('workspace-secret-key', $saved->api_key);
        $this->assertFalse($saved->is_enabled);
    }

    public function test_workspace_provider_tenant_ditolak_dari_registry_pusat(): void
    {
        $tenant = $this->createTestTenant('ai-provider-boundary-'.bin2hex(random_bytes(3)), 'Tenant Provider Boundary');
        $tenantUser = User::withoutGlobalScopes()->create([
            'name' => 'Admin Tenant',
            'email' => 'ai-provider-boundary-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => $tenant->id,
        ]);

        $this->actingAs($tenantUser)->get('/platform/platform-ai-provider-configs')->assertForbidden();
    }

    private function signInPlatformSuperadmin(string $email): User
    {
        $role = Role::findOrCreate('super_admin', 'web');
        $user = $this->centralUser($email);
        $user->assignRole($role);

        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        return $user;
    }

    private function centralUser(string $email): User
    {
        return User::withoutGlobalScopes()->create([
            'name' => $email,
            'email' => $email,
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
    }
}
