<?php

namespace App\Models;

use App\Notifications\PasswordResetLinkNotification;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class TenantAdmin extends Authenticatable
{
    use Notifiable;

    protected $connection = 'tenant';

    protected $fillable = ['name', 'email', 'password', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function sendPasswordResetNotification($token): void
    {
        if (! $this->is_active) {
            return;
        }

        $organization = app('current-organization');
        $baseUrl = app()->environment('local', 'testing')
            ? request()->getSchemeAndHttpHost()
            : 'https://'.$organization->canonical_domain;

        $this->notify(new PasswordResetLinkNotification(
            $token,
            'tenant.password.reset',
            $baseUrl,
            'akun admin pesantren',
        ));
    }
}
