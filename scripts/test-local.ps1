param(
    [Parameter(ValueFromRemainingArguments = $true)]
    [string[]] $TestArguments
)

$ErrorActionPreference = 'Stop'
$repositoryRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$projectRoot = (Resolve-Path (Join-Path $repositoryRoot 'apps/platform-v2')).Path
$workspaceRoot = Split-Path $repositoryRoot -Parent
$runtimeRoot = Join-Path $workspaceRoot '.runtime'
$php = Join-Path $runtimeRoot 'php-8.3.37/php.exe'
$postgresRoot = Join-Path $runtimeRoot 'postgresql-16.16/pgsql'
$pgCtl = Join-Path $postgresRoot 'bin/pg_ctl.exe'
$psql = Join-Path $postgresRoot 'bin/psql.exe'
$pgReady = Join-Path $postgresRoot 'bin/pg_isready.exe'
$pgData = Join-Path $runtimeRoot 'postgresql-16.16/data'
$pgLog = Join-Path $runtimeRoot 'postgresql-16.16/postgres-test.log'
$databaseName = 'pesantren_test_asrama_solo'
$databasePassword = 'ci-only-password'
$provisionerUsername = 'platform_v2_provisioner'

if (-not (Test-Path -LiteralPath $php)) {
    $phpCommand = Get-Command php -ErrorAction SilentlyContinue
    if ($null -eq $phpCommand) {
        throw "PHP 8.3 belum tersedia. Letakkan runtime PHP pada $php atau tambahkan php ke PATH."
    }
    $php = $phpCommand.Source
}

if (-not (Test-Path -LiteralPath $psql) -or -not (Test-Path -LiteralPath $pgReady)) {
    throw "Binary PostgreSQL lokal tidak ditemukan di $postgresRoot."
}

$serverReady = $false
& $pgReady -h 127.0.0.1 -p 5432 *> $null
$serverReady = $LASTEXITCODE -eq 0

if (-not $serverReady -and (Test-Path -LiteralPath $pgCtl) -and (Test-Path -LiteralPath (Join-Path $pgData 'PG_VERSION'))) {
    & $pgCtl -D $pgData -l $pgLog -o '-p 5432 -h 127.0.0.1' start
    if ($LASTEXITCODE -ne 0) {
        throw 'PostgreSQL lokal tidak dapat dijalankan. Jalankan skrip ini dari PowerShell di luar sandbox jika Windows menolak restricted token.'
    }
}

$previousPassword = $env:PGPASSWORD
try {
    $env:PGPASSWORD = $databasePassword
    & $pgReady -h 127.0.0.1 -p 5432 -U postgres
    if ($LASTEXITCODE -ne 0) {
        throw 'PostgreSQL belum siap pada 127.0.0.1:5432.'
    }

    $databaseExists = (& $psql -h 127.0.0.1 -p 5432 -U postgres -d postgres -tAc "SELECT 1 FROM pg_database WHERE datname = '$databaseName'").Trim()
    if ($LASTEXITCODE -ne 0) {
        throw 'Tidak dapat memeriksa database pengujian PostgreSQL.'
    }
    if ($databaseExists -ne '1') {
        & (Join-Path $postgresRoot 'bin/createdb.exe') -h 127.0.0.1 -p 5432 -U postgres $databaseName
        if ($LASTEXITCODE -ne 0) {
            throw "Tidak dapat membuat database khusus pengujian $databaseName."
        }
    }

    $provisionerExists = ((& $psql -h 127.0.0.1 -p 5432 -U postgres -d postgres -tAc "SELECT 1 FROM pg_roles WHERE rolname = '$provisionerUsername'") -join '').Trim()
    if ($LASTEXITCODE -ne 0) {
        throw 'Tidak dapat memeriksa role provisioner pada database khusus pengujian.'
    }
    if ($provisionerExists -eq '1') {
        & $psql -h 127.0.0.1 -p 5432 -U postgres -d postgres -v ON_ERROR_STOP=1 -c "ALTER ROLE $provisionerUsername WITH LOGIN NOSUPERUSER CREATEROLE CREATEDB PASSWORD '$databasePassword'"
    } else {
        & $psql -h 127.0.0.1 -p 5432 -U postgres -d postgres -v ON_ERROR_STOP=1 -c "CREATE ROLE $provisionerUsername WITH LOGIN NOSUPERUSER CREATEROLE CREATEDB PASSWORD '$databasePassword'"
    }
    if ($LASTEXITCODE -ne 0) {
        throw 'Tidak dapat menyiapkan role provisioner terbatas pada database khusus pengujian.'
    }
    & $psql -h 127.0.0.1 -p 5432 -U postgres -d postgres -v ON_ERROR_STOP=1 -c "ALTER DATABASE $databaseName OWNER TO $provisionerUsername"
    if ($LASTEXITCODE -ne 0) {
        throw 'Tidak dapat mengatur role terbatas sebagai pemilik database pengujian.'
    }
}
finally {
    if ($null -eq $previousPassword) {
        Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue
    } else {
        $env:PGPASSWORD = $previousPassword
    }
}

$env:APP_ENV = 'testing'
$env:DB_CONNECTION = 'central'
$env:DB_CENTRAL_DRIVER = 'pgsql'
$env:DB_CENTRAL_DATABASE = $databaseName
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '5432'
$env:DB_DATABASE = $databaseName
$env:DB_USERNAME = $provisionerUsername
$env:DB_PASSWORD = $databasePassword
$env:DB_URL = ''
$env:DB_PROVISIONER_USERNAME = $provisionerUsername
$env:DB_PROVISIONER_PASSWORD = $databasePassword
$env:DB_PROVISIONER_URL = ''
$env:TEST_DB_DATABASE = $databaseName

$pdoProbe = Join-Path $projectRoot 'scripts/assert-local-test-database.php'
& $php $pdoProbe
if ($LASTEXITCODE -ne 0) {
    throw "PHP PDO must authenticate as postgres to the dedicated database $databaseName on 127.0.0.1 before running tests. Do not change production database roles to work around this local runner."
}

Push-Location $projectRoot
$testExitCode = 0
try {
    & $php -d memory_limit=512M vendor/bin/phpunit @TestArguments
    $testExitCode = $LASTEXITCODE
}
finally {
    Pop-Location

    $cleanupPreviousPassword = $env:PGPASSWORD
    try {
        $env:PGPASSWORD = $databasePassword
        & $psql -h 127.0.0.1 -p 5432 -U postgres -d postgres -v ON_ERROR_STOP=1 -c "ALTER DATABASE $databaseName OWNER TO postgres"
        if ($LASTEXITCODE -eq 0) {
            & $psql -h 127.0.0.1 -p 5432 -U postgres -d postgres -v ON_ERROR_STOP=1 -c "DROP ROLE IF EXISTS $provisionerUsername"
        }
        if ($LASTEXITCODE -ne 0) {
            Write-Warning 'Role provisioner uji lokal belum berhasil dibersihkan.'
        }
    }
    finally {
        if ($null -eq $cleanupPreviousPassword) {
            Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue
        } else {
            $env:PGPASSWORD = $cleanupPreviousPassword
        }
    }
}

exit $testExitCode
