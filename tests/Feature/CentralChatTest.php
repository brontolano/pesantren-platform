<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\CentralChatHandoff;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\AI\Models\CentralChatConversation;
use Modules\AI\Models\CentralChatMessage;
use Modules\AI\Models\PlatformKnowledgeSource;
use Modules\AI\Services\CentralChatService;
use Modules\AI\Services\Gateway\AiGateway;
use Modules\AI\Services\Gateway\AiGenerateRequest;
use Modules\AI\Services\Gateway\AiGenerateResult;
use Modules\AI\Services\Privacy\PiiRedactor;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class CentralChatTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware();
        Config::set('ai.central_chat.enabled', true);
        Config::set('ai.central_chat.ai_enabled', false);
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'central_chat_conversations', 'central_chat_messages', 'central_chat_handoffs',
            'platform_knowledge_sources', 'platform_knowledge_audits',
        ]);
        if (! Schema::connection('pgsql')->hasColumn('central_chat_conversations', 'assigned_to_user_id')) {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }
        $this->truncatePpdbTables([
            'platform_knowledge_audits', 'platform_knowledge_sources', 'central_chat_handoffs', 'central_chat_messages',
            'central_chat_conversations', 'domains', 'tenants', 'users',
        ]);
    }

    public function test_halaman_penuh_chat_hanya_tersedia_di_host_pusat(): void
    {
        $host = (string) config('tenancy.central_domains.0');

        $this->get("http://{$host}/chat")
            ->assertOk()
            ->assertSee('Live Chat AI')
            ->assertSee('data-full-page="true"', false);

        $this->get('http://tenant-chat-full-page.localhost/chat')->assertNotFound();
    }

    public function test_halaman_penuh_dan_session_chat_tersedia_di_demo_tanpa_mengaitkan_user_tenant(): void
    {
        Config::set('demo.autologin_enabled', true);
        $tenant = $this->createProvisionedTenant('demo', 'Pesantren Demo', 'demo-chat.localhost');
        tenancy()->initialize($tenant);

        try {
            $this->get('http://demo-chat.localhost/coba')
                ->assertOk()
                ->assertSee('data-central-chat', false);

            $this->get('http://demo-chat.localhost/chat')
                ->assertOk()
                ->assertSee('data-full-page="true"', false);

            $this->postJson('http://demo-chat.localhost/chat/central/session', ['consent' => true])
                ->assertOk()
                ->assertJsonPath('status', CentralChatConversation::STATUS_AI);

            $centralConnection = (string) config('tenancy.database.central_connection', 'pgsql');
            $this->assertDatabaseCount('central_chat_conversations', 1, $centralConnection);
            $this->assertDatabaseHas('central_chat_conversations', ['user_id' => null], $centralConnection);
        } finally {
            tenancy()->end();
            $this->cleanupProvisionedTenantDatabase($tenant->id);
        }
    }

    public function test_handoff_lintas_origin_memakai_token_opaque_sekali_pakai_dan_mempertahankan_session(): void
    {
        Config::set([
            'demo.autologin_enabled' => true,
            'demo.public_chat_handoff_enabled' => true,
            'demo.public_url' => 'http://demo-chat.localhost',
        ]);
        $host = (string) config('tenancy.central_domains.0');
        $sessionToken = (string) $this->postJson("http://{$host}/chat/central/session", ['consent' => true])
            ->assertOk()
            ->json('session_token');

        $issued = $this->postJson("http://{$host}/chat/central/handoff/issue", [
            'session_token' => $sessionToken,
            'destination_url' => 'http://demo-chat.localhost/coba',
        ]);
        $issued->assertOk()->assertJsonStructure(['handoff_token', 'expires_in']);
        $handoffToken = (string) $issued->json('handoff_token');
        $this->assertNotSame($sessionToken, $handoffToken);
        $this->assertNotSame('', $handoffToken);

        $tenant = $this->createProvisionedTenant('demo', 'Pesantren Demo', 'demo-chat.localhost');
        tenancy()->initialize($tenant);

        try {
            $accepted = $this->postJson('http://demo-chat.localhost/chat/central/handoff/accept', [
                'handoff_token' => $handoffToken,
            ]);
            $accepted->assertOk()
                ->assertJsonPath('session_token', $sessionToken)
                ->assertJsonPath('status', CentralChatConversation::STATUS_AI);

            $this->postJson('http://demo-chat.localhost/chat/central/handoff/accept', [
                'handoff_token' => $handoffToken,
            ])->assertNotFound();
        } finally {
            tenancy()->end();
            $this->cleanupProvisionedTenantDatabase($tenant->id);
        }

        $centralConnection = (string) config('tenancy.database.central_connection', 'pgsql');
        $handoff = CentralChatHandoff::on($centralConnection)->latest('id')->firstOrFail();
        $this->assertNotNull($handoff->used_at);
        $this->assertNull($handoff->session_token_encrypted);
    }

    public function test_handoff_menolak_tujuan_yang_bukan_origin_demo_terkonfigurasi(): void
    {
        Config::set('demo.public_url', 'https://demo.pesantren.online');
        $host = (string) config('tenancy.central_domains.0');
        $sessionToken = (string) $this->postJson("http://{$host}/chat/central/session", ['consent' => true])
            ->assertOk()
            ->json('session_token');

        $this->postJson("http://{$host}/chat/central/handoff/issue", [
            'session_token' => $sessionToken,
            'destination_url' => 'https://demo.pesantren.online/coba',
        ])->assertStatus(422);

        Config::set('demo.public_chat_handoff_enabled', true);
        $this->postJson("http://{$host}/chat/central/handoff/issue", [
            'session_token' => $sessionToken,
            'destination_url' => 'https://evil.example/chat',
        ])->assertStatus(422);

        $this->assertDatabaseCount('central_chat_handoffs', 0, (string) config('tenancy.database.central_connection', 'pgsql'));
    }

    public function test_handoff_yang_kadaluarsa_tidak_dapat_ditukar_dan_tetap_tidak_terpakai(): void
    {
        Config::set([
            'demo.autologin_enabled' => true,
            'demo.public_chat_handoff_enabled' => true,
            'demo.public_url' => 'http://demo-chat.localhost',
        ]);
        $centralHost = (string) config('tenancy.central_domains.0');
        $sessionToken = (string) $this->postJson("http://{$centralHost}/chat/central/session", ['consent' => true])
            ->assertOk()
            ->json('session_token');

        $handoffToken = (string) $this->postJson("http://{$centralHost}/chat/central/handoff/issue", [
            'session_token' => $sessionToken,
            'destination_url' => 'http://demo-chat.localhost/coba',
        ])->assertOk()->json('handoff_token');

        $centralConnection = (string) config('tenancy.database.central_connection', 'pgsql');
        $handoff = CentralChatHandoff::on($centralConnection)->latest('id')->firstOrFail();
        $handoff->forceFill(['expires_at' => now()->subSecond()])->save();

        $tenant = $this->createProvisionedTenant('demo', 'Pesantren Demo', 'demo-chat.localhost');
        tenancy()->initialize($tenant);

        try {
            $this->postJson('http://demo-chat.localhost/chat/central/handoff/accept', [
                'handoff_token' => $handoffToken,
            ])->assertNotFound();
        } finally {
            tenancy()->end();
            $this->cleanupProvisionedTenantDatabase($tenant->id);
        }

        $handoff->refresh();
        $this->assertNull($handoff->used_at);
        $this->assertNotNull($handoff->session_token_encrypted);
    }

    public function test_command_prune_menghapus_handoff_yang_sudah_kadaluarsa(): void
    {
        Config::set([
            'demo.autologin_enabled' => true,
            'demo.public_chat_handoff_enabled' => true,
            'demo.public_url' => 'http://demo-chat.localhost',
        ]);
        $centralHost = (string) config('tenancy.central_domains.0');
        $sessionToken = (string) $this->postJson("http://{$centralHost}/chat/central/session", ['consent' => true])
            ->assertOk()
            ->json('session_token');

        $this->postJson("http://{$centralHost}/chat/central/handoff/issue", [
            'session_token' => $sessionToken,
            'destination_url' => 'http://demo-chat.localhost/coba',
        ])->assertOk();

        $centralConnection = (string) config('tenancy.database.central_connection', 'pgsql');
        CentralChatHandoff::on($centralConnection)
            ->latest('id')
            ->firstOrFail()
            ->forceFill(['expires_at' => now()->subSecond()])
            ->save();

        $this->artisan('platform:chat-handoff-prune')->assertExitCode(0);
        $this->assertDatabaseCount('central_chat_handoffs', 0, $centralConnection);
    }

    public function test_guest_session_menyimpan_token_tanpa_menyimpan_token_polos(): void
    {
        $host = (string) config('tenancy.central_domains.0');
        $response = $this->postJson("http://{$host}/chat/central/session", ['consent' => true]);

        $response->assertOk()->assertJsonPath('status', 'ai');
        $token = (string) $response->json('session_token');
        $this->assertGreaterThanOrEqual(64, strlen($token));
        $this->assertDatabaseMissing('central_chat_conversations', ['session_hash' => $token]);
        $this->assertSame(1, CentralChatConversation::query()->count());
    }

    public function test_status_guest_mengembalikan_unread_tanpa_mengubah_status_baca(): void
    {
        $host = (string) config('tenancy.central_domains.0');
        $token = (string) $this->postJson("http://{$host}/chat/central/session", ['consent' => true])->json('session_token');
        $this->postJson("http://{$host}/chat/central/handoff", ['session_token' => $token])->assertOk();
        $conversation = CentralChatConversation::query()->firstOrFail();
        $conversation->messages()->create([
            'sender' => CentralChatMessage::SENDER_AGENT,
            'body_redacted' => 'Balasan petugas yang belum dibaca.',
        ]);

        $this->postJson("http://{$host}/chat/central/status", ['session_token' => $token])
            ->assertOk()
            ->assertJsonPath('status', CentralChatConversation::STATUS_HANDOFF)
            ->assertJsonPath('unread_count', 1);

        $this->postJson("http://{$host}/chat/central/status", [
            'session_token' => $token,
            'include_messages' => true,
        ])
            ->assertOk()
            ->assertJsonFragment([
                'sender' => CentralChatMessage::SENDER_AGENT,
                'text' => 'Balasan petugas yang belum dibaca.',
            ])
            ->assertJsonPath('unread_count', 0);

        $this->postJson("http://{$host}/chat/central/session", ['session_token' => $token])
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->postJson("http://{$host}/chat/central/status", ['session_token' => $token])
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    public function test_inbox_mengurutkan_antrean_handoff_tertua_lebih_dulu(): void
    {
        $oldest = CentralChatConversation::query()->create([
            'session_hash' => hash('sha256', 'oldest-chat'),
            'status' => CentralChatConversation::STATUS_HANDOFF,
            'handoff_at' => now()->subHours(3),
            'last_activity_at' => now()->subMinutes(2),
            'consented_at' => now()->subHours(3),
        ]);
        $newer = CentralChatConversation::query()->create([
            'session_hash' => hash('sha256', 'newer-chat'),
            'status' => CentralChatConversation::STATUS_HANDOFF,
            'handoff_at' => now()->subMinutes(20),
            'last_activity_at' => now()->subMinute(),
            'consented_at' => now()->subMinutes(20),
        ]);
        $ai = CentralChatConversation::query()->create([
            'session_hash' => hash('sha256', 'ai-chat'),
            'status' => CentralChatConversation::STATUS_AI,
            'last_activity_at' => now(),
            'consented_at' => now(),
        ]);

        $orderedIds = \App\Filament\Resources\CentralChatConversations\CentralChatConversationResource::getEloquentQuery()
            ->pluck('id')
            ->all();

        $this->assertSame([$oldest->id, $newer->id, $ai->id], $orderedIds);
    }

    public function test_pesan_guest_diredaksi_dan_ai_disabled_fail_closed(): void
    {
        $host = (string) config('tenancy.central_domains.0');
        $token = (string) $this->postJson("http://{$host}/chat/central/session", ['consent' => true])->json('session_token');

        $response = $this->postJson("http://{$host}/chat/central/message", [
            'session_token' => $token,
            'text' => 'Hubungi saya di foo@example.com.',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'ai')
            ->assertJsonPath('reply.text', config('ai.central_chat.disabled_message'));
        $message = CentralChatConversation::query()->firstOrFail()->messages()
            ->where('sender', 'guest')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('Hubungi saya di [PII:EMAIL:1].', $message->body_redacted);
        $response->assertJsonPath('guest.text', 'Hubungi saya di [PII:EMAIL:1].');
        $this->assertStringNotContainsString('foo@example.com', $response->getContent());
        $this->assertDatabaseMissing('central_chat_messages', ['body_redacted' => 'Hubungi saya di foo@example.com.']);
    }

    public function test_chat_pusat_tidak_membaca_korpus_knowledge_tenant(): void
    {
        Config::set('ai.central_chat.ai_enabled', true);
        Config::set('ai.central_chat.official_knowledge_enabled', false);

        $service = app(CentralChatService::class);
        $resolved = $service->resolve(null, null, consent: true);
        $conversation = $resolved['conversation'];
        $queries = [];

        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries[] = strtolower($query->sql);
        });

        $gateway = $this->createMock(AiGateway::class);
        $gateway->expects($this->once())
            ->method('generate')
            ->with($this->callback(function (AiGenerateRequest $request): bool {
                $this->assertSame('central guest chat', $request->ringkasanKonteks);
                $this->assertNull($request->context);
                $this->assertFalse(tenancy()->initialized);

                return true;
            }))
            ->willReturn(new AiGenerateResult(
                text: 'Jawaban pusat.',
                provider: 'test',
                model: 'test',
            ));

        $centralService = new CentralChatService(app(PiiRedactor::class), $gateway);
        $centralService->send($conversation, 'Bagaimana layanan pusat?', null);

        $knowledgeQueries = array_values(array_filter(
            $queries,
            static fn (string $sql): bool => str_contains($sql, 'ai_chunk')
                || str_contains($sql, 'ai_knowledge_source'),
        ));

        $this->assertSame([], $knowledgeQueries);
        $this->assertFalse(tenancy()->initialized);
    }

    public function test_chat_yang_sudah_ditutup_menolak_pesan_tanpa_memanggil_ai(): void
    {
        Config::set('ai.central_chat.ai_enabled', true);
        $resolved = app(CentralChatService::class)->resolve(null, null, consent: true);
        $conversation = $resolved['conversation'];
        $conversation->forceFill(['status' => CentralChatConversation::STATUS_CLOSED])->save();
        $gateway = $this->createMock(AiGateway::class);
        $gateway->expects($this->never())->method('generate');

        $response = $this->postJson(
            'http://'.config('tenancy.central_domains.0').'/chat/central/message',
            ['session_token' => $resolved['sessionToken'], 'text' => 'Pesan setelah ditutup.'],
        );

        $response->assertStatus(409);
        $this->assertDatabaseCount('central_chat_messages', 0);
    }

    public function test_chat_ai_fail_closed_saat_knowledge_resmi_kosong(): void
    {
        Config::set([
            'ai.central_chat.ai_enabled' => true,
            'ai.central_chat.official_knowledge_enabled' => true,
        ]);
        $resolved = app(CentralChatService::class)->resolve(null, null, consent: true);
        $gateway = $this->createMock(AiGateway::class);
        $gateway->expects($this->never())->method('generate');

        $result = (new CentralChatService(app(PiiRedactor::class), $gateway))
            ->send($resolved['conversation'], 'Pertanyaan tanpa knowledge.', null);

        $this->assertSame('official_knowledge_unavailable', data_get($result['reply']->meta, 'kind'));
        $this->assertStringContainsString('Pengetahuan resmi platform', $result['reply']->body_redacted);
    }

    public function test_chat_pusat_meneruskan_knowledge_approved_ke_context_dan_citation(): void
    {
        Config::set('ai.central_chat.ai_enabled', true);
        Config::set('ai.central_chat.official_knowledge_enabled', true);

        $source = PlatformKnowledgeSource::query()->create([
            'source_key' => '11111111-1111-4111-8111-111111111111',
            'version' => 1,
            'title' => 'Knowledge Chat Pusat',
            'content' => 'Pesantren.online membantu lembaga menata pekerjaan digital secara bertahap.',
            'content_hash' => hash('sha256', 'knowledge-chat-pusat'),
            'status' => PlatformKnowledgeSource::STATUS_APPROVED,
            'approved_at' => now(),
            'meta' => ['source_type' => 'test'],
        ]);

        $resolved = app(CentralChatService::class)->resolve(null, null, consent: true);
        $conversation = $resolved['conversation'];
        $gateway = $this->createMock(AiGateway::class);
        $gateway->expects($this->once())
            ->method('generate')
            ->with($this->callback(function (AiGenerateRequest $request): bool {
                $this->assertStringContainsString('Knowledge Chat Pusat', (string) $request->context);
                $this->assertStringContainsString('Pesantren.online membantu', (string) $request->context);
                $this->assertSame('central guest chat; official knowledge: 11111111-1111-4111-8111-111111111111:1', $request->ringkasanKonteks);
                $this->assertFalse(tenancy()->initialized);

                return true;
            }))
            ->willReturn(new AiGenerateResult(
                text: 'Jawaban berdasarkan knowledge resmi.',
                provider: 'test',
                model: 'test',
            ));

        $centralService = new CentralChatService(app(PiiRedactor::class), $gateway);
        $result = $centralService->send($conversation, 'Apa manfaat platform?', null);
        $reply = $result['reply'];

        $this->assertNotNull($reply);
        $this->assertSame([$source->id], data_get($reply->meta, 'official_knowledge_source_ids'));
        $this->assertSame(['11111111-1111-4111-8111-111111111111:1'], data_get($reply->meta, 'official_knowledge_source_versions'));
        $this->assertSame([
            ['title' => 'Knowledge Chat Pusat', 'version' => 1],
        ], $centralService->publicCitations($reply));
    }

    public function test_session_guest_memerlukan_persetujuan_eksplisit(): void
    {
        $host = (string) config('tenancy.central_domains.0');

        $this->postJson("http://{$host}/chat/central/session")
            ->assertStatus(422)
            ->assertJsonValidationErrors('consent');

        $this->assertDatabaseCount('central_chat_conversations', 0);
    }

    public function test_token_tidak_dikenal_tidak_membuat_conversation_orphan(): void
    {
        $host = (string) config('tenancy.central_domains.0');

        $this->postJson("http://{$host}/chat/central/message", [
            'session_token' => str()->random(64),
            'text' => 'Pesan dengan token yang tidak dikenal.',
        ])->assertNotFound();

        $this->assertDatabaseCount('central_chat_conversations', 0);
    }

    public function test_route_session_menolak_request_ke_31_dalam_satu_menit(): void
    {
        $this->withMiddleware();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.41']);
        $host = (string) config('tenancy.central_domains.0');

        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->postJson("http://{$host}/chat/central/session", ['consent' => true])
                ->assertOk();
        }

        $this->postJson("http://{$host}/chat/central/session", ['consent' => true])
            ->assertStatus(429);
    }

    public function test_route_message_menolak_request_ke_31_dalam_satu_menit(): void
    {
        $this->withMiddleware();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.42']);
        $host = (string) config('tenancy.central_domains.0');
        $token = (string) $this->postJson("http://{$host}/chat/central/session", ['consent' => true])
            ->assertOk()
            ->json('session_token');
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.52']);

        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->postJson("http://{$host}/chat/central/message", [
                'session_token' => $token,
                'text' => 'Pesan uji batas rate limit.',
            ])->assertOk();
        }

        $this->postJson("http://{$host}/chat/central/message", [
            'session_token' => $token,
            'text' => 'Pesan setelah batas rate limit.',
        ])->assertStatus(429);
    }

    public function test_route_handoff_menolak_request_ke_11_dalam_satu_menit(): void
    {
        $this->withMiddleware();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.43']);
        $host = (string) config('tenancy.central_domains.0');
        $token = (string) $this->postJson("http://{$host}/chat/central/session", ['consent' => true])
            ->assertOk()
            ->json('session_token');
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.53']);

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->postJson("http://{$host}/chat/central/handoff", [
                'session_token' => $token,
            ])->assertOk();
        }

        $this->postJson("http://{$host}/chat/central/handoff", [
            'session_token' => $token,
        ])->assertStatus(429);
    }

    public function test_route_status_menolak_request_ke_61_dalam_satu_menit(): void
    {
        $this->withMiddleware();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.59']);
        $host = (string) config('tenancy.central_domains.0');
        $token = (string) $this->postJson("http://{$host}/chat/central/session", ['consent' => true])
            ->assertOk()
            ->json('session_token');

        for ($attempt = 1; $attempt <= 60; $attempt++) {
            $this->postJson("http://{$host}/chat/central/status", [
                'session_token' => $token,
            ])->assertOk();
        }

        $this->postJson("http://{$host}/chat/central/status", [
            'session_token' => $token,
        ])->assertStatus(429);
    }

    public function test_route_chat_memiliki_bucket_terpisah_antar_operasi(): void
    {
        $this->withMiddleware();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.60']);
        $host = (string) config('tenancy.central_domains.0');
        $token = null;

        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $response = $this->postJson("http://{$host}/chat/central/session", ['consent' => true])
                ->assertOk();

            $token ??= (string) $response->json('session_token');
        }

        // Bucket message tidak ikut habis setelah bucket session mencapai 30.
        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->postJson("http://{$host}/chat/central/message", [
                'session_token' => $token,
                'text' => 'Pesan lintas bucket untuk verifikasi limiter.',
            ])->assertOk();
        }

        // Bucket handoff juga tidak ikut habis setelah bucket message mencapai 30.
        $this->postJson("http://{$host}/chat/central/handoff", [
            'session_token' => $token,
        ])->assertOk();
    }

    public function test_handoff_menghentikan_balasan_ai_dan_pesan_tetap_masuk_antrean(): void
    {
        $host = (string) config('tenancy.central_domains.0');
        $token = (string) $this->postJson("http://{$host}/chat/central/session", ['consent' => true])->json('session_token');

        $this->postJson("http://{$host}/chat/central/handoff", ['session_token' => $token])
            ->assertOk()->assertJsonPath('status', 'handoff');
        $response = $this->postJson("http://{$host}/chat/central/message", [
            'session_token' => $token,
            'text' => 'Saya ingin melanjutkan dengan petugas.',
        ]);

        $response->assertOk()->assertJsonPath('status', 'handoff')->assertJsonPath('reply', null);
        $this->assertDatabaseHas('central_chat_messages', ['sender' => 'guest']);
    }

    public function test_handoff_otomatis_kembali_ke_ai_setelah_satu_jam(): void
    {
        $host = (string) config('tenancy.central_domains.0');
        $token = (string) $this->postJson("http://{$host}/chat/central/session", ['consent' => true])->json('session_token');
        $this->postJson("http://{$host}/chat/central/handoff", ['session_token' => $token]);

        $conversation = CentralChatConversation::query()->firstOrFail();
        $conversation->forceFill(['handoff_at' => now()->subMinutes(61)])->save();

        $this->postJson("http://{$host}/chat/central/session", ['session_token' => $token])
            ->assertOk()->assertJsonPath('status', 'ai');
        $this->assertDatabaseHas('central_chat_messages', ['sender' => 'system', 'body_redacted' => 'Belum ada petugas yang mengambil alih. Live Chat AI diaktifkan kembali.']);
        $timedOut = $conversation->fresh();
        $this->assertTrue($timedOut->hasPendingFollowUp());
        $this->assertNotNull($timedOut->handoff_at);
    }

    public function test_command_timeout_memulihkan_handoff_tanpa_request_guest_baru(): void
    {
        $conversation = CentralChatConversation::query()->create([
            'session_hash' => hash('sha256', 'scheduled-timeout'),
            'status' => CentralChatConversation::STATUS_HANDOFF,
            'handoff_at' => now()->subMinutes(61),
            'last_activity_at' => now()->subMinutes(61),
            'consented_at' => now()->subMinutes(61),
        ]);

        $this->artisan('platform:chat-handoff-timeout')->assertSuccessful();

        $this->assertSame(CentralChatConversation::STATUS_AI, $conversation->fresh()->status);
        $this->assertDatabaseHas('central_chat_messages', [
            'conversation_id' => $conversation->id,
            'body_redacted' => 'Belum ada petugas yang mengambil alih. Live Chat AI diaktifkan kembali.',
        ]);
    }

    public function test_timeout_tetap_masuk_antrean_follow_up_dan_dapat_diambil_petugas(): void
    {
        $service = app(CentralChatService::class);
        $resolved = $service->resolve(null, null, consent: true);
        $conversation = $resolved['conversation'];
        $conversation->forceFill([
            'status' => CentralChatConversation::STATUS_HANDOFF,
            'handoff_at' => now()->subMinutes(61),
            'meta' => ['origin' => 'uji-follow-up'],
        ])->save();

        $service->resolve($resolved['sessionToken']);
        $timedOut = $conversation->fresh();

        $this->assertTrue($timedOut->hasPendingFollowUp());
        $this->assertSame($conversation->id, \App\Filament\Resources\CentralChatConversations\CentralChatConversationResource::getEloquentQuery()->firstOrFail()->id);

        $snapshot = app(\App\Services\PlatformOperationsSnapshot::class)->capture();
        $this->assertTrue($snapshot['chat']['available']);
        $this->assertSame(1, $snapshot['chat']['handoff_count']);

        $agent = User::withoutGlobalScopes()->create([
            'name' => 'Petugas Follow-up',
            'email' => 'petugas-follow-up@pesantren.test',
            'password' => 'kata-sandi-uji',
        ]);
        $reply = $service->agentReply($timedOut, 'Kami akan menindaklanjuti pertanyaan Anda.', $agent);
        $claimed = $timedOut->fresh();

        $this->assertSame(CentralChatConversation::STATUS_HANDOFF, $claimed->status);
        $this->assertSame($agent->id, $claimed->assigned_to_user_id);
        $this->assertFalse($claimed->hasPendingFollowUp());
        $this->assertSame('uji-follow-up', data_get($claimed->meta, 'origin'));
        $this->assertSame(CentralChatMessage::SENDER_AGENT, $reply->sender);
    }

    public function test_handoff_yang_sudah_diambil_tidak_diaktifkan_kembali_oleh_timeout(): void
    {
        $service = app(CentralChatService::class);
        $resolved = $service->resolve(null, null, consent: true);
        $conversation = $resolved['conversation'];
        $agent = User::withoutGlobalScopes()->create([
            'name' => 'Petugas Chat Timeout',
            'email' => 'petugas-chat-timeout@pesantren.test',
            'password' => 'kata-sandi-uji',
        ]);

        $conversation->forceFill([
            'status' => CentralChatConversation::STATUS_HANDOFF,
            'assigned_to_user_id' => $agent->id,
            'handoff_at' => now()->subMinutes(61),
        ])->save();

        $service->resolve($resolved['sessionToken']);
        $fresh = $conversation->fresh();

        $this->assertSame(CentralChatConversation::STATUS_HANDOFF, $fresh->status);
        $this->assertSame($agent->id, $fresh->assigned_to_user_id);
        $this->assertDatabaseMissing('central_chat_messages', [
            'conversation_id' => $conversation->id,
            'meta->kind' => 'handoff_timeout',
        ]);
    }

    public function test_chat_pusat_menolak_host_tenant(): void
    {
        $this->postJson('http://tenant-chat-boundary.localhost/chat/central/session')->assertNotFound();
    }

    public function test_akun_tenant_tidak_dapat_membuka_resource_inbox_chat_pusat(): void
    {
        $tenant = $this->createTestTenant(
            'central-chat-resource-boundary',
            'Pesantren Chat Boundary',
            'central-chat-resource-boundary.localhost',
        );
        $tenantUser = User::withoutGlobalScopes()->create([
            'name' => 'Staf Tenant Chat',
            'email' => 'staf-chat-boundary@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => $tenant->id,
        ]);

        $this->actingAs($tenantUser);

        $resource = \App\Filament\Resources\CentralChatConversations\CentralChatConversationResource::class;
        $this->assertFalse($resource::canAccess());
        $this->assertFalse($resource::shouldRegisterNavigation());
    }

    public function test_session_guest_dapat_ditautkan_ke_akun_setelah_login(): void
    {
        $host = (string) config('tenancy.central_domains.0');
        $token = (string) $this->postJson("http://{$host}/chat/central/session", ['consent' => true])->json('session_token');
        $user = User::withoutGlobalScopes()->create([
            'name' => 'Pendaftar Chat',
            'email' => 'pendaftar-chat@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);

        $this->actingAs($user)->postJson("http://{$host}/chat/central/session", ['session_token' => $token])
            ->assertOk();
        $this->assertDatabaseHas('central_chat_conversations', [
            'user_id' => $user->id,
        ]);
    }

    public function test_petugas_dapat_mengambil_antrean_membalas_dan_menandai_pesan_guest(): void
    {
        $host = (string) config('tenancy.central_domains.0');
        $token = (string) $this->postJson("http://{$host}/chat/central/session", ['consent' => true])->json('session_token');
        $this->postJson("http://{$host}/chat/central/message", [
            'session_token' => $token,
            'text' => 'Saya perlu bantuan di foo@example.com.',
        ]);
        $this->postJson("http://{$host}/chat/central/handoff", ['session_token' => $token])->assertOk();

        $conversation = CentralChatConversation::query()->firstOrFail();
        $operator = User::withoutGlobalScopes()->create([
            'name' => 'Operator Pusat',
            'email' => 'operator-chat@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);

        $service = app(CentralChatService::class);
        $service->claim($conversation, $operator);
        $reply = $service->agentReply($conversation->fresh(), 'Baik, kami hubungi foo@example.com.', $operator);

        $this->assertSame(CentralChatMessage::SENDER_AGENT, $reply->sender);
        $this->assertSame('Baik, kami hubungi [PII:EMAIL:1].', $reply->body_redacted);
        $this->assertDatabaseHas('central_chat_conversations', [
            'assigned_to_user_id' => $operator->id,
            'status' => CentralChatConversation::STATUS_HANDOFF,
        ]);
        $this->assertNotNull(CentralChatMessage::query()
            ->where('sender', CentralChatMessage::SENDER_GUEST)
            ->firstOrFail()
            ->read_at);
        $this->assertDatabaseMissing('central_chat_messages', [
            'body_redacted' => 'Baik, kami hubungi foo@example.com.',
        ]);
    }

    public function test_petugas_tidak_dapat_membalas_conversation_yang_ditugaskan_ke_petugas_lain(): void
    {
        $host = (string) config('tenancy.central_domains.0');
        $token = (string) $this->postJson("http://{$host}/chat/central/session", ['consent' => true])->json('session_token');
        $this->postJson("http://{$host}/chat/central/handoff", ['session_token' => $token]);

        $conversation = CentralChatConversation::query()->firstOrFail();
        $first = User::withoutGlobalScopes()->create([
            'name' => 'Operator Satu',
            'email' => 'operator-satu@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        $second = User::withoutGlobalScopes()->create([
            'name' => 'Operator Dua',
            'email' => 'operator-dua@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);

        $service = app(CentralChatService::class);
        $service->claim($conversation, $first);

        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        $service->agentReply($conversation->fresh(), 'Balasan tidak boleh terkirim.', $second);
    }

    public function test_petugas_yang_mengambil_alih_dapat_mengembalikan_chat_ke_ai(): void
    {
        $host = (string) config('tenancy.central_domains.0');
        $token = (string) $this->postJson("http://{$host}/chat/central/session", ['consent' => true])->json('session_token');
        $this->postJson("http://{$host}/chat/central/handoff", ['session_token' => $token])->assertOk();

        $conversation = CentralChatConversation::query()->firstOrFail();
        $operator = User::withoutGlobalScopes()->create([
            'name' => 'Operator Kembali AI',
            'email' => 'operator-kembali-ai@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);

        $service = app(CentralChatService::class);
        $service->claim($conversation, $operator);
        $returned = $service->returnToAi($conversation->fresh(), $operator);

        $this->assertSame(CentralChatConversation::STATUS_AI, $returned->status);
        $this->assertNull($returned->assigned_to_user_id);
        $this->assertNull($returned->handoff_at);
        $this->assertDatabaseHas('central_chat_messages', [
            'conversation_id' => $conversation->id,
            'sender' => CentralChatMessage::SENDER_SYSTEM,
            'body_redacted' => 'Percakapan dikembalikan ke Live Chat AI.',
        ]);
    }

    public function test_petugas_lain_tidak_dapat_mengembalikan_chat_ke_ai(): void
    {
        $host = (string) config('tenancy.central_domains.0');
        $token = (string) $this->postJson("http://{$host}/chat/central/session", ['consent' => true])->json('session_token');
        $this->postJson("http://{$host}/chat/central/handoff", ['session_token' => $token])->assertOk();

        $conversation = CentralChatConversation::query()->firstOrFail();
        $owner = User::withoutGlobalScopes()->create([
            'name' => 'Operator Pemilik Chat',
            'email' => 'operator-pemilik-chat@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        $other = User::withoutGlobalScopes()->create([
            'name' => 'Operator Bukan Pemilik',
            'email' => 'operator-bukan-pemilik@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);

        $service = app(CentralChatService::class);
        $service->claim($conversation, $owner);

        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        $service->returnToAi($conversation->fresh(), $other);
    }
}
