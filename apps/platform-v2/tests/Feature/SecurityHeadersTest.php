<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\TenantDomain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_responses_include_security_headers(): void
    {
        $this->get('/up')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $this->assertNull($this->get('/platform/login')->headers->get('Content-Security-Policy'));
    }

    public function test_production_content_security_policy_blocks_inline_scripts_and_external_origins(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->get('/platform/login')
            ->assertOk()
            ->assertHeader('Content-Security-Policy', "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'");
    }

    public function test_operator_and_tenant_login_pages_cannot_be_cached(): void
    {
        $organization = Organization::query()->create([
            'name' => 'Pondok Uji',
            'slug' => 'pondok-uji',
            'organization_type' => 'pesantren',
            'canonical_domain' => 'pondok-uji.test',
            'first_admin_email' => 'admin@pondok-uji.test',
            'tenant_database_name' => database_path('tenant-security-test.sqlite'),
            'tenant_database_username' => 'test',
            'setup_state' => 'ready',
            'service_state' => 'active',
        ]);
        TenantDomain::query()->create([
            'organization_id' => $organization->getKey(),
            'domain' => 'pondok-uji.test',
            'is_canonical' => true,
            'verified_at' => now(),
        ]);

        $platformLogin = $this->get('/platform/login')
            ->assertOk()
            ->assertHeader('Pragma', 'no-cache');
        $this->assertStringContainsString('private', (string) $platformLogin->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', (string) $platformLogin->headers->get('Cache-Control'));

        $tenantLogin = $this->get('http://pondok-uji.test/pondok/login')
            ->assertOk()
            ->assertHeader('Pragma', 'no-cache');
        $this->assertStringContainsString('private', (string) $tenantLogin->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', (string) $tenantLogin->headers->get('Cache-Control'));
    }

    public function test_hsts_is_added_for_secure_requests_outside_local_and_test_environments(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->get('https://localhost/up')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }
}
