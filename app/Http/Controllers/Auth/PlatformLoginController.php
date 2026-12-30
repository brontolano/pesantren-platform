<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class PlatformLoginController extends Controller
{
    public function show(Request $request): Response
    {
        if ($request->user()?->isPlatformSuperAdmin()) {
            return redirect('/platform');
        }

        $page = base_path('frontend/central/out/platform-login/index.html');
        abort_unless(is_file($page), 404, 'Next platform login export is missing.');
        $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));

        return response($html)->header('Cache-Control', 'private, no-store');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $email = Str::lower(trim($data['email']));
        $key = 'platform-login:'.sha1($email.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['email' => 'Terlalu banyak percobaan. Silakan tunggu satu menit.']);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $data['password']], false)) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['email' => 'Email atau kata sandi tidak valid.'])->onlyInput('email');
        }

        $user = $request->user();
        if (! $user instanceof User || ! $user->isPlatformSuperAdmin()) {
            Auth::logout();
            RateLimiter::hit($key, 60);
            return back()->withErrors(['email' => 'Akun ini tidak memiliki akses pusat.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $now = now()->getTimestamp();
        $request->session()->put(['platform.authenticated_at' => $now, 'platform.last_activity_at' => $now]);
        RateLimiter::clear($key);

        return redirect()->intended('/platform');
    }
}
