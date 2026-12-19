<?php

declare(strict_types=1);

namespace App\Filament\Auth;

use App\Models\User;
use App\Services\AuditLogger;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Auth\MultiFactor\App\Actions\RegenerateAppAuthenticationRecoveryCodesAction;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Facades\Filament;
use Filament\Forms\Components\OneTimeCodeInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use SensitiveParameter;

final class PlatformAppAuthentication extends AppAuthentication
{
    public function generateSecret(): string
    {
        // Filament v5 memanggil generateSecretKey(16) secara eksplisit;
        // gunakan ukuran rekomendasi Google2FA v9 untuk enrollment baru.
        return $this->google2FA->generateSecretKey(32);
    }

    public function verifyCode(
        #[SensitiveParameter] string $code,
        #[SensitiveParameter] ?string $secret = null,
        bool $shouldPreventCodeReuse = false,
    ): bool {
        if (! $shouldPreventCodeReuse) {
            return parent::verifyCode($code, $secret);
        }

        $operator = Filament::auth()->user();

        if ($operator !== null
            && (! ($operator instanceof User)
                || $operator->tenant_id !== null
                || ! ($operator instanceof HasAppAuthentication))) {
            return false;
        }

        if ($secret === null) {
            if (! ($operator instanceof HasAppAuthentication)) {
                return false;
            }

            $secret = $this->getSecret($operator);
        }

        if (blank($secret)) {
            return false;
        }

        // During Filament's login challenge the guard is still unauthenticated.
        // The challenge closure supplies the pending user's secret, so the secret
        // itself is the stable lock scope until the guard has an operator ID.
        $operatorId = $operator instanceof User
            ? (string) $operator->getAuthIdentifier()
            : hash('sha256', $secret);
        $lockKey = 'platform.app_authentication.code_replay.'.hash(
            'sha256',
            $operatorId.'|'.$secret.'|'.$code,
        );

        try {
            return Cache::lock($lockKey, 10)->block(5, fn (): bool => parent::verifyCode(
                $code,
                $secret,
                shouldPreventCodeReuse: true,
            ));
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

        $recoveryCodesAction = RegenerateAppAuthenticationRecoveryCodesAction::make($this)
            ->schema([
                TextInput::make('password')
                    ->label(__('filament-panels::auth/multi-factor/app/actions/regenerate-recovery-codes.modal.form.password.label'))
                    ->validationAttribute(__('filament-panels::auth/multi-factor/app/actions/regenerate-recovery-codes.modal.form.password.validation_attribute'))
                    ->currentPassword(guard: Filament::getAuthGuard())
                    ->password()
                    ->autocomplete('current-password')
                    ->revealable(Filament::arePasswordsRevealable())
                    ->required()
                    ->dehydrated(false),
                OneTimeCodeInput::make('code')
                    ->label(__('filament-panels::auth/multi-factor/app/actions/regenerate-recovery-codes.modal.form.code.label'))
                    ->validationAttribute(__('filament-panels::auth/multi-factor/app/actions/regenerate-recovery-codes.modal.form.code.validation_attribute'))
                    ->required()
                    ->rule($this->totpRule('recovery-codes')),
            ])
            ->action(function (HasActions $livewire): void {
                $operator = $this->centralOperator();

                abort_unless($this->isEnabled($operator), 403);
                abort_unless($operator instanceof HasAppAuthenticationRecovery, 403);

                $recoveryCodes = $this->generateRecoveryCodes();

                DB::transaction(function () use ($operator, $recoveryCodes): void {
                    $lockedOperator = User::query()
                        ->whereKey($operator->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    abort_unless($this->isEnabled($lockedOperator), 409, 'Faktor TOTP berubah. Muat ulang profil lalu coba lagi.');

                    $this->saveRecoveryCodes($lockedOperator, $recoveryCodes);
                    app(AuditLogger::class)->log(
                        'platform.security.mfa.recovery_codes.regenerated',
                        $lockedOperator,
                        null,
                        ['factor' => 'totp'],
                    );
                });

                $this->clearTotpAttempts('recovery-codes', $operator);

                $livewire->mountAction('showNewRecoveryCodes', arguments: [
                    'recoveryCodes' => $recoveryCodes,
                ]);

                Notification::make()
                    ->title(__('filament-panels::auth/multi-factor/app/actions/regenerate-recovery-codes.notifications.regenerated.title'))
                    ->success()
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->send();
            });

        $disableAction = Action::make('disableAppAuthentication')
            ->label(__('filament-panels::auth/multi-factor/app/actions/disable.label'))
            ->color('danger')
            ->icon(Heroicon::LockOpen)
            ->link()
            ->modalWidth(Width::Medium)
            ->modalIcon(Heroicon::OutlinedLockOpen)
            ->modalHeading(__('filament-panels::auth/multi-factor/app/actions/disable.modal.heading'))
            ->modalDescription('Masukkan kata sandi saat ini dan kode TOTP terbaru untuk menonaktifkan faktor ini.')
            ->schema([
                TextInput::make('password')
                    ->label(__('filament-panels::auth/multi-factor/app/actions/regenerate-recovery-codes.modal.form.password.label'))
                    ->currentPassword(guard: Filament::getAuthGuard())
                    ->password()
                    ->autocomplete('current-password')
                    ->revealable(Filament::arePasswordsRevealable())
                    ->required()
                    ->dehydrated(false),
                OneTimeCodeInput::make('code')
                    ->label(__('filament-panels::auth/multi-factor/app/actions/disable.modal.form.code.label'))
                    ->validationAttribute(__('filament-panels::auth/multi-factor/app/actions/disable.modal.form.code.validation_attribute'))
                    ->required()
                    ->rule($this->totpRule('disable')),
            ])
            ->modalSubmitAction(fn (Action $action) => $action
                ->label(__('filament-panels::auth/multi-factor/app/actions/disable.modal.actions.submit.label')))
            ->action(function (): void {
                $operator = $this->centralOperator();

                abort_unless($operator instanceof HasAppAuthentication, 403);
                abort_unless($this->isEnabled($operator), 403);
                abort_unless(EmailAuthentication::make()->isEnabled($operator), 409, 'Aktifkan faktor email yang terverifikasi sebelum menonaktifkan TOTP.');

                DB::transaction(function () use ($operator): void {
                    $lockedOperator = User::query()
                        ->whereKey($operator->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    abort_unless($this->isEnabled($lockedOperator), 409, 'Faktor TOTP berubah. Muat ulang profil lalu coba lagi.');
                    abort_unless(EmailAuthentication::make()->isEnabled($lockedOperator), 409, 'TOTP adalah satu-satunya faktor MFA aktif.');

                    $this->saveSecret($lockedOperator, null);

                    if ($this->isRecoverable() && $lockedOperator instanceof HasAppAuthenticationRecovery) {
                        $this->saveRecoveryCodes($lockedOperator, null);
                    }

                    app(AuditLogger::class)->log(
                        'platform.security.mfa.totp.disabled',
                        $lockedOperator,
                        null,
                        ['factor' => 'totp'],
                    );
                });

                $this->clearTotpAttempts('disable', $operator);

                Notification::make()
                    ->title(__('filament-panels::auth/multi-factor/app/actions/disable.notifications.disabled.title'))
                    ->success()
                    ->icon(Heroicon::OutlinedLockOpen)
                    ->send();
            })
            ->rateLimit(5);

        return [
            PlatformSetUpAppAuthenticationAction::make($this)
                ->hidden(fn (): bool => $this->isEnabled($user)),
            $recoveryCodesAction
                ->visible(fn (): bool => $this->isEnabled($user) && $this->isRecoverable() && $this->canRegenerateRecoveryCodes()),
            $disableAction
                ->visible(fn (): bool => $this->isEnabled($user) && EmailAuthentication::make()->isEnabled($user)),
        ];
    }

    private function centralOperator(): User
    {
        $operator = Filament::auth()->user();

        abort_unless($operator instanceof User && $operator->tenant_id === null, 403);

        return $operator;
    }

    private function totpRule(string $action): Closure
    {
        return function () use ($action): Closure {
            return function (string $attribute, #[SensitiveParameter] mixed $value, Closure $fail) use ($action): void {
                $operator = $this->centralOperator();
                $key = 'platform-mfa:'.$action.':'.hash('sha256', $operator->getAuthIdentifier().'|'.request()->ip());

                if (RateLimiter::tooManyAttempts($key, 5)) {
                    $fail('Terlalu banyak percobaan kode autentikator. Coba lagi setelah satu menit.');

                    return;
                }

                RateLimiter::hit($key, 60);

                if (! $this->isEnabled($operator)
                    || ! is_string($value)
                    || ! $this->verifyCode($value, shouldPreventCodeReuse: true)) {
                    $fail('Kode aplikasi autentikator tidak valid atau sudah digunakan.');

                    return;
                }
            };
        };
    }

    private function clearTotpAttempts(string $action, User $operator): void
    {
        $key = 'platform-mfa:'.$action.':'.hash('sha256', $operator->getAuthIdentifier().'|'.request()->ip());

        RateLimiter::clear($key);
    }
}
