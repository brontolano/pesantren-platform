<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\ModuleCatalogItem;
use App\Models\Organization;
use App\Models\PlatformInvitation;
use App\Models\TechnicalCheck;
use App\Models\TenantAdmin;
use App\Models\TenantDomain;
use App\Models\TenantModuleEntitlement;
use App\Services\Provisioning\TenantDatabaseProvisioner;
use App\Services\Tenancy\TenantConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\FakeTenantDatabaseProvisioner;
use Tests\TestCase;

class TenantBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_invited_admin_claims_one_use_link_and_sees_only_their_organization(): void
    {
        $organization = $this->readyOrganization('demo-pesantren.test', 'Pondok Demo Fiktif');
        $token = str_repeat('x', 64);
        $invitation = PlatformInvitation::query()->create([
            'organization_id' => $organization->id,
            'email' => $organization->first_admin_email,
            'token_hash' => Hash::make($token),
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->post('http://'.$organization->canonical_domain.'/pondok/invitation/'.$token, [
            'name' => 'Admin Demo',
            'password' => 'password-test-1234',
            'password_confirmation' => 'password-test-1234',
        ])
            ->assertRedirect('/pondok/beranda');

        $this->assertNotNull($invitation->fresh()->used_at);
        $this->post('http://'.$organization->canonical_domain.'/pondok/logout')
            ->assertRedirect('/pondok/login');
        $this->get('http://'.$organization->canonical_domain.'/pondok/login')
            ->assertOk();
        $this->post('http://'.$organization->canonical_domain.'/pondok/login', [
            'email' => $organization->first_admin_email,
            'password' => 'password-test-1234',
        ])->assertRedirect('/pondok/beranda');

        $this->get('http://'.$organization->canonical_domain.'/pondok/beranda')
            ->assertOk()
            ->assertSee('Pondok Demo Fiktif')
            ->assertSee('Admin Demo')
            ->assertDontSee('data santri');

        $this->post('http://'.$organization->canonical_domain.'/pondok/invitation/'.$token, [
            'name' => 'Admin Kedua',
            'password' => 'password-test-1234',
            'password_confirmation' => 'password-test-1234',
        ])
            ->assertStatus(410);
    }

    public function test_dashboard_shows_only_scoped_domains_health_and_sanitized_system_activity(): void
    {
        $organization = $this->readyOrganization('dashboard-pesantren.test', 'Pondok Dashboard Fiktif');
        $otherOrganization = $this->readyOrganization('lain-dashboard.test', 'Pondok Lain Fiktif');
        $this->createTenantAdmin($organization, 'admin@dashboard-pesantren.test', 'password-test-1234');
        TechnicalCheck::query()->create([
            'organization_id' => $organization->id,
            'check_key' => 'tenant_database',
            'state' => 'healthy',
            'checked_at' => now()->subMinutes(5),
        ]);
        $publicDomain = TenantDomain::query()->create([
            'organization_id' => $organization->id,
            'domain' => 'public-dashboard-pesantren.test',
            'purpose' => 'public',
            'verified_at' => now(),
        ]);
        TechnicalCheck::query()->create([
            'organization_id' => $organization->id,
            'tenant_domain_id' => $publicDomain->id,
            'check_key' => 'public_website',
            'state' => 'healthy',
            'checked_at' => now()->subMinutes(2),
        ]);
        AuditEvent::query()->create([
            'organization_id' => $organization->id,
            'actor_type' => 'system',
            'event' => 'organization.website_check',
            'metadata' => ['state' => 'healthy', 'secret' => 'website-check-secret-must-not-render'],
            'created_at' => now()->subSeconds(30),
        ]);
        AuditEvent::query()->create([
            'organization_id' => $organization->id,
            'actor_type' => 'system',
            'event' => 'organization.technical_check',
            'metadata' => ['state' => 'healthy', 'secret' => 'must-not-render'],
            'created_at' => now()->subMinute(),
        ]);
        AuditEvent::query()->create([
            'organization_id' => $otherOrganization->id,
            'actor_type' => 'system',
            'event' => 'organization.service_state_changed',
            'metadata' => ['secret' => 'another-tenant-secret'],
            'created_at' => now(),
        ]);

        $this->post('http://'.$organization->canonical_domain.'/pondok/login', [
            'email' => 'admin@dashboard-pesantren.test',
            'password' => 'password-test-1234',
        ])->assertRedirect('/pondok/beranda');

        $this->get('http://'.$organization->canonical_domain.'/pondok/beranda')
            ->assertOk()
            ->assertSee('Domain lembaga')
            ->assertSee('dashboard-pesantren.test')
            ->assertSee('public-dashboard-pesantren.test')
            ->assertSee('Kesehatan situs · Sehat')
            ->assertSee('Terakhir diperiksa')
            ->assertSee('Status website berubah')
            ->assertDontSee('website-check-secret-must-not-render')
            ->assertSee('Ajukan perubahan domain')
            ->assertSee('Kesehatan ruang kerja')
            ->assertSee('Sehat')
            ->assertSee('Aktivitas sistem dan situs')
            ->assertDontSee('lain-dashboard.test')
            ->assertDontSee('Pondok Lain Fiktif')
            ->assertDontSee('must-not-render')
            ->assertDontSee('another-tenant-secret');

        $this->get('http://'.$organization->canonical_domain.'/pondok/dukungan?category=domain')
            ->assertOk()
            ->assertSee('Permintaan perubahan atau bantuan domain');

        $this->assertDatabaseHas('audit_events', [
            'organization_id' => $organization->id,
            'actor_type' => 'tenant_admin',
            'event' => 'tenant.operations_dashboard_viewed',
        ], 'central');
    }

    public function test_expired_invitation_is_rejected(): void
    {
        $organization = $this->readyOrganization('expired-pesantren.test', 'Pondok Kedaluwarsa Fiktif');
        $token = str_repeat('z', 64);
        $invitation = PlatformInvitation::query()->create([
            'organization_id' => $organization->id,
            'email' => $organization->first_admin_email,
            'token_hash' => Hash::make($token),
            'expires_at' => now()->subDay(),
        ]);
        $this->assertFalse($invitation->fresh()->isUsable());

        $this->get('http://'.$organization->canonical_domain.'/pondok/invitation/'.$token)
            ->assertStatus(410);
    }

    public function test_tenant_session_cannot_cross_to_another_canonical_domain(): void
    {
        $first = $this->readyOrganization('first-pesantren.test', 'Pondok Pertama Fiktif');
        $second = $this->readyOrganization('second-pesantren.test', 'Pondok Kedua Fiktif');
        $this->createTenantAdmin($first, 'admin@first-pesantren.test', 'password-test-1234');
        $this->createTenantAdmin($second, 'admin@second-pesantren.test', 'password-test-1234');

        $this->post('http://'.$first->canonical_domain.'/pondok/login', ['email' => 'admin@first-pesantren.test', 'password' => 'password-test-1234'])
            ->assertRedirect('/pondok/beranda');

        $this->get('http://'.$second->canonical_domain.'/pondok/beranda')
            ->assertStatus(403);
    }

    public function test_inactive_tenant_admin_cannot_log_in(): void
    {
        $organization = $this->readyOrganization('inactive-pesantren.test', 'Pondok Admin Nonaktif');
        $this->createTenantAdmin($organization, 'admin@inactive-pesantren.test', 'password-test-1234');
        $this->updateTenantAdmin($organization, 'admin@inactive-pesantren.test', ['is_active' => false]);

        $this->post('http://'.$organization->canonical_domain.'/pondok/login', ['email' => 'admin@inactive-pesantren.test', 'password' => 'password-test-1234'])
            ->assertRedirect('/pondok/login')
            ->assertSessionHasErrors('email');
    }

    public function test_disabling_tenant_admin_revokes_an_existing_session(): void
    {
        $organization = $this->readyOrganization('revoked-pesantren.test', 'Pondok Sesi Dicabut');
        $this->createTenantAdmin($organization, 'admin@revoked-pesantren.test', 'password-test-1234');
        $this->post('http://'.$organization->canonical_domain.'/pondok/login', ['email' => 'admin@revoked-pesantren.test', 'password' => 'password-test-1234'])
            ->assertRedirect('/pondok/beranda');
        $this->updateTenantAdmin($organization, 'admin@revoked-pesantren.test', ['is_active' => false]);

        $this->get('http://'.$organization->canonical_domain.'/pondok/beranda')
            ->assertForbidden();
    }

    public function test_unavailable_modules_are_denied_server_side(): void
    {
        $organization = $this->readyOrganization('modules-pesantren.test', 'Pondok Modul Fiktif');
        $this->createTenantAdmin($organization, 'admin@modules-pesantren.test', 'password-test-1234');
        ModuleCatalogItem::query()->create(['key' => 'ppdb', 'name' => 'PPDB', 'description' => 'Belum tersedia.', 'available' => false, 'implemented' => false]);

        $this->post('http://'.$organization->canonical_domain.'/pondok/login', ['email' => 'admin@modules-pesantren.test', 'password' => 'password-test-1234'])
            ->assertRedirect('/pondok/beranda');
        $this->get('http://'.$organization->canonical_domain.'/pondok/modul/ppdb')
            ->assertStatus(404);
    }

    public function test_enabled_identity_module_is_available_to_the_tenant_admin(): void
    {
        $organization = $this->readyOrganization('identity-pesantren.test', 'Pondok Identitas Fiktif');
        $module = ModuleCatalogItem::query()->create([
            'key' => 'identity',
            'name' => 'Identitas',
            'description' => 'Ringkasan ruang kerja.',
            'available' => true,
            'implemented' => true,
        ]);
        TenantModuleEntitlement::query()->create([
            'organization_id' => $organization->id,
            'module_catalog_item_id' => $module->id,
            'enabled_at' => now(),
        ]);
        $this->createTenantAdmin($organization, 'admin@identity-pesantren.test', 'password-test-1234');

        $this->post('http://'.$organization->canonical_domain.'/pondok/login', [
            'email' => 'admin@identity-pesantren.test',
            'password' => 'password-test-1234',
        ])->assertRedirect('/pondok/beranda');

        $this->get('http://'.$organization->canonical_domain.'/pondok/modul/identity')
            ->assertOk()
            ->assertSee('Identitas')
            ->assertSee('Pondok Identitas Fiktif')
            ->assertDontSee('Superadmin');
    }

    public function test_identity_module_is_denied_without_an_organization_entitlement(): void
    {
        $organization = $this->readyOrganization('no-identity-pesantren.test', 'Pondok Tanpa Entitlement');
        ModuleCatalogItem::query()->create([
            'key' => 'identity',
            'name' => 'Identitas',
            'description' => 'Ringkasan ruang kerja.',
            'available' => true,
            'implemented' => true,
        ]);
        $this->createTenantAdmin($organization, 'admin@no-identity-pesantren.test', 'password-test-1234');
        $this->post('http://'.$organization->canonical_domain.'/pondok/login', [
            'email' => 'admin@no-identity-pesantren.test',
            'password' => 'password-test-1234',
        ])->assertRedirect('/pondok/beranda');

        $this->get('http://'.$organization->canonical_domain.'/pondok/modul/identity')
            ->assertNotFound();
    }

    private function readyOrganization(string $domain, string $name): Organization
    {
        $organization = Organization::query()->create([
            'name' => $name,
            'slug' => str_replace('.', '-', $domain),
            'organization_type' => 'pesantren',
            'canonical_domain' => $domain,
            'first_admin_email' => 'admin@'.$domain,
            'setup_state' => 'ready',
            'service_state' => 'active',
        ]);
        TenantDomain::query()->create(['organization_id' => $organization->id, 'domain' => $domain, 'is_canonical' => true, 'verified_at' => now()]);
        TenantDomain::query()->where('organization_id', $organization->id)->update(['purpose' => 'login']);
        $this->app->instance(TenantDatabaseProvisioner::class, new FakeTenantDatabaseProvisioner);
        app(TenantDatabaseProvisioner::class)->provision($organization);

        return $organization->fresh();
    }

    private function createTenantAdmin(Organization $organization, string $email, string $password): void
    {
        $this->get('http://'.$organization->canonical_domain.'/pondok/login')
            ->assertOk();

        $tenantConnection = app(TenantConnection::class);
        $tenantConnection->forOrganization($organization);

        try {
            TenantAdmin::query()->create(['name' => 'Admin Demo', 'email' => $email, 'password' => $password, 'is_active' => true]);
        } finally {
            $tenantConnection->clear();
        }
    }

    private function updateTenantAdmin(Organization $organization, string $email, array $attributes): void
    {
        $tenantConnection = app(TenantConnection::class);
        $tenantConnection->forOrganization($organization);

        try {
            TenantAdmin::query()->where('email', $email)->update($attributes);
        } finally {
            $tenantConnection->clear();
        }
    }
}
