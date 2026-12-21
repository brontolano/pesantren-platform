<?php

namespace Modules\Kesantrian\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * A single time-bounded service appointment for a Santri.
 * Multiple rows per Santri are allowed so institutions can record rotations
 * without imposing a shared period length or changing Santri membership status.
 */
class PenugasanPengabdianSantri extends Model
{
    use BelongsToTenant;

    protected $table = 'penugasan_pengabdian_santri';

    protected $fillable = [
        'tenant_id', 'santri_id', 'jenis_tugas', 'unit',
        'periode_mulai', 'periode_selesai', 'aktif',
    ];

    protected $casts = [
        'periode_mulai' => 'date',
        'periode_selesai' => 'date',
        'aktif' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $penugasan): void {
            if (auth()->check()) {
                $penugasan->created_by = auth()->id();
            }
        });

        static::updating(function (self $penugasan): void {
            if (auth()->check()) {
                $penugasan->updated_by = auth()->id();
            }
        });

        static::saving(function (self $penugasan): void {
            if (! tenancy()->initialized || tenancy()->tenant === null) {
                throw new LogicException('Konteks tenant wajib aktif untuk penugasan pengabdian.');
            }

            $tenantId = (string) tenancy()->tenant->getTenantKey();
            if (! filled($penugasan->tenant_id)) {
                $penugasan->tenant_id = $tenantId;
            }
            if ((string) $penugasan->tenant_id !== $tenantId) {
                throw new ModelNotFoundException;
            }

            // Santri's tenant scope is enforced here as well as by the form
            // selector, so a forged santri_id cannot create a cross-tenant link.
            Santri::query()->findOrFail($penugasan->santri_id);

            if ($penugasan->periode_selesai !== null
                && $penugasan->periode_selesai->lt($penugasan->periode_mulai)) {
                throw ValidationException::withMessages([
                    'periode_selesai' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
                ]);
            }
        });
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class, 'santri_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function pengubahTerakhir(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    /** Assignment that is active and whose configured period includes today. */
    public function scopeBerlaku(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query
            ->where('aktif', true)
            ->whereDate('periode_mulai', '<=', $today)
            ->where(fn (Builder $q) => $q
                ->whereNull('periode_selesai')
                ->orWhereDate('periode_selesai', '>=', $today));
    }

    public function getStatusPeriodeAttribute(): string
    {
        if (! $this->aktif) {
            return 'Nonaktif';
        }

        if ($this->periode_mulai?->isAfter(today())) {
            return 'Belum mulai';
        }

        if ($this->periode_selesai?->isBefore(today())) {
            return 'Periode selesai';
        }

        return 'Aktif';
    }
}
