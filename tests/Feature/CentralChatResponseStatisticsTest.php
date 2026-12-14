<?php

namespace Tests\Feature;

use App\Filament\Pages\PlatformChatResponseStatistics;
use App\Models\User;
use App\Services\CentralChatResponseStatistics;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\AI\Models\CentralChatConversation;
use Modules\AI\Models\CentralChatMessage;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class CentralChatResponseStatisticsTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        Config::set('ai.central_chat.enabled', true);
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'central_chat_conversations', 'central_chat_messages',
            'roles', 'model_has_roles',
        ]);
        if (! Schema::connection('pgsql')->hasColumn('central_chat_conversations', 'assigned_to_user_id')) {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }
        $this->truncatePpdbTables([
            'central_chat_messages', 'central_chat_conversations', 'model_has_roles', 'roles',
            'domains', 'tenants', 'users',
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    }

    public function test_statistik_bulanan_memisahkan_chat_terjawab_belum_terjawab_dan_per_admin(): void
    {
        $operatorA = $this->makeUser('operator-a@example.test', 'Operator A');
        $operatorB = $this->makeUser('operator-b@example.test', 'Operator B');

        $within = $this->makeConversation(CarbonImmutable::create(2026, 12, 8, 9, 0, 0, 'Asia/Jakarta'), $operatorA->id);
        $this->makeMessage($within, CentralChatMessage::SENDER_GUEST, CarbonImmutable::create(2026, 12, 8, 9, 0, 0, 'Asia/Jakarta'));
        $this->makeMessage($within, CentralChatMessage::SENDER_AGENT, CarbonImmutable::create(2026, 12, 8, 9, 10, 0, 'Asia/Jakarta'), ['user_id' => $operatorA->id]);

        $late = $this->makeConversation(CarbonImmutable::create(2026, 12, 8, 10, 0, 0, 'Asia/Jakarta'), $operatorB->id);
        $this->makeMessage($late, CentralChatMessage::SENDER_GUEST, CarbonImmutable::create(2026, 12, 8, 10, 0, 0, 'Asia/Jakarta'));
        $this->makeMessage($late, CentralChatMessage::SENDER_AGENT, CarbonImmutable::create(2026, 12, 8, 10, 30, 0, 'Asia/Jakarta'), ['user_id' => $operatorB->id]);

        $unanswered = $this->makeConversation(CarbonImmutable::create(2026, 12, 8, 11, 0, 0, 'Asia/Jakarta'), $operatorA->id);
        $this->makeMessage($unanswered, CentralChatMessage::SENDER_GUEST, CarbonImmutable::create(2026, 12, 8, 11, 0, 0, 'Asia/Jakarta'));

        $previousMonth = $this->makeConversation(CarbonImmutable::create(2026, 11, 30, 11, 0, 0, 'Asia/Jakarta'), $operatorA->id);
        $this->makeMessage($previousMonth, CentralChatMessage::SENDER_GUEST, CarbonImmutable::create(2026, 11, 30, 11, 0, 0, 'Asia/Jakarta'));
        $this->makeMessage($previousMonth, CentralChatMessage::SENDER_AGENT, CarbonImmutable::create(2026, 11, 30, 11, 5, 0, 'Asia/Jakarta'), ['user_id' => $operatorA->id]);

        $report = app(CentralChatResponseStatistics::class)->forMonth('2026-12');

        $this->assertSame('2026-12', $report['month']);
        $this->assertSame('Asia/Jakarta', $report['timezone']);
        $this->assertSame(3, $report['totals']['incoming_chats']);
        $this->assertSame(2, $report['totals']['responded_chats']);
        $this->assertSame(1, $report['totals']['unanswered_chats']);
        $this->assertSame(1, $report['totals']['within_sla_chats']);
        $this->assertSame(50.0, $report['totals']['sla_rate_percent']);
        $this->assertSame(1200, $report['totals']['average_response_seconds']);

        $this->assertCount(2, $report['by_agent']);
        $this->assertSame('Operator A', $report['by_agent'][0]['agent_name']);
        $this->assertSame(1, $report['by_agent'][0]['responded_chats']);
        $this->assertSame('Operator B', $report['by_agent'][1]['agent_name']);
        $this->assertSame(1, $report['by_agent'][1]['responded_chats']);

        $this->assertCount(31, $report['daily']);
        $this->assertSame('2026-12-08', $report['daily'][7]['date']);
        $this->assertSame(3, $report['daily'][7]['incoming_chats']);
        $this->assertSame(2, $report['daily'][7]['responded_chats']);
        $this->assertSame(1, $report['daily'][7]['unanswered_chats']);
        $this->assertSame(0, $report['daily'][0]['incoming_chats']);
        $this->assertNull($report['daily'][0]['sla_rate_percent']);
    }

    public function test_sla_menghitung_jam_layanan_saat_melewati_akhir_pekan(): void
    {
        $operator = $this->makeUser('operator-c@example.test', 'Operator C');

        $within = $this->makeConversation(CarbonImmutable::create(2026, 12, 11, 16, 55, 0, 'Asia/Jakarta'), $operator->id);
        $this->makeMessage($within, CentralChatMessage::SENDER_GUEST, CarbonImmutable::create(2026, 12, 11, 16, 55, 0, 'Asia/Jakarta'));
        $this->makeMessage($within, CentralChatMessage::SENDER_AGENT, CarbonImmutable::create(2026, 12, 14, 8, 10, 0, 'Asia/Jakarta'), ['user_id' => $operator->id]);

        $late = $this->makeConversation(CarbonImmutable::create(2026, 12, 11, 16, 55, 0, 'Asia/Jakarta'), $operator->id);
        $this->makeMessage($late, CentralChatMessage::SENDER_GUEST, CarbonImmutable::create(2026, 12, 11, 16, 55, 0, 'Asia/Jakarta'));
        $this->makeMessage($late, CentralChatMessage::SENDER_AGENT, CarbonImmutable::create(2026, 12, 14, 8, 11, 0, 'Asia/Jakarta'), ['user_id' => $operator->id]);

        $report = app(CentralChatResponseStatistics::class)->forMonth('2026-12');

        $this->assertSame(2, $report['totals']['responded_chats']);
        $this->assertSame(1, $report['totals']['within_sla_chats']);
        $this->assertSame(50.0, $report['totals']['sla_rate_percent']);
    }

    public function test_halaman_dan_ekspor_statistik_menolak_tenant_dan_mengizinkan_platform(): void
    {
        $platform = $this->makeUser('stats-platform@example.test', 'Platform');
        $platform->assignRole('super_admin');
        $tenant = $this->createTestTenant('stats-tenant', 'Tenant Statistik');
        $tenantAdmin = $this->makeUser('stats-tenant@example.test', 'Tenant', $tenant->id);
        $panel = Filament::getPanel('admin');
        Filament::setCurrentPanel($panel);

        $this->actingAs($platform);
        $this->assertTrue(PlatformChatResponseStatistics::canAccess());
        $this->assertStringContainsString(
            'statistik-respons-cs-2026-12.csv',
            (string) (new PlatformChatResponseStatistics)->exportCsv()->headers->get('Content-Disposition'),
        );

        $this->actingAs($tenantAdmin);
        $this->assertFalse(PlatformChatResponseStatistics::canAccess());
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        (new PlatformChatResponseStatistics)->exportPdf();
    }

    public function test_halaman_menampilkan_kedua_grafik_dan_tabel_harian_aksesibel(): void
    {
        $platform = $this->makeUser('stats-chart-platform@example.test', 'Platform Chart');
        $platform->assignRole('super_admin');
        $operator = $this->makeUser('stats-chart-operator@example.test', 'Operator Chart');
        $conversation = $this->makeConversation(CarbonImmutable::create(2026, 12, 8, 9, 0, 0, 'Asia/Jakarta'), $operator->id);
        $this->makeMessage($conversation, CentralChatMessage::SENDER_GUEST, CarbonImmutable::create(2026, 12, 8, 9, 0, 0, 'Asia/Jakarta'));
        $this->makeMessage($conversation, CentralChatMessage::SENDER_AGENT, CarbonImmutable::create(2026, 12, 8, 9, 5, 0, 'Asia/Jakarta'), ['user_id' => $operator->id]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs($platform);

        Livewire::test(PlatformChatResponseStatistics::class)
            ->assertSee('Tren respons harian')
            ->assertSee('Perbandingan kinerja Admin CS')
            ->assertSee('Tabel ini menjadi ringkasan aksesibel')
            ->assertSee('daily-chart-title')
            ->assertSee('agent-chart-title');
    }

    public function test_halaman_statistik_menampilkan_kondisi_kosong_per_admin(): void
    {
        $platform = $this->makeUser('stats-empty-platform@example.test', 'Platform Empty');
        $platform->assignRole('super_admin');
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs($platform);

        Livewire::test(PlatformChatResponseStatistics::class)
            ->assertSee('Tren respons harian')
            ->assertSee('Belum ada data per Admin Customer Service pada bulan ini.')
            ->assertSee('Tabel ini menjadi ringkasan aksesibel');
    }

    public function test_workspace_theme_1_statistik_merender_laporan_bulanan_dan_menolak_tenant(): void
    {
        $platform = $this->makeUser('stats-workspace-platform@example.test', 'Platform Workspace');
        $platform->assignRole('super_admin');
        $tenant = $this->createTestTenant('stats-workspace-tenant', 'Tenant Workspace Statistik');
        $tenantAdmin = $this->makeUser('stats-workspace-tenant@example.test', 'Tenant Workspace', $tenant->id);

        $this->actingAs($platform)->get('/platform/statistik-respons-cs?month=2026-12')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/ChatResponseStatistics')
                ->where('month', '2026-12')
                ->where('report.period_label', 'Desember 2026')
                ->where('report.sla_minutes', CentralChatResponseStatistics::SLA_MINUTES));

        $this->actingAs($platform)->get('/platform/statistik-respons-cs/export.csv?month=2026-12')
            ->assertDownload('statistik-respons-cs-2026-12.csv');

        $this->actingAs($tenantAdmin)->get('/platform/statistik-respons-cs')->assertForbidden();
    }

    private function makeUser(string $email, string $name, ?string $tenantId = null): User
    {
        return User::withoutGlobalScopes()->forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => 'kata-sandi-uji',
            'tenant_id' => $tenantId,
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
        $createdAt = $createdAt->setTimezone((string) config('app.timezone', 'UTC'));

        return CentralChatMessage::query()->forceCreate([
            'conversation_id' => $conversation->id,
            'sender' => $sender,
            'body_redacted' => 'Pesan uji',
            'meta' => $meta,
            'created_at' => $createdAt,
        ]);
    }
}
