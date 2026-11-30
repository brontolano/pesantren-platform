<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\TenantDomain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicTenantAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_open_the_tenant_domain_selector_and_reach_a_verified_active_canonical_domain(): void
    {
        $organization = $this->organization('madrasah-contoh.test');
        TenantDomain::query()->create([
            'organization_id' => $organization->id,
            'domain' => $organization->canonical_domain,
            'is_canonical' => true,
            'verified_at' => now(),
        ]);

        $this->get(route('tenant-access.create'))
            ->assertOk()
            ->assertSee('Masuk ke ruang lembaga')
            ->assertSee('Domain lembaga')
            ->assertSee('Lanjut ke lembaga')
            ->assertSee('Masuk ke konsol operator');

        $this->post(route('tenant-access.redirect'), ['canonical_domain' => 'MADRASAH-CONTOH.TEST'])
            ->assertRedirect('http://madrasah-contoh.test/pondok/login');
    }

    public function test_unknown_unverified_inactive_and_noncanonical_domains_do_not_redirect(): void
    {
        $unverified = $this->organization('belum-terverifikasi.test');
        TenantDomain::query()->create([
            'organization_id' => $unverified->id,
            'domain' => $unverified->canonical_domain,
            'is_canonical' => true,
        ]);

        $inactive = $this->organization('layanan-nonaktif.test', serviceState: 'inactive');
        TenantDomain::query()->create([
            'organization_id' => $inactive->id,
            'domain' => $inactive->canonical_domain,
            'is_canonical' => true,
            'verified_at' => now(),
        ]);

        $aliasOrganization = $this->organization('domain-alias.test');
        TenantDomain::query()->create([
            'organization_id' => $aliasOrganization->id,
            'domain' => 'alias-pesantren.test',
            'is_canonical' => false,
            'verified_at' => now(),
        ]);
        TenantDomain::query()->create([
            'organization_id' => $aliasOrganization->id,
            'domain' => 'domain-lain.test',
            'is_canonical' => true,
            'verified_at' => now(),
        ]);

        foreach (['tidak-terdaftar.test', 'belum-terverifikasi.test', 'layanan-nonaktif.test', 'alias-pesantren.test', 'domain-lain.test'] as $domain) {
            $this->from(route('tenant-access.create'))
                ->post(route('tenant-access.redirect'), ['canonical_domain' => $domain])
                ->assertRedirect(route('tenant-access.create'))
                ->assertSessionHasErrors('canonical_domain');
        }
    }

    public function test_user_supplied_url_is_rejected_instead_of_used_as_a_redirect_target(): void
    {
        $this->from(route('tenant-access.create'))
            ->post(route('tenant-access.redirect'), ['canonical_domain' => 'https://attacker.example/path'])
            ->assertRedirect(route('tenant-access.create'))
            ->assertSessionHasErrors('canonical_domain');
    }

    public function test_domain_lookup_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 12; $attempt++) {
            $this->from(route('tenant-access.create'))
                ->post(route('tenant-access.redirect'), ['canonical_domain' => 'belum-terdaftar.test'])
                ->assertRedirect(route('tenant-access.create'));
        }

        $this->post(route('tenant-access.redirect'), ['canonical_domain' => 'belum-terdaftar.test'])
            ->assertStatus(429);
    }

    private function organization(string $domain, string $serviceState = 'active'): Organization
    {
        return Organization::query()->create([
            'name' => 'Lembaga Uji Fiktif',
            'slug' => str_replace('.', '-', $domain),
            'organization_type' => 'pesantren',
            'canonical_domain' => $domain,
            'first_admin_email' => 'admin@'.$domain,
            'setup_state' => 'ready',
            'service_state' => $serviceState,
        ]);
    }
}
