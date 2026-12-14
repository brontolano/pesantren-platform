<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Stancl\Tenancy\Events\TenancyEnded;

abstract class TestCase extends BaseTestCase
{
    protected static bool $testingTenantAliasGuardBooted = false;

    private string $memoryLimitBeforeTest = '';

    protected function setUp(): void
    {
        $this->memoryLimitBeforeTest = (string) ini_get('memory_limit');

        $this->configureTestingDatabaseEndpoint();
        parent::setUp();

        $this->restoreTestingTenantAlias();

        if (! static::$testingTenantAliasGuardBooted) {
            Event::listen(TenancyEnded::class, function (): void {
                $pgsql = config('database.connections.pgsql');

                if (app()->environment('testing') && is_array($pgsql) && ! config('database.connections.tenant')) {
                    Config::set('database.connections.tenant', $pgsql);
                }
            });

            static::$testingTenantAliasGuardBooted = true;
        }
    }

    protected function tearDown(): void
    {
        try {
            if (function_exists('tenancy') && tenancy()->initialized) {
                tenancy()->end();
            }

            $this->restoreTestingTenantAlias();

            parent::tearDown();
        } finally {
            if ($this->memoryLimitBeforeTest !== '') {
                ini_set('memory_limit', $this->memoryLimitBeforeTest);
            }
        }
    }

    protected function restoreTestingTenantAlias(): void
    {
        $pgsql = config('database.connections.pgsql');

        if (app()->environment('testing') && is_array($pgsql) && ! config('database.connections.tenant')) {
            Config::set('database.connections.tenant', $pgsql);
        }
    }

    protected function configureTestingDatabaseEndpoint(): void
    {
        foreach ([
            'TEST_DB_HOST' => 'DB_HOST',
            'TEST_DB_PORT' => 'DB_PORT',
            'TEST_DB_DATABASE' => 'DB_DATABASE',
            'TEST_DB_USERNAME' => 'DB_USERNAME',
            'TEST_DB_PASSWORD' => 'DB_PASSWORD',
        ] as $source => $target) {
            $value = getenv($source);

            if ($value === false || $value === '') {
                continue;
            }

            putenv($target.'='.$value);
            $_ENV[$target] = $value;
            $_SERVER[$target] = $value;
        }
    }

    /**
     * Sediakan token CSRF untuk request HTTP feature yang melewati middleware
     * web sungguhan. Helper ini menjaga test tetap menguji route production
     * tanpa mematikan proteksi CSRF.
     */
    protected function withTestingCsrfToken(): static
    {
        // `csrf_token()` belum tentu memiliki session aktif sebelum request
        // pertama pada HTTP test. Buat token fixture eksplisit lalu pasang pada
        // session dan header yang sama.
        $token = \Illuminate\Support\Str::random(40);

        return $this
            ->withSession(['_token' => $token])
            ->withHeader('X-CSRF-TOKEN', $token);
    }
}
