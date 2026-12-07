<?php

namespace Tests\Feature;

use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PpdbPublicFormDomainGuardTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady(['tenants', 'domains', 'tenant_storage']);
        $this->truncatePpdbTables(['domains', 'tenants', 'tenant_storage']);
    }

    protected function tearDown(): void
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        parent::tearDown();
    }

    public function test_ppdb_form_rejects_unverified_custom_website_domain(): void
    {
        $suffix = Str::lower(Str::random(6));
        $host = 'ppdb-custom-'.$suffix.'.localhost';
        $tenant = $this->createTestTenant('ppdb-custom-'.$suffix, 'PPDB Custom', $host);

        \DB::table('domains')->where('tenant_id', $tenant->id)->update([
            'type' => 'website',
            'verified_at' => null,
        ]);

        $response = $this->call('GET', "http://{$host}/ppdb", [], [], [], [
            'HTTP_HOST' => $host,
            'SERVER_NAME' => $host,
        ]);

        $response->assertNotFound();
    }

    public function test_ppdb_form_rejects_system_domain(): void
    {
        $suffix = Str::lower(Str::random(6));
        $host = 'ppdb-system-'.$suffix.'.localhost';
        $tenant = $this->createTestTenant('ppdb-system-'.$suffix, 'PPDB System', $host);

        \DB::table('domains')->where('tenant_id', $tenant->id)->update([
            'type' => 'sistem',
        ]);

        $response = $this->call('GET', "http://{$host}/ppdb", [], [], [], [
            'HTTP_HOST' => $host,
            'SERVER_NAME' => $host,
        ]);

        $response->assertNotFound();
    }
}
