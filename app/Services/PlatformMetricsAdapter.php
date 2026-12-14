<?php

namespace App\Services;

use App\Models\PlatformMetricSample;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Membaca telemetry yang benar-benar tersedia di runtime platform.
 *
 * Adapter ini sengaja tidak menganggap ketiadaan procfs/Docker sebagai sehat.
 * Hasilnya disimpan oleh command sampler agar request dashboard tidak perlu
 * menjalankan proses eksternal.
 */
final class PlatformMetricsAdapter
{
    public const CPU = 'cpu';

    public const RAM = 'ram';

    public const STORAGE_TOTAL = 'storage_total';

    public const BANDWIDTH = 'bandwidth';

    /** @return array<string, array<string, mixed>> */
    public function capture(): array
    {
        $measuredAt = now();
        $source = strtolower((string) config('platform.metrics.source', 'host'));
        $readings = [
            self::CPU => $this->unknown('CPU belum tersedia dari sumber telemetry.', '%', $measuredAt),
            self::RAM => $this->unknown('RAM belum tersedia dari sumber telemetry.', 'MB', $measuredAt),
            self::STORAGE_TOTAL => $this->unknown('Storage belum tersedia dari sumber telemetry.', 'GB', $measuredAt),
            self::BANDWIDTH => $this->unknown('Bandwidth belum tersedia dari sumber telemetry.', 'MB/s', $measuredAt),
        ];

        if ($source === 'disabled') {
            return $readings;
        }

        $docker = in_array($source, ['docker', 'auto'], true) ? $this->dockerStats() : null;
        if ($docker !== null) {
            $readings[self::CPU] = $this->dockerCpu($docker, $measuredAt);
            $readings[self::RAM] = $this->dockerRam($docker, $measuredAt);
            $readings[self::BANDWIDTH] = $this->dockerBandwidth($docker, $measuredAt);
        } elseif (in_array($source, ['host', 'auto'], true)) {
            $readings[self::CPU] = $this->procCpu($measuredAt);
            $readings[self::RAM] = $this->procRam($measuredAt);
        }

        $readings[self::STORAGE_TOTAL] = $this->filesystemStorage($measuredAt);

        return $readings;
    }

    /** @param array<string, mixed> $stats */
    private function dockerCpu(array $stats, mixed $measuredAt): array
    {
        $value = $this->percentage($stats['CPUPerc'] ?? null);

        if ($value === null) {
            return $this->unknown('Docker tidak mengembalikan persentase CPU.', '%', $measuredAt, 'docker stats');
        }

        return $this->reading(
            value: round($value, 1),
            unit: '%',
            source: 'docker stats',
            detail: 'Pemakaian CPU container target',
            measuredAt: $measuredAt,
            metadata: ['container' => config('platform.metrics.docker_container')],
        );
    }

    /** @param array<string, mixed> $stats */
    private function dockerRam(array $stats, mixed $measuredAt): array
    {
        $usage = $this->bytesFromUsage((string) ($stats['MemUsage'] ?? ''));
        if ($usage === null) {
            return $this->unknown('Docker tidak mengembalikan pemakaian RAM.', 'MB', $measuredAt, 'docker stats');
        }

        $limit = $this->bytesFromUsage((string) ($stats['MemUsage'] ?? ''), true);
        $percent = $this->percentage($stats['MemPerc'] ?? null);
        $detail = $percent === null
            ? 'Pemakaian RAM container target'
            : 'Pemakaian RAM container target ('.round($percent, 1).'%)';

        return $this->reading(
            value: round($usage / 1048576, 1),
            unit: 'MB',
            source: 'docker stats',
            detail: $detail,
            measuredAt: $measuredAt,
            metadata: [
                'container' => config('platform.metrics.docker_container'),
                'limit_mb' => $limit === null ? null : round($limit / 1048576, 1),
            ],
        );
    }

    private function procCpu(mixed $measuredAt): array
    {
        $root = rtrim((string) config('platform.metrics.proc_root', '/proc'), '/\\');
        $load = @file_get_contents($root.'/loadavg');
        if (! is_string($load) || ! preg_match('/^([0-9]+(?:\.[0-9]+)?)/', trim($load), $matches)) {
            return $this->unknown('Load CPU belum tersedia dari procfs.', '%', $measuredAt, 'procfs');
        }

        $cores = $this->procCpuCount($root);
        $value = min(100, ((float) $matches[1] / $cores) * 100);

        return $this->reading(
            value: round($value, 1),
            unit: '%',
            source: 'procfs loadavg',
            detail: 'Beban 1 menit dinormalisasi terhadap '.$cores.' core',
            measuredAt: $measuredAt,
            metadata: ['definition' => 'loadavg_1m_divided_by_cpu_cores', 'cores' => $cores],
        );
    }

    private function procRam(mixed $measuredAt): array
    {
        $root = rtrim((string) config('platform.metrics.proc_root', '/proc'), '/\\');
        $contents = @file_get_contents($root.'/meminfo');
        if (! is_string($contents)) {
            return $this->unknown('RAM belum tersedia dari procfs.', 'MB', $measuredAt, 'procfs');
        }

        preg_match('/^MemTotal:\s+(\d+)\s+kB$/m', $contents, $totalMatch);
        preg_match('/^MemAvailable:\s+(\d+)\s+kB$/m', $contents, $availableMatch);
        if (! isset($totalMatch[1], $availableMatch[1]) || (int) $totalMatch[1] <= 0) {
            return $this->unknown('Meminfo tidak lengkap.', 'MB', $measuredAt, 'procfs');
        }

        $totalKb = (int) $totalMatch[1];
        $availableKb = min($totalKb, (int) $availableMatch[1]);
        $usedMb = ($totalKb - $availableKb) / 1024;
        $usedPercent = (($totalKb - $availableKb) / $totalKb) * 100;

        return $this->reading(
            value: round($usedMb, 1),
            unit: 'MB',
            source: 'procfs meminfo',
            detail: 'Pemakaian RAM '.round($usedPercent, 1).'% dari '.round($totalKb / 1024, 1).' MB',
            measuredAt: $measuredAt,
            metadata: [
                'total_mb' => round($totalKb / 1024, 1),
                'available_mb' => round($availableKb / 1024, 1),
                'used_percent' => round($usedPercent, 1),
            ],
        );
    }

    private function filesystemStorage(mixed $measuredAt): array
    {
        $path = (string) (config('platform.metrics.storage_path') ?: base_path());
        $total = @disk_total_space($path);
        $free = @disk_free_space($path);
        if (! is_numeric($total) || ! is_numeric($free) || (float) $total <= 0) {
            return $this->unknown('Storage filesystem belum tersedia.', 'GB', $measuredAt, 'filesystem');
        }

        $totalGb = (float) $total / 1073741824;
        $freeGb = max(0, (float) $free / 1073741824);
        $usedGb = max(0, $totalGb - $freeGb);

        return $this->reading(
            value: round($usedGb, 2),
            unit: 'GB',
            source: 'filesystem',
            detail: 'Terpakai '.round($usedGb, 2).' GB dari '.round($totalGb, 2).' GB',
            measuredAt: $measuredAt,
            metadata: ['total_gb' => round($totalGb, 2), 'free_gb' => round($freeGb, 2)],
        );
    }

    /** @param array<string, mixed> $stats */
    private function dockerBandwidth(array $stats, mixed $measuredAt): array
    {
        $netIo = trim((string) ($stats['NetIO'] ?? ''));
        $rxBytes = $this->bytesFromUsage($netIo);
        $txBytes = $this->bytesFromUsage($netIo, true);

        if ($rxBytes === null || $txBytes === null) {
            return $this->unknown('Docker tidak mengembalikan NetIO.', 'MB/s', $measuredAt, 'docker stats');
        }

        $previous = null;
        try {
            $previous = PlatformMetricSample::query()
                ->where('metric_key', self::BANDWIDTH)
                ->latest('measured_at')
                ->first();
        } catch (Throwable) {
            // Baseline tetap dapat disimpan bila tabel sample belum siap.
        }

        $previousMetadata = (array) ($previous?->metadata ?? []);
        $previousRx = $previousMetadata['rx_bytes'] ?? null;
        $previousTx = $previousMetadata['tx_bytes'] ?? null;
        $previousMeasuredAt = $previous?->measured_at;
        $interval = $previousMeasuredAt && $measuredAt
            ? max(0.0, $previousMeasuredAt->diffInSeconds($measuredAt))
            : 0.0;

        if (is_numeric($previousRx) && is_numeric($previousTx) && $interval > 0
            && $rxBytes >= (float) $previousRx && $txBytes >= (float) $previousTx) {
            $rateBytes = (($rxBytes - (float) $previousRx) + ($txBytes - (float) $previousTx)) / $interval;

            return $this->reading(
                value: round($rateBytes / 1048576, 3),
                unit: 'MB/s',
                source: 'docker stats',
                detail: 'RX + TX rata-rata pada interval '.round($interval, 1).' detik',
                measuredAt: $measuredAt,
                metadata: [
                    'container' => config('platform.metrics.docker_container'),
                    'rx_bytes' => $rxBytes,
                    'tx_bytes' => $txBytes,
                    'interval_seconds' => round($interval, 1),
                    'definition' => 'delta_docker_netio_rx_plus_tx_over_sample_interval',
                ],
            );
        }

        // Simpan baseline agar sample berikutnya dapat menghitung delta, tetapi
        // tandai agar histori mengabaikannya sebagai titik grafik.
        return $this->reading(
            value: 0,
            unit: 'MB/s',
            source: 'docker stats baseline',
            detail: 'Baseline bandwidth tersimpan; menunggu sample berikutnya.',
            measuredAt: $measuredAt,
            metadata: [
                'container' => config('platform.metrics.docker_container'),
                'rx_bytes' => $rxBytes,
                'tx_bytes' => $txBytes,
                'baseline' => true,
                'definition' => 'docker_netio_cumulative_baseline',
            ],
        );
    }

    private function procCpuCount(string $root): int
    {
        $contents = @file_get_contents($root.'/cpuinfo');
        $count = is_string($contents) ? preg_match_all('/^processor\s*:/m', $contents) : 0;

        return max(1, (int) $count);
    }

    /** @return array<string, mixed>|null */
    private function dockerStats(): ?array
    {
        $binary = trim((string) config('platform.metrics.docker_binary', 'docker'));
        $container = trim((string) config('platform.metrics.docker_container', 'pesantren-app'));
        if ($binary === '' || $container === '') {
            return null;
        }

        try {
            $process = new Process([$binary, 'stats', '--no-stream', '--format', '{{json .}}', $container]);
            $process->setTimeout((float) config('platform.metrics.docker_timeout_seconds', 2));
            $process->run();
            if (! $process->isSuccessful()) {
                return null;
            }

            $output = trim($process->getOutput());
            if ($output === '') {
                return null;
            }

            $decoded = json_decode($output, true, 512, JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function percentage(mixed $value): ?float
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $numeric = trim((string) $value);
        $numeric = preg_replace('/[^0-9.\-]/', '', $numeric);

        return $numeric === '' || ! is_numeric($numeric) ? null : (float) $numeric;
    }

    private function bytesFromUsage(string $usage, bool $limit = false): ?float
    {
        $parts = array_map('trim', explode('/', $usage));
        $part = $parts[$limit ? 1 : 0] ?? '';
        if (! preg_match('/^([0-9]+(?:\.[0-9]+)?)\s*([kmgt]?i?b)?$/i', $part, $matches)) {
            return null;
        }

        $multipliers = [
            '' => 1,
            'b' => 1,
            'kb' => 1000,
            'kib' => 1024,
            'mb' => 1000 ** 2,
            'mib' => 1024 ** 2,
            'gb' => 1000 ** 3,
            'gib' => 1024 ** 3,
            'tb' => 1000 ** 4,
            'tib' => 1024 ** 4,
        ];
        $unit = strtolower($matches[2] ?? '');

        return (float) $matches[1] * ($multipliers[$unit] ?? 1);
    }

    /** @param array<string, mixed> $metadata */
    private function reading(float $value, string $unit, string $source, string $detail, mixed $measuredAt, array $metadata = []): array
    {
        return [
            'status' => 'ok',
            'value' => $value,
            'unit' => $unit,
            'source' => $source,
            'detail' => $detail,
            'measured_at' => $measuredAt,
            'metadata' => $metadata,
        ];
    }

    private function unknown(string $detail, string $unit, mixed $measuredAt, string $source = 'telemetry'): array
    {
        return [
            'status' => 'unknown',
            'value' => null,
            'unit' => $unit,
            'source' => $source,
            'detail' => $detail,
            'measured_at' => $measuredAt,
            'metadata' => [],
        ];
    }
}
