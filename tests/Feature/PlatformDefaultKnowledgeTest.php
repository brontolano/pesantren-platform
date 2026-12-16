<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Modules\AI\Database\Seeders\AiAgentSeeder;
use Modules\AI\Database\Seeders\PlatformKnowledgeSeeder;
use Modules\AI\Models\AiAgent;
use Modules\AI\Models\AiPromptVersion;
use Modules\AI\Models\PlatformKnowledgeAudit;
use Modules\AI\Models\PlatformKnowledgeSource;
use Modules\AI\Services\PlatformKnowledgeRetriever;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformDefaultKnowledgeTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('ai.central_chat.official_knowledge_enabled', true);
        $this->ensurePpdbTestingSchemaReady([
            'ai_agent',
            'ai_prompt_version',
            'platform_knowledge_sources',
            'platform_knowledge_audits',
        ]);
        if (! Schema::connection('pgsql')->hasTable('platform_knowledge_sources')) {
            $this->fail('Tabel knowledge pusat belum tersedia setelah migrasi.');
        }
        $this->truncatePpdbTables([
            'platform_knowledge_audits',
            'platform_knowledge_sources',
            'ai_prompt_version',
            'ai_agent',
        ]);
    }

    public function test_default_persona_dan_knowledge_platform_chat_tersedia(): void
    {
        $this->seed(AiAgentSeeder::class);
        $this->seed(PlatformKnowledgeSeeder::class);

        $agent = AiAgent::query()->where('key', 'platform_chat')->first();
        $this->assertNotNull($agent);
        $this->assertTrue($agent->is_active);

        $prompt = AiPromptVersion::query()
            ->where('agent_key', 'platform_chat')
            ->where('status', AiPromptVersion::STATUS_AKTIF)
            ->first();
        $this->assertNotNull($prompt);
        $this->assertStringContainsString('Khadim', $prompt->system_prompt);
        $this->assertStringContainsString('pengetahuan resmi platform', $prompt->system_prompt);
        $this->assertStringContainsString('Jangan mengarang harga', $prompt->system_prompt);

        $source = PlatformKnowledgeSource::query()->where('meta->managed_by', 'system_default')->first();
        $this->assertNotNull($source);
        $this->assertSame(PlatformKnowledgeSource::STATUS_APPROVED, $source->status);
        $this->assertStringContainsString('Pesantren.online adalah platform', $source->content);
        $this->assertStringContainsString('LIVE CHAT AI PUSAT', $source->content);
        $this->assertStringContainsString('DEMO PUBLIK (DITUNDA)', $source->content);
        $this->assertStringNotContainsString('Ruang demo dapat digunakan', $source->content);

        $retrieved = app(PlatformKnowledgeRetriever::class)->retrieve();
        $this->assertStringContainsString('AI KHADIM DIGITAL', (string) $retrieved['context']);
        $this->assertSame([$source->id], $retrieved['source_ids']);
        $this->assertSame([['title' => $source->title, 'version' => 1]], $retrieved['citations']);
        $this->assertSame(2, PlatformKnowledgeAudit::query()->where('platform_knowledge_source_id', $source->id)->count());
    }

    public function test_default_seed_idempoten_dan_tidak_menimpa_revisi_operator(): void
    {
        $this->seed(AiAgentSeeder::class);
        $this->seed(PlatformKnowledgeSeeder::class);
        $this->seed(PlatformKnowledgeSeeder::class);
        $this->seed(AiAgentSeeder::class);

        $this->assertSame(1, PlatformKnowledgeSource::query()->where('meta->managed_by', 'system_default')->count());
        $this->assertSame(2, PlatformKnowledgeAudit::query()->count());
        $this->assertSame(1, AiAgent::query()->where('key', 'platform_chat')->count());
        $this->assertSame(1, AiPromptVersion::query()->where('agent_key', 'platform_chat')->count());
    }
}
