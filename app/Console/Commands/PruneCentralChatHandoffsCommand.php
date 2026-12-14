<?php

namespace App\Console\Commands;

use App\Models\CentralChatHandoff;
use Illuminate\Console\Command;

class PruneCentralChatHandoffsCommand extends Command
{
    protected $signature = 'platform:chat-handoff-prune';

    protected $description = 'Menghapus kode handoff Live Chat pusat yang sudah kedaluwarsa';

    public function handle(): int
    {
        $deleted = CentralChatHandoff::query()
            ->where('expires_at', '<=', now())
            ->delete();

        $this->info("Kode handoff Live Chat yang dihapus: {$deleted}.");

        return self::SUCCESS;
    }
}
