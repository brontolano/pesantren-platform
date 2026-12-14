<?php

namespace App\Console\Commands;

use App\Models\PlatformMaintenanceDelivery;
use Illuminate\Console\Command;

class PrunePlatformMaintenanceDeliveriesCommand extends Command
{
    protected $signature = 'platform:maintenance-prune';

    protected $description = 'Menghapus log delivery pemeliharaan platform yang lebih tua dari satu tahun';

    public function handle(): int
    {
        $deleted = PlatformMaintenanceDelivery::query()
            ->where('created_at', '<', now()->subYear())
            ->delete();

        $this->info("Log delivery pemeliharaan yang dihapus: {$deleted}.");

        return self::SUCCESS;
    }
}
