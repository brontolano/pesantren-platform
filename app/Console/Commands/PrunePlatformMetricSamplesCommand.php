<?php

namespace App\Console\Commands;

use App\Models\PlatformMetricSample;
use Illuminate\Console\Command;

class PrunePlatformMetricSamplesCommand extends Command
{
    protected $signature = 'platform:metrics-prune {--days=31 : Hapus sample yang lebih tua dari jumlah hari ini}';

    protected $description = 'Pangkas histori telemetry platform di luar rentang dashboard';

    public function handle(): int
    {
        $days = max(31, (int) $this->option('days'));
        $deleted = PlatformMetricSample::query()
            ->where('measured_at', '<', now()->subDays($days))
            ->delete();

        $this->info("Sample telemetry platform dihapus: {$deleted} (retensi {$days} hari).");

        return self::SUCCESS;
    }
}
