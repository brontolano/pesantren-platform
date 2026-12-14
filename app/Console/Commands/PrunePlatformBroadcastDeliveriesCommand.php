<?php

namespace App\Console\Commands;

use App\Models\PlatformBroadcastDelivery;
use Illuminate\Console\Command;

class PrunePlatformBroadcastDeliveriesCommand extends Command
{
    protected $signature = 'platform:broadcast-prune';

    protected $description = 'Menghapus log delivery broadcast platform yang lebih tua dari satu tahun';

    public function handle(): int
    {
        $deleted = PlatformBroadcastDelivery::query()
            ->where('created_at', '<', now()->subYear())
            ->delete();

        $this->info("Log delivery broadcast yang dihapus: {$deleted}.");

        return self::SUCCESS;
    }
}
