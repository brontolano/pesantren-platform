<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CentralChatResponseStatistics;
use App\Services\CentralChatRetentionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Modules\AI\Models\CentralChatConversation;
use Modules\AI\Models\CentralChatMessage;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class CentralChatRetentionTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        Config::set('ai.central_chat.enabled', true);
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'central_chat_conversations', 'central_chat_messages',
        ]);
        if (! Schema::connection('pgsql')->hasColumn('central_chat_conversations', 'assigned_to_user_id')) {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }
        $this->truncatePpdbTables([
            'central_chat_messages', 'central_chat_conversations', 'domains', 'tenants', 'users',
        ]);
    }

    public function test_chat_lebih_tua_dari_30_hari_dianonimkan_tanpa_menghapus_statistik_agregat(): void
    {
        $agent = $this->makeUser('agent-retention@example.test', 'Agent Retensi');
        $oldGuestAt = CarbonImmutable::create(2026, 11, 20, 9, 0, 0, 'Asia/Jakarta');
        $oldConversation = $this->makeConversation($oldGuestAt, $agent->id);
        $this->makeMessage($oldConversation, CentralChatMessage::SENDER_GUEST, $oldGuestAt, ['user_id' => 99]);
        $this->makeMessage($oldConversation, CentralChatMessage::SENDER_AGENT, $oldGuestAt->addMinutes(10), ['user_id' => $agent->id]);

        $freshAt = CarbonImmutable::create(2026, 12, 10, 9, 0, 0, 'Asia/Jakarta');
        $freshConversation = $this->makeConversation($freshAt, $agent->id);
        $this->makeMessage($freshConversation, CentralChatMessage::SENDER_GUEST, $freshAt, ['user_id' => 100]);

        $oldHash = $oldConversation->session_hash;
        $result = app(CentralChatRetentionService::class)->anonymize(
            CarbonImmutable::create(2026, 12, 21, 9, 0, 0, 'Asia/Jakarta'),
        );

        $oldConversation = $oldConversation->fresh();
        $freshConversation = $freshConversation->fresh();

        $this->assertSame(['scanned' => 1, 'anonymized' => 1, 'messages' => 2], $result);
        $this->assertNotSame($oldHash, $oldConversation->session_hash);
        $this->assertNull($oldConversation->user_id);
        $this->assertNull($oldConversation->assigned_to_user_id);
        $this->assertSame(CentralChatConversation::STATUS_CLOSED, $oldConversation->status);
        $this->assertSame(1, data_get($oldConversation->meta, 'retention_version'));
        $this->assertSame(CentralChatRetentionService::ANONYMIZED_BODY, $oldConversation->messages()->firstOrFail()->body_redacted);
        $this->assertNull($oldConversation->messages()->firstOrFail()->meta);
        $this->assertSame($freshConversation->session_hash, $freshConversation->fresh()->session_hash);

        $report = app(CentralChatResponseStatistics::class)->forMonth('2026-11');
        $this->assertSame(1, $report['totals']['incoming_chats']);
        $this->assertSame(1, $report['totals']['responded_chats']);
        $this->assertSame(1, $report['totals']['within_sla_chats']);
        $this->assertSame(600, $report['totals']['average_response_seconds']);
    }

    public function test_anonymization_idempoten_dan_chat_baru_tidak_disentuh(): void
    {
        $freshAt = CarbonImmutable::create(2026, 12, 10, 9, 0, 0, 'Asia/Jakarta');
        $conversation = $this->makeConversation($freshAt);
        $this->makeMessage($conversation, CentralChatMessage::SENDER_GUEST, $freshAt);

        $service = app(CentralChatRetentionService::class);
        $first = $service->anonymize(CarbonImmutable::create(2026, 12, 21, 9, 0, 0, 'Asia/Jakarta'));
        $second = $service->anonymize(CarbonImmutable::create(2026, 12, 21, 9, 0, 0, 'Asia/Jakarta'));

        $this->assertSame(['scanned' => 0, 'anonymized' => 0, 'messages' => 0], $first);
        $this->assertSame(['scanned' => 0, 'anonymized' => 0, 'messages' => 0], $second);
        $this->assertSame('Pesan uji', $conversation->fresh()->messages()->firstOrFail()->body_redacted);
    }

    private function makeUser(string $email, string $name): User
    {
        return User::withoutGlobalScopes()->forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => 'kata-sandi-uji',
        ]);
    }

    private function makeConversation(CarbonImmutable $createdAt, ?int $assignedToUserId = null): CentralChatConversation
    {
        $createdAt = $createdAt->setTimezone((string) config('app.timezone', 'UTC'));

        return CentralChatConversation::query()->forceCreate([
            'session_hash' => hash('sha256', uniqid('', true)),
            'assigned_to_user_id' => $assignedToUserId,
            'status' => CentralChatConversation::STATUS_HANDOFF,
            'last_activity_at' => $createdAt,
            'consented_at' => $createdAt,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    /** @param array<string, mixed>|null $meta */
    private function makeMessage(
        CentralChatConversation $conversation,
        string $sender,
        CarbonImmutable $createdAt,
        ?array $meta = null,
    ): CentralChatMessage {
        return CentralChatMessage::query()->forceCreate([
            'conversation_id' => $conversation->id,
            'sender' => $sender,
            'body_redacted' => 'Pesan uji',
            'meta' => $meta,
            'created_at' => $createdAt->setTimezone((string) config('app.timezone', 'UTC')),
        ]);
    }
}
