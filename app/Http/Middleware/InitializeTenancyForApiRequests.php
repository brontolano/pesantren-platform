<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\TenantLoginDomain;
use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolve tenant context before authenticated API requests reach the guard.
 *
 * API routes are not part of the web middleware group, so they do not pass
 * through InitializeTenancyForWebRequests automatically. Without an explicit
 * resolver, a tenant token sent to the central host could read/write models
 * while tenancy is still uninitialized and bypass tenant-scoped queries.
 */
class InitializeTenancyForApiRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        // Ruang kerja pusat berjalan di database pusat dan sengaja tidak
        // membutuhkan konteks tenant. Host serta role platform tetap
        // diverifikasi ulang oleh PlatformWorkspaceApiController.
        if ($request->is('api/platform', 'api/platform/*')) {
            return $next($request);
        }

        if (! in_array($request->getHost(), config('tenancy.central_domains', []), true)) {
            TenantLoginDomain::resolve($request);
        }

        // Tidak semua endpoint API membutuhkan tenant (mis. katalog wilayah
        // publik di host pusat). Hanya route API yang benar-benar memakai
        // auth:sanctum yang boleh membuka konteks database tenant.
        if (! $this->routeRequiresTenantAuth($request)) {
            return $next($request);
        }

        // API requests can run in a long-lived worker. Never trust a tenant
        // context left by a previous request; resolve this request from its
        // host and clear it again before the worker handles another request.
        app('auth')->forgetGuards();

        if (tenancy()->initialized) {
            tenancy()->end();
        }

        if (in_array($request->getHost(), config('tenancy.central_domains', []), true)) {
            return response()->json(['message' => 'Tenant context required.'], 404);
        }

        return app(InitializeTenancyByDomain::class)->handle($request, function (Request $request) use ($next): Response {
            if (! tenancy()->initialized) {
                return response()->json(['message' => 'Tenant context required.'], 404);
            }

            try {
                return $next($request);
            } finally {
                tenancy()->end();
                app('auth')->forgetGuards();
            }
        });
    }

    private function routeRequiresTenantAuth(Request $request): bool
    {
        $route = $request->route();

        if ($route === null) {
            return false;
        }

        foreach ($route->gatherMiddleware() as $middleware) {
            if ($middleware === 'auth:sanctum'
                || $middleware === 'Illuminate\\Auth\\Middleware\\Authenticate:sanctum') {
                return true;
            }
        }

        return false;
    }
}
