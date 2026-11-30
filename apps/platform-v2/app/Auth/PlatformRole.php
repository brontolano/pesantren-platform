<?php

namespace App\Auth;

enum PlatformRole: string
{
    case Owner = 'owner';
    case Operations = 'operations';
    case Support = 'support';
    case Product = 'product';
    case Unassigned = '__unassigned';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Pemilik platform',
            self::Operations => 'Operasional',
            self::Support => 'Support',
            self::Product => 'Produk',
            self::Unassigned => 'Akses tidak dikenal',
        };
    }

    public function allows(string $permission): bool
    {
        return in_array('*', $this->permissions(), true) || in_array($permission, $this->permissions(), true);
    }

    private function permissions(): array
    {
        return match ($this) {
            self::Owner => ['*'],
            self::Operations => [
                'dashboard.view', 'organizations.view', 'organizations.manage',
                'operators.view', 'modules.view', 'organizations.modules.manage', 'communications.manage',
                'subscriptions.view', 'donations.manage', 'metrics.view', 'activity.view', 'profile.security.manage',
            ],
            self::Support => [
                'dashboard.view', 'support.accounts.view',
                'support.accounts.manage', 'support.tickets.view', 'support.tickets.manage', 'profile.security.manage',
            ],
            self::Product => [
                'dashboard.view', 'organizations.view', 'modules.view', 'modules.catalog.manage',
                'subscriptions.view', 'metrics.view', 'settings.view', 'settings.manage',
                'profile.security.manage',
            ],
            self::Unassigned => [],
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->reject(fn (self $role): bool => $role === self::Unassigned)
            ->mapWithKeys(fn (self $role): array => [$role->value => $role->label()])
            ->all();
    }
}
