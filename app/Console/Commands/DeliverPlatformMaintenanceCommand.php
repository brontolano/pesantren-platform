<?php

namespace App\Console\Commands;

use App\Services\PlatformMaintenanceDeliveryService;
use Illuminate\Console\Command;
use Throwable;

class DeliverPlatformMaintenanceCommand extends Command
{
    protected $signature = 'platform:maintenance-deliver';

    protected $description = 'Kirim notifikasi pemeliharaan platform yang jatuh tempo';

    public function handle(PlatformMaintenanceDeliveryService $delivery): int
    {
        try {
            $queued = $delivery->queueDue();
            $this->info("Delivery maintenance masuk antrean broadcast: {$queued} pekerjaan.");

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);
            $this->error('Delivery maintenance gagal: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
