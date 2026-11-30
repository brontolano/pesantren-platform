<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

final class TrustConfiguredProxies
{
    public function handle(Request $request, Closure $next): Response
    {
        $headers = Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO;

        $proxies = config('security.trusted_proxies', []);
        if (array_intersect($proxies, ['*', '**', '0.0.0.0/0', '::/0']) !== []) {
            throw new InvalidArgumentException('TRUSTED_PROXIES must contain explicit proxy addresses or CIDRs; wildcard ranges are forbidden.');
        }

        $request::setTrustedProxies($proxies, $headers);

        return $next($request);
    }
}
