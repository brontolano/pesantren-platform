<?php

return [
    'driver' => env('SESSION_DRIVER', 'database'),
    'lifetime' => (int) env('SESSION_LIFETIME', 120),
    'expire_on_close' => false,
    'encrypt' => (bool) env('SESSION_ENCRYPT', true),
    'files' => storage_path('framework/sessions'),
    'connection' => env('SESSION_CONNECTION'),
    'table' => env('SESSION_TABLE', 'sessions'),
    'store' => env('SESSION_STORE'),
    'lottery' => [2, 100],
    'cookie' => env('PLATFORM_SESSION_COOKIE', 'po_v2_platform_session'),
    'platform_cookie' => env('PLATFORM_SESSION_COOKIE', 'po_v2_platform_session'),
    'tenant_cookie' => env('TENANT_SESSION_COOKIE', 'po_v2_tenant_session'),
    'path' => '/',
    'domain' => env('SESSION_DOMAIN'),
    'secure' => in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)
        ? (bool) env('SESSION_SECURE_COOKIE', false)
        : true,
    'http_only' => true,
    'same_site' => 'lax',
    'partitioned' => false,
];
