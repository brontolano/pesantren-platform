<?php

return [
    /* Policy owner: 100 GB total; orphan cleanup may run after 30 days. */
    'disk' => env('CENTRAL_MEDIA_DISK', 'platform-private'),
    'directory' => trim((string) env('CENTRAL_MEDIA_DIRECTORY', 'blog/media'), '/'),
    'max_file_mb' => (int) env('CENTRAL_MEDIA_MAX_FILE_MB', 50),
    'max_upload_mb' => (int) env('CENTRAL_MEDIA_MAX_UPLOAD_MB', 1024),
    'limits_mb' => [
        'image' => (int) env('CENTRAL_MEDIA_IMAGE_MAX_MB', 20),
        'application/pdf' => (int) env('CENTRAL_MEDIA_PDF_MAX_MB', 50),
        'audio' => (int) env('CENTRAL_MEDIA_AUDIO_MAX_MB', 100),
        'video' => (int) env('CENTRAL_MEDIA_VIDEO_MAX_MB', 1024),
    ],
    'quota_gb' => (int) env('CENTRAL_MEDIA_QUOTA_GB', 100),
    'orphan_retention_days' => (int) env('CENTRAL_MEDIA_ORPHAN_RETENTION_DAYS', 30),
    'registration_retry_ttl_hours' => (int) env('CENTRAL_MEDIA_REGISTRATION_RETRY_TTL_HOURS', 24),
    'registration_retry_max_attempts' => (int) env('CENTRAL_MEDIA_REGISTRATION_RETRY_MAX_ATTEMPTS', 3),
    'scanner' => [
        'driver' => env('CENTRAL_MEDIA_SCANNER', 'disabled'),
        'binary' => env('CENTRAL_MEDIA_SCANNER_BINARY', 'clamscan'),
        'timeout_seconds' => (int) env('CENTRAL_MEDIA_SCANNER_TIMEOUT_SECONDS', 120),
        'required_in_production' => (bool) env('CENTRAL_MEDIA_SCANNER_REQUIRED_IN_PRODUCTION', true),
    ],
    'metadata' => [
        'driver' => env('CENTRAL_MEDIA_METADATA_DRIVER', 'disabled'),
        'ffprobe_binary' => env('CENTRAL_MEDIA_FFPROBE_BINARY', 'ffprobe'),
        'timeout_seconds' => (int) env('CENTRAL_MEDIA_FFPROBE_TIMEOUT_SECONDS', 120),
        'required_in_production' => (bool) env('CENTRAL_MEDIA_METADATA_REQUIRED_IN_PRODUCTION', true),
        'duration_limits_seconds' => [
            'audio' => (int) env('CENTRAL_MEDIA_AUDIO_MAX_DURATION_SECONDS', 3600),
            'video' => (int) env('CENTRAL_MEDIA_VIDEO_MAX_DURATION_SECONDS', 7200),
        ],
    ],
    'accepted_mimes' => [
        'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        'application/pdf', 'audio/mpeg', 'audio/ogg', 'audio/wav',
        'video/mp4', 'video/webm',
    ],
];
