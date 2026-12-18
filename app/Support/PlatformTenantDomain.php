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

    public static function isManagedHost(string $domain): bool
    {
        $domain = Str::lower(trim($domain));
        if (! str_ends_with($domain, self::SUFFIX)) {
            return false;
        }

        $slug = substr($domain, 0, -strlen(self::SUFFIX));

        return strlen($slug) <= 63
            && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) === 1;
    }
}
