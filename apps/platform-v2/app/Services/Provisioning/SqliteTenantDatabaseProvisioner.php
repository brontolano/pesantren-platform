<?php

namespace App\Services\Provisioning;

use App\Models\Organization;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SqliteTenantDatabaseProvisioner implements TenantDatabaseProvisioner
{
    public function provision(Organization $organization): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('SQLite tenant databases are only available in local and test environments.');
        }

        $directory = storage_path(trim((string) config('tenancy.storage_root', 'app/private/tenants'), '/\\').'/'.$organization->id);
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Tenant database directory could not be created.');
        }

        $database = $organization->tenant_database_name ?: $directory.'/tenant.sqlite';
        if (! is_file($database) && ! touch($database)) {
            throw new RuntimeException('Tenant database file could not be created.');
        }

        $organization->forceFill([
            'tenant_database_name' => $database,
            'tenant_database_username' => null,
            'tenant_database_password' => null,
        ])->save();

        Config::set('database.connections.tenant', [
            'driver' => 'sqlite',
            'database' => $database,
            'prefix' => '',
            'foreign_key_constraints' => true,
            'busy_timeout' => 5000,
            'journal_mode' => 'WAL',
            'synchronous' => 'NORMAL',
        ]);
        DB::purge('tenant');
        DB::connection('tenant')->getPdo();

        if (Artisan::call('migrate', ['--database' => 'tenant', '--path' => 'database/migrations/tenant', '--force' => true]) !== 0) {
            throw new RuntimeException('Tenant database migration failed.');
        }
    }
}
