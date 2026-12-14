<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

final class PlatformTenantDomain
{
    public const SUFFIX = '.pesantren.online';

    public static function subdomain(string $tenantId): string
    {
        $slug = Str::lower(trim($tenantId));

        return $slug.self::SUFFIX;
    }
}
