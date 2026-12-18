<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\TenantProvisioner;
use App\Support\PlatformTenantDomain;
use Illuminate\Console\Command;
use Stancl\Tenancy\Database\Models\Domain;

class TenantCreateCommand extends Command
{
    protected $signature = 'tenant:create
        {name}
        {subdomain}
        {--website-domain=}
        {--system-domain=}';

    protected $description = 'Create a new tenant with the given name and subdomain';

    public function handle(TenantProvisioner $provisioner): int
    {
        $name = trim((string) $this->argument('name'));
        $subdomain = strtolower(trim((string) $this->argument('subdomain')));
        $websiteDomain = strtolower(trim((string) $this->option('website-domain')));
        $systemDomain = strtolower(trim((string) $this->option('system-domain')));

        if ($name === '' || $subdomain === '') {
            $this->error('Nama tenant dan subdomain wajib diisi.');

            return self::FAILURE;
        }

        if (mb_strlen($subdomain) > 63 || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $subdomain)) {
            $this->error('Subdomain hanya boleh huruf kecil, angka, dan tanda hubung.');

            return self::FAILURE;
        }

        $managedSubdomain = PlatformTenantDomain::subdomain($subdomain);
        if (! $this->validateDomainMappings($subdomain, $managedSubdomain, $websiteDomain, $systemDomain)) {
            return self::FAILURE;
        }

        $existingByName = Tenant::query()->where('name', $name)->first();
        if ($existingByName && $existingByName->getKey() !== $subdomain) {
            $this->error("Nama tenant '{$name}' sudah dipakai tenant lain.");

            return self::FAILURE;
        }

        $tenant = Tenant::query()->find($subdomain);

        if ($tenant) {
            $this->warn("Tenant '{$subdomain}' sudah ada — memverifikasi data awal.");
        } else {
            // create() memicu TenantCreated -> CreateDatabase + MigrateDatabase (sync).
            $tenant = Tenant::create([
                'id' => $subdomain,
                'name' => $name,
                'is_active' => true,
            ]);
            $this->info("Tenant '{$name}' dibuat (subdomain: {$managedSubdomain}).");
        }

        $this->syncDomain($tenant, $managedSubdomain, 'subdomain', $websiteDomain === '' && $systemDomain === '');
        if ($websiteDomain !== '') {
            $this->syncDomain($tenant, $websiteDomain, 'website', true);
        }
        if ($systemDomain !== '') {
            $this->syncDomain($tenant, $systemDomain, 'sistem', $websiteDomain === '');
        }

        // Seed roles + baris tenant lokal + user admin (DRY via service bersama).
        $creds = $provisioner->provision($tenant, 'admin@'.$tenant->getKey().'.localhost');

        $this->line('URL login admin: https://'.$managedSubdomain.'/admin');

        if ($creds['password'] !== null) {
            $this->newLine();
            $this->warn('⚠ SIMPAN KREDENSIAL ADMIN (ditampilkan sekali):');
            $this->table(['Email', 'Password'], [[$creds['email'], $creds['password']]]);
            $this->error('Ganti password setelah login pertama.');
        } else {
            $this->line("User admin sudah ada: {$creds['email']}");
        }

        return self::SUCCESS;
    }

    private function syncDomain(Tenant $tenant, string $domain, string $type, bool $isPrimary): void
    {
        if ($type === 'subdomain') {
            $existing = $tenant->domains()->where('type', 'subdomain')->first();
            if ($existing !== null) {
                $existing->update([
                    'domain' => $domain,
                    'is_primary' => $isPrimary,
                ]);

                return;
            }
        }

        $tenant->domains()->updateOrCreate(
            ['domain' => $domain],
            [
                'type' => $type,
                'is_primary' => $isPrimary,
            ]
        );
    }

    private function validateDomainMappings(
        string $tenantId,
        string $managedSubdomain,
        string $websiteDomain,
        string $systemDomain,
    ): bool {
        $customDomains = array_filter(
            [$websiteDomain, $systemDomain],
            static fn (string $domain): bool => $domain !== '',
        );
        $centralDomains = array_map('strtolower', (array) config('tenancy.central_domains', []));

        if (in_array($managedSubdomain, $customDomains, true) || ($websiteDomain !== '' && $websiteDomain === $systemDomain)) {
            $this->error('Subdomain terkelola, domain website, dan domain sistem harus berbeda.');

            return false;
        }

        foreach ($customDomains as $domain) {
            if (mb_strlen($domain) > 255 || ! str_contains($domain, '.') || filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
                $this->error("Domain '{$domain}' tidak valid.");

                return false;
            }

            if (str_ends_with($domain, PlatformTenantDomain::SUFFIX) || in_array($domain, $centralDomains, true)) {
                $this->error('Domain khusus tidak boleh memakai domain platform pesantren.online.');

                return false;
            }
        }

        foreach (array_unique([$managedSubdomain, ...$customDomains]) as $domain) {
            $existing = Domain::query()->where('domain', $domain)->first();
            if ($existing !== null && (string) $existing->tenant_id !== $tenantId) {
                $this->error("Domain '{$domain}' sudah dipakai tenant lain.");

                return false;
            }
        }

        return true;
    }
}
