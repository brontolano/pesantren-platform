<?php

namespace App\Models;

use App\Auth\PlatformRole;
use App\Notifications\PasswordResetLinkNotification;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class PlatformOperator extends Authenticatable
{
    use Notifiable;

    protected $attributes = ['role' => 'operations'];

    protected $connection = 'central';

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active', 'mfa_enabled', 'mfa_secret', 'mfa_recovery_codes', 'mfa_last_counter', 'access_version'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'mfa_enabled' => 'boolean',
            'mfa_secret' => 'encrypted',
            'mfa_recovery_codes' => 'encrypted:array',
            'mfa_last_counter' => 'integer',
            'access_version' => 'integer',
        ];
    }

    public function platformRole(): PlatformRole
    {
        return PlatformRole::tryFrom((string) $this->role) ?? PlatformRole::Unassigned;
    }

    public function hasPlatformPermission(string $permission): bool
    {
        return $this->platformRole()->allows($permission);
    }

    public function sendPasswordResetNotification($token): void
    {
        if (! $this->is_active) {
            return;
        }

        $baseUrl = app()->environment('local', 'testing')
            ? request()->getSchemeAndHttpHost()
            : rtrim((string) config('app.url'), '/');

        $this->notify(new PasswordResetLinkNotification(
            $token,
            'platform.password.reset',
            $baseUrl,
            'akun operator Pesantren.online',
        ));
    }
}
