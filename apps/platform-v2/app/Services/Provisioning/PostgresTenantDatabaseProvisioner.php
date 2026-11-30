<?php

namespace App\Services\Provisioning;

use App\Models\Organization;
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
            $admin->unprepared('CREATE DATABASE "'.$database.'" OWNER "'.$username.'"');
        }

        $tenantConnection = Config::get('database.connections.central');
        // Use a per-tenant URL so libpq environment fallbacks cannot replace the tenant role
        // with the shared provisioner identity.
        $tenantConnection['url'] = $this->tenantConnectionUrl($tenantConnection, $database, $username, $password);
        Config::set('database.connections.tenant', [
            ...$tenantConnection,
            'database' => $database,
            'username' => $username,
            'password' => $password,
        ]);
        DB::purge('tenant');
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

    private function tenantConnectionUrl(array $connection, string $database, string $username, string $password): string
    {
        $host = (string) ($connection['host'] ?? '127.0.0.1');
        if (str_contains($host, ':') && ! str_starts_with($host, '[')) {
            $host = '['.$host.']';
        }

        $port = isset($connection['port']) && $connection['port'] !== ''
            ? ':'.(int) $connection['port']
            : '';

        $url = 'pgsql://'.rawurlencode($username).':'.rawurlencode($password).'@'.$host.$port.'/'.rawurlencode($database);
        $query = array_filter([
            'sslmode' => $connection['sslmode'] ?? null,
            'sslrootcert' => $connection['sslrootcert'] ?? null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return $query === [] ? $url : $url.'?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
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
