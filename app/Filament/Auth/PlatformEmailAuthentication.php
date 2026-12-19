<?php

declare(strict_types=1);

namespace App\Filament\Auth;

use App\Models\User;
use App\Services\AuditLogger;
use Closure;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Auth\MultiFactor\Email\Actions\SetUpEmailAuthenticationAction;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Facades\Filament;
use Filament\Forms\Components\OneTimeCodeInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use LogicException;
use SensitiveParameter;

final class PlatformEmailAuthentication extends EmailAuthentication
{
    public function sendCode(HasEmailAuthentication $user): bool
    {
        if (! ($user instanceof Model)) {
            throw new LogicException('The ['.$user::class.'] class must be an Eloquent model to use platform email authentication.');
        }

        if (! method_exists($user, 'notify')) {
            throw new LogicException('The ['.$user::class.'] model must support notifications to use platform email authentication.');
        }

        $rateLimitingKey = 'filament-email-authentication:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($rateLimitingKey, maxAttempts: 2)) {
            return false;
        }

        RateLimiter::hit($rateLimitingKey);

        $code = $this->generateCode();
        $expiresAt = now()->addMinutes($this->getCodeExpiryMinutes());

        Cache::put($this->codeCacheKey(session()->getId()), [
            'user_id' => (string) $user->getAuthIdentifier(),
            'hash' => Hash::make($code),
            'expires_at' => $expiresAt->getTimestamp(),
        ], $expiresAt);

        $user->notify(app($this->getCodeNotification(), [
            'code' => $code,
            'codeExpiryMinutes' => $this->getCodeExpiryMinutes(),
        ]));

        return true;
    }

    public function verifyCode(#[SensitiveParameter] string $code): bool
    {
        $cacheKey = $this->codeCacheKey(session()->getId());

        try {
            return Cache::lock($cacheKey.':consume', 10)->block(5, function () use ($cacheKey, $code): bool {
                $challenge = Cache::get($cacheKey);

                if (! is_array($challenge)
                    || ! is_string($challenge['user_id'] ?? null)
                    || ! is_string($challenge['hash'] ?? null)
                    || (int) ($challenge['expires_at'] ?? 0) <= now()->getTimestamp()) {
                    Cache::forget($cacheKey);

                    return false;
                }

                $operator = Filament::auth()->user();

                if ($operator instanceof User
                    && (string) $operator->getAuthIdentifier() !== $challenge['user_id']) {
                    return false;
                }

                $rateLimitingKey = 'platform-mfa:email-otp:'.hash('sha256', $challenge['user_id'].'|'.request()->ip());

                if (RateLimiter::tooManyAttempts($rateLimitingKey, 5)) {
                    return false;
                }

                RateLimiter::hit($rateLimitingKey, 60);

                if (! Hash::check($code, $challenge['hash'])) {
                    return false;
                }

                Cache::forget($cacheKey);
                RateLimiter::clear($rateLimitingKey);

                return true;
            });
        } catch (LockTimeoutException) {
            return false;
        }
    }

    /**
     * @return array<Action>
     */
    public function getActions(): array
    {
        $user = Filament::auth()->user();

        if (! ($user instanceof User) || $user->tenant_id !== null) {
            return [];
        }

        $setUpAction = SetUpEmailAuthenticationAction::make($this)
            ->schema($this->setUpSchema())
            ->action(function (): void {
                $operator = $this->centralOperator();

                abort_unless(! $this->isEnabled($operator), 409, 'Faktor email sudah aktif. Muat ulang profil lalu coba lagi.');

                DB::transaction(function () use ($operator): void {
                    $lockedOperator = User::query()
                        ->whereKey($operator->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    abort_unless(! $this->isEnabled($lockedOperator), 409, 'Faktor email sudah aktif. Muat ulang profil lalu coba lagi.');

                    $lockedOperator->toggleEmailAuthentication(true);
                    app(AuditLogger::class)->log(
                        'platform.security.mfa.email.enabled',
                        $lockedOperator,
                        null,
                        ['factor' => 'email_otp'],
                    );
                });

                $this->clearAttempts('email-setup', $operator);
                $this->clearAttempts('totp-email-setup', $operator);

                Notification::make()
                    ->title(__('filament-panels::auth/multi-factor/email/actions/set-up.notifications.enabled.title'))
                    ->success()
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->send();
            });

        $disableAction = Action::make('disableEmailAuthentication')
            ->label(__('filament-panels::auth/multi-factor/email/actions/disable.label'))
            ->color('danger')
            ->icon(Heroicon::LockOpen)
            ->link()
            ->modalWidth(Width::Medium)
            ->modalIcon(Heroicon::OutlinedLockOpen)
            ->modalHeading(__('filament-panels::auth/multi-factor/email/actions/disable.modal.heading'))
            ->modalDescription('Masukkan kata sandi saat ini dan kode TOTP terbaru. Faktor email hanya dapat dinonaktifkan jika TOTP aktif.')
            ->schema([
                $this->currentPasswordField(),
                $this->totpField('email-disable'),
            ])
            ->modalSubmitAction(fn (Action $action) => $action
                ->label(__('filament-panels::auth/multi-factor/email/actions/disable.modal.actions.submit.label')))
            ->action(function (): void {
                $operator = $this->centralOperator();

                abort_unless($this->isEnabled($operator), 403);
                abort_unless(PlatformAppAuthentication::make()->codeWindow(1)->isEnabled($operator), 409, 'Aktifkan TOTP sebelum menonaktifkan faktor email.');

                DB::transaction(function () use ($operator): void {
                    $lockedOperator = User::query()
                        ->whereKey($operator->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    abort_unless($this->isEnabled($lockedOperator), 409, 'Faktor email berubah. Muat ulang profil lalu coba lagi.');
                    abort_unless(PlatformAppAuthentication::make()->codeWindow(1)->isEnabled($lockedOperator), 409, 'TOTP harus tetap aktif agar MFA tidak kosong.');

                    $lockedOperator->toggleEmailAuthentication(false);
                    app(AuditLogger::class)->log(
                        'platform.security.mfa.email.disabled',
                        $lockedOperator,
                        null,
                        ['factor' => 'email_otp'],
                    );
                });

                $this->clearAttempts('totp-email-disable', $operator);

                Notification::make()
                    ->title(__('filament-panels::auth/multi-factor/email/actions/disable.notifications.disabled.title'))
                    ->success()
                    ->icon(Heroicon::OutlinedLockOpen)
                    ->send();
            })
            ->rateLimit(5);

        return [
            $setUpAction
                ->hidden(fn (): bool => $this->isEnabled($user)),
            $disableAction
                ->visible(fn (): bool => $this->isEnabled($user) && PlatformAppAuthentication::make()->codeWindow(1)->isEnabled($user)),
        ];
    }

    /** @return array<mixed> */
    private function setUpSchema(): array
    {
        $appAuthentication = PlatformAppAuthentication::make()->codeWindow(1);

        return [
            $this->currentPasswordField(),
            OneTimeCodeInput::make('emailCode')
                ->label(__('filament-panels::auth/multi-factor/email/actions/set-up.modal.form.code.label'))
                ->validationAttribute(__('filament-panels::auth/multi-factor/email/actions/set-up.modal.form.code.validation_attribute'))
                ->belowContent(Action::make('resend')
                    ->label(__('filament-panels::auth/multi-factor/email/actions/set-up.modal.form.code.actions.resend.label'))
                    ->link()
                    ->action(function (): void {
                        $operator = $this->centralOperator();

                        if (! $this->sendCode($operator)) {
                            Notification::make()
                                ->title(__('filament-panels::auth/multi-factor/email/actions/set-up.modal.form.code.actions.resend.notifications.throttled.title'))
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title(__('filament-panels::auth/multi-factor/email/actions/set-up.modal.form.code.actions.resend.notifications.resent.title'))
                            ->success()
                            ->send();
                    }))
                ->required()
                ->rule(function (): Closure {
                    return function (string $attribute, #[SensitiveParameter] mixed $value, Closure $fail): void {
                        $operator = $this->centralOperator();
                        $key = $this->limiterKey('email-setup', $operator);

                        if (RateLimiter::tooManyAttempts($key, 5)) {
                            $fail(__('filament-panels::auth/multi-factor/email/actions/set-up.modal.form.code.messages.rate_limited'));

                            return;
                        }

                        RateLimiter::hit($key, 60);

                        if (! is_string($value) || ! $this->verifyCode($value)) {
                            $fail(__('filament-panels::auth/multi-factor/email/actions/set-up.modal.form.code.messages.invalid'));
                        }
                    };
                }),
            OneTimeCodeInput::make('totpCode')
                ->label('Kode aplikasi autentikator aktif')
                ->visible(fn (): bool => $appAuthentication->isEnabled($this->centralOperator()))
                ->required(fn (): bool => $appAuthentication->isEnabled($this->centralOperator()))
                ->dehydrated(false)
                ->rule($this->totpRule('totp-email-setup'), fn (): bool => $appAuthentication->isEnabled($this->centralOperator())),
        ];
    }

    private function currentPasswordField(): TextInput
    {
        return TextInput::make('password')
            ->label(__('filament-panels::auth/multi-factor/app/actions/regenerate-recovery-codes.modal.form.password.label'))
            ->validationAttribute(__('filament-panels::auth/multi-factor/app/actions/regenerate-recovery-codes.modal.form.password.validation_attribute'))
            ->currentPassword(guard: Filament::getAuthGuard())
            ->password()
            ->autocomplete('current-password')
            ->revealable(Filament::arePasswordsRevealable())
            ->required()
            ->dehydrated(false);
    }

    private function totpField(string $scope): OneTimeCodeInput
    {
        return OneTimeCodeInput::make('totpCode')
            ->label('Kode aplikasi autentikator')
            ->required()
            ->rule($this->totpRule($scope));
    }

    private function totpRule(string $scope): Closure
    {
        $appAuthentication = PlatformAppAuthentication::make()->codeWindow(1);

        return function () use ($appAuthentication, $scope): Closure {
            return function (string $attribute, #[SensitiveParameter] mixed $value, Closure $fail) use ($appAuthentication, $scope): void {
                $operator = $this->centralOperator();
                $key = $this->limiterKey($scope, $operator);

                if (RateLimiter::tooManyAttempts($key, 5)) {
                    $fail('Terlalu banyak percobaan kode autentikator. Coba lagi setelah satu menit.');

                    return;
                }

                RateLimiter::hit($key, 60);

                if (! $appAuthentication->isEnabled($operator)
                    || ! is_string($value)
                    || ! $appAuthentication->verifyCode($value, shouldPreventCodeReuse: true)) {
                    $fail('Kode aplikasi autentikator tidak valid atau sudah digunakan.');
                }
            };
        };
    }

    private function centralOperator(): User
    {
        $operator = Filament::auth()->user();

        abort_unless($operator instanceof User && $operator->tenant_id === null, 403);

        return $operator;
    }

    private function limiterKey(string $scope, User $operator): string
    {
        return 'platform-mfa:'.$scope.':'.hash('sha256', $operator->getAuthIdentifier().'|'.request()->ip());
    }

    private function clearAttempts(string $scope, User $operator): void
    {
        RateLimiter::clear($this->limiterKey($scope, $operator));
    }

    private function codeCacheKey(string $sessionId): string
    {
        return 'platform.email_authentication_codes.'.hash('sha256', $sessionId);
    }
}
