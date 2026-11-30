<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformOperator;
use App\Services\Auth\PlatformMfaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PlatformMfaChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (! $this->hasPendingChallenge($request)) {
            return redirect()->route('platform.login')->withErrors(['code' => 'Sesi verifikasi berakhir. Masuk kembali untuk menerima kode baru.']);
        }

        return view('auth.platform-mfa-challenge');
    }

    public function store(Request $request, PlatformMfaService $mfa): RedirectResponse
    {
        if (! $this->hasPendingChallenge($request)) {
            return redirect()->route('platform.login')->withErrors(['code' => 'Sesi verifikasi berakhir. Masuk kembali untuk menerima kode baru.']);
        }

        $input = $request->validate(['code' => ['required', 'string', 'min:6', 'max:16', 'regex:/^[A-Za-z0-9 -]+$/']]);
        $operatorId = (int) $request->session()->get('platform_mfa_pending_operator_id');
        $key = 'platform-mfa:'.$operatorId.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Batas percobaan tercapai. Tunggu beberapa menit, lalu masuk kembali.']);
        }

        $operator = PlatformOperator::query()->find($operatorId);
        $pendingVersion = (int) $request->session()->get('platform_mfa_pending_access_version', 0);
        if (! $operator?->is_active || $pendingVersion !== (int) $operator->access_version || ! $mfa->verifyAndConsume($operator, $input['code'])) {
            RateLimiter::hit($key, 300);

            throw ValidationException::withMessages(['code' => 'Kode tidak cocok atau sudah dipakai. Periksa aplikasi autentikator atau gunakan kode pemulihan.']);
        }

        RateLimiter::clear($key);
        $request->session()->forget(['platform_mfa_pending_operator_id', 'platform_mfa_pending_access_version', 'platform_mfa_challenge_at']);
        Auth::guard('platform')->login($operator, false);
        $request->session()->regenerate();
        $request->session()->put('platform_access_version', $operator->access_version);

        return redirect()->route('platform.dashboard');
    }

    private function hasPendingChallenge(Request $request): bool
    {
        $createdAt = (int) $request->session()->get('platform_mfa_challenge_at', 0);
        $valid = $request->session()->has('platform_mfa_pending_operator_id')
            && $createdAt > 0
            && now()->timestamp - $createdAt <= 300;

        if (! $valid) {
            $request->session()->forget(['platform_mfa_pending_operator_id', 'platform_mfa_pending_access_version', 'platform_mfa_challenge_at']);
        }

        return $valid;
    }
}
