<?php

namespace App\Console\Commands;

use App\Services\PlatformMetricSampleStore;
use App\Services\PlatformMetricsAdapter;
use App\Services\PlatformAiProviderHealthCollector;
use App\Services\PlatformTenantTelemetryCollector;
use App\Services\PlatformTrafficMetrics;
use Illuminate\Console\Command;

class SamplePlatformMetricsCommand extends Command
{
    protected $signature = 'platform:metrics-sample';

    protected $description = 'Simpan sample metrik server platform untuk dashboard pusat';

    public function handle(
        PlatformMetricsAdapter $adapter,
        PlatformAiProviderHealthCollector $aiProviderHealth,
        PlatformTenantTelemetryCollector $tenantTelemetry,
        PlatformTrafficMetrics $trafficMetrics,
        PlatformMetricSampleStore $store,
    ): int
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        $recorded = $store->record([
            ...$adapter->capture(),
            'ai_provider_health' => $aiProviderHealth->capture(),
            ...$tenantTelemetry->capture(),
            ...$trafficMetrics->capture(),
        ]);
        $this->info("Sample metrik platform tersimpan: {$recorded}.");

        return self::SUCCESS;
    }
}
