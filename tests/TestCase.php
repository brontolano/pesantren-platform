<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Modules\AI\Services\Gateway\CentralCache;
use Stancl\Tenancy\Bootstrappers\DatabaseTenancyBootstrapper;
use Stancl\Tenancy\Events\TenancyEnded;
use Stancl\Tenancy\Events\TenantCreated;

abstract class TestCase extends BaseTestCase
{
    protected static bool $testingTenantAliasGuardBooted = false;

    private string $memoryLimitBeforeTest = '';

    protected function setUp(): void
    {
        $this->memoryLimitBeforeTest = (string) ini_get('memory_limit');

        $this->configureTestingDatabaseEndpoint();
        parent::setUp();

        // RefreshDatabase dan DatabaseTransactions membungkus tabel pusat
        // dalam transaksi. PostgreSQL tidak mengizinkan CREATE DATABASE di
        // dalamnya. Tes yang membutuhkan database tenant fisik memakai fixture
        // provisioned tanpa transaksi pusat.
        if (DB::connection('pgsql')->transactionLevel() > 0) {
            Event::forget(TenantCreated::class);
            Config::set('tenancy.bootstrappers', array_values(array_filter(
                (array) Config::get('tenancy.bootstrappers', []),
                static fn (string $bootstrapper): bool => $bootstrapper !== DatabaseTenancyBootstrapper::class,
            )));
        }

        $isAiFeatureTest = str_starts_with(class_basename(static::class), 'Ai');

        // AI feature tests use deterministic Ollama-shaped HTTP fakes. Keep
        // their provider independent from a developer's local .env (for
        // example a compatible provider configured for Live Chat); tests
        // that exercise another provider override the selection explicitly.
        // Do not alter the configuration of unrelated feature tests.
        if ($isAiFeatureTest) {
            Config::set([
                'ai.central_provider.provider' => 'ollama',
                'ai.router.defaults.ekonomis.provider' => 'ollama',
                'ai.router.defaults.ekonomis.model' => 'qwen2.5:3b-instruct',
                'ai.router.defaults.standar.provider' => 'ollama',
                'ai.router.defaults.standar.model' => 'qwen2.5:3b-instruct',
                'ai.router.defaults.premium.provider' => 'ollama',
                'ai.router.defaults.premium.model' => 'qwen2.5:3b-instruct',
                'ai.router.defaults.embedding.provider' => 'ollama',
                'ai.router.defaults.embedding.model' => 'bge-m3',
            ]);
        }

        // ModelRouter and circuit state deliberately use a cache repository
        // that is isolated from tenancy's tagged facade. Clear that shared
        // state between AI test cases so one case cannot leak a provider,
        // model, or breaker into the next case in the same PHPUnit process.
        if ($isAiFeatureTest) {
            CentralCache::repository()->flush();
        }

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
        $token = Str::random(40);

        return $this
            ->withSession(['_token' => $token])
            ->withHeader('X-CSRF-TOKEN', $token);
    }
}
