<?php

namespace App\Services;

use App\Jobs\DeliverPlatformMaintenanceJob;
use App\Models\PlatformAnnouncement;
use App\Models\PlatformMaintenanceDelivery;
use App\Models\PlatformMaintenanceWindow;
use App\Models\PushSubscription;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Delivery maintenance pusat: inbox, WhatsApp, dan push opt-in. */
class PlatformMaintenanceDeliveryService
{
    public const EVENT_ANNOUNCED = 'announced';

    public const EVENT_REMINDER_24H = 'reminder_24h';

    public const EVENT_REMINDER_1H = 'reminder_1h';

    public const EVENT_CHANGED = 'changed';

    public const EVENT_CANCELLED = 'cancelled';

    public const EVENT_RECOVERED = 'recovered';

    private const CHANNEL_INBOX = 'inbox';

    private const CHANNEL_WHATSAPP = 'whatsapp';

    private const CHANNEL_PUSH = 'push';

    /** @var list<string> */
    private const EVENTS = [
        self::EVENT_ANNOUNCED,
        self::EVENT_REMINDER_24H,
        self::EVENT_REMINDER_1H,
        self::EVENT_CHANGED,
        self::EVENT_CANCELLED,
        self::EVENT_RECOVERED,
    ];

    /** @return array{created:int, sent:int, failed:int, skipped:int, not_configured:int} */
    public function dispatch(
        PlatformMaintenanceWindow $window,
        string $event,
        ?CarbonInterface $now = null,
    ): array {
        if (! in_array($event, self::EVENTS, true)) {
            throw new \InvalidArgumentException('Event maintenance tidak dikenal.');
        }

        $window = $window->fresh() ?? $window;
        $now ??= CarbonImmutable::now((string) config('app.timezone', 'UTC'));
        $summary = $this->emptySummary();
        $eventKey = $this->eventKey($window, $event);

        foreach ($this->audienceTenants($window) as $tenant) {
            foreach ($this->channels($window) as $channel) {
                $results = match ($channel) {
                    self::CHANNEL_INBOX => [$this->deliverInbox($window, $tenant, $event, $eventKey, $now)],
                    self::CHANNEL_WHATSAPP => $this->deliverWhatsapp($window, $tenant, $event, $eventKey, $now),
                    self::CHANNEL_PUSH => $this->deliverPush($window, $tenant, $event, $eventKey, $now),
                    default => [],
                };

                foreach ($results as $result) {
                    foreach ($summary as $key => $_) {
                        $summary[$key] += (int) ($result[$key] ?? 0);
                    }
                }
            }
        }

        return $summary;
    }

    /** @return array{created:int, sent:int, failed:int, skipped:int, not_configured:int} */
    public function dispatchDue(?CarbonInterface $now = null): array
    {
        $now ??= CarbonImmutable::now((string) config('app.timezone', 'UTC'));
        $summary = $this->emptySummary();

        PlatformMaintenanceWindow::query()
            ->whereIn('status', [PlatformMaintenanceWindow::STATUS_SCHEDULED, PlatformMaintenanceWindow::STATUS_ACTIVE])
            ->whereNotNull('announced_at')
            ->whereNotNull('starts_at')
            ->chunkById(50, function ($windows) use ($now, &$summary): void {
                foreach ($windows as $window) {
                    $events = [self::EVENT_ANNOUNCED];
                    $startsAt = $window->starts_at->copy()->setTimezone($now->getTimezone());

                    if ($startsAt->lessThanOrEqualTo($now->copy()->addDay())
                        && $startsAt->greaterThan($now->copy()->addDay()->subHour())) {
                        $events[] = self::EVENT_REMINDER_24H;
                    }

                    if ($startsAt->lessThanOrEqualTo($now->copy()->addHour())
                        && $startsAt->greaterThan($now->copy()->addHour()->subHour())) {
                        $events[] = self::EVENT_REMINDER_1H;
                    }

                    foreach (array_unique($events) as $event) {
                        $result = $this->dispatch($window, $event, $now);
                        foreach ($summary as $key => $_) {
                            $summary[$key] += (int) ($result[$key] ?? 0);
                        }
                    }
                }
            });

        return $summary;
    }

    public function queueDue(?CarbonInterface $now = null): int
    {
        $now ??= CarbonImmutable::now((string) config('app.timezone', 'UTC'));
        $queued = 0;

        PlatformMaintenanceWindow::query()
            ->whereIn('status', [PlatformMaintenanceWindow::STATUS_SCHEDULED, PlatformMaintenanceWindow::STATUS_ACTIVE])
            ->whereNotNull('announced_at')
            ->whereNotNull('starts_at')
            ->chunkById(50, function ($windows) use ($now, &$queued): void {
                foreach ($windows as $window) {
                    $events = [self::EVENT_ANNOUNCED];
                    $startsAt = $window->starts_at->copy()->setTimezone($now->getTimezone());

                    if ($startsAt->lessThanOrEqualTo($now->copy()->addDay())
                        && $startsAt->greaterThan($now->copy()->addDay()->subHour())) {
                        $events[] = self::EVENT_REMINDER_24H;
                    }

                    if ($startsAt->lessThanOrEqualTo($now->copy()->addHour())
                        && $startsAt->greaterThan($now->copy()->addHour()->subHour())) {
                        $events[] = self::EVENT_REMINDER_1H;
                    }

                    foreach (array_unique($events) as $event) {
                        $eventKey = $this->eventKey($window, $event);
                        if (PlatformMaintenanceDelivery::query()
                            ->where('platform_maintenance_window_id', $window->getKey())
                            ->where('event_key', $eventKey)
                            ->exists()) {
                            continue;
                        }

                        DeliverPlatformMaintenanceJob::dispatch((int) $window->getKey(), $event);
                        $queued++;
                    }
                }
            });

        return $queued;
    }

    public function queueEvent(PlatformMaintenanceWindow $window, string $event): void
    {
        if (! in_array($event, self::EVENTS, true)) {
            throw new \InvalidArgumentException('Event maintenance tidak dikenal.');
        }

        DeliverPlatformMaintenanceJob::dispatch((int) $window->getKey(), $event);
    }

    /** @return list<array{id:string,name:string}> */
    private function audienceTenants(PlatformMaintenanceWindow $window): array
    {
        if ($window->target_scope === PlatformMaintenanceWindow::TARGET_TENANT) {
            $tenant = Tenant::query()->find($window->tenant_id);

            return $tenant === null ? [] : [['id' => (string) $tenant->getKey(), 'name' => (string) $tenant->name]];
        }

        return Tenant::query()
            ->whereIn('status', ['active', 'suspended'])
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(fn (Tenant $tenant): array => ['id' => (string) $tenant->getKey(), 'name' => (string) $tenant->name])
            ->all();
    }

    /** @return list<string> */
    private function channels(PlatformMaintenanceWindow $window): array
    {
        $channels = array_values(array_intersect(
            [self::CHANNEL_INBOX, self::CHANNEL_WHATSAPP, self::CHANNEL_PUSH],
            array_map('strval', (array) $window->channels),
        ));

        return $channels === [] ? [self::CHANNEL_INBOX, self::CHANNEL_WHATSAPP] : $channels;
    }

    /** @return array{created:int, sent:int, failed:int, skipped:int, not_configured:int} */
    private function deliverInbox(PlatformMaintenanceWindow $window, array $tenant, string $event, string $eventKey, CarbonInterface $now): array
    {
        $recipientKey = $window->target_scope === PlatformMaintenanceWindow::TARGET_ALL ? 'all' : 'tenant:'.$tenant['id'];
        $delivery = $this->claim($window, $eventKey, self::CHANNEL_INBOX, $recipientKey, $tenant['id']);
        if ($delivery === null) {
            return $this->emptySummary();
        }

        try {
            $announcement = PlatformAnnouncement::query()->create([
                'target_scope' => $window->target_scope,
                'tenant_id' => $window->target_scope === PlatformMaintenanceWindow::TARGET_TENANT ? $tenant['id'] : null,
                'title' => $this->eventTitle($window, $event),
                'body' => $this->eventBody($window, $event),
                'category' => 'pemeliharaan',
                'priority' => 'penting',
                'status' => 'published',
                'published_at' => $now,
                'created_by_user_id' => $window->created_by_user_id,
                'updated_by_user_id' => $window->updated_by_user_id,
                'published_by_user_id' => $window->updated_by_user_id ?? $window->created_by_user_id,
            ]);
            $delivery->forceFill([
                'platform_announcement_id' => $announcement->getKey(),
                'status' => 'sent',
                'sent_at' => $now,
                'failure_reason' => null,
            ])->save();

            return ['created' => 1, 'sent' => 1, 'failed' => 0, 'skipped' => 0, 'not_configured' => 0];
        } catch (Throwable $e) {
            $this->fail($delivery, 'Inbox platform gagal dibuat.', $e);

            return ['created' => 1, 'sent' => 0, 'failed' => 1, 'skipped' => 0, 'not_configured' => 0];
        }
    }

    /** @return list<array{created:int, sent:int, failed:int, skipped:int, not_configured:int}> */
    private function deliverWhatsapp(PlatformMaintenanceWindow $window, array $tenant, string $event, string $eventKey, CarbonInterface $now): array
    {
        if (! (bool) config('services.platform_notifications.whatsapp_enabled', false)) {
            return [$this->finishWithoutTarget(
                $window,
                $eventKey,
                self::CHANNEL_WHATSAPP,
                'tenant:'.$tenant['id'].':consent-disabled',
                $tenant['id'],
                'Kanal WhatsApp belum mendapat consent operasional pada environment ini.',
                'not_configured',
            )];
        }

        $targets = $this->tenantWhatsappTargets($tenant['id']);
        if ($targets === []) {
            return [$this->finishWithoutTarget($window, $eventKey, self::CHANNEL_WHATSAPP, 'tenant:'.$tenant['id'].':no-contact', $tenant['id'], 'Kontak Superadmin Mitra belum tersedia.', 'skipped')];
        }

        $results = [];
        foreach ($targets as $target) {
            $delivery = $this->claim($window, $eventKey, self::CHANNEL_WHATSAPP, 'tenant:'.$tenant['id'].':user:'.$target['id'], $tenant['id']);
            if ($delivery === null) {
                continue;
            }

            $webhook = trim((string) config('services.platform_notifications.whatsapp_webhook', ''));
            if ($webhook === '') {
                $results[] = $this->finish($delivery, 'not_configured', 'Webhook WhatsApp platform belum dikonfigurasi.', null);
                continue;
            }

            try {
                $response = Http::timeout(15)->post($webhook, [
                    'to' => $target['phone'],
                    'message' => $this->eventBody($window, $event),
                    'source' => 'platform_maintenance',
                    'event' => $event,
                    'maintenance_id' => $window->getKey(),
                ]);
                $payload = $response->json();
                $sent = is_array($payload) ? ($payload['sent'] ?? null) : null;
                if (! $response->successful() || $sent !== true) {
                    $results[] = $this->finish($delivery, 'failed', 'Gateway WhatsApp melaporkan kegagalan pengiriman.', null);
                } else {
                    $results[] = $this->finish($delivery, 'sent', null, $now);
                }
            } catch (Throwable $e) {
                $this->fail($delivery, 'Gateway WhatsApp tidak dapat dihubungi.', $e);
                $results[] = $this->statusSummary('failed');
            }
        }

        return $results;
    }

    /** @return list<array{created:int, sent:int, failed:int, skipped:int, not_configured:int}> */
    private function deliverPush(PlatformMaintenanceWindow $window, array $tenant, string $event, string $eventKey, CarbonInterface $now): array
    {
        if (! (bool) config('services.platform_notifications.push_enabled', false)) {
            return [$this->finishWithoutTarget(
                $window,
                $eventKey,
                self::CHANNEL_PUSH,
                'tenant:'.$tenant['id'].':consent-disabled',
                $tenant['id'],
                'Kanal push belum mendapat consent operasional pada environment ini.',
                'not_configured',
            )];
        }

        $targets = $this->tenantPushTargets($tenant['id']);
        if ($targets === []) {
            return [$this->finishWithoutTarget($window, $eventKey, self::CHANNEL_PUSH, 'tenant:'.$tenant['id'].':no-opt-in', $tenant['id'], 'Belum ada perangkat yang memberikan izin push.', 'skipped')];
        }

        $results = [];
        foreach ($targets as $target) {
            $delivery = $this->claim($window, $eventKey, self::CHANNEL_PUSH, 'user:'.$target['id'], $tenant['id']);
            if ($delivery === null) {
                continue;
            }

            if (trim((string) config('services.webpush.public_key', '')) === ''
                || trim((string) config('services.webpush.private_key', '')) === '') {
                $results[] = $this->finish($delivery, 'not_configured', 'VAPID push platform belum dikonfigurasi.', null);
                continue;
            }

            try {
                $sent = $target['tenant']->run(function () use ($target, $window, $event): bool {
                    return app(\Modules\Notifikasi\Services\PushNotificationService::class)->send(
                        User::withoutGlobalScopes()->findOrFail($target['id']),
                        $this->eventTitle($window, $event),
                        $this->eventBody($window, $event),
                    );
                });
                $results[] = $this->finish(
                    $delivery,
                    $sent === true ? 'sent' : 'failed',
                    $sent === true ? null : 'Push notification tidak mengonfirmasi pengiriman.',
                    $sent === true ? $now : null,
                );
            } catch (Throwable $e) {
                $this->fail($delivery, 'Push notification gagal dikirim.', $e);
                $results[] = $this->statusSummary('failed');
            }
        }

        return $results;
    }

    /** @return list<array{id:int,phone:string}> */
    private function tenantWhatsappTargets(string $tenantId): array
    {
        $tenant = Tenant::query()->find($tenantId);
        if ($tenant === null) {
            return [];
        }

        if (! $this->tenantDatabaseExists($tenant)) {
            return [];
        }

        $wasInitialized = tenancy()->initialized;
        try {
            return $tenant->run(function (): array {
                return User::withoutGlobalScopes()
                    ->where('tenant_id', tenant()->getTenantKey())
                    ->whereNotNull('phone')
                    ->whereHas('roles', fn ($query) => $query->where('name', 'super_admin')->where('guard_name', 'web'))
                    ->get(['id', 'phone'])
                    ->map(fn (User $user): array => ['id' => (int) $user->getKey(), 'phone' => (string) $user->phone])
                    ->all();
            });
        } catch (Throwable $e) {
            Log::warning('platform_maintenance.contact_lookup_failed', ['tenant_id' => $tenantId, 'error' => $e->getMessage()]);

            return [];
        } finally {
            if (! $wasInitialized && tenancy()->initialized) {
                tenancy()->end();
            }
        }
    }

    /** @return list<array{id:int,tenant:Tenant}> */
    private function tenantPushTargets(string $tenantId): array
    {
        $tenant = Tenant::query()->find($tenantId);
        if ($tenant === null) {
            return [];
        }

        if (! $this->tenantDatabaseExists($tenant)) {
            return [];
        }

        $wasInitialized = tenancy()->initialized;
        try {
            return $tenant->run(function () use ($tenant): array {
                return PushSubscription::query()
                    ->with('user')
                    ->get()
                    ->filter(fn (PushSubscription $subscription): bool => $subscription->user !== null)
                    ->map(fn (PushSubscription $subscription): array => [
                        'id' => (int) $subscription->user_id,
                        'tenant' => $tenant,
                    ])
                    ->unique('id')
                    ->values()
                    ->all();
            });
        } catch (Throwable $e) {
            Log::warning('platform_maintenance.push_lookup_failed', ['tenant_id' => $tenantId, 'error' => $e->getMessage()]);

            return [];
        } finally {
            if (! $wasInitialized && tenancy()->initialized) {
                tenancy()->end();
            }
        }
    }

    private function tenantDatabaseExists(Tenant $tenant): bool
    {
        try {
            $database = $tenant->database();

            return $database->manager()->databaseExists((string) $database->getName());
        } catch (Throwable) {
            return false;
        }
    }

    private function claim(PlatformMaintenanceWindow $window, string $event, string $channel, string $recipientKey, ?string $tenantId): ?PlatformMaintenanceDelivery
    {
        $existing = PlatformMaintenanceDelivery::query()
            ->where('platform_maintenance_window_id', $window->getKey())
            ->where('event_key', $event)
            ->where('channel', $channel)
            ->where('recipient_key', $recipientKey)
            ->first();

        if ($existing !== null) {
            return in_array($existing->status, ['sent', 'failed', 'not_configured', 'skipped'], true) ? null : $existing;
        }

        try {
            return PlatformMaintenanceDelivery::query()->create([
                'platform_maintenance_window_id' => $window->getKey(),
                'event_key' => $event,
                'channel' => $channel,
                'recipient_key' => $recipientKey,
                'tenant_id' => $tenantId,
                'status' => 'processing',
            ]);
        } catch (QueryException) {
            return null;
        }
    }

    private function eventKey(PlatformMaintenanceWindow $window, string $event): string
    {
        $revision = max(1, (int) ($window->delivery_revision ?? 1));

        return $revision === 1 ? $event : $event.':r'.$revision;
    }

    /** @return array{created:int, sent:int, failed:int, skipped:int, not_configured:int} */
    private function finishWithoutTarget(PlatformMaintenanceWindow $window, string $event, string $channel, string $recipientKey, string $tenantId, string $reason, string $status): array
    {
        $delivery = $this->claim($window, $event, $channel, $recipientKey, $tenantId);
        if ($delivery === null) {
            return $this->emptySummary();
        }

        return $this->finish($delivery, $status, $reason, null);
    }

    /** @return array{created:int, sent:int, failed:int, skipped:int, not_configured:int} */
    private function finish(PlatformMaintenanceDelivery $delivery, string $status, ?string $reason, ?CarbonInterface $sentAt): array
    {
        $delivery->forceFill([
            'status' => $status,
            'failure_reason' => $reason,
            'sent_at' => $sentAt,
        ])->save();

        return $this->statusSummary($status);
    }

    private function fail(PlatformMaintenanceDelivery $delivery, string $reason, Throwable $exception): void
    {
        Log::warning('platform_maintenance.delivery_failed', ['delivery_id' => $delivery->getKey(), 'error' => $exception->getMessage()]);
        $this->finish($delivery, 'failed', $reason, null);
    }

    /** @return array{created:int, sent:int, failed:int, skipped:int, not_configured:int} */
    private function statusSummary(string $status): array
    {
        return [
            'created' => 1,
            'sent' => $status === 'sent' ? 1 : 0,
            'failed' => $status === 'failed' ? 1 : 0,
            'skipped' => $status === 'skipped' ? 1 : 0,
            'not_configured' => $status === 'not_configured' ? 1 : 0,
        ];
    }

    /** @return array{created:int, sent:int, failed:int, skipped:int, not_configured:int} */
    private function emptySummary(): array
    {
        return ['created' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0, 'not_configured' => 0];
    }

    private function eventTitle(PlatformMaintenanceWindow $window, string $event): string
    {
        return match ($event) {
            self::EVENT_REMINDER_24H => 'Pengingat 24 jam: '.$window->title,
            self::EVENT_REMINDER_1H => 'Pengingat 1 jam: '.$window->title,
            self::EVENT_CANCELLED => 'Pemeliharaan dibatalkan: '.$window->title,
            self::EVENT_RECOVERED => 'Layanan kembali normal: '.$window->service_label,
            self::EVENT_CHANGED => 'Perubahan jadwal: '.$window->title,
            default => 'Pemeliharaan terjadwal: '.$window->title,
        };
    }

    private function eventBody(PlatformMaintenanceWindow $window, string $event): string
    {
        $body = match ($event) {
            self::EVENT_REMINDER_24H => 'Pemeliharaan dimulai sekitar 24 jam lagi.',
            self::EVENT_REMINDER_1H => 'Pemeliharaan dimulai sekitar 1 jam lagi.',
            self::EVENT_CANCELLED => 'Jadwal pemeliharaan ini dibatalkan.',
            self::EVENT_RECOVERED => 'Layanan sudah dapat digunakan kembali.',
            self::EVENT_CHANGED => 'Jadwal atau informasi pemeliharaan mengalami perubahan.',
            default => 'Jadwal pemeliharaan telah diumumkan.',
        };

        $startsAt = $window->starts_at?->copy()->setTimezone('Asia/Jakarta');
        $endsAt = $window->ends_at?->copy()->setTimezone('Asia/Jakarta');

        return trim(implode("\n", array_filter([
            $body,
            'Layanan: '.$window->service_label,
            $startsAt !== null ? 'Mulai: '.$startsAt->format('d M Y H:i').' WIB' : null,
            $endsAt !== null ? 'Selesai: '.$endsAt->format('d M Y H:i').' WIB' : null,
            $window->description,
            $window->change_note !== null ? 'Catatan: '.$window->change_note : null,
            $window->cancellation_reason !== null ? 'Alasan: '.$window->cancellation_reason : null,
        ])));
    }
}
