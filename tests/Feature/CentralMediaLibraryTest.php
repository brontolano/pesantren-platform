<?php

namespace Tests\Feature;

use App\Models\CentralArticle;
use App\Models\CentralMediaFile;
use App\Models\CentralMediaUploadAttempt;
use App\Filament\Resources\CentralMediaFiles\Pages\CreateCentralMediaFile;
use App\Jobs\ScanCentralMediaFile;
use App\Models\User;
use App\Services\CentralArticleContentRenderer;
use App\Services\CentralMediaLibrary;
use Illuminate\Console\Command as IlluminateCommand;
use App\Services\CentralMediaQuotaService;
use App\Services\CentralMediaScanner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Queue;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Closure;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class CentralMediaLibraryTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'central_articles',
            'central_media_files', 'central_article_media', 'central_media_upload_attempts',
            'central_media_settings',
            'roles', 'permissions', 'model_has_roles',
        ]);
        if (! Schema::connection('pgsql')->hasColumn('central_articles', 'featured_media_id')
            || ! Schema::connection('pgsql')->hasColumn('central_articles', 'editor_revision')
            || ! Schema::connection('pgsql')->hasColumn('central_media_files', 'width')
            || ! Schema::connection('pgsql')->hasColumn('central_media_files', 'deleted_at')) {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }
        $this->truncatePpdbTables([
            'central_media_settings', 'central_media_upload_attempts', 'central_article_media', 'central_media_files', 'central_articles',
            'model_has_roles', 'domains', 'tenants', 'users', 'roles', 'permissions',
        ]);
        Storage::fake('platform-private');
    }

    public function test_media_runtime_check_local_disabled_tidak_gagal(): void
    {
        Config::set([
            'central_media.scanner.driver' => 'disabled',
            'central_media.metadata.driver' => 'disabled',
        ]);

        $this->artisan('platform:media-runtime-check')
            ->assertExitCode(IlluminateCommand::SUCCESS)
            ->expectsOutputToContain('disabled');
    }

    public function test_media_runtime_check_strict_menolak_driver_disabled(): void
    {
        Config::set([
            'central_media.scanner.driver' => 'disabled',
            'central_media.metadata.driver' => 'disabled',
        ]);

        $this->artisan('platform:media-runtime-check', ['--strict' => true])
            ->assertExitCode(IlluminateCommand::FAILURE)
            ->expectsOutputToContain('wajib diaktifkan');
    }

    public function test_upload_menyimpan_media_pusat_dengan_disk_yang_terpisah(): void
    {
        $media = app(CentralMediaLibrary::class)->storeUploadedFile(
            UploadedFile::fake()->create('panduan.pdf', 20, 'application/pdf'),
        );

        $this->assertInstanceOf(CentralMediaFile::class, $media);
        $this->assertSame('platform-private', $media->disk);
        $this->assertSame('private', $media->visibility);
        $this->assertSame('ready', $media->status);
        Storage::disk('platform-private')->assertExists($media->path);
        $this->assertDatabaseHas('central_media_files', ['key' => $media->key]);
    }

    public function test_registrasi_beberapa_path_media_menyimpan_semua_berkas(): void
    {
        $firstUpload = UploadedFile::fake()->image('batch-first.png', 320, 180);
        $secondUpload = UploadedFile::fake()->image('batch-second.png', 640, 360);
        $firstPath = $firstUpload->storeAs('blog/media', 'batch-first.png', 'platform-private');
        $secondPath = $secondUpload->storeAs('blog/media', 'batch-second.png', 'platform-private');

        $result = app(CentralMediaLibrary::class)->registerStoredPaths(
            [$firstPath, $secondPath],
            [
                $firstPath => 'gambar-satu.png',
                $secondPath => 'gambar-dua.png',
            ],
            null,
            'Panduan gambar batch',
        );
        $created = $result['created'];
        $first = $created[0];

        $this->assertSame('gambar-satu.png', $first->original_name);
        $this->assertSame('Panduan gambar batch', $first->alt_text);
        $this->assertCount(2, $created);
        $this->assertDatabaseCount('central_media_files', 2);
        Storage::disk('platform-private')->assertExists($firstPath);
        Storage::disk('platform-private')->assertExists($secondPath);
    }

    public function test_upload_multi_file_yang_gagal_tidak_menghapus_file_yang_berhasil(): void
    {
        $validUpload = UploadedFile::fake()->image('valid.png', 320, 180);
        $validPath = $validUpload->storeAs('blog/media', 'valid.png', 'platform-private');
        $invalidPath = 'blog/media/invalid.txt';
        Storage::disk('platform-private')->put($invalidPath, 'plain text');

        $result = app(CentralMediaLibrary::class)->registerStoredPaths(
            [$validPath, $invalidPath],
            [$validPath => 'valid.png', $invalidPath => 'invalid.txt'],
        );

        $this->assertCount(1, $result['created']);
        $this->assertArrayHasKey($invalidPath, $result['failures']);
        $this->assertDatabaseCount('central_media_files', 1);
        Storage::disk('platform-private')->assertExists($validPath);
        Storage::disk('platform-private')->assertMissing($invalidPath);
        $this->assertDatabaseHas('central_media_upload_attempts', [
            'path' => $invalidPath,
            'status' => CentralMediaUploadAttempt::STATUS_REJECTED,
        ]);
        $this->assertDatabaseMissing('central_media_upload_attempts', [
            'path' => $invalidPath,
            'status' => 'pending',
        ]);
    }

    public function test_form_multi_file_menampilkan_notifikasi_dan_tautan_upload_gagal(): void
    {
        $admin = $this->platformAdmin();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);

        $validUpload = UploadedFile::fake()->image('valid-form.png', 320, 180);
        $validPath = $validUpload->storeAs('blog/media', 'valid-form.png', 'platform-private');
        $invalidPath = 'blog/media/invalid-form.txt';
        Storage::disk('platform-private')->put($invalidPath, 'plain text');

        $component = Livewire::test(CreateCentralMediaFile::class);
        $handler = Closure::bind(
            fn (array $data): mixed => $this->handleRecordCreation($data),
            $component->instance(),
            CreateCentralMediaFile::class,
        );
        $handler([
            'upload' => [$validPath, $invalidPath],
            'original_name' => [
                $validPath => 'valid-form.png',
                $invalidPath => 'invalid-form.txt',
            ],
        ]);

        $notifications = new \Filament\Notifications\Livewire\Notifications;
        $notifications->mount();
        $notification = $notifications->notifications->first(
            fn (\Filament\Notifications\Notification $item): bool => $item->getTitle() === 'Sebagian media tidak tersimpan',
        );
        $this->assertNotNull($notification);
        $action = $notification->getActions()[0] ?? null;
        $this->assertNotNull($action);
        $this->assertSame('Buka upload gagal', $action->getLabel());
        $this->assertSame(
            route('platform.media-upload-attempts.index'),
            $action->getUrl(),
        );

        $this->assertDatabaseHas('central_media_files', [
            'original_name' => 'valid-form.png',
            'uploaded_by_user_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('central_media_upload_attempts', [
            'original_name' => 'invalid-form.txt',
            'status' => CentralMediaUploadAttempt::STATUS_REJECTED,
            'uploaded_by_user_id' => $admin->id,
        ]);
    }

    public function test_registrasi_path_duplikat_idempoten_dan_tidak_menghapus_file(): void
    {
        $upload = UploadedFile::fake()->image('retry.png', 320, 180);
        $path = $upload->storeAs('blog/media', 'retry.png', 'platform-private');
        $library = app(CentralMediaLibrary::class);

        $first = $library->registerStoredPath($path, 'retry.png');
        $result = $library->registerStoredPaths([$path, $path], [$path => 'retry.png']);

        $this->assertCount(1, $result['created']);
        $this->assertSame([], $result['failures']);
        $this->assertSame($first->id, $result['created'][0]->id);
        $this->assertDatabaseCount('central_media_files', 1);
        Storage::disk('platform-private')->assertExists($path);
    }

    public function test_retry_registrasi_memakai_token_menghasilkan_satu_media_dan_idempoten(): void
    {
        $upload = UploadedFile::fake()->image('retry-server.png', 320, 180);
        $path = $upload->storeAs('blog/media', 'retry-server.png', 'platform-private');
        $token = 'retry-token-central-media';

        $attempt = CentralMediaUploadAttempt::query()->create([
            'token' => $token,
            'disk' => 'platform-private',
            'path' => $path,
            'original_name' => 'retry-server.png',
            'status' => 'failed',
            'attempts' => 0,
            'expires_at' => now()->addHour(),
        ]);

        $library = app(CentralMediaLibrary::class);
        $result = $library->retryRegistration($attempt->token);
        $again = $library->retryRegistration($attempt->token);

        $this->assertSame('registered', $result['status']);
        $this->assertInstanceOf(CentralMediaFile::class, $result['media']);
        $this->assertSame($result['media']->id, $again['media']?->id);
        $this->assertDatabaseCount('central_media_files', 1);
        $this->assertDatabaseHas('central_media_upload_attempts', [
            'id' => $attempt->id,
            'status' => 'registered',
            'central_media_file_id' => $result['media']->id,
        ]);
        Storage::disk('platform-private')->assertExists($path);
    }

    public function test_retry_path_kedaluwarsa_mengembalikan_permintaan_unggah_ulang(): void
    {
        $attempt = CentralMediaUploadAttempt::query()->create([
            'token' => 'retry-token-expired-media',
            'disk' => 'platform-private',
            'path' => 'blog/media/file-yang-hilang.png',
            'original_name' => 'file-yang-hilang.png',
            'status' => 'failed',
            'attempts' => 1,
            'expires_at' => now()->subMinute(),
        ]);

        $result = app(CentralMediaLibrary::class)->retryRegistration($attempt->token);

        $this->assertSame('expired', $result['status']);
        $this->assertNull($result['media']);
        $this->assertStringContainsString('Unggah ulang', $result['message']);
        $this->assertDatabaseHas('central_media_upload_attempts', [
            'id' => $attempt->id,
            'status' => 'expired',
        ]);
    }

    public function test_retry_file_yang_ditolak_permanen_tidak_masuk_loop_retry(): void
    {
        $attempt = CentralMediaUploadAttempt::query()->create([
            'token' => 'retry-token-rejected-media',
            'disk' => 'platform-private',
            'path' => 'blog/media/file-rejected.png',
            'original_name' => 'file-rejected.png',
            'status' => CentralMediaUploadAttempt::STATUS_REJECTED,
            'attempts' => 1,
            'failure_reason' => 'Format file media pusat belum diizinkan.',
            'expires_at' => now()->addHour(),
        ]);

        $result = app(CentralMediaLibrary::class)->retryRegistration($attempt->token);

        $this->assertSame(CentralMediaUploadAttempt::STATUS_REJECTED, $result['status']);
        $this->assertNull($result['media']);
        $this->assertStringContainsString('belum diizinkan', $result['message']);
        $this->assertDatabaseHas('central_media_upload_attempts', [
            'id' => $attempt->id,
            'status' => CentralMediaUploadAttempt::STATUS_REJECTED,
            'attempts' => 1,
        ]);
    }

    public function test_retry_yang_mencapai_batas_ditandai_exhausted(): void
    {
        $attempt = CentralMediaUploadAttempt::query()->create([
            'token' => 'retry-token-exhausted-media',
            'disk' => 'platform-private',
            'path' => 'blog/media/file-exhausted.png',
            'original_name' => 'file-exhausted.png',
            'status' => CentralMediaUploadAttempt::STATUS_FAILED,
            'attempts' => (int) config('central_media.registration_retry_max_attempts', 3),
            'expires_at' => now()->addHour(),
        ]);

        $result = app(CentralMediaLibrary::class)->retryRegistration($attempt->token);

        $this->assertSame(CentralMediaUploadAttempt::STATUS_EXHAUSTED, $result['status']);
        $this->assertNull($result['media']);
        $this->assertStringContainsString('Batas percobaan', $result['message']);
        $this->assertDatabaseHas('central_media_upload_attempts', [
            'id' => $attempt->id,
            'status' => CentralMediaUploadAttempt::STATUS_EXHAUSTED,
        ]);
    }

    public function test_quota_menghitung_file_pusat_dan_membersihkan_orphan_lama(): void
    {
        $media = $this->upload('orphan-lama.png', 'image/png');
        $path = $media->path;
        $media->forceFill(['created_at' => now()->subDays(31)])->saveQuietly();

        $quota = app(CentralMediaQuotaService::class);
        $this->assertGreaterThanOrEqual($media->size_bytes, $quota->usedBytes());

        $result = $quota->cleanupOrphans();

        $this->assertSame(1, $result['media']);
        $this->assertSame($media->size_bytes, $result['bytes']);
        $this->assertDatabaseMissing('central_media_files', ['id' => $media->id]);
        Storage::disk('platform-private')->assertMissing($path);
    }

    public function test_quota_tidak_membersihkan_media_lama_yang_masih_direferensikan(): void
    {
        $article = $this->article();
        $media = $this->upload('orphan-terpakai.png', 'image/png');
        $path = $media->path;
        app(CentralMediaLibrary::class)->syncArticleReferences($article, 'published', $this->imageContent($media));
        $media->forceFill(['created_at' => now()->subDays(31)])->saveQuietly();

        $result = app(CentralMediaQuotaService::class)->cleanupOrphans();

        $this->assertSame(0, $result['media']);
        $this->assertDatabaseHas('central_media_files', ['id' => $media->id]);
        Storage::disk('platform-private')->assertExists($path);
    }

    public function test_superadmin_dapat_mengatur_kuota_media_setelah_upgrade_tier(): void
    {
        $quota = app(CentralMediaQuotaService::class);

        $quota->setQuotaGb(250);

        $this->assertSame(250, $quota->quotaGb());
        $this->assertDatabaseHas('central_media_settings', [
            'id' => 1,
            'quota_gb' => 250,
        ]);
    }

    public function test_scanner_disabled_tidak_diklaim_sebagai_scan_bersih(): void
    {
        $media = $this->upload('scanner-disabled.png', 'image/png');

        $result = app(CentralMediaScanner::class)->scan($media);

        $this->assertSame('unavailable', $result['status']);
        $this->assertStringContainsString('belum dikonfigurasi', $result['detail']);
    }

    public function test_media_scanning_boleh_disisipkan_tetapi_menghalangi_publikasi(): void
    {
        $media = $this->upload('scanner-pending.png', 'image/png');
        $media->forceFill(['status' => 'scanning'])->saveQuietly();

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('masih dipindai');

        app(CentralMediaLibrary::class)->assertPublishableContent($this->imageContent($media));
    }

    public function test_scanner_terkonfigurasi_menunda_media_dan_mengantrikan_job(): void
    {
        config()->set('central_media.scanner.driver', 'clamav');
        Queue::fake();

        $media = $this->upload('scanner-queued.png', 'image/png');

        $this->assertSame('scanning', $media->status);
        Queue::assertPushed(ScanCentralMediaFile::class, fn (ScanCentralMediaFile $job): bool => $job->mediaId === $media->id);
    }

    public function test_extractor_durasi_disabled_tidak_mengarang_durasi_audio(): void
    {
        $media = $this->upload('audio-pending.mp3', 'audio/mpeg');

        $result = app(\App\Services\CentralMediaMetadataExtractor::class)->extract($media);

        $this->assertSame('unavailable', $result['status']);
        $this->assertNull($result['seconds']);
        $this->assertNull($media->duration_seconds);
    }

    public function test_upload_gambar_menyimpan_dimensi_yang_terbaca_server(): void
    {
        $media = app(CentralMediaLibrary::class)->storeUploadedFile(
            UploadedFile::fake()->image('poster.png', 640, 360),
        );

        $this->assertSame(640, $media->width);
        $this->assertSame(360, $media->height);
    }

    public function test_upload_menegakkan_batas_ukuran_per_jenis_di_server(): void
    {
        config()->set('central_media.limits_mb.image', 1);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('batas 1 MB');

        app(CentralMediaLibrary::class)->storeUploadedFile(
            UploadedFile::fake()->create('terlalu-besar.png', 2 * 1024, 'image/png'),
        );
    }

    public function test_media_draft_tidak_dapat_diakses_publik_dan_hanya_platform_yang_boleh_membuka(): void
    {
        $article = $this->article();
        $media = $this->upload('draft.png', 'image/png');
        $library = app(CentralMediaLibrary::class);
        $library->syncArticleReferences($article, 'draft', $this->imageContent($media));

        $host = (string) config('tenancy.central_domains.0');
        $this->get("http://{$host}/blog/media/{$media->key}")->assertForbidden();

        $admin = $this->platformAdmin();
        $this->actingAs($admin);
        $this->get("http://{$host}/blog/media/{$media->key}")->assertOk();
    }

    public function test_akun_tenant_tidak_dapat_membuka_media_draft_pusat(): void
    {
        $article = $this->article();
        $media = $this->upload('tenant-private-draft.png', 'image/png');
        app(CentralMediaLibrary::class)->syncArticleReferences($article, 'draft', $this->imageContent($media));

        $tenant = $this->createTestTenant(
            'central-media-tenant-boundary',
            'Pesantren Media Boundary',
            'central-media-tenant-boundary.localhost',
        );
        $tenantUser = User::withoutGlobalScopes()->create([
            'name' => 'Staf Tenant Media',
            'email' => 'staf-media-boundary@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => $tenant->id,
        ]);

        $host = (string) config('tenancy.central_domains.0');
        $this->actingAs($tenantUser);
        $this->get("http://{$host}/blog/media/{$media->key}")->assertForbidden();
    }

    public function test_media_yang_direferensikan_versi_published_dapat_dilayani_publik(): void
    {
        $article = $this->article();
        $media = $this->upload('published.png', 'image/png');
        $library = app(CentralMediaLibrary::class);
        $library->syncArticleReferences($article, 'published', $this->imageContent($media));

        $host = (string) config('tenancy.central_domains.0');
        $response = $this->get("http://{$host}/blog/media/{$media->key}");

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_media_artikel_yang_ditarik_kembali_menjadi_privasi(): void
    {
        $article = $this->article();
        $media = $this->upload('withdrawn.png', 'image/png');
        $library = app(CentralMediaLibrary::class);
        $library->syncArticleReferences($article, 'published', $this->imageContent($media));

        $host = (string) config('tenancy.central_domains.0');
        $this->get("http://{$host}/blog/media/{$media->key}")->assertOk();

        $article->forceFill(['status' => 'draft', 'published_at' => null])->save();

        $this->get("http://{$host}/blog/media/{$media->key}")->assertForbidden();
    }

    public function test_media_pusat_menolak_host_tenant(): void
    {
        $article = $this->article();
        $media = $this->upload('tenant-boundary.png', 'image/png');
        app(CentralMediaLibrary::class)->syncArticleReferences($article, 'published', $this->imageContent($media));

        $this->get("http://tenant-media-boundary.localhost/blog/media/{$media->key}")->assertNotFound();
    }

    public function test_media_yang_masih_direferensikan_tidak_boleh_dihapus(): void
    {
        $article = $this->article();
        $media = $this->upload('referenced.png', 'image/png');
        app(CentralMediaLibrary::class)->syncArticleReferences($article, 'published', $this->imageContent($media));

        $this->actingAs($this->platformAdmin());
        $this->assertTrue($media->fresh()->isReferenced());
        $this->assertFalse(\App\Filament\Resources\CentralMediaFiles\CentralMediaFileResource::canDelete($media->fresh()));
        $this->assertFalse(\App\Filament\Resources\CentralMediaFiles\CentralMediaFileResource::canForceDelete($media->fresh()));
        $this->assertSame(
            'Media masih dipakai artikel. Lepaskan semua referensi sebelum menghapus.',
            \App\Filament\Resources\CentralMediaFiles\CentralMediaFileResource::deletionBlockedReason($media->fresh()),
        );
    }

    public function test_metadata_media_hanya_dapat_diedit_superadmin_platform(): void
    {
        $media = $this->upload('metadata-edit.png', 'image/png');
        $resource = \App\Filament\Resources\CentralMediaFiles\CentralMediaFileResource::class;

        $this->assertFalse($resource::canEdit($media));

        $this->actingAs($this->platformAdmin());
        $this->assertTrue($resource::canEdit($media));
    }

    public function test_media_pusat_masuk_trash_dan_file_fisik_baru_dihapus_saat_force_delete(): void
    {
        $media = $this->upload('trashable.png', 'image/png');
        $path = $media->path;
        $disk = Storage::disk('platform-private');

        $media->delete();

        $this->assertSoftDeleted('central_media_files', ['id' => $media->id]);
        $disk->assertExists($path);
        $this->assertNull(CentralMediaFile::query()->find($media->id));

        $trashed = CentralMediaFile::withTrashed()->findOrFail($media->id);
        $trashed->restore();
        $this->assertDatabaseHas('central_media_files', ['id' => $media->id, 'deleted_at' => null]);
        $disk->assertExists($path);

        $trashed->forceDelete();
        $disk->assertMissing($path);
        $this->assertDatabaseMissing('central_media_files', ['id' => $media->id]);
    }

    public function test_cover_pusat_tetap_privat_sampai_artikel_terbit(): void
    {
        $article = $this->article(['status' => 'draft', 'published_at' => null]);
        $media = $this->upload('cover-pusat.png', 'image/png');
        $article->forceFill(['featured_media_id' => $media->id])->save();
        $library = app(CentralMediaLibrary::class);
        $library->syncFeaturedReference($article, 'draft', $media->id);

        $host = (string) config('tenancy.central_domains.0');
        $this->get("http://{$host}/blog/media/{$media->key}")->assertForbidden();

        $article->forceFill(['status' => 'published', 'published_at' => now()->subMinute()])->save();
        $library->syncFeaturedReference($article, 'published', $media->id);

        $this->get("http://{$host}/blog/media/{$media->key}")->assertOk();
        $this->get("http://{$host}/blog/{$article->slug}")
            ->assertOk()
            ->assertSee(route('public.blog.media', ['key' => $media->key]), false);
    }

    public function test_media_block_non_gambar_menjadi_referensi_published(): void
    {
        $article = $this->article();
        $media = $this->upload('panduan.pdf', 'application/pdf');
        $document = [
            'type' => 'doc',
            'content' => [[
                'type' => 'customBlock',
                'attrs' => ['id' => 'central_media', 'config' => ['media_key' => $media->key]],
            ]],
        ];

        app(CentralMediaLibrary::class)->syncArticleReferences($article, 'published', $document);

        $this->assertDatabaseHas('central_article_media', [
            'central_article_id' => $article->id,
            'central_media_file_id' => $media->id,
            'version' => 'published',
        ]);
    }

    public function test_galeri_multi_gambar_mencatat_semua_referensi_dan_mempertahankan_pemakaian(): void
    {
        $article = $this->article();
        $first = $this->upload('galeri-satu.png', 'image/png');
        $second = $this->upload('galeri-dua.png', 'image/png');
        $document = [
            'type' => 'doc',
            'content' => [[
                'type' => 'customBlock',
                'attrs' => [
                    'id' => 'central_gallery',
                    'config' => ['media_keys' => [$first->key, $second->key]],
                ],
            ]],
        ];

        app(CentralMediaLibrary::class)->syncArticleReferences($article, 'published', $document);

        $this->assertSame(2, $article->mediaReferences()->where('version', 'published')->count());
        $this->assertDatabaseHas('central_article_media', [
            'central_article_id' => $article->id,
            'central_media_file_id' => $first->id,
            'version' => 'published',
        ]);
        $this->assertDatabaseHas('central_article_media', [
            'central_article_id' => $article->id,
            'central_media_file_id' => $second->id,
            'version' => 'published',
        ]);

        $html = CentralArticleContentRenderer::render($article, $document);
        $this->assertStringContainsString('central-gallery', $html);
        $this->assertSame(2, substr_count($html, '<img'));
    }

    public function test_galeri_menyimpan_alt_caption_dan_urutan_per_gambar(): void
    {
        $article = $this->article();
        $first = $this->upload('galeri-metadata-satu.png', 'image/png');
        $second = $this->upload('galeri-metadata-dua.png', 'image/png');
        $document = [
            'type' => 'doc',
            'content' => [[
                'type' => 'customBlock',
                'attrs' => [
                    'id' => 'central_gallery',
                    'config' => [
                        'items' => [
                            ['media_key' => $first->key, 'alt_text' => 'Alt satu', 'caption' => 'Keterangan satu'],
                            ['media_key' => $second->key, 'alt_text' => 'Alt dua', 'caption' => 'Keterangan dua'],
                        ],
                    ],
                ],
            ]],
        ];

        app(CentralMediaLibrary::class)->syncArticleReferences($article, 'published', $document);

        $html = CentralArticleContentRenderer::render($article, $document);
        $this->assertStringContainsString('alt="Alt satu"', $html);
        $this->assertStringContainsString('Keterangan satu', $html);
        $this->assertStringContainsString('alt="Alt dua"', $html);
        $this->assertStringContainsString('Keterangan dua', $html);
        $this->assertLessThan(strpos($html, 'Alt dua'), strpos($html, 'Alt satu'));
        $this->assertSame(2, $article->mediaReferences()->where('version', 'published')->count());
    }

    private function upload(string $name, string $mime): CentralMediaFile
    {
        return app(CentralMediaLibrary::class)->storeUploadedFile(
            UploadedFile::fake()->create($name, 20, $mime),
        );
    }

    private function article(): CentralArticle
    {
        return CentralArticle::query()->create([
            'title' => 'Artikel media pusat',
            'slug' => 'artikel-media-pusat',
            'excerpt' => 'Ringkasan',
            'content' => '<p>Konten awal.</p>',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
    }

    private function imageContent(CentralMediaFile $media): string
    {
        return '<p>Gambar</p><img data-id="'.$media->key.'" src="/placeholder" alt="gambar">';
    }

    private function platformAdmin(): User
    {
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Platform Media Admin',
            'email' => 'platform-media-admin@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin->assignRole('super_admin');

        return $admin;
    }
}
