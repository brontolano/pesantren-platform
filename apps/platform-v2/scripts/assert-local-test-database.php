<?php

declare(strict_types=1);

$host = (string) getenv('DB_HOST');
$port = (string) getenv('DB_PORT');
$database = (string) getenv('DB_DATABASE');
$expectedDatabase = (string) getenv('TEST_DB_DATABASE');
$username = (string) getenv('DB_USERNAME');

if ($host !== '127.0.0.1' || $database !== 'pesantren_test_asrama_solo' || $expectedDatabase !== $database || $username !== 'platform_v2_provisioner') {
    fwrite(STDERR, "Refusing PostgreSQL tests: connection must use platform_v2_provisioner on 127.0.0.1 and the dedicated pesantren_test_asrama_solo database.\n");
    exit(1);
}

try {
    $pdo = new PDO(
        "pgsql:host={$host};port={$port};dbname={$database}",
        $username,
        (string) getenv('DB_PASSWORD'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
    [$actualUser, $actualDatabase] = $pdo->query('select current_user, current_database()')->fetch(PDO::FETCH_NUM);
} catch (Throwable $exception) {
    fwrite(STDERR, "PHP PDO cannot authenticate to the isolated local PostgreSQL test database: {$exception->getMessage()}\n");
    exit(1);
}

if ($actualUser !== 'platform_v2_provisioner' || $actualDatabase !== $database) {
    fwrite(STDERR, "Refusing PostgreSQL tests: server identity did not match the isolated test database.\n");
    exit(1);
}

fwrite(STDOUT, "PHP PDO verified {$actualUser}@{$host}:{$port}/{$actualDatabase}.\n");
