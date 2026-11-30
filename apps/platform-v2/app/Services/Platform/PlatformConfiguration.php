<?php

namespace App\Services\Platform;

use App\Models\PlatformOperator;
use App\Models\PlatformSetting;
use App\Support\PlatformAudit;
use Illuminate\Support\Facades\DB;

final class PlatformConfiguration
{
    public const TENANT_ONBOARDING_ENABLED = 'tenant_onboarding_enabled';

    public function onboardingEnabled(): bool
    {
        return (bool) (PlatformSetting::query()->find(self::TENANT_ONBOARDING_ENABLED)?->value ?? true);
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
