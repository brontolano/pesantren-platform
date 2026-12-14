<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Symfony\Component\Console\Command\Command as SymfonyCommand;
use Throwable;

/**
 * Pemeriksaan runtime non-mutating untuk dependency Blog Pusat.
 *
 * Command ini tidak mengaktifkan driver dan tidak mengubah konfigurasi. Mode
 * strict dipakai pada acceptance/release untuk memastikan binary serta
 * database ClamAV benar-benar tersedia sebelum upload media diaktifkan.
 */
class CheckCentralMediaRuntimeCommand extends Command
{
    protected $signature = 'platform:media-runtime-check
        {--strict : Gagal bila scanner atau extractor belum siap digunakan}';

    protected $description = 'Periksa runtime scanner antivirus dan extractor durasi media pusat';

    public function handle(): int
    {
        $strict = (bool) $this->option('strict');
        $checks = [
            $this->checkScanner($strict),
            $this->checkMetadata($strict),
        ];

        $this->table(
            ['Komponen', 'Driver', 'Status', 'Detail'],
            array_map(static fn (array $check): array => [
                $check['component'],
                $check['driver'],
                $check['status'],
                $check['detail'],
            ], $checks),
        );

        return collect($checks)->contains(fn (array $check): bool => $check['failed'])
            ? SymfonyCommand::FAILURE
            : SymfonyCommand::SUCCESS;
    }

    /** @return array{component:string,driver:string,status:string,detail:string,failed:bool} */
    private function checkScanner(bool $strict): array
    {
        $driver = strtolower(trim((string) config('central_media.scanner.driver', 'disabled')));
        $required = $strict || (app()->environment('production')
            && (bool) config('central_media.scanner.required_in_production', true));

        if ($driver === 'disabled') {
            return [
                'component' => 'Antivirus',
                'driver' => $driver,
                'status' => 'disabled',
                'detail' => $required ? 'Driver wajib diaktifkan pada environment ini.' : 'Tidak diaktifkan; tidak ada file yang dipindai.',
                'failed' => $required,
            ];
        }

        if ($driver !== 'clamav') {
            return [
                'component' => 'Antivirus',
                'driver' => $driver,
                'status' => 'unavailable',
                'detail' => 'Driver tidak dikenal.',
                'failed' => $required,
            ];
        }

        $binary = (string) config('central_media.scanner.binary', 'clamscan');
        $version = $this->executeProcess([$binary, '--version']);
        if (! $version['ok']) {
            return [
                'component' => 'Antivirus',
                'driver' => $driver,
                'status' => 'unavailable',
                'detail' => 'Binary clamscan tidak dapat dijalankan.',
                'failed' => $required,
            ];
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'platform-media-runtime-');
        if ($temporaryPath === false) {
            return [
                'component' => 'Antivirus',
                'driver' => $driver,
                'status' => 'unavailable',
                'detail' => 'File pemeriksaan sementara tidak dapat dibuat.',
                'failed' => $required,
            ];
        }

        try {
            // clamscan mengembalikan exit code gagal untuk file kosong. Gunakan
            // payload teks kecil yang deterministik agar probe hanya menguji
            // binary dan database signature, bukan validasi isi file kosong.
            file_put_contents($temporaryPath, 'pesantren-platform-clamav-runtime-check');
            $database = $this->executeProcess(
                [$binary, '--no-summary', $temporaryPath],
                max(10, (int) config('central_media.scanner.timeout_seconds', 120)),
            );

            return [
                'component' => 'Antivirus',
                'driver' => $driver,
                'status' => $database['ok'] ? 'ready' : 'unavailable',
                'detail' => $database['ok']
                    ? 'Binary dan database definisi virus dapat dipakai.'
                    : 'Binary tersedia tetapi database definisi virus belum siap.',
                'failed' => ! $database['ok'] && $required,
            ];
        } finally {
            @unlink($temporaryPath);
        }
    }

    /** @return array{component:string,driver:string,status:string,detail:string,failed:bool} */
    private function checkMetadata(bool $strict): array
    {
        $driver = strtolower(trim((string) config('central_media.metadata.driver', 'disabled')));
        $required = $strict || (app()->environment('production')
            && (bool) config('central_media.metadata.required_in_production', true));

        if ($driver === 'disabled') {
            return [
                'component' => 'Extractor durasi',
                'driver' => $driver,
                'status' => 'disabled',
                'detail' => $required ? 'Driver wajib diaktifkan pada environment ini.' : 'Tidak diaktifkan; durasi audio/video tetap Belum Ada Data.',
                'failed' => $required,
            ];
        }

        if ($driver !== 'ffprobe') {
            return [
                'component' => 'Extractor durasi',
                'driver' => $driver,
                'status' => 'unavailable',
                'detail' => 'Driver tidak dikenal.',
                'failed' => $required,
            ];
        }

        $binary = (string) config('central_media.metadata.ffprobe_binary', 'ffprobe');
        $result = $this->executeProcess([$binary, '-version']);

        return [
            'component' => 'Extractor durasi',
            'driver' => $driver,
            'status' => $result['ok'] ? 'ready' : 'unavailable',
            'detail' => $result['ok'] ? 'Binary ffprobe dapat dijalankan.' : 'Binary ffprobe tidak dapat dijalankan.',
            'failed' => ! $result['ok'] && $required,
        ];
    }

    /** @param list<string> $command @return array{ok:bool} */
    private function executeProcess(array $command, int $timeout = 10): array
    {
        try {
            $process = new Process($command);
            $process->setTimeout(max(1, $timeout));
            $process->run();

            return ['ok' => $process->isSuccessful()];
        } catch (Throwable) {
            return ['ok' => false];
        }
    }
}
