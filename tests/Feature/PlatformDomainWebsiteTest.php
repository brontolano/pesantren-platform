<?php

namespace Tests\Feature;

use App\Filament\Pages\PlatformDomainWebsite;
use App\Models\PlatformDomainHealth;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformDomainWebsiteTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions', 'model_has_roles',
            'platform_domain_health_checks',
        ]);
        $this->truncatePpdbTables([
            'platform_domain_health_checks', 'model_has_roles', 'domains', 'tenants',
            'users', 'roles', 'permissions',
        ]);

        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_superadmin_melihat_status_domain_dari_ledger_scheduler(): void
    {
        $admin = $this->makeUser('domain-page@pesantren.test', null, 'super_admin');
        $tenant = Tenant::withoutEvents(fn () => Tenant::create([
            'id' => 'domain-page-tenant',
            'name' => 'Pesantren Domain Page',
            'is_active' => true,
            'status' => 'active',
        ]));
        $domain = $tenant->domains()->create([
            'domain' => 'domain-page.example.test',
            'type' => 'website',
            'is_primary' => true,
        ]);
        PlatformDomainHealth::query()->create([
            'domain_id' => $domain->getKey(),
            'tenant_id' => $tenant->getKey(),
            'domain' => $domain->domain,
            'domain_type' => 'website',
            'status' => 'monitoring',
            'last_checked_at' => now(),
            'https_expires_at' => now()->addDays(30),
            'active_issue_key' => 'website-unavailable',
            'fallback_active' => true,
            'fallback_domain' => 'domain-page.example.test',
        ]);

        $this->actingAs($admin);

        $this->assertTrue(PlatformDomainWebsite::canAccess());
        Livewire::test(PlatformDomainWebsite::class)
            ->assertSee('Domain & Website')
            ->assertSee('Pesantren Domain Page')
            ->assertSee('domain-page.example.test')
            ->assertSee('Dalam Pemantauan')
            ->assertSee('website-unavailable')
            ->assertSee('https://domain-page.example.test');
    }

    public function test_akun_tenant_tidak_dapat_membuka_modul_domain_pusat(): void
    {
        $tenant = Tenant::withoutEvents(fn () => Tenant::create([
            'id' => 'domain-page-tenant-user',
            'name' => 'Pesantren Tenant User',
            'is_active' => true,
            'status' => 'active',
        ]));
        $tenantUser = $this->makeUser('domain-page-tenant-user@pesantren.test', $tenant->id, 'super_admin');

        $this->actingAs($tenantUser);

        $this->assertFalse(PlatformDomainWebsite::canAccess());
    }

    public function test_superadmin_menggunakan_shell_inertia_tema_satu(): void
    {
        $admin = $this->makeUser('domain-inertia@pesantren.test', null, 'super_admin');

        $this->actingAs($admin)
            ->get('/platform/domain-website')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/DomainWebsite')
                ->has('domains')
                ->has('summary')
                ->where('filters.status', 'all'));
    }

    private function makeUser(string $email, ?string $tenantId, ?string $role): User
    {
        $user = User::withoutGlobalScopes()->create([
            'name' => 'Operator Uji',
            'email' => $email,
            'tenant_id' => $tenantId,
            'password' => 'kata-sandi-uji',
        ]);
        if ($role !== null) {
            $user->assignRole($role);
        }

        return $user;
    }
}
