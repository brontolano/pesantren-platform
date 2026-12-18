<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\StaffLoginController;
use App\Http\Middleware\EnsureTenantLoginDomain;
use App\Http\Middleware\InitializeTenancyForApiRequests;
use App\Http\Middleware\InitializeTenancyForWebRequests;
use App\Support\PublicTenantDomain;
use App\Support\TenantLoginDomain;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Database\Models\Domain;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

/** Runtime guard untuk domain yang menjadi pintu login dan panel tenant. */
class TenantLoginDomainRuntimeTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensurePpdbTestingSchemaReady(['domains', 'tenants']);

        if (! Schema::connection('pgsql')->hasColumn('domains', 'verified_at')) {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }

        $this->truncatePpdbTables(['domains', 'tenants']);
    }

    public function test_unverified_custom_domains_are_rejected_before_login_and_panel(): void
    {
        foreach (['website', 'sistem'] as $type) {
            $host = "login-{$type}.test";
            $this->createDomain("login-{$type}", $host, $type, false);

            $request = $this->bindRequest($host);

            // StaffLoginController memanggil boundary yang sama sebelum
            // branding, session, atau Auth::attempt berjalan.
            $this->assertHttpStatus(404, fn () => app(StaffLoginController::class)->show());

            // Panel Filament memakai middleware server-side yang sama; tombol
            // atau redirect tidak boleh menjadi satu-satunya perlindungan.
            $this->assertHttpStatus(
                404,
                fn () => app(EnsureTenantLoginDomain::class)->handle(
                    $request,
                    fn (Request $nextRequest) => response('allowed'),
                ),
            );
        }
    }

    public function test_unverified_custom_website_domain_is_rejected_before_public_site_resolution(): void
    {
        $host = 'public-website-pending.test';
        $this->createDomain('public-website-pending', $host, 'website', false);

        $this->assertHttpStatus(404, fn () => PublicTenantDomain::resolve($this->bindRequest($host)));
    }

    public function test_managed_subdomain_remains_available_while_custom_website_domain_is_pending(): void
    {
        $managedHost = 'managed-domain-pending.pesantren.online';
        // Legacy rows can label a platform-owned host as website; trust its
        // platform suffix, not a stale type or absent TXT verification.
        $domain = $this->createDomain('managed-domain-pending', $managedHost, 'website', false);
        $domain->tenant->domains()->create([
            'domain' => 'website-pending.example.test',
            'type' => 'website',
        ]);
        $request = $this->bindRequest($managedHost);

        $this->assertSame($domain->id, TenantLoginDomain::resolve($request)->id);
        $this->assertSame($domain->id, PublicTenantDomain::resolve($request)->id);
    }

    public function test_legacy_unverified_custom_host_labeled_as_subdomain_is_rejected(): void
    {
        foreach ([
            'legacy-login-custom.example.test',
            'legacy-public-custom.example.test',
        ] as $host) {
            $this->createDomain(str_replace('.', '-', $host), $host, 'subdomain', false);
            $request = $this->bindRequest($host);

            $this->assertHttpStatus(404, fn () => TenantLoginDomain::resolve($request));
            $this->assertHttpStatus(404, fn () => PublicTenantDomain::resolve($request));
        }
    }

    public function test_global_tenancy_middleware_rejects_unverified_custom_hosts_for_web_and_api(): void
    {
        foreach (['website', 'sistem'] as $type) {
            $host = "global-pending-{$type}.test";
            $this->createDomain("global-pending-{$type}", $host, $type, false);
            $request = $this->bindRequest($host);

            $this->assertHttpStatus(404, fn () => app(InitializeTenancyForWebRequests::class)->handle(
                $request,
                fn (Request $nextRequest) => response('allowed'),
            ));
            $this->assertHttpStatus(404, fn () => app(InitializeTenancyForApiRequests::class)->handle(
                $request,
                fn (Request $nextRequest) => response('allowed'),
            ));
        }
    }

    public function test_verified_but_inactive_domain_is_rejected_before_login_and_panel(): void
    {
        $host = 'login-inactive.test';
        $this->createDomain('login-inactive', $host, 'sistem', true, false);
        $request = $this->bindRequest($host);

        $this->assertHttpStatus(503, fn () => app(StaffLoginController::class)->show());
        $this->assertHttpStatus(
            503,
            fn () => app(EnsureTenantLoginDomain::class)->handle(
                $request,
                fn (Request $nextRequest) => response('allowed'),
            ),
        );
    }

    public function test_verified_active_domain_is_allowed_by_login_boundary_and_panel(): void
    {
        $host = 'login-active.test';
        $domain = $this->createDomain('login-active', $host, 'sistem', true, true);
        $request = $this->bindRequest($host);

        $resolved = TenantLoginDomain::resolve($request);
        $this->assertSame($domain->id, $resolved->id);

        $response = app(EnsureTenantLoginDomain::class)->handle(
            $request,
            fn (Request $nextRequest) => response('allowed'),
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('allowed', $response->getContent());
    }

    private function createDomain(
        string $tenantId,
        string $host,
        string $type,
        bool $verified,
        bool $active = true,
    ): Domain {
        $tenant = $this->createTestTenant($tenantId, 'Pesantren '.ucfirst($type), $host);
        $tenant->forceFill(['is_active' => $active])->save();

        $domain = $tenant->domains()->firstOrFail();
        $domain->forceFill([
            'type' => $type,
            'verified_at' => $verified ? now() : null,
        ])->save();

        return $domain->fresh();
    }

    private function bindRequest(string $host): Request
    {
        $request = Request::create("https://{$host}/masuk", 'GET');
        app()->instance('request', $request);

        return $request;
    }

    private function assertHttpStatus(int $status, Closure $callback): void
    {
        try {
            $callback();
        } catch (HttpExceptionInterface $exception) {
            $this->assertSame($status, $exception->getStatusCode());

            return;
        }

        $this->fail("Expected HTTP {$status} boundary rejection.");
    }
}
