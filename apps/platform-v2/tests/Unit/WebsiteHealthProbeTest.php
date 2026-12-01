<?php

namespace Tests\Unit;

use App\Services\Platform\PublicAddressResolver;
use App\Services\Platform\WebsiteHealthProbe;
use Tests\TestCase;

class WebsiteHealthProbeTest extends TestCase
{
    public function test_invalid_host_is_rejected_before_dns_or_network_access(): void
    {
        $result = app(WebsiteHealthProbe::class)->check('127.0.0.1/admin');

        $this->assertSame('failed', $result['state']);
        $this->assertSame('website_domain_invalid', $result['failure_code']);
    }

    public function test_loopback_host_is_not_treated_as_a_public_monitor_target(): void
    {
        $addresses = new class extends PublicAddressResolver
        {
            public function resolve(string $host): array
            {
                return ['127.0.0.1'];
            }
        };
        $result = (new WebsiteHealthProbe($addresses))->check('localhost');

        $this->assertSame('failed', $result['state']);
        $this->assertSame('website_dns_unavailable', $result['failure_code']);
    }

    public function test_address_resolver_rejects_private_loopback_and_reserved_ranges(): void
    {
        $addresses = app(PublicAddressResolver::class);

        $this->assertFalse($addresses->isPublicAddress('127.0.0.1'));
        $this->assertFalse($addresses->isPublicAddress('10.10.0.5'));
        $this->assertFalse($addresses->isPublicAddress('192.0.2.10'));
        $this->assertFalse($addresses->isPublicAddress('100.64.0.1'));
        $this->assertFalse($addresses->isPublicAddress('198.18.0.1'));
        $this->assertFalse($addresses->isPublicAddress('2001:db8::1'));
        $this->assertFalse($addresses->isPublicAddress('fd00::1'));
        $this->assertTrue($addresses->isPublicAddress('8.8.8.8'));
        $this->assertTrue($addresses->isPublicAddress('2001:4860:4860::8888'));
    }
}

