<?php

namespace App\Http\Middleware;

use App\Models\PlatformDomainHealth;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Database\Models\Domain;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengalihan sementara dari custom website ke subdomain sehat tenant.
 *
 * Hanya ledger health yang telah ditulis scheduler yang boleh mengaktifkan
 * redirect. Request biasa tidak pernah melakukan probe jaringan.
 */
class RedirectDomainFallback
{
    /** @var list<string> */
    private array $excludedPaths = [
        'up', 'admin', 'admin/*', 'api', 'api/*', 'livewire', 'livewire/*',
        '_tenant-storage', '_tenant-storage/*', 'ppdb/dok', 'ppdb/dok/*',
        'embed', 'embed/*', 'caddy/ssl-check', 'caddy/ssl-check/*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->getMethod(), ['GET', 'HEAD'], true)
            || in_array($request->getHost(), config('tenancy.central_domains', []), true)
            || $this->isExcluded($request)
            || ! $this->healthTableExists()) {
            return $next($request);
        }

        /** @var Domain|null $current */
        $current = Domain::query()
            ->where('domain', $request->getHost())
            ->where('type', 'website')
            ->first();
        if ($current === null) {
            return $next($request);
        }

        $health = PlatformDomainHealth::query()
            ->where('tenant_id', (string) $current->tenant_id)
            ->where('domain', (string) $current->domain)
            ->where('fallback_active', true)
            ->first();
        $target = trim((string) ($health?->fallback_domain ?? ''));
        if ($target === '' || $target === $request->getHost() || ! str_contains($target, '.')) {
            return $next($request);
        }

        $fallback = Domain::query()
            ->where('tenant_id', $current->tenant_id)
            ->where('domain', $target)
            ->where('type', 'subdomain')
            ->first();
        if ($fallback === null) {
            return $next($request);
        }

        $fallbackHealth = PlatformDomainHealth::query()
            ->where('tenant_id', (string) $current->tenant_id)
            ->where('domain', $target)
            ->where('status', 'normal')
            ->where('last_checked_at', '>=', now()->subMinutes(10))
            ->exists();
        if (! $fallbackHealth) {
            return $next($request);
        }

        return redirect()->away(
            'https://'.$target.$request->getRequestUri(),
            302,
        );
    }

    private function isExcluded(Request $request): bool
    {
        foreach ($this->excludedPaths as $path) {
            if ($request->is($path)) {
                return true;
            }
        }

        return false;
    }

    private function healthTableExists(): bool
    {
        return Schema::connection(config('tenancy.database.central_connection', config('database.default')))
            ->hasTable('platform_domain_health_checks');
    }
}
