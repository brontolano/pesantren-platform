<?php

namespace App\Http\Middleware;

use App\Models\PlatformOperator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $operator = $request->user('platform');

        abort_unless($operator instanceof PlatformOperator && $operator->hasPlatformPermission($permission), 403, 'Peran Anda tidak memiliki akses ke tindakan ini.');

        return $next($request);
    }
}
