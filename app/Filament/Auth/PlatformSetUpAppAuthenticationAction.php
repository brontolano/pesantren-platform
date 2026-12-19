<?php

declare(strict_types=1);

namespace App\Filament\Auth;

use App\Models\User;
use App\Services\AuditLogger;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Facades\Filament;
use Filament\Forms\Components\OneTimeCodeInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Image;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\UnorderedList;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use SensitiveParameter;

final class PlatformSetUpAppAuthenticationAction
{
    public static function make(AppAuthentication $appAuthentication): Action
    {
        $emailAuthentication = PlatformEmailAuthentication::make();

        return Action::make('setUpAppAuthentication')
            ->label(__('filament-panels::auth/multi-factor/app/actions/set-up.label'))
            ->color('primary')
            ->icon(Heroicon::LockClosed)
            ->link()
            ->mountUsing(function (HasActions $livewire) use ($appAuthentication, $emailAuthentication): void {
                $operator = self::centralOperator();
                abort_unless(! $appAuthentication->isEnabled($operator), 409, 'TOTP sudah aktif. Muat ulang profil lalu coba lagi.');

                $requiresEmailOtp = $emailAuthentication->isEnabled($operator);
                $payload = [
                    'secret' => $appAuthentication->generateSecret(),
                    ...($appAuthentication->isRecoverable()
                        ? ['recoveryCodes' => $appAuthentication->generateRecoveryCodes()]
                        : []),
                    'userId' => (string) $operator->getAuthIdentifier(),
                    'requiresEmailOtp' => $requiresEmailOtp,
                    'expiresAt' => now()->addMinutes(10)->getTimestamp(),
                ];

                $livewire->mergeMountedActionArguments([
                    'encrypted' => encrypt($payload),
                ]);

                if ($requiresEmailOtp && ! $emailAuthentication->sendCode($operator)) {
                    Notification::make()
                        ->title('Kode verifikasi email belum dapat dikirim. Coba kirim ulang dari formulir.')
                        ->danger()
                        ->send();
                }
            })
            ->modalWidth(Width::Large)
            ->closeModalByClickingAway(false)
            ->closeModalByEscaping(false)
            ->modalIcon(Heroicon::OutlinedLockClosed)
            ->modalIconColor('primary')
            ->modalHeading(__('filament-panels::auth/multi-factor/app/actions/set-up.modal.heading'))
            ->modalDescription('Masukkan kata sandi saat ini. Jika faktor email sudah aktif, kode email juga diperlukan sebelum autentikator baru dapat dipasang.')
            ->schema(fn (Action $action): array => self::formSchema($action, $appAuthentication, $emailAuthentication))
            ->modalSubmitAction(fn (Action $action) => $action
                ->label(__('filament-panels::auth/multi-factor/app/actions/set-up.modal.actions.submit.label')))
            ->action(function (array $arguments, HasActions $livewire) use ($appAuthentication): void {
                $operator = self::centralOperator();
                $payload = self::decryptPayload($arguments['encrypted'] ?? null);

                abort_unless(hash_equals((string) $payload['userId'], (string) $operator->getAuthIdentifier()), 403);

                $secret = (string) $payload['secret'];
                $recoveryCodes = is_array($payload['recoveryCodes'] ?? null) ? $payload['recoveryCodes'] : null;

                DB::transaction(function () use ($operator, $appAuthentication, $secret, $recoveryCodes): void {
                    $lockedOperator = User::query()
                        ->whereKey($operator->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    abort_unless(! $appAuthentication->isEnabled($lockedOperator), 409, 'TOTP sudah aktif. Muat ulang profil lalu coba lagi.');
                    abort_unless($lockedOperator instanceof HasAppAuthentication, 403);

                    $appAuthentication->saveSecret($lockedOperator, $secret);

                    if ($appAuthentication->isRecoverable()) {
                        abort_unless($lockedOperator instanceof HasAppAuthenticationRecovery && is_array($recoveryCodes), 403);
                        $appAuthentication->saveRecoveryCodes($lockedOperator, $recoveryCodes);
                    }

                    app(AuditLogger::class)->log(
                        'platform.security.mfa.totp.enabled',
                        $lockedOperator,
                        null,
                        ['factor' => 'totp'],
                    );
                });

                self::clearAttempts('setup-totp', $operator);
                self::clearAttempts('setup-email', $operator);

                if ($appAuthentication->isRecoverable() && is_array($recoveryCodes)) {
                    $livewire->mountAction('showNewRecoveryCodes', arguments: [
                        'recoveryCodes' => $recoveryCodes,
                    ]);
                }

                Notification::make()
                    ->title(__('filament-panels::auth/multi-factor/app/actions/set-up.notifications.enabled.title'))
                    ->success()
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->send();
            })
            ->registerModalActions([
                self::recoveryCodesModalAction(),
            ])
            ->rateLimit(5);
    }

    /**
     * @return array<Component | Action>
     */
    private static function formSchema(Action $action, AppAuthentication $appAuthentication, PlatformEmailAuthentication $emailAuthentication): array
    {
        return [
            Text::make(__('filament-panels::auth/multi-factor/app/actions/set-up.modal.content.qr_code.instruction'))
                ->color('neutral'),
            Image::make(
                url: fn (): string => $appAuthentication->generateQrCodeDataUri(
                    self::decryptPayload($action->getArguments()['encrypted'] ?? null)['secret'],
                ),
                alt: __('filament-panels::auth/multi-factor/app/actions/set-up.modal.content.qr_code.alt'),
            )
                ->imageHeight('12rem')
                ->alignCenter(),
            Group::make([
                Text::make(__('filament-panels::auth/multi-factor/app/actions/set-up.modal.content.text_code.instruction'))
                    ->color('neutral'),
                Text::make(fn (): string => self::decryptPayload($action->getArguments()['encrypted'] ?? null)['secret'])
                    ->fontFamily(FontFamily::Mono)
                    ->color('neutral')
                    ->copyable(),
            ])->dense(),
            TextInput::make('password')
                ->label(__('filament-panels::auth/multi-factor/app/actions/regenerate-recovery-codes.modal.form.password.label'))
                ->validationAttribute(__('filament-panels::auth/multi-factor/app/actions/regenerate-recovery-codes.modal.form.password.validation_attribute'))
                ->currentPassword(guard: Filament::getAuthGuard())
                ->password()
                ->autocomplete('current-password')
                ->revealable(Filament::arePasswordsRevealable())
                ->required()
                ->dehydrated(false),
            OneTimeCodeInput::make('emailCode')
                ->label('Kode dari faktor email yang sudah aktif')
                ->visible(fn (): bool => (bool) self::decryptPayload($action->getArguments()['encrypted'] ?? null)['requiresEmailOtp'])
                ->required(fn (): bool => (bool) self::decryptPayload($action->getArguments()['encrypted'] ?? null)['requiresEmailOtp'])
                ->dehydrated(false)
                ->belowContent(Action::make('resendEmailCode')
                    ->label(__('filament-panels::auth/multi-factor/email/actions/set-up.modal.form.code.actions.resend.label'))
                    ->link()
                    ->action(function () use ($emailAuthentication): void {
                        $operator = self::centralOperator();

                        if (! $emailAuthentication->isEnabled($operator) || ! $emailAuthentication->sendCode($operator)) {
                            Notification::make()
                                ->title('Kode verifikasi email belum dapat dikirim. Coba lagi setelah beberapa saat.')
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title(__('filament-panels::auth/multi-factor/app/actions/set-up.modal.form.code.actions.resend.notifications.resent.title'))
                            ->success()
                            ->send();
                    })
                    ->visible(fn (): bool => (bool) self::decryptPayload($action->getArguments()['encrypted'] ?? null)['requiresEmailOtp']))
                ->rule(function () use ($action, $emailAuthentication): Closure {
                    return function (string $attribute, #[SensitiveParameter] mixed $value, Closure $fail) use ($action, $emailAuthentication): void {
                        $payload = self::decryptPayload($action->getArguments()['encrypted'] ?? null);

                        if (! ($payload['requiresEmailOtp'] ?? false)) {
                            return;
                        }

                        $operator = self::centralOperator();
                        $key = self::limiterKey('setup-email', $operator);

                        if (RateLimiter::tooManyAttempts($key, 5)) {
                            $fail('Terlalu banyak percobaan kode email. Coba lagi setelah satu menit.');

                            return;
                        }

                        RateLimiter::hit($key, 60);

                        if (! $emailAuthentication->isEnabled($operator)
                            || ! is_string($value)
                            || ! $emailAuthentication->verifyCode($value)) {
                            $fail(__('filament-panels::auth/multi-factor/email/actions/set-up.modal.form.code.messages.invalid'));
                        }
                    };
                }, fn (): bool => (bool) self::decryptPayload($action->getArguments()['encrypted'] ?? null)['requiresEmailOtp']),
            OneTimeCodeInput::make('code')
                ->label(__('filament-panels::auth/multi-factor/app/actions/set-up.modal.form.code.label'))
                ->belowContent(__('filament-panels::auth/multi-factor/app/actions/set-up.modal.form.code.below_content'))
                ->validationAttribute(__('filament-panels::auth/multi-factor/app/actions/set-up.modal.form.code.validation_attribute'))
                ->required()
                ->rule(function () use ($action, $appAuthentication): Closure {
                    return function (string $attribute, #[SensitiveParameter] mixed $value, Closure $fail) use ($action, $appAuthentication): void {
                        $operator = self::centralOperator();
                        $payload = self::decryptPayload($action->getArguments()['encrypted'] ?? null);
                        $key = self::limiterKey('setup-totp', $operator);

                        if (RateLimiter::tooManyAttempts($key, 5)) {
                            $fail(__('filament-panels::auth/multi-factor/app/actions/set-up.modal.form.code.messages.rate_limited'));

                            return;
                        }

                        RateLimiter::hit($key, 60);

                        if (! is_string($value)
                            || ! $appAuthentication->verifyCode(
                                $value,
                                (string) $payload['secret'],
                                shouldPreventCodeReuse: true,
                            )) {
                            $fail(__('filament-panels::auth/multi-factor/app/actions/set-up.modal.form.code.messages.invalid'));
                        }
                    };
                }),
        ];
    }

    private static function recoveryCodesModalAction(): Action
    {
        return Action::make('showNewRecoveryCodes')
            ->modalHeading(__('filament-panels::auth/multi-factor/app/actions/set-up.modal.content.recovery_codes.instruction'))
            ->modalDescription('Simpan kode pemulihan ini di tempat aman. Setiap kode hanya dapat digunakan satu kali.')
            ->schema(fn (array $arguments): array => [
                Group::make([
                    UnorderedList::make(fn (): array => array_map(
                        fn (string $recoveryCode): Component => Text::make($recoveryCode)
                            ->fontFamily(FontFamily::Mono)
                            ->color('neutral'),
                        $arguments['recoveryCodes'],
                    )),
                    Text::make(fn (): Htmlable => new HtmlString(
                        __('filament-panels::auth/multi-factor/recovery-codes-modal-content.actions.0') .
                        ' ' .
                        Action::make('copy')
                            ->label(__('filament-panels::auth/multi-factor/recovery-codes-modal-content.actions.copy.label'))
                            ->link()
                            ->alpineClickHandler('
                                window.navigator.clipboard.writeText(' . Js::from(implode(PHP_EOL, $arguments['recoveryCodes'])) . ')
                            ')
                            ->toHtml() .
                        ' ' .
                        __('filament-panels::auth/multi-factor/recovery-codes-modal-content.actions.1') .
                        ' ' .
                        Action::make('download')
                            ->label(__('filament-panels::auth/multi-factor/recovery-codes-modal-content.actions.download.label'))
                            ->link()
                            ->url('data:application/octet-stream,' . urlencode(implode(PHP_EOL, $arguments['recoveryCodes'])))
                            ->extraAttributes(['download' => 'recovery-codes.txt'])
                            ->toHtml() .
                        ' ' .
                        __('filament-panels::auth/multi-factor/recovery-codes-modal-content.actions.2')
                    )),
                ])->dense(),
            ])
            ->modalWidth(Width::Large)
            ->closeModalByClickingAway(false)
            ->closeModalByEscaping(false)
            ->modalCloseButton(false)
            ->modalSubmitAction(fn (Action $action) => $action
                ->label(__('filament-panels::auth/multi-factor/app/actions/set-up.modal.actions.submit.label'))
                ->color('danger'))
            ->modalCancelAction(false)
            ->cancelParentActions();
    }

    /** @return array<string, mixed> */
    private static function decryptPayload(mixed $encrypted): array
    {
        abort_unless(is_string($encrypted), 403);

        try {
            $payload = decrypt($encrypted);
        } catch (\Throwable) {
            abort(403);
        }

        abort_unless(is_array($payload)
            && isset($payload['secret'], $payload['userId'], $payload['expiresAt'])
            && (int) $payload['expiresAt'] > now()->getTimestamp(), 403, 'Sesi pendaftaran TOTP kedaluwarsa. Buka ulang pengaturan MFA.');

        $operator = self::centralOperator();
        abort_unless(hash_equals((string) $payload['userId'], (string) $operator->getAuthIdentifier()), 403);

        return $payload;
    }

    private static function centralOperator(): User
    {
        $operator = Filament::auth()->user();

        abort_unless($operator instanceof User && $operator->tenant_id === null, 403);

        return $operator;
    }

    private static function limiterKey(string $scope, User $operator): string
    {
        return 'platform-mfa:'.$scope.':'.hash('sha256', $operator->getAuthIdentifier().'|'.request()->ip());
    }

    private static function clearAttempts(string $scope, User $operator): void
    {
        RateLimiter::clear(self::limiterKey($scope, $operator));
    }
}
