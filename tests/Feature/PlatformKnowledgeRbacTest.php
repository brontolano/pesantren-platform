<?php

namespace Tests\Feature;

use App\Filament\Pages\PlatformKnowledge;
use App\Models\User;
use App\Support\CentralChatKnowledgeAccess;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformKnowledgeRbacTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions', 'model_has_roles',
            'model_has_permissions', 'role_has_permissions',
        ]);
        $this->truncatePpdbTables([
            'model_has_permissions', 'model_has_roles', 'role_has_permissions',
            'domains', 'tenants', 'users', 'roles', 'permissions',
        ]);

        Permission::findOrCreate(CentralChatKnowledgeAccess::MANAGE, 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_operator_pusat_dengan_permission_dapat_membuka_knowledge(): void
    {
        $operator = $this->centralUser('knowledge-operator@platform.test', [CentralChatKnowledgeAccess::MANAGE]);

        $this->actingAs($operator);

        $this->assertTrue($operator->canAccessPanel(app('filament')->getPanel('admin')));
        $this->assertTrue(PlatformKnowledge::canAccess());
    }

    public function test_operator_tanpa_permission_dan_superadmin_tenant_ditolak(): void
    {
        $operator = $this->centralUser('knowledge-no-permission@platform.test');
        $this->actingAs($operator);
        $this->assertFalse(PlatformKnowledge::canAccess());

        $superAdminRole = Role::findOrCreate('super_admin', 'web');
        $tenant = $this->createTestTenant('knowledge-rbac-tenant', 'Tenant Knowledge RBAC', 'knowledge-rbac-tenant.localhost');
        $tenantSuperAdmin = User::withoutGlobalScopes()->create([
            'name' => 'Super Tenant Knowledge',
            'email' => 'knowledge-super@tenant.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => $tenant->id,
        ]);
        $tenantSuperAdmin->assignRole($superAdminRole);

        $this->actingAs($tenantSuperAdmin);
        $this->assertFalse(CentralChatKnowledgeAccess::can($tenantSuperAdmin));
        $this->assertFalse(PlatformKnowledge::canAccess());
    }

    public function test_superadmin_platform_tetap_memiliki_bypass(): void
    {
        $platform = $this->centralUser('knowledge-super@platform.test');
        $platform->assignRole(Role::findOrCreate('super_admin', 'web'));

        $this->actingAs($platform);

        $this->assertTrue(CentralChatKnowledgeAccess::can($platform));
        $this->assertTrue(PlatformKnowledge::canAccess());
    }

    public function test_action_server_side_menolak_operator_tanpa_permission(): void
    {
        $operator = $this->centralUser('knowledge-action-denied@platform.test');
        $this->actingAs($operator);

        $page = app(PlatformKnowledge::class);
        $page->draftTitle = 'Tidak boleh';
        $page->draftContent = 'Action ini harus berhenti di guard server.';

        $this->expectException(HttpException::class);
        $page->saveDraft();
    }

    /** @param list<string> $permissions */
    private function centralUser(string $email, array $permissions = []): User
    {
        $user = User::withoutGlobalScopes()->create([
            'name' => $email,
            'email' => $email,
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);

        if ($permissions !== []) {
            $user->givePermissionTo($permissions);
        }

        return $user;
    }
}
