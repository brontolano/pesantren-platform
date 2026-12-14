<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PlatformTenantDomain;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformTenantInstallationUiTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'roles', 'permissions', 'model_has_roles', 'role_has_permissions', 'tenants', 'domains', 'audit_logs',
        ]);
        $this->truncatePpdbTables([
            'model_has_roles', 'role_has_permissions', 'domains', 'audit_logs', 'tenants', 'users', 'roles', 'permissions',
        ]);
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    }

    public function test_wizard_theme_1_merender_dan_menggunakan_suffix_domain_resmi(): void
    {
        $admin = $this->makeUser('installation-ui-admin-'.bin2hex(random_bytes(3)).'@pesantren.test', 'super_admin');

        $this->actingAs($admin)->get('/platform/instalasi-tenant')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/TenantInstallation')
                ->where('subdomainSuffix', PlatformTenantDomain::SUFFIX)
                ->where('actions.list', url('/platform/tenants'))
                ->has('reservedSlugs'));
    }

    public function test_wizard_menolak_pengguna_yang_bukan_superadmin_pusat(): void
    {
        $operator = $this->makeUser('installation-ui-operator-'.bin2hex(random_bytes(3)).'@pesantren.test', 'customer_service');

        $this->actingAs($operator)->get('/platform/instalasi-tenant')->assertForbidden();
        $this->withTestingCsrfToken()->actingAs($operator)->post('/platform/instalasi-tenant', [])->assertForbidden();
    }

    public function test_form_menolak_slug_cadangan_dan_domain_ganda(): void
    {
        $admin = $this->makeUser('installation-ui-validation-'.bin2hex(random_bytes(3)).'@pesantren.test', 'super_admin');

        $this->withTestingCsrfToken()->actingAs($admin)
            ->post('/platform/instalasi-tenant', [
                'name' => 'Lembaga Validasi',
                'slug' => 'platform',
                'admin_email' => 'admin@validasi.test',
                'website_domain' => 'validasi.test',
                'sistem_domain' => 'validasi.test',
            ])
            ->assertSessionHasErrors(['slug', 'website_domain', 'sistem_domain']);
    }

    private function makeUser(string $email, string $role): User
    {
        $user = User::withoutGlobalScopes()->create([
            'name' => 'Operator Instalasi Uji',
            'email' => $email,
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        $user->assignRole($role);

        return $user;
    }
}
