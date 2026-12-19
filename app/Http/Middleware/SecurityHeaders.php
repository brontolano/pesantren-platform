<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan global yang AMAN & non-breaking (red-team batch-1 / HIGH-002).
 *
 * Tidak memasang CSP pemblokir maupun X-Frame-Options secara global:
 *  - X-Frame-Options global akan MERUSAK embed widget CMS + form PPDB yang memang
 *    dirancang untuk di-iframe lintas-origin (kebijakan frame-nya diatur per-rute
 *    via CSP frame-ancestors di middleware masing-masing).
 *  - CSP pemblokir berisiko mematahkan Filament/Inertia/Vue. Surface /platform
 *    memakai baseline report-only untuk mengumpulkan nama directive saja.
 * Surface operator /platform tetap mendapat kebijakan frame pemblokir.
 *
 * Yang diset di sini hanya yang universal-aman: anti MIME-sniff, kebijakan
 * referrer, dan HSTS (semua domain sudah HTTPS via Caddy). Tak menimpa header
 * yang sudah diset middleware lain (defensif).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        if (! $headers->has('X-Content-Type-Options')) {
            $headers->set('X-Content-Type-Options', 'nosniff');
        }

        if (! $headers->has('Referrer-Policy')) {
            $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }

        // Halaman operator pusat tidak boleh dipasang dalam iframe. Kebijakan
        // ini dibatasi pada /platform agar embed publik tenant tetap berfungsi.
        if ($request->is('platform', 'platform/*')) {
            if (! $headers->has('X-Frame-Options')) {
                $headers->set('X-Frame-Options', 'DENY');
            }

            if (! $headers->has('Content-Security-Policy')) {
                $headers->set('Content-Security-Policy', "frame-ancestors 'none'");
            }

            $reportingEndpoints = (string) $headers->get('Reporting-Endpoints', '');
            if (preg_match('/(?:^|,)\s*csp-endpoint\s*=/i', $reportingEndpoints) !== 1) {
                $separator = $reportingEndpoints === '' ? '' : ', ';
                $headers->set(
                    'Reporting-Endpoints',
                    $reportingEndpoints.$separator.'csp-endpoint="'.$request->getSchemeAndHttpHost().'/api/security/csp-report"',
                );
            }

            if (! $headers->has('Content-Security-Policy-Report-Only')) {
                $headers->set(
                    'Content-Security-Policy-Report-Only',
                    "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; script-src 'self'; style-src 'self'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; report-to csp-endpoint; report-uri /api/security/csp-report",
                );
            }
        }

        // HSTS hanya pada koneksi aman; jangan kirim di HTTP (mencegah pin keliru).
        if ($request->isSecure() && ! $headers->has('Strict-Transport-Security')) {
            $headers->set('Strict-Transport-Security', 'max-age=15768000; includeSubDomains');
        }

        return $response;
    }
}
