<?php

namespace Tests\Feature;

use App\Filament\Pages\PlatformKnowledge;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\QueryException;
use Modules\AI\Models\PlatformKnowledgeAudit;
use Modules\AI\Models\PlatformKnowledgeSource;
use Modules\AI\Services\PlatformKnowledgeApprovalService;
use Modules\AI\Services\PlatformKnowledgeRetriever;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformKnowledgeApprovalTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withoutMiddleware(PreventRequestForgery::class);
        Config::set('ai.central_chat.official_knowledge_enabled', true);
        $this->ensurePpdbTestingSchemaReady([
            'users', 'roles', 'permissions', 'model_has_roles', 'platform_knowledge_sources', 'platform_knowledge_audits',
        ]);
        if (! Schema::connection('pgsql')->hasTable('platform_knowledge_sources')) {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }
        $this->truncatePpdbTables(['platform_knowledge_audits', 'platform_knowledge_sources', 'model_has_roles', 'roles', 'permissions', 'users']);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    }

    public function test_hanya_knowledge_approved_yang_masuk_context_dan_audit_mencatat_lifecycle(): void
    {
        $writer = $this->makeUser('knowledge-writer@example.test');
        $reviewer = $this->makeUser('knowledge-reviewer@example.test');
        $service = app(PlatformKnowledgeApprovalService::class);

        $source = $service->createDraft($writer, 'Tentang platform', 'Platform membantu pesantren mengelola layanan.');
        $this->assertSame(PlatformKnowledgeSource::STATUS_DRAFT, $source->status);
        $this->assertNull(app(PlatformKnowledgeRetriever::class)->retrieve()['context']);

        $source = $service->submit($source, $writer);
        $this->assertSame(PlatformKnowledgeSource::STATUS_PENDING_APPROVAL, $source->status);
        $this->assertDatabaseHas('platform_knowledge_audits', [
            'platform_knowledge_source_id' => $source->id,
            'action' => 'submitted',
            'from_status' => PlatformKnowledgeSource::STATUS_DRAFT,
            'to_status' => PlatformKnowledgeSource::STATUS_PENDING_APPROVAL,
        ]);
        $listed = app(PlatformKnowledge::class)->sources()->firstWhere('id', $source->id);
        $this->assertNotNull($listed);
        $this->assertTrue($listed->relationLoaded('audits'));
        $this->assertTrue($listed->audits->first()->relationLoaded('actor'));

        $this->expectException(AuthorizationException::class);
        $service->approve($source, $writer);
    }

    public function test_reviewer_menyetujui_dan_revoke_mengeluarkan_sumber_dari_context(): void
    {
        $writer = $this->makeUser('knowledge-writer-2@example.test');
        $reviewer = $this->makeUser('knowledge-reviewer-2@example.test');
        $service = app(PlatformKnowledgeApprovalService::class);

        $source = $service->submit(
            $draft = $service->createDraft($writer, 'Manfaat', 'Informasi manfaat platform.'),
            $writer,
        );
        $source = $service->approve($source, $reviewer);

        $retrieved = app(PlatformKnowledgeRetriever::class)->retrieve();
        $this->assertStringContainsString('Informasi manfaat platform.', (string) $retrieved['context']);
        $this->assertSame([$source->id], $retrieved['source_ids']);
        $this->assertSame([$source->source_key.':1'], $retrieved['source_versions']);
        $this->assertSame([
            ['title' => 'Manfaat', 'version' => 1],
        ], $retrieved['citations']);
        $this->assertSame(hash('sha256', "Manfaat\nInformasi manfaat platform."), $source->content_hash);

        $service->revoke($source, $reviewer, 'Konten perlu diperbarui.');
        $this->assertNull(app(PlatformKnowledgeRetriever::class)->retrieve()['context']);
        $this->assertSame(4, PlatformKnowledgeAudit::query()->count());
    }

    public function test_revisi_approved_mencabut_versi_lama_dan_mencatat_auditnya(): void
    {
        $writer = $this->makeUser('knowledge-writer-3@example.test');
        $reviewer = $this->makeUser('knowledge-reviewer-3@example.test');
        $service = app(PlatformKnowledgeApprovalService::class);

        $source = $service->approve(
            $service->submit(
                $draft = $service->createDraft($writer, 'Panduan', 'Versi pertama.'),
                $writer,
            ),
            $reviewer,
        );
        $revision = $service->createRevision($source, $writer, 'Panduan', 'Versi kedua.');
        $revision = $service->approve($service->submit($revision, $writer), $reviewer);

        $this->assertSame(PlatformKnowledgeSource::STATUS_REVOKED, $source->fresh()->status);
        $this->assertSame(2, $revision->version);
        $this->assertSame(PlatformKnowledgeSource::STATUS_APPROVED, $revision->status);
        $this->assertSame([$revision->id], app(PlatformKnowledgeRetriever::class)->retrieve()['source_ids']);
        $this->assertTrue(PlatformKnowledgeAudit::query()->where('action', 'revoked')->where('platform_knowledge_source_id', $source->id)->exists());
    }

    public function test_audit_knowledge_bersifat_append_only_di_database(): void
    {
        $writer = $this->makeUser('knowledge-append-writer@example.test');
        $source = app(PlatformKnowledgeApprovalService::class)->createDraft(
            $writer,
            'Audit append-only',
            'Jejak lifecycle tidak boleh diubah.',
        );
        $auditId = (int) PlatformKnowledgeAudit::query()->where('platform_knowledge_source_id', $source->id)->value('id');

        try {
            DB::connection('pgsql')->table('platform_knowledge_audits')->where('id', $auditId)->update(['note' => 'dipalsukan']);
            $this->fail('UPDATE audit knowledge seharusnya ditolak trigger append-only.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('append-only', $exception->getMessage());
        }

        try {
            DB::connection('pgsql')->table('platform_knowledge_audits')->where('id', $auditId)->delete();
            $this->fail('DELETE audit knowledge seharusnya ditolak trigger append-only.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('append-only', $exception->getMessage());
        }

        $this->assertDatabaseHas('platform_knowledge_audits', ['id' => $auditId, 'note' => null]);
    }

    public function test_halaman_knowledge_baru_memakai_shell_inertia_tema_satu(): void
    {
        $admin = $this->makeUser('knowledge-inertia@example.test');
        $admin->assignRole('super_admin');

        $this->actingAs($admin)
            ->get('/platform/knowledge-resmi')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Knowledge')
                ->has('sources')
                ->where('navigation.8.label', 'Knowledge Resmi'));
    }

    public function test_endpoint_tema_satu_mempertahankan_lifecycle_draf_dan_pengajuan(): void
    {
        $admin = $this->makeUser('knowledge-endpoint@example.test');
        $admin->assignRole('super_admin');

        $this->actingAs($admin);

        $this->post('/platform/knowledge-resmi', [
            'title' => 'Endpoint knowledge',
            'content' => 'Isi resmi dari endpoint Tema 1.',
        ])->assertRedirect();

        $source = PlatformKnowledgeSource::query()->where('title', 'Endpoint knowledge')->firstOrFail();
        $this->assertSame(PlatformKnowledgeSource::STATUS_DRAFT, $source->status);

        $this->post('/platform/knowledge-resmi/'.$source->id.'/submit')
            ->assertRedirect();

        $this->assertSame(PlatformKnowledgeSource::STATUS_PENDING_APPROVAL, $source->refresh()->status);
    }

    private function makeUser(string $email): User
    {
        return User::withoutGlobalScopes()->forceCreate([
            'name' => 'Pengguna Uji',
            'email' => $email,
            'password' => 'kata-sandi-uji',
        ]);
    }
}
