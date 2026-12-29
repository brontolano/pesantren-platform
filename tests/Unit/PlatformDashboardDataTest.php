<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\PlatformDashboardData;
use PHPUnit\Framework\TestCase;

final class PlatformDashboardDataTest extends TestCase
{
    public function test_it_maps_the_workspace_summary_and_preserves_measured_zeroes(): void
    {
        $data = PlatformDashboardData::fromSnapshot($this->snapshot());

        self::assertSame([
            'total_tenants' => 1,
            'active_tenants' => 0,
            'inactive_tenants' => 1,
            'checked_tenants' => 1,
            'measured_at' => '2026-12-29T10:00:00Z',
        ], $data['summary']);
        self::assertSame(0, $data['online_accounts_5min']);
        self::assertSame(['registration' => ['status' => 'ok']], $data['data_status']);
        self::assertSame(['scheduled_at' => '2026-12-30T10:00:00Z'], $data['tenants_table'][0]['next_visit']);
        self::assertSame(['category' => 'domain'], $data['tenants_table'][0]['issues'][0]);
        self::assertSame(['label' => 'Scheduler', 'status' => 'ok'], $data['checks'][0]);
        self::assertArrayNotHasKey('metric_history', $data);
    }

    public function test_it_distinguishes_an_unavailable_source_from_an_empty_registry(): void
    {
        $snapshot = $this->snapshot();
        $snapshot['tenants_table_available'] = false;
        $snapshot['tenants']['available'] = false;
        $snapshot['server_health'] = [];
        $unavailable = PlatformDashboardData::fromSnapshot($snapshot);
        self::assertNull($unavailable['summary']['active_tenants']);
        self::assertNull($unavailable['summary']['checked_tenants']);
        self::assertNull($unavailable['online_accounts_5min']);
        self::assertSame([], $unavailable['tenants_table']);
        self::assertFalse($unavailable['tenants_table_available']);

        $snapshot['tenants_table_available'] = true;
        $snapshot['tenants_table'] = [];
        $snapshot['tenants'] = ['available' => true, 'total' => 0, 'enabled' => 0, 'disabled' => 0];
        $empty = PlatformDashboardData::fromSnapshot($snapshot);
        self::assertSame(0, $empty['summary']['checked_tenants']);
        self::assertTrue($empty['tenants_table_available']);
    }

    private function snapshot(): array
    {
        return [
            'checked_at' => '2026-12-29T10:00:00Z',
            'tenants' => ['available' => true, 'total' => 1, 'enabled' => 0, 'disabled' => 1],
            'tenants_table_available' => true,
            'tenants_table' => [[
                'id' => 'example',
                'name' => 'Contoh',
                'last_health_check' => '2026-12-29T09:00:00Z',
                'issues' => [['category' => 'domain', 'impact' => 'high']],
                'next_visit' => ['scheduled_at' => '2026-12-30T10:00:00Z', 'officer_user_id' => 1],
            ]],
            'server_health' => ['online_accounts_5min' => ['value' => 0]],
            'data_status' => ['registration' => ['status' => 'ok', 'detail' => 'Available']],
            'checks' => [],
            'runtime' => [['label' => 'Scheduler', 'status' => 'ok']],
            'metric_history' => [],
            'support' => [],
            'registration' => ['new' => 0],
            'mentoring' => [],
            'chat' => [],
            'active_incidents' => [],
            'recovered_incidents' => [],
            'critical_alerts' => [],
        ];
    }
}
