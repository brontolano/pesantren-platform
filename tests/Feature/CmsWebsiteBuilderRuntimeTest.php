<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Tenant;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Modules\CMS\Filament\Pages\WebsiteBuilder;
use Modules\CMS\Http\Controllers\TenantLandingPageController;
use Modules\CMS\Models\WebsiteSection;
use Modules\CMS\Models\WebsiteSetting;
use Modules\CMS\Services\TenantWebsiteService;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

/** Runtime CMS-02: draf, preview, publish, restore, dan isolasi tenant. */
class CmsWebsiteBuilderRuntimeTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    /** @var array<int, string> */
    private array $tenantIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'website_sections',
            'website_settings',
            'settings',
            'users',
            'domains',
            'tenants',
        ]);
        $this->truncatePpdbTables([
            'website_sections',
            'website_settings',
            'settings',
            'model_has_roles',
            'role_has_permissions',
            'model_has_permissions',
            'users',
            'domains',
            'tenants',
        ]);

        if (! Schema::connection('pgsql')->hasTable('roles')) {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function tearDown(): void
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        try {
            foreach ($this->tenantIds as $tenantId) {
                $tenant = Tenant::query()->find($tenantId);
                if ($tenant !== null) {
                    $tenant->delete();
                }
            }
        } finally {
            parent::tearDown();
        }
    }

    public function test_draft_preview_publish_restore_dan_isolasi_tenant(): void
    {
        $tenantA = $this->createCmsTenant('cms-runtime-a', 'Pesantren Runtime A');
        $tenantB = $this->createCmsTenant('cms-runtime-b', 'Pesantren Runtime B');

        $adminA = $this->createTenantAdmin($tenantA->id, 'admin-a@cms-runtime.test');
        $adminB = $this->createTenantAdmin($tenantB->id, 'admin-b@cms-runtime.test');

        tenancy()->initialize($tenantA);
        WebsiteSection::create([
            'tenant_id' => $tenantA->id,
            'section_type' => 'hero',
            'sort_order' => 1,
            'is_active' => true,
            'config' => ['title' => 'Versi Publik A'],
        ]);

        $this->actingAs($adminA);
        $builder = Livewire::test(WebsiteBuilder::class);
        $sections = $builder->get('sections');
        $heroIndex = collect($sections)->search(fn (array $section): bool => $section['section_type'] === 'hero');
        $this->assertIsInt($heroIndex);
        $sections[$heroIndex]['config']['title'] = 'Versi Draf A';

        $builder
            ->set('sections', $sections)
            ->call('saveSections')
            ->assertHasNoErrors();

        $draft = WebsiteSetting::getTenantValue('website_builder_draft');
        $this->assertSame('Versi Draf A', $this->heroTitle($draft['sections']));
        $this->assertSame('Versi Publik A', $this->heroTitle(WebsiteSection::query()->get()->map(fn (WebsiteSection $section): array => [
            'section_type' => $section->section_type,
            'config' => $section->config,
        ])->all()), 'published payload changed before publish');

        // URL pratinjau tetap signed dan payload hanya mengambil draf tenant A.
        $signedPath = URL::temporarySignedRoute(
            'tenant.website.preview',
            now()->addMinutes(10),
            ['tenantKey' => $tenantA->id],
            absolute: false,
        );
        $previewRequest = Request::create("http://{$tenantA->domains()->value('domain')}{$signedPath}", 'GET');
        $this->assertTrue(URL::hasValidSignature($previewRequest, absolute: false));
        $previewRequest->headers->set('X-Inertia', 'true');
        app()->instance('request', $previewRequest);

        $preview = app(TenantLandingPageController::class)->preview(
            $tenantA->id,
            app(TenantWebsiteService::class),
        );
        $previewPayload = $preview->toResponse($previewRequest)->getData(true);
        $this->assertTrue($previewPayload['props']['previewMode']);
        $this->assertSame('noindex,nofollow', $previewPayload['props']['website']['seo']['robots']);
        $this->assertSame('Versi Draf A', $this->heroTitle($previewPayload['props']['website']['sections']));

        // Akun tenant B tidak boleh memakai URL/key pratinjau tenant A.
        tenancy()->end();
        tenancy()->initialize($tenantB);
        $this->actingAs($adminB);
        $this->assertHttpStatus(404, fn () => app(TenantLandingPageController::class)->preview(
            $tenantA->id,
            app(TenantWebsiteService::class),
        ));

        // Kembali ke tenant A untuk menerbitkan draf dan membuktikan snapshot lama.
        tenancy()->end();
        tenancy()->initialize($tenantA);
        $this->actingAs($adminA);
        Livewire::test(WebsiteBuilder::class)
            ->call('publishWebsite')
            ->assertHasNoErrors();

        $this->assertNull(WebsiteSetting::getTenantValue('website_builder_draft'));
        $this->assertSame('Versi Draf A', $this->heroTitle(WebsiteSection::query()->get()->map(fn (WebsiteSection $section): array => [
            'section_type' => $section->section_type,
            'config' => $section->config,
        ])->all()));
        $history = WebsiteSetting::getTenantValue('website_builder_history');
        $this->assertSame('Versi Publik A', $this->heroTitle($history[0]['sections']), 'history did not capture the previous published payload');

        // Restore hanya membuat draf; publik tetap versi terakhir sampai publish ulang.
        Livewire::test(WebsiteBuilder::class)
            ->call('restoreVersion', 0)
            ->assertHasNoErrors();
        $restoredDraft = WebsiteSetting::getTenantValue('website_builder_draft');
        $this->assertSame('Versi Publik A', $this->heroTitle($restoredDraft['sections']), 'restore did not load the previous version as draft');
        $this->assertSame('Versi Draf A', $this->heroTitle(WebsiteSection::query()->get()->map(fn (WebsiteSection $section): array => [
            'section_type' => $section->section_type,
            'config' => $section->config,
        ])->all()));

        Livewire::test(WebsiteBuilder::class)
            ->call('publishWebsite')
            ->assertHasNoErrors();
        $this->assertSame('Versi Publik A', $this->heroTitle(WebsiteSection::query()->get()->map(fn (WebsiteSection $section): array => [
            'section_type' => $section->section_type,
            'config' => $section->config,
        ])->all()));
    }

    private function createTenantAdmin(string $tenantId, string $email): User
    {
        $user = User::create([
            'tenant_id' => $tenantId,
            'name' => 'Admin '.$tenantId,
            'email' => $email,
            'password' => 'password',
        ]);
        $user->assignRole('super_admin');

        return $user;
    }

    private function createCmsTenant(string $id, string $name): Tenant
    {
        $tenant = Tenant::create([
            'id' => $id,
            'name' => $name,
            'is_active' => true,
        ]);
        $tenant->domains()->create(['domain' => $id]);
        $tenant->domains()->create(['domain' => "{$id}.localhost"]);
        $tenant->run(function () use ($tenant): void {
            $this->seedTenantRow($tenant);
        });
        $this->tenantIds[] = $id;

        return $tenant->fresh();
    }

    /** @param array<int, array<string, mixed>> $sections */
    private function heroTitle(array $sections): ?string
    {
        $hero = collect($sections)->first(fn (array $section): bool => ($section['section_type'] ?? $section['type'] ?? null) === 'hero');

        return is_array($hero) && is_array($hero['config'] ?? null)
            ? ($hero['config']['title'] ?? null)
            : null;
    }

    private function assertHttpStatus(int $status, \Closure $callback): void
    {
        try {
            $callback();
        } catch (HttpExceptionInterface $exception) {
            $this->assertSame($status, $exception->getStatusCode());

            return;
        }

        $this->fail("Expected HTTP {$status} boundary rejection.");
    }
}
