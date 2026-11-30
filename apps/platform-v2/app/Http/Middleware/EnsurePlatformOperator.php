<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformOperator
{
    public function handle(Request $request, Closure $next): Response
    {
        $operator = $request->user('platform');
        abort_unless($operator?->is_active, 403, 'Akses operator platform diperlukan.');

        if ((int) $request->session()->get('platform_access_version', 0) !== (int) $operator->access_version) {
            Auth::guard('platform')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('platform.login')->withErrors(['email' => 'Akses akun berubah. Masuk kembali untuk melanjutkan.']);
        }

        if (config('security.platform_mfa_required') && ! $operator->mfa_enabled && ! $request->routeIs('platform.security.mfa*')) {
            return redirect()->route('platform.security.mfa')->with('error', 'Aktifkan MFA untuk melanjutkan ke ruang platform.');
        }

        return $next($request);
    }
}
