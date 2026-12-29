<?php

namespace Tests\Feature;

use App\Filament\Pages\LogGangguan;
use App\Filament\Pages\PlatformAi;
use App\Filament\Pages\PlatformDomainWebsite;
use App\Filament\Pages\PlatformServer;
use App\Filament\Pages\SupportDesk;
use App\Filament\Platform\Pages\PlatformDashboard;
use App\Filament\Resources\CentralChatConversations\CentralChatConversationResource;
use App\Filament\Resources\PlatformAnnouncements\PlatformAnnouncementResource;
use App\Filament\Resources\PlatformInstitutionLeads\PlatformInstitutionLeadResource;
use App\Filament\Resources\PlatformMaintenanceWindows\PlatformMaintenanceWindowResource;
use App\Filament\Resources\PlatformVisitSchedules\PlatformVisitScheduleResource;
use App\Filament\Widgets\PlatformOverview;
use App\Jobs\RecordPlatformWorkerHeartbeat;
use App\Models\PlatformMaintenanceWindow;
use App\Models\PlatformRuntimeHeartbeat;
use App\Models\PlatformSupportAttachment;
use App\Models\PlatformSupportTicket;
use App\Models\PlatformVisitSchedule;
use App\Models\User;
use App\Services\PlatformOperationsSnapshot;
use Filament\Facades\Filament;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\AI\Models\CentralChatConversation;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformOperationsConsoleTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions', 'model_has_roles',
            'platform_support_tickets', 'platform_support_ticket_status_changes', 'platform_support_replies', 'platform_support_attachments', 'platform_announcements',
            'platform_announcement_reads', 'failed_jobs', 'jobs',
            'platform_runtime_heartbeats',
            'platform_metric_samples',
            'platform_maintenance_windows',
            'platform_visit_schedules', 'platform_visit_reports',
            'central_chat_messages', 'central_chat_conversations',
        ]);
        $this->truncatePpdbTables([
            'platform_support_ticket_status_changes', 'platform_support_replies', 'platform_support_attachments', 'platform_support_tickets', 'platform_announcement_reads',
            'platform_announcements', 'model_has_roles', 'domains', 'tenants', 'users', 'roles', 'permissions',
            'platform_runtime_heartbeats',
            'platform_metric_samples',
            'platform_maintenance_windows',
            'platform_visit_reports', 'platform_visit_schedules',
            'central_chat_messages', 'central_chat_conversations',
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_superadmin_platform_dapat_dibuat_dengan_sandi_rahasia_dan_konteks_central(): void
    {
        $password = 'Sandi-Uji-Aman-2026!';

        $this->artisan('platform:super-admin', [
            'email' => 'pemilik@pesantren.test',
            '--name' => 'Pemilik Platform',
        ])
            ->expectsQuestion('Kata sandi baru (minimal 12 karakter)', $password)
            ->expectsQuestion('Ulangi kata sandi', $password)
            ->assertSuccessful();

        $user = User::query()->where('email', 'pemilik@pesantren.test')->firstOrFail();
        $this->assertNull($user->tenant_id);
        $this->assertTrue($user->isPlatformSuperAdmin());
        $this->assertTrue(Hash::check($password, $user->getAuthPassword()));
    }

    public function test_platform_access_menolak_superadmin_tenant_dan_akun_pusat_biasa(): void
    {
        $platformAdmin = $this->makeUser('pusat@pesantren.test', null, 'super_admin');
        $tenant = $this->createTestTenant('tenant-operasi', 'Pesantren Uji');
        $tenantAdmin = $this->makeUser('tenant@pesantren.test', $tenant->id, 'super_admin');
        $centralStaff = $this->makeUser('staf@pesantren.test', null, null);
        $operatorPermission = Permission::query()->firstOrCreate(['name' => 'view_dashboard', 'guard_name' => 'web']);
        $operatorRole = Role::query()->firstOrCreate(['name' => 'platform_operator', 'guard_name' => 'web']);
        $operatorRole->syncPermissions([$operatorPermission]);
        $centralOperator = $this->makeUser('operator-pusat@pesantren.test', null, 'platform_operator');
        $panel = Filament::getPanel('admin');

        $this->assertTrue($platformAdmin->canAccessPanel($panel));
        $this->assertFalse($tenantAdmin->canAccessPanel($panel));
        $this->assertFalse($centralStaff->canAccessPanel($panel));
        $this->assertTrue($centralOperator->canAccessPanel($panel));
        $this->actingAs($centralOperator);
        $this->assertFalse(PlatformDashboard::canAccess());
        $this->assertFalse(PlatformOverview::canView());
        $this->assertTrue($platformAdmin->isPlatformSuperAdmin());
        $this->assertFalse($tenantAdmin->isPlatformSuperAdmin());
    }

    public function test_panel_platform_hanya_dapat_dibuka_dari_host_pusat(): void
    {
        $tenant = null;

        try {
            $tenant = $this->createProvisionedTenant(
                'platform-host-boundary',
                'Pesantren Host Boundary',
                'platform-host-boundary.localhost',
            );

            $this->get('http://platform-host-boundary.localhost/platform/login')
                ->assertNotFound();
            $this->getJson('http://platform-host-boundary.localhost/platform/api/dashboard')
                ->assertNotFound();
        } finally {
            if ($tenant !== null) {
                $this->cleanupProvisionedTenantDatabase($tenant->id);
            }
        }
    }

    public function test_dashboard_menampilkan_pemeriksaan_aktual_dan_beban_dukungan(): void
    {
        Queue::fake();
        config([
            'queue.default' => 'redis',
            'queue.connections.redis.driver' => 'redis',
            'queue.connections.redis-ai.driver' => 'redis',
        ]);
        $admin = $this->makeUser('operator@pesantren.test', null, 'super_admin');
        $tenant = $this->createTestTenant('tenant-bantuan', 'Pesantren Bantuan');
        PlatformSupportTicket::query()->create([
            'ticket_number' => 'PO-TEST-001',
            'tenant_id' => $tenant->id,
            'created_by_user_id' => $admin->id,
            'category' => 'teknis',
            'impact' => 'banyak_pengguna',
            'priority' => 'urgent',
            'subject' => 'Website tidak dapat dibuka',
            'description' => 'Pemeriksaan tenant uji.',
            'status' => 'open',
        ]);

        $response = $this->actingAs($admin)->get('/platform')->assertOk();
        $api = $this->getJson('/platform/api/dashboard')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.snapshot.support.open', 1)
            ->assertJsonPath('data.snapshot.support.urgent', 1)
            ->assertJsonMissingPath('data.snapshot.metric_history')
            ->assertJsonMissingPath('data.operator.email')
            ->assertJsonStructure(['data' => [
                'groups', 'navigation', 'operator',
                'snapshot' => ['checks', 'tenants_table', 'summary' => ['total_tenants', 'active_tenants', 'measured_at']],
            ]]);
        $this->assertTrue($api->headers->hasCacheControlDirective('no-store'));
        $this->assertContains($tenant->id, array_column($api->json('data.snapshot.tenants_table'), 'id'));

        if (is_file(base_path('frontend/central/out/platform/index.html'))) {
            $response->assertSee('/_next/static/', false)->assertDontSee('Pesantren Bantuan');

            return;
        }

        $response->assertInertia(fn ($page) => $page
            ->component('Platform/Dashboard')
            ->where('snapshot.support.open', 1)
            ->where('snapshot.support.urgent', 1)
            ->where('snapshot.tenants_table', function ($rows) use ($tenant): bool {
                return collect($rows)->contains(fn (array $row): bool => ($row['id'] ?? null) === $tenant->id
                    && ($row['name'] ?? null) === 'Pesantren Bantuan');
            })
            ->has('snapshot.checks')
            ->has('navigation'));
    }

    public function test_request_pendampingan_menunggu_dihubungi_muncul_sebagai_kendala_tanpa_menjadi_kunjungan_terdekat(): void
    {
        $admin = $this->makeUser('pendampingan-dashboard@pesantren.test', null, 'super_admin');
        $tenant = $this->createTestTenant('tenant-pendampingan-menunggu', 'Pesantren Menunggu Pendampingan');

        PlatformVisitSchedule::query()->create([
            'tenant_id' => $tenant->id,
            'type' => 'technical',
            'scheduled_at' => null,
            'status' => 'waiting_contact',
            'created_by_user_id' => $admin->id,
            'needs' => ['description' => 'Mohon dihubungi untuk pendampingan teknis.'],
            'superadmin_contact' => ['name' => 'Admin Uji', 'whatsapp' => '0800000000'],
            'location' => 'Alamat uji',
        ]);

        $row = collect(app(PlatformOperationsSnapshot::class)->capture()['tenants_table'])
            ->firstWhere('id', $tenant->id);

        $this->assertNotNull($row);
        $this->assertSame('medium', $row['highest_impact']);
        $this->assertSame('mentoring', data_get($row, 'issues.0.category'));
        $this->assertStringContainsString('menunggu koordinasi', (string) data_get($row, 'issues.0.label'));
        $this->assertNull($row['next_visit']);
    }

    public function test_dashboard_meringkas_status_tenant_dengan_satu_query(): void
    {
        $this->createTestTenant('tenant-ringkas-a', 'Pesantren Aktif');
        $inactiveTenant = $this->createTestTenant('tenant-ringkas-b', 'Pesantren Nonaktif');
        $inactiveTenant->update(['is_active' => false]);

        $tenantAggregateQueries = [];
        DB::listen(function (QueryExecuted $query) use (&$tenantAggregateQueries): void {
            $sql = strtolower($query->sql);
            if (str_contains($sql, 'count(*)') && str_contains($sql, 'from "tenants"')) {
                $tenantAggregateQueries[] = $query->sql;
            }
        });

        $snapshot = app(PlatformOperationsSnapshot::class)->capture();

        $this->assertSame(2, $snapshot['tenants']['total']);
        $this->assertSame(1, $snapshot['tenants']['enabled']);
        $this->assertSame(1, $snapshot['tenants']['disabled']);
        $this->assertCount(1, $tenantAggregateQueries, 'Dashboard seharusnya merangkum total tenant dengan satu query agregat.');
    }

    public function test_tabel_kondisi_mitra_mengurutkan_dampak_sebelum_nama(): void
    {
        $admin = $this->makeUser('tenant-order@pesantren.test', null, 'super_admin');
        $criticalTenant = $this->createTestTenant('tenant-order-critical', 'Z Pesantren Kritis');
        $highTenant = $this->createTestTenant('tenant-order-high', 'A Pesantren Tinggi');
        $healthyTenant = $this->createTestTenant('tenant-order-healthy', 'B Pesantren Sehat');

        PlatformSupportTicket::query()->create([
            'ticket_number' => 'PO-ORDER-CRITICAL',
            'tenant_id' => $criticalTenant->id,
            'created_by_user_id' => $admin->id,
            'category' => 'teknis',
            'subject' => 'Gangguan kritis',
            'description' => 'Uji urutan dampak pada dashboard.',
            'status' => 'open',
            'priority' => 'urgent',
        ]);
        PlatformSupportTicket::query()->create([
            'ticket_number' => 'PO-ORDER-HIGH',
            'tenant_id' => $highTenant->id,
            'created_by_user_id' => $admin->id,
            'category' => 'teknis',
            'subject' => 'Gangguan tinggi',
            'description' => 'Uji urutan dampak pada dashboard.',
            'status' => 'open',
            'priority' => 'high',
        ]);

        $snapshot = app(PlatformOperationsSnapshot::class)->capture();
        $tenantRows = collect($snapshot['tenants_table']);

        $this->assertSame(
            ['Z Pesantren Kritis', 'A Pesantren Tinggi', 'B Pesantren Sehat'],
            $tenantRows->pluck('name')->values()->all(),
        );
        $this->assertSame(['critical', 'high', 'none'], $tenantRows->pluck('highest_impact')->values()->all());
        $this->assertSame($healthyTenant->id, $tenantRows->last()['id']);
    }

    public function test_tabel_kondisi_mitra_menyediakan_label_pengguna_dan_domain(): void
    {
        $tenant = $this->createTestTenant('tenant-labels', 'Lembaga Label', 'labels.pesantren.test');
        $tenant->update(['status' => 'registered']);

        $row = collect(app(PlatformOperationsSnapshot::class)->capture()['tenants_table'])
            ->firstWhere('id', $tenant->id);

        $this->assertSame('Terdaftar', $row['status_label']);
        $this->assertSame('labels.pesantren.test', $row['primary_domain']);
        $this->assertSame('labels.pesantren.test', $row['domains']);
    }

    public function test_dashboard_menampilkan_jadwal_pemeliharaan_yang_sudah_diumumkan(): void
    {
        $admin = $this->makeUser('maintenance-dashboard@pesantren.test', null, 'super_admin');
        $tenant = $this->createTestTenant('tenant-maintenance-dashboard', 'Pesantren Jadwal');
        PlatformMaintenanceWindow::query()->create([
            'service_key' => 'platform-web',
            'service_label' => 'Website pusat',
            'target_scope' => PlatformMaintenanceWindow::TARGET_TENANT,
            'tenant_id' => $tenant->id,
            'title' => 'Pemeliharaan khusus Pesantren Jadwal',
            'description' => 'Pemeliharaan terjadwal untuk verifikasi dashboard.',
            'status' => PlatformMaintenanceWindow::STATUS_SCHEDULED,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'announced_at' => now(),
            'created_by_user_id' => $admin->id,
        ]);

        $snapshot = app(PlatformOperationsSnapshot::class)->capture();

        $this->assertCount(1, $snapshot['maintenance_windows']);
        $this->assertSame('Pesantren Jadwal', $snapshot['maintenance_windows'][0]['tenant_name']);
        $this->assertSame(PlatformMaintenanceWindow::STATUS_SCHEDULED, $snapshot['maintenance_windows'][0]['status']);

        $this->actingAs($admin);
        Livewire::test(PlatformOverview::class)
            ->assertSee('Pengingat pemeliharaan')
            ->assertSee('Pemeliharaan khusus Pesantren Jadwal')
            ->assertSee('Pesantren Jadwal')
            ->assertSeeHtml('href="'.PlatformMaintenanceWindowResource::getUrl('index').'"');
    }

    public function test_dashboard_menampilkan_antrean_live_chat_terukur(): void
    {
        $admin = $this->makeUser('chat-dashboard@pesantren.test', null, 'super_admin');
        $oldest = CentralChatConversation::query()->create([
            'session_hash' => hash('sha256', 'dashboard-chat-oldest'),
            'status' => CentralChatConversation::STATUS_HANDOFF,
            'handoff_at' => now()->subMinutes(35),
            'last_activity_at' => now()->subMinutes(2),
            'consented_at' => now()->subHour(),
        ]);
        CentralChatConversation::query()->create([
            'session_hash' => hash('sha256', 'dashboard-chat-newer'),
            'status' => CentralChatConversation::STATUS_HANDOFF,
            'handoff_at' => now()->subMinutes(8),
            'last_activity_at' => now()->subMinutes(1),
            'consented_at' => now()->subMinutes(10),
        ]);
        CentralChatConversation::query()->create([
            'session_hash' => hash('sha256', 'dashboard-chat-ai'),
            'status' => CentralChatConversation::STATUS_AI,
            'last_activity_at' => now(),
            'consented_at' => now(),
        ]);

        $snapshot = app(PlatformOperationsSnapshot::class)->capture();

        $this->assertTrue($snapshot['chat']['available']);
        $this->assertSame(2, $snapshot['chat']['handoff_count']);
        $this->assertSame($oldest->handoff_at->timestamp, $snapshot['chat']['oldest_handoff_at']->timestamp);
        $this->assertGreaterThanOrEqual(35 * 60, $snapshot['chat']['oldest_wait_seconds']);
        $this->assertLessThan(36 * 60, $snapshot['chat']['oldest_wait_seconds']);

        $this->actingAs($admin);
        Livewire::test(PlatformOverview::class)
            ->assertSee('Antrean Live Chat')
            ->assertSee('2')
            ->assertSee('Menunggu sejak')
            ->assertSee('durasi antrean')
            ->assertSeeHtml('href="'.CentralChatConversationResource::getUrl('index').'"');
    }

    public function test_dashboard_menampilkan_agenda_pekan_dan_bulan_dari_jadwal_pusat(): void
    {
        $admin = $this->makeUser('calendar-dashboard@pesantren.test', null, 'super_admin');
        $tenant = $this->createTestTenant('tenant-calendar-dashboard', 'Pesantren Agenda');
        PlatformVisitSchedule::query()->create([
            'tenant_id' => $tenant->id,
            'type' => 'technical',
            'scheduled_at' => now()->startOfMonth()->addDays(10)->setTime(10, 0),
            'status' => 'scheduled',
            'officer_user_id' => $admin->id,
            'superadmin_contact' => [
                'name' => 'Ustaz Penghubung',
                'whatsapp' => '628123456789',
                'email' => 'kontak@agenda.test',
            ],
            'location' => 'Jl. Pendidikan No. 1, Bandung',
            'created_by_user_id' => $admin->id,
        ]);

        $snapshot = app(PlatformOperationsSnapshot::class)->capture();

        $this->assertCount(1, $snapshot['calendar_visits']);
        $this->assertSame('Pesantren Agenda', $snapshot['calendar_visits'][0]['tenant_name']);
        $this->assertSame('technical', $snapshot['calendar_visits'][0]['type']);
        $this->assertSame('Ustaz Penghubung', $snapshot['calendar_visits'][0]['contact']['name']);
        $this->assertSame('Jl. Pendidikan No. 1, Bandung', $snapshot['calendar_visits'][0]['location']);
        $this->assertStringContainsString('google.com/maps/search/', $snapshot['calendar_visits'][0]['maps_url']);
        $this->assertGreaterThanOrEqual(4, count($snapshot['calendar_weeks']));
        $this->assertLessThanOrEqual(6, count($snapshot['calendar_weeks']));
        $calendarDay = collect($snapshot['calendar_weeks'])->flatten(1)->firstWhere('date', now()->startOfMonth()->addDays(10)->toDateString());
        $this->assertNotNull($calendarDay);
        $this->assertCount(1, $calendarDay['visits']);
        $this->assertSame('Pesantren Agenda', $calendarDay['visits'][0]['tenant_name']);

        $this->actingAs($admin);
        Livewire::test(PlatformOverview::class)
            ->assertSee('Agenda kunjungan')
            ->assertSee('Pekan')
            ->assertSee('Bulan')
            ->assertSee('Pesantren Agenda')
            ->assertSee('Terjadwal')
            ->assertSee('Buka detail kunjungan Pesantren Agenda')
            ->assertSee('Detail kunjungan')
            ->assertSee('Bulan sebelumnya')
            ->assertSee('Bulan berikutnya');
    }

    public function test_agenda_menyimpan_jadwal_selesai_dan_dibatalkan_dalam_bulan_terpilih(): void
    {
        $tenant = $this->createTestTenant('tenant-calendar-history', 'Pesantren Riwayat Agenda');
        $monthStart = now()->startOfMonth();

        PlatformVisitSchedule::query()->create([
            'tenant_id' => $tenant->id,
            'type' => 'technical',
            'scheduled_at' => $monthStart->copy()->addDay()->setTime(9, 0),
            'status' => 'cancelled',
            'location' => 'Lokasi dibatalkan',
            'created_by_user_id' => $this->makeUser('calendar-history@pesantren.test', null, 'super_admin')->id,
        ]);
        PlatformVisitSchedule::query()->create([
            'tenant_id' => $tenant->id,
            'type' => 'workshop',
            'scheduled_at' => $monthStart->copy()->addDays(2)->setTime(9, 0),
            'status' => 'completed',
            'location' => 'Lokasi selesai',
            'created_by_user_id' => User::query()->where('email', 'calendar-history@pesantren.test')->value('id'),
        ]);

        $snapshot = app(PlatformOperationsSnapshot::class)->capture($monthStart);

        $this->assertCount(2, $snapshot['calendar_visits']);
        $this->assertSame(['Dibatalkan', 'Selesai'], collect($snapshot['calendar_visits'])->pluck('status_label')->all());
    }

    public function test_dashboard_dapat_menavigasi_agenda_ke_bulan_berikutnya(): void
    {
        $admin = $this->makeUser('calendar-navigation@pesantren.test', null, 'super_admin');
        $currentTenant = $this->createTestTenant('tenant-calendar-current', 'Pesantren Bulan Ini');
        $nextTenant = $this->createTestTenant('tenant-calendar-next', 'Pesantren Bulan Berikutnya');
        PlatformVisitSchedule::query()->create([
            'tenant_id' => $currentTenant->id,
            'type' => 'technical',
            'scheduled_at' => now()->startOfMonth()->addDay()->setTime(10, 0),
            'status' => 'scheduled',
            'created_by_user_id' => $admin->id,
        ]);
        PlatformVisitSchedule::query()->create([
            'tenant_id' => $nextTenant->id,
            'type' => 'tutoring',
            'scheduled_at' => now()->addMonth()->startOfMonth()->addDay()->setTime(10, 0),
            'status' => 'scheduled',
            'created_by_user_id' => $admin->id,
        ]);

        $this->actingAs($admin);
        Livewire::test(PlatformOverview::class)
            ->assertSee('Pesantren Bulan Ini')
            ->call('nextCalendarMonth')
            ->assertSee('Pesantren Bulan Berikutnya')
            ->assertSee('tutoring')
            ->call('currentCalendarMonth')
            ->assertSee('Pesantren Bulan Ini');
    }

    public function test_operator_dapat_mengubah_status_dan_membalas_kasus_dengan_izin_pusat(): void
    {
        $admin = $this->makeUser('support@pesantren.test', null, 'super_admin');
        $assignee = $this->makeUser('assignee@pesantren.test', null, 'super_admin');
        $tenant = $this->createTestTenant('tenant-support', 'Pesantren Support');
        $ticket = PlatformSupportTicket::query()->create([
            'ticket_number' => 'PO-TEST-002',
            'tenant_id' => $tenant->id,
            'created_by_user_id' => $admin->id,
            'category' => 'akun',
            'subject' => 'Perlu bantuan akun',
            'description' => 'Akun operator perlu diperiksa.',
            'status' => 'open',
            'priority' => 'normal',
        ]);

        $this->actingAs($admin);
        Livewire::test(SupportDesk::class)
            ->set('selectedTicketId', $ticket->id)
            ->set('replyBody', 'Kami sedang memeriksa akses akun Anda.')
            ->call('reply')
            ->set('assignedToUserId', $assignee->id)
            ->set('category', 'website')
            ->set('status', 'waiting')
            ->set('priority', 'high')
            ->call('updateStatus')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('platform_support_replies', [
            'platform_support_ticket_id' => $ticket->id,
            'is_internal' => false,
            'body' => 'Kami sedang memeriksa akses akun Anda.',
        ]);
        $this->assertSame('waiting', $ticket->fresh()->status);
        $this->assertSame('website', $ticket->fresh()->category);
        $this->assertSame('high', $ticket->fresh()->priority);
        $this->assertSame($assignee->id, $ticket->fresh()->assigned_to_user_id);
    }

    public function test_support_desk_memuat_kasus_pertama_beserta_balasan_tanpa_lazy_loading(): void
    {
        $admin = $this->makeUser('support-initial@pesantren.test', null, 'super_admin');
        $tenant = $this->createTestTenant('tenant-support-initial', 'Pesantren Support Awal');
        $ticket = PlatformSupportTicket::query()->create([
            'ticket_number' => 'PO-TEST-INITIAL',
            'tenant_id' => $tenant->id,
            'created_by_user_id' => $admin->id,
            'category' => 'teknis',
            'subject' => 'Kasus pertama pada daftar dukungan',
            'description' => 'Detail kasus pertama untuk memastikan render awal aman.',
            'status' => 'open',
            'priority' => 'normal',
        ]);
        $ticket->replies()->create([
            'author_user_id' => $admin->id,
            'author_name' => $admin->name,
            'is_internal' => false,
            'body' => 'Balasan awal tersedia untuk operator.',
        ]);

        $this->actingAs($admin);
        Livewire::test(SupportDesk::class)
            ->assertSee('PO-TEST-INITIAL')
            ->assertSee('Balasan awal tersedia untuk operator.')
            ->assertHasNoErrors();
    }

    public function test_assignment_kasus_menolak_staf_tenant(): void
    {
        $admin = $this->makeUser('support-assignment@pesantren.test', null, 'super_admin');
        $tenant = $this->createTestTenant('tenant-assignment-gate', 'Pesantren Assignment Gate');
        $tenantStaff = $this->makeUser('tenant-assignment@pesantren.test', $tenant->id, 'super_admin');
        $ticket = PlatformSupportTicket::query()->create([
            'ticket_number' => 'PO-TEST-ASSIGNMENT-GATE',
            'tenant_id' => $tenant->id,
            'created_by_user_id' => $admin->id,
            'category' => 'teknis',
            'subject' => 'Uji batas penanggung jawab',
            'description' => 'Staf tenant tidak boleh menerima assignment platform.',
            'status' => 'open',
            'priority' => 'normal',
        ]);

        $this->actingAs($admin);
        Livewire::test(SupportDesk::class)
            ->set('selectedTicketId', $ticket->id)
            ->set('assignedToUserId', $tenantStaff->id)
            ->call('updateStatus')
            ->assertHasErrors(['assignedToUserId']);

        $this->assertNull($ticket->fresh()->assigned_to_user_id);
        $this->assertSame($tenant->id, $ticket->fresh()->tenant_id);
    }

    public function test_admin_surface_mengharuskan_superadmin_platform(): void
    {
        $platformAdmin = $this->makeUser('owner@pesantren.test', null, 'super_admin');
        $tenant = $this->createTestTenant('tenant-gate', 'Pesantren Gate');
        $tenantAdmin = $this->makeUser('owner@tenant.test', $tenant->id, 'super_admin');

        $this->actingAs($platformAdmin);
        $this->assertTrue(PlatformDashboard::canAccess());
        $this->assertTrue(SupportDesk::canAccess());
        $this->assertTrue(PlatformAnnouncementResource::canAccess());
        $this->assertTrue(PlatformOverview::canView());

        $this->actingAs($tenantAdmin);
        $this->assertFalse(PlatformDashboard::canAccess());
        $this->assertFalse(SupportDesk::canAccess());
        $this->assertFalse(PlatformAnnouncementResource::canAccess());
        $this->assertFalse(PlatformOverview::canView());
    }

    public function test_heartbeat_mencatat_scheduler_dan_mengirim_ping_ke_antrian_worker(): void
    {
        Queue::fake();
        config([
            'queue.default' => 'redis',
            'queue.connections.redis.driver' => 'redis',
            'queue.connections.redis-ai.driver' => 'redis',
        ]);

        $this->artisan('platform:heartbeat')->assertSuccessful();

        $this->assertDatabaseHas('platform_runtime_heartbeats', ['service_key' => 'scheduler']);
        Queue::assertPushed(RecordPlatformWorkerHeartbeat::class, 3);
        Queue::assertPushedOn('broadcast', RecordPlatformWorkerHeartbeat::class);
        Queue::assertPushedOn('ai', RecordPlatformWorkerHeartbeat::class);
    }

    public function test_worker_heartbeat_munculkan_sinyal_terkini_di_dasbor(): void
    {
        Queue::fake();
        config([
            'queue.default' => 'redis',
            'queue.connections.redis.driver' => 'redis',
            'queue.connections.redis-ai.driver' => 'redis',
        ]);
        $admin = $this->makeUser('monitor@pesantren.test', null, 'super_admin');
        PlatformRuntimeHeartbeat::query()->create([
            'service_key' => 'scheduler',
            'last_seen_at' => now(),
            'detail' => 'Penjadwal aktif untuk uji.',
        ]);
        PlatformRuntimeHeartbeat::query()->create([
            'service_key' => 'worker-default',
            'last_seen_at' => now(),
            'detail' => 'Worker umum aktif untuk uji.',
        ]);

        $this->actingAs($admin);
        Livewire::test(PlatformOverview::class)
            ->assertSee('Kondisi operasional')
            ->assertSee('Penjadwal aktif untuk uji.')
            ->assertSee('Worker antrean umum')
            ->assertSee('Worker umum aktif untuk uji.');
    }

    public function test_shortcut_log_gangguan_mengarah_ke_halaman_log_gangguan(): void
    {
        $admin = $this->makeUser('incident-shortcut@pesantren.test', null, 'super_admin');

        $this->actingAs($admin);

        Livewire::test(PlatformOverview::class)
            ->assertSee('Log Gangguan')
            ->assertSeeHtml('href="'.LogGangguan::getUrl().'"');
    }

    public function test_shortcut_server_dan_ai_mengarah_ke_halaman_pusat_yang_semantis(): void
    {
        $admin = $this->makeUser('server-ai-shortcut@pesantren.test', null, 'super_admin');
        $tenant = $this->createTestTenant('server-ai-tenant-boundary', 'Pesantren Boundary Server AI');
        $tenantAdmin = $this->makeUser('server-ai-tenant@pesantren.test', $tenant->id, 'super_admin');

        $this->actingAs($admin);
        $this->assertTrue(PlatformServer::canAccess());
        $this->assertTrue(PlatformAi::canAccess());

        Livewire::test(PlatformOverview::class)
            ->assertSeeHtml('href="'.PlatformServer::getUrl().'"')
            ->assertSeeHtml('href="'.PlatformAi::getUrl().'"');

        Livewire::test(PlatformServer::class)
            ->assertSee('Kondisi layanan dan resource')
            ->assertSee('Kunjungan situs pusat')
            ->assertSee('Kunjungan seluruh situs tenant')
            ->assertSee('Belum ada data');
        Livewire::test(PlatformAi::class)
            ->assertSee('Kesehatan, token, dan gangguan')
            ->assertSee('Live Chat Pusat');

        $this->actingAs($tenantAdmin);
        $this->assertFalse(PlatformServer::canAccess());
        $this->assertFalse(PlatformAi::canAccess());
    }

    public function test_halaman_server_baru_memakai_shell_inertia_tema_satu(): void
    {
        $admin = $this->makeUser('server-inertia@pesantren.test', null, 'super_admin');

        $this->actingAs($admin);

        $this->get('/platform/server')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Platform/Server'));
    }

    public function test_dashboard_inertia_tidak_membuka_snapshot_lintas_mitra_ke_operator_pusat(): void
    {
        $permission = Permission::query()->firstOrCreate(['name' => 'view_dashboard', 'guard_name' => 'web']);
        $role = Role::query()->firstOrCreate(['name' => 'platform-dashboard-operator', 'guard_name' => 'web']);
        $role->syncPermissions([$permission]);
        $operator = $this->makeUser('dashboard-operator@pesantren.test', null, $role->name);

        $this->actingAs($operator)
            ->get('/platform')
            ->assertForbidden();
        $this->getJson('/platform/api/dashboard')->assertForbidden();
    }

    public function test_halaman_ai_baru_memakai_shell_inertia_tema_satu(): void
    {
        $admin = $this->makeUser('ai-inertia@pesantren.test', null, 'super_admin');

        $this->actingAs($admin);

        $this->get('/platform/ai-platform')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/AI')
                ->has('aiHealth')
                ->has('runtimeStatus'));
    }

    public function test_shortcut_domain_mengarah_ke_modul_domain_website(): void
    {
        $admin = $this->makeUser('domain-shortcut@pesantren.test', null, 'super_admin');

        $this->actingAs($admin);

        Livewire::test(PlatformOverview::class)
            ->assertSeeHtml('href="'.PlatformDomainWebsite::getUrl().'"');
    }

    public function test_ringkasan_pekerjaan_mengarah_ke_daftar_dengan_filter_status(): void
    {
        $admin = $this->makeUser('summary-links@pesantren.test', null, 'super_admin');

        $this->actingAs($admin);

        $leadsUrl = PlatformInstitutionLeadResource::getUrl('index', [
            'tableFilters' => ['status' => ['value' => 'new']],
        ]);
        $visitsUrl = PlatformVisitScheduleResource::getUrl('index', [
            'tableFilters' => ['status' => ['value' => 'scheduled']],
        ]);

        Livewire::test(PlatformOverview::class)
            ->assertSeeHtml('href="'.$leadsUrl.'"')
            ->assertSeeHtml('href="'.$visitsUrl.'"');
    }

    public function test_lampiran_tiket_mengikuti_tenant_tiket_dan_menyembunyikan_row_tidak_konsisten(): void
    {
        Storage::fake('platform-private');

        $tenantA = null;
        $tenantB = null;

        $this->cleanupProvisionedTenantDatabase('support-attachment-a');
        $this->cleanupProvisionedTenantDatabase('support-attachment-b');

        try {
            $tenantA = $this->createProvisionedTenant(
                'support-attachment-a',
                'Pesantren Lampiran A',
                'support-attachment-a.localhost',
            );
            $tenantB = $this->createProvisionedTenant(
                'support-attachment-b',
                'Pesantren Lampiran B',
                'support-attachment-b.localhost',
            );

            $ticketB = PlatformSupportTicket::query()->create([
                'ticket_number' => 'SUP-ATT-B',
                'tenant_id' => $tenantB->id,
                'created_by_user_id' => 9002,
                'category' => 'akses',
                'impact' => 'sebagian_terhambat',
                'priority' => 'normal',
                'subject' => 'Lampiran privat B',
                'description' => 'Lampiran untuk pengujian batas tenant.',
                'status' => 'open',
            ]);
            $pathB = 'support/'.$tenantB->id.'/manual-b.pdf';
            Storage::disk('platform-private')->put($pathB, 'dokumen tenant B');
            $attachmentB = PlatformSupportAttachment::query()->create([
                'platform_support_ticket_id' => $ticketB->id,
                'tenant_id' => $tenantB->id,
                'uploaded_by_user_id' => 9002,
                'path' => $pathB,
                'original_name' => 'manual-b.pdf',
                'mime' => 'application/pdf',
                'size' => 17,
                'sha256' => hash('sha256', 'dokumen tenant B'),
            ]);

            $tenantAUser = $this->makeUser('attachment-a@pesantren.test', $tenantA->id, null);
            tenancy()->initialize($tenantA);
            $this->actingAs($tenantAUser);
            try {
                $this->get('http://support-attachment-a.localhost/support/attachments/'.$attachmentB->id)
                    ->assertForbidden();
            } finally {
                tenancy()->end();
            }

            $tenantBUser = $this->makeUser('attachment-b@pesantren.test', $tenantB->id, null);
            tenancy()->initialize($tenantB);
            $this->actingAs($tenantBUser);
            try {
                $this->get('http://support-attachment-b.localhost/support/attachments/'.$attachmentB->id)
                    ->assertOk()
                    ->assertHeader('X-Content-Type-Options', 'nosniff');
            } finally {
                tenancy()->end();
            }

            $ticketA = PlatformSupportTicket::query()->create([
                'ticket_number' => 'SUP-ATT-A',
                'tenant_id' => $tenantA->id,
                'created_by_user_id' => 9001,
                'category' => 'akses',
                'impact' => 'sebagian_terhambat',
                'priority' => 'normal',
                'subject' => 'Row lampiran rusak',
                'description' => 'Metadata lampiran sengaja tidak konsisten.',
                'status' => 'open',
            ]);
            $pathInconsistent = 'support/'.$tenantB->id.'/inconsistent.pdf';
            Storage::disk('platform-private')->put($pathInconsistent, 'row rusak');
            $inconsistent = PlatformSupportAttachment::query()->create([
                'platform_support_ticket_id' => $ticketA->id,
                'tenant_id' => $tenantB->id,
                'uploaded_by_user_id' => 9002,
                'path' => $pathInconsistent,
                'original_name' => 'inconsistent.pdf',
                'mime' => 'application/pdf',
                'size' => 8,
                'sha256' => hash('sha256', 'row rusak'),
            ]);

            $platformAdmin = $this->makeUser('attachment-platform@pesantren.test', null, 'super_admin');
            $this->actingAs($platformAdmin);
            $centralHost = (string) config('tenancy.central_domains.0');
            $this->get('http://'.$centralHost.'/support/attachments/'.$inconsistent->id)
                ->assertNotFound();
        } finally {
            $this->cleanupProvisionedTenantDatabase('support-attachment-a');
            $this->cleanupProvisionedTenantDatabase('support-attachment-b');
        }
    }

    private function makeUser(string $email, ?string $tenantId, ?string $role): User
    {
        $user = User::withoutGlobalScopes()->create([
            'name' => 'Operator Uji',
            'email' => $email,
            'tenant_id' => $tenantId,
            'password' => 'kata-sandi-uji',
        ]);
        if ($role !== null) {
            $user->assignRole($role);
        }

        return $user;
    }
}
