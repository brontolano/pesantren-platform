<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

/** Host and identity boundary for the public central Chat surface. */
final class CentralChatPublicAccess
{
    public static function allows(?Request $request = null): bool
    {
        return self::isCentralHost($request) || self::isDemoHost();
    }

    public static function isCentralHost(?Request $request = null): bool
    {
        $host = $request?->getHost() ?? request()->getHost();

        return in_array($host, config('tenancy.central_domains', []), true);
    }

    public static function isDemoHost(): bool
    {
        if (! (bool) config('demo.autologin_enabled', false)) {
            return false;
        }

        $tenant = function_exists('tenant') ? tenant() : null;

        return $tenant !== null
            && (string) $tenant->getTenantKey() === (string) config('demo.autologin_tenant', 'demo');
    }

    public static function isAllowedDemoDestination(string $url): bool
    {
        if (! (bool) config('demo.public_chat_handoff_enabled', false)) {
            return false;
        }

        $configured = self::demoPublicUrl();
        $target = parse_url(trim($url));

        if ($configured === null || ! is_array($target) || ! isset($target['scheme'], $target['host'])) {
            return false;
        }

        $destination = parse_url($configured);

        return is_array($destination)
            && strtolower((string) $target['scheme']) === strtolower((string) ($destination['scheme'] ?? ''))
            && strtolower((string) $target['host']) === strtolower((string) ($destination['host'] ?? ''))
            && (int) ($target['port'] ?? 0) === (int) ($destination['port'] ?? 0);
    }

    public static function demoPublicUrl(): ?string
    {
        $url = trim((string) config('demo.public_url', ''));
        $parts = parse_url($url);

        if ($url === '' || ! is_array($parts) || ! in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true) || ! isset($parts['host'])) {
            return null;
        }

        return rtrim($url, '/');
    }

    /** Tenant users must never be linked to a central conversation. */
    public static function eligibleUser(Request $request): ?User
    {
        if (! self::isCentralHost($request)) {
            return null;
        }

        $user = $request->user();

        return $user instanceof User && $user->tenant_id === null ? $user : null;
    }
}
