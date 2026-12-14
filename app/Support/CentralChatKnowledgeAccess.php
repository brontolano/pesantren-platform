<?php

namespace App\Support;

use App\Models\User;

/** Gerbang akses operator untuk knowledge resmi Chat pusat. */
final class CentralChatKnowledgeAccess
{
    public const MANAGE = 'central_chat.knowledge';

    public static function can(?User $user): bool
    {
        if (! $user || $user->tenant_id !== null) {
            return false;
        }

        return $user->isPlatformSuperAdmin() || $user->can(self::MANAGE);
    }
}
