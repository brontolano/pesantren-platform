<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use App\Filament\Auth\PlatformAppAuthentication;
use App\Services\AuditLogger;
use Closure;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\Pages\EditProfile;
use Filament\Forms\Components\OneTimeCodeInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;
use SensitiveParameter;

final class PlatformEditProfile extends EditProfile
{
    public function form(Schema $schema): Schema
    {
        $schema = parent::form($schema);
        $components = $schema->getComponents();

        $components[] = OneTimeCodeInput::make('platform_step_up_totp')
            ->label('Kode aplikasi autentikator')
            ->belowContent('Masukkan kode terbaru saat mengubah email atau kata sandi operator.')
            ->visible(fn (Get $get): bool => $this->requiresFreshTotp($get))
            ->required(fn (Get $get): bool => $this->requiresFreshTotp($get))
            ->dehydrated(false)
            ->rule(
                $this->freshTotpRule(),
                fn (Get $get): bool => $this->requiresFreshTotp($get),
            );

        return $schema->components($components);
    }

    private function requiresFreshTotp(Get $get): bool
    {
        $user = $this->getUser();

        $email = $get('email');

        return filled($get('password'))
            || (filled($email) && ((string) $email !== (string) $user->getAttributeValue('email')));
    }

    private function freshTotpRule(): Closure
    {
        return function (): Closure {
            return function (string $attribute, #[SensitiveParameter] mixed $value, Closure $fail): void {
                $user = $this->getUser();
                $rateLimitKey = 'platform-profile-step-up:'.hash('sha256', $user->getAuthIdentifier().'|'.request()->ip());

                if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
                    $fail('Terlalu banyak percobaan kode autentikator. Coba lagi setelah satu menit.');

                    return;
                }

                RateLimiter::hit($rateLimitKey, 60);

                if (! $user instanceof HasAppAuthentication
                    || ! PlatformAppAuthentication::make()->codeWindow(1)->isEnabled($user)
                    || blank($user->getAppAuthenticationSecret())) {
                    $fail('Aktifkan aplikasi autentikator sebelum mengubah email atau kata sandi operator.');

                    return;
                }

                if (! is_string($value) || ! PlatformAppAuthentication::make()->codeWindow(1)->verifyCode(
                    $value,
                    $user->getAppAuthenticationSecret(),
                    shouldPreventCodeReuse: true,
                )) {
                    $fail('Kode aplikasi autentikator tidak valid atau sudah digunakan.');

                    return;
                }
            };
        };
    }

    protected function handleRecordUpdate(Model $record, #[SensitiveParameter] array $data): Model
    {
        $requiresFreshTotp = array_key_exists('password', $data)
            || (array_key_exists('email', $data) && (string) $data['email'] !== (string) $record->getAttributeValue('email'));

        $updatedRecord = parent::handleRecordUpdate($record, $data);

        if ($requiresFreshTotp) {
            $changedFields = [];

            if (array_key_exists('email', $data) && (string) $data['email'] !== (string) $record->getAttributeValue('email')) {
                $changedFields[] = 'email_change_requested';
            }

            if (array_key_exists('password', $data)) {
                $changedFields[] = 'password';
            }

            app(AuditLogger::class)->log(
                'platform.security.operator_profile.credentials_change_submitted',
                $this->getUser(),
                $record,
                ['fields' => $changedFields],
            );

            $rateLimitKey = 'platform-profile-step-up:'.hash('sha256', $this->getUser()->getAuthIdentifier().'|'.request()->ip());
            RateLimiter::clear($rateLimitKey);
        }

        return $updatedRecord;
    }
}
