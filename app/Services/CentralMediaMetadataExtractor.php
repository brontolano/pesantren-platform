<?php

namespace App\Services;

use App\Models\CentralMediaFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use RuntimeException;
use Throwable;

/** Optional ffprobe adapter for audio/video duration metadata. */
class CentralMediaMetadataExtractor
{
    public function needsDuration(string $mimeType): bool
    {
        return str_starts_with($mimeType, 'audio/') || str_starts_with($mimeType, 'video/');
    }

    public function assertUploadAllowedForMime(string $mimeType): void
    {
        if (app()->environment('production')
            && (bool) config('central_media.metadata.required_in_production', true)
            && $this->needsDuration($mimeType)
            && strtolower((string) config('central_media.metadata.driver', 'disabled')) === 'disabled') {
            throw new RuntimeException('Extractor durasi media wajib dikonfigurasi pada production.');
        }
    }

    /** @return array{status:string, seconds:int|null, detail:string} */
    public function extract(CentralMediaFile $media): array
    {
        if (! $this->needsDuration($media->mime_type)) {
            return ['status' => 'not_required', 'seconds' => null, 'detail' => 'Durasi tidak berlaku untuk jenis media ini.'];
        }

        if (strtolower((string) config('central_media.metadata.driver', 'disabled')) === 'disabled') {
            return ['status' => 'unavailable', 'seconds' => null, 'detail' => 'Extractor durasi belum dikonfigurasi.'];
        }

        if (strtolower((string) config('central_media.metadata.driver', 'disabled')) !== 'ffprobe') {
            return ['status' => 'unavailable', 'seconds' => null, 'detail' => 'Driver extractor durasi tidak dikenal.'];
        }

        $disk = Storage::disk($media->disk);
        if (! $disk->exists($media->path)) {
            return ['status' => 'unavailable', 'seconds' => null, 'detail' => 'Berkas media tidak ditemukan pada storage.'];
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'central-media-probe-');
        if ($temporaryPath === false) {
            return ['status' => 'unavailable', 'seconds' => null, 'detail' => 'File sementara extractor tidak dapat dibuat.'];
        }

        try {
            $input = $disk->readStream($media->path);
            if (is_resource($input)) {
                $output = fopen($temporaryPath, 'wb');
                if (! is_resource($output)) {
                    fclose($input);

                    return ['status' => 'unavailable', 'seconds' => null, 'detail' => 'File sementara extractor tidak dapat dibuka.'];
                }
                stream_copy_to_stream($input, $output);
                fclose($output);
                fclose($input);
            } else {
                file_put_contents($temporaryPath, (string) $disk->get($media->path));
            }

            $process = new Process([
                (string) config('central_media.metadata.ffprobe_binary', 'ffprobe'),
                '-v', 'error',
                '-show_entries', 'format=duration',
                '-of', 'default=noprint_wrappers=1:nokey=1',
                $temporaryPath,
            ]);
            $process->setTimeout(max(1, (int) config('central_media.metadata.timeout_seconds', 120)));
            $process->run();

            if (! $process->isSuccessful()) {
                return ['status' => 'unavailable', 'seconds' => null, 'detail' => trim($process->getErrorOutput()) ?: 'Extractor durasi gagal berjalan.'];
            }

            $seconds = (int) ceil((float) trim($process->getOutput()));
            if ($seconds < 0) {
                return ['status' => 'unavailable', 'seconds' => null, 'detail' => 'Extractor mengembalikan durasi tidak valid.'];
            }

            $kind = str_starts_with($media->mime_type, 'audio/') ? 'audio' : 'video';
            $limit = max(1, (int) config("central_media.metadata.duration_limits_seconds.{$kind}", $kind === 'audio' ? 3600 : 7200));
            if ($seconds > $limit) {
                return ['status' => 'too_long', 'seconds' => $seconds, 'detail' => "Durasi {$kind} melebihi batas ".(int) floor($limit / 60).' menit.'];
            }

            return ['status' => 'available', 'seconds' => $seconds, 'detail' => 'Durasi media berhasil dibaca.'];
        } catch (Throwable $exception) {
            return ['status' => 'unavailable', 'seconds' => null, 'detail' => $exception->getMessage() ?: 'Extractor durasi gagal berjalan.'];
        } finally {
            @unlink($temporaryPath);
        }
    }
}
