<?php

namespace App\Console\Commands;

use App\Contracts\CentralChatSlaEscalationRunner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class EscalateCentralChatSlaCommand extends Command
{
    protected $signature = 'platform:chat-sla-escalate';

    protected $description = 'Membuat tiket internal untuk Live Chat pusat yang melewati SLA respons pertama';

    public function handle(CentralChatSlaEscalationRunner $service): int
    {
        try {
            $result = $service->run();
            $this->info(sprintf(
                'Pemeriksaan SLA Live Chat selesai: %d dicek, %d tiket dibuat.',
                $result['checked'],
                $result['escalated'],
            ));
        } catch (Throwable $e) {
            Log::error('platform:chat-sla-escalate gagal.', ['error' => $e->getMessage()]);
            $this->error('Pemeriksaan SLA Live Chat gagal. Detail dicatat di log.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
