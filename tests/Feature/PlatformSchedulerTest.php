<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class PlatformSchedulerTest extends TestCase
{
    public function test_operational_platform_schedules_are_registered_with_expected_cadence(): void
    {
        Artisan::call('schedule:list', ['--json' => true]);
        $events = collect(json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR))
            ->keyBy(fn (array $event): string => str_replace('php artisan ', '', trim((string) $event['command'])));
        $expected = [
            'platform:maintenance-deliver' => '* * * * *',
            'platform:maintenance-prune' => '15 3 * * *',
            'platform:chat-sla-escalate' => '* * * * *',
            'platform:chat-notification-prune' => '10 3 * * *',
            'platform:chat-handoff-prune' => '*/10 * * * *',
            'platform:chat-handoff-timeout' => '* * * * *',
            'platform:chat-anonymize' => '45 2 * * *',
            'platform:metrics-sample' => '* * * * *',
            'platform:ai-tenant-health' => '*/5 * * * *',
            'platform:domain-health-check' => '*/5 * * * *',
            'platform:metrics-prune' => '30 3 * * *',
        ];

        foreach ($expected as $command => $expression) {
            $this->assertTrue($events->has($command), "Jadwal {$command} belum terdaftar.");

            $event = $events->get($command);
            $this->assertSame($expression, $event['expression'], "Frekuensi {$command} berubah.");
        }
    }
}
