<?php

namespace Tests\Feature;

use App\Filament\Resources\PlatformBroadcasts\PlatformBroadcastResource;
use App\Jobs\DeliverPlatformBroadcastJob;
use App\Models\PlatformAnnouncement;
use App\Models\PlatformBroadcast;
use App\Models\PlatformBroadcastDelivery;
use App\Models\User;
use App\Services\PlatformBroadcastService;
use App\Support\PlatformBroadcastAccess;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformBroadcastTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.platform_notifications.whatsapp_webhook', 'https://broadcast-gateway.test/send');
        Config::set('services.platform_notifications.whatsapp_enabled', true);
        Config::set('services.platform_notifications.push_enabled', true);
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'platform_announcements', 'platform_announcement_reads',
            'platform_broadcasts', 'platform_broadcast_deliveries',
            'roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions',
        ]);
        $this->truncatePpdbTables([
            'platform_broadcast_deliveries', 'platform_broadcasts', 'platform_announcement_reads',
            'platform_announcements', 'domains', 'tenants', 'users', 'role_has_permissions',
            'model_has_permissions', 'model_has_roles', 'roles', 'permissions',
        ]);

        Permission::findOrCreate(PlatformBroadcastAccess::SEND, 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        Http::preventStrayRequests(false);
        parent::tearDown();
    }

    public function test_publish_membuat_inbox_mengirim_nomor_manual_dan_idempoten(): void
    {
        $tenant = $this->createTestTenant('broadcast-a', 'Pesantren Broadcast A');
        $operator = $this->centralUser('broadcast-operator@platform.test', [PlatformBroadcastAccess::SEND]);
        $broadcast = $this->draft($operator, $tenant->id, [
            PlatformBroadcast::CHANNEL_INBOX,
            PlatformBroadcast::CHANNEL_WHATSAPP,
        ]);
        $internalNote = 'Catatan internal pusat; jangan kirim ke mitra.';
        $broadcast->forceFill(['internal_note' => $internalNote])->save();
        Http::fake(['https://broadcast-gateway.test/send' => Http::response(['sent' => true])]);

        $first = app(PlatformBroadcastService::class)->publish($broadcast, $operator, '0811 2223 3344', false, true);
        $this->assertSame(PlatformBroadcast::DISPATCH_COMPLETED, $broadcast->fresh()->delivery_dispatch_status);
        $second = app(PlatformBroadcastService::class)->dispatch($broadcast->fresh(), '0811 2223 3344');

        $this->assertSame(3, $first['created']);
        $this->assertSame(2, $first['sent']);
        $this->assertSame(1, $first['skipped']);
        $this->assertSame(0, $first['failed']);
        $this->assertSame(0, $second['created']);
        $this->assertSame(3, PlatformBroadcastDelivery::query()->count());
        $this->assertSame(1, PlatformAnnouncement::query()->count());
        $this->assertDatabaseHas('platform_announcements', [
            'impact_summary' => 'Dampak uji broadcast.',
            'action_required' => 'Tindakan uji broadcast.',
            'support_note' => 'Pusat Bantuan',
        ]);
        $announcement = PlatformAnnouncement::query()->firstOrFail();
        $this->assertArrayNotHasKey('internal_note', $announcement->getAttributes());
        $this->assertStringNotContainsString($internalNote, json_encode($announcement->toArray(), JSON_THROW_ON_ERROR));
        Http::assertSent(fn ($request): bool => ! str_contains($request->body(), $internalNote));
        $this->assertSame(1, Http::recorded()->count());
        $this->assertNotContains('628112223344', PlatformBroadcastDelivery::query()->pluck('recipient_key')->all());
        $this->assertSame('tenant:'.$tenant->id, PlatformBroadcastDelivery::query()->where('channel', 'inbox')->value('recipient_key'));
    }

    public function test_broadcast_tenant_hanya_muncul_di_tenant_tujuan(): void
    {
        $tenantA = $this->createTestTenant('broadcast-tenant-a', 'Pesantren A');
        $tenantB = $this->createTestTenant('broadcast-tenant-b', 'Pesantren B');
        $operator = $this->centralUser('broadcast-isolation@platform.test', [PlatformBroadcastAccess::SEND]);
        $broadcast = $this->draft($operator, $tenantA->id, [PlatformBroadcast::CHANNEL_INBOX]);

        app(PlatformBroadcastService::class)->publish($broadcast, $operator, null, false, true);

        $this->assertSame(['Pesantren Broadcast'], PlatformAnnouncement::query()->visibleTo($tenantA->id)->pluck('title')->all());
        $this->assertSame([], PlatformAnnouncement::query()->visibleTo($tenantB->id)->pluck('title')->all());
        $this->assertDatabaseHas('platform_broadcast_deliveries', [
            'tenant_id' => $tenantA->id,
            'channel' => PlatformBroadcast::CHANNEL_INBOX,
            'status' => 'sent',
        ]);
        $this->assertDatabaseMissing('platform_broadcast_deliveries', [
            'tenant_id' => $tenantB->id,
        ]);
    }

    public function test_kanal_whatsapp_tanpa_consent_dicatat_tanpa_request_dan_tanpa_fallback(): void
    {
        Config::set('services.platform_notifications.whatsapp_enabled', false);
        $tenant = $this->createTestTenant('broadcast-consent', 'Pesantren Consent');
        $operator = $this->centralUser('broadcast-consent@platform.test', [PlatformBroadcastAccess::SEND]);
        $broadcast = $this->draft($operator, $tenant->id, [PlatformBroadcast::CHANNEL_WHATSAPP]);
        Http::fake();

        $summary = app(PlatformBroadcastService::class)->publish($broadcast, $operator, null, false, true);

        $this->assertSame(1, $summary['not_configured']);
        $this->assertSame(0, $summary['failed']);
        $this->assertSame(0, $summary['sent']);
        $this->assertDatabaseHas('platform_broadcast_deliveries', [
            'channel' => PlatformBroadcast::CHANNEL_WHATSAPP,
            'status' => 'not_configured',
        ]);
        Http::assertNothingSent();
    }

    public function test_gateway_whatsapp_gagal_dicatat_tanpa_retry_atau_fallback(): void
    {
        $tenant = $this->createTestTenant('broadcast-failure', 'Pesantren Failure');
        $operator = $this->centralUser('broadcast-failure@platform.test', [PlatformBroadcastAccess::SEND]);
        $broadcast = $this->draft($operator, $tenant->id, [PlatformBroadcast::CHANNEL_WHATSAPP]);
        Http::fake(['https://broadcast-gateway.test/send' => Http::response(['sent' => false], 502)]);

        $summary = app(PlatformBroadcastService::class)->publish($broadcast, $operator, '081122233344', false, true);

        $this->assertSame(1, $summary['failed']);
        $this->assertSame(0, $summary['sent']);
        $this->assertSame(0, $summary['not_configured']);
        $this->assertSame(1, Http::recorded()->count());
        $this->assertSame(1, PlatformBroadcastDelivery::query()->where('status', 'failed')->count());
    }

    public function test_retry_failed_mengubah_delivery_gagal_ke_terkirim_dan_idempoten(): void
    {
        $tenant = $this->createTestTenant('broadcast-retry', 'Pesantren Retry');
        $operator = $this->centralUser('broadcast-retry@platform.test', [PlatformBroadcastAccess::SEND]);
        $announcement = PlatformAnnouncement::query()->create([
            'target_scope' => PlatformBroadcast::TARGET_TENANT,
            'tenant_id' => $tenant->id,
            'title' => 'Pesan retry',
            'body' => 'Isi pesan retry.',
            'category' => 'teknis',
            'priority' => 'penting',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $broadcast = $this->draft($operator, $tenant->id, [PlatformBroadcast::CHANNEL_INBOX]);
        $broadcast->forceFill([
            'status' => PlatformBroadcast::STATUS_PUBLISHED,
            'platform_announcement_id' => $announcement->id,
            'published_at' => now(),
        ])->save();
        $delivery = PlatformBroadcastDelivery::query()->create([
            'platform_broadcast_id' => $broadcast->id,
            'platform_announcement_id' => $announcement->id,
            'event_key' => 'published',
            'channel' => PlatformBroadcast::CHANNEL_INBOX,
            'recipient_key' => 'tenant:'.$tenant->id,
            'tenant_id' => $tenant->id,
            'status' => PlatformBroadcastDelivery::STATUS_FAILED,
            'failure_reason' => 'Kegagalan sementara.',
        ]);

        $first = app(PlatformBroadcastService::class)->retryFailed($broadcast, $operator);
        $second = app(PlatformBroadcastService::class)->retryFailed($broadcast->fresh(), $operator);

        $this->assertSame(0, $first['created']);
        $this->assertSame(1, $first['sent']);
        $this->assertSame(0, $second['sent']);
        $this->assertSame(1, PlatformBroadcastDelivery::query()->count());
        $this->assertDatabaseHas('platform_broadcast_deliveries', [
            'id' => $delivery->id,
            'status' => PlatformBroadcastDelivery::STATUS_SENT,
            'failure_reason' => null,
        ]);
    }

    public function test_publish_queued_menggunakan_worker_broadcast(): void
    {
        Queue::fake();
        $tenant = $this->createTestTenant('broadcast-queued', 'Pesantren Queued');
        $operator = $this->centralUser('broadcast-queued@platform.test', [PlatformBroadcastAccess::SEND]);
        $broadcast = $this->draft($operator, $tenant->id, [PlatformBroadcast::CHANNEL_INBOX]);

        $summary = app(PlatformBroadcastService::class)->publish($broadcast, $operator, null, true, true);

        $this->assertSame(0, $summary['created']);
        $this->assertSame(PlatformBroadcast::STATUS_PUBLISHED, $broadcast->fresh()->status);
        $this->assertSame(PlatformBroadcast::DISPATCH_QUEUED, $broadcast->fresh()->delivery_dispatch_status);
        Queue::assertPushed(DeliverPlatformBroadcastJob::class, function ($job) use ($broadcast): bool {
            return $job->broadcastId === $broadcast->id && $job->queue === 'broadcast';
        });
        $this->assertDatabaseCount('platform_broadcast_deliveries', 0);
    }

    public function test_publish_tanpa_konfirmasi_server_side_ditolak_dan_tidak_mengubah_status(): void
    {
        $tenant = $this->createTestTenant('broadcast-confirmation', 'Pesantren Confirmation');
        $operator = $this->centralUser('broadcast-confirmation@platform.test', [PlatformBroadcastAccess::SEND]);
        $broadcast = $this->draft($operator, $tenant->id, [PlatformBroadcast::CHANNEL_INBOX]);

        try {
            app(PlatformBroadcastService::class)->publish($broadcast, $operator);
            $this->fail('Broadcast tanpa konfirmasi harus ditolak server-side.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('memerlukan konfirmasi', $exception->getMessage());
        }

        $this->assertSame(PlatformBroadcast::STATUS_DRAFT, $broadcast->fresh()->status);
        $this->assertDatabaseCount('platform_announcements', 0);
    }

    public function test_izin_membatasi_resource_ke_akun_pusat_dan_tenant(): void
    {
        $operator = $this->centralUser('broadcast-rbac@platform.test', [PlatformBroadcastAccess::SEND]);
        $tenant = $this->createTestTenant('broadcast-rbac-tenant', 'Pesantren RBAC');
        $tenantUser = User::withoutGlobalScopes()->create([
            'name' => 'Tenant User',
            'email' => 'broadcast-tenant@platform.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => $tenant->id,
        ]);

        $this->assertTrue(PlatformBroadcastAccess::can($operator));
        $this->actingAs($operator);
        $this->assertTrue(PlatformBroadcastResource::canAccess());
        $this->assertFalse(PlatformBroadcastAccess::can($tenantUser));

        $this->actingAs($tenantUser);
        $this->assertFalse(PlatformBroadcastResource::canAccess());
    }

    public function test_retensi_delivery_satu_tahun_dibersihkan_command(): void
    {
        $tenant = $this->createTestTenant('broadcast-retention', 'Pesantren Retensi');
        $operator = $this->centralUser('broadcast-retention@platform.test', [PlatformBroadcastAccess::SEND]);
        $broadcast = $this->draft($operator, $tenant->id, [PlatformBroadcast::CHANNEL_INBOX]);
        $old = PlatformBroadcastDelivery::query()->create([
            'platform_broadcast_id' => $broadcast->id,
            'event_key' => 'published:old',
            'channel' => PlatformBroadcast::CHANNEL_INBOX,
            'recipient_key' => 'tenant:'.$tenant->id.':old',
            'tenant_id' => $tenant->id,
            'status' => 'sent',
        ]);
        $old->forceFill(['created_at' => now()->subYear()->subMinute(), 'updated_at' => now()->subYear()->subMinute()])->save();
        PlatformBroadcastDelivery::query()->create([
            'platform_broadcast_id' => $broadcast->id,
            'event_key' => 'published:new',
            'channel' => PlatformBroadcast::CHANNEL_INBOX,
            'recipient_key' => 'tenant:'.$tenant->id.':new',
            'tenant_id' => $tenant->id,
            'status' => 'sent',
        ]);

        $this->assertSame(0, Artisan::call('platform:broadcast-prune'));
        $this->assertSame(1, PlatformBroadcastDelivery::query()->count());
        $this->assertDatabaseMissing('platform_broadcast_deliveries', ['event_key' => 'published:old']);
        $this->assertDatabaseHas('platform_broadcast_deliveries', ['event_key' => 'published:new']);
    }

    /** @param list<string> $permissions */
    private function centralUser(string $email, array $permissions = []): User
    {
        $user = User::withoutGlobalScopes()->create([
            'name' => $email,
            'email' => $email,
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);

        if ($permissions !== []) {
            $user->givePermissionTo($permissions);
        }

        return $user;
    }

    /** @param list<string> $channels */
    private function draft(User $operator, string $tenantId, array $channels): PlatformBroadcast
    {
        return PlatformBroadcast::query()->create([
            'target_scope' => PlatformBroadcast::TARGET_TENANT,
            'tenant_id' => $tenantId,
            'title' => 'Pesantren Broadcast',
            'body' => 'Isi broadcast untuk pengujian.',
            'impact_summary' => 'Dampak uji broadcast.',
            'action_required' => 'Tindakan uji broadcast.',
            'support_note' => 'Pusat Bantuan',
            'category' => 'informasi',
            'priority' => 'normal',
            'channels' => $channels,
            'status' => PlatformBroadcast::STATUS_DRAFT,
            'created_by_user_id' => $operator->id,
            'updated_by_user_id' => $operator->id,
        ]);
    }
}
