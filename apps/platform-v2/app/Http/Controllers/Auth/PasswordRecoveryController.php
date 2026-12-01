<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PlatformOperator;
use App\Models\TenantAdmin;
use App\Services\Auth\TenantPasswordBrokerFactory;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordRecoveryController extends Controller
{
    private const STATUS_MESSAGE = 'Jika alamat email terdaftar, tautan pemulihan akan dikirim. Periksa kotak masuk Anda.';

    public function createRequest(Request $request): View
    {
        return view('auth.password-request', $this->viewContext($request));
    }

    public function sendRequest(Request $request): RedirectResponse
    {
        $email = mb_strtolower(trim($request->validate([
            'email' => ['required', 'email', 'max:190'],
        ])['email']));
        $scope = $this->scope($request);
        $key = 'password-recovery:'.$scope.':'.$request->ip().':'.hash('sha256', $email);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->with('status', self::STATUS_MESSAGE);
        }

        RateLimiter::hit($key, 60);
        $this->passwordBroker($scope)->sendResetLink(['email' => $email]);

        return back()->with('status', self::STATUS_MESSAGE);
    }

    public function createReset(Request $request, string $token): View
    {
        return view('auth.password-reset', $this->viewContext($request) + [
            'email' => (string) $request->query('email', ''),
            'token' => $token,
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ]);
        $scope = $this->scope($request);
        $credentials = [
            'email' => mb_strtolower(trim($data['email'])),
            'password' => $data['password'],
            'password_confirmation' => $request->input('password_confirmation'),
            'token' => $data['token'],
        ];

        $status = DB::connection($scope === 'tenant' ? 'tenant' : 'central')->transaction(
            fn (): string => $this->passwordBroker($scope)->reset(
                $credentials,
                function (PlatformOperator|TenantAdmin $user, string $password) use ($scope): void {
                    $changes = ['password' => $password];
                    if ($scope === 'platform') {
                        $changes['access_version'] = (int) $user->access_version + 1;
                    }

                    $user->forceFill($changes)->save();
                },
            ),
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route($scope === 'tenant' ? 'tenant.login' : 'platform.login')
                ->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk kembali.');
        }

        return back()->withErrors(['email' => 'Tautan pemulihan tidak valid atau sudah kedaluwarsa. Minta tautan baru.']);
    }

    private function viewContext(Request $request): array
    {
        $scope = $this->scope($request);

        return [
            'scope' => $scope,
            'loginRoute' => $scope === 'tenant' ? 'tenant.login' : 'platform.login',
            'requestRoute' => $scope === 'tenant' ? 'tenant.password.email' : 'platform.password.email',
            'resetRoute' => $scope === 'tenant' ? 'tenant.password.update' : 'platform.password.update',
            'organization' => $scope === 'tenant' ? app('current-organization') : null,
        ];
    }

    private function scope(Request $request): string
    {
        return $request->routeIs('tenant.password.*') ? 'tenant' : 'platform';
    }

    private function broker(string $scope): string
    {
        return $scope === 'tenant' ? 'tenant-admins' : 'platform-operators';
    }

    private function passwordBroker(string $scope): PasswordBroker
    {
        return $scope === 'tenant'
            ? app(TenantPasswordBrokerFactory::class)->make()
            : Password::broker($this->broker($scope));
    }
}
