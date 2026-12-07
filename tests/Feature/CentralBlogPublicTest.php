<?php

namespace Tests\Feature;

use App\Models\CentralArticle;
use App\Models\User;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class CentralBlogPublicTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady(['users', 'tenants', 'domains', 'central_articles']);
        $this->truncatePpdbTables(['central_articles', 'domains', 'tenants', 'users']);
    }

    protected function tearDown(): void
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        parent::tearDown();
    }

    public function test_blog_pusat_hanya_menampilkan_artikel_yang_sudah_terbit(): void
    {
        $this->article([
            'title' => 'Draf internal',
            'slug' => 'draf-internal',
            'status' => 'draft',
            'published_at' => null,
        ]);
        $this->article([
            'title' => 'Artikel terbit',
            'slug' => 'artikel-terbit',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        $this->article([
            'title' => 'Artikel terjadwal',
            'slug' => 'artikel-terjadwal',
            'status' => 'published',
            'published_at' => now()->addHour(),
        ]);

        $host = (string) config('tenancy.central_domains.0');
        $response = $this->get("http://{$host}/blog");

        $response->assertOk();
        $response->assertSee('Artikel terbit');
        $response->assertDontSee('Draf internal');
        $response->assertDontSee('Artikel terjadwal');

        $show = $this->get("http://{$host}/blog/artikel-terbit");
        $show->assertOk()->assertSee('Artikel terbit');

        $draft = $this->get("http://{$host}/blog/draf-internal");
        $draft->assertNotFound();
    }

    public function test_preview_blog_pusat_hanya_dapat_dibuka_superadmin(): void
    {
        $article = $this->article([
            'title' => 'Pratinjau privat',
            'slug' => 'pratinjau-privat',
            'status' => 'draft',
            'published_at' => null,
        ]);
        $host = (string) config('tenancy.central_domains.0');

        $this->get("http://{$host}/blog/preview/{$article->id}")->assertRedirect();

        $staff = User::withoutGlobalScopes()->create([
            'name' => 'Admin Platform',
            'email' => 'blog-admin@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        $this->actingAs($staff);
        $this->get("http://{$host}/blog/preview/{$article->id}")->assertForbidden();

        $staff->assignRole('super_admin');
        $this->get("http://{$host}/blog/preview/{$article->id}")
            ->assertOk()
            ->assertSee('Pratinjau privat');
    }

    public function test_host_tenant_tidak_dapat_mengakses_blog_pusat(): void
    {
        $tenantHost = 'blog-tenant-boundary.localhost';
        $this->createTestTenant('blog-tenant-boundary', 'Pesantren Boundary', $tenantHost);

        $response = $this->get("http://{$tenantHost}/blog");

        $response->assertNotFound();
    }

    /** @param array<string, mixed> $attributes */
    private function article(array $attributes = []): CentralArticle
    {
        return CentralArticle::query()->create(array_merge([
            'title' => 'Informasi platform',
            'slug' => 'informasi-platform',
            'excerpt' => 'Ringkasan informasi platform.',
            'content' => 'Isi informasi platform.',
            'status' => 'published',
            'published_at' => Carbon::now()->subMinute(),
        ], $attributes));
    }
}
