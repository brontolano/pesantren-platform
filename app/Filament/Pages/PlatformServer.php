<?php

namespace App\Filament\Pages;

use App\Services\PlatformOperationsSnapshot;
use Filament\Facades\Filament;
use Filament\Pages\Page;

/**
 * DASH-01 — rincian kondisi server pusat.
 *
 * Halaman ini hanya menyajikan adapter yang sudah dimiliki snapshot operasional.
 * Nilai yang belum memiliki sumber tetap ditampilkan sebagai "Belum ada data".
 */
class PlatformServer extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-server-stack';

    protected static ?string $navigationLabel = 'Server';

    protected static string|\UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Kondisi Server';

    protected static ?string $slug = 'server';

    protected string $view = 'filament.pages.platform-server';

    public string $metricRange = '24h';

    public static function canAccess(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin'
            && (auth()->user()?->isPlatformSuperAdmin() ?? false);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function setMetricRange(string $range): void
    {
        $this->metricRange = in_array($range, ['24h', '7d', '30d'], true) ? $range : '24h';
    }

    /** @return array<string, mixed> */
    public function getViewData(): array
    {
        $snapshot = app(PlatformOperationsSnapshot::class)->capture(metricRange: $this->metricRange);

        return [
            'serverHealth' => $snapshot['server_health'] ?? [],
            'checks' => $snapshot['checks'] ?? [],
            'runtime' => $snapshot['runtime'] ?? [],
            'checkedAt' => $snapshot['checked_at'] ?? now(),
            'metricHistory' => $snapshot['metric_history'] ?? [],
            'metricRange' => $snapshot['metric_range'] ?? $this->metricRange,
        ];
    }
}
