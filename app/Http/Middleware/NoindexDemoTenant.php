<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\DemoHost;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NoindexDemoTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            ! $request->is('robots.txt')
            && ! $request->is('sitemap.xml')
            && DemoHost::matches($request->getHost())
        ) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
