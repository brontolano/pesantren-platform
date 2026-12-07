<?php

declare(strict_types=1);

namespace App\Support;

use Modules\CMS\Models\WebsiteSetting;

/**
 * Registry tema untuk situs publik tenant.
 *
 * Registry ini sengaja terpisah dari PanelTheme. PanelTheme mengatur panel
 * Filament, sedangkan registry ini memilih komponen Inertia untuk situs publik.
 * Tema custom hanya tersedia pada tenant yang memang memilikinya.
 */
final class PublicWebsiteThemeRegistry
{
    public const SETTING_KEY = 'website_theme';

    public const DEFAULT = 'bawaan';

    /**
     * @var array<string, array{label: string, description: string, component: string, tenant_keys: list<string>}>
     */
    private const THEMES = [
        'bawaan' => [
            'label' => 'Tema bawaan pesantren',
            'description' => 'Tampilan utama dengan blok profil, artikel, galeri, FAQ, dan PPDB.',
            'component' => 'CMS/LandingPage',
            'tenant_keys' => [],
        ],
        'albakids' => [
            'label' => 'Tema Alba Kids',
            'description' => 'Tampilan custom Alba Kids dengan alur pendaftaran preschool.',
            'component' => 'CMS/AlbaKidsLandingV2',
            'tenant_keys' => ['albakids'],
        ],
    ];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::THEMES);
    }

    /** @return list<string> */
    public static function availableKeys(): array
    {
        return array_keys(static::available());
    }

    /**
     * @return array<string, array{label: string, description: string, component: string, tenant_keys: list<string>}>
     */
    public static function available(): array
    {
        $tenantKey = static::tenantKey();

        return array_filter(
            self::THEMES,
            static fn (array $theme, string $key): bool => $key === self::DEFAULT
                || in_array($tenantKey, $theme['tenant_keys'], true),
            ARRAY_FILTER_USE_BOTH
        );
    }

    /**
     * @return list<array{key: string, label: string, description: string}>
     */
    public static function options(): array
    {
        return collect(static::available())
            ->map(fn (array $theme, string $key): array => [
                'key' => $key,
                'label' => $theme['label'],
                'description' => $theme['description'],
            ])
            ->values()
            ->all();
    }

    public static function isAvailable(string $theme): bool
    {
        return array_key_exists($theme, static::available());
    }

    /**
     * Normalisasi input dari Livewire atau snapshot lama ke tema yang tersedia
     * pada tenant aktif.
     */
    public static function normalizeForTenant(?string $theme): string
    {
        if (is_string($theme) && static::isAvailable($theme)) {
            return $theme;
        }

        return static::current();
    }

    public static function current(): string
    {
        return static::storedOrLegacy() ?? self::DEFAULT;
    }

    /**
     * Komponen tema terpilih. Null berarti tidak ada pilihan registry sehingga
     * pemanggil dapat mempertahankan custom component legacy dari config.
     */
    public static function componentFor(?string $requested = null): ?string
    {
        if ($requested !== null) {
            return static::isAvailable($requested)
                ? self::THEMES[$requested]['component']
                : null;
        }

        $selected = static::storedOrLegacy();

        return $selected !== null ? self::THEMES[$selected]['component'] : null;
    }

    private static function storedOrLegacy(): ?string
    {
        try {
            $stored = WebsiteSetting::getTenantValue(self::SETTING_KEY);
            if (is_string($stored) && static::isAvailable($stored)) {
                return $stored;
            }
        } catch (\Throwable) {
            // Tabel website tenant belum siap; lanjutkan ke fallback legacy.
        }

        $tenantKey = static::tenantKey();
        $entry = (array) config('tenant-customization.tenants', []);
        $entry = $tenantKey !== null ? ($entry[$tenantKey] ?? []) : [];

        if (($entry['landing_component'] ?? null) === self::THEMES['albakids']['component']
            && static::isAvailable('albakids')) {
            return 'albakids';
        }

        return null;
    }

    private static function tenantKey(): ?string
    {
        try {
            $key = tenant()?->getTenantKey();

            return $key !== null && $key !== '' ? (string) $key : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
