<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The /platform panel is a central control surface, never a tenant surface.
 * Keep the boundary explicit even when the request has already initialized
 * tenancy from a tenant domain.
 */
class EnsureCentralPlatformHost
{
    public function handle(Request $request, Closure $next): Response
    {
        // Middleware ini juga dipasang di awal grup web, bukan hanya pada
        // Filament. Batasi pemeriksaan ke path panel agar route publik tenant
        // tetap diproses oleh tenancy seperti biasa.
        if (! $request->is('platform') && ! $request->is('platform/*')) {
            return $next($request);
        }

        abort_unless(
            in_array($request->getHost(), config('tenancy.central_domains', []), true),
            404,
        );

        return $next($request);
    }
}
