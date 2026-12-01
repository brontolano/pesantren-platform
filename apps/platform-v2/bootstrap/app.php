<?php

use App\Http\Middleware\ApplySecurityHeaders;
use App\Http\Middleware\EnsurePlatformOperator;
use App\Http\Middleware\EnsurePlatformPermission;
use App\Http\Middleware\EnsureTenantSessionMatches;
use App\Http\Middleware\ResolvePanelSession;
use App\Http\Middleware\ResolveTenantContext;
use App\Http\Middleware\TrustConfiguredProxies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(TrustConfiguredProxies::class);
        $middleware->append(ApplySecurityHeaders::class);
        $middleware->append(ResolvePanelSession::class);
        $middleware->append(ResolveTenantContext::class);
        $middleware->redirectGuestsTo(function (Request $request): string {
            return $request->is('pondok', 'pondok/*') ? route('tenant.login') : route('platform.login');
        });
        $middleware->alias([
            'platform.operator' => EnsurePlatformOperator::class,
            'platform.permission' => EnsurePlatformPermission::class,
            'tenant.session' => EnsureTenantSessionMatches::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Laravel's default safe exception handling is retained.
    })
    ->create();
