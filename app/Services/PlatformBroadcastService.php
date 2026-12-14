<?php

namespace App\Services;

use App\Jobs\DeliverPlatformBroadcastJob;
use App\Models\PlatformAnnouncement;
use App\Models\PlatformBroadcast;
use App\Models\PlatformBroadcastDelivery;
use App\Models\PushSubscription;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlatformBroadcastAccess;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use LogicException;
use Modules\Notifikasi\Services\PushNotificationService;
use Throwable;

/** Delivery broadcast pusat: inbox, WhatsApp, dan push opt-in. */
class PlatformBroadcastService
{
    /** @return array{created:int, sent:int, failed:int, skipped:int, not_configured:int} */
    public function publish(
        PlatformBroadcast $broadcast,
        User $operator,
        ?string $manualWhatsapp = null,
        bool $queueDelivery = false,
        bool $confirmed = false,
    ): array {
        $this->assertCanSend($operator);
        $this->assertValidAudience($broadcast);

        if (! $confirmed) {
            throw ValidationException::withMessages([
                'confirm_recipient' => 'Penerbitan broadcast memerlukan konfirmasi penerima dan isi pesan.',
            ]);
        }

        if ($broadcast->status !== PlatformBroadcast::STATUS_DRAFT) {
            throw new LogicException('Broadcast hanya dapat diterbitkan dari status draf.');
        }

        $manualWhatsapp = $this->normalizeManualWhatsapp($manualWhatsapp);
        $channels = $this->channels($broadcast);

        if ($manualWhatsapp !== null && ! in_array(PlatformBroadcast::CHANNEL_WHATSAPP, $channels, true)) {
            throw ValidationException::withMessages([
                'manual_whatsapp' => 'Nomor manual hanya dapat digunakan bersama kanal WhatsApp.',
            ]);
        }

        $now = CarbonImmutable::now((string) config('app.timezone', 'UTC'));

        DB::transaction(function () use ($broadcast, $operator, $channels, $now): void {
            $broadcast->forceFill([
                'status' => PlatformBroadcast::STATUS_PUBLISHED,
                'channels' => $channels,
                'confirmed_by_user_id' => $operator->getAuthIdentifier(),
                'confirmed_at' => $now,
                'published_by_user_id' => $operator->getAuthIdentifier(),
                'published_at' => $now,
                'updated_by_user_id' => $operator->getAuthIdentifier(),
            ])->save();

            if (in_array(PlatformBroadcast::CHANNEL_INBOX, $channels, true)
                && $broadcast->platform_announcement_id === null) {
                $announcement = PlatformAnnouncement::query()->create([
                    'target_scope' => $broadcast->target_scope,
                    'tenant_id' => $broadcast->target_scope === PlatformBroadcast::TARGET_TENANT
                        ? $broadcast->tenant_id
                        : null,
                    'title' => $broadcast->title,
                    'body' => $broadcast->body,
                    'category' => $broadcast->category,
                    'priority' => $broadcast->priority,
                    'status' => 'published',
                    'published_at' => $now,
                    'created_by_user_id' => $broadcast->created_by_user_id,
                    'updated_by_user_id' => $operator->getAuthIdentifier(),
                    'published_by_user_id' => $operator->getAuthIdentifier(),
                ]);

                $broadcast->forceFill(['platform_announcement_id' => $announcement->getKey()])->save();
            }
        });

        if ($queueDelivery) {
            DeliverPlatformBroadcastJob::dispatch((int) $broadcast->getKey(), $manualWhatsapp);

            return $this->emptySummary();
        }

        return $this->dispatch($broadcast->fresh(), $manualWhatsapp, $now);
    }

    public function withdraw(PlatformBroadcast $broadcast, User $operator): void
    {
        $this->assertCanSend($operator);

        if ($broadcast->status !== PlatformBroadcast::STATUS_PUBLISHED) {
            throw new LogicException('Hanya broadcast terbit yang dapat ditarik.');
        }

        DB::transaction(function () use ($broadcast, $operator): void {
            $broadcast->forceFill([
                'status' => PlatformBroadcast::STATUS_WITHDRAWN,
                'updated_by_user_id' => $operator->getAuthIdentifier(),
            ])->save();

            if ($broadcast->announcement !== null) {
                $broadcast->announcement->forceFill([
                    'status' => 'draft',
                    'published_by_user_id' => null,
                    'updated_by_user_id' => $operator->getAuthIdentifier(),
                ])->save();
            }
        });
    }

    /** @return array{created:int, sent:int, failed:int, skipped:int, not_configured:int} */
    public function dispatch(
        PlatformBroadcast $broadcast,
        ?string $manualWhatsapp = null,
        ?CarbonInterface $now = null,
    ): array {
        if ($broadcast->status !== PlatformBroadcast::STATUS_PUBLISHED) {
            throw new LogicException('Broadcast harus berstatus terbit sebelum dikirim.');
        }

        $this->assertValidAudience($broadcast);

        $manualWhatsapp = $this->normalizeManualWhatsapp($manualWhatsapp);
        $now ??= CarbonImmutable::now((string) config('app.timezone', 'UTC'));
        $summary = $this->emptySummary();
        $eventKey = 'published';
        $tenants = $this->audienceTenants($broadcast);
        $announcementId = $broadcast->platform_announcement_id;

        foreach ($tenants as $tenant) {
            foreach ($this->channels($broadcast) as $channel) {
                $results = match ($channel) {
                    PlatformBroadcast::CHANNEL_INBOX => [
                        $this->deliverInbox($broadcast, $tenant, $eventKey, $announcementId, $now),
                    ],
                    PlatformBroadcast::CHANNEL_WHATSAPP => $this->deliverWhatsapp($broadcast, $tenant, $eventKey, $now),
                    PlatformBroadcast::CHANNEL_PUSH => $this->deliverPush($broadcast, $tenant, $eventKey, $now),
                    default => [],
                };

                foreach ($results as $result) {
                    $this->addSummary($summary, $result);
                }
            }
        }

        if ($manualWhatsapp !== null && in_array(PlatformBroadcast::CHANNEL_WHATSAPP, $this->channels($broadcast), true)) {
            $this->addSummary(
                $summary,
                $this->deliverManualWhatsapp($broadcast, $eventKey, $manualWhatsapp, $now),
            );
        }

        return $summary;
    }

    public function assertCanSend(User $operator): void
    {
        abort_unless(PlatformBroadcastAccess::can($operator), 403);
    }

    private function assertValidAudience(PlatformBroadcast $broadcast): void
    {
        if (! in_array($broadcast->target_scope, [PlatformBroadcast::TARGET_ALL, PlatformBroadcast::TARGET_TENANT], true)) {
            throw ValidationException::withMessages([
                'target_scope' => 'Penerima broadcast tidak valid.',
            ]);
        }

        if ($broadcast->target_scope === PlatformBroadcast::TARGET_TENANT
            && ! filled($broadcast->tenant_id)) {
            throw ValidationException::withMessages([
                'tenant_id' => 'Pesantren penerima broadcast wajib dipilih.',
            ]);
        }
    }

    /** @return list<array{id:string,name:string}> */
    private function audienceTenants(PlatformBroadcast $broadcast): array
    {
        if ($broadcast->target_scope === PlatformBroadcast::TARGET_TENANT) {
            $tenant = Tenant::query()->find($broadcast->tenant_id);

            return $tenant === null
                ? []
                : [['id' => (string) $tenant->getKey(), 'name' => (string) $tenant->name]];
        }

        return Tenant::query()
            ->whereIn('status', ['active', 'suspended'])
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(fn (Tenant $tenant): array => [
                'id' => (string) $tenant->getKey(),
                'name' => (string) $tenant->name,
            ])
            ->all();
    }

    /** @return list<string> */
    private function channels(PlatformBroadcast $broadcast): array
    {
        $channels = array_values(array_intersect(
            [
                PlatformBroadcast::CHANNEL_INBOX,
                PlatformBroadcast::CHANNEL_WHATSAPP,
                PlatformBroadcast::CHANNEL_PUSH,
            ],
            array_map('strval', (array) $broadcast->channels),
        ));

        return $channels === []
            ? [PlatformBroadcast::CHANNEL_INBOX, PlatformBroadcast::CHANNEL_WHATSAPP]
            : $channels;
    }

    /** @return array{created:int, sent:int, failed:int, skipped:int, not_configured:int} */
    private function deliverInbox(
        PlatformBroadcast $broadcast,
        array $tenant,
        string $eventKey,
        ?int $announcementId,
        CarbonInterface $now,
    ): array {
        if ($announcementId === null) {
            return $this->statusSummary('not_configured');
        }

        $delivery = $this->claim($broadcast, $eventKey, PlatformBroadcast::CHANNEL_INBOX, 'tenant:'.$tenant['id'], $tenant['id'], $announcementId);
        if ($delivery === null) {
            return $this->emptySummary();
        }

        return $this->finish($delivery, 'sent', null, $now);
    }

    /** @return list<array{created:int, sent:int, failed:int, skipped:int, not_configured:int}> */
    private function deliverWhatsapp(PlatformBroadcast $broadcast, array $tenant, string $eventKey, CarbonInterface $now): array
    {
        if (! (bool) config('services.platform_notifications.whatsapp_enabled', false)) {
            return [$this->finishWithoutTarget(
                $broadcast,
                $eventKey,
                'tenant:'.$tenant['id'].':consent-disabled',
                $tenant['id'],
                'Kanal WhatsApp belum mendapat consent operasional pada environment ini.',
                'not_configured',
            )];
        }

        $targets = $this->tenantWhatsappTargets($tenant['id']);
        if ($targets === []) {
            return [$this->finishWithoutTarget(
                $broadcast,
                $eventKey,
                'tenant:'.$tenant['id'].':no-contact',
                $tenant['id'],
                'Kontak Superadmin Mitra belum tersedia.',
                'skipped',
            )];
        }

        $results = [];
        foreach ($targets as $target) {
            $results[] = $this->deliverWhatsappTarget(
                $broadcast,
                $eventKey,
                'tenant:'.$tenant['id'].':user:'.$target['id'],
                $tenant['id'],
                $target['phone'],
                $now,
            );
        }

        return $results;
    }

    /** @return array{created:int, sent:int, failed:int, skipped:int, not_configured:int} */
    private function deliverManualWhatsapp(
        PlatformBroadcast $broadcast,
        string $eventKey,
        string $phone,
        CarbonInterface $now,
    ): array {
        return $this->deliverWhatsappTarget(
            $broadcast,
            $eventKey,
            'manual:one-time',
            $broadcast->target_scope === PlatformBroadcast::TARGET_TENANT ? $broadcast->tenant_id : null,
            $phone,
            $now,
        );
    }

    /** @return array{created:int, sent:int, failed:int, skipped:int, not_configured:int} */
    private function deliverWhatsappTarget(
        PlatformBroadcast $broadcast,
        string $eventKey,
        string $recipientKey,
        ?string $tenantId,
        string $phone,
        CarbonInterface $now,
    ): array {
        $delivery = $this->claim($broadcast, $eventKey, PlatformBroadcast::CHANNEL_WHATSAPP, $recipientKey, $tenantId);
        if ($delivery === null) {
            return $this->emptySummary();
        }

        $webhook = trim((string) config('services.platform_notifications.whatsapp_webhook', ''));
        if ($webhook === '') {
            return $this->finish($delivery, 'not_configured', 'Webhook WhatsApp platform belum dikonfigurasi.', null);
        }

        try {
            $response = Http::timeout(15)->post($webhook, [
                'to' => $phone,
                'message' => $broadcast->body,
                'source' => 'platform_broadcast',
                'broadcast_id' => $broadcast->getKey(),
            ]);
            $payload = $response->json();
            $sent = is_array($payload) ? ($payload['sent'] ?? null) : null;

            return $this->finish(
                $delivery,
                $response->successful() && $sent === true ? 'sent' : 'failed',
                $response->successful() && $sent === true ? null : 'Gateway WhatsApp melaporkan kegagalan pengiriman.',
                $response->successful() && $sent === true ? $now : null,
            );
        } catch (Throwable $exception) {
            Log::warning('platform_broadcast.delivery_failed', [
                'delivery_id' => $delivery->getKey(),
                'error' => $exception->getMessage(),
            ]);

            return $this->finish($delivery, 'failed', 'Gateway WhatsApp tidak dapat dihubungi.', null);
        }
    }

    /** @return list<array{created:int, sent:int, failed:int, skipped:int, not_configured:int}> */
    private function deliverPush(PlatformBroadcast $broadcast, array $tenant, string $eventKey, CarbonInterface $now): array
    {
        if (! (bool) config('services.platform_notifications.push_enabled', false)) {
            return [$this->finishWithoutTarget(
                $broadcast,
                $eventKey,
                'tenant:'.$tenant['id'].':consent-disabled',
                $tenant['id'],
                'Kanal push belum mendapat consent operasional pada environment ini.',
                'not_configured',
            )];
        }

        $targets = $this->tenantPushTargets($tenant['id']);
        if ($targets === []) {
            return [$this->finishWithoutTarget(
                $broadcast,
                $eventKey,
                'tenant:'.$tenant['id'].':no-opt-in',
                $tenant['id'],
                'Belum ada perangkat yang memberikan izin push.',
                'skipped',
            )];
        }

        $results = [];
        foreach ($targets as $target) {
            $recipientKey = 'tenant:'.$tenant['id'].':user:'.$target['id'];
            $delivery = $this->claim($broadcast, $eventKey, PlatformBroadcast::CHANNEL_PUSH, $recipientKey, $tenant['id']);
            if ($delivery === null) {
                continue;
            }

            if (trim((string) config('services.webpush.public_key', '')) === ''
                || trim((string) config('services.webpush.private_key', '')) === '') {
                $results[] = $this->finish($delivery, 'not_configured', 'VAPID push platform belum dikonfigurasi.', null);
                continue;
            }

            try {
                $sent = $target['tenant']->run(function () use ($target, $broadcast): bool {
                    return app(PushNotificationService::class)->send(
                        User::withoutGlobalScopes()->findOrFail($target['id']),
                        $broadcast->title,
                        $broadcast->body,
                    );
                });
                $results[] = $this->finish(
                    $delivery,
                    $sent === true ? 'sent' : 'failed',
                    $sent === true ? null : 'Push notification tidak mengonfirmasi pengiriman.',
                    $sent === true ? $now : null,
                );
            } catch (Throwable $exception) {
                Log::warning('platform_broadcast.push_failed', [
                    'delivery_id' => $delivery->getKey(),
                    'error' => $exception->getMessage(),
                ]);
                $results[] = $this->finish($delivery, 'failed', 'Push notification gagal dikirim.', null);
            }
        }

        return $results;
    }

    /** @return list<array{id:int,phone:string}> */
    private function tenantWhatsappTargets(string $tenantId): array
    {
        $tenant = Tenant::query()->find($tenantId);
        if ($tenant === null || ! $this->tenantDatabaseExists($tenant)) {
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
        } catch (Throwable $exception) {
            Log::warning('platform_broadcast.contact_lookup_failed', ['tenant_id' => $tenantId, 'error' => $exception->getMessage()]);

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
        if ($tenant === null || ! $this->tenantDatabaseExists($tenant)) {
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
        } catch (Throwable $exception) {
            Log::warning('platform_broadcast.push_lookup_failed', ['tenant_id' => $tenantId, 'error' => $exception->getMessage()]);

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

    private function claim(
        PlatformBroadcast $broadcast,
        string $eventKey,
        string $channel,
        string $recipientKey,
        ?string $tenantId,
        ?int $announcementId = null,
    ): ?PlatformBroadcastDelivery {
        $existing = PlatformBroadcastDelivery::query()
            ->where('platform_broadcast_id', $broadcast->getKey())
            ->where('event_key', $eventKey)
            ->where('channel', $channel)
            ->where('recipient_key', $recipientKey)
            ->first();

        if ($existing !== null) {
            return null;
        }

        try {
            return PlatformBroadcastDelivery::query()->create([
                'platform_broadcast_id' => $broadcast->getKey(),
                'platform_announcement_id' => $announcementId ?? $broadcast->platform_announcement_id,
                'event_key' => $eventKey,
                'channel' => $channel,
                'recipient_key' => $recipientKey,
                'tenant_id' => $tenantId,
                'status' => 'processing',
            ]);
        } catch (QueryException) {
            return null;
        }
    }

    /** @return array{created:int, sent:int, failed:int, skipped:int, not_configured:int} */
    private function finishWithoutTarget(
        PlatformBroadcast $broadcast,
        string $eventKey,
        string $recipientKey,
        ?string $tenantId,
        string $reason,
        string $status,
    ): array {
        $delivery = $this->claim($broadcast, $eventKey, PlatformBroadcast::CHANNEL_WHATSAPP, $recipientKey, $tenantId);
        if ($delivery === null) {
            return $this->emptySummary();
        }

        return $this->finish($delivery, $status, $reason, null);
    }

    /** @return array{created:int, sent:int, failed:int, skipped:int, not_configured:int} */
    private function finish(PlatformBroadcastDelivery $delivery, string $status, ?string $reason, ?CarbonInterface $sentAt): array
    {
        $delivery->forceFill([
            'status' => $status,
            'failure_reason' => $reason,
            'sent_at' => $sentAt,
        ])->save();

        return $this->statusSummary($status);
    }

    private function normalizeManualWhatsapp(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        if (! preg_match('/^[1-9][0-9]{7,19}$/', $digits)) {
            throw ValidationException::withMessages([
                'manual_whatsapp' => 'Nomor WhatsApp manual tidak valid.',
            ]);
        }

        return $digits;
    }

    /** @param array{created:int, sent:int, failed:int, skipped:int, not_configured:int} $summary */
    /** @param array{created:int, sent:int, failed:int, skipped:int, not_configured:int} $result */
    private function addSummary(array &$summary, array $result): void
    {
        foreach ($summary as $key => $_) {
            $summary[$key] += (int) ($result[$key] ?? 0);
        }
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
}
