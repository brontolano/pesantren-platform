<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantCreateCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_command_creates_tenant_domain_and_bootstrap_users(): void
    {
        $this->artisan('tenant:create', [
            'name' => 'Asy-Syifaa',
            'subdomain' => 'asy-syifaa',
        ])
            ->expectsOutput("Tenant 'Asy-Syifaa' dibuat (subdomain: asy-syifaa.pesantren.online).")
            ->assertSuccessful();

        $tenant = Tenant::query()->find('asy-syifaa');

        $this->assertNotNull($tenant);
        $this->assertSame('Asy-Syifaa', $tenant->name);
        $this->assertTrue($tenant->is_active);
        $this->assertDatabaseHas('domains', [
            'tenant_id' => 'asy-syifaa',
            'domain' => 'asy-syifaa.pesantren.online',
        ]);
        $this->assertDatabaseHas('users', [
            'tenant_id' => 'asy-syifaa',
            'email' => 'admin@asy-syifaa.localhost',
        ]);
        $this->assertDatabaseHas('users', [
            'tenant_id' => 'asy-syifaa',
            'email' => 'tu@asy-syifaa.localhost',
        ]);

        $this->assertTrue(User::withoutGlobalScopes()->where('email', 'admin@asy-syifaa.localhost')->firstOrFail()->hasRole('super_admin'));
        $this->assertTrue(User::withoutGlobalScopes()->where('email', 'tu@asy-syifaa.localhost')->firstOrFail()->hasRole('tu'));
    }

    public function test_command_is_idempotent_and_repairs_missing_bootstrap_data(): void
    {
        $tenant = Tenant::create([
            'id' => 'asy-syifaa',
            'name' => 'Asy-Syifaa',
            'is_active' => true,
        ]);
        $tenant->domains()->create(['domain' => 'asy-syifaa']);

        $this->artisan('tenant:create', [
            'name' => 'Asy-Syifaa',
            'subdomain' => 'asy-syifaa',
        ])
            ->expectsOutput("Tenant 'asy-syifaa' sudah ada — memverifikasi data awal.")
            ->assertSuccessful();

        $this->assertSame(1, Tenant::query()->count());
        $this->assertDatabaseCount('domains', 1);
        $this->assertDatabaseHas('domains', [
            'tenant_id' => 'asy-syifaa',
            'domain' => 'asy-syifaa.pesantren.online',
            'type' => 'subdomain',
        ]);
        $this->assertDatabaseHas('users', [
            'tenant_id' => 'asy-syifaa',
            'email' => 'admin@asy-syifaa.localhost',
        ]);
        $this->assertDatabaseHas('users', [
            'tenant_id' => 'asy-syifaa',
            'email' => 'tu@asy-syifaa.localhost',
        ]);
    }

    public function test_command_rejects_invalid_subdomain_format(): void
    {
        $this->artisan('tenant:create', [
            'name' => 'Asy-Syifaa',
            'subdomain' => 'Asy Syifaa',
        ])
            ->expectsOutput('Subdomain hanya boleh huruf kecil, angka, dan tanda hubung.')
            ->assertFailed();

        $this->assertDatabaseCount('tenants', 0);
    }

    public function test_custom_domains_remain_pending_while_admin_uses_platform_subdomain(): void
    {
        $this->artisan('tenant:create', [
            'name' => 'Pondok Uji Domain',
            'subdomain' => 'pondok-uji-domain',
            '--website-domain' => 'website.example.test',
            '--system-domain' => 'sistem.example.test',
        ])
            ->expectsOutput('URL login admin: https://pondok-uji-domain.pesantren.online/admin')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'tenant_id' => 'pondok-uji-domain',
            'email' => 'admin@pondok-uji-domain.localhost',
        ]);
        $this->assertDatabaseMissing('users', [
            'tenant_id' => 'pondok-uji-domain',
            'email' => 'admin@sistem.example.test',
        ]);
        $this->assertDatabaseHas('domains', [
            'tenant_id' => 'pondok-uji-domain',
            'domain' => 'pondok-uji-domain.pesantren.online',
            'type' => 'subdomain',
        ]);
        $this->assertDatabaseHas('domains', [
            'tenant_id' => 'pondok-uji-domain',
            'domain' => 'website.example.test',
            'type' => 'website',
            'verified_at' => null,
        ]);
        $this->assertDatabaseHas('domains', [
            'tenant_id' => 'pondok-uji-domain',
            'domain' => 'sistem.example.test',
            'type' => 'sistem',
            'verified_at' => null,
        ]);
    }

    public function test_command_rejects_custom_domains_inside_platform_namespace_before_provisioning(): void
    {
        $this->artisan('tenant:create', [
            'name' => 'Pondok Uji Namespace',
            'subdomain' => 'pondok-uji-namespace',
            '--website-domain' => 'pondok-uji-namespace.pesantren.online',
        ])
            ->expectsOutput('Subdomain terkelola, domain website, dan domain sistem harus berbeda.')
            ->assertFailed();

        $this->assertDatabaseMissing('tenants', ['id' => 'pondok-uji-namespace']);

        $this->artisan('tenant:create', [
            'name' => 'Pondok Uji Tenant Lain',
            'subdomain' => 'pondok-uji-tenant-lain',
            '--system-domain' => 'tenant-lain.pesantren.online',
        ])
            ->expectsOutput('Domain khusus tidak boleh memakai domain platform pesantren.online.')
            ->assertFailed();

        $this->assertDatabaseMissing('tenants', ['id' => 'pondok-uji-tenant-lain']);
    }

    public function test_command_rejects_custom_domain_owned_by_another_tenant(): void
    {
        $owner = Tenant::create([
            'id' => 'domain-owner',
            'name' => 'Domain Owner',
            'is_active' => true,
        ]);
        $owner->domains()->create([
            'domain' => 'milik-tenant-lain.example.test',
            'type' => 'website',
        ]);

        $this->artisan('tenant:create', [
            'name' => 'Pondok Uji Duplikasi',
            'subdomain' => 'pondok-uji-duplikasi',
            '--website-domain' => 'milik-tenant-lain.example.test',
        ])
            ->expectsOutput("Domain 'milik-tenant-lain.example.test' sudah dipakai tenant lain.")
            ->assertFailed();

        $this->assertDatabaseMissing('tenants', ['id' => 'pondok-uji-duplikasi']);
    }
}
