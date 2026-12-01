<?php

namespace App\Services\Platform;

class PublicAddressResolver
{
    /** @return list<string> */
    public function resolve(string $host): array
    {
        if (! function_exists('dns_get_record') || ! $this->isHostname($host)) {
            return [];
        }

        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (! is_array($records)) {
            return [];
        }

        return collect($records)
            ->map(fn (array $record): ?string => $record['ip'] ?? $record['ipv6'] ?? null)
            ->filter(fn (?string $ip): bool => $ip !== null && $this->isPublicAddress($ip))
            ->unique()
            ->take(2)
            ->values()
            ->all();
    }

    public function isHostname(string $host): bool
    {
        return strlen($host) <= 253
            && preg_match('/\A(?=.{1,253}\z)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))*\z/i', $host) === 1;
    }

    public function isPublicAddress(string $ip): bool
    {
        $packed = @inet_pton($ip);
        if ($packed === false || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        if (strlen($packed) === 4) {
            foreach ([
                '0.0.0.0/8',
                '100.64.0.0/10',
                '192.0.0.0/24',
                '192.0.2.0/24',
                '192.88.99.0/24',
                '198.18.0.0/15',
                '198.51.100.0/24',
                '203.0.113.0/24',
                '224.0.0.0/4',
                '240.0.0.0/4',
            ] as $range) {
                if ($this->belongsToRange($packed, $range)) {
                    return false;
                }
            }

            return true;
        }

        // Only global-unicast IPv6 is a valid target. This excludes loopback,
        // link-local, unique-local, multicast and IPv4-mapped addresses.
        if (! $this->belongsToRange($packed, '2000::/3')) {
            return false;
        }

        foreach ([
            '2001::/23',
            '2001:20::/28',
            '2001:db8::/32',
            '2002::/16',
            '3fff::/20',
        ] as $range) {
            if ($this->belongsToRange($packed, $range)) {
                return false;
            }
        }

        return true;
    }

    private function belongsToRange(string $packedAddress, string $range): bool
    {
        [$network, $prefix] = explode('/', $range, 2);
        $packedNetwork = @inet_pton($network);
        if ($packedNetwork === false || strlen($packedAddress) !== strlen($packedNetwork)) {
            return false;
        }

        $prefix = (int) $prefix;
        $wholeBytes = intdiv($prefix, 8);
        if (substr($packedAddress, 0, $wholeBytes) !== substr($packedNetwork, 0, $wholeBytes)) {
            return false;
        }

        $remainingBits = $prefix % 8;
        if ($remainingBits === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remainingBits)) & 0xFF;

        return (ord($packedAddress[$wholeBytes]) & $mask) === (ord($packedNetwork[$wholeBytes]) & $mask);
    }
}

