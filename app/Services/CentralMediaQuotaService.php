<?php

namespace App\Services;

use App\Models\CentralMediaFile;
use App\Models\CentralMediaSetting;
use App\Models\CentralMediaUploadAttempt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Quota and safe orphan cleanup for the central Blog media disk. */
class CentralMediaQuotaService
{
    private const BYTES_PER_GB = 1073741824;

    public function quotaGb(): int
    {
        $fallback = max(1, (int) config('central_media.quota_gb', 100));

        try {
            $connection = (string) config('tenancy.database.central_connection', config('database.default'));
            if (! Schema::connection($connection)->hasTable('central_media_settings')) {
                return $fallback;
            }

            return max(1, (int) (CentralMediaSetting::query()->find(1)?->quota_gb ?? $fallback));
        } catch (Throwable) {
            return $fallback;
        }
    }

    public function setQuotaGb(int $quotaGb, ?int $userId = null): CentralMediaSetting
    {
        $quotaGb = max(1, $quotaGb);

        return CentralMediaSetting::query()->updateOrCreate(
            ['id' => 1],
            ['quota_gb' => $quotaGb, 'updated_by_user_id' => $userId],
        );
    }

    public function quotaBytes(): int
    {
        return $this->quotaGb() * self::BYTES_PER_GB;
    }

    /**
     * Measure the configured central media directory. A failed measurement is
     * not treated as zero because accepting an upload then would bypass quota.
     */
    public function usedBytes(): int
    {
        try {
            $disk = Storage::disk((string) config('central_media.disk', 'platform-private'));
            $directory = trim((string) config('central_media.directory', 'blog/media'), '/');
            $total = 0;

            foreach ($disk->allFiles($directory) as $path) {
                $total += (int) $disk->size($path);
            }

            return $total;
        } catch (Throwable $exception) {
            throw new \RuntimeException('Pemakaian storage media pusat tidak dapat diverifikasi.', 0, $exception);
        }
    }

    public function remainingBytes(): int
    {
        return max(0, $this->quotaBytes() - $this->usedBytes());
    }

    /**
     * Ensure a new file fits. When the quota is insufficient, cleanup is
     * attempted once before returning the upgrade-tier message.
     */
    public function ensureCapacity(int $additionalBytes, ?string $existingPath = null): void
    {
        $additionalBytes = max(0, $additionalBytes);
        $existingBytes = $this->existingPathBytes($existingPath);
        $used = $this->usedBytes();

        if (($used - $existingBytes + $additionalBytes) <= $this->quotaBytes()) {
            return;
        }

        $this->cleanupOrphans();
        $used = $this->usedBytes();
        $existingBytes = $this->existingPathBytes($existingPath);

        if (($used - $existingBytes + $additionalBytes) > $this->quotaBytes()) {
            throw ValidationException::withMessages([
                'content' => 'Kuota Pustaka Media Pusat penuh. Bersihkan media orphan atau ajukan upgrade tier server melalui SOP kantor.',
            ]);
        }
    }

    /**
     * Delete only unreferenced central media older than the retention period,
     * plus expired temporary registration attempts.
     *
     * @return array{media:int, attempts:int, bytes:int}
     */
    public function cleanupOrphans(): array
    {
        $cutoff = now()->subDays(max(1, (int) config('central_media.orphan_retention_days', 30)));
        $deletedMedia = 0;
        $deletedAttempts = 0;
        $deletedBytes = 0;

        CentralMediaFile::withTrashed()
            ->where('created_at', '<=', $cutoff)
            ->whereDoesntHave('references')
            ->chunkById(100, function ($media) use (&$deletedMedia, &$deletedBytes): void {
                foreach ($media as $item) {
                    $deletedBytes += (int) $item->size_bytes;
                    $item->forceDelete();
                    $deletedMedia++;
                }
            });

        CentralMediaUploadAttempt::query()
            ->where('expires_at', '<=', now())
            ->whereNull('central_media_file_id')
            ->chunkById(100, function ($attempts) use (&$deletedAttempts): void {
                foreach ($attempts as $attempt) {
                    Storage::disk($attempt->disk)->delete($attempt->path);
                    $attempt->delete();
                    $deletedAttempts++;
                }
            });

        return [
            'media' => $deletedMedia,
            'attempts' => $deletedAttempts,
            'bytes' => $deletedBytes,
        ];
    }

    private function existingPathBytes(?string $path): int
    {
        if (! is_string($path) || $path === '') {
            return 0;
        }

        $disk = Storage::disk((string) config('central_media.disk', 'platform-private'));

        return $disk->exists($path) ? (int) $disk->size($path) : 0;
    }
}
