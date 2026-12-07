<?php

namespace Tests\Feature;

use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PpdbPublicApiDomainGuardTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady(['tenants', 'domains', 'tenant_storage']);
        $this->truncatePpdbTables(['domains', 'tenants', 'tenant_storage']);
    }

    public function test_headless_registration_rejects_unverified_website_domain(): void
    {
        $suffix = Str::lower(Str::random(6));
        $host = 'api-website-'.$suffix.'.localhost';
        $tenant = $this->createProvisionedTenant('api-website-'.$suffix, 'PPDB API Website', $host);

        $tenant->domains()->where('domain', $host)->update([
            'type' => 'website',
            'verified_at' => null,
        ]);

        $response = $this->withHeaders([
            'Accept' => 'application/json',
            'Host' => $host,
        ])->post("http://{$host}/api/v1/spmb/register", []);

        $response->assertNotFound();
    }

    public function test_headless_registration_rejects_system_domain(): void
    {
        $suffix = Str::lower(Str::random(6));
        $host = 'api-system-'.$suffix.'.localhost';
        $tenant = $this->createProvisionedTenant('api-system-'.$suffix, 'PPDB API System', $host);

        $tenant->domains()->where('domain', $host)->update(['type' => 'sistem']);

        $response = $this->withHeaders([
            'Accept' => 'application/json',
            'Host' => $host,
        ])->post("http://{$host}/api/v1/spmb/register", []);

        $response->assertNotFound();
    }
}
