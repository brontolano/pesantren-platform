<?php

namespace App\Services\Tenancy;

use App\Models\Organization;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class TenantConnection
{
    public function __construct(private readonly PostgresTenantPdoConnector $postgresTenantPdoConnector) {}

    public function forOrganization(Organization $organization): void
    {
        if (! $organization->tenant_database_name) {
            throw new InvalidArgumentException('Konfigurasi database tenant belum lengkap.');
        }

        $central = Config::get('database.connections.central');
        $tenantConfig = $central;
        if (app()->environment('testing') && config('tenancy.testing_driver', 'sqlite') === 'sqlite') {
            $tenantConfig = [
                'driver' => config('tenancy.testing_driver', 'sqlite'),
                'database' => $organization->tenant_database_name,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ];
        } elseif (($central['driver'] ?? null) === 'sqlite') {
            if (! app()->environment('local')) {
                throw new InvalidArgumentException('SQLite tenant connections are restricted to local development.');
            }

            $tenantConfig = [
                'driver' => 'sqlite',
                'database' => $organization->tenant_database_name,
                'prefix' => '',
                'foreign_key_constraints' => true,
                'busy_timeout' => 5000,
                'journal_mode' => 'WAL',
                'synchronous' => 'NORMAL',
            ];
        } elseif (! $organization->tenant_database_username || ! $organization->databasePassword()) {
            throw new InvalidArgumentException('Kredensial database tenant belum lengkap.');
        } else {
            $tenantConfig = [
                ...$central,
                'url' => null,
                'database' => $organization->tenant_database_name,
                'username' => $organization->tenant_database_username,
                'password' => $organization->databasePassword(),
            ];
        }
        Config::set('database.connections.tenant', $tenantConfig);
        DB::purge('tenant');
        if (($tenantConfig['driver'] ?? null) === 'pgsql') {
            $this->postgresTenantPdoConnector->attach('tenant', $tenantConfig);
        }
        Config::set('filesystems.disks.tenant', [
            'driver' => 'local',
            'root' => storage_path(rtrim(config('tenancy.storage_root'), '/').'/'.$organization->id),
            'serve' => false,
            'throw' => true,
        ]);
        Storage::forgetDisk('tenant');
    }

    public function clear(): void
    {
        Config::set('database.connections.tenant', Config::get('database.connections.central'));
        DB::purge('tenant');
        Config::set('filesystems.disks.tenant', [
            'driver' => 'local',
            'root' => storage_path(rtrim(config('tenancy.storage_root'), '/')),
            'serve' => false,
            'throw' => true,
        ]);
        Storage::forgetDisk('tenant');
    }
}
