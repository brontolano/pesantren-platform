<?php

namespace Tests\Feature;

use App\Models\PlatformAnnouncement;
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

        $this->ensurePpdbTestingSchemaReady(['platform_institution_leads', 'platform_announcements', 'tenants', 'domains']);
        $this->truncatePpdbTables(['platform_institution_leads', 'platform_announcements', 'domains', 'tenants']);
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
            '/cara-kerja' => 'Cara kerja',
            '/untuk-lembaga' => 'Untuk lembaga',
            '/layanan' => 'Layanan',
            '/status-layanan' => 'Status layanan',
            '/bantuan' => 'Pertanyaan umum',
            '/keamanan-privasi' => 'Keamanan dan privasi',
            '/aksesibilitas' => 'Aksesibilitas',
        ];

        foreach ($surfaces as $path => $content) {
            $response = $this->get($path);

            $response->assertOk();
            $response->assertSee($content, false);
            $response->assertSee('class="skip-link" href="#main"', false);
        }
    }

    public function test_status_layanan_hanya_menampilkan_status_publik_yang_disetujui_dan_mengarsipkan_yang_selesai(): void
    {
        PlatformAnnouncement::query()->create([
            'target_scope' => 'all',
            'title' => 'Pemeliharaan terjadwal',
            'body' => 'Layanan kembali normal setelah pemeliharaan.',
            'category' => 'teknis',
            'priority' => 'normal',
            'status' => 'published',
            'public_visible' => true,
            'published_at' => now()->subHour(),
        ]);
        PlatformAnnouncement::query()->create([
            'target_scope' => 'all',
            'title' => 'Gangguan selesai',
            'body' => 'Gangguan telah selesai.',
            'category' => 'teknis',
            'priority' => 'penting',
            'status' => 'published',
            'public_visible' => true,
            'published_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
        ]);
        PlatformAnnouncement::query()->create([
            'target_scope' => 'all',
            'title' => 'Catatan internal',
            'body' => 'Hanya untuk pengelola.',
            'category' => 'informasi',
            'priority' => 'normal',
            'status' => 'published',
            'public_visible' => false,
            'published_at' => now()->subHour(),
        ]);
        PlatformAnnouncement::query()->create([
            'target_scope' => 'tenant',
            'tenant_id' => 'tenant-internal',
            'title' => 'Pesan tenant',
            'body' => 'Tidak untuk umum.',
            'category' => 'informasi',
            'priority' => 'normal',
            'status' => 'published',
            'public_visible' => true,
            'published_at' => now()->subHour(),
        ]);

        $response = $this->get('/status-layanan');

        $response->assertOk();
        $response->assertSee('Pemeliharaan terjadwal', false);
        $response->assertSee('Gangguan selesai', false);
        $response->assertSee('Arsip status', false);
        $response->assertDontSee('Catatan internal', false);
        $response->assertDontSee('Pesan tenant', false);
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
        foreach (['/cara-kerja', '/untuk-lembaga', '/layanan', '/status-layanan', '/bantuan', '/keamanan-privasi'] as $path) {
            $response->assertSee($path, false);
        }
    }

    public function test_legacy_privacy_and_terms_aliases_redirect_to_canonical_documents(): void
    {
        $this->get('/privasi')->assertRedirect(route('legal.privacy'));
        $this->get('/ketentuan')->assertRedirect(route('legal.terms'));
    }

    public function test_module_detail_exposes_readiness_context_without_production_promise(): void
    {
        $response = $this->get('/modul/core');

        $response->assertOk();
        $response->assertSee('Roadmap — perlu validasi', false);
        $response->assertSee('Digunakan oleh', false);
        $response->assertSee('Prasyarat kesiapan', false);
        $response->assertSee('rel="canonical"', false);
        $response->assertDontSee('Siap produksi', false);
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
