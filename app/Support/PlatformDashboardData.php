<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Arr;

/** TEN-05, SUP-01–03. Limit the dashboard JSON to the fields used by the central overview. */
final class PlatformDashboardData
{
    public static function fromSnapshot(array $snapshot): array
    {
        $tenants = ($snapshot['tenants']['available'] ?? false) ? $snapshot['tenants'] : [];
        $rowsAvailable = $snapshot['tenants_table_available'] ?? false;
        $rows = $rowsAvailable ? $snapshot['tenants_table'] : [];
        $statuses = Arr::only($snapshot['data_status'], ['registration', 'mentoring', 'incidents', 'critical_alerts']);

        return [
            // Same names as the workspace summary. A missing measurement is not a zero.
            'summary' => [
                'total_tenants' => $tenants['total'] ?? null,
                'active_tenants' => $tenants['enabled'] ?? null,
                'inactive_tenants' => $tenants['disabled'] ?? null,
                'checked_tenants' => $rowsAvailable && count($rows) === ($tenants['total'] ?? null)
                    ? count(array_filter($rows, fn (array $row): bool => isset($row['last_health_check'])))
                    : null,
                'measured_at' => $snapshot['checked_at'],
            ],
            'tenants_table_available' => $rowsAvailable,
            'tenants_table' => array_map(static function (array $row): array {
                return [
                    ...Arr::only($row, ['id', 'name', 'status', 'status_label', 'primary_domain']),
                    'issues' => self::onlyFields($row['issues'], ['category']),
                    'next_visit' => isset($row['next_visit']) ? Arr::only($row['next_visit'], ['scheduled_at']) : null,
                ];
            }, $rows),
            'data_status' => self::onlyFields($statuses, ['status']),
            'support' => Arr::only($snapshot['support'], ['available', 'open', 'urgent']),
            'registration' => Arr::only($snapshot['registration'], ['new']),
            'mentoring' => Arr::only($snapshot['mentoring'], ['scheduled', 'waiting_contact']),
            'chat' => Arr::only($snapshot['chat'], ['handoff_count']),
            'online_accounts_5min' => $snapshot['server_health']['online_accounts_5min']['value'] ?? null,
            'active_incidents' => self::onlyFields($snapshot['active_incidents'], ['id', 'service_scope', 'started_at']),
            'recovered_incidents' => self::onlyFields($snapshot['recovered_incidents'], ['id', 'resolved_at']),
            'critical_alerts' => self::onlyFields($snapshot['critical_alerts'], ['id', 'title', 'created_at']),
            'checks' => self::onlyFields(
                array_merge($snapshot['checks'], $snapshot['runtime']),
                ['label', 'status', 'detail', 'source', 'measured_at', 'action_url'],
            ),
        ];
    }

    private static function onlyFields(array $items, array $fields): array
    {
        return array_map(static fn (array $item): array => Arr::only($item, $fields), $items);
    }
}
