<?php

namespace App\Jobs;

use App\Models\PlatformBroadcast;
use App\Services\PlatformBroadcastService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class DeliverPlatformBroadcastJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(
        public readonly int $broadcastId,
        public readonly ?string $manualWhatsapp = null,
    ) {
        $this->onQueue('broadcast');
    }

    public function handle(PlatformBroadcastService $service): void
    {
        $broadcast = PlatformBroadcast::query()->findOrFail($this->broadcastId);
        $service->dispatch($broadcast, $this->manualWhatsapp);
    }

    public function failed(?Throwable $exception): void
    {
        app(PlatformBroadcastService::class)->markDispatchFailed($this->broadcastId);
    }
}
