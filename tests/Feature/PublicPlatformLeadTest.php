<?php

namespace Tests\Feature;

use App\Models\PlatformInstitutionLead;
use App\Support\PublicModulePaths;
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

    public function test_live_legacy_v3_route_redirects_permanently_to_home(): void
    {
        $this->get('/v3')
            ->assertStatus(301)
            ->assertRedirect(url('/'));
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
        $response->assertDontSee('<loc>'.url('/chat').'</loc>', false);
        foreach (PublicModulePaths::SLUGS as $modulePath) {
            $canonicalPath = PublicModulePaths::canonicalPath($modulePath);
            $response->assertSee('<loc>'.url($canonicalPath).'</loc>', false);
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
        $response->assertSee('href="'.route('public.module.keuangan').'"', false);
        $response->assertSee('rel="canonical"', false);
        $response->assertDontSee('Siap produksi', false);
    }

    public function test_module_urls_use_safe_canonical_paths_and_redirect_available_catalog_aliases(): void
    {
        foreach (PublicModulePaths::SLUGS as $modulePath) {
            $canonicalPath = PublicModulePaths::canonicalPath($modulePath);

            $this->get($canonicalPath)
                ->assertOk()
                ->assertSee('<link rel="canonical" href="'.url($canonicalPath).'"', false);

            if ($canonicalPath !== '/modul/'.$modulePath) {
                $this->get('/modul/'.$modulePath)
                    ->assertStatus(301)
                    ->assertRedirect(url($canonicalPath));
            }
        }

        $modulePage = $this->get('/core')->assertOk();
        $explorePage = $this->get('/jelajahi-platform')->assertOk();

        foreach (PublicModulePaths::SLUGS as $modulePath) {
            $canonicalLink = 'href="'.url(PublicModulePaths::canonicalPath($modulePath)).'"';

            $modulePage->assertSee($canonicalLink, false);
            $explorePage->assertSee($canonicalLink, false);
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
