<?php

namespace Tests\Concerns;

use App\Models\Tenant;
use App\Services\TenantProvisioner;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Bootstrappers\DatabaseTenancyBootstrapper;

trait InteractsWithPpdbTestDatabase
{
    protected static bool $ppdbTestingSchemaReady = false;

    /**
     * @param  array<int, string>  $tables
     */
    protected function truncatePpdbTables(array $tables): void
    {
        $this->configurePpdbTestingDatabase();
        if (! $this->allTablesExist($tables)) {
            $this->ensurePpdbTestingSchemaReady($tables);
        }
        DB::disconnect('pgsql');
        DB::purge('pgsql');
        DB::reconnect('pgsql');

        DB::statement(sprintf(
            'TRUNCATE TABLE %s RESTART IDENTITY CASCADE',
            implode(', ', $tables),
        ));
    }

    protected function configurePpdbTestingDatabase(): void
    {
        Config::set('database.default', 'pgsql');
        Config::set('database.connections.pgsql.host', env('TEST_DB_HOST', env('DB_HOST', '127.0.0.1')));
        Config::set('database.connections.pgsql.port', env('TEST_DB_PORT', env('DB_PORT', '5432')));
        // TEST_DB_* dapat dioverride untuk container atau sesi/worktree paralel;
        // dua sesi yang berbagi satu DB test saling TRUNCATE/DROP (FK violation acak masif).
        Config::set('database.connections.pgsql.database', env('TEST_DB_DATABASE', 'pesantren_platform_test'));
        Config::set('database.connections.pgsql.username', env('TEST_DB_USERNAME', env('DB_USERNAME', 'postgres')));
        Config::set('database.connections.pgsql.password', env('TEST_DB_PASSWORD', env('DB_PASSWORD', 'secret')));
        Config::set('database.connections.tenant', Config::get('database.connections.pgsql'));
    }

    /**
     * @param  array<int, string>  $requiredTables
     */
    protected function ensurePpdbTestingSchemaReady(array $requiredTables = []): void
    {
        $this->configurePpdbTestingDatabase();

        if (static::$ppdbTestingSchemaReady && $this->allTablesExist($requiredTables)) {
            return;
        }

        DB::disconnect('pgsql');
        DB::purge('pgsql');
        DB::reconnect('pgsql');

        if (! Schema::connection('pgsql')->hasTable('migrations') || ! $this->allTablesExist($requiredTables)) {
            Artisan::call('migrate:fresh', ['--force' => true]);
        } else {
            // Schema test yang sudah dibuat sebelumnya tetap perlu menerima
            // migration baru; hanya memeriksa keberadaan tabel tidak cukup
            // ketika perubahan menambah kolom pada tabel lama.
            Artisan::call('migrate', ['--force' => true]);
        }

        static::$ppdbTestingSchemaReady = true;
    }

    /**
     * @param  array<int, string>  $tables
     */
    protected function allTablesExist(array $tables): bool
    {
        $schema = Schema::connection('pgsql');

        foreach ($tables as $table) {
            if (! $schema->hasTable($table)) {
                return false;
            }
        }

        return true;
    }

    protected function createTestTenant(string $id, string $name, ?string $domain = null): Tenant
    {
        // Fixture ini hanya menyemai tabel pusat. Uji database tenant fisik
        // memakai createProvisionedTenant atau createRuntimeTenant.
        Config::set('tenancy.bootstrappers', array_values(array_filter(
            (array) Config::get('tenancy.bootstrappers', []),
            static fn (string $bootstrapper): bool => $bootstrapper !== DatabaseTenancyBootstrapper::class,
        )));

        $timestamp = CarbonImmutable::now();

        DB::table('tenants')->insert([
            'id' => $id,
            'name' => $name,
            'is_active' => true,
            'data' => json_encode([]),
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        if ($domain !== null) {
            DB::table('domains')->insert([
                'domain' => $domain,
                'tenant_id' => $id,
                'verified_at' => $timestamp,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }

        return Tenant::query()->findOrFail($id);
    }

    protected function createRuntimeTenant(string $prefix, string $name, ?string $domain = null): Tenant
    {
        $id = sprintf('%s-%s', $prefix, str()->lower(str()->random(6)));

        $tenant = Tenant::create([
            'id' => $id,
            'name' => $name,
            'is_active' => true,
        ]);

        $tenant->domains()->create([
            'domain' => $domain ?? "{$id}.localhost",
            'verified_at' => $domain === null ? now() : null,
        ]);

        return $tenant;
    }

    protected function seedTenantRow(Tenant $tenant): void
    {
        DB::connection('tenant')->table('tenants')->updateOrInsert(
            ['id' => $tenant->id],
            [
                'name' => $tenant->name,
                'is_active' => $tenant->is_active,
                'data' => json_encode([]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );
    }

    protected function createProvisionedTenant(string $id, string $name, string $domain): Tenant
    {
        $this->configurePpdbTestingDatabase();

        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        Config::set('database.default', 'pgsql');
        DB::setDefaultConnection('pgsql');

        $tenant = Tenant::create([
            'id' => $id,
            'name' => $name,
            'is_active' => true,
        ]);

        $tenant->domains()->create(['domain' => $id]);
        $tenant->domains()->create(['domain' => $domain]);
        app(TenantProvisioner::class)->provision($tenant);

        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        Config::set('database.default', 'pgsql');
        DB::setDefaultConnection('pgsql');

        return $tenant->fresh();
    }

    protected function cleanupProvisionedTenantDatabase(string $id): void
    {
        $this->configurePpdbTestingDatabase();

        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        DB::disconnect('tenant');
        DB::purge('tenant');

        $tenant = Tenant::withoutGlobalScopes()->find($id);
        if ($tenant === null) {
            $tenant = new Tenant;
            $tenant->id = $id;
        }

        $manager = $tenant->database()->manager();
        if ($manager->databaseExists($tenant->database()->getName())) {
            $manager->deleteDatabase($tenant);
        }

        // Central tenant rows are cleared by the test suite's TRUNCATE fixture.
        // Do not delete them here: append-only audit/ledger triggers may reject
        // the cascade even though the physical tenant database is disposable.
        DB::purge('tenant');
    }
}
