<?php

declare(strict_types=1);

namespace App\Support;

final class DemoHost
{
    public static function matches(string $host): bool
    {
        $configuredHost = parse_url((string) config('demo.public_url'), PHP_URL_HOST);

        return is_string($configuredHost) && strcasecmp($configuredHost, $host) === 0;
    }
}
