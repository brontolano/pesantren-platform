<?php

return [
    'trusted_proxies' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('TRUSTED_PROXIES', '')),
    ), static fn (string $proxy): bool => $proxy !== '')),
    'platform_mfa_required' => in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)
        ? (bool) env('PLATFORM_MFA_REQUIRED', false)
        : true,
];
