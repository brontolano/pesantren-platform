<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Platform telemetry
    |--------------------------------------------------------------------------
    |
    | `host` membaca sumber yang tersedia dari runtime (procfs + filesystem).
    | `docker` memakai `docker stats` bila socket/binary memang tersedia.
    | `auto` mencoba Docker lalu kembali ke runtime host. `disabled` dipakai
    | untuk lingkungan yang belum menyediakan telemetry.
    |
    | Nilai yang tidak dapat diukur tidak boleh ditebak oleh dashboard.
    */
    'metrics' => [
        'source' => env('PLATFORM_METRICS_SOURCE', 'host'),
        'docker_binary' => env('PLATFORM_METRICS_DOCKER_BINARY', 'docker'),
        'docker_container' => env('PLATFORM_METRICS_DOCKER_CONTAINER', 'pesantren-app'),
        'docker_timeout_seconds' => (float) env('PLATFORM_METRICS_DOCKER_TIMEOUT', 2),
        'proc_root' => env('PLATFORM_METRICS_PROC_ROOT', '/proc'),
        'storage_path' => env('PLATFORM_METRICS_STORAGE_PATH'),
        'sample_interval_seconds' => (int) env('PLATFORM_METRICS_INTERVAL', 60),
        'stale_after_seconds' => (int) env('PLATFORM_METRICS_STALE_AFTER', 180),
        'tenant_telemetry_enabled' => (bool) env('PLATFORM_TENANT_TELEMETRY_ENABLED', true),
        'ai_provider_probe_enabled' => (bool) env('PLATFORM_AI_PROVIDER_PROBE_ENABLED', true),
        'traffic_enabled' => (bool) env('PLATFORM_TRAFFIC_ENABLED', true),
        'traffic_cache_ttl_seconds' => (int) env('PLATFORM_TRAFFIC_CACHE_TTL_SECONDS', 7200),
    ],

    'domain_monitoring' => [
        'enabled' => (bool) env('PLATFORM_DOMAIN_MONITORING_ENABLED', true),
        'timeout_seconds' => (float) env('PLATFORM_DOMAIN_MONITORING_TIMEOUT', 8),
        'connect_timeout_seconds' => (float) env('PLATFORM_DOMAIN_MONITORING_CONNECT_TIMEOUT', 3),
        'slow_response_ms' => (int) env('PLATFORM_DOMAIN_MONITORING_SLOW_MS', 3000),
        'slow_consecutive_threshold' => 3,
        'normal_consecutive_threshold' => 2,
        'unavailable_after_hours' => 24,
        'verify_tls' => (bool) env('PLATFORM_DOMAIN_MONITORING_VERIFY_TLS', true),
        'expected_ips' => array_values(array_filter(array_map(
            static fn (string $ip): string => trim($ip),
            explode(',', (string) env('PLATFORM_DOMAIN_EXPECTED_IPS', (string) env('DNS_SERVER_IP', ''))),
        ))),
    ],

    'incidents' => [
        // Tiga interval pemeriksaan domain lima menit tanpa bukti baru.
        'evidence_stale_after_seconds' => (int) env('PLATFORM_INCIDENT_EVIDENCE_STALE_AFTER', 900),
    ],
];
