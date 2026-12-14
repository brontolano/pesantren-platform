<?php

namespace Tests\Feature;

use App\Models\PlatformInstitutionLead;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PublicPlatformLeadTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady(['platform_institution_leads', 'tenants', 'domains']);
        $this->truncatePpdbTables(['platform_institution_leads', 'domains', 'tenants']);
    }

    protected function tearDown(): void
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        parent::tearDown();
    }

    public function test_register_form_exposes_context_and_idempotency_contract(): void
    {
        $response = $this->get('/daftar');

        $response->assertOk();
        $response->assertSee('name="idempotency_key"', false);
        $response->assertSee('name="organization"', false);
        $response->assertSee('name="need"', false);
        $response->assertSee('name="consent"', false);
    }

    public function test_same_idempotency_key_returns_same_reference(): void
    {
        $key = (string) Str::uuid();
        $payload = [
            'organization' => 'Pesantren Uji',
            'institution_type' => 'Pesantren',
            'contact_name' => 'Kontak Uji',
            'email' => 'kontak@uji.test',
            'whatsapp' => '081234567890',
            'location' => 'Bandung',
            'unit_count' => 2,
            'need' => 'Website dan administrasi pesantren',
            'consent' => '1',
            'password' => 'kata-sandi-uji-1234',
            'password_confirmation' => 'kata-sandi-uji-1234',
            'idempotency_key' => $key,
        ];

        $first = $this->withTestingCsrfToken()->post('/daftar', $payload);
        $first->assertSessionHas('reference');
        $firstReference = session('reference');

        $second = $this->withTestingCsrfToken()->post('/daftar', $payload);
        $second->assertSessionHas('reference');
        $secondReference = session('reference');

        $this->assertNotEmpty($firstReference);
        $this->assertSame($firstReference, $secondReference);
        $this->assertSame(1, PlatformInstitutionLead::query()->where('idempotency_key', $key)->count());
    }

    public function test_confirmation_includes_reference_follow_up_channels(): void
    {
        $reference = 'PO-TEST123';
        $response = $this->withSession(['reference' => $reference])->get('/daftar');

        $response->assertOk();
        $response->assertSee('WhatsApp tim', false);
        $response->assertSee('admin@brontolano.com', false);
        $response->assertSee($reference, false);
    }

    public function test_tenant_get_daftar_never_renders_the_platform_lead_form(): void
    {
        $tenant = $this->createRuntimeTenant('route-boundary', 'Tenant Route', 'route-boundary.localhost');

        $response = $this->call('GET', 'http://route-boundary.localhost/daftar', [], [], [], [
            'HTTP_HOST' => 'route-boundary.localhost',
            'SERVER_NAME' => 'route-boundary.localhost',
        ]);

        $response->assertRedirect('http://route-boundary.localhost/ppdb');
        $this->assertSame($tenant->id, $tenant->fresh()->id);
        $this->assertDatabaseCount('platform_institution_leads', 0, 'pgsql');
    }
}
