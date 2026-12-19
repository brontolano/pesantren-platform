<?php

namespace App\Services;

use Illuminate\Http\Request;
use Modules\AI\Services\Gateway\CentralCache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Counter request platform yang tidak membawa data bisnis atau PII.
 * Counter disimpan di cache pusat karena request tenant dapat berjalan dalam
 * konteks cache bertag tenant.
 */
final class PlatformTrafficMetrics
{
    private const KEY_PREFIX = 'platform:traffic:';

    private const CENTRAL_PUBLIC_VISITS = 'central_public_visits';

    private const TENANT_PUBLIC_VISITS = 'tenant_public_visits';

    public function record(Request $request, Response $response): void
    {
        if (! (bool) config('platform.metrics.traffic_enabled', true)) {
            return;
        }

        if ($response->getStatusCode() >= 500 || $request->isMethodSafe() === false) {
            return;
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        if ($routeName === '' || $this->isExcludedRoute($routeName, $request)) {
            return;
        }

        $window = now()->startOfMinute()->format('YmdHi');
        if ($this->isCentralPublicHtml($request, $response, $routeName)) {
            $this->increment(self::CENTRAL_PUBLIC_VISITS, $window);

            return;
        }

        if ($this->isTenantPublicHtml($request, $response, $routeName)) {
            $this->increment(self::TENANT_PUBLIC_VISITS, $window);

            return;
        }

        if (! str_starts_with($routeName, 'public.')) {
            $this->increment('application_requests', $window);
        }
    }

    /** @return array<string, array<string, mixed>> */
    public function capture(?\DateTimeInterface $reference = null): array
    {
        $empty = [
            'site_visits_central' => $this->unknown('Belum ada counter kunjungan situs pusat.'),
            'site_visits_tenants' => $this->unknown('Belum ada counter kunjungan situs tenant.'),
            'application_requests' => $this->unknown('Belum ada counter permintaan aplikasi.'),
        ];

        if (! (bool) config('platform.metrics.traffic_enabled', true)) {
            return [
                'site_visits_central' => $this->unknown('Counter traffic dinonaktifkan oleh konfigurasi.'),
                'site_visits_tenants' => $this->unknown('Counter traffic dinonaktifkan oleh konfigurasi.'),
                'application_requests' => $this->unknown('Counter traffic dinonaktifkan oleh konfigurasi.'),
            ];
        }

        $reference = $reference instanceof \DateTimeInterface
            ? \Illuminate\Support\Carbon::instance($reference)
            : now();
        $window = $reference->copy()->subMinute()->startOfMinute();
        $windowEnd = $window->copy()->addMinute();

        try {
            $cache = CentralCache::repository();
            $central = $cache->get($this->key(self::CENTRAL_PUBLIC_VISITS, $window->format('YmdHi')));
            $tenants = $cache->get($this->key(self::TENANT_PUBLIC_VISITS, $window->format('YmdHi')));
            $application = $cache->get($this->key('application_requests', $window->format('YmdHi')));

            $metadata = [
                'window_start' => $window->toIso8601String(),
                'window_end' => $windowEnd->toIso8601String(),
                'definition' => 'completed_named_route_requests_per_minute',
            ];

            $empty['site_visits_central'] = $this->reading(
                value: $this->counterValue($central),
                detail: 'Kunjungan HTML GET/HEAD pada website pusat pada window terakhir.',
                metadata: [...$metadata, 'definition' => 'central_public_html_safe_requests_per_minute'],
            );
            $empty['site_visits_tenants'] = $this->reading(
                value: $this->counterValue($tenants),
                detail: 'Total kunjungan HTML GET/HEAD pada seluruh website tenant pada window terakhir.',
                metadata: [...$metadata, 'definition' => 'tenant_public_html_safe_requests_per_minute'],
            );
            $empty['application_requests'] = $this->reading(
                value: $this->counterValue($application),
                detail: 'Request route dinamis non-publik pada window terakhir.',
                metadata: $metadata,
            );
        } catch (Throwable) {
            // Fail-closed: counter yang tidak dapat dibaca bukan nol terukur.
        }

        return $empty;
    }

    private function increment(string $metric, string $window): void
    {
        try {
            $cache = CentralCache::repository();
            $key = $this->key($metric, $window);
            $cache->add($key, 0, max(120, (int) config('platform.metrics.traffic_cache_ttl_seconds', 7200)));
            $cache->increment($key);
        } catch (Throwable) {
            // Telemetry tidak boleh mengubah response bisnis.
        }
    }

    private function key(string $metric, string $window): string
    {
        return self::KEY_PREFIX.$metric.':'.$window;
    }

    private function counterValue(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 0 ? $value : null;
        }

        if (! is_string($value)) {
            return null;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_INT);

        return $parsed === false || $parsed < 0 ? null : $parsed;
    }

    private function isCentralPublicHtml(Request $request, Response $response, string $routeName): bool
    {
        $centralDomains = (array) config('tenancy.central_domains', []);
        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));

        return in_array($request->getHost(), $centralDomains, true)
            && ($request->isMethod('GET') || $request->isMethod('HEAD'))
            && str_contains($contentType, 'text/html')
            && ($routeName === 'home' || str_starts_with($routeName, 'public.'));
    }

    private function isTenantPublicHtml(Request $request, Response $response, string $routeName): bool
    {
        $centralDomains = (array) config('tenancy.central_domains', []);
        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        $publicTenantRoutes = [
            'home',
            'tenant.ppdb.form',
            'tenant.donasi.index',
            'tenant.donasi.terima-kasih',
            'tenant.cms.articles.show',
        ];

        return ! in_array($request->getHost(), $centralDomains, true)
            && ($request->isMethod('GET') || $request->isMethod('HEAD'))
            && str_contains($contentType, 'text/html')
            && (bool) $request->attributes->get('platform_public_tenant_website', false)
            && in_array($routeName, $publicTenantRoutes, true);
    }

    private function isExcludedRoute(string $routeName, Request $request): bool
    {
        return $request->is('up')
            || $request->is('_debugbar/*')
            || str_starts_with($routeName, 'livewire.')
            || str_starts_with($routeName, 'debugbar.')
            || str_contains($routeName, '.preview');
    }

    /** @return array<string, mixed> */
    private function unknown(string $detail): array
    {
        return [
            'status' => 'unknown',
            'value' => null,
            'unit' => 'request',
            'source' => 'central request counter',
            'detail' => $detail,
            'measured_at' => now(),
            'metadata' => [],
        ];
    }

    /** @param array<string, mixed> $metadata @return array<string, mixed> */
    private function reading(?int $value, string $detail, array $metadata): array
    {
        return [
            'status' => $value === null ? 'unknown' : 'ok',
            'value' => $value,
            'unit' => 'request/min',
            'source' => 'central request counter',
            'detail' => $value === null ? 'Belum ada sample counter pada window ini. '.$detail : $detail,
            'measured_at' => now(),
            'metadata' => $metadata,
        ];
    }
}
