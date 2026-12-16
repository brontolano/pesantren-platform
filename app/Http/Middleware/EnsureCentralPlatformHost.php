<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The /platform panel and central information surfaces are never tenant
 * surfaces. Keep the boundary explicit before tenant redirects or tenancy
 * initialization can process the request.
 */
class EnsureCentralPlatformHost
{
    public function handle(Request $request, Closure $next): Response
    {
        // Middleware ini dipasang di awal grup web, sebelum redirect domain dan
        // inisialisasi tenancy. Hanya permukaan pusat yang disebutkan di sini
        // yang dibatasi; route publik tenant lain tetap diproses normal.
        $centralSurfaces = [
            'platform', 'platform/*',
            'jelajahi-platform',
            'peta-situs',
            'tentang', 'kontak', 'cara-kerja', 'untuk-lembaga', 'layanan',
            'status-layanan', 'bantuan', 'keamanan-privasi',
            'privasi', 'ketentuan', 'aksesibilitas',
        ];

        $isCentralSurface = collect($centralSurfaces)->contains(
            fn (string $surface): bool => $request->is($surface),
        );

        if (! $isCentralSurface) {
            return $next($request);
        }

        abort_unless(
            in_array($request->getHost(), config('tenancy.central_domains', []), true),
            404,
        );

        return $next($request);
    }
}
