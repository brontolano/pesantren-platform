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

        $this->withoutVite();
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
        $response->assertSee('WhatsApp (opsional)', false);
        $response->assertSee('Kabupaten/kota (opsional)', false);
        $response->assertDontSee('name="password"', false);
        $response->assertDontSee('name="latitude"', false);
        $response->assertDontSee('name="longitude"', false);
        $response->assertDontSee('name="unit_count"', false);
        $response->assertDontSee('Masuk ke ruang demo', false);
    }

    public function test_same_idempotency_key_returns_same_reference(): void
    {
        $key = (string) Str::uuid();
        $payload = [
            'organization' => 'Pesantren Uji',
            'institution_type' => 'Pesantren',
            'contact_name' => 'Kontak Uji',
            'email' => 'kontak@uji.test',
            'need' => 'Website dan administrasi pesantren',
            'consent' => '1',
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
        $lead = PlatformInstitutionLead::query()->where('idempotency_key', $key)->firstOrFail();
        $this->assertNull($lead->whatsapp);
        $this->assertNull($lead->location);
        $this->assertNull($lead->password_hash);
    }

    public function test_confirmation_includes_reference_follow_up_channels(): void
    {
        $reference = 'PO-TEST123';
        $response = $this->withSession(['reference' => $reference])->get('/daftar');

        $response->assertOk();
        $response->assertSee('WhatsApp tim', false);
        $response->assertSee('admin@brontolano.com', false);
        $response->assertSee($reference, false);
        $response->assertDontSee('Masuk ke ruang demo', false);
    }

    public function test_central_information_surfaces_are_routable(): void
    {
        $surfaces = [
            '/keamanan-privasi' => 'Keamanan dan privasi',
        ];

        foreach ($surfaces as $path => $content) {
            $response = $this->get($path);

            $response->assertOk();
            $response->assertHeaderMissing('X-Robots-Tag');
            $response->assertSee($content, false);
            $response->assertSee('class="skip-link" href="#main"', false);
        }
    }

    public function test_removed_central_pages_are_unavailable(): void
    {
        foreach (['/cara-kerja', '/untuk-lembaga', '/layanan', '/status-layanan', '/bantuan', '/aksesibilitas'] as $path) {
            $this->get($path)->assertNotFound();
        }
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

    public function test_central_sitemap_includes_the_information_surfaces(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('/keamanan-privasi', false);
        foreach (['core', 'kesantrian', 'keuangan', 'notifikasi', 'cms', 'ppdb', 'portal_wali', 'ledger', 'pajak', 'payroll', 'pembiayaan', 'pengadaan', 'akademik', 'asrama', 'tahfidz', 'kesehatan', 'kegiatan', 'mutu', 'crm', 'koperasi', 'file_storage', 'ai'] as $modulePath) {
            $response->assertSee('<loc>'.url('/'.$modulePath).'</loc>', false);
            $response->assertDontSee('<loc>'.url('/modul/'.$modulePath).'</loc>', false);
        }
        foreach (['/cara-kerja', '/untuk-lembaga', '/layanan', '/status-layanan', '/bantuan', '/aksesibilitas'] as $path) {
            $response->assertDontSee($path, false);
        }
    }

    public function test_legacy_privacy_and_terms_aliases_redirect_to_canonical_documents(): void
    {
        $this->get('/privasi')->assertRedirect(route('legal.privacy'));
        $this->get('/ketentuan')->assertRedirect(route('legal.terms'));
    }

    public function test_module_detail_exposes_readiness_context_without_production_promise(): void
    {
        $response = $this->get('/core');

        $response->assertOk();
        $response->assertSee('Roadmap — perlu validasi', false);
        $response->assertSee('Digunakan oleh', false);
        $response->assertSee('Prasyarat kesiapan', false);
        $response->assertSee('rel="canonical"', false);
        $response->assertDontSee('Siap produksi', false);
    }

    public function test_module_urls_use_root_paths_as_canonical_and_redirect_catalog_aliases(): void
    {
        foreach (['core', 'kesantrian', 'keuangan', 'notifikasi', 'cms', 'ppdb', 'portal_wali', 'ledger', 'pajak', 'payroll', 'pembiayaan', 'pengadaan', 'akademik', 'asrama', 'tahfidz', 'kesehatan', 'kegiatan', 'mutu', 'crm', 'koperasi', 'file_storage', 'ai'] as $modulePath) {
            $canonicalPath = '/'.$modulePath;

            $this->get($canonicalPath)
                ->assertOk()
                ->assertSee('<link rel="canonical" href="'.url($canonicalPath).'"', false);
            $this->get('/modul/'.$modulePath)
                ->assertStatus(301)
                ->assertRedirect(url($canonicalPath));
        }
    }

    public function test_tenant_cannot_render_central_information_surfaces(): void
    {
        $this->createRuntimeTenant('central-pages-boundary', 'Tenant Central Pages', 'central-pages-boundary.localhost');

        foreach (['/jelajahi-platform', '/cara-kerja', '/status-layanan', '/keamanan-privasi', '/kontak'] as $path) {
            $response = $this->call('GET', 'http://central-pages-boundary.localhost'.$path, [], [], [], [
                'HTTP_HOST' => 'central-pages-boundary.localhost',
                'SERVER_NAME' => 'central-pages-boundary.localhost',
            ]);

            $response->assertNotFound();
        }
    }
}
