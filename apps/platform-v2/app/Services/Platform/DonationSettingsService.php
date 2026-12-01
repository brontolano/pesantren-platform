<?php

namespace App\Services\Platform;

use App\Models\DonationSettings;
use App\Models\PlatformOperator;
use App\Support\PlatformAudit;
use Illuminate\Support\Facades\DB;

final class DonationSettingsService
{
    public function current(): DonationSettings
    {
        return DonationSettings::query()->find(1) ?? new DonationSettings([
            'automatic_requests_enabled' => false,
            'cadence_months' => 1,
            'message' => null,
        ]);
    }

    public function update(array $values, PlatformOperator $operator, PlatformAudit $audit): DonationSettings
    {
        return DB::connection('central')->transaction(function () use ($values, $operator, $audit): DonationSettings {
            $settings = DonationSettings::query()->lockForUpdate()->find(1);
            if (! $settings) {
                $settings = new DonationSettings;
                $settings->id = 1;
            }
            $before = [
                'automatic_requests_enabled' => (bool) $settings->automatic_requests_enabled,
                'cadence_months' => (int) ($settings->cadence_months ?: 1),
                'message' => $settings->message,
            ];
            $settings->fill($values + ['updated_by' => $operator->getKey()])->save();
            $after = [
                'automatic_requests_enabled' => $settings->automatic_requests_enabled,
                'cadence_months' => $settings->cadence_months,
                'message' => $settings->message,
            ];
            if ($before !== $after) {
                $audit->record('donation.settings_changed', null, ['from' => $before, 'to' => $after], DonationSettings::class, $settings->getKey(), $operator);
            }

            return $settings;
        });
    }
}
