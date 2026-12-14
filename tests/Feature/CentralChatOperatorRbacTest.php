<?php

namespace Tests\Feature;

use App\Filament\Pages\PlatformChatResponseStatistics;
use App\Filament\Resources\CentralChatConversations\CentralChatConversationResource;
use App\Models\User;
use App\Support\CentralChatAccess;
use Filament\Facades\Filament;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class CentralChatOperatorRbacTest extends TestCase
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

        Permission::findOrCreate(CentralChatAccess::OPERATOR, 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_role_customer_service_dapat_membuka_inbox_statistik_dan_panel_pusat(): void
    {
        $operator = $this->centralUser('customer-service@platform.test');
        $role = Role::findOrCreate('customer_service', 'web');
        $role->givePermissionTo(CentralChatAccess::OPERATOR);
        $operator->assignRole($role);

        $this->actingAs($operator);

        $this->assertTrue(CentralChatAccess::can($operator));
        $this->assertTrue($operator->canAccessPanel(app('filament')->getPanel('admin')));
        $this->assertTrue(CentralChatConversationResource::canAccess());
        $this->assertTrue(PlatformChatResponseStatistics::canAccess());
        $this->assertSame('Customer Service', CentralChatConversationResource::getNavigationGroup());
        $this->assertSame('Customer Service', PlatformChatResponseStatistics::getNavigationGroup());
    }

    public function test_operator_cs_tidak_mendapatkan_izin_knowledge_secara_otomatis(): void
    {
        $operator = $this->centralUser('customer-service-no-knowledge@platform.test');
        $operator->givePermissionTo(CentralChatAccess::OPERATOR);

        $this->assertFalse($operator->can('central_chat.knowledge'));
    }

    public function test_akun_tenant_dengan_permission_yang_sama_tetap_ditolak(): void
    {
        $tenant = $this->createTestTenant('central-chat-operator-tenant', 'Tenant Operator', 'central-chat-operator.localhost');
        $operator = User::withoutGlobalScopes()->create([
            'name' => 'Operator Tenant',
            'email' => 'customer-service-tenant@platform.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => $tenant->id,
        ]);
        $operator->givePermissionTo(CentralChatAccess::OPERATOR);

        $this->actingAs($operator);

        $this->assertFalse(CentralChatAccess::can($operator));
        $this->assertFalse(CentralChatConversationResource::canAccess());
        $this->assertFalse(PlatformChatResponseStatistics::canAccess());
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
