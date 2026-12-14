<?php

namespace App\Services;

use App\Models\CentralMediaFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use RuntimeException;
use Throwable;

/**
 * Malware scan adapter for central media. It is deliberately explicit: a
 * disabled driver is never reported as a successful antivirus scan.
 */
class CentralMediaScanner
{
    public function driver(): string
    {
        return strtolower(trim((string) config('central_media.scanner.driver', 'disabled')));
    }

    public function requiresScan(): bool
    {
        return $this->driver() !== 'disabled';
    }

    public function assertUploadAllowed(): void
    {
        if (app()->environment('production')
            && (bool) config('central_media.scanner.required_in_production', true)
            && ! $this->requiresScan()) {
            throw new RuntimeException('Scanner media pusat wajib dikonfigurasi pada production.');
        }
    }

    /** @return array{status:string, detail:string} */
    public function scan(CentralMediaFile $media): array
    {
        if (! $this->requiresScan()) {
            return ['status' => 'unavailable', 'detail' => 'Scanner media belum dikonfigurasi.'];
        }

        if ($this->driver() !== 'clamav') {
            return ['status' => 'unavailable', 'detail' => 'Driver scanner media tidak dikenal.'];
        }

        $disk = Storage::disk($media->disk);
        if (! $disk->exists($media->path)) {
            return ['status' => 'unavailable', 'detail' => 'Berkas media tidak ditemukan pada storage.'];
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'central-media-scan-');
        if ($temporaryPath === false) {
            return ['status' => 'unavailable', 'detail' => 'File sementara scanner tidak dapat dibuat.'];
        }

        try {
            $input = $disk->readStream($media->path);
            if (is_resource($input)) {
                $output = fopen($temporaryPath, 'wb');
                if (! is_resource($output)) {
                    return ['status' => 'unavailable', 'detail' => 'File sementara scanner tidak dapat dibuka.'];
                }
                stream_copy_to_stream($input, $output);
                fclose($output);
                fclose($input);
            } else {
                file_put_contents($temporaryPath, (string) $disk->get($media->path));
            }

            $process = new Process([
                (string) config('central_media.scanner.binary', 'clamscan'),
                '--no-summary',
                $temporaryPath,
            ]);
            $process->setTimeout(max(1, (int) config('central_media.scanner.timeout_seconds', 120)));
            $process->run();

            if ($process->getExitCode() === 0) {
                return ['status' => 'clean', 'detail' => 'Scanner menyatakan file bersih.'];
            }

            if ($process->getExitCode() === 1) {
                return ['status' => 'infected', 'detail' => 'Scanner mendeteksi file berbahaya.'];
            }

            return ['status' => 'unavailable', 'detail' => trim($process->getErrorOutput()) ?: 'Scanner gagal berjalan.'];
        } catch (Throwable $exception) {
            return ['status' => 'unavailable', 'detail' => $exception->getMessage() ?: 'Scanner gagal berjalan.'];
        } finally {
            @unlink($temporaryPath);
        }
    }
}
