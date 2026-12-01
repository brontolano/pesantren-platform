<?php

namespace App\Services\Tenancy;

class NativeDomainTxtRecordResolver implements DomainTxtRecordResolver
{
    public function values(string $host): array
    {
        if (! function_exists('dns_get_record')) {
            return [];
        }

        $records = @dns_get_record($host, DNS_TXT);
        if (! is_array($records)) {
            return [];
        }

        return collect($records)
            ->filter(fn (array $record): bool => is_array($record) && ($record['type'] ?? null) === 'TXT')
            ->map(fn (array $record): string => implode('', $record['entries'] ?? []))
            ->filter(fn (string $value): bool => $value !== '')
            ->values()
            ->all();
    }
}
