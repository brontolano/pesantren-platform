<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use JsonException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class CspReportController extends Controller
{
    private const MAX_BODY_BYTES = 65536;

    private const MAX_REPORTS_PER_BATCH = 20;

    private const ALLOWED_DIRECTIVES = [
        'base-uri',
        'connect-src',
        'default-src',
        'font-src',
        'form-action',
        'frame-ancestors',
        'img-src',
        'manifest-src',
        'media-src',
        'object-src',
        'script-src',
        'script-src-attr',
        'script-src-elem',
        'style-src',
        'style-src-attr',
        'style-src-elem',
        'worker-src',
    ];

    public function store(Request $request): Response
    {
        if (! in_array($request->getHost(), (array) config('tenancy.central_domains', []), true)) {
            return response()->noContent(Response::HTTP_NOT_FOUND);
        }

        if ((int) $request->headers->get('Content-Length', 0) > self::MAX_BODY_BYTES) {
            return response()->noContent(Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
        }

        $content = $request->getContent(true);
        $raw = is_resource($content)
            ? stream_get_contents($content, self::MAX_BODY_BYTES + 1)
            : $content;
        if (! is_string($raw) || strlen($raw) > self::MAX_BODY_BYTES) {
            return response()->noContent(Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
        }

        try {
            $payload = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return response()->noContent(Response::HTTP_BAD_REQUEST);
        }

        if (! is_array($payload)) {
            return response()->noContent(Response::HTTP_BAD_REQUEST);
        }

        if (isset($payload['csp-report']) && is_array($payload['csp-report'])) {
            $reports = [$payload['csp-report']];
        } elseif (array_is_list($payload)) {
            $reports = $payload;
        } else {
            $reports = [$payload];
        }

        if (count($reports) > self::MAX_REPORTS_PER_BATCH) {
            return response()->noContent(Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
        }

        $directiveCounts = [];
        foreach ($reports as $report) {
            if (! is_array($report)) {
                continue;
            }

            $body = is_array($report['body'] ?? null) ? $report['body'] : $report;
            $directive = $body['effectiveDirective']
                ?? $body['effective-directive']
                ?? $body['violated-directive']
                ?? 'unknown';
            $directive = is_string($directive) && preg_match('/\A[a-z0-9-]{1,80}\z/i', $directive) === 1
                ? strtolower($directive)
                : 'other';
            if (! in_array($directive, self::ALLOWED_DIRECTIVES, true)) {
                $directive = 'other';
            }
            $directiveCounts[$directive] = ($directiveCounts[$directive] ?? 0) + 1;
        }

        if ($directiveCounts !== []) {
            try {
                Log::notice('CSP report-only batch received.', [
                    'report_count' => array_sum($directiveCounts),
                    'directives' => $directiveCounts,
                ]);
            } catch (Throwable) {
                // Reporting failure must not affect the page that emitted it.
            }
        }

        return response()->noContent();
    }
}
