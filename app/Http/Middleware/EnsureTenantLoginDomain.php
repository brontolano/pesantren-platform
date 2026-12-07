<?php

namespace App\Http\Middleware;

use App\Support\TenantLoginDomain;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Menolak panel tenant pada domain custom yang belum terverifikasi. */
class EnsureTenantLoginDomain
{
    public function handle(Request $request, Closure $next): Response
    {
        TenantLoginDomain::resolve($request);

        return $next($request);
    }
}
