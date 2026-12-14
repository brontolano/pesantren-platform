<?php

namespace App\Console\Commands;

use App\Contracts\CentralChatRetentionRunner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class AnonymizeCentralChatCommand extends Command
{
    protected $signature = 'platform:chat-anonymize';

    protected $description = 'Anonimkan percakapan Live Chat pusat yang melewati masa simpan 30 hari';

    public function handle(CentralChatRetentionRunner $service): int
    {
        try {
            $result = $service->anonymize();
            $this->info(sprintf(
                'Retensi Live Chat selesai: %d dipindai, %d percakapan dianonimkan, %d pesan dibersihkan.',
                $result['scanned'],
                $result['anonymized'],
                $result['messages'],
            ));
        } catch (Throwable $e) {
            Log::error('platform:chat-anonymize gagal.', ['error' => $e->getMessage()]);
            $this->error('Anonymization Live Chat gagal. Detail dicatat di log.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
