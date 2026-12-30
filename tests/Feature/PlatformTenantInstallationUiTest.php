<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Services\PlatformTenantInstallationService;
use App\Support\PlatformTenantDomain;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;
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
        $this->seed(RolesAndPermissionsSeeder::class);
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
            ->post('/platform/security/step-up/verify', ['current_password' => 'kata-sandi-uji'])
            ->assertRedirect();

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

    public function test_form_menolak_domain_khusus_yang_bertabrakan_dengan_subdomain_platform(): void
    {
        $admin = $this->makeUser('installation-ui-managed-domain-'.bin2hex(random_bytes(3)).'@pesantren.test', 'super_admin');
        $slug = 'pondok-'.str()->lower(str()->random(5));
        $managedSubdomain = PlatformTenantDomain::subdomain($slug);

        $this->withTestingCsrfToken()->actingAs($admin)
            ->post('/platform/security/step-up/verify', ['current_password' => 'kata-sandi-uji'])
            ->assertRedirect();

        $this->withTestingCsrfToken()->actingAs($admin)
            ->post('/platform/instalasi-tenant', [
                'name' => 'Lembaga Uji Domain',
                'slug' => $slug,
                'admin_email' => 'admin-domain-'.bin2hex(random_bytes(3)).'@pesantren.test',
                'website_domain' => strtoupper($managedSubdomain),
            ])
            ->assertSessionHasErrors(['website_domain']);
    }

    public function test_install_service_menolak_domain_dalam_namespace_platform_sebelum_membuat_tenant(): void
    {
        $admin = $this->makeUser('installation-ui-platform-domain-'.bin2hex(random_bytes(3)).'@pesantren.test', 'super_admin');
        $slug = 'pondok-'.str()->lower(str()->random(5));

        try {
            app(PlatformTenantInstallationService::class)->install([
                'name' => 'Lembaga Uji Domain Platform',
                'slug' => $slug,
                'admin_email' => 'admin-platform-domain@pesantren.test',
                'website_domain' => 'another-tenant'.PlatformTenantDomain::SUFFIX,
            ], $admin);

            $this->fail('Custom domain under the managed platform namespace should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('website_domain', $exception->errors());
        }

        $this->assertFalse(Tenant::query()->whereKey($slug)->exists());
    }

    public function test_hasil_instalasi_tetap_mengarahkan_admin_ke_subdomain_platform(): void
    {
        $admin = $this->makeUser('installation-ui-result-'.bin2hex(random_bytes(3)).'@pesantren.test', 'super_admin');
        $slug = 'pondok-'.str()->lower(str()->random(5));
        $tenant = new Tenant;
        $tenant->setAttribute('id', $slug);
        $tenant->setAttribute('name', 'Lembaga Uji');

        $this->app->instance(PlatformTenantInstallationService::class, new class($tenant)
        {
            public function __construct(private readonly Tenant $tenant) {}

            public function install(array $data, User $actor): array
            {
                return [
                    'tenant' => $this->tenant,
                    'credentials' => ['email' => 'admin@lembaga.test', 'password' => 'synthetic-test-password'],
                    'checks' => [],
                ];
            }
        });

        $this->withTestingCsrfToken()->actingAs($admin)
            ->post('/platform/security/step-up/verify', ['current_password' => 'kata-sandi-uji'])
            ->assertRedirect();

        $this->withTestingCsrfToken()->actingAs($admin)
            ->post('/platform/instalasi-tenant', [
                'name' => 'Lembaga Uji',
                'slug' => $slug,
                'admin_email' => 'admin@lembaga.test',
                'sistem_domain' => 'sistem.lembaga.test',
            ])
            ->assertRedirect('/platform/instalasi-tenant');

        $this->actingAs($admin)->get('/platform/instalasi-tenant')
            ->assertInertia(fn ($page) => $page
                ->where('result.admin_url', 'https://'.PlatformTenantDomain::subdomain($slug).'/admin')
                ->where('result.pending_custom_domains', ['sistem.lembaga.test']));
    }

    public function test_draft_wizard_tersimpan_dan_dimunculkan_saat_kembali(): void
    {
        $admin = $this->makeUser('installation-ui-draft-'.bin2hex(random_bytes(3)).'@pesantren.test', 'super_admin');
        $payload = [
            'step' => 2,
            'name' => 'Lembaga Draft',
            'slug' => 'lembaga-draft-'.str()->lower(str()->random(4)),
            'admin_email' => 'admin-draft-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'website_domain' => 'draft.example.test',
            'sistem_domain' => 'sistem-draft.example.test',
            'primary_color' => '#14532d',
            'secondary_color' => '#c2410c',
            'latitude' => '-6.2',
            'longitude' => '106.8',
        ];

        $this->withTestingCsrfToken()->actingAs($admin)
            ->post('/platform/instalasi-tenant/draft', $payload)
            ->assertRedirect('/platform/instalasi-tenant')
            ->assertSessionHas('installation_draft_saved', true);

        $this->actingAs($admin)->get('/platform/instalasi-tenant')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('draft.name', 'Lembaga Draft')
                ->where('draft.slug', $payload['slug'])
                ->where('draftStep', 2)
                ->where('draftSaved', true));
    }

    public function test_domain_instalasi_dinormalisasi_sebelum_pengecekan_duplikasi(): void
    {
        $admin = $this->makeUser('installation-ui-domain-'.bin2hex(random_bytes(3)).'@pesantren.test', 'super_admin');
        $existing = $this->createTestTenant('installation-existing-'.bin2hex(random_bytes(3)), 'Tenant Domain Existing');
        $existing->domains()->create(['domain' => 'existing.example.test', 'type' => 'website', 'is_primary' => true]);

        $this->withTestingCsrfToken()->actingAs($admin)
            ->post('/platform/security/step-up/verify', ['current_password' => 'kata-sandi-uji'])
            ->assertRedirect();

        $this->withTestingCsrfToken()->actingAs($admin)
            ->post('/platform/instalasi-tenant', [
                'name' => 'Tenant Domain Baru',
                'slug' => 'tenant-domain-'.str()->lower(str()->random(4)),
                'admin_email' => 'admin-domain-'.bin2hex(random_bytes(3)).'@pesantren.test',
                'website_domain' => 'EXISTING.EXAMPLE.TEST',
            ])
            ->assertSessionHasErrors(['website_domain']);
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
