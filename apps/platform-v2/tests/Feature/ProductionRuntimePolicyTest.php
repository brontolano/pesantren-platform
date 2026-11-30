<?php

namespace Tests\Feature;

use App\Support\ProductionRuntimeGuard;
use Tests\TestCase;

class ProductionRuntimePolicyTest extends TestCase
{
    public function test_safe_production_configuration_passes_the_runtime_guard(): void
    {
        $this->configureSafeProductionRuntime();

        $this->assertSame([], app(ProductionRuntimeGuard::class)->violations());
    }

    public function test_insecure_production_configuration_is_reported_without_exposing_values(): void
    {
        $this->configureSafeProductionRuntime();
        config([
            'app.debug' => true,
            'app.key' => 'not-a-valid-key',
            'security.platform_mfa_required' => false,
            'security.trusted_proxies' => ['*'],
            'session.secure' => false,
            'session.http_only' => false,
            'session.driver' => 'file',
            'app.url' => 'http://platform.example.org',
            'database.connections.central.driver' => 'sqlite',
            'database.connections.central.sslmode' => 'disable',
            'queue.default' => 'sync',
            'queue.connections.database.after_commit' => false,
            'cache.default' => 'array',
            'mail.default' => 'log',
        ]);

        $violations = app(ProductionRuntimeGuard::class)->violations();

        $this->assertSame([
            'app.debug',
            'app.key',
            'security.platform_mfa_required',
            'session.secure',
            'app.url',
            'database.connections.central.driver',
            'database.connections.central.sslmode',
            'session.driver',
            'queue.default',
            'cache.default',
            'mail.default',
            'security.trusted_proxies',
        ], $violations);

        try {
            app(ProductionRuntimeGuard::class)->assertSafe();
            $this->fail('Unsafe production configuration should fail application startup.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('app.key', $exception->getMessage());
            $this->assertStringNotContainsString('not-a-valid-key', $exception->getMessage());
        }
    }

    public function test_local_and_testing_environments_are_not_blocked_by_production_policy(): void
    {
        config(['app.env' => 'local', 'app.debug' => true, 'session.secure' => false]);

        $this->assertSame([], app(ProductionRuntimeGuard::class)->violations());
    }

    private function configureSafeProductionRuntime(): void
    {
        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.key' => 'base64:'.base64_encode(str_repeat('k', 32)),
            'app.url' => 'https://platform.example.org',
            'security.platform_mfa_required' => true,
            'security.trusted_proxies' => ['10.10.0.0/16'],
            'session.secure' => true,
            'session.http_only' => true,
            'session.driver' => 'database',
            'database.connections.central.driver' => 'pgsql',
            'database.connections.central.sslmode' => 'verify-full',
            'queue.default' => 'database',
            'queue.connections.database.after_commit' => true,
            'cache.default' => 'database',
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.pesantren.online',
            'mail.mailers.smtp.port' => 465,
            'mail.mailers.smtp.scheme' => 'smtps',
            'mail.mailers.smtp.url' => null,
            'mail.from.address' => 'no-reply@pesantren.online',
        ]);
    }
}
