<?php

namespace App\Services;

use App\Models\PlatformMaintenanceWindow;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use LogicException;

class PlatformMaintenanceService
{
    public function createDraft(array $attributes, ?User $actor = null): PlatformMaintenanceWindow
    {
        return DB::connection($this->centralConnection())->transaction(function () use ($attributes, $actor): PlatformMaintenanceWindow {
            $attributes = $this->prepareDraftAttributes($attributes);
            $attributes['status'] = PlatformMaintenanceWindow::STATUS_DRAFT;
            $attributes['channels'] = $this->normalizeChannels($attributes['channels'] ?? null);
            $attributes['created_by_user_id'] = $actor?->getKey() ?? ($attributes['created_by_user_id'] ?? null);
            $attributes['updated_by_user_id'] = $actor?->getKey() ?? ($attributes['updated_by_user_id'] ?? null);
            $window = PlatformMaintenanceWindow::query()->create($attributes);
            $this->auditAction('platform.maintenance.draft_created', $actor, $window, [
                'window_id' => $window->getKey(),
                'status' => $window->status,
            ]);

            return $window;
        });
    }

    /** @return array<string, mixed> */
    public function prepareDraftAttributes(array $attributes): array
    {
        $scope = $attributes['target_scope'] ?? PlatformMaintenanceWindow::TARGET_ALL;

        if (! in_array($scope, [PlatformMaintenanceWindow::TARGET_ALL, PlatformMaintenanceWindow::TARGET_TENANT], true)) {
            throw ValidationException::withMessages([
                'target_scope' => 'Penerima pemeliharaan tidak valid.',
            ]);
        }

        if ($scope === PlatformMaintenanceWindow::TARGET_ALL) {
            $attributes['tenant_id'] = null;
        } else {
            $tenantId = $attributes['tenant_id'] ?? null;

            if (! $tenantId || ! Tenant::query()->whereKey($tenantId)->exists()) {
                throw ValidationException::withMessages([
                    'tenant_id' => 'Pesantren penerima tidak ditemukan.',
                ]);
            }

            $attributes['tenant_id'] = $tenantId;
        }

        if (($attributes['starts_at'] ?? null) !== null && ($attributes['ends_at'] ?? null) !== null) {
            $startsAt = $this->asCarbon($attributes['starts_at']);
            $endsAt = $this->asCarbon($attributes['ends_at']);

            if ($endsAt->lessThanOrEqualTo($startsAt)) {
                throw ValidationException::withMessages([
                    'ends_at' => 'Waktu selesai harus setelah waktu mulai.',
                ]);
            }
        }

        return $attributes;
    }

    /**
     * Validasi perubahan pada jadwal yang sudah diumumkan.
     *
     * Draf boleh disimpan tanpa waktu lengkap, tetapi status scheduled harus
     * selalu mempertahankan waktu mulai/selesai agar reminder dan delivery
     * tidak kehilangan target waktunya.
     *
     * @return array<string, mixed>
     */
    public function prepareScheduledAttributes(array $attributes): array
    {
        $attributes = $this->prepareDraftAttributes($attributes);
        $errors = [];

        if (($attributes['starts_at'] ?? null) === null || $attributes['starts_at'] === '') {
            $errors['starts_at'] = 'Waktu mulai wajib dipertahankan pada jadwal terjadwal.';
        }

        if (($attributes['ends_at'] ?? null) === null || $attributes['ends_at'] === '') {
            $errors['ends_at'] = 'Waktu selesai wajib dipertahankan pada jadwal terjadwal.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        if ($this->asCarbon($attributes['starts_at'])->lessThanOrEqualTo(now())) {
            throw ValidationException::withMessages([
                'starts_at' => 'Jadwal terjadwal harus tetap berada di masa depan.',
            ]);
        }

        return $attributes;
    }

    public function schedule(PlatformMaintenanceWindow $window, ?User $actor = null): PlatformMaintenanceWindow
    {
        return DB::connection($this->centralConnection())->transaction(function () use ($window, $actor): PlatformMaintenanceWindow {
            $window = PlatformMaintenanceWindow::query()->whereKey($window->getKey())->lockForUpdate()->firstOrFail();
            if ($window->status === PlatformMaintenanceWindow::STATUS_SCHEDULED) {
                return $window;
            }

            $this->assertTransition($window, PlatformMaintenanceWindow::STATUS_DRAFT);
            if (! $window->starts_at || ! $window->ends_at) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Jadwal mulai dan selesai wajib diisi sebelum diumumkan.',
                ]);
            }

            if ($window->starts_at->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Waktu mulai harus berada di masa depan sebelum jadwal diumumkan.',
                ]);
            }

            $window->forceFill([
                'status' => PlatformMaintenanceWindow::STATUS_SCHEDULED,
                'announced_at' => $window->announced_at ?? now(),
                'updated_by_user_id' => $actor?->getKey(),
            ])->save();
            $this->auditAction('platform.maintenance.scheduled', $actor, $window, [
                'window_id' => $window->getKey(),
                'status' => $window->status,
            ]);

            return $window->fresh();
        });
    }

    public function start(PlatformMaintenanceWindow $window, ?User $actor = null): PlatformMaintenanceWindow
    {
        return DB::connection($this->centralConnection())->transaction(function () use ($window, $actor): PlatformMaintenanceWindow {
            $window = PlatformMaintenanceWindow::query()->whereKey($window->getKey())->lockForUpdate()->firstOrFail();
            if ($window->status === PlatformMaintenanceWindow::STATUS_ACTIVE) {
                return $window;
            }

            $this->assertTransition($window, PlatformMaintenanceWindow::STATUS_SCHEDULED);
            $window->forceFill([
                'status' => PlatformMaintenanceWindow::STATUS_ACTIVE,
                'started_at' => $window->started_at ?? now(),
                'updated_by_user_id' => $actor?->getKey(),
            ])->save();
            $this->auditAction('platform.maintenance.started', $actor, $window, [
                'window_id' => $window->getKey(),
                'status' => $window->status,
            ]);

            return $window->fresh();
        });
    }

    public function cancel(PlatformMaintenanceWindow $window, ?User $actor = null, string $reason = ''): PlatformMaintenanceWindow
    {
        return DB::connection($this->centralConnection())->transaction(function () use ($window, $actor, $reason): PlatformMaintenanceWindow {
            $window = PlatformMaintenanceWindow::query()->whereKey($window->getKey())->lockForUpdate()->firstOrFail();
            if ($window->status === PlatformMaintenanceWindow::STATUS_CANCELLED) {
                return $window;
            }

            $this->assertTransition($window, PlatformMaintenanceWindow::STATUS_DRAFT, PlatformMaintenanceWindow::STATUS_SCHEDULED, PlatformMaintenanceWindow::STATUS_ACTIVE);
            $reason = trim($reason);
            if ($reason === '') {
                throw ValidationException::withMessages([
                    'cancellation_reason' => 'Alasan pembatalan wajib diisi.',
                ]);
            }

            $window->forceFill([
                'status' => PlatformMaintenanceWindow::STATUS_CANCELLED,
                'cancelled_at' => $window->cancelled_at ?? now(),
                'cancellation_reason' => $window->cancellation_reason ?? $reason,
                'cancelled_by_user_id' => $window->cancelled_by_user_id ?? $actor?->getKey(),
                'updated_by_user_id' => $actor?->getKey(),
            ])->save();
            $this->auditAction('platform.maintenance.cancelled', $actor, $window, [
                'window_id' => $window->getKey(),
                'status' => $window->status,
            ]);

            return $window->fresh();
        });
    }

    public function recover(PlatformMaintenanceWindow $window, ?User $actor = null, string $note = ''): PlatformMaintenanceWindow
    {
        return DB::connection($this->centralConnection())->transaction(function () use ($window, $actor, $note): PlatformMaintenanceWindow {
            $window = PlatformMaintenanceWindow::query()->whereKey($window->getKey())->lockForUpdate()->firstOrFail();
            if ($window->status === PlatformMaintenanceWindow::STATUS_COMPLETED) {
                return $window;
            }

            $this->assertTransition($window, PlatformMaintenanceWindow::STATUS_ACTIVE);
            $window->forceFill([
                'status' => PlatformMaintenanceWindow::STATUS_COMPLETED,
                'recovered_at' => $window->recovered_at ?? now(),
                'recovery_note' => $window->recovery_note ?? trim($note),
                'recovered_by_user_id' => $window->recovered_by_user_id ?? $actor?->getKey(),
                'updated_by_user_id' => $actor?->getKey(),
            ])->save();
            $this->auditAction('platform.maintenance.recovered', $actor, $window, [
                'window_id' => $window->getKey(),
                'status' => $window->status,
            ]);

            return $window->fresh();
        });
    }

    /** @return array<string, mixed> */
    public function preview(PlatformMaintenanceWindow $window): array
    {
        $audience = $window->target_scope === PlatformMaintenanceWindow::TARGET_TENANT
            ? ($window->tenant?->name ?? 'Pesantren terpilih')
            : 'Semua pesantren';

        return [
            'title' => $window->title,
            'service' => $window->service_label,
            'audience' => $audience,
            'description' => $window->description,
            'change_note' => $window->change_note,
            'status' => $window->status,
            'starts_at' => $window->starts_at,
            'ends_at' => $window->ends_at,
            'reminder_24h_at' => $window->starts_at?->copy()->subDay(),
            'reminder_1h_at' => $window->starts_at?->copy()->subHour(),
            'channels' => $this->normalizeChannels($window->channels),
            'delivery_enabled' => true,
        ];
    }

    /** @return list<string> */
    private function normalizeChannels(mixed $channels): array
    {
        $channels = array_values(array_intersect(
            ['inbox', 'whatsapp', 'push'],
            array_map('strval', (array) $channels),
        ));

        return $channels === [] ? ['inbox', 'whatsapp'] : $channels;
    }

    private function assertTransition(PlatformMaintenanceWindow $window, string ...$allowed): void
    {
        if (! in_array($window->status, $allowed, true)) {
            throw new LogicException(sprintf(
                'Pemeliharaan dengan status "%s" tidak dapat menjalani transisi ini.',
                $window->status,
            ));
        }
    }

    /** @param array<string, int|string> $metadata */
    private function auditAction(string $action, ?User $actor, PlatformMaintenanceWindow $window, array $metadata): void
    {
        app(AuditLogger::class)->log($action, $actor, $window, $metadata);
    }

    private function centralConnection(): string
    {
        return (string) config('tenancy.database.central_connection', config('database.default'));
    }

    private function asCarbon(mixed $value): Carbon
    {
        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value);
        }

        if (is_string($value) && trim($value) !== '') {
            try {
                return Carbon::parse($value);
            } catch (\Throwable $exception) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Format waktu pemeliharaan tidak valid.',
                    'ends_at' => 'Format waktu pemeliharaan tidak valid.',
                ]);
            }
        }

        throw new InvalidArgumentException('Waktu pemeliharaan harus berupa tanggal atau waktu yang valid.');
    }
}
