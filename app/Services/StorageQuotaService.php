<?php

namespace App\Services;

use App\Models\MediaFile;
use App\Models\TenantStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\PPDB\Models\CalonSantriDokumen;

/**
 * Sumber kebenaran kuota penyimpanan per tenant.
 *
 * - Kuota disimpan di tabel tenant_storage (CENTRAL).
 * - Pemakaian = SUM(media_files.size_bytes) di DB tenant aktif.
 * - Default 8 GB; tenant tanpa baris tenant_storage memakai default.
 */
class StorageQuotaService
{
    public const DEFAULT_GB = 8;

    /** Tier yang bisa dipilih sekarang (disk lokal). */
    public const TIERS_AVAILABLE = [8, 16, 32];

    /** Tier yang butuh object storage (Soon). */
    public const TIERS_SOON = [64, 128, 256];

    private const BYTES_PER_GB = 1073741824; // 1024^3

    /**
     * Disk media aktif. Saat object storage SIAP, otomatis beralih ke disk S3
     * (media.object_storage_disk, default 's3'); selain itu disk lokal (media.disk).
     * Mencegah media tetap mendarat di disk lokal padahal tier object storage aktif.
     */
    public static function diskName(): string
    {
        if (self::objectStorageReady()) {
            return (string) config('media.object_storage_disk', 's3');
        }

        return (string) config('media.disk', 'public');
    }

    /** Batas ukuran per file dalam KB (untuk Filament FileUpload). */
    public static function maxFileKb(): int
    {
        return ((int) config('media.max_file_mb', 100)) * 1024;
    }

    /** Apakah object storage sudah siap (membuka tier 64/128/256 GB). */
    public static function objectStorageReady(): bool
    {
        return (bool) config('media.object_storage', false);
    }

    /**
     * Apakah satu tier (GB) boleh dipakai sekarang.
     * Tier "soon" (64/128/256) butuh object storage (S3) aktif; selain itu bebas.
     */
    public static function isTierAvailable(int $gb): bool
    {
        if (in_array($gb, self::TIERS_SOON, true)) {
            return self::objectStorageReady();
        }

        return true;
    }

    /** Semua tier + status ketersediaan: [gb => bool tersedia]. */
    public static function tierAvailability(): array
    {
        $out = [];
        foreach ([...self::TIERS_AVAILABLE, ...self::TIERS_SOON] as $gb) {
            $out[$gb] = self::isTierAvailable($gb);
        }

        return $out;
    }

    public function quotaGb(string $tenantId): int
    {
        $row = TenantStorage::query()->where('tenant_id', $tenantId)->first();

        return $row?->quota_gb ?? self::DEFAULT_GB;
    }

    public function quotaBytes(string $tenantId): int
    {
        return $this->quotaGb($tenantId) * self::BYTES_PER_GB;
    }

    /**
     * Pemakaian byte tenant aktif (dipanggil dalam konteks tenant).
     * Termasuk file ter-trash — file fisik masih ada sampai force-delete.
     */
    public function usedBytes(): int
    {
        return (int) MediaFile::withTrashed()->sum('size_bytes') + $this->ppdbBytes();
    }

    /**
     * Byte dokumen PPDB tenant aktif (dari metadata.size) — agar kuota juga
     * membatasi unggahan berkas pendaftaran, bukan hanya media_files.
     * Aman bila modul PPDB tidak ada / bukan Postgres (fallback 0).
     */
    public function ppdbBytes(): int
    {
        return $this->measuredPpdbBytes() ?? 0;
    }

    private function measuredPpdbBytes(): ?int
    {
        if (! class_exists(CalonSantriDokumen::class)) {
            return 0;
        }

        try {
            return (int) CalonSantriDokumen::query()
                ->sum(DB::raw("COALESCE((metadata->>'size')::bigint, 0)"));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Ukuran byte AKTUAL file tenant di disk (du folder tenant).
     * Dipanggil dalam konteks tenant — disk 'public' sudah di-suffix per tenant
     * oleh FilesystemTenancyBootstrapper, jadi hanya menghitung file milik tenant
     * ini (bukan sistem, modul, atau tenant lain). Termasuk turunan (webp/thumbnail)
     * & orphan yang tak tercatat di media_files.
     */
    public function diskBytes(): int
    {
        return $this->measuredDiskBytes() ?? 0;
    }

    private function measuredDiskBytes(): ?int
    {
        try {
            $disk = Storage::disk(self::diskName());
            $total = 0;
            foreach ($disk->allFiles() as $path) {
                $total += (int) $disk->size($path);
            }

            return $total;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Ukuran byte DB tenant aktif (pg_database_size) — dipanggil dalam konteks
     * tenant. Karena setiap tenant punya database fisik terpisah, ini murni data
     * tenant tsb (records santri, pembayaran, dll), TIDAK termasuk DB central,
     * sistem, atau tenant lain. 0 bila bukan Postgres / gagal.
     */
    public function databaseBytes(): int
    {
        return $this->measuredDatabaseBytes() ?? 0;
    }

    private function measuredDatabaseBytes(): ?int
    {
        try {
            $size = DB::selectOne('SELECT pg_database_size(current_database()) AS s')->s ?? null;

            return $size === null ? null : (int) $size;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Rincian footprint penyimpanan tenant aktif (dipanggil dalam konteks tenant).
     * - media_bytes : SUM(media_files.size_bytes) — metrik billable gerbang upload.
     * - disk_bytes  : ukuran file aktual di disk tenant (du).
     * - db_bytes    : ukuran database fisik tenant.
     * - footprint_bytes : disk + db = total jejak penyimpanan riil tenant
     *   (murni data tenant; sistem/modul/OS/tenant-lain TIDAK ikut terhitung).
     *
     * @return array{media_bytes:int,disk_bytes:int,db_bytes:int,footprint_bytes:int}
     */
    public function breakdown(): array
    {
        $media = $this->usedBytes();
        $disk = $this->diskBytes();
        $db = $this->databaseBytes();

        return [
            'media_bytes' => $media,
            'disk_bytes' => $disk,
            'db_bytes' => $db,
            'footprint_bytes' => $disk + $db,
        ];
    }

    /**
     * Storage telemetry with unavailable measurements kept nullable.
     * Upload quota callers continue to use the existing integer API above.
     *
     * @return array{media_bytes:?int,disk_bytes:?int,db_bytes:?int,footprint_bytes:?int}
     */
    public function telemetryBreakdown(): array
    {
        try {
            $mediaFiles = (int) MediaFile::withTrashed()->sum('size_bytes');
        } catch (\Throwable) {
            $mediaFiles = null;
        }

        $ppdbFiles = $this->measuredPpdbBytes();
        $media = $mediaFiles !== null && $ppdbFiles !== null ? $mediaFiles + $ppdbFiles : null;
        $disk = $this->measuredDiskBytes();
        $database = $this->measuredDatabaseBytes();

        return [
            'media_bytes' => $media,
            'disk_bytes' => $disk,
            'db_bytes' => $database,
            'footprint_bytes' => $disk !== null && $database !== null ? $disk + $database : null,
        ];
    }

    public function remainingBytes(string $tenantId): int
    {
        return max(0, $this->quotaBytes($tenantId) - $this->usedBytes());
    }

    public function canUpload(string $tenantId, int $sizeBytes): bool
    {
        return ($this->usedBytes() + $sizeBytes) <= $this->quotaBytes($tenantId);
    }

    public function percentUsed(string $tenantId): float
    {
        $quota = $this->quotaBytes($tenantId);
        if ($quota <= 0) {
            return 100.0;
        }

        return min(100.0, round($this->usedBytes() / $quota * 100, 1));
    }

    /**
     * Set/ubah kuota tenant (GB).
     *
     * Gerbang tier S3: tier 64/128/256 GB hanya boleh di-set bila object storage
     * sudah aktif (media.object_storage). Mencegah kuota "Soon" diaktifkan sebelum
     * backend object storage siap (server-side, bukan sekadar UI).
     *
     * @throws \InvalidArgumentException bila tier butuh object storage yang belum aktif.
     */
    public function setQuota(string $tenantId, int $quotaGb): TenantStorage
    {
        $quotaGb = max(1, $quotaGb);

        if (! self::isTierAvailable($quotaGb)) {
            throw new \InvalidArgumentException(
                "Tier {$quotaGb} GB membutuhkan object storage (S3) yang belum aktif."
            );
        }

        return TenantStorage::updateOrCreate(
            ['tenant_id' => $tenantId],
            ['quota_gb' => $quotaGb],
        );
    }

    public static function humanBytes(int $bytes): string
    {
        if ($bytes >= self::BYTES_PER_GB) {
            return round($bytes / self::BYTES_PER_GB, 2).' GB';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1).' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}
