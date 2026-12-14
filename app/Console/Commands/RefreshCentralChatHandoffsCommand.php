<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Modules\AI\Services\CentralChatService;
use Throwable;

class RefreshCentralChatHandoffsCommand extends Command
{
    protected $signature = 'platform:chat-handoff-timeout';

    protected $description = 'Mengaktifkan kembali AI untuk antrean Live Chat pusat yang tidak diambil petugas';

    public function handle(CentralChatService $service): int
    {
        try {
            $count = $service->refreshExpiredHandoffs();
            $this->info("Handoff Live Chat yang diproses: {$count}.");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            Log::error('platform:chat-handoff-timeout gagal.', ['error' => $exception->getMessage()]);
            $this->error('Pemulihan timeout Live Chat gagal. Detail dicatat di log.');

            return self::FAILURE;
        }
    }
}
