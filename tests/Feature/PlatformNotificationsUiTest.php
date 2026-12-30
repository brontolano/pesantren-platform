<?php

namespace Tests\Feature;

use App\Jobs\DeliverPlatformBroadcastJob;
use App\Jobs\DeliverPlatformMaintenanceJob;
use App\Models\PlatformAnnouncement;
use App\Models\PlatformAnnouncementRead;
use App\Models\PlatformBroadcast;
use App\Models\PlatformBroadcastDelivery;
use App\Models\PlatformMaintenanceWindow;
use App\Models\User;
use App\Services\PlatformMaintenanceService;
use App\Support\PlatformBroadcastAccess;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformNotificationsUiTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions',
            'platform_announcements', 'platform_announcement_reads', 'platform_broadcasts', 'platform_broadcast_deliveries',
            'platform_maintenance_windows', 'platform_maintenance_deliveries',
        ]);
        $this->truncatePpdbTables([
            'platform_maintenance_deliveries', 'platform_maintenance_windows', 'platform_broadcast_deliveries', 'platform_broadcasts',
            'platform_announcement_reads', 'platform_announcements', 'role_has_permissions', 'model_has_permissions', 'model_has_roles',
            'domains', 'tenants', 'users', 'roles', 'permissions',
        ]);
        $this->seed(RolesAndPermissionsSeeder::class);
        Permission::findOrCreate(PlatformBroadcastAccess::SEND, 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_daftar_broadcast_dan_pemeliharaan_memakai_surface_inertia_baru(): void
    {
        $admin = $this->admin('notifications-ui');
        $tenant = $this->createTestTenant('notifications-ui-'.bin2hex(random_bytes(3)), 'Pesantren Notifikasi UI');
        PlatformBroadcast::query()->create([
            'target_scope' => PlatformBroadcast::TARGET_TENANT,
            'tenant_id' => $tenant->id,
            'title' => 'Pembaruan sistem',
            'body' => 'Ada pembaruan layanan.',
            'internal_note' => 'Catatan tim pusat saja.',
            'category' => 'pembaruan',
            'priority' => 'normal',
            'channels' => ['inbox'],
            'status' => PlatformBroadcast::STATUS_DRAFT,
            'created_by_user_id' => $admin->id,
            'updated_by_user_id' => $admin->id,
        ]);
        app(PlatformMaintenanceService::class)->createDraft([
            'service_key' => 'platform-web',
            'service_label' => 'Website pusat',
            'target_scope' => PlatformMaintenanceWindow::TARGET_ALL,
            'title' => 'Pemeliharaan terjadwal',
            'description' => 'Layanan akan diperbarui.',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
        ], $admin);

        $this->actingAs($admin)->get('/platform/platform-broadcasts')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Notifications')
                ->where('activeTab', 'broadcasts')
                ->where('broadcasts.data.0.title', 'Pembaruan sistem')
                ->where('broadcasts.data.0.internal_note', 'Catatan tim pusat saja.'));
        $this->actingAs($admin)->get('/platform/platform-maintenance-windows')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Notifications')
                ->where('activeTab', 'maintenance')
                ->where('maintenance.data.0.title', 'Pemeliharaan terjadwal'));
    }

    public function test_aksi_lifecycle_masuk_ke_service_dan_tidak_mengirim_keluar_langsung(): void
    {
        Queue::fake();
        $admin = $this->admin('notifications-actions');
        $broadcast = PlatformBroadcast::query()->create([
            'target_scope' => PlatformBroadcast::TARGET_ALL,
            'title' => 'Pesan uji',
            'body' => 'Isi pesan uji.',
            'category' => 'informasi',
            'priority' => 'normal',
            'channels' => ['inbox'],
            'status' => PlatformBroadcast::STATUS_DRAFT,
            'created_by_user_id' => $admin->id,
            'updated_by_user_id' => $admin->id,
        ]);
        $window = app(PlatformMaintenanceService::class)->createDraft([
            'service_key' => 'platform-web',
            'service_label' => 'Website pusat',
            'target_scope' => PlatformMaintenanceWindow::TARGET_ALL,
            'title' => 'Jadwal uji',
            'description' => 'Pemberitahuan uji.',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
        ], $admin);

        $this->authenticateSensitiveActions($admin);
        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/platform-broadcasts/'.$broadcast->id.'/publish', [
            'confirm_recipient' => '1',
        ])->assertRedirect();
        $this->assertSame(PlatformBroadcast::STATUS_PUBLISHED, $broadcast->fresh()->status);
        $this->assertSame(PlatformBroadcast::DISPATCH_QUEUED, $broadcast->fresh()->delivery_dispatch_status);

        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/platform-maintenance-windows/'.$window->id.'/schedule')->assertRedirect();
        $this->assertSame(PlatformMaintenanceWindow::STATUS_SCHEDULED, $window->fresh()->status);
        Queue::assertPushed(DeliverPlatformBroadcastJob::class);
        Queue::assertPushed(DeliverPlatformMaintenanceJob::class);
    }

    public function test_daftar_broadcast_menampilkan_status_delivery_baca_dan_retry(): void
    {
        $admin = $this->admin('notifications-status');
        $tenant = $this->createTestTenant('notifications-status-'.bin2hex(random_bytes(3)), 'Pesantren Status Notifikasi');
        $announcement = PlatformAnnouncement::query()->create([
            'target_scope' => PlatformBroadcast::TARGET_TENANT,
            'tenant_id' => $tenant->id,
            'title' => 'Pesan status delivery',
            'body' => 'Isi pesan status.',
            'category' => 'teknis',
            'priority' => 'penting',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $broadcast = PlatformBroadcast::query()->create([
            'target_scope' => PlatformBroadcast::TARGET_TENANT,
            'tenant_id' => $tenant->id,
            'platform_announcement_id' => $announcement->id,
            'title' => 'Pesan status delivery',
            'body' => 'Isi pesan status.',
            'category' => 'teknis',
            'priority' => 'penting',
            'channels' => ['inbox', 'whatsapp'],
            'status' => PlatformBroadcast::STATUS_PUBLISHED,
            'delivery_dispatch_status' => PlatformBroadcast::DISPATCH_QUEUED,
            'delivery_dispatch_queued_at' => now(),
            'created_by_user_id' => $admin->id,
            'updated_by_user_id' => $admin->id,
            'published_by_user_id' => $admin->id,
            'published_at' => now(),
        ]);
        foreach ([
            ['platform_broadcast_id' => $broadcast->id, 'platform_announcement_id' => $announcement->id, 'event_key' => 'published', 'channel' => 'inbox', 'recipient_key' => 'tenant:'.$tenant->id, 'tenant_id' => $tenant->id, 'status' => 'sent'],
            ['platform_broadcast_id' => $broadcast->id, 'platform_announcement_id' => $announcement->id, 'event_key' => 'published', 'channel' => 'whatsapp', 'recipient_key' => 'tenant:'.$tenant->id.':user:11', 'tenant_id' => $tenant->id, 'status' => 'processing'],
            ['platform_broadcast_id' => $broadcast->id, 'platform_announcement_id' => $announcement->id, 'event_key' => 'published', 'channel' => 'whatsapp', 'recipient_key' => 'tenant:'.$tenant->id.':user:12', 'tenant_id' => $tenant->id, 'status' => 'failed'],
        ] as $delivery) {
            PlatformBroadcastDelivery::query()->create($delivery);
        }
        PlatformAnnouncementRead::query()->create([
            'platform_announcement_id' => $announcement->id,
            'tenant_id' => $tenant->id,
            'user_id' => $admin->id,
            'read_at' => now(),
        ]);

        $this->actingAs($admin)->get('/platform/platform-broadcasts')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('broadcasts.data.0.delivery_count', 3)
                ->where('broadcasts.data.0.delivery_processing_count', 1)
                ->where('broadcasts.data.0.delivery_sent_count', 1)
                ->where('broadcasts.data.0.delivery_failed_count', 1)
                ->where('broadcasts.data.0.delivery_dispatch_status_label', 'Terantre')
                ->where('broadcasts.data.0.delivery_channels.0.channel', 'inbox')
                ->where('broadcasts.data.0.delivery_channels.0.sent_count', 1)
                ->where('broadcasts.data.0.delivery_channels.0.read_count', 1)
                ->where('broadcasts.data.0.delivery_channels.1.channel', 'whatsapp')
                ->where('broadcasts.data.0.delivery_channels.1.processing_count', 1)
                ->where('broadcasts.data.0.delivery_channels.1.failed_count', 1)
                ->where('broadcasts.data.0.read_count', 1)
                ->where('broadcasts.data.0.retryable_failed_count', 1)
                ->where('broadcasts.data.0.retry_url', url('/platform/platform-broadcasts/'.$broadcast->id.'/retry')));
    }

    public function test_job_failed_mencatat_status_worker_dan_mencegah_retry_ambigu(): void
    {
        Queue::fake();
        $admin = $this->admin('notifications-job-failed');
        $tenant = $this->createTestTenant('notifications-job-failed-'.bin2hex(random_bytes(3)), 'Pesantren Worker Gagal');
        $broadcast = PlatformBroadcast::query()->create([
            'target_scope' => PlatformBroadcast::TARGET_TENANT,
            'tenant_id' => $tenant->id,
            'title' => 'Status worker gagal',
            'body' => 'Isi pesan uji.',
            'category' => 'informasi',
            'priority' => 'normal',
            'channels' => ['inbox'],
            'status' => PlatformBroadcast::STATUS_PUBLISHED,
            'delivery_dispatch_status' => PlatformBroadcast::DISPATCH_PROCESSING,
            'delivery_dispatch_started_at' => now(),
            'created_by_user_id' => $admin->id,
            'updated_by_user_id' => $admin->id,
            'published_by_user_id' => $admin->id,
            'published_at' => now(),
        ]);
        PlatformBroadcastDelivery::query()->create([
            'platform_broadcast_id' => $broadcast->id,
            'event_key' => 'published',
            'channel' => 'inbox',
            'recipient_key' => 'tenant:'.$tenant->id,
            'tenant_id' => $tenant->id,
            'status' => PlatformBroadcastDelivery::STATUS_PROCESSING,
        ]);

        (new DeliverPlatformBroadcastJob((int) $broadcast->id))->failed(new \RuntimeException('Detail tidak disimpan.'));

        $this->assertSame(PlatformBroadcast::DISPATCH_FAILED, $broadcast->fresh()->delivery_dispatch_status);
        $this->assertSame(PlatformBroadcastDelivery::STATUS_PROCESSING, $broadcast->deliveries()->value('status'));
        $this->actingAs($admin)->get('/platform/platform-broadcasts')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('broadcasts.data.0.delivery_dispatch_status_label', 'Worker gagal')
                ->where('broadcasts.data.0.delivery_processing_count', 1)
                ->where('broadcasts.data.0.retry_dispatch_available', false));

        $this->authenticateSensitiveActions($admin);
        $this->withTestingCsrfToken()->actingAs($admin)
            ->post('/platform/platform-broadcasts/'.$broadcast->id.'/retry')
            ->assertRedirect()
            ->assertSessionHasErrors('broadcast');
        Queue::assertNotPushed(DeliverPlatformBroadcastJob::class);
    }

    public function test_retry_batch_yang_gagal_mengantrekan_sisa_delivery_tanpa_menduplikasi_sukses(): void
    {
        Queue::fake();
        $admin = $this->admin('notifications-job-retry');
        $tenant = $this->createTestTenant('notifications-job-retry-'.bin2hex(random_bytes(3)), 'Pesantren Retry Worker');
        $announcement = PlatformAnnouncement::query()->create([
            'target_scope' => PlatformBroadcast::TARGET_TENANT,
            'tenant_id' => $tenant->id,
            'title' => 'Retry worker',
            'body' => 'Isi pesan.',
            'category' => 'informasi',
            'priority' => 'normal',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $broadcast = PlatformBroadcast::query()->create([
            'target_scope' => PlatformBroadcast::TARGET_TENANT,
            'tenant_id' => $tenant->id,
            'platform_announcement_id' => $announcement->id,
            'title' => 'Retry worker',
            'body' => 'Isi pesan.',
            'category' => 'informasi',
            'priority' => 'normal',
            'channels' => ['inbox'],
            'status' => PlatformBroadcast::STATUS_PUBLISHED,
            'delivery_dispatch_status' => PlatformBroadcast::DISPATCH_FAILED,
            'created_by_user_id' => $admin->id,
            'updated_by_user_id' => $admin->id,
            'published_by_user_id' => $admin->id,
            'published_at' => now(),
        ]);
        PlatformBroadcastDelivery::query()->create([
            'platform_broadcast_id' => $broadcast->id,
            'platform_announcement_id' => $announcement->id,
            'event_key' => 'published',
            'channel' => 'inbox',
            'recipient_key' => 'tenant:'.$tenant->id,
            'tenant_id' => $tenant->id,
            'status' => PlatformBroadcastDelivery::STATUS_FAILED,
            'failure_reason' => 'Uji retry.',
        ]);

        $this->authenticateSensitiveActions($admin);
        $this->withTestingCsrfToken()->actingAs($admin)
            ->post('/platform/platform-broadcasts/'.$broadcast->id.'/retry')
            ->assertRedirect('/platform/platform-broadcasts')
            ->assertSessionHas('success');

        $this->assertSame(PlatformBroadcast::DISPATCH_QUEUED, $broadcast->fresh()->delivery_dispatch_status);
        $this->assertSame(PlatformBroadcastDelivery::STATUS_SENT, $broadcast->deliveries()->sole()->status);
        Queue::assertPushed(DeliverPlatformBroadcastJob::class, fn (DeliverPlatformBroadcastJob $job): bool => $job->broadcastId === (int) $broadcast->id && $job->manualWhatsapp === null);
    }

    public function test_editor_custom_broadcast_dan_pemeliharaan_menyimpan_draf_dan_menolak_tenant(): void
    {
        $admin = $this->admin('notifications-editor');
        $tenant = $this->createTestTenant('notifications-editor-'.bin2hex(random_bytes(3)), 'Pesantren Editor Notifikasi');
        $broadcastPayload = [
            'title' => 'Draf pesan baru', 'body' => 'Isi draf untuk penerima.', 'category' => 'informasi', 'priority' => 'normal',
            'target_scope' => 'tenant', 'tenant_id' => $tenant->id, 'channels' => ['inbox', 'push'],
        ];

        $this->actingAs($admin)->get('/platform/platform-broadcasts/create')
            ->assertOk()->assertInertia(fn ($page) => $page->component('Platform/NotificationEditor')->where('kind', 'broadcasts')->where('mode', 'create'));
        $this->authenticateSensitiveActions($admin);
        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/platform-broadcasts', $broadcastPayload)->assertRedirect();
        $broadcast = PlatformBroadcast::query()->where('title', 'Draf pesan baru')->firstOrFail();
        $this->assertSame(PlatformBroadcast::STATUS_DRAFT, $broadcast->status);
        $this->actingAs($admin)->get('/platform/platform-broadcasts/'.$broadcast->id.'/edit')
            ->assertOk()->assertInertia(fn ($page) => $page->component('Platform/NotificationEditor')->where('record.id', $broadcast->id));

        $technicalPayload = [...$broadcastPayload, 'title' => 'Draf teknis', 'category' => 'teknis'];
        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/platform-broadcasts', $technicalPayload)
            ->assertSessionHasErrors(['impact_summary', 'action_required']);
        $technicalPayload['impact_summary'] = 'Website publik terdampak sementara.';
        $technicalPayload['action_required'] = 'Tidak ada tindakan; tunggu pemberitahuan pulih.';
        $technicalPayload['support_note'] = 'Balas tiket di Pusat Bantuan.';
        $technicalPayload['internal_note'] = 'Koordinasi perbaikan secara internal.';
        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/platform-broadcasts', $technicalPayload)->assertRedirect();
        $this->assertDatabaseHas('platform_broadcasts', [
            'title' => 'Draf teknis', 'impact_summary' => 'Website publik terdampak sementara.',
            'action_required' => 'Tidak ada tindakan; tunggu pemberitahuan pulih.',
            'support_note' => 'Balas tiket di Pusat Bantuan.',
            'internal_note' => 'Koordinasi perbaikan secara internal.',
        ]);
        $technicalBroadcast = PlatformBroadcast::query()->where('title', 'Draf teknis')->firstOrFail();
        $this->actingAs($admin)->get('/platform/platform-broadcasts/'.$technicalBroadcast->id.'/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/NotificationEditor')
                ->where('record.internal_note', 'Koordinasi perbaikan secara internal.'));

        $startsAt = now()->addDays(2)->startOfHour();
        $endsAt = $startsAt->copy()->addHour();
        $maintenancePayload = [
            'service_key' => 'platform-web', 'service_label' => 'Website pusat', 'title' => 'Draf pemeliharaan',
            'description' => 'Uraian pemeliharaan.', 'change_note' => '', 'target_scope' => 'all', 'channels' => ['inbox'],
            'starts_at' => $startsAt->format('Y-m-d H:i'), 'ends_at' => $endsAt->format('Y-m-d H:i'),
        ];
        $this->actingAs($admin)->get('/platform/platform-maintenance-windows/create')
            ->assertOk()->assertInertia(fn ($page) => $page->component('Platform/NotificationEditor')->where('kind', 'maintenance')->where('mode', 'create'));
        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/platform-maintenance-windows', $maintenancePayload)->assertRedirect();
        $this->assertDatabaseHas('platform_maintenance_windows', ['title' => 'Draf pemeliharaan', 'status' => PlatformMaintenanceWindow::STATUS_DRAFT]);
    }

    public function test_akun_tenant_ditolak_dari_kedua_halaman_pusat(): void
    {
        $tenant = $this->createTestTenant('notifications-boundary-'.bin2hex(random_bytes(3)), 'Pesantren Boundary');
        $user = User::withoutGlobalScopes()->create([
            'name' => 'Staf Tenant',
            'email' => 'notifications-boundary-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => $tenant->id,
        ]);

        $this->actingAs($user)->get('/platform/platform-broadcasts')->assertForbidden();
        $this->actingAs($user)->get('/platform/platform-maintenance-windows')->assertForbidden();
    }

    private function admin(string $prefix): User
    {
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Notifikasi',
            'email' => $prefix.'-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        $admin->assignRole('super_admin');
        $admin->givePermissionTo(PlatformBroadcastAccess::SEND);

        return $admin;
    }

    private function authenticateSensitiveActions(User $operator): void
    {
        $this->from('/platform')->actingAs($operator)->withTestingCsrfToken()
            ->post('/platform/security/step-up/verify', ['current_password' => 'kata-sandi-uji'])
            ->assertRedirect('/platform');
    }
}
