<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformOperator;
use App\Services\Auth\PlatformMfaService;
use App\Services\Auth\TotpService;
use App\Support\PlatformAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PlatformMfaController extends Controller
{
    public function show(Request $request): View
    {
        return view('platform.security-mfa', [
            'operator' => $request->user('platform'),
            'pendingSecret' => $request->session()->get('platform_mfa_enrollment_secret'),
            'recoveryCodes' => $request->session()->pull('platform_mfa_recovery_codes_once'),
        ]);
    }

    public function start(Request $request, TotpService $totp): RedirectResponse
    {
        $input = $request->validate(['password' => ['required', 'string']]);
        $operator = $request->user('platform');
        abort_unless($operator instanceof PlatformOperator, 403);
        $key = $this->attemptKey($request, $operator, 'enrollment-start');
        $this->ensureAttemptsRemain($key, 'password');
        if (! Hash::check($input['password'], $operator->getAuthPassword())) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['password' => 'Kata sandi tidak cocok. Masukkan kembali kata sandi akun ini.']);
        }
        if ($operator->mfa_enabled) {
            return redirect()->route('platform.security.mfa')->with('error', 'MFA sudah aktif pada akun ini.');
        }

        $request->session()->put('platform_mfa_enrollment_secret', $totp->generateSecret());
        RateLimiter::hit($key, 300);

        return redirect()->route('platform.security.mfa');
    }

    public function confirm(Request $request, TotpService $totp, PlatformMfaService $mfa, PlatformAudit $audit): RedirectResponse
    {
        $input = $request->validate(['code' => ['required', 'digits:6']]);
        $operator = $request->user('platform');
        abort_unless($operator instanceof PlatformOperator, 403);
        $key = $this->attemptKey($request, $operator, 'enrollment-confirm');
        $this->ensureAttemptsRemain($key);
        $secret = (string) $request->session()->get('platform_mfa_enrollment_secret', '');
        $counter = $secret === '' ? null : $totp->matchingCounter($secret, $input['code']);
        if ($counter === null) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['code' => 'Kode belum cocok. Pastikan waktu perangkat benar, lalu coba kode terbaru.']);
        }

        $codes = $mfa->generateRecoveryCodes();
        try {
            DB::connection('central')->transaction(function () use ($operator, $secret, $counter, $mfa, $codes, $audit): void {
                $locked = PlatformOperator::query()->lockForUpdate()->findOrFail($operator->getKey());
                if ($locked->mfa_enabled) {
                    throw ValidationException::withMessages(['code' => 'MFA sudah aktif. Muat ulang halaman keamanan akun.']);
                }
                $locked->forceFill([
                    'mfa_enabled' => true,
                    'mfa_secret' => $secret,
                    'mfa_recovery_codes' => $mfa->hashRecoveryCodes($codes),
                    'mfa_last_counter' => $counter,
                    'access_version' => $locked->access_version + 1,
                ])->save();
                $audit->record('operator.mfa_enabled', null, ['recovery_codes_created' => count($codes)], PlatformOperator::class, $locked->getKey(), $locked);
            });
        } catch (ValidationException $exception) {
            RateLimiter::hit($key, 300);
            throw $exception;
        }

        RateLimiter::clear($key);
        $request->session()->forget('platform_mfa_enrollment_secret');
        $request->session()->put('platform_access_version', $operator->fresh()->access_version);
        $request->session()->flash('platform_mfa_recovery_codes_once', $codes);

        return redirect()->route('platform.security.mfa')->with('success', 'MFA aktif. Simpan kode pemulihan yang tampil di halaman ini.');
    }

    public function disable(Request $request, PlatformMfaService $mfa, PlatformAudit $audit): RedirectResponse
    {
        abort_if(config('security.platform_mfa_required'), 403, 'MFA wajib aktif pada lingkungan ini.');
        $input = $request->validate(['password' => ['required', 'string'], 'code' => ['required', 'string', 'min:6', 'max:16']]);
        /** @var PlatformOperator $operator */
        $operator = $request->user('platform');
        abort_unless($operator instanceof PlatformOperator, 403);
        $key = $this->attemptKey($request, $operator, 'disable');
        $this->ensureAttemptsRemain($key);
        try {
            DB::connection('central')->transaction(function () use ($operator, $input, $mfa, $audit): void {
                $locked = PlatformOperator::query()->lockForUpdate()->findOrFail($operator->getKey());
                if (! Hash::check($input['password'], $locked->getAuthPassword()) || ! $mfa->verifyAndConsume($locked, $input['code'])) {
                    throw ValidationException::withMessages(['code' => 'Kata sandi atau kode autentikator tidak cocok. Periksa keduanya lalu coba lagi.']);
                }

                $locked->forceFill([
                    'mfa_enabled' => false,
                    'mfa_secret' => null,
                    'mfa_recovery_codes' => null,
                    'mfa_last_counter' => null,
                    'access_version' => $locked->access_version + 1,
                ])->save();
                $audit->record('operator.mfa_disabled', null, [], PlatformOperator::class, $locked->getKey(), $locked);
            });
        } catch (ValidationException $exception) {
            RateLimiter::hit($key, 300);
            throw $exception;
        }

        RateLimiter::clear($key);
        $request->session()->put('platform_access_version', $operator->fresh()->access_version);

        return redirect()->route('platform.security.mfa')->with('success', 'MFA dimatikan untuk akun ini.');
    }

    private function attemptKey(Request $request, PlatformOperator $operator, string $action): string
    {
        return 'platform-mfa-'.$action.':'.$operator->getKey().'|'.$request->ip();
    }

    private function ensureAttemptsRemain(string $key, string $field = 'code'): void
    {
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([$field => 'Batas percobaan tercapai. Tunggu beberapa menit, lalu coba lagi.']);
        }
    }
}
