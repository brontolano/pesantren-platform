<?php

namespace App\Support;

use App\Models\User;

final class CentralBlogAccess
{
    public const WRITE = 'central_blog.write';

    public const PREVIEW = 'central_blog.preview';

    public const PUBLISH = 'central_blog.publish';

    /** @return list<string> */
    public static function permissions(): array
    {
        return [self::WRITE, self::PREVIEW, self::PUBLISH];
    }

    public static function can(?User $user, string $permission): bool
    {
        if (! $user || $user->tenant_id !== null) {
            return false;
        }

        return $user->isPlatformSuperAdmin() || $user->can($permission);
    }

    public static function canEnterPanel(?User $user): bool
    {
        if (! $user || $user->tenant_id !== null) {
            return false;
        }

        return $user->isPlatformSuperAdmin()
            || $user->canAny([
                'view_dashboard',
                'manage_users',
                'manage_roles',
                CentralChatAccess::OPERATOR,
                CentralChatKnowledgeAccess::MANAGE,
                PlatformBroadcastAccess::SEND,
                ...self::permissions(),
            ]);
    }
}
