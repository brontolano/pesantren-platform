<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Services\TenantProvisioner;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Mockery;
use Mockery\MockInterface;
use Stancl\Tenancy\Events\TenantCreated;
use Tests\TestCase;

class TenantCreateCommandTest extends TestCase
{
    use RefreshDatabase;

    private MockInterface $tenantProvisioner;

    protected function setUp(): void
    {
        parent::setUp();

        // These tests cover central registry wiring. Physical tenant database
        // creation cannot run inside RefreshDatabase's PostgreSQL transaction.
        Event::fake([TenantCreated::class]);
        $this->tenantProvisioner = $this->mock(TenantProvisioner::class);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_command_creates_tenant_domain_and_requests_managed_admin_provisioning(): void
    {
        $this->expectProvisioning('asy-syifaa');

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
    }

    public function test_command_is_idempotent_and_repairs_missing_central_domain_data(): void
    {
        $this->expectProvisioning('asy-syifaa');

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
        $this->expectProvisioning('pondok-uji-domain');

        $this->artisan('tenant:create', [
            'name' => 'Pondok Uji Domain',
            'subdomain' => 'pondok-uji-domain',
            '--website-domain' => 'website.example.test',
            '--system-domain' => 'sistem.example.test',
        ])
            ->expectsOutput('URL login admin: https://pondok-uji-domain.pesantren.online/admin')
            ->assertSuccessful();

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

    private function expectProvisioning(string $tenantId): void
    {
        $email = 'admin@'.$tenantId.'.localhost';

        $this->tenantProvisioner->shouldReceive('provision')
            ->once()
            ->with(Mockery::on(static fn (Tenant $tenant): bool => (string) $tenant->getKey() === $tenantId), $email)
            ->andReturn(['email' => $email, 'password' => null]);
    }
}
