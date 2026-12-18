<?php

namespace Tests\Feature;

use App\Models\CentralArticle;
use App\Models\User;
use App\Services\CentralArticleConcurrencyGuard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformBlogTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'central_articles', 'central_media_files',
            'roles', 'permissions', 'model_has_roles',
        ]);
        $this->truncatePpdbTables([
            'central_articles', 'model_has_roles', 'domains', 'tenants', 'users', 'roles', 'permissions',
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    }

    public function test_daftar_blog_menggunakan_shell_inertia_tema_satu_dan_filter_editorial(): void
    {
        $admin = $this->user('blog-admin@example.test');
        $admin->assignRole('super_admin');
        $this->article(['title' => 'Draf onboarding', 'slug' => 'draf-onboarding', 'status' => 'draft', 'published_at' => null]);
        $this->article(['title' => 'Artikel publik', 'slug' => 'artikel-publik', 'status' => 'published', 'published_at' => Carbon::now()->subMinute()]);

        $response = $this->actingAs($admin)->get('/platform/central-articles?status=draft&q=onboarding');

        $response->assertOk()->assertInertia(fn ($page) => $page
            ->component('Platform/Blog')
            ->where('filters.status', 'draft')
            ->where('filters.q', 'onboarding')
            ->where('summary.all', 2)
            ->where('summary.draft', 1)
            ->has('articles.data', 1)
            ->where('articles.data.0.title', 'Draf onboarding')
            ->where('navigation.14.label', 'Blog Pusat'));
    }

    public function test_akun_tenant_tidak_dapat_membuka_blog_pusat(): void
    {
        $tenantId = 'blog-boundary-'.bin2hex(random_bytes(3));
        DB::table('tenants')->insert([
            'id' => $tenantId,
            'name' => 'Tenant Blog',
            'is_active' => true,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $tenantUser = $this->user('tenant-blog@example.test', $tenantId);

        $this->actingAs($tenantUser)
            ->get('/platform/central-articles')
            ->assertForbidden();
    }

    public function test_blog_kosong_mengirimkan_kondisi_daftar_yang_valid(): void
    {
        $admin = $this->user('blog-empty@example.test');
        $admin->assignRole('super_admin');

        $this->actingAs($admin)
            ->get('/platform/central-articles')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Blog')
                ->where('summary.all', 0)
                ->has('articles.data', 0)
                ->where('permissions.create', true));
    }

    public function test_editor_blank_dan_penyimpanan_draf_memakai_surface_tema_satu(): void
    {
        $admin = $this->user('blog-editor@example.test');
        $admin->assignRole('super_admin');

        $this->actingAs($admin)
            ->get('/platform/central-articles/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/BlogEditor')
                ->where('article', null)
                ->where('form.content', '<p></p>')
                ->where('permissions.write', true));

        $response = $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/central-articles', [
            'title' => 'Draf dari editor baru',
            'slug' => 'draf-dari-editor-baru',
            'excerpt' => 'Ringkasan draf.',
            'content' => '<p>Isi draf dari editor visual.</p>',
        ]);

        $article = CentralArticle::query()->where('slug', 'draf-dari-editor-baru')->firstOrFail();
        $response->assertRedirect('/platform/central-articles/'.$article->id.'/edit');
        $this->assertSame('draft', $article->status);

        $this->get('/platform/central-articles/'.$article->id.'/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/BlogEditor')
                ->where('article.id', $article->id)
                ->where('form.title', 'Draf dari editor baru'));
    }

    public function test_editor_artikel_terbit_menyimpan_perubahan_sebagai_draf_terpisah(): void
    {
        $admin = $this->user('blog-published-editor@example.test');
        $admin->assignRole('super_admin');
        $article = $this->article([
            'title' => 'Versi publik lama',
            'slug' => 'versi-publik-lama',
            'status' => 'published',
            'published_at' => Carbon::now()->subMinute(),
        ]);

        $this->withTestingCsrfToken()->actingAs($admin)->patch('/platform/central-articles/'.$article->id, [
            'title' => 'Versi publik baru',
            'slug' => 'versi-publik-lama-baru',
            'excerpt' => 'Ringkasan baru.',
            'content' => '<p>Isi revisi sebagai draf.</p>',
            'editor_loaded_at' => app(CentralArticleConcurrencyGuard::class)->token($article),
        ])->assertRedirect();

        $article->refresh();
        $this->assertSame('Versi publik lama', $article->title);
        $this->assertSame('Versi publik baru', $article->draft_title);
        $this->assertTrue($article->hasDraftChanges());
    }

    public function test_publisher_dapat_menarik_artikel_terbit_dari_publik(): void
    {
        $admin = $this->user('blog-withdraw@example.test');
        $admin->assignRole('super_admin');
        $article = $this->article([
            'title' => 'Artikel yang ditarik',
            'slug' => 'artikel-yang-ditarik',
            'status' => 'published',
            'published_at' => Carbon::now()->subMinute(),
        ]);

        $this->withTestingCsrfToken()->actingAs($admin)
            ->post('/platform/central-articles/'.$article->id.'/withdraw')
            ->assertRedirect('/platform/central-articles/'.$article->id.'/edit');

        $article->refresh();
        $this->assertSame('draft', $article->status);
        $this->assertNull($article->published_at);
        $this->get('/blog/artikel-yang-ditarik')->assertNotFound();
    }

    public function test_publisher_dapat_membatalkan_jadwal_artikel(): void
    {
        $admin = $this->user('blog-cancel-schedule@example.test');
        $admin->assignRole('super_admin');
        $article = $this->article([
            'title' => 'Artikel terjadwal',
            'slug' => 'artikel-terjadwal',
            'status' => 'scheduled',
            'published_at' => Carbon::now()->addDay(),
        ]);

        $this->withTestingCsrfToken()->actingAs($admin)
            ->post('/platform/central-articles/'.$article->id.'/cancel-schedule')
            ->assertRedirect('/platform/central-articles/'.$article->id.'/edit');

        $article->refresh();
        $this->assertSame('draft', $article->status);
        $this->assertNull($article->published_at);
    }

    private function user(string $email, ?string $tenantId = null): User
    {
        return User::withoutGlobalScopes()->forceCreate([
            'tenant_id' => $tenantId,
            'name' => 'Pengguna Blog',
            'email' => $email,
            'password' => 'kata-sandi-uji',
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function article(array $attributes = []): CentralArticle
    {
        return CentralArticle::query()->create(array_merge([
            'title' => 'Informasi platform',
            'slug' => 'informasi-platform-'.uniqid(),
            'excerpt' => 'Ringkasan informasi platform.',
            'content' => 'Isi informasi platform.',
            'status' => 'draft',
            'published_at' => null,
        ], $attributes));
    }
}
