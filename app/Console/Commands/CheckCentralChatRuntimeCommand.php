<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\AI\Services\Gateway\AiGateway;
use Throwable;

/** Pemeriksaan runtime Chat pusat tanpa prompt atau inferensi. */
class CheckCentralChatRuntimeCommand extends Command
{
    protected $signature = 'platform:chat-runtime-check
        {--strict : Gagal bila Chat AI pusat belum aktif atau provider tidak sehat}';

    protected $description = 'Periksa flag Live Chat AI pusat dan health provider tanpa menjalankan inferensi';

    public function handle(AiGateway $gateway): int
    {
        $chatEnabled = (bool) config('ai.central_chat.enabled', false);
        $aiEnabled = (bool) config('ai.central_chat.ai_enabled', false);

        $this->line('Live Chat pusat: '.($chatEnabled ? 'aktif' : 'disabled'));
        $this->line('AI pusat: '.($aiEnabled ? 'aktif' : 'disabled'));

        if (! $chatEnabled || ! $aiEnabled) {
            $this->warn('Provider tidak diperiksa karena Chat AI pusat belum aktif.');

            return $this->option('strict') ? self::FAILURE : self::SUCCESS;
        }

        try {
            $reports = $gateway->providerHealth();
        } catch (Throwable $exception) {
            $this->error('Health provider gagal dibaca: '.$exception->getMessage());

            return self::FAILURE;
        }

        if ($reports === []) {
            $this->error('Tidak ada provider AI nyata yang terdaftar.');

            return self::FAILURE;
        }

        $healthy = false;
        foreach ($reports as $name => $report) {
            $ok = (bool) ($report['ok'] ?? false);
            $healthy = $healthy || $ok;
            $this->line(sprintf(
                'Provider %s: %s — %s',
                $name,
                $ok ? 'OK' : 'GAGAL',
                (string) ($report['detail'] ?? 'Tidak ada detail.'),
            ));
        }

        if (! $healthy) {
            $this->error('Tidak ada provider AI pusat yang sehat.');

            return self::FAILURE;
        }

        $this->info('Runtime Live Chat AI pusat siap menerima pemeriksaan aplikasi.');

        return self::SUCCESS;
    }
}
