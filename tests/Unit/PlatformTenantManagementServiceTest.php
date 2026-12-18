<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\PlatformTenantManagementService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PlatformTenantManagementServiceTest extends TestCase
{
    public function test_custom_host_cannot_be_registered_as_a_managed_subdomain(): void
    {
        try {
            app(PlatformTenantManagementService::class)->create([
                'primary_domain' => 'login.example.org',
            ], new User);

            $this->fail('Custom host should be rejected as a managed subdomain.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('primary_domain', $exception->errors());
        }
    }

    public function test_custom_domain_cannot_claim_a_platform_managed_host(): void
    {
        try {
            app(PlatformTenantManagementService::class)->create([
                'primary_domain' => 'al-hikmah',
                'website_domain' => 'another-tenant.pesantren.online',
            ], new User);

            $this->fail('Platform host should be rejected as a custom domain.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('website_domain', $exception->errors());
        }
    }
}
