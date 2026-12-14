<?php

namespace App\Console\Commands;

use App\Services\PlatformDomainMonitoringService;
use Illuminate\Console\Command;

class CheckPlatformDomainHealthCommand extends Command
{
    protected $signature = 'platform:domain-health-check';

    protected $description = 'Periksa DNS, HTTPS, akses, dan waktu respons domain publik tenant';

    public function handle(PlatformDomainMonitoringService $monitor): int
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        $result = $monitor->checkAll();
        $this->info("Pemeriksaan domain selesai: {$result['checked']} dicek, {$result['failed']} bermasalah, {$result['skipped']} dilewati.");

        return self::SUCCESS;
    }
}
