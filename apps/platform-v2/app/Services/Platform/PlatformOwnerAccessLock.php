<?php

namespace App\Services\Platform;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Serializes central changes to owner access and operator invitations. */
final class PlatformOwnerAccessLock
{
    public function acquire(): void
    {
        $lockedRows = DB::connection('central')
            ->table('platform_owner_access_locks')
            ->where('id', 1)
            ->increment('lock_version');

        if ($lockedRows !== 1) {
            throw new RuntimeException('Platform owner access lock is missing. Run database migrations before changing owner access.');
        }
    }
}
