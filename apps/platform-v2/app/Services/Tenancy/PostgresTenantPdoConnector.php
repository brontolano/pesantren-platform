<?php

namespace App\Services\Tenancy;

use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

final class PostgresTenantPdoConnector
{
    public function connect(array $config): PDO
    {
        foreach (['host', 'database', 'username', 'password'] as $key) {
            if (! isset($config[$key]) || $config[$key] === '') {
                throw new RuntimeException('Kredensial koneksi PostgreSQL tenant belum lengkap.');
            }
        }

        $dsn = 'pgsql:host='.$this->dsnValue((string) $config['host'])
            .';dbname='.$this->dsnValue((string) $config['database']);

        if (isset($config['port']) && $config['port'] !== '') {
            $dsn .= ';port='.(int) $config['port'];
        }

        if (isset($config['charset'])) {
            $dsn .= ';client_encoding='.$this->dsnValue((string) $config['charset']);
        }

        foreach (['sslmode', 'sslrootcert', 'sslcert', 'sslkey'] as $option) {
            if (isset($config[$option]) && $config[$option] !== '') {
                $dsn .= ';'.$option.'='.$this->dsnValue((string) $config[$option]);
            }
        }

        $options = ($config['options'] ?? []) + [
            PDO::ATTR_CASE => PDO::CASE_NATURAL,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_ORACLE_NULLS => PDO::NULL_NATURAL,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $pdo = new PDO($dsn, (string) $config['username'], (string) $config['password'], $options);
        $pdo->exec('SET search_path TO public');

        return $pdo;
    }

    public function attach(string $connectionName, array $config): void
    {
        $pdo = $this->connect($config);
        $connection = DB::connection($connectionName);
        $connection->setPdo($pdo);
        $connection->setReadPdo($pdo);
        $connection->setReconnector(function ($connection) use ($config): void {
            $pdo = $this->connect($config);
            $connection->setPdo($pdo);
            $connection->setReadPdo($pdo);
        });
    }

    private function dsnValue(string $value): string
    {
        return "'".str_replace(['\\', "'"], ['\\\\', "\\'"], $value)."'";
    }
}
