<?php

namespace App\Support;

use App\Models\User;

/** Server-side gate untuk Pesan Broadcast Pusat. */
final class PlatformBroadcastAccess
{
    public const SEND = 'central_notifications.broadcast';

    public static function can(?User $user): bool
    {
        if (! $user || $user->tenant_id !== null) {
            return false;
        }

        return $user->isPlatformSuperAdmin() || $user->can(self::SEND);
    }
}
