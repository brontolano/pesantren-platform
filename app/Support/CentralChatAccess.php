<?php

namespace App\Support;

use App\Models\User;

/** Gerbang akses operator untuk Live Chat dan Customer Service pusat. */
final class CentralChatAccess
{
    public const OPERATOR = 'central_chat.operator';

    public static function can(?User $user): bool
    {
        if (! $user || $user->tenant_id !== null) {
            return false;
        }

        return $user->isPlatformSuperAdmin() || $user->can(self::OPERATOR);
    }
}
