<?php

$centralDriver = env('DB_CENTRAL_DRIVER', 'pgsql');
$centralDatabase = $centralDriver === 'sqlite'
    ? env('DB_CENTRAL_DATABASE', database_path('pesantren-v2-central.sqlite'))
    : env('DB_DATABASE', 'pesantren_v2_central');

$localEnvironment = in_array(env('APP_ENV', 'production'), ['local', 'testing'], true);

$central = [
    'driver' => $centralDriver,
    'url' => env('DB_URL'),
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '5432'),
    'database' => $centralDatabase,
    'username' => env('DB_USERNAME', 'pesantren_v2'),
    'password' => env('DB_PASSWORD', ''),
    'charset' => 'utf8',
    'prefix' => '',
    'prefix_indexes' => true,
    'search_path' => 'public',
    'sslmode' => env('DB_SSLMODE', $localEnvironment ? 'prefer' : 'verify-full'),
    'sslrootcert' => env('DB_SSLROOTCERT'),
    'foreign_key_constraints' => true,
    'busy_timeout' => 5000,
    'journal_mode' => 'WAL',
    'synchronous' => 'NORMAL',
];

$pgsql = [
    'driver' => 'pgsql',
    'url' => env('DB_PROVISIONER_URL'),
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '5432'),
    'database' => env('DB_DATABASE', 'pesantren_v2_central'),
    'username' => env('DB_PROVISIONER_USERNAME', 'postgres'),
    'password' => env('DB_PROVISIONER_PASSWORD', ''),
    'charset' => 'utf8',
    'prefix' => '',
    'prefix_indexes' => true,
    'search_path' => 'public',
    'sslmode' => env('DB_SSLMODE', $localEnvironment ? 'prefer' : 'verify-full'),
    'sslrootcert' => env('DB_SSLROOTCERT'),
];

return [
    'default' => env('DB_CONNECTION', 'central'),
    'connections' => [
        'central' => $central,
        'tenant' => $central,
        'provisioner' => [
            ...$pgsql,
            'database' => 'postgres',
        ],
    ],
    'migrations' => ['table' => 'migrations', 'update_date_on_publish' => true],
    'redis' => ['client' => 'phpredis', 'options' => ['cluster' => env('REDIS_CLUSTER', 'redis'), 'prefix' => env('REDIS_PREFIX', 'pesantren_v2_database_')]],
];
