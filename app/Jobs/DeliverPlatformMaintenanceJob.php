<?php

namespace App\Jobs;

use App\Models\PlatformMaintenanceWindow;
use App\Services\PlatformMaintenanceDeliveryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DeliverPlatformMaintenanceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(
        public readonly int $windowId,
        public readonly string $event,
    ) {
        $this->onQueue('broadcast');
    }

    public function handle(PlatformMaintenanceDeliveryService $service): void
    {
        $window = PlatformMaintenanceWindow::query()->findOrFail($this->windowId);
        $service->dispatch($window, $this->event);
    }
}
