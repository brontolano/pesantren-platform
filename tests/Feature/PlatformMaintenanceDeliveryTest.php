<?php

namespace Tests\Feature;

use App\Models\PlatformAnnouncement;
use App\Models\PlatformMaintenanceDelivery;
use App\Models\PlatformMaintenanceWindow;
use App\Models\User;
use App\Services\PlatformMaintenanceDeliveryService;
use App\Services\PlatformMaintenanceService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformMaintenanceDeliveryTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('services.platform_notifications.whatsapp_webhook', null);
        Config::set('services.platform_notifications.whatsapp_enabled', true);
        Config::set('services.platform_notifications.push_enabled', true);
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'platform_announcements',
            'platform_announcement_reads', 'platform_maintenance_windows', 'platform_maintenance_deliveries',
        ]);
        if (! Schema::connection('pgsql')->hasColumn('platform_maintenance_windows', 'delivery_revision')) {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }
        $this->truncatePpdbTables([
            'platform_maintenance_deliveries', 'platform_announcement_reads', 'platform_announcements',
            'platform_maintenance_windows', 'domains', 'tenants', 'users',
        ]);
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        Http::preventStrayRequests(false);
        parent::tearDown();
    }

    public function test_inbox_diumumkan_idempoten_dan_masuk_ke_pusat_pengumuman(): void
    {
        $tenant = $this->createTestTenant('delivery-tenant', 'Pesantren Delivery');
        $window = $this->scheduleWindow($tenant->id, ['inbox']);
        $now = CarbonImmutable::now((string) config('app.timezone', 'UTC'));
        $service = app(PlatformMaintenanceDeliveryService::class);
        $window->forceFill(['change_note' => 'CATATAN INTERNAL PLATFORM'])->save();

        $first = $service->dispatch($window, PlatformMaintenanceDeliveryService::EVENT_ANNOUNCED, $now);
        $second = $service->dispatch($window, PlatformMaintenanceDeliveryService::EVENT_ANNOUNCED, $now->addMinute());

        $this->assertSame(['created' => 1, 'sent' => 1, 'failed' => 0, 'skipped' => 0, 'not_configured' => 0], $first);
        $this->assertSame(['created' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0, 'not_configured' => 0], $second);
        $this->assertSame(1, PlatformAnnouncement::query()->count());
        $this->assertStringNotContainsString('CATATAN INTERNAL PLATFORM', (string) PlatformAnnouncement::query()->value('body'));
        $this->assertDatabaseHas('platform_maintenance_deliveries', [
            'event_key' => PlatformMaintenanceDeliveryService::EVENT_ANNOUNCED,
            'channel' => 'inbox',
            'status' => 'sent',
        ]);
    }

    public function test_reminder_h24_dikirim_oleh_scheduler_dan_whatsapp_tanpa_kontak_dicatat_skip(): void
    {
        $tenant = $this->createTestTenant('delivery-reminder', 'Pesantren Reminder');
        $now = CarbonImmutable::now((string) config('app.timezone', 'UTC'));
        $window = $this->scheduleWindow($tenant->id, ['inbox', 'whatsapp'], $now->addDay()->subMinutes(30));

        $result = app(PlatformMaintenanceDeliveryService::class)->dispatchDue($now);

        $this->assertSame(2, $result['sent']);
        $this->assertSame(2, $result['skipped']);
        $this->assertSame(2, PlatformAnnouncement::query()->count());
        $this->assertSame(4, PlatformMaintenanceDelivery::query()->count());
        $this->assertSame(2, PlatformMaintenanceDelivery::query()->where('event_key', PlatformMaintenanceDeliveryService::EVENT_REMINDER_24H)->count());
        $this->assertSame(2, PlatformMaintenanceDelivery::query()->where('status', 'skipped')->count());
        Http::assertNothingSent();
    }

    public function test_whatsapp_tanpa_kontak_tidak_mengirim_request_dan_dicatat_skip(): void
    {
        $tenant = $this->createTestTenant('delivery-wa', 'Pesantren WA');
        $window = $this->scheduleWindow($tenant->id, ['whatsapp']);

        $result = app(PlatformMaintenanceDeliveryService::class)->dispatch(
            $window,
            PlatformMaintenanceDeliveryService::EVENT_ANNOUNCED,
        );

        $this->assertSame(1, $result['skipped']);
        $this->assertSame(0, $result['not_configured']);
        $this->assertDatabaseHas('platform_maintenance_deliveries', [
            'channel' => 'whatsapp',
            'status' => 'skipped',
            'failure_reason' => 'Kontak Superadmin Mitra belum tersedia.',
        ]);
        $this->assertFalse(tenancy()->initialized, 'Lookup delivery tidak boleh meninggalkan konteks tenant.');
        Http::assertNothingSent();
    }

    public function test_whatsapp_tanpa_consent_environment_dicatat_not_configured_tanpa_request(): void
    {
        Config::set('services.platform_notifications.whatsapp_enabled', false);
        $tenant = $this->createTestTenant('delivery-consent', 'Pesantren Consent');
        $window = $this->scheduleWindow($tenant->id, ['whatsapp']);

        $result = app(PlatformMaintenanceDeliveryService::class)->dispatch(
            $window,
            PlatformMaintenanceDeliveryService::EVENT_ANNOUNCED,
        );

        $this->assertSame(1, $result['not_configured']);
        $this->assertSame(0, $result['failed']);
        $this->assertDatabaseHas('platform_maintenance_deliveries', [
            'channel' => 'whatsapp',
            'status' => 'not_configured',
            'failure_reason' => 'Kanal WhatsApp belum mendapat consent operasional pada environment ini.',
        ]);
        Http::assertNothingSent();
    }

    public function test_perubahan_jadwal_menggunakan_revision_delivery_baru(): void
    {
        $tenant = $this->createTestTenant('delivery-change', 'Pesantren Change');
        $window = $this->scheduleWindow($tenant->id, ['inbox']);
        $window->forceFill([
            'title' => 'Pemeliharaan berubah',
            'delivery_revision' => 2,
        ])->save();

        $result = app(PlatformMaintenanceDeliveryService::class)->dispatch(
            $window->fresh(),
            PlatformMaintenanceDeliveryService::EVENT_CHANGED,
        );

        $this->assertSame(1, $result['sent']);
        $this->assertDatabaseHas('platform_maintenance_deliveries', [
            'event_key' => 'changed:r2',
            'channel' => 'inbox',
            'status' => 'sent',
        ]);
    }

    public function test_retensi_delivery_satu_tahun_dibersihkan_oleh_command(): void
    {
        $tenant = $this->createTestTenant('delivery-retention', 'Pesantren Retensi');
        $window = $this->scheduleWindow($tenant->id, ['inbox']);
        $oldDelivery = PlatformMaintenanceDelivery::query()->create([
            'platform_maintenance_window_id' => $window->getKey(),
            'event_key' => 'announced:old',
            'channel' => 'inbox',
            'recipient_key' => 'tenant:'.$tenant->id,
            'tenant_id' => $tenant->id,
            'status' => 'sent',
        ]);
        $oldDelivery->forceFill([
            'created_at' => now()->subYear()->subMinute(),
            'updated_at' => now()->subYear()->subMinute(),
        ])->save();
        PlatformMaintenanceDelivery::query()->create([
            'platform_maintenance_window_id' => $window->getKey(),
            'event_key' => 'announced:new',
            'channel' => 'inbox',
            'recipient_key' => 'tenant:'.$tenant->id.':new',
            'tenant_id' => $tenant->id,
            'status' => 'sent',
        ]);

        $this->assertSame(0, Artisan::call('platform:maintenance-prune'));
        $this->assertSame(1, PlatformMaintenanceDelivery::query()->count());
        $this->assertDatabaseMissing('platform_maintenance_deliveries', ['event_key' => 'announced:old']);
        $this->assertDatabaseHas('platform_maintenance_deliveries', ['event_key' => 'announced:new']);
    }

    public function test_dispatch_due_memasukkan_delivery_ke_worker_broadcast(): void
    {
        Queue::fake();
        $tenant = $this->createTestTenant('delivery-queued', 'Pesantren Queued');
        $now = CarbonImmutable::now((string) config('app.timezone', 'UTC'));
        $window = $this->scheduleWindow($tenant->id, ['inbox'], $now->addDay()->subMinutes(30));

        $queued = app(PlatformMaintenanceDeliveryService::class)->queueDue($now);

        $this->assertSame(2, $queued);
        Queue::assertPushed(\App\Jobs\DeliverPlatformMaintenanceJob::class, 2);
        $this->assertDatabaseCount('platform_maintenance_deliveries', 0);
        $this->assertSame(PlatformMaintenanceWindow::STATUS_SCHEDULED, $window->fresh()->status);
    }

    public function test_event_manual_dimasukkan_ke_worker_broadcast(): void
    {
        Queue::fake();
        $tenant = $this->createTestTenant('delivery-manual-queued', 'Pesantren Manual Queued');
        $window = $this->scheduleWindow($tenant->id, ['inbox']);

        app(PlatformMaintenanceDeliveryService::class)->queueEvent(
            $window,
            PlatformMaintenanceDeliveryService::EVENT_ANNOUNCED,
        );

        Queue::assertPushed(\App\Jobs\DeliverPlatformMaintenanceJob::class, function ($job) use ($window): bool {
            return $job->windowId === (int) $window->getKey()
                && $job->event === PlatformMaintenanceDeliveryService::EVENT_ANNOUNCED
                && $job->queue === 'broadcast';
        });
        $this->assertDatabaseCount('platform_maintenance_deliveries', 0);
    }

    /** @param list<string> $channels */
    private function scheduleWindow(string $tenantId, array $channels, ?CarbonImmutable $startsAt = null): PlatformMaintenanceWindow
    {
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Delivery',
            'email' => 'admin-delivery-'.str()->random(8).'@pesantren.test',
            'password' => 'kata-sandi-uji',
        ]);
        $startsAt ??= CarbonImmutable::now((string) config('app.timezone', 'UTC'))->addDay();
        $window = app(PlatformMaintenanceService::class)->createDraft([
            'service_key' => 'platform-web',
            'service_label' => 'Website pusat',
            'target_scope' => PlatformMaintenanceWindow::TARGET_TENANT,
            'tenant_id' => $tenantId,
            'title' => 'Pemeliharaan terjadwal',
            'description' => 'Website akan dipelihara.',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addHour(),
            'channels' => $channels,
        ], $admin);

        return app(PlatformMaintenanceService::class)->schedule($window, $admin);
    }
}
