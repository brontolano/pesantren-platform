<?php

namespace Modules\Kesantrian\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Concerns\Approvable;

/**
 * Proposal for a Santri membership-status transition. The current Santri row
 * and its status history remain untouched until an authorized reviewer acts.
 */
class PermintaanPerubahanStatusSantri extends Model
{
    use Approvable, BelongsToTenant;

    protected $table = 'permintaan_perubahan_status_santri';

    /** Keep this order stable: ApprovalRule stores the numeric transition code. */
    public const STATUS_LABELS = [
        'aktif' => 'Aktif',
        'cuti' => 'Cuti',
        'lulus' => 'Lulus',
        'keluar' => 'Keluar',
        'dikeluarkan' => 'Dikeluarkan',
    ];

    /** @var array<string, list<string>> */
    public const ALLOWED_TRANSITIONS = [
        'aktif' => ['cuti', 'lulus', 'keluar', 'dikeluarkan'],
        'cuti' => ['aktif', 'lulus', 'keluar', 'dikeluarkan'],
        'keluar' => ['aktif', 'cuti', 'dikeluarkan'],
        'dikeluarkan' => ['aktif', 'cuti', 'keluar'],
        'lulus' => [],
    ];

    protected $fillable = [
        'tenant_id', 'santri_id', 'status_asal', 'status_tujuan', 'tanggal_status',
        'alasan', 'durasi_cuti_hari', 'file_surat_path', 'data', 'created_by',
    ];

    protected $casts = [
        'tanggal_status' => 'date',
        'durasi_cuti_hari' => 'integer',
        'data' => 'array',
    ];

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class, 'santri_id');
    }

    public static function bolehTransisi(string $asal, string $tujuan): bool
    {
        return in_array($tujuan, self::ALLOWED_TRANSITIONS[$asal] ?? [], true);
    }

    public static function transitionCode(string $asal, string $tujuan): ?int
    {
        $statuses = array_keys(self::STATUS_LABELS);
        $asalIndex = array_search($asal, $statuses, true);
        $tujuanIndex = array_search($tujuan, $statuses, true);

        if ($asalIndex === false || $tujuanIndex === false || ! self::bolehTransisi($asal, $tujuan)) {
            return null;
        }

        return (($asalIndex + 1) * 100) + ($tujuanIndex + 1);
    }

    /** @return array<int, string> */
    public static function transitionOptions(): array
    {
        $options = [];
        foreach (self::ALLOWED_TRANSITIONS as $asal => $tujuanStatuses) {
            foreach ($tujuanStatuses as $tujuan) {
                $code = self::transitionCode($asal, $tujuan);
                if ($code !== null) {
                    $options[$code] = self::STATUS_LABELS[$asal].' → '.self::STATUS_LABELS[$tujuan];
                }
            }
        }

        return $options;
    }

    public function getTransitionCodeAttribute(): ?int
    {
        return self::transitionCode((string) $this->status_asal, (string) $this->status_tujuan);
    }

    public function getUraianAttribute(): string
    {
        $nama = $this->santri?->nama ?: 'Santri #'.$this->santri_id;
        $asal = self::STATUS_LABELS[$this->status_asal] ?? $this->status_asal;
        $tujuan = self::STATUS_LABELS[$this->status_tujuan] ?? $this->status_tujuan;

        return "{$nama}: {$asal} → {$tujuan}";
    }
}
