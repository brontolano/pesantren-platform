<?php

namespace App\Services;

use App\Models\PlatformMetricSample;
use Illuminate\Support\Carbon;
use Throwable;

final class PlatformMetricSampleStore
{
    /** @var array<string, int> */
    private const RANGE_HOURS = [
        '24h' => 24,
        '7d' => 24 * 7,
        '30d' => 24 * 30,
    ];

    /** @param array<int, string> $keys */
    public function latest(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        $readings = [];

        foreach ($keys as $key) {
            try {
                /** @var PlatformMetricSample|null $sample */
                $sample = PlatformMetricSample::query()
                    ->where('metric_key', $key)
                    ->latest('measured_at')
                    ->first();
            } catch (Throwable) {
                $sample = null;
            }

            if ($sample === null) {
                $readings[$key] = null;
                continue;
            }

            $measuredAt = $sample->measured_at instanceof Carbon
                ? $sample->measured_at
                : Carbon::parse($sample->measured_at);
            $staleAfter = max(1, (int) config('platform.metrics.stale_after_seconds', 180));
            $isStale = $measuredAt->lt(now()->subSeconds($staleAfter));
            $metadata = (array) ($sample->metadata ?? []);
            $reportedStatus = in_array($metadata['reported_status'] ?? null, ['ok', 'warning', 'unknown', 'error', 'missing'], true)
                ? $metadata['reported_status']
                : 'ok';

            $readings[$key] = [
                'status' => $isStale ? 'stale' : $reportedStatus,
                'value' => (float) $sample->value,
                'unit' => $sample->unit,
                'source' => $sample->source,
                'detail' => (string) ($metadata['detail'] ?? 'Metrik terukur'),
                'measured_at' => $measuredAt,
                'metadata' => $metadata,
                'stale' => $isStale,
            ];
        }

        return $readings;
    }

    /**
     * Ambil histori sample tanpa mengarang titik yang tidak tersedia.
     *
     * @param array<int, string> $keys
     * @return array<string, array<string, mixed>>
     */
    public function history(array $keys, string $range = '24h'): array
    {
        $range = array_key_exists($range, self::RANGE_HOURS) ? $range : '24h';
        $empty = [];
        foreach ($keys as $key) {
            $empty[$key] = [
                'status' => 'unknown',
                'points' => [],
                'unit' => null,
                'source' => 'platform_metric_samples',
                'detail' => 'Belum ada data pada rentang '.$range.'.',
                'range' => $range,
            ];
        }

        if ($keys === []) {
            return [];
        }

        try {
            $samples = PlatformMetricSample::query()
                ->whereIn('metric_key', $keys)
                ->where('measured_at', '>=', now()->subHours(self::RANGE_HOURS[$range]))
                ->orderBy('metric_key')
                ->orderBy('measured_at')
                ->get();
        } catch (Throwable) {
            return $empty;
        }

        return collect($keys)->mapWithKeys(function (string $key) use ($samples, $range): array {
            $items = $samples
                ->where('metric_key', $key)
                ->reject(fn (PlatformMetricSample $sample): bool => (bool) data_get($sample->metadata, 'baseline', false))
                ->values();
            if ($items->isEmpty()) {
                return [$key => [
                    'status' => 'unknown',
                    'points' => [],
                    'unit' => null,
                    'source' => 'platform_metric_samples',
                    'detail' => 'Belum ada data pada rentang '.$range.'.',
                    'range' => $range,
                ]];
            }

            $points = $items->map(fn (PlatformMetricSample $sample): array => [
                'value' => (float) $sample->value,
                'measured_at' => $sample->measured_at,
            ])->all();
            $values = collect($points)->pluck('value')->values();
            $minimum = (float) $values->min();
            $maximum = (float) $values->max();
            $span = max(0.000001, $maximum - $minimum);
            $times = collect($points)->map(fn (array $point): Carbon => Carbon::parse($point['measured_at']));
            $firstTimestamp = $times->min()->getTimestamp();
            $lastTimestamp = $times->max()->getTimestamp();
            $timeSpan = max(0, $lastTimestamp - $firstTimestamp);
            $latestMeasuredAt = $items->last()->measured_at instanceof Carbon
                ? $items->last()->measured_at
                : Carbon::parse($items->last()->measured_at);
            $isStale = $latestMeasuredAt->lt(now()->subSeconds(max(1, (int) config('platform.metrics.stale_after_seconds', 180))));
            $svgPoints = collect($points)->map(function (array $point) use ($firstTimestamp, $timeSpan, $minimum, $span): string {
                $timestamp = Carbon::parse($point['measured_at'])->getTimestamp();
                $x = $timeSpan > 0 ? (($timestamp - $firstTimestamp) / $timeSpan) * 100 : 50;
                $y = 38 - ((((float) $point['value'] - $minimum) / $span) * 30);

                return round($x, 2).','.round($y, 2);
            })->implode(' ');

            return [$key => [
                'status' => $isStale ? 'stale' : 'ok',
                'points' => $points,
                'svg_points' => $svgPoints,
                'max_value' => $maximum,
                'unit' => $items->first()->unit,
                'source' => $items->last()->source,
                'detail' => count($items).' sample terukur pada rentang '.$range.'.',
                'measured_at' => $latestMeasuredAt,
                'range' => $range,
            ]];
        })->all();
    }

    /** @param array<string, array<string, mixed>> $readings */
    public function record(array $readings): int
    {
        $recorded = 0;

        foreach ($readings as $metricKey => $reading) {
            if (! array_key_exists('value', $reading) || $reading['value'] === null) {
                continue;
            }

            $measuredAt = $reading['measured_at'] ?? now();
            $metadata = (array) ($reading['metadata'] ?? []);
            $metadata['detail'] = (string) ($reading['detail'] ?? 'Metrik terukur');
            if (in_array($reading['status'] ?? null, ['ok', 'warning', 'unknown', 'error', 'missing'], true)) {
                $metadata['reported_status'] = $reading['status'];
            }

            PlatformMetricSample::query()->create([
                'metric_key' => $metricKey,
                'value' => (float) $reading['value'],
                'unit' => (string) ($reading['unit'] ?? ''),
                'source' => (string) ($reading['source'] ?? 'telemetry'),
                'measured_at' => $measuredAt,
                'metadata' => $metadata,
            ]);
            $recorded++;
        }

        return $recorded;
    }
}
