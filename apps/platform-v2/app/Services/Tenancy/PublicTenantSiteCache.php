<?php

namespace App\Services\Tenancy;

use App\Models\Organization;
use Closure;
use Illuminate\Support\Facades\Cache;

final class PublicTenantSiteCache
{
    public const TTL_SECONDS = 60;

    public static function profile(Organization $organization, Closure $resolver): array
    {
        return Cache::remember(self::key($organization, 'profile'), now()->addSeconds(self::TTL_SECONDS), $resolver);
    }

    public static function page(Organization $organization, string $slug, Closure $resolver): array
    {
        return Cache::remember(self::key($organization, 'page:'.$slug), now()->addSeconds(self::TTL_SECONDS), $resolver);
    }

    public static function navigation(Organization $organization, Closure $resolver): array
    {
        return Cache::remember(self::key($organization, 'navigation'), now()->addSeconds(self::TTL_SECONDS), $resolver);
    }

    public static function forgetProfile(Organization $organization): void
    {
        Cache::forget(self::key($organization, 'profile'));
    }

    public static function forgetPage(Organization $organization, string $slug): void
    {
        Cache::forget(self::key($organization, 'page:'.$slug));
    }

    public static function forgetNavigation(Organization $organization): void
    {
        Cache::forget(self::key($organization, 'navigation'));
    }

    private static function key(Organization $organization, string $resource): string
    {
        return 'public-tenant-site:'.$organization->getKey().':'.hash('sha256', $resource);
    }
}
