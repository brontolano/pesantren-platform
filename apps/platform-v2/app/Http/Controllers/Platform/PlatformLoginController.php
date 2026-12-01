<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PlatformLoginController extends Controller
{
    public function create(): View
    {
        return view('auth.platform-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $key = 'platform-login:'.strtolower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak percobaan. Coba kembali beberapa menit lagi.']);
        }

        $guard = Auth::guard('platform');
        if (! $guard->attempt($credentials, false) || ! $guard->user()?->is_active) {
            $guard->logout();
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak cocok.']);
        }

        $operator = $guard->user();
        if ($operator->mfa_enabled) {
            $guard->logout();
            $request->session()->regenerate();
            $request->session()->put([
                'platform_mfa_pending_operator_id' => $operator->getKey(),
                'platform_mfa_pending_access_version' => $operator->access_version,
                'platform_mfa_challenge_at' => now()->timestamp,
            ]);
            RateLimiter::clear($key);

            return redirect()->route('platform.mfa.challenge');
        }

        $request->session()->regenerate();
        $request->session()->put('platform_access_version', $operator->access_version);
        RateLimiter::clear($key);

        return redirect()->intended(route('platform.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('platform')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('platform.login');
    }
}
