<?php

namespace Tests\Feature;

use App\Models\PlatformSupportTicket;
use App\Models\PlatformChatNotificationLog;
use App\Services\CentralChatSlaEscalationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Modules\AI\Models\CentralChatConversation;
use Modules\AI\Models\CentralChatMessage;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class CentralChatSlaEscalationTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        Config::set('ai.central_chat.enabled', true);
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'central_chat_conversations', 'central_chat_messages',
            'platform_support_tickets', 'platform_support_ticket_status_changes', 'platform_support_replies', 'platform_chat_notification_logs',
        ]);
        Artisan::call('migrate', ['--force' => true]);
        if (! Schema::connection('pgsql')->hasColumn('central_chat_conversations', 'assigned_to_user_id')) {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }
        $this->truncatePpdbTables([
            'central_chat_messages', 'central_chat_conversations', 'platform_support_ticket_status_changes', 'platform_support_replies',
            'platform_support_tickets', 'platform_chat_notification_logs', 'domains', 'tenants', 'users',
        ]);
    }

    public function test_percakapan_yang_melewati_sla_membuat_tiket_internal_idempoten(): void
    {
        $guestAt = CarbonImmutable::create(2026, 12, 11, 16, 55, 0, 'Asia/Jakarta');
        $conversation = $this->makeConversation($guestAt);
        $this->makeMessage($conversation, CentralChatMessage::SENDER_GUEST, $guestAt);

        $service = app(CentralChatSlaEscalationService::class);
        $firstRun = $service->run(CarbonImmutable::create(2026, 12, 14, 8, 11, 0, 'Asia/Jakarta'));
        $secondRun = $service->run(CarbonImmutable::create(2026, 12, 14, 8, 12, 0, 'Asia/Jakarta'));

        $this->assertSame(1, $firstRun['checked']);
        $this->assertSame(1, $firstRun['escalated']);
        $this->assertSame(1, $secondRun['checked']);
        $this->assertSame(0, $secondRun['escalated']);
        $this->assertDatabaseCount('platform_support_tickets', 1);

        $ticket = PlatformSupportTicket::query()->firstOrFail();
        $this->assertNull($ticket->tenant_id);
        $this->assertNull($ticket->created_by_user_id);
        $this->assertSame('high', $ticket->priority);
        $this->assertStringContainsString('Percakapan: #'.$conversation->id, $ticket->description);
        $this->assertStringNotContainsString('Pesan uji', $ticket->description);
        $this->assertSame($ticket->id, data_get($conversation->fresh()->meta, 'response_sla_ticket_id'));
        $this->assertDatabaseHas('platform_chat_notification_logs', [
            'ticket_id' => $ticket->id,
            'status' => 'not_configured',
        ]);
    }

    public function test_percakapan_yang_belum_melewati_sla_tidak_dieskalasi(): void
    {
        $guestAt = CarbonImmutable::create(2026, 12, 11, 16, 55, 0, 'Asia/Jakarta');
        $conversation = $this->makeConversation($guestAt);
        $this->makeMessage($conversation, CentralChatMessage::SENDER_GUEST, $guestAt);

        $result = app(CentralChatSlaEscalationService::class)->run(
            CarbonImmutable::create(2026, 12, 14, 8, 10, 0, 'Asia/Jakarta'),
        );

        $this->assertSame(1, $result['checked']);
        $this->assertSame(0, $result['escalated']);
        $this->assertDatabaseCount('platform_support_tickets', 0);
        $this->assertNull(data_get($conversation->fresh()->meta, 'response_sla_ticket_id'));
    }

    public function test_kegagalan_whatsapp_dicatat_tanpa_retry_otomatis(): void
    {
        Config::set('services.platform_chat.whatsapp_enabled', true);
        Config::set('services.platform_chat.whatsapp_webhook', 'https://wa.example.test/escalate');
        Config::set('services.platform_chat.whatsapp_recipients', ['+628120000000']);
        Http::fake(['https://wa.example.test/*' => Http::response(['sent' => false], 200)]);

        $guestAt = CarbonImmutable::create(2026, 12, 11, 16, 55, 0, 'Asia/Jakarta');
        $conversation = $this->makeConversation($guestAt);
        $this->makeMessage($conversation, CentralChatMessage::SENDER_GUEST, $guestAt);

        $service = app(CentralChatSlaEscalationService::class);
        $service->run(CarbonImmutable::create(2026, 12, 14, 8, 11, 0, 'Asia/Jakarta'));
        $service->run(CarbonImmutable::create(2026, 12, 14, 8, 12, 0, 'Asia/Jakarta'));

        Http::assertSentCount(1);
        $this->assertDatabaseHas('platform_chat_notification_logs', [
            'conversation_id' => $conversation->id,
            'status' => 'failed',
        ]);
    }

    public function test_whatsapp_dengan_webhook_tetap_diblokir_tanpa_consent_environment(): void
    {
        Config::set('services.platform_chat.whatsapp_enabled', false);
        Config::set('services.platform_chat.whatsapp_webhook', 'https://wa.example.test/escalate');
        Config::set('services.platform_chat.whatsapp_recipients', ['+628120000000']);
        Http::fake();

        $guestAt = CarbonImmutable::create(2026, 12, 11, 16, 55, 0, 'Asia/Jakarta');
        $conversation = $this->makeConversation($guestAt);
        $this->makeMessage($conversation, CentralChatMessage::SENDER_GUEST, $guestAt);

        app(CentralChatSlaEscalationService::class)->run(
            CarbonImmutable::create(2026, 12, 14, 8, 11, 0, 'Asia/Jakarta'),
        );

        Http::assertNothingSent();
        $this->assertDatabaseHas('platform_chat_notification_logs', [
            'conversation_id' => $conversation->id,
            'status' => 'not_configured',
            'error_message' => 'Eskalasi WhatsApp Chat belum mendapat consent operasional pada environment ini.',
        ]);
    }

    public function test_log_notifikasi_lebih_tua_dari_satu_tahun_dibersihkan_command(): void
    {
        $conversation = $this->makeConversation(CarbonImmutable::now('Asia/Jakarta'));
        $ticket = PlatformSupportTicket::query()->forceCreate([
            'ticket_number' => 'CHAT-RETENTION-'.str()->upper(str()->random(6)),
            'tenant_id' => null,
            'created_by_user_id' => null,
            'category' => 'lainnya',
            'impact' => 'sebagian_terhambat',
            'priority' => 'high',
            'subject' => 'Tiket retention test',
            'description' => 'Uji retensi log.',
            'status' => 'open',
            'last_reply_at' => now(),
        ]);
        $old = PlatformChatNotificationLog::query()->create([
            'conversation_id' => $conversation->id,
            'ticket_id' => $ticket->id,
            'channel' => 'whatsapp',
            'target' => '-',
            'status' => 'failed',
            'error_message' => 'Lama',
            'payload' => [],
            'created_at' => now()->subYear()->subDay(),
        ]);
        $recent = PlatformChatNotificationLog::query()->create([
            'conversation_id' => $conversation->id,
            'ticket_id' => $ticket->id,
            'channel' => 'whatsapp',
            'target' => '-',
            'status' => 'sent',
            'error_message' => null,
            'payload' => [],
            'created_at' => now()->subYear()->addDay(),
        ]);

        $this->artisan('platform:chat-notification-prune')->assertSuccessful();

        $this->assertDatabaseMissing('platform_chat_notification_logs', ['id' => $old->id]);
        $this->assertDatabaseHas('platform_chat_notification_logs', ['id' => $recent->id]);
        $this->assertDatabaseCount('platform_chat_notification_logs', 1);
    }

    private function makeConversation(CarbonImmutable $createdAt): CentralChatConversation
    {
        $createdAt = $createdAt->setTimezone((string) config('app.timezone', 'UTC'));

        return CentralChatConversation::query()->forceCreate([
            'session_hash' => hash('sha256', uniqid('', true)),
            'status' => CentralChatConversation::STATUS_HANDOFF,
            'last_activity_at' => $createdAt,
            'consented_at' => $createdAt,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    private function makeMessage(
        CentralChatConversation $conversation,
        string $sender,
        CarbonImmutable $createdAt,
    ): CentralChatMessage {
        return CentralChatMessage::query()->forceCreate([
            'conversation_id' => $conversation->id,
            'sender' => $sender,
            'body_redacted' => 'Pesan uji',
            'created_at' => $createdAt->setTimezone((string) config('app.timezone', 'UTC')),
        ]);
    }
}
