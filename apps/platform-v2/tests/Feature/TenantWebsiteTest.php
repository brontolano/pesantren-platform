<?php

namespace Tests\Feature;

use App\Models\ModuleCatalogItem;
use App\Models\Organization;
use App\Models\TenantAdmin;
use App\Models\TenantDomain;
use App\Models\TenantModuleEntitlement;
use App\Models\TenantSitePage;
use App\Models\TenantSiteProfile;
use App\Models\TenantSiteRevision;
use App\Services\Provisioning\TenantDatabaseProvisioner;
use App\Services\Tenancy\PublicTenantSiteCache;
use App\Services\Tenancy\TenantConnection;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\Support\FakeTenantDatabaseProvisioner;
use Tests\TestCase;

class TenantWebsiteTest extends TestCase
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

    public function test_tenant_can_keep_draft_private_preview_publish_and_restore_previous_revision(): void
    {
        $organization = $this->readyOrganization('cms-satu.test', 'Pondok Satu');
        $this->enableIdentity($organization);
        $this->createTenantAdmin($organization);
        $this->tenantLogin($organization);
        $this->assertAuthenticated('tenant');

        $this->get($this->tenantRoute('tenant.site.edit', $organization))->assertOk()->assertSee('Situs publik pesantren')->assertSee('Lihat pratinjau draf tersimpan');
        $this->saveDraft($organization, 'Madrasah Nur Ilmi', 'Profil publik pertama.', 'Pondok Bunga', 'publik@nur.test');
        $this->get($this->centralPublicRoute('tenant.sites.show', $organization->slug))->assertNotFound();

        $firstPreview = $this->previewAndPublish($organization, 'Madrasah Nur Ilmi');
        $this->get($this->centralPublicRoute('tenant.sites.show', $organization->slug))
            ->assertOk()->assertSee('Madrasah Nur Ilmi')->assertSee('Profil publik pertama.')
            ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1">', false)
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta property="og:url" content="'.$this->centralPublicRoute('tenant.sites.show', $organization->slug).'">', false)
            ->assertSee('<meta name="twitter:card"', false)
            ->assertSee('@media(max-width:700px)', false)
            ->assertDontSee('<script', false)
            ->assertSee('Pondok Bunga')->assertSee('publik@nur.test')
            ->assertDontSee('admin@cms-satu.test')->assertDontSee('Pondok Satu');

        $this->saveDraft($organization, 'Madrasah Nur Ilmi Baru', 'Profil publik kedua.', 'Jalan Damai', 'kontak@nur.test');
        $this->previewAndPublish($organization, 'Madrasah Nur Ilmi Baru');
        $this->get($this->centralPublicRoute('tenant.sites.show', $organization->slug))->assertOk()->assertSee('Madrasah Nur Ilmi Baru');

        $oldRevision = $this->tenantRevision($organization, $firstPreview);
        $this->post($this->tenantRoute('tenant.site.revisions.restore', $organization, ['revisionId' => $oldRevision->id]), ['confirmation' => '1'])->assertRedirect(route('tenant.site.edit'));
        $this->get($this->centralPublicRoute('tenant.sites.show', $organization->slug))->assertOk()->assertSee('Madrasah Nur Ilmi')->assertDontSee('Madrasah Nur Ilmi Baru');
        $this->assertDatabaseHas('audit_events', ['event' => 'cms.site_published', 'organization_id' => $organization->id], 'central');
        $this->assertDatabaseHas('audit_events', ['event' => 'cms.site_revision_restored', 'organization_id' => $organization->id], 'central');
    }

    public function test_published_site_cache_is_scoped_per_organization_and_uses_a_bounded_ttl(): void
    {
        $first = $this->readyOrganization('cache-satu.test', 'Pondok Cache Satu');
        $second = $this->readyOrganization('cache-dua.test', 'Pondok Cache Dua');

        $firstProfile = PublicTenantSiteCache::profile($first, fn (): array => ['public_name' => 'Cache Satu']);
        $firstCachedProfile = PublicTenantSiteCache::profile($first, fn (): array => ['public_name' => 'Nilai usang']);
        $secondProfile = PublicTenantSiteCache::profile($second, fn (): array => ['public_name' => 'Cache Dua']);
        $firstPage = PublicTenantSiteCache::page($first, 'sejarah', fn (): array => ['title' => 'Sejarah Satu']);
        $firstCachedPage = PublicTenantSiteCache::page($first, 'sejarah', fn (): array => ['title' => 'Nilai halaman usang']);
        $secondPage = PublicTenantSiteCache::page($second, 'sejarah', fn (): array => ['title' => 'Sejarah Dua']);
        $firstNavigation = PublicTenantSiteCache::navigation($first, fn (): array => [['slug' => 'sejarah-satu']]);
        $firstCachedNavigation = PublicTenantSiteCache::navigation($first, fn (): array => [['slug' => 'tautan-usang']]);
        $secondNavigation = PublicTenantSiteCache::navigation($second, fn (): array => [['slug' => 'sejarah-dua']]);

        $this->assertSame(['public_name' => 'Cache Satu'], $firstProfile);
        $this->assertSame($firstProfile, $firstCachedProfile);
        $this->assertSame(['public_name' => 'Cache Dua'], $secondProfile);
        $this->assertSame(['title' => 'Sejarah Satu'], $firstPage);
        $this->assertSame($firstPage, $firstCachedPage);
        $this->assertSame(['title' => 'Sejarah Dua'], $secondPage);
        $this->assertSame([['slug' => 'sejarah-satu']], $firstNavigation);
        $this->assertSame($firstNavigation, $firstCachedNavigation);
        $this->assertSame([['slug' => 'sejarah-dua']], $secondNavigation);
        $this->assertSame(60, PublicTenantSiteCache::TTL_SECONDS);
    }

    public function test_repeat_public_site_request_reuses_tenant_database_snapshots(): void
    {
        $organization = $this->readyOrganization('cache-query.test', 'Pondok Cache Query');
        $this->enableIdentity($organization);
        $this->createTenantAdmin($organization);
        $this->tenantLogin($organization);
        $this->saveDraft($organization, 'Pondok Cache Query', 'Profil yang sudah terbit.', '', '');
        $this->previewAndPublish($organization, 'Pondok Cache Query');

        $tenantQueryCount = 0;
        DB::listen(function (QueryExecuted $query) use (&$tenantQueryCount): void {
            if ($query->connectionName === 'tenant') {
                $tenantQueryCount++;
            }
        });

        $this->get($this->centralPublicRoute('tenant.sites.show', $organization->slug))->assertOk();
        $queriesAfterFirstRequest = $tenantQueryCount;
        $this->assertGreaterThan(0, $queriesAfterFirstRequest);

        $this->get($this->centralPublicRoute('tenant.sites.show', $organization->slug))->assertOk();
        $this->assertSame($queriesAfterFirstRequest, $tenantQueryCount);
    }

    public function test_verified_public_tenant_domain_serves_only_the_published_public_site(): void
    {
        $loginDomain = 'pondok-login-terpisah.test';
        $publicDomain = TenantDomain::query()->create([
            'organization_id' => $this->readyOrganization($loginDomain, 'Pondok Domain Publik')->id,
            'domain' => 'www.pondok-publik.test',
            'purpose' => 'public',
            'is_canonical' => false,
        ]);
        $organization = Organization::query()->findOrFail($publicDomain->organization_id);
        $this->enableIdentity($organization);
        $this->createTenantAdmin($organization);

        $this->get('http://www.pondok-publik.test/')->assertNotFound();
        $publicDomain->forceFill(['verified_at' => now()])->save();
        $this->tenantLogin($organization);
        $this->saveDraft($organization, 'Pondok Domain Publik', 'Situs publik terpisah.', '', '');
        $this->previewAndPublish($organization, 'Pondok Domain Publik');
        $connections = app(TenantConnection::class);
        $connections->forOrganization($organization);
        try {
            $admin = TenantAdmin::query()->where('email', 'admin@'.$loginDomain)->firstOrFail();
            $page = TenantSitePage::query()->create([
                'slug' => 'sejarah',
                'draft_snapshot' => ['title' => 'Sejarah pondok', 'slug' => 'sejarah', 'description' => 'Perjalanan pesantren.', 'body' => 'Awal berdiri.', 'show_in_navigation' => true],
                'draft_version' => 1,
            ]);
            $revision = $page->revisions()->create([
                'draft_version' => 1,
                'snapshot' => ['title' => 'Sejarah pondok', 'slug' => 'sejarah', 'description' => 'Perjalanan pesantren.', 'body' => 'Awal berdiri.', 'show_in_navigation' => true],
                'published_by_tenant_admin_id' => $admin->getKey(),
                'published_at' => now(),
            ]);
            $page->forceFill(['published_revision_id' => $revision->getKey(), 'published_at' => now()])->save();
        } finally {
            $connections->clear();
        }

        $this->get('http://www.pondok-publik.test/')
            ->assertOk()
            ->assertSee('Pondok Domain Publik')
            ->assertSee('<link rel="canonical" href="http://www.pondok-publik.test/">', false)
            ->assertSee('<meta property="og:url" content="http://www.pondok-publik.test/">', false)
            ->assertSee('href="http://www.pondok-publik.test/p/sejarah"', false);
        $this->get('http://www.pondok-publik.test/p/sejarah')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="http://www.pondok-publik.test/p/sejarah">', false)
            ->assertSee('<meta property="og:url" content="http://www.pondok-publik.test/p/sejarah">', false)
            ->assertSee('Sejarah pondok');
        $this->get('http://www.pondok-publik.test/pondok/login')->assertNotFound();
        $this->get('http://www.pondok-publik.test/platform/login')->assertNotFound();
        $this->get('http://www.pondok-publik.test/s/'.$organization->slug)->assertNotFound();
        $this->get('http://'.$loginDomain.'/')->assertNotFound();
        $this->get('http://'.$loginDomain.'/s/'.$organization->slug)->assertNotFound();
    }

    public function test_preview_token_is_bound_to_session_and_draft_version(): void
    {
        $organization = $this->readyOrganization('cms-stale.test', 'Pondok Stale');
        $this->enableIdentity($organization);
        $this->createTenantAdmin($organization);
        $this->tenantLogin($organization);
        $this->assertAuthenticated('tenant');
        $this->saveDraft($organization, 'Pondok Versi A', 'Draf lama.', '', '');

        $response = $this->post($this->tenantRoute('tenant.site.preview.create', $organization));
        $token = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
        $this->get($this->tenantRoute('tenant.site.preview', $organization, ['token' => $token]))->assertOk()->assertSee('Pondok Versi A')->assertSee('Ringkasan perubahan')->assertSee('Profil publik baru');
        $this->saveDraft($organization, 'Pondok Versi B', 'Draf baru.', '', '');
        $this->get($this->tenantRoute('tenant.site.preview', $organization, ['token' => $token]))->assertStatus(409);
        $this->post($this->tenantRoute('tenant.site.publish', $organization, ['token' => $token]), ['confirmation' => '1'])->assertStatus(409);

        $this->flushSession();
        $this->get($this->tenantRoute('tenant.site.preview', $organization, ['token' => $token]))->assertForbidden();
    }

    public function test_unpublished_disabled_and_unknown_tenant_sites_are_not_public(): void
    {
        $organization = $this->readyOrganization('cms-off.test', 'Pondok Tanpa Modul');
        $this->get($this->centralPublicRoute('tenant.sites.show', $organization->slug))->assertNotFound();
        $this->enableIdentity($organization);
        $this->get($this->centralPublicRoute('tenant.sites.show', $organization->slug))->assertNotFound();
        $this->get($this->centralPublicRoute('tenant.sites.show', 'tidak-ada'))->assertNotFound();
    }

    public function test_public_pages_and_logos_remain_isolated_between_tenants(): void
    {
        $first = $this->readyOrganization('cms-one.test', 'Lembaga Satu Internal');
        $second = $this->readyOrganization('cms-two.test', 'Lembaga Dua Internal');
        $this->enableIdentity($first);
        $this->enableIdentity($second);
        $this->createTenantAdmin($first);
        $this->createTenantAdmin($second);

        $this->tenantLogin($first);
        $this->post($this->tenantRoute('tenant.site.draft', $first), [
            'public_name' => 'Pondok Cahaya Satu', 'description' => 'Profil pertama', 'address' => '', 'email' => '', 'phone' => '', 'links' => [],
            'public_logo' => UploadedFile::fake()->image('satu.png'),
        ])->assertRedirect();
        $this->previewAndPublish($first, 'Pondok Cahaya Satu');
        $firstProfile = $this->tenantProfile($first);
        $this->assertStringStartsWith('branding/', $firstProfile->draft_profile['logo_path']);

        $this->tenantLogin($second);
        $this->saveDraft($second, 'Pondok Cahaya Dua', 'Profil kedua', '', '');
        $this->previewAndPublish($second, 'Pondok Cahaya Dua');

        $this->get($this->centralPublicRoute('tenant.sites.show', $first->slug))->assertOk()->assertSee('Pondok Cahaya Satu')->assertDontSee('Pondok Cahaya Dua');
        $this->get($this->centralPublicRoute('tenant.sites.show', $second->slug))->assertOk()->assertSee('Pondok Cahaya Dua')->assertDontSee('Pondok Cahaya Satu');
        $this->get($this->centralPublicRoute('tenant.sites.logo', $first->slug))->assertOk();
        $logoPath = storage_path($this->temporaryTenantFiles.'/'.$first->id.'/'.$firstProfile->draft_profile['logo_path']);
        $this->assertFileExists($logoPath);
        $this->get($this->centralPublicRoute('tenant.sites.logo', $second->slug))->assertNotFound();
    }

    private function saveDraft(Organization $organization, string $name, string $description, string $address, string $email): void
    {
        $this->post($this->tenantRoute('tenant.site.draft', $organization), [
            'public_name' => $name,
            'description' => $description,
            'address' => $address,
            'email' => $email,
            'phone' => '',
            'links' => [],
        ])->assertRedirect();
    }

    private function previewAndPublish(Organization $organization, string $expectedName): int
    {
        $response = $this->post($this->tenantRoute('tenant.site.preview.create', $organization));
        $token = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
        $hasPublishedVersion = $this->tenantProfile($organization)->published_revision_id !== null;
        $preview = $this->get($this->tenantRoute('tenant.site.preview', $organization, ['token' => $token]));
        $preview->assertOk()->assertSee($expectedName)->assertSee('Ringkasan perubahan')->assertSee($hasPublishedVersion ? 'Nama publik' : 'Profil publik baru')->assertSee('Terbitkan situs');
        $this->post($this->tenantRoute('tenant.site.publish', $organization, ['token' => $token]), ['confirmation' => '1'])->assertRedirect(route('tenant.site.edit'));

        return $this->tenantProfile($organization)->published_revision_id;
    }

    private function readyOrganization(string $domain, string $name): Organization
    {
        $organization = Organization::query()->create([
            'name' => $name,
            'slug' => str_replace('.', '-', $domain),
            'organization_type' => 'pesantren',
            'canonical_domain' => $domain,
            'first_admin_email' => 'admin@'.$domain,
            'setup_state' => 'ready',
            'service_state' => 'active',
        ]);
        TenantDomain::query()->create(['organization_id' => $organization->id, 'domain' => $domain, 'is_canonical' => true, 'verified_at' => now()]);
        $this->app->instance(TenantDatabaseProvisioner::class, new FakeTenantDatabaseProvisioner);
        app(TenantDatabaseProvisioner::class)->provision($organization);

        return $organization->fresh();
    }

    private function enableIdentity(Organization $organization): void
    {
        $module = ModuleCatalogItem::query()->firstOrCreate(['key' => 'identity'], [
            'name' => 'Identitas pesantren',
            'description' => 'Profil publik organisasi.',
            'available' => true,
            'implemented' => true,
        ]);
        $module->forceFill(['available' => true, 'implemented' => true])->save();
        TenantModuleEntitlement::query()->firstOrCreate([
            'organization_id' => $organization->id,
            'module_catalog_item_id' => $module->id,
        ]);
    }

    private function createTenantAdmin(Organization $organization): void
    {
        $this->get('http://'.$organization->canonical_domain.'/pondok/login')->assertOk();
        $connection = app(TenantConnection::class);
        $connection->forOrganization($organization);
        try {
            TenantAdmin::query()->create(['name' => 'Admin Privat', 'email' => 'admin@'.$organization->canonical_domain, 'password' => 'password-test-1234', 'is_active' => true]);
        } finally {
            $connection->clear();
        }
    }

    private function tenantLogin(Organization $organization): void
    {
        // Each tenant domain has its own scoped browser session in production.
        $this->flushSession();
        $this->post('http://'.$organization->canonical_domain.'/pondok/login', [
            'email' => 'admin@'.$organization->canonical_domain,
            'password' => 'password-test-1234',
        ])->assertRedirect();

        $connection = app(TenantConnection::class);
        $connection->forOrganization($organization);
        try {
            $admin = TenantAdmin::query()->where('email', 'admin@'.$organization->canonical_domain)->firstOrFail();
        } finally {
            $connection->clear();
        }
        $this->actingAs($admin, 'tenant')->withSession(['tenant_context_id' => $organization->id]);
    }

    private function tenantRoute(string $name, Organization $organization, array $parameters = []): string
    {
        return 'http://'.$organization->canonical_domain.parse_url(route($name, $parameters), PHP_URL_PATH);
    }

    private function tenantProfile(Organization $organization): TenantSiteProfile
    {
        $connection = app(TenantConnection::class);
        $connection->forOrganization($organization);
        try {
            return TenantSiteProfile::query()->findOrFail(1);
        } finally {
            $connection->clear();
        }
    }

    private function tenantRevision(Organization $organization, int $revisionId): TenantSiteRevision
    {
        $connection = app(TenantConnection::class);
        $connection->forOrganization($organization);
        try {
            return TenantSiteRevision::query()->findOrFail($revisionId);
        } finally {
            $connection->clear();
        }
    }

    private function centralPublicRoute(string $name, mixed $parameters = []): string
    {
        return rtrim((string) config('app.url', 'http://localhost'), '/').route($name, $parameters, false);
    }
}
