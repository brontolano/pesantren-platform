<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsurePlatformStepUp;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

final class PlatformStepUpController extends Controller
{
    public function verify(Request $request): RedirectResponse
    {
        $operator = $request->user();
        abort_unless($operator instanceof User && $operator->tenant_id === null, 403);

        $throttleKey = 'platform.step-up:'.hash('sha256', $operator->getAuthIdentifier().'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'current_password' => 'Terlalu banyak percobaan autentikasi ulang. Coba lagi setelah satu menit.',
            ]);
        }

        try {
            $guard = (string) config('auth.defaults.guard', 'web');
            $request->validate([
                'current_password' => ['required', 'current_password:'.$guard],
            ]);
        } catch (ValidationException $exception) {
            RateLimiter::hit($throttleKey, 60);

            throw $exception;
        }

        RateLimiter::clear($throttleKey);
        $request->session()->forget('platform.step_up_totp_fingerprint');
        $request->session()->put([
            'platform.step_up_user_id' => (string) $operator->getAuthIdentifier(),
            'platform.step_up_expires_at' => now()->getTimestamp() + EnsurePlatformStepUp::VALIDITY_SECONDS,
            'platform.step_up_password_fingerprint' => EnsurePlatformStepUp::credentialFingerprint((string) $operator->getAuthPassword()),
        ]);

        try {
            app(AuditLogger::class)->log('platform.security.step_up.succeeded', $operator, null, [
                'scope' => 'sensitive_mutations',
                'factor' => 'password',
                'validity_seconds' => EnsurePlatformStepUp::VALIDITY_SECONDS,
            ]);
        } catch (Throwable) {
            $request->session()->forget([
                'platform.step_up_user_id',
                'platform.step_up_expires_at',
                'platform.step_up_password_fingerprint',
                'platform.step_up_totp_fingerprint',
            ]);
            abort(503, 'Tindakan ditahan karena catatan audit autentikasi ulang belum tersimpan. Coba lagi.');
        }

        return redirect()->back()->with('success', 'Verifikasi selesai. Ulangi tindakan yang tadi Anda pilih.');
    }
}
