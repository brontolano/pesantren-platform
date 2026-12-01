<?php

return [
    'attachments' => [
        'clamav' => [
            // Empty by default. Uploads fail closed until a private ClamAV daemon is configured.
            'host' => env('SUPPORT_ATTACHMENT_SCAN_HOST'),
            'port' => (int) env('SUPPORT_ATTACHMENT_SCAN_PORT', 3310),
            'timeout' => (float) env('SUPPORT_ATTACHMENT_SCAN_TIMEOUT', 5),
        ],
    ],
];
