<?php

namespace App\Console\Commands;

use App\Models\PlatformChatNotificationLog;
use Illuminate\Console\Command;

class PurgeCentralChatNotificationLogsCommand extends Command
{
    protected $signature = 'platform:chat-notification-prune';

    protected $description = 'Menghapus log WhatsApp eskalasi Live Chat pusat yang lebih tua dari satu tahun';

    public function handle(): int
    {
        $deleted = PlatformChatNotificationLog::query()
            ->where('created_at', '<', now()->subYear())
            ->delete();

        $this->info("Log notifikasi Live Chat yang dihapus: {$deleted}.");

        return self::SUCCESS;
    }
}
