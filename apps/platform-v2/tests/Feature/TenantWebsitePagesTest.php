<?php

namespace Tests\Feature;

use App\Models\ModuleCatalogItem;
use App\Models\Organization;
use App\Models\TenantAdmin;
use App\Models\TenantDomain;
use App\Models\TenantModuleEntitlement;
use App\Models\TenantSitePage;
use App\Models\TenantSiteProfile;
use App\Services\Provisioning\TenantDatabaseProvisioner;
use App\Services\Tenancy\TenantConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Support\FakeTenantDatabaseProvisioner;
use Tests\TestCase;

class TenantWebsitePagesTest extends TestCase
{
    use RefreshDatabase;

    private string $temporaryTenantFiles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->temporaryTenantFiles = 'framework/testing-tenant-files/'.bin2hex(random_bytes(6));
        config(['tenancy.storage_root' => $this->temporaryTenantFiles]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path($this->temporaryTenantFiles));
        parent::tearDown();
    }

    public function test_page_draft_preview_publish_and_restore_are_safe_and_tenant_scoped(): void
    {
        $first = $this->readyOrganization('pages-one.test', 'Pondok Satu Internal');
        $second = $this->readyOrganization('pages-two.test', 'Pondok Dua Internal');
        $this->enableIdentity($first);
        $this->enableIdentity($second);
        $this->createTenantAdmin($first);
        $this->createTenantAdmin($second);
        $this->publishProfile($first, 'Pondok Cahaya Satu');
        $this->publishProfile($second, 'Pondok Cahaya Dua');

        $this->tenantLogin($first);
        $this->get($this->tenantRoute('tenant.site-pages.index', $first))->assertOk()->assertSee('Halaman situs');
        $this->post($this->tenantRoute('tenant.site-pages.store', $first), [
            'title' => 'Sejarah pesantren', 'slug' => 'sejarah', 'description' => 'Perjalanan pondok',
            'body' => "Awal berdiri.\n<script>alert('xss')</script>", 'show_in_navigation' => '1',
        ])->assertSessionHasNoErrors();
        $page = $this->tenantPage($first, 'sejarah');
        $this->get($this->centralPublicRoute('tenant.sites.pages.show', [$first->slug, 'sejarah']))->assertNotFound();

        $previewResponse = $this->post($this->tenantRoute('tenant.site-pages.preview.create', $first, ['pageId' => $page->id]));
        $token = basename(parse_url($previewResponse->headers->get('Location'), PHP_URL_PATH));
        $this->get($this->tenantRoute('tenant.site-pages.preview', $first, ['pageId' => $page->id, 'token' => $token]))
            ->assertOk()->assertSee('Pondok Cahaya Satu')->assertSee('Sejarah pesantren')->assertSee('Ringkasan perubahan')
            ->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert', false);
        $this->post($this->tenantRoute('tenant.site-pages.publish', $first, ['pageId' => $page->id, 'token' => $token]), ['confirmation' => '1'])->assertRedirect();
        $firstRevision = $this->tenantPage($first, 'sejarah')->published_revision_id;
        $this->get($this->centralPublicRoute('tenant.sites.pages.show', [$first->slug, 'sejarah']))
            ->assertOk()->assertSee('Sejarah pesantren')->assertSee('Awal berdiri.')
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="og:url" content="'.$this->centralPublicRoute('tenant.sites.pages.show', [$first->slug, 'sejarah']).'">', false)
            ->assertSee('<meta name="twitter:card"', false)
            ->assertDontSee('<script>', false)->assertSee('&lt;script&gt;', false)->assertSee('Sejarah pesantren');
        $this->get($this->centralPublicRoute('tenant.sites.show', $first->slug))->assertOk()->assertSee($this->centralPublicRoute('tenant.sites.pages.show', [$first->slug, 'sejarah']), false);

        $this->put($this->tenantRoute('tenant.site-pages.update', $first, ['pageId' => $page->id]), [
            'title' => 'Sejarah terbaru', 'slug' => 'sejarah', 'description' => '', 'body' => 'Isi baru',
            'show_in_navigation' => '1', 'draft_version' => $page->draft_version,
        ])->assertSessionHasNoErrors();
        $page = $this->tenantPage($first, 'sejarah');
        $this->get($this->tenantRoute('tenant.site-pages.index', $first))->assertOk()->assertSee('Draf berubah');
        $this->publishPage($first, $page->id);
        $this->get($this->centralPublicRoute('tenant.sites.pages.show', [$first->slug, 'sejarah']))->assertOk()->assertSee('Sejarah terbaru')->assertSee('Isi baru');
        $this->get($this->centralPublicRoute('tenant.sites.show', $first->slug))->assertOk()->assertSee('Sejarah terbaru');

        $this->post($this->tenantRoute('tenant.site-pages.revisions.restore', $first, [
            'pageId' => $page->id,
            'revisionId' => $firstRevision,
        ]), ['confirmation' => '1'])->assertRedirect();
        $this->get($this->centralPublicRoute('tenant.sites.pages.show', [$first->slug, 'sejarah']))->assertOk()->assertSee('Sejarah pesantren')->assertDontSee('Isi baru');
        $this->get($this->centralPublicRoute('tenant.sites.show', $first->slug))->assertOk()->assertSee('Sejarah pesantren')->assertDontSee('Sejarah terbaru');

        $this->tenantLogin($second);
        $this->post($this->tenantRoute('tenant.site-pages.store', $second), [
            'title' => 'Sejarah kedua', 'slug' => 'sejarah', 'description' => '', 'body' => 'Rahasia pondok kedua',
        ])->assertSessionHasNoErrors();
        $secondPage = $this->tenantPage($second, 'sejarah');
        $this->publishPage($second, $secondPage->id);
        $this->get($this->centralPublicRoute('tenant.sites.pages.show', [$second->slug, 'sejarah']))->assertOk()->assertSee('Rahasia pondok kedua')->assertDontSee('Awal berdiri.');
        $this->get($this->centralPublicRoute('tenant.sites.pages.show', [$first->slug, 'sejarah']))->assertOk()->assertSee('Sejarah pesantren')->assertDontSee('Rahasia pondok kedua');
    }

    public function test_stale_page_preview_cannot_publish_after_draft_changes(): void
    {
        $organization = $this->readyOrganization('pages-stale.test', 'Pondok Stale Internal');
        $this->enableIdentity($organization);
        $this->createTenantAdmin($organization);
        $this->publishProfile($organization, 'Pondok Aman');
        $this->tenantLogin($organization);
        $this->post($this->tenantRoute('tenant.site-pages.store', $organization), [
            'title' => 'Draf A', 'slug' => 'draf', 'description' => '', 'body' => 'Versi lama',
        ])->assertSessionHasNoErrors();
        $page = $this->tenantPage($organization, 'draf');
        $preview = $this->post($this->tenantRoute('tenant.site-pages.preview.create', $organization, ['pageId' => $page->id]));
        $token = basename(parse_url($preview->headers->get('Location'), PHP_URL_PATH));
        $this->put($this->tenantRoute('tenant.site-pages.update', $organization, ['pageId' => $page->id]), [
            'title' => 'Draf B', 'slug' => 'draf', 'description' => '', 'body' => 'Versi baru', 'draft_version' => $page->draft_version,
        ])->assertSessionHasNoErrors();
        $this->get($this->tenantRoute('tenant.site-pages.preview', $organization, ['pageId' => $page->id, 'token' => $token]))->assertStatus(409);
        $this->post($this->tenantRoute('tenant.site-pages.publish', $organization, ['pageId' => $page->id, 'token' => $token]), ['confirmation' => '1'])->assertStatus(409);
        $this->get($this->centralPublicRoute('tenant.sites.pages.show', [$organization->slug, 'draf']))->assertNotFound();
    }

    private function publishPage(Organization $organization, int $pageId): void
    {
        $response = $this->post($this->tenantRoute('tenant.site-pages.preview.create', $organization, ['pageId' => $pageId]));
        $token = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
        $this->get($this->tenantRoute('tenant.site-pages.preview', $organization, ['pageId' => $pageId, 'token' => $token]))->assertOk();
        $this->post($this->tenantRoute('tenant.site-pages.publish', $organization, ['pageId' => $pageId, 'token' => $token]), ['confirmation' => '1'])->assertRedirect();
    }

    private function readyOrganization(string $domain, string $name): Organization
    {
        $organization = Organization::query()->create([
            'name' => $name, 'slug' => str_replace('.', '-', $domain), 'organization_type' => 'pesantren',
            'canonical_domain' => $domain, 'first_admin_email' => 'admin@'.$domain,
            'setup_state' => 'ready', 'service_state' => 'active',
        ]);
        TenantDomain::query()->create(['organization_id' => $organization->id, 'domain' => $domain, 'is_canonical' => true, 'verified_at' => now()]);
        $this->app->instance(TenantDatabaseProvisioner::class, new FakeTenantDatabaseProvisioner);
        app(TenantDatabaseProvisioner::class)->provision($organization);

        return $organization->fresh();
    }

    private function enableIdentity(Organization $organization): void
    {
        $module = ModuleCatalogItem::query()->firstOrCreate(['key' => 'identity'], [
            'name' => 'Identitas pesantren', 'description' => 'Profil publik organisasi.', 'available' => true, 'implemented' => true,
        ]);
        $module->forceFill(['available' => true, 'implemented' => true])->save();
        TenantModuleEntitlement::query()->firstOrCreate(['organization_id' => $organization->id, 'module_catalog_item_id' => $module->id]);
    }

    private function createTenantAdmin(Organization $organization): void
    {
        $this->get('http://'.$organization->canonical_domain.'/pondok/login')->assertOk();
        $connections = app(TenantConnection::class);
        $connections->forOrganization($organization);
        try {
            TenantAdmin::query()->create(['name' => 'Admin Pondok', 'email' => 'admin@'.$organization->canonical_domain, 'password' => 'password-test-1234', 'is_active' => true]);
        } finally {
            $connections->clear();
        }
    }

    private function tenantLogin(Organization $organization): void
    {
        // Each tenant domain has its own scoped browser session in production.
        $this->flushSession();
        $this->post('http://'.$organization->canonical_domain.'/pondok/login', [
            'email' => 'admin@'.$organization->canonical_domain, 'password' => 'password-test-1234',
        ])->assertRedirect();
        $connections = app(TenantConnection::class);
        $connections->forOrganization($organization);
        try {
            $admin = TenantAdmin::query()->where('email', 'admin@'.$organization->canonical_domain)->firstOrFail();
        } finally {
            $connections->clear();
        }
        $this->actingAs($admin, 'tenant')->withSession(['tenant_context_id' => $organization->id]);
    }

    private function tenantRoute(string $name, Organization $organization, array $parameters = []): string
    {
        return 'http://'.$organization->canonical_domain.parse_url(route($name, $parameters), PHP_URL_PATH);
    }

    private function tenantPage(Organization $organization, string $slug): TenantSitePage
    {
        $connections = app(TenantConnection::class);
        $connections->forOrganization($organization);
        try {
            return TenantSitePage::query()->where('slug', $slug)->firstOrFail();
        } finally {
            $connections->clear();
        }
    }

    private function publishProfile(Organization $organization, string $name): void
    {
        $connections = app(TenantConnection::class);
        $connections->forOrganization($organization);
        try {
            $profile = TenantSiteProfile::query()->create(['draft_profile' => ['public_name' => $name], 'draft_version' => 1]);
            $revision = $profile->revisions()->create([
                'draft_version' => 1, 'snapshot' => ['public_name' => $name], 'published_at' => now(),
            ]);
            $profile->forceFill(['published_revision_id' => $revision->getKey(), 'published_at' => now()])->save();
        } finally {
            $connections->clear();
        }
    }

    private function centralPublicRoute(string $name, mixed $parameters = []): string
    {
        return rtrim((string) config('app.url', 'http://localhost'), '/').route($name, $parameters, false);
    }
}
