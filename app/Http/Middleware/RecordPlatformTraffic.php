<?php

namespace App\Http\Middleware;

use App\Services\PlatformTrafficMetrics;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RecordPlatformTraffic
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        app(PlatformTrafficMetrics::class)->record($request, $response);

        return $response;
    }
}
