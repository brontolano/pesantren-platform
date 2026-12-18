<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlatformTenantDomain;
use Illuminate\Support\Str;

/**
 * Satu alur instalasi tenant untuk wizard Theme 1.
 *
 * Mesin provisioning dan health check tetap memakai service yang sama dengan
 * jalur pendaftaran/command. Service ini hanya mengorkestrasi input wizard,
 * domain awal, profil opsional, audit, dan hasil yang aman ditampilkan sekali.
 */
final class PlatformTenantInstallationService
{
    /** @var list<string> */
    public const RESERVED_SLUGS = ['www', 'platform', 'admin', 'api', 'mail', 'sistem', 'app', 'dokumentasi'];

    /**
     * @param  array<string, mixed>  $data
     * @return array{tenant: Tenant, credentials: array{email: string, password: ?string}, checks: list<array{key: string, label: string, ok: bool, detail: string}>}
     */
    public function install(array $data, User $actor): array
    {
        $slug = Str::lower(trim((string) $data['slug']));
        $managedSubdomain = PlatformTenantDomain::subdomain($slug);
        $websiteDomain = Str::lower(trim((string) ($data['website_domain'] ?? '')));
        $systemDomain = Str::lower(trim((string) ($data['sistem_domain'] ?? '')));
        $customDomains = array_values(array_filter([$websiteDomain, $systemDomain]));

        if (in_array($managedSubdomain, $customDomains, true)) {
            throw new \RuntimeException('Subdomain platform otomatis tidak dapat didaftarkan ulang sebagai domain khusus.');
        }
        if (count($customDomains) !== count(array_unique($customDomains))) {
            throw new \RuntimeException('Domain website dan domain sistem harus berbeda.');
        }
        if (Tenant::query()->whereKey($slug)->exists() || in_array($slug, self::RESERVED_SLUGS, true)) {
            throw new \RuntimeException('Tenant ID tersebut sudah digunakan atau dicadangkan untuk platform.');
        }

        app(PlatformTenantManagementService::class)->assertDomainMappingsAvailable([
            'subdomain' => $managedSubdomain,
            'website' => $websiteDomain !== '' ? $websiteDomain : null,
            'sistem' => $systemDomain !== '' ? $systemDomain : null,
        ]);

        $tenant = Tenant::create([
            'id' => $slug,
            'name' => trim((string) $data['name']),
            'public_name' => filled($data['public_name'] ?? null) ? trim((string) $data['public_name']) : null,
            'is_active' => true,
            'status' => 'registered',
        ]);

        foreach (['contact_person', 'contact_email', 'contact_phone'] as $field) {
            if (filled($data[$field] ?? null)) {
                $tenant->setAttribute($field, trim((string) $data[$field]));
            }
        }
        if (filled($data['contact_person'] ?? null)
            || filled($data['contact_email'] ?? null)
            || filled($data['contact_phone'] ?? null)) {
            $tenant->save();
        }

        $this->syncDomains($tenant, $data);

        $adminEmail = Str::lower(trim((string) $data['admin_email']));
        $credentials = app(TenantProvisioner::class)->provision($tenant, $adminEmail);
        $this->applyInitialProfile($tenant, $data);
        $checks = app(TenantHealthCheck::class)->run($tenant);

        app(AuditLogger::class)->log(
            'tenant.created',
            $actor,
            $tenant,
            ['after' => app(PlatformTenantManagementService::class)->auditSnapshot($tenant), 'source' => 'platform_installation_theme_1'],
        );
        app(PlatformTenantLocationHistoryService::class)->record($tenant, $actor, 'platform_install');

        return [
            'tenant' => $tenant->refresh(),
            'credentials' => $credentials,
            'checks' => $checks,
        ];
    }

    /** @param array<string, mixed> $data */
    private function syncDomains(Tenant $tenant, array $data): void
    {
        $subdomain = PlatformTenantDomain::subdomain((string) $data['slug']);
        $website = Str::lower(trim((string) ($data['website_domain'] ?? '')));
        $sistem = Str::lower(trim((string) ($data['sistem_domain'] ?? '')));

        $tenant->domains()->updateOrCreate(
            ['domain' => $subdomain],
            ['type' => 'subdomain', 'is_primary' => $website === ''],
        );
        if ($website !== '') {
            $tenant->domains()->updateOrCreate(
                ['domain' => $website],
                ['type' => 'website', 'is_primary' => true],
            );
        }
        if ($sistem !== '') {
            $tenant->domains()->updateOrCreate(
                ['domain' => $sistem],
                ['type' => 'sistem', 'is_primary' => false],
            );
        }
    }

    /** @param array<string, mixed> $data */
    private function applyInitialProfile(Tenant $tenant, array $data): void
    {
        $overrides = array_filter([
            'branding_primary_color' => filled($data['primary_color'] ?? null) ? ['color' => $data['primary_color']] : null,
            'branding_secondary_color' => filled($data['secondary_color'] ?? null) ? ['color' => $data['secondary_color']] : null,
            'branding_latitude' => filled($data['latitude'] ?? null) ? ['text' => (string) $data['latitude']] : null,
            'branding_longitude' => filled($data['longitude'] ?? null) ? ['text' => (string) $data['longitude']] : null,
        ]);

        if ($overrides === []) {
            return;
        }

        $tenant->run(function () use ($overrides): void {
            foreach ($overrides as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        });
    }
}
