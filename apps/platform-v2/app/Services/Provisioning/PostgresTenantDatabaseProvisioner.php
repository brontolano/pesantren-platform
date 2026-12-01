<?php

namespace App\Services\Provisioning;

use App\Models\Organization;
use App\Services\Tenancy\PostgresTenantPdoConnector;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

class PostgresTenantDatabaseProvisioner implements TenantDatabaseProvisioner
{
    public function __construct(private readonly PostgresTenantPdoConnector $tenantPdoConnector) {}

    public function provision(Organization $organization): void
    {
        $suffix = str_replace('-', '', $organization->getKey());
        $prefix = (string) config('tenancy.database_prefix');
        $database = $organization->tenant_database_name ?: $prefix.$suffix;
        $username = $organization->tenant_database_username ?: $prefix.'u_'.$suffix;
        $password = $organization->databasePassword() ?: Str::password(48);
        $this->assertIdentifier($database);
        $this->assertIdentifier($username);

        $organization->tenant_database_name = $database;
        $organization->tenant_database_username = $username;
        $organization->setDatabasePassword($password);
        $organization->save();

        $admin = DB::connection('provisioner');
        $this->connect('provisioner', 'provisioner_authentication');
        $roleExists = $admin->selectOne('SELECT 1 FROM pg_roles WHERE rolname = ?', [$username]);
        if (! $roleExists) {
            $quotedPassword = $admin->getPdo()->quote($password, PDO::PARAM_STR);
            $admin->unprepared('CREATE ROLE "'.$username.'" LOGIN PASSWORD '.$quotedPassword);
        }

        $databaseExists = $admin->selectOne('SELECT 1 FROM pg_database WHERE datname = ?', [$database]);
        if (! $databaseExists) {
            // A least-privilege CREATEROLE/CREATEDB provisioner is not a
            // superuser and must temporarily be able to SET ROLE to the role
            // that will own the new database. Remove that membership even if
            // database creation fails.
            $admin->unprepared('GRANT "'.$username.'" TO CURRENT_USER WITH SET TRUE, INHERIT FALSE');

            try {
                $admin->unprepared('CREATE DATABASE "'.$database.'" OWNER "'.$username.'"');
            } finally {
                $admin->unprepared('REVOKE "'.$username.'" FROM CURRENT_USER');
            }
        }

        $tenantConnection = Config::get('database.connections.central');
        $tenantConnection['url'] = null;
        Config::set('database.connections.tenant', [
            ...$tenantConnection,
            'database' => $database,
            'username' => $username,
            'password' => $password,
        ]);
        DB::purge('tenant');
        $this->tenantPdoConnector->attach('tenant', config('database.connections.tenant'));
        $this->connect('tenant', 'tenant_authentication', $username, $database);

        try {
            $exit = Artisan::call('migrate', [
                '--database' => 'tenant',
                '--path' => 'database/migrations/tenant',
                '--force' => true,
            ]);
        } catch (Throwable $exception) {
            $this->logConnectionFailure('tenant', 'tenant_migration', $exception, $username, $database);

            throw $exception;
        }

        if ($exit !== 0) {
            throw new RuntimeException('Tenant database migration failed.');
        }
    }

    private function assertIdentifier(string $identifier): void
    {
        if (! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]{0,62}$/', $identifier)) {
            throw new RuntimeException('Generated tenant database identifier is invalid.');
        }
    }

    private function connect(string $connection, string $stage, ?string $expectedUsername = null, ?string $expectedDatabase = null): void
    {
        try {
            DB::connection($connection)->getPdo();
        } catch (Throwable $exception) {
            $this->logConnectionFailure($connection, $stage, $exception, $expectedUsername, $expectedDatabase);

            throw $exception;
        }
    }

    private function logConnectionFailure(string $connection, string $stage, Throwable $exception, ?string $expectedUsername = null, ?string $expectedDatabase = null): void
    {
        $connectionConfig = config('database.connections.'.$connection, []);
        $resolvedConfig = DB::connection($connection)->getConfig();

        Log::warning('Tenant database provisioning connection failed.', [
            'stage' => $stage,
            'exception_class' => $exception::class,
            'sqlstate' => $exception instanceof PDOException ? ($exception->errorInfo[0] ?? null) : null,
            'configured_username' => $connectionConfig['username'] ?? null,
            'configured_database' => $connectionConfig['database'] ?? null,
            'resolved_username' => $resolvedConfig['username'] ?? null,
            'resolved_database' => $resolvedConfig['database'] ?? null,
            'url_configured' => ! empty($connectionConfig['url']),
            'expected_username_matches' => $expectedUsername === null ? null : ($connectionConfig['username'] ?? null) === $expectedUsername,
            'expected_database_matches' => $expectedDatabase === null ? null : ($connectionConfig['database'] ?? null) === $expectedDatabase,
        ]);
    }
}
