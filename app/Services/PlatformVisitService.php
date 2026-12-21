<?php

namespace App\Services;

use App\Models\PlatformSupportTicket;
use App\Models\PlatformVisitReport;
use App\Models\PlatformVisitSchedule;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlatformVisitService
{
    public function request(array $data, int $actorId): PlatformVisitSchedule
    {
        return $this->create([
            ...$data,
            'scheduled_at' => null,
            'status' => 'waiting_contact',
        ], $actorId);
    }

    public function create(array $data, int $actorId): PlatformVisitSchedule
    {
        return DB::connection($this->centralConnection())->transaction(function () use ($data, $actorId): PlatformVisitSchedule {
            $scheduledAt = filled($data['scheduled_at'] ?? null)
                ? Carbon::parse($data['scheduled_at'])
                : null;
            $createdByCentralUserId = array_key_exists('created_by_user_id', $data)
                ? $data['created_by_user_id']
                : $actorId;
            $createdByTenantUserId = $data['created_by_tenant_user_id'] ?? null;
            $historyActorId = $createdByTenantUserId ?? $createdByCentralUserId ?? $actorId;
            $actorScope = $createdByTenantUserId === null ? 'central' : 'tenant';
            $actorSnapshot = $data['created_by_tenant_user_snapshot'] ?? null;

            if ($scheduledAt === null && ($data['status'] ?? 'waiting_contact') !== 'waiting_contact') {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'Tanggal wajib diisi untuk kunjungan yang sudah dijadwalkan.',
                ]);
            }

            if ($scheduledAt !== null) {
                $day = $scheduledAt->copy()->startOfDay();
                $occupied = PlatformVisitSchedule::query()
                    ->whereBetween('scheduled_at', [$day, $day->copy()->endOfDay()])
                    ->whereNotIn('status', ['cancelled', 'completed'])
                    ->lockForUpdate()
                    ->exists();

                if ($occupied) {
                    throw ValidationException::withMessages([
                        'scheduled_at' => 'Tanggal ini sudah memiliki kunjungan terjadwal.',
                    ]);
                }
            }

            $visit = PlatformVisitSchedule::query()->create([
                'tenant_id' => $data['tenant_id'],
                'type' => $data['type'],
                'scheduled_at' => $scheduledAt,
                'original_scheduled_at' => $scheduledAt,
                'status' => $data['status'] ?? 'waiting_contact',
                'officer_user_id' => $data['officer_user_id'] ?? null,
                'superadmin_contact' => $data['superadmin_contact'] ?? null,
                'needs' => $data['needs'] ?? [],
                'location' => $data['location'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by_user_id' => $createdByCentralUserId,
                'created_by_tenant_user_id' => $createdByTenantUserId,
                'created_by_tenant_user_snapshot' => $actorSnapshot,
                'change_history' => [[
                    'event' => $actorScope === 'tenant' ? 'request_created' : 'created',
                    'actor_scope' => $actorScope,
                    'actor_user_id' => $historyActorId,
                    'actor_snapshot' => $actorSnapshot,
                    'recorded_at' => now()->toIso8601String(),
                    'reason' => null,
                    'details' => [],
                ]],
            ]);

            if ($actorScope === 'central') {
                $this->auditCentralAction('platform.visit.created', (int) $historyActorId, $visit, [
                    'visit_id' => $visit->getKey(),
                    'status' => $visit->status,
                ]);
            }

            return $visit;
        });
    }

    public function reschedule(PlatformVisitSchedule $visit, string $newDate, int $actorId, ?string $reason = null): PlatformVisitSchedule
    {
        return DB::connection($this->centralConnection())->transaction(function () use ($visit, $newDate, $actorId, $reason): PlatformVisitSchedule {
            $visit = PlatformVisitSchedule::query()->whereKey($visit->getKey())->lockForUpdate()->firstOrFail();
            if (! in_array($visit->status, ['scheduled', 'coordinating'], true)) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'Hanya kunjungan terjadwal atau dalam koordinasi yang dapat dijadwalkan ulang.',
                ]);
            }

            $new = Carbon::parse($newDate);

            $visit->forceFill([
                'pending_scheduled_at' => $new,
                'status' => 'coordinating',
                'notes' => trim(($visit->notes ? $visit->notes."\n" : '').($reason ? 'Jadwal diubah: '.$reason : 'Jadwal dikonfirmasi ulang.')),
                'change_history' => $this->appendHistory($visit, 'rescheduled', $actorId, $reason, [
                    'from' => $visit->scheduled_at?->toIso8601String(),
                    'to' => $new->toIso8601String(),
                ]),
            ])->save();

            $this->auditCentralAction('platform.visit.rescheduled', $actorId, $visit, [
                'visit_id' => $visit->getKey(),
                'status' => $visit->status,
            ]);

            return $visit->fresh();
        });
    }

    public function confirm(PlatformVisitSchedule $visit, int $actorId): PlatformVisitSchedule
    {
        return DB::connection($this->centralConnection())->transaction(function () use ($visit, $actorId): PlatformVisitSchedule {
            $visit = PlatformVisitSchedule::query()->whereKey($visit->getKey())->lockForUpdate()->firstOrFail();
            if ($visit->status !== 'coordinating') {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'Hanya kunjungan dalam koordinasi yang dapat dikonfirmasi.',
                ]);
            }

            $new = $visit->pending_scheduled_at?->copy() ?? $visit->scheduled_at?->copy();
            if ($new === null) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'Tanggal kunjungan wajib ditetapkan sebelum konfirmasi.',
                ]);
            }

            if ($visit->pending_scheduled_at !== null) {
                $day = $new->copy()->startOfDay();
                $occupied = PlatformVisitSchedule::query()
                    ->whereKeyNot($visit->getKey())
                    ->whereBetween('scheduled_at', [$day, $day->copy()->endOfDay()])
                    ->whereNotIn('status', ['cancelled', 'completed'])
                    ->lockForUpdate()
                    ->exists();

                if ($occupied) {
                    throw ValidationException::withMessages([
                        'scheduled_at' => 'Tanggal pengganti sudah memiliki kunjungan terkonfirmasi.',
                    ]);
                }
            }

            $visit->forceFill([
                'scheduled_at' => $new,
                'pending_scheduled_at' => null,
                'status' => 'scheduled',
                'officer_user_id' => $visit->officer_user_id ?? $actorId,
                'change_history' => $this->appendHistory($visit, 'schedule_confirmed', $actorId, null, [
                    'scheduled_at' => $new->toIso8601String(),
                ]),
            ])->save();

            $this->auditCentralAction('platform.visit.confirmed', $actorId, $visit, [
                'visit_id' => $visit->getKey(),
                'status' => $visit->status,
            ]);

            return $visit->fresh();
        });
    }

    public function cancel(PlatformVisitSchedule $visit, int $actorId, string $reason, ?array $tenantActor = null): PlatformVisitSchedule
    {
        return DB::connection($this->centralConnection())->transaction(function () use ($visit, $actorId, $reason, $tenantActor): PlatformVisitSchedule {
            $visit = PlatformVisitSchedule::query()->whereKey($visit->getKey())->lockForUpdate()->firstOrFail();
            if (in_array($visit->status, ['cancelled', 'completed'], true)
                || ($tenantActor !== null && $visit->status !== 'waiting_contact')) {
                throw ValidationException::withMessages([
                    'reason' => 'Kunjungan ini tidak dapat dibatalkan pada status saat ini.',
                ]);
            }

            $visit->forceFill([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancelled_by_user_id' => $tenantActor === null ? $actorId : null,
                'cancelled_by_tenant_user_id' => $tenantActor['id'] ?? null,
                'cancelled_by_tenant_user_snapshot' => $tenantActor === null ? null : $tenantActor,
                'cancellation_reason' => $reason,
                'change_history' => $this->appendHistory(
                    $visit,
                    'cancelled',
                    $actorId,
                    $reason,
                    [],
                    $tenantActor === null ? 'central' : 'tenant',
                    $tenantActor,
                ),
            ])->save();

            if ($tenantActor === null) {
                $this->auditCentralAction('platform.visit.cancelled', $actorId, $visit, [
                    'visit_id' => $visit->getKey(),
                    'status' => $visit->status,
                ]);
            }

            return $visit->fresh();
        });
    }

    public function report(PlatformVisitSchedule $visit, int $actorId, array $report): PlatformVisitReport
    {
        return DB::connection($this->centralConnection())->transaction(function () use ($visit, $actorId, $report): PlatformVisitReport {
            $visit = PlatformVisitSchedule::query()->whereKey($visit->getKey())->lockForUpdate()->firstOrFail();
            if ($visit->status !== 'scheduled') {
                throw ValidationException::withMessages([
                    'report' => 'Laporan hanya dapat disimpan untuk kunjungan yang terjadwal.',
                ]);
            }

            $payload = PlatformVisitReport::on($this->centralConnection())->create([
                'platform_visit_schedule_id' => $visit->getKey(),
                'tenant_id' => $visit->tenant_id,
                'created_by_user_id' => $actorId,
                'objective' => $report['objective'] ?? null,
                'activities' => $report['activities'] ?? [],
                'results' => $report['results'] ?? [],
                'follow_up' => $report['follow_up'] ?? [],
                'documentation' => $report['documentation'] ?? [],
                'reported_at' => now(),
            ]);

            $visit->forceFill([
                'status' => 'completed',
                'completed_at' => now(),
                'change_history' => $this->appendHistory($visit, 'completed', $actorId, null, [
                    'report_id' => $payload->getKey(),
                ]),
            ])->save();

            $this->auditCentralAction('platform.visit.reported', $actorId, $visit, [
                'visit_id' => $visit->getKey(),
                'report_id' => $payload->getKey(),
                'status' => $visit->status,
            ]);

            return $payload;
        });
    }

    public function createFollowUpTicket(PlatformVisitSchedule $visit, int $actorId, array $data): PlatformSupportTicket
    {
        return DB::connection($this->centralConnection())->transaction(function () use ($visit, $actorId, $data): PlatformSupportTicket {
            $visit = PlatformVisitSchedule::query()->whereKey($visit->getKey())->lockForUpdate()->firstOrFail();
            if ($visit->status !== 'completed' || $visit->support_ticket_id !== null) {
                throw ValidationException::withMessages([
                    'follow_up' => 'Tiket tindak lanjut hanya dapat dibuat satu kali setelah kunjungan selesai.',
                ]);
            }

            $ticket = PlatformSupportTicket::query()->create([
                'ticket_number' => 'VIS-'.strtoupper(substr(bin2hex(random_bytes(6)), 0, 10)),
                'tenant_id' => $visit->tenant_id,
                'created_by_user_id' => $actorId,
                'category' => 'teknis',
                'impact' => $data['impact'] ?? 'sebagian_terhambat',
                'priority' => $data['priority'] ?? 'normal',
                'subject' => $data['subject'] ?? 'Tindak lanjut kunjungan pendampingan',
                'description' => $data['description'] ?? 'Tindak lanjut dari kunjungan pendampingan.',
                'status' => 'open',
            ]);

            $visit->forceFill([
                'support_ticket_id' => $ticket->getKey(),
                'change_history' => $this->appendHistory($visit, 'follow_up_ticket_created', $actorId, null, [
                    'ticket_id' => $ticket->getKey(),
                ]),
            ])->save();

            $this->auditCentralAction('platform.visit.follow_up_ticket_created', $actorId, $visit, [
                'visit_id' => $visit->getKey(),
                'ticket_id' => $ticket->getKey(),
            ]);

            return $ticket;
        });
    }

    private function auditCentralAction(string $action, int $actorId, PlatformVisitSchedule $visit, array $metadata): void
    {
        $actor = User::on($this->centralConnection())
            ->withoutGlobalScopes()
            ->whereNull('tenant_id')
            ->findOrFail($actorId);

        app(AuditLogger::class)->log($action, $actor, $visit, $metadata);
    }

    private function centralConnection(): string
    {
        return (string) config('tenancy.database.central_connection', config('database.default'));
    }

    /**
     * @param  array<string, scalar|null>  $details
     * @return list<array<string, mixed>>
     */
    private function appendHistory(
        PlatformVisitSchedule $visit,
        string $event,
        int $actorId,
        ?string $reason,
        array $details = [],
        string $actorScope = 'central',
        ?array $actorSnapshot = null,
    ): array {
        $history = is_array($visit->change_history) ? $visit->change_history : [];
        $history[] = [
            'event' => $event,
            'actor_scope' => $actorScope,
            'actor_user_id' => $actorId,
            'actor_snapshot' => $actorSnapshot,
            'recorded_at' => now()->toIso8601String(),
            'reason' => $reason !== null ? trim($reason) : null,
            'details' => $details,
        ];

        return array_values($history);
    }
}
