<?php

namespace Tests\Feature;

use App\Models\CentralArticle;
use App\Services\CentralArticleRevisionService;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class CentralArticleRevisionTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'central_articles', 'central_article_revisions',
        ]);
        if (! Schema::connection('pgsql')->hasTable('central_article_revisions')) {
            $this->ensurePpdbTestingSchemaReady(['central_article_revisions']);
        }
        $this->truncatePpdbTables([
            'central_article_revisions', 'central_articles', 'domains', 'tenants', 'users',
        ]);
    }

    public function test_setiap_simpan_manual_menyimpan_snapshot_dan_nomor_revisi(): void
    {
        $article = CentralArticle::query()->create([
            'title' => 'Versi pertama',
            'slug' => 'versi-pertama',
            'content' => 'Isi pertama',
            'status' => 'draft',
        ]);
        $service = app(CentralArticleRevisionService::class);

        $service->record($article, 'created');

        $article->forceFill([
            'title' => 'Versi kedua',
            'content' => 'Isi kedua',
        ])->save();
        $service->record($article, 'saved');

        $this->assertDatabaseCount('central_article_revisions', 2);
        $this->assertSame([2, 1], $article->revisions()->pluck('revision_number')->all());
        $this->assertSame('Versi kedua', $article->revisions()->first()->snapshot['title']);
        $this->assertSame('created', $article->revisions()->where('revision_number', 1)->first()->event);
    }

    public function test_revisi_draf_artikel_terbit_menyimpan_overlay_draf_bukan_versi_publik(): void
    {
        $article = CentralArticle::query()->create([
            'title' => 'Publik lama',
            'slug' => 'publik-lama',
            'content' => 'Isi publik lama',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        $article->forceFill([
            'draft_title' => 'Draf baru',
            'draft_content' => 'Isi draf baru',
            'draft_updated_at' => now(),
        ])->save();

        $revision = app(CentralArticleRevisionService::class)->record($article, 'draft_saved');

        $this->assertSame('draft', $revision->version);
        $this->assertSame('Draf baru', $revision->snapshot['title']);
        $this->assertSame('Publik lama', $article->fresh()->title);
        $this->assertSame('Isi draf baru', $revision->snapshot['content']);
    }
}
