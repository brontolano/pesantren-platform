<?php

namespace Tests\Feature;

use App\Http\Middleware\TrustConfiguredProxies;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    protected function tearDown(): void
    {
        Request::setTrustedProxies([], $this->forwardedHeaders());

        parent::tearDown();
    }

    public function test_forwarded_host_and_scheme_are_ignored_from_an_untrusted_peer(): void
    {
        config(['security.trusted_proxies' => ['10.20.0.4']]);

        $request = $this->proxiedRequest('198.51.100.8');
        $response = (new TrustConfiguredProxies)->handle($request, fn (Request $request): Response => new Response($request->getSchemeAndHttpHost()));

        $this->assertSame('http://internal.test', $response->getContent());
    }

    public function test_forwarded_host_and_scheme_are_used_from_an_explicitly_trusted_peer(): void
    {
        config(['security.trusted_proxies' => ['10.20.0.4']]);

        $request = $this->proxiedRequest('10.20.0.4');
        $response = (new TrustConfiguredProxies)->handle($request, fn (Request $request): Response => new Response($request->getSchemeAndHttpHost()));

        $this->assertSame('https://platform.example.test', $response->getContent());
    }

    public function test_wildcard_proxy_ranges_are_rejected(): void
    {
        config(['security.trusted_proxies' => ['*']]);

        $this->expectException(InvalidArgumentException::class);

        (new TrustConfiguredProxies)->handle(
            $this->proxiedRequest('10.20.0.4'),
            fn (): Response => new Response,
        );
    }

    private function forwardedHeaders(): int
    {
        return Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO;
    }

    private function proxiedRequest(string $remoteAddress): Request
    {
        $request = Request::create('http://internal.test/platform/login');
        $request->server->set('REMOTE_ADDR', $remoteAddress);
        $request->headers->set('X-Forwarded-Host', 'platform.example.test');
        $request->headers->set('X-Forwarded-Proto', 'https');

        return $request;
    }
}
