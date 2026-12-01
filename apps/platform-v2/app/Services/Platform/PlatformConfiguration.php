<?php

namespace App\Services\Platform;

use App\Models\PlatformOperationalSetting;
use App\Models\PlatformOperator;
use App\Models\PlatformSetting;
use App\Support\PlatformAudit;
use Illuminate\Support\Facades\DB;

final class PlatformConfiguration
{
    public const TENANT_ONBOARDING_ENABLED = 'tenant_onboarding_enabled';

    private const OPERATIONAL_SETTINGS_KEY = 'operational_policies';

    private const OPERATIONAL_DEFAULTS = [
        'pilot_institution_name' => 'Pondok Pesantren Islam Internasional Terpadu Asy-Syifaa Wal Mahmuudiyyah',
        'pilot_institution_url' => 'https://asy-syifaa.com/',
        'pilot_first_flow' => 'Uji CMS pelanggan untuk melihat domain, status layanan, kesehatan website, dan log yang sudah disaring.',
        'support_whatsapp_number' => null,
        'support_ai_hours' => '24/7',
        'support_remote_hours' => '24/7',
        'support_onsite_schedule' => 'Jadwal onsite disepakati bersama tim support melalui WhatsApp.',
        'contribution_recipient_name' => null,
        'contribution_governance_owner' => null,
        'contribution_use' => 'Menunjang infrastruktur, sumber daya manusia, dan kebutuhan pengembangan Pesantren.online.',
        'data_retention_policy' => 'Data lembaga dihapus 1 tahun setelah layanan/langganan berakhir. Pelaksanaan penghapusan dan salinan cadangan perlu diverifikasi.',
        'incident_handling_target' => 'Penanganan gangguan 1–2 jam saat operasional stabil (target pemilik, belum terverifikasi sebagai SLA).',
        'maintenance_window_target' => 'Pemeliharaan terencana maksimal 1 hari kerja (target pemilik, perlu validasi operasional).',
        'rpo_hours' => null,
        'rto_hours' => null,
    ];

    public function onboardingEnabled(): bool
    {
        return (bool) (PlatformSetting::query()->find(self::TENANT_ONBOARDING_ENABLED)?->value ?? true);
    }

    public function operationalSettings(): array
    {
        $stored = PlatformOperationalSetting::query()
            ->find(self::OPERATIONAL_SETTINGS_KEY)
            ?->value;

        return array_replace(self::OPERATIONAL_DEFAULTS, is_array($stored) ? $stored : []);
    }

    public function updateOperationalSettings(array $values, PlatformOperator $operator, PlatformAudit $audit): void
    {
        $values = array_replace(self::OPERATIONAL_DEFAULTS, $values);

        DB::connection('central')->transaction(function () use ($values, $operator, $audit): void {
            $setting = PlatformOperationalSetting::query()
                ->lockForUpdate()
                ->find(self::OPERATIONAL_SETTINGS_KEY);
            $previous = array_replace(self::OPERATIONAL_DEFAULTS, is_array($setting?->value) ? $setting->value : []);

            $changedFields = collect($values)
                ->keys()
                ->filter(fn (string $key): bool => ($previous[$key] ?? null) !== ($values[$key] ?? null))
                ->values()
                ->all();

            if ($changedFields === []) {
                return;
            }

            PlatformOperationalSetting::query()->updateOrCreate(
                ['key' => self::OPERATIONAL_SETTINGS_KEY],
                ['value' => $values, 'updated_by' => $operator->getKey()],
            );

            $audit->record('platform.operational_settings_changed', null, [
                'changed_fields' => $changedFields,
            ], PlatformOperationalSetting::class, self::OPERATIONAL_SETTINGS_KEY, $operator);
        });
    }

    public function setOnboardingEnabled(bool $enabled, PlatformOperator $operator, PlatformAudit $audit): void
    {
        DB::connection('central')->transaction(function () use ($enabled, $operator, $audit): void {
            $setting = PlatformSetting::query()->lockForUpdate()->find(self::TENANT_ONBOARDING_ENABLED);
            $previous = (bool) ($setting?->value ?? true);

            if ($previous === $enabled) {
                return;
            }

            PlatformSetting::query()->updateOrCreate(
                ['key' => self::TENANT_ONBOARDING_ENABLED],
                ['value' => $enabled, 'updated_by' => $operator->getKey()],
            );

            $audit->record('platform.setting_changed', null, [
                'setting' => self::TENANT_ONBOARDING_ENABLED,
                'from' => $previous,
                'to' => $enabled,
            ], PlatformSetting::class, self::TENANT_ONBOARDING_ENABLED, $operator);
        });
    }
}
