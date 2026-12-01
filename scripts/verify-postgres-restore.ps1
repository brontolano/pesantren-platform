param(
    [string] $HostAddress = '127.0.0.1',
    [int] $Port = 5432,
    [string] $Username = 'postgres',
    [string] $SourceDatabase = 'pesantren_test_asrama_solo',
    [string] $PostgresBin = ''
)

$ErrorActionPreference = 'Stop'

if ($HostAddress -notin @('127.0.0.1', '::1', 'localhost')) {
    throw 'Restore drill hanya boleh terhubung ke PostgreSQL loopback lokal.'
}

if ($SourceDatabase -notmatch '^pesantren_test_[a-z0-9_]+$') {
    throw 'Database sumber harus berupa database uji lokal dengan nama pesantren_test_*.'
}

if ([string]::IsNullOrWhiteSpace($env:PGPASSWORD)) {
    throw 'Atur PGPASSWORD untuk akun PostgreSQL lokal; skrip ini tidak membaca .env.'
}

$repositoryRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$workspaceRoot = Split-Path $repositoryRoot -Parent
if ([string]::IsNullOrWhiteSpace($PostgresBin)) {
    $PostgresBin = Join-Path $workspaceRoot '.runtime/postgresql-16.16/pgsql/bin'
}

$resolvedPostgresBin = (Resolve-Path -LiteralPath $PostgresBin).Path
$psql = Join-Path $resolvedPostgresBin 'psql.exe'
$pgDump = Join-Path $resolvedPostgresBin 'pg_dump.exe'
$pgRestore = Join-Path $resolvedPostgresBin 'pg_restore.exe'
$createDb = Join-Path $resolvedPostgresBin 'createdb.exe'
$dropDb = Join-Path $resolvedPostgresBin 'dropdb.exe'

foreach ($binary in @($psql, $pgDump, $pgRestore, $createDb, $dropDb)) {
    if (-not (Test-Path -LiteralPath $binary -PathType Leaf)) {
        throw "Binary PostgreSQL tidak ditemukan: $binary"
    }
}

$suffix = [Guid]::NewGuid().ToString('N').Substring(0, 12)
$scratchDatabase = "pesantren_restore_drill_$suffix"
$fixtureSlug = "restore-drill-$suffix"
$fixtureDomain = "$fixtureSlug.test"
$dumpPath = Join-Path $env:TEMP "$scratchDatabase.dump"
$scratchCreated = $false

function Invoke-PsqlScalar([string] $Database, [string] $Sql) {
    $result = & $psql -X -q -t -A -v ON_ERROR_STOP=1 -h $HostAddress -p $Port -U $Username -d $Database -c $Sql
    if ($LASTEXITCODE -ne 0) {
        throw "Query PostgreSQL lokal gagal pada database uji $Database."
    }

    return (($result | Out-String).Trim())
}

function Invoke-Psql([string] $Database, [string] $Sql) {
    & $psql -X -q -v ON_ERROR_STOP=1 -h $HostAddress -p $Port -U $Username -d $Database -c $Sql | Out-Null
    if ($LASTEXITCODE -ne 0) {
        throw "Perubahan fixture PostgreSQL lokal gagal pada database uji $Database."
    }
}

try {
    $sourceExists = Invoke-PsqlScalar 'postgres' "SELECT COUNT(*) FROM pg_database WHERE datname = '$SourceDatabase';"
    if ($sourceExists -ne '1') {
        throw "Database uji sumber $SourceDatabase tidak ditemukan. Jalankan scripts/test-local.ps1 terlebih dahulu."
    }

    $migrationsBefore = Invoke-PsqlScalar $SourceDatabase 'SELECT COUNT(*) FROM public.migrations;'

    & $createDb -h $HostAddress -p $Port -U $Username -T $SourceDatabase $scratchDatabase
    if ($LASTEXITCODE -ne 0) {
        throw 'Database scratch lokal tidak dapat dibuat dari database uji.'
    }
    $scratchCreated = $true

    Invoke-Psql $scratchDatabase @"
INSERT INTO public.organizations
    (name, slug, organization_type, canonical_domain, first_admin_email, provisioning_key, setup_steps, created_at, updated_at)
VALUES
    ('Lembaga Restore Sintetis', '$fixtureSlug', 'pesantren', '$fixtureDomain', 'admin@$fixtureDomain', gen_random_uuid(), '{}'::json, now(), now());

INSERT INTO public.tenant_domains (organization_id, domain, is_canonical, verified_at, created_at, updated_at)
SELECT id, '$fixtureDomain', true, now(), now(), now()
FROM public.organizations
WHERE slug = '$fixtureSlug';
"@

    & $pgDump -h $HostAddress -p $Port -U $Username -Fc -f $dumpPath $scratchDatabase
    if ($LASTEXITCODE -ne 0) {
        throw 'pg_dump gagal membuat arsip database scratch lokal.'
    }

    if (-not (Test-Path -LiteralPath $dumpPath -PathType Leaf) -or (Get-Item -LiteralPath $dumpPath).Length -lt 1) {
        throw 'Arsip hasil pg_dump kosong atau tidak ditemukan.'
    }

    $dumpHash = (Get-FileHash -LiteralPath $dumpPath -Algorithm SHA256).Hash.ToLowerInvariant()
    $dumpBytes = (Get-Item -LiteralPath $dumpPath).Length

    & $dropDb -h $HostAddress -p $Port -U $Username $scratchDatabase
    if ($LASTEXITCODE -ne 0) {
        throw 'Database scratch sebelum restore tidak dapat dihapus.'
    }
    $scratchCreated = $false

    & $createDb -h $HostAddress -p $Port -U $Username -T $SourceDatabase $scratchDatabase
    if ($LASTEXITCODE -ne 0) {
        throw 'Database scratch kosong untuk restore tidak dapat dibuat.'
    }
    $scratchCreated = $true

    & $pgRestore -h $HostAddress -p $Port -U $Username --clean --if-exists --exit-on-error --no-owner --no-privileges -d $scratchDatabase $dumpPath
    if ($LASTEXITCODE -ne 0) {
        throw 'pg_restore gagal memulihkan arsip ke database scratch lokal.'
    }

    $organizationCount = Invoke-PsqlScalar $scratchDatabase "SELECT COUNT(*) FROM public.organizations WHERE slug = '$fixtureSlug' AND canonical_domain = '$fixtureDomain';"
    $domainCount = Invoke-PsqlScalar $scratchDatabase "SELECT COUNT(*) FROM public.tenant_domains WHERE domain = '$fixtureDomain' AND is_canonical = true;"
    $migrationsAfter = Invoke-PsqlScalar $scratchDatabase 'SELECT COUNT(*) FROM public.migrations;'

    if ($organizationCount -ne '1' -or $domainCount -ne '1' -or $migrationsAfter -ne $migrationsBefore) {
        throw 'Validasi hasil restore tidak cocok dengan fixture dan jumlah migrasi sebelum backup.'
    }

    Write-Output "local PostgreSQL central restore drill passed; migrations=$migrationsAfter; synthetic organization/domain restored; dump_bytes=$dumpBytes; dump_sha256=$dumpHash"
}
finally {
    if ($scratchCreated) {
        & $dropDb -h $HostAddress -p $Port -U $Username --if-exists $scratchDatabase | Out-Null
        if ($LASTEXITCODE -ne 0) {
            throw 'Database scratch tidak dapat dibersihkan setelah restore drill.'
        }
    }

    if (Test-Path -LiteralPath $dumpPath) {
        Remove-Item -LiteralPath $dumpPath -Force
    }
}
