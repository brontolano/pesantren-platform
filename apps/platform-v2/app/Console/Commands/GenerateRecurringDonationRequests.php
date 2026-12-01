<?php

namespace App\Console\Commands;

use App\Models\DonationBankAccount;
use App\Models\DonationRequest;
use App\Models\Organization;
use App\Services\Platform\DonationSettingsService;
use App\Support\PlatformAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GenerateRecurringDonationRequests extends Command
{
    protected $signature = 'donations:generate-recurring';

    protected $description = 'Buat permintaan donasi sukarela terjadwal untuk pesantren aktif.';

    public function handle(DonationSettingsService $settingsService, PlatformAudit $audit): int
    {
        $settings = $settingsService->current();
        if (! $settings->automatic_requests_enabled) {
            $this->info('Permintaan donasi otomatis sedang dimatikan.');

            return self::SUCCESS;
        }
        if (! DonationBankAccount::query()->where('is_active', true)->exists()) {
            $this->warn('Permintaan otomatis ditunda sampai rekening donasi aktif tersedia.');

            return self::SUCCESS;
        }

        $month = now()->format('Y-m');
        $cadence = max(1, (int) $settings->cadence_months);
        if ((((int) now()->format('n') - 1) % $cadence) !== 0) {
            $this->info('Belum masuk periode permintaan donasi berikutnya.');

            return self::SUCCESS;
        }

        $created = 0;
        Organization::query()->where('setup_state', 'ready')->where('service_state', 'active')->orderBy('id')->chunkById(100, function ($organizations) use ($month, $settings, $audit, &$created): void {
            foreach ($organizations as $organization) {
                $request = DB::connection('central')->transaction(function () use ($organization, $month, $settings, $audit): ?DonationRequest {
                    $donationRequest = DonationRequest::query()->firstOrCreate(
                        ['organization_id' => $organization->id, 'period_key' => $month],
                        [
                            'request_code' => 'DN-'.now()->format('ym').'-'.Str::upper(Str::random(6)),
                            'source' => 'recurring',
                            'status' => 'pending',
                            'message' => $settings->message,
                        ],
                    );

                    if (! $donationRequest->wasRecentlyCreated) {
                        return null;
                    }

                    $audit->record('donation.request_created', $organization->id, ['source' => 'recurring', 'request_code' => $donationRequest->request_code], DonationRequest::class, $donationRequest->getKey());

                    return $donationRequest;
                });
                if ($request) {
                    $created++;
                }
            }
        });

        $this->info("{$created} permintaan donasi sukarela dibuat untuk periode {$month}.");

        return self::SUCCESS;
    }
}
