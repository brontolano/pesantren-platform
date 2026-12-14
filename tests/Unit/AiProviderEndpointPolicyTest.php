<?php

namespace Tests\Unit;

use Modules\AI\Services\Gateway\AiProviderEndpointPolicy;
use Tests\TestCase;

class AiProviderEndpointPolicyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('ai.gateway.tenant_provider.allowed_hosts', [
            'ai.example.test',
            '*.trusted.example.test',
        ]);
        config()->set('ai.gateway.tenant_provider.allow_http', false);
        config()->set('ai.central_provider.allowed_hosts', []);
        config()->set('ai.central_provider.allow_http', false);
        config()->set('ai.central_provider.allow_private_hosts', false);
    }

    public function test_hanya_host_allowlist_https_dan_subdomain_yang_diizinkan(): void
    {
        $policy = app(AiProviderEndpointPolicy::class);

        $this->assertTrue($policy->allows('https://ai.example.test/v1'));
        $this->assertTrue($policy->allows('https://tenant.trusted.example.test/v1'));
        $this->assertFalse($policy->allows('https://trusted.example.test/v1'));
        $this->assertFalse($policy->allows('https://other.example.test/v1'));
        $this->assertFalse($policy->allows('http://ai.example.test/v1'));
    }

    public function test_menolak_ip_privat_userinfo_query_fragment(): void
    {
        $policy = app(AiProviderEndpointPolicy::class);

        $this->assertFalse($policy->allows('https://127.0.0.1:11434/v1'));
        $this->assertFalse($policy->allows('https://user:pass@ai.example.test/v1'));
        $this->assertFalse($policy->allows('https://ai.example.test/v1?next=internal'));
        $this->assertFalse($policy->allows('https://ai.example.test/v1#fragment'));
    }

    public function test_provider_pusat_memerlukan_allowlist_dan_opt_in_lokal(): void
    {
        $policy = app(AiProviderEndpointPolicy::class);

        $this->assertFalse($policy->checkCentral('http://localhost:20128/v1')['allowed']);

        config()->set('ai.central_provider.allowed_hosts', ['localhost']);
        config()->set('ai.central_provider.allow_http', true);
        config()->set('ai.central_provider.allow_private_hosts', true);

        $this->assertTrue($policy->checkCentral('http://localhost:20128/v1')['allowed']);
        $this->assertFalse($policy->checkCentral('http://127.0.0.1:20128/v1')['allowed']);
    }
}
