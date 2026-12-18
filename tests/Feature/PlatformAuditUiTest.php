<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformAuditUiTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions', 'model_has_roles', 'model_has_permissions',
            'role_has_permissions', 'audit_logs',
        ]);
        $this->truncatePpdbTables([
            'audit_logs', 'model_has_roles', 'model_has_permissions', 'role_has_permissions', 'domains',
            'tenants', 'users', 'roles', 'permissions',
        ]);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_superadmin_melihat_hanya_ledger_pusat_tanpa_metadata_sensitif(): void
    {
        $admin = $this->admin('central-audit');
        $tenant = $this->createTestTenant('audit-'.bin2hex(random_bytes(3)), 'Tenant Audit Uji');

        AuditLog::withoutGlobalScopes()->create([
            'tenant_id' => null,
            'user_id' => $admin->id,
            'action' => 'platform.audit.central-test',
            'subject_type' => User::class,
            'subject_id' => (string) $admin->id,
            'ip_address' => '198.51.100.55',
            'user_agent' => 'SENSITIVE-CANARY-USER-AGENT',
            'metadata' => ['private_marker' => 'SENSITIVE-CANARY-METADATA'],
        ]);
        AuditLog::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'user_id' => null,
            'action' => 'tenant.audit.private-test',
            'subject_type' => User::class,
            'subject_id' => 'tenant-user',
            'ip_address' => '198.51.100.56',
            'user_agent' => 'TENANT-PRIVATE-CANARY',
            'metadata' => ['private_marker' => 'TENANT-PRIVATE-CANARY'],
        ]);

        $response = $this->actingAs($admin)->get('/platform/audit');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Audit')
                ->where('logs.data.0.action', 'platform.audit.central-test')
                ->where('logs.data.0.actor', $admin->name)
                ->where('summary.total', 1));

        $response->assertDontSee('tenant.audit.private-test')
            ->assertDontSee('198.51.100.55')
            ->assertDontSee('198.51.100.56')
            ->assertDontSee('SENSITIVE-CANARY-USER-AGENT')
            ->assertDontSee('SENSITIVE-CANARY-METADATA')
            ->assertDontSee('TENANT-PRIVATE-CANARY');
    }

    public function test_operator_pusat_dan_pengguna_tenant_ditolak_dari_ledger(): void
    {
        $operator = $this->user('audit-operator');
        $tenant = $this->createTestTenant('audit-boundary-'.bin2hex(random_bytes(3)), 'Tenant Audit Boundary');
        $tenantUser = User::withoutGlobalScopes()->create([
            'name' => 'Staf Tenant Audit',
            'email' => 'audit-tenant-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => $tenant->id,
        ]);

        $this->actingAs($operator)->get('/platform/audit')->assertForbidden();
        $this->actingAs($tenantUser)->get('/platform/audit')->assertForbidden();
    }

    private function admin(string $prefix): User
    {
        $admin = $this->user($prefix);
        $admin->assignRole('super_admin');

        return $admin;
    }

    private function user(string $prefix): User
    {
        return User::withoutGlobalScopes()->create([
            'name' => 'Admin Audit Uji',
            'email' => $prefix.'-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
    }
}
