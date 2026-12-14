<?php

namespace Tests\Feature;

use App\Services\PlatformTrafficMetrics;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class PlatformTrafficMetricsTest extends TestCase
{
    public function test_counter_memisahkan_kunjungan_html_pusat_tenant_dan_request_aplikasi(): void
    {
        Config::set([
            'cache.default' => 'array',
            'tenancy.central_domains' => ['pesantren.online'],
            'platform.metrics.traffic_enabled' => true,
        ]);

        $service = app(PlatformTrafficMetrics::class);
        $window = Carbon::now()->startOfMinute();

        $publicRequest = Request::create('/', 'GET', [], [], [], ['HTTP_HOST' => 'pesantren.online']);
        $publicRoute = new Route('GET', '/', static fn () => null);
        $publicRoute->name('home');
        $publicRequest->setRouteResolver(static fn () => $publicRoute);
        $service->record($publicRequest, new Response('<html>pusat</html>', 200, ['Content-Type' => 'text/html']));

        $tenantPublicRequest = Request::create('/', 'GET', [], [], [], ['HTTP_HOST' => 'tenant.pesantren.online']);
        $tenantPublicRoute = new Route('GET', '/', static fn () => null);
        $tenantPublicRoute->name('home');
        $tenantPublicRequest->setRouteResolver(static fn () => $tenantPublicRoute);
        $tenantPublicRequest->attributes->set('platform_public_tenant_website', true);
        $service->record($tenantPublicRequest, new Response('<html>tenant</html>', 200, ['Content-Type' => 'text/html']));

        $tenantApplicationRequest = Request::create('/beranda', 'GET', [], [], [], ['HTTP_HOST' => 'tenant.pesantren.online']);
        $tenantApplicationRoute = new Route('GET', '/beranda', static fn () => null);
        $tenantApplicationRoute->name('tenant.app-shell');
        $tenantApplicationRequest->setRouteResolver(static fn () => $tenantApplicationRoute);
        $service->record($tenantApplicationRequest, new Response('<html>app</html>', 200, ['Content-Type' => 'text/html']));

        $applicationRequest = Request::create('/admin', 'GET', [], [], [], ['HTTP_HOST' => 'tenant.pesantren.online']);
        $applicationRoute = new Route('GET', '/admin', static fn () => null);
        $applicationRoute->name('tenant.dashboard');
        $applicationRequest->setRouteResolver(static fn () => $applicationRoute);
        $service->record($applicationRequest, new Response('{"ok":true}', 200, ['Content-Type' => 'application/json']));

        $readings = $service->capture($window->copy()->addMinute());

        $this->assertSame('ok', $readings['site_visits_central']['status']);
        $this->assertSame(1, $readings['site_visits_central']['value']);
        $this->assertSame('ok', $readings['site_visits_tenants']['status']);
        $this->assertSame(1, $readings['site_visits_tenants']['value']);
        $this->assertSame('ok', $readings['application_requests']['status']);
        $this->assertSame(2, $readings['application_requests']['value']);
        $this->assertSame('central_public_html_safe_requests_per_minute', $readings['site_visits_central']['metadata']['definition']);
        $this->assertSame('tenant_public_html_safe_requests_per_minute', $readings['site_visits_tenants']['metadata']['definition']);
    }

    public function test_counter_dapat_dinonaktifkan_tanpa_mengarang_nol(): void
    {
        Config::set([
            'cache.default' => 'array',
            'platform.metrics.traffic_enabled' => false,
        ]);

        $readings = app(PlatformTrafficMetrics::class)->capture();

        $this->assertSame('unknown', $readings['site_visits_central']['status']);
        $this->assertNull($readings['site_visits_central']['value']);
        $this->assertSame('unknown', $readings['site_visits_tenants']['status']);
        $this->assertNull($readings['site_visits_tenants']['value']);
        $this->assertSame('unknown', $readings['application_requests']['status']);
        $this->assertNull($readings['application_requests']['value']);
    }
}
