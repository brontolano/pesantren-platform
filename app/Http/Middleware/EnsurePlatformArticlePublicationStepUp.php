<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\CentralArticle;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePlatformArticlePublicationStepUp
{
    public function handle(Request $request, Closure $next): Response
    {
        $routeArticle = $request->route('article');
        $status = $routeArticle instanceof CentralArticle
            ? (string) $routeArticle->status
            : (is_int($routeArticle) || (is_string($routeArticle) && ctype_digit($routeArticle))
                ? CentralArticle::query()->whereKey($routeArticle)->value('status')
                : null);

        if ($status === null) {
            return $next($request);
        }

        $requiresStepUp = $status === 'scheduled'
            || ($status !== 'published' && in_array($request->input('status'), ['scheduled', 'published'], true));

        if (! $requiresStepUp) {
            return $next($request);
        }

        return app(EnsurePlatformStepUp::class)->handle($request, $next);
    }
}
