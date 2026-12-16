<?php

namespace Tests\Feature;

use App\Filament\Resources\CentralArticles\Pages\CreateCentralArticle;
use App\Filament\Resources\CentralArticles\Pages\ListCentralArticles;
use App\Filament\Resources\CentralArticles\Pages\EditCentralArticle;
use App\Models\CentralArticle;
use App\Models\CentralMediaFile;
use App\Models\User;
use App\Services\CentralArticleConcurrencyGuard;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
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
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'central_articles',
            'central_media_files', 'central_article_media', 'central_article_revisions',
            'roles', 'permissions', 'model_has_roles',
        ]);
        if (! Schema::connection('pgsql')->hasColumn('central_articles', 'featured_media_id')
            || ! Schema::connection('pgsql')->hasColumn('central_articles', 'editor_revision')
            || ! Schema::connection('pgsql')->hasColumn('central_articles', 'featured_alt_text')
            || ! Schema::connection('pgsql')->hasTable('central_media_files')) {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }
        $this->truncatePpdbTables([
            'central_article_revisions', 'central_article_media', 'central_media_files', 'central_articles',
            'model_has_roles', 'domains', 'tenants', 'users', 'roles', 'permissions',
        ]);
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
        $show->assertOk()
            ->assertSee('Artikel terbit')
            ->assertSee('rel="canonical"', false)
            ->assertSee('property="og:type" content="article"', false);

        $draft = $this->get("http://{$host}/blog/draf-internal");
        $draft->assertNotFound();
    }

    public function test_daftar_blog_menampilkan_sampul_artikel_terbit(): void
    {
        $article = $this->article([
            'title' => 'Artikel dengan sampul',
            'slug' => 'artikel-dengan-sampul',
            'featured_alt_text' => 'Sampul kegiatan platform',
        ]);
        $media = CentralMediaFile::query()->create([
            'key' => 'cover-list-test',
            'disk' => 'local',
            'path' => 'blog/media/cover-list-test.jpg',
            'original_name' => 'cover-list-test.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 100,
            'visibility' => 'private',
            'status' => 'ready',
            'alt_text' => 'Sampul kegiatan platform',
        ]);
        $article->forceFill(['featured_media_id' => $media->id])->save();
        $article->mediaReferences()->create([
            'central_media_file_id' => $media->id,
            'usage' => 'cover',
            'version' => 'published',
        ]);

        $host = (string) config('tenancy.central_domains.0');
        $this->get("http://{$host}/blog")
            ->assertOk()
            ->assertSee('/blog/media/cover-list-test')
            ->assertSee('alt="Sampul kegiatan platform"', false);
    }

    public function test_daftar_artikel_menyediakan_tab_status_editorial(): void
    {
        $this->article(['status' => 'draft', 'published_at' => null]);
        $this->article([
            'slug' => 'artikel-terjadwal-tab',
            'status' => 'scheduled',
            'published_at' => now()->addHour(),
        ]);
        $this->article([
            'slug' => 'artikel-terbit-tab',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $tabs = (new ListCentralArticles)->getTabs();

        $this->assertSame(['semua', 'draf', 'terjadwal', 'terbit'], array_keys($tabs));
        $this->assertSame(3, $tabs['semua']->modifyQuery(CentralArticle::query())->count());
        $this->assertSame(1, $tabs['draf']->modifyQuery(CentralArticle::query())->count());
        $this->assertSame(1, $tabs['terjadwal']->modifyQuery(CentralArticle::query())->count());
        $this->assertSame(1, $tabs['terbit']->modifyQuery(CentralArticle::query())->count());
    }

    public function test_daftar_kosong_menawarkan_tulis_artikel_pertama(): void
    {
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Blog Kosong',
            'email' => 'admin-blog-kosong@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin->assignRole('super_admin');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);

        Livewire::test(ListCentralArticles::class)
            ->assertSuccessful()
            ->assertSee('Tulis artikel pertama');
    }

    public function test_editor_menyediakan_action_pratinjau_draf(): void
    {
        $article = $this->article(['slug' => 'artikel-pratinjau-editor']);
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Preview Editor',
            'email' => 'admin-preview-editor@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin->assignRole('super_admin');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);

        Livewire::test(EditCentralArticle::class, ['record' => $article->getKey()])
            ->assertSuccessful()
            ->assertActionExists('previewDraft')
            ->assertActionHasUrl('previewDraft', route('public.blog.preview', $article->getKey()))
            ->assertActionShouldOpenUrlInNewTab('previewDraft');
    }

    public function test_editor_blog_mengaktifkan_peringatan_perubahan_belum_tersimpan(): void
    {
        $article = $this->article(['slug' => 'artikel-peringatan-belum-tersimpan']);
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Unsaved Alert',
            'email' => 'admin-unsaved-alert@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin->assignRole('super_admin');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);

        $component = Livewire::test(EditCentralArticle::class, ['record' => $article->getKey()]);
        $hasAlert = Closure::bind(
            fn (): bool => $this->hasUnsavedDataChangesAlert(),
            $component->instance(),
            EditCentralArticle::class,
        );

        $this->assertTrue($hasAlert());
    }

    public function test_draf_boleh_disimpan_sebelum_judul_slug_dan_isi_lengkap(): void
    {
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Draf Parsial',
            'email' => 'admin-draf-parsial@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin->assignRole('super_admin');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);

        Livewire::test(CreateCentralArticle::class)
            ->fillForm([
                'status' => 'draft',
                'title' => null,
                'slug' => null,
                'content' => null,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified('Draf tersimpan');

        $article = CentralArticle::query()->latest('id')->firstOrFail();

        $this->assertDatabaseHas('central_articles', [
            'status' => 'draft',
            'title' => null,
            'slug' => null,
        ], 'pgsql');
        $this->assertTrue(blank(strip_tags((string) $article->content)));
    }

    public function test_artikel_terbit_tetap_mewajibkan_judul_slug_dan_isi(): void
    {
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Validasi Terbit',
            'email' => 'admin-validasi-terbit@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin->assignRole('super_admin');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);

        Livewire::test(CreateCentralArticle::class)
            ->set('data.status', 'published')
            ->set('data.title', null)
            ->set('data.slug', null)
            ->set('data.content', null)
            ->call('create')
            ->assertHasFormErrors(['title', 'slug', 'content']);
    }

    public function test_jadwal_artikel_wajib_masa_depan_dan_tidak_jatuh_ke_waktu_sekarang(): void
    {
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Validasi Jadwal',
            'email' => 'admin-validasi-jadwal@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin->assignRole('super_admin');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);

        Livewire::test(CreateCentralArticle::class)
            ->set('data.status', 'scheduled')
            ->set('data.title', 'Jadwal tidak valid')
            ->set('data.slug', 'jadwal-tidak-valid')
            ->set('data.content', 'Isi jadwal tidak valid.')
            ->set('data.published_at', now()->subMinute())
            ->call('create')
            ->assertHasFormErrors(['published_at']);

        $scheduledAt = now()->addHour()->startOfMinute();

        Livewire::test(CreateCentralArticle::class)
            ->set('data.status', 'scheduled')
            ->set('data.title', 'Jadwal masa depan dari editor')
            ->set('data.slug', 'jadwal-masa-depan-dari-editor')
            ->set('data.content', 'Isi jadwal masa depan.')
            ->set('data.published_at', $scheduledAt)
            ->call('create')
            ->assertHasNoFormErrors();

        $article = CentralArticle::query()->where('slug', 'jadwal-masa-depan-dari-editor')->firstOrFail();

        $this->assertSame('scheduled', $article->status);
        $this->assertTrue($article->published_at?->equalTo($scheduledAt));
    }

    public function test_editor_autosave_memperbarui_draf_tanpa_redirect_dan_notifikasi_manual(): void
    {
        $article = $this->article([
            'title' => 'Draf sebelum autosave',
            'slug' => 'draf-sebelum-autosave',
            'status' => 'draft',
            'published_at' => null,
        ]);
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Autosave',
            'email' => 'admin-autosave@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin->assignRole('super_admin');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);

        Livewire::test(EditCentralArticle::class, ['record' => $article->getKey()])
            ->set('data.status', 'draft')
            ->set('data.title', 'Draf tersimpan otomatis')
            ->set('data.slug', 'draf-tersimpan-otomatis')
            ->set('data.content', 'Isi draf hasil autosave.')
            ->set('data.meta_title', 'Meta title otomatis')
            ->call('autosave')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('central_articles', [
            'id' => $article->getKey(),
            'title' => 'Draf tersimpan otomatis',
            'slug' => 'draf-tersimpan-otomatis',
        ], 'pgsql');

        $this->assertSame(
            'Isi draf hasil autosave.',
            trim(strip_tags((string) $article->fresh()->content)),
        );

        $this->assertSame('Meta title otomatis', $article->fresh()->meta_title);
    }

    public function test_editor_menampilkan_status_autosave(): void
    {
        $article = $this->article(['slug' => 'artikel-status-autosave']);
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Status Autosave',
            'email' => 'admin-status-autosave@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin->assignRole('super_admin');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);

        Livewire::test(EditCentralArticle::class, ['record' => $article->getKey()])
            ->assertSee('Menyimpan…')
            ->assertSee('Draf tersimpan pukul')
            ->assertSee('Gagal menyimpan otomatis');
    }

    public function test_daftar_menyediakan_lihat_artikel_hanya_untuk_artikel_yang_tayang(): void
    {
        $published = $this->article([
            'slug' => 'artikel-publik-dari-daftar',
            'published_at' => now()->subMinute(),
        ]);
        $draft = $this->article([
            'slug' => 'artikel-draf-dari-daftar',
            'status' => 'draft',
            'published_at' => null,
        ]);
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Link Publik',
            'email' => 'admin-link-publik@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin->assignRole('super_admin');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);

        Livewire::test(ListCentralArticles::class)
            ->assertSuccessful()
            ->assertTableActionVisible('viewPublic', $published)
            ->assertTableActionHasUrl('viewPublic', route('public.blog.show', $published->slug), $published)
            ->assertTableActionShouldOpenUrlInNewTab('viewPublic', $published)
            ->assertTableActionHidden('viewPublic', $draft);
    }

    public function test_pencarian_kosong_menawarkan_hapus_filter(): void
    {
        $this->article(['slug' => 'artikel-yang-tidak-cocok']);
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Clear Search',
            'email' => 'admin-clear-search@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin->assignRole('super_admin');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);

        Livewire::test(ListCentralArticles::class)
            ->set('tableSearch', 'tidak-ditemukan')
            ->assertSuccessful()
            ->assertSee('Hapus filter');
    }

    public function test_status_terjadwal_hanya_tampil_setelah_waktu_tayang(): void
    {
        $this->article([
            'title' => 'Jadwal masa depan',
            'slug' => 'jadwal-masa-depan',
            'status' => 'scheduled',
            'published_at' => now()->addHour(),
        ]);
        $this->article([
            'title' => 'Jadwal sudah tiba',
            'slug' => 'jadwal-sudah-tiba',
            'status' => 'scheduled',
            'published_at' => now()->subMinute(),
        ]);

        $host = (string) config('tenancy.central_domains.0');
        $response = $this->get("http://{$host}/blog");

        $response->assertOk()
            ->assertSee('Jadwal sudah tiba')
            ->assertDontSee('Jadwal masa depan');
        $this->get("http://{$host}/blog/jadwal-masa-depan")->assertNotFound();
        $this->get("http://{$host}/blog/jadwal-sudah-tiba")->assertOk();
    }

    public function test_alt_text_sampul_draf_tidak_mengubah_versi_publik(): void
    {
        $article = $this->article([
            'slug' => 'alt-sampul-versi',
            'featured_image_url' => 'https://cdn.example.test/sampul-publik.jpg',
            'featured_alt_text' => 'Sampul publik kegiatan santri',
        ]);
        $article->forceFill([
            'draft_featured_image_url' => 'https://cdn.example.test/sampul-draf.jpg',
            'draft_featured_alt_text' => 'Sampul draf kegiatan santri',
            'draft_updated_at' => now(),
        ])->save();

        $host = (string) config('tenancy.central_domains.0');
        $this->get("http://{$host}/blog/alt-sampul-versi")
            ->assertOk()
            ->assertSee('alt="Sampul publik kegiatan santri"', false)
            ->assertDontSee('Sampul draf kegiatan santri', false);

        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Alt Sampul',
            'email' => 'admin-alt-sampul@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin->assignRole('super_admin');
        $this->actingAs($admin);

        $this->get("http://{$host}/blog/preview/{$article->id}")
            ->assertOk()
            ->assertSee('alt="Sampul draf kegiatan santri"', false)
            ->assertDontSee('Sampul publik kegiatan santri', false);
    }

    public function test_preview_menyediakan_toggle_lebar_desktop_dan_ponsel(): void
    {
        $article = $this->article([
            'slug' => 'preview-viewport',
            'status' => 'draft',
            'published_at' => null,
        ]);
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Preview Viewport',
            'email' => 'admin-preview-viewport@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin->assignRole('super_admin');
        $this->actingAs($admin);

        $host = (string) config('tenancy.central_domains.0');
        $this->get("http://{$host}/blog/preview/{$article->id}?viewport=desktop")
            ->assertOk()
            ->assertSee('aria-label="Lebar pratinjau"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertDontSee('application/ld+json', false)
            ->assertSee('<main id="main" class="central-article"', false);

        $this->get("http://{$host}/blog/preview/{$article->id}?viewport=mobile")
            ->assertOk()
            ->assertSee('<main id="main" class="central-article central-article--preview-mobile"', false)
            ->assertSee('Ponsel');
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

    public function test_akun_tenant_tidak_dapat_membuka_preview_draf_pusat(): void
    {
        $article = $this->article([
            'title' => 'Pratinjau tenant boundary',
            'slug' => 'pratinjau-tenant-boundary',
            'status' => 'draft',
            'published_at' => null,
        ]);
        $tenant = $this->createTestTenant(
            'central-blog-tenant-boundary',
            'Pesantren Blog Boundary',
            'central-blog-tenant-boundary.localhost',
        );
        $tenantUser = User::withoutGlobalScopes()->create([
            'name' => 'Staf Tenant Blog',
            'email' => 'staf-blog-boundary@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => $tenant->id,
        ]);

        $host = (string) config('tenancy.central_domains.0');
        $this->actingAs($tenantUser);
        $this->get("http://{$host}/blog/preview/{$article->id}")->assertForbidden();
    }

    public function test_revisi_draf_tidak_mengubah_artikel_publik_dan_preview_menampilkan_draf(): void
    {
        $article = $this->article([
            'title' => 'Versi publik lama',
            'slug' => 'versi-publik-lama',
            'excerpt' => 'Ringkasan publik lama.',
            'content' => 'Isi publik lama.',
        ]);

        $article->forceFill([
            'draft_title' => 'Versi draf baru',
            'draft_slug' => 'slug-draf-yang-tidak-mengubah-url-lama',
            'draft_excerpt' => 'Ringkasan draf baru.',
            'draft_content' => 'Isi draf baru yang privat.',
            'draft_updated_at' => now(),
        ])->save();

        $host = (string) config('tenancy.central_domains.0');

        $this->get("http://{$host}/blog/versi-publik-lama")
            ->assertOk()
            ->assertSee('Versi publik lama')
            ->assertDontSee('Isi draf baru yang privat');

        $staff = User::withoutGlobalScopes()->create([
            'name' => 'Editor Blog',
            'email' => 'blog-editor@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $staff->assignRole('super_admin');
        $this->actingAs($staff);

        $this->get("http://{$host}/blog/preview/{$article->id}")
            ->assertOk()
            ->assertSee('Versi draf baru')
            ->assertSee('Isi draf baru yang privat');

        $this->assertSame('versi-publik-lama', $article->fresh()->slug);
        $this->assertSame('Versi publik lama', $article->fresh()->title);
    }

    public function test_host_tenant_tidak_dapat_mengakses_blog_pusat(): void
    {
        $tenantHost = 'blog-tenant-boundary.localhost';
        $this->createTestTenant('blog-tenant-boundary', 'Pesantren Boundary', $tenantHost);

        $response = $this->get("http://{$tenantHost}/blog");

        $response->assertNotFound();
    }

    public function test_editor_guard_menolak_form_yang_stale(): void
    {
        $article = $this->article();
        $guard = app(CentralArticleConcurrencyGuard::class);
        $staleToken = $guard->token($article);

        $article->forceFill(['title' => 'Perubahan petugas lain'])->save();

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $guard->assertUnchanged($article->fresh(), $staleToken);
    }

    public function test_editor_guard_menerima_token_terbaru(): void
    {
        $article = $this->article();
        $guard = app(CentralArticleConcurrencyGuard::class);

        $guard->assertUnchanged($article, $guard->token($article));
        $this->assertTrue(true);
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
