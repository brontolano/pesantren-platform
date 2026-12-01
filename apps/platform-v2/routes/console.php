<?php

use App\Models\TenantDomain;
use App\Services\Platform\TechnicalMonitor;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment('Buat sistem pesantren yang sederhana untuk digunakan.');
})->purpose('Tampilkan kutipan inspiratif');

Schedule::command('donations:generate-recurring')->dailyAt('09:00')->withoutOverlapping();

Artisan::command('platform:websites:check', function (TechnicalMonitor $monitor): int {
    $checked = 0;
    $failed = 0;
    $degraded = 0;

    TenantDomain::query()
        ->where('purpose', 'public')
        ->whereNotNull('verified_at')
        ->whereHas('organization', fn ($query) => $query->where('setup_state', 'ready')->where('service_state', 'active'))
        ->orderBy('id')
        ->chunkById(25, function ($domains) use ($monitor, &$checked, &$failed, &$degraded): void {
            foreach ($domains as $domain) {
                $result = $monitor->checkWebsite($domain);
                $checked++;
                $failed += $result->state === 'failed' ? 1 : 0;
                $degraded += $result->state === 'degraded' ? 1 : 0;
            }
        });

    $this->info("Pemeriksaan website selesai: {$checked} domain, {$failed} bermasalah, {$degraded} perlu ditinjau.");

    return self::SUCCESS;
})->purpose('Periksa HTTPS untuk domain situs pesantren yang terverifikasi');

Schedule::command('platform:websites:check')->everyFiveMinutes()->withoutOverlapping(15);
