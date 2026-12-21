<?php

namespace Tests\Feature;

use App\Filament\Resources\Approval\ApprovalRuleResource;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Testing\TestResponse;
use Modules\Core\Models\ApprovalRule;
use Modules\Kesantrian\Models\PermintaanPerubahanStatusSantri;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class ApprovalRuleTenantAccessTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenantA;

    private string $hostA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'users', 'roles', 'permissions', 'role_has_permissions',
            'model_has_roles', 'model_has_permissions', 'approval_rule', 'approval_request',
            'audit_log',
        ]);
        $this->truncatePpdbTables(['approval_request', 'approval_rule', 'domains', 'tenants']);

        $this->tenantA = $this->createRuntimeTenant('approval-rule-a', 'Pesantren Approval A');
        $this->hostA = $this->tenantA->id.'.pesantren.online';
        $this->tenantA->domains()->update(['domain' => $this->hostA]);
        tenancy()->initialize($this->tenantA);
        $this->seedTenantRow($this->tenantA);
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

    public function test_institution_admin_can_manage_own_rules_but_not_other_tenant_rules(): void
    {
        $admin = $this->userWithRole('admin_pesantren', 'admin-a@approval.test');
        $this->actingAs($admin);

        $ruleA = $this->createRule('Aturan tenant A');
        $this->assertTrue(ApprovalRuleResource::canAccess());
        $this->getResourcePath($ruleA->getKey())->assertOk();

        $this->app['auth']->forgetGuards();
        tenancy()->end();
        $tenantB = $this->createRuntimeTenant('approval-rule-b', 'Pesantren Approval B');
        $tenantB->domains()->update(['domain' => $tenantB->id.'.pesantren.online']);
        tenancy()->initialize($tenantB);
        $this->seedTenantRow($tenantB);
        $ruleB = $this->createRule('Aturan tenant B');
        $ruleBOnly = $this->createRule('Aturan tenant B saja');

        tenancy()->end();
        tenancy()->initialize($this->tenantA);
        $this->assertSame([$ruleA->getKey()], ApprovalRule::query()->pluck('id')->all());
        $this->actingAs($admin);

        // Tenant databases can reuse numeric IDs. A colliding ID must resolve
        // only to tenant A's record, never expose tenant B's content.
        $collision = $this->getResourcePath($ruleB->getKey());
        $collision->assertOk()->assertSee('Aturan tenant A')->assertDontSee('Aturan tenant B');
        tenancy()->initialize($this->tenantA);
        $this->getResourcePath($ruleBOnly->getKey())->assertNotFound();
    }

    public function test_pengguna_tanpa_izin_kelola_approval_tidak_dapat_membuka_resource(): void
    {
        $viewer = $this->userWithRole('guru', 'guru@approval.test');
        $this->actingAs($viewer);

        $this->assertFalse(ApprovalRuleResource::canAccess());

        $response = $this->getResourcePath(null);
        $this->assertContains($response->getStatusCode(), [302, 403]);
    }

    private function userWithRole(string $role, string $email): User
    {
        $user = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Uji '.$role,
            'email' => $email,
            'password' => 'password',
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function createRule(string $name): ApprovalRule
    {
        return ApprovalRule::query()->create([
            'approvable_type' => PermintaanPerubahanStatusSantri::class,
            'nama' => $name,
            'field' => 'transition_code',
            'operator' => '=',
            'nilai' => 1,
            'approver_role' => 'kepala',
            'mode' => 'wajib',
            'urutan' => 1,
            'aktif' => true,
        ]);
    }

    private function getResourcePath(?int $recordId): TestResponse
    {
        $url = ApprovalRuleResource::getUrl(
            $recordId === null ? 'index' : 'edit',
            $recordId === null ? [] : ['record' => $recordId],
        );
        $path = parse_url($url, PHP_URL_PATH);
        $this->assertIsString($path);

        if (tenancy()->initialized) {
            tenancy()->end();
        }

        $response = $this->call('GET', 'http://'.$this->hostA.$path, [], [], [], [
            'HTTP_HOST' => $this->hostA,
            'SERVER_NAME' => $this->hostA,
        ]);

        if (tenancy()->initialized) {
            tenancy()->end();
        }

        return $response;
    }
}
