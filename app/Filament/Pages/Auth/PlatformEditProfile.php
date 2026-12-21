<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use App\Services\AuditLogger;
use Filament\Auth\Pages\EditProfile;
use Illuminate\Database\Eloquent\Model;
use SensitiveParameter;

final class PlatformEditProfile extends EditProfile
{
    protected function handleRecordUpdate(Model $record, #[SensitiveParameter] array $data): Model
    {
        $emailChanged = array_key_exists('email', $data)
            && (string) $data['email'] !== (string) $record->getAttributeValue('email');
        $passwordChanged = filled($data['password'] ?? null);
        $requiresFreshPassword = $passwordChanged || $emailChanged;

        // Filament's profile form already validates the current password when
        // email or password changes. Keep that email/password-only re-check.
        $updatedRecord = parent::handleRecordUpdate($record, $data);

        if ($requiresFreshPassword) {
            $changedFields = [];

            if ($emailChanged) {
                $changedFields[] = 'email_change_requested';
            }

            if ($passwordChanged) {
                $changedFields[] = 'password';
            }

            app(AuditLogger::class)->log(
                'platform.security.operator_profile.credentials_change_submitted',
                $this->getUser(),
                $record,
                ['fields' => $changedFields],
            );
        }

        return $updatedRecord;
    }
}
