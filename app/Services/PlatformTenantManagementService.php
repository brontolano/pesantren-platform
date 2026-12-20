<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use App\Support\PlatformTenantDomain;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu sumber tulis untuk registry Mitra pusat.
 *
 * Form Theme 1 dan halaman Filament bridge sama-sama memakai service ini agar
 * pembuatan/profil tenant tidak memiliki dua perilaku provisioning yang
 * berbeda. Service ini hanya bekerja pada koneksi pusat; TenantProvisioner
 * menangani database tenant setelah row pusat dibuat.
 */
final class PlatformTenantManagementService
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{tenant: Tenant, credentials: array{email: string, password: ?string}}
     */
    public function create(array $data, User $actor): array
    {
        [$attributes, $domains] = $this->splitFormData($data, creating: true);
        $tenant = Tenant::create($attributes);

        $this->syncDomains($tenant, $domains, creating: true);
        $credentials = app(TenantProvisioner::class)->provision($tenant, 'admin@'.$tenant->getKey().'.localhost');

        app(AuditLogger::class)->log(
            'tenant.created',
            $actor,
            $tenant,
            ['after' => $this->auditSnapshot($tenant)],
        );
        app(PlatformTenantLocationHistoryService::class)->record($tenant, $actor, 'platform_create');

        return ['tenant' => $tenant->refresh(), 'credentials' => $credentials];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Tenant $tenant, array $data, User $actor): Tenant
    {
        $connection = (string) config('tenancy.database.central_connection', config('database.default'));

        return DB::connection($connection)->transaction(function () use ($tenant, $data, $actor): Tenant {
            $tenant = Tenant::query()->whereKey($tenant->getKey())->lockForUpdate()->firstOrFail();
            $beforeSensitive = $this->sensitiveAuditValues($tenant);
            $before = $this->auditSnapshot($tenant);
            [$attributes, $domains] = $this->splitFormData($data, $tenant);
            unset($attributes['id']);

            $tenant->update($attributes);
            $this->syncDomains($tenant, $domains, creating: false);
            $tenant->refresh();
            $afterSensitive = $this->sensitiveAuditValues($tenant);
            $after = $this->auditSnapshot($tenant);
            if (($before['support_access_policy'] ?? 'case_assigned_audited') !== ($after['support_access_policy'] ?? 'case_assigned_audited')) {
                app(PlatformSupportAccessService::class)->endTenantTicketContentGrants($tenant, $actor);
            }

            $changedSensitiveFields = array_keys(array_filter(
                $beforeSensitive,
                fn (?string $value, string $field): bool => $value !== ($afterSensitive[$field] ?? null),
                ARRAY_FILTER_USE_BOTH,
            ));
            $auditMetadata = ['before' => $before, 'after' => $after];
            if ($changedSensitiveFields !== []) {
                // Preserve evidence that confidential profile fields changed
                // without persisting their contact details or precise values.
                $auditMetadata['sensitive_fields_changed'] = $changedSensitiveFields;
            }

            app(AuditLogger::class)->log(
                'tenant.updated',
                $actor,
                $tenant,
                $auditMetadata,
            );
            app(PlatformTenantLocationHistoryService::class)->record($tenant, $actor, 'platform_edit');

            return $tenant;
        });
    }

    /** @return array<string, mixed> */
    public function auditSnapshot(Tenant $tenant): array
    {
        return [
            'id' => $tenant->getKey(),
            'name' => $tenant->name,
            'public_name' => $tenant->getAttribute('public_name'),
            'is_active' => (bool) $tenant->is_active,
            'status' => $tenant->status,
            'support_access_policy' => $tenant->getAttribute('support_access_policy') ?: 'case_assigned_audited',
            'domains' => $tenant->domains()
                ->get(['domain', 'type', 'is_primary', 'verified_at'])
                ->map(fn ($domain): array => [
                    'domain' => $domain->domain,
                    'type' => $domain->type,
                    'is_primary' => (bool) $domain->is_primary,
                    'verified_at' => filled($domain->verified_at) ? (string) $domain->verified_at : null,
                ])
                ->values()
                ->all(),
        ];
    }

    /** @return array<string, ?string> */
    private function sensitiveAuditValues(Tenant $tenant): array
    {
        return [
            'contact_person' => $this->normalizeSensitiveAuditValue($tenant->getAttribute('contact_person')),
            'contact_email' => $this->normalizeSensitiveAuditValue($tenant->getAttribute('contact_email')),
            'contact_phone' => $this->normalizeSensitiveAuditValue($tenant->getAttribute('contact_phone')),
            'contact_address' => $this->normalizeSensitiveAuditValue($tenant->getAttribute('contact_address') ?? $tenant->getAttribute('address')),
            'location_latitude' => $this->normalizeSensitiveAuditValue($tenant->getAttribute('location_latitude')),
            'location_longitude' => $this->normalizeSensitiveAuditValue($tenant->getAttribute('location_longitude')),
        ];
    }

    private function normalizeSensitiveAuditValue(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: array<string, mixed>, 1: array{subdomain: string, website: ?string, sistem: ?string}}
     */
    private function splitFormData(array $data, ?Tenant $tenant = null, bool $creating = false): array
    {
        $subdomain = $this->managedSubdomain($data['primary_domain'] ?? null);

        $domains = [
            'subdomain' => $subdomain,
            'website' => $this->nullableString($data['website_domain'] ?? null),
            'sistem' => $this->nullableString($data['sistem_domain'] ?? null),
        ];
        $this->assertDomainMappingsAvailable($domains, $tenant);

        $attributes = Arr::except($data, ['primary_domain', 'website_domain', 'sistem_domain', 'address']);
        if ($creating) {
            $attributes['support_access_policy'] = $attributes['support_access_policy'] ?? 'case_assigned_audited';
        }
        if (array_key_exists('address', $data) && ! array_key_exists('contact_address', $attributes)) {
            $attributes['contact_address'] = $data['address'];
        }
        $attributes['status'] = $attributes['status'] ?? 'registered';
        $attributes['is_active'] = in_array($attributes['status'], ['registered', 'active'], true);

        return [$attributes, $domains];
    }

    private function managedSubdomain(mixed $value): string
    {
        $subdomain = $this->nullableString($value);
        if ($subdomain === null) {
            throw ValidationException::withMessages([
                'primary_domain' => 'Subdomain platform wajib diisi.',
            ]);
        }
        if (mb_strlen($subdomain) > 255) {
            throw ValidationException::withMessages([
                'primary_domain' => 'Subdomain platform maksimal 255 karakter.',
            ]);
        }

        if (! str_contains($subdomain, '.')) {
            $subdomain = PlatformTenantDomain::subdomain($subdomain);
        }

        $suffix = PlatformTenantDomain::SUFFIX;
        if (! str_ends_with($subdomain, $suffix)) {
            throw ValidationException::withMessages([
                'primary_domain' => 'Subdomain fallback harus memakai domain platform pesantren.online.',
            ]);
        }

        $slug = substr($subdomain, 0, -strlen($suffix));
        if (mb_strlen($slug) > 63 || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw ValidationException::withMessages([
                'primary_domain' => 'Gunakan slug subdomain berisi huruf kecil, angka, dan tanda hubung.',
            ]);
        }

        return $subdomain;
    }

    /**
     * @param  array{subdomain: string, website: ?string, sistem: ?string}  $domains
     */
    public function assertDomainMappingsAvailable(array $domains, ?Tenant $tenant = null): void
    {
        $errors = [];
        $suffix = PlatformTenantDomain::SUFFIX;
        $centralDomains = array_map('strtolower', (array) config('tenancy.central_domains', []));

        foreach (['website', 'sistem'] as $type) {
            $domain = $domains[$type];
            if ($domain === null) {
                continue;
            }

            if (mb_strlen($domain) > 255 || ! str_contains($domain, '.') || filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
                $errors[$type === 'website' ? 'website_domain' : 'sistem_domain'] = 'Masukkan nama domain yang valid.';
            } elseif (str_ends_with($domain, $suffix) || in_array($domain, $centralDomains, true)) {
                $errors[$type === 'website' ? 'website_domain' : 'sistem_domain'] = 'Domain platform hanya dapat dipakai sebagai subdomain kelolaan.';
            }
        }

        $seen = [];
        foreach ($domains as $type => $domain) {
            if ($domain === null) {
                continue;
            }

            if (in_array($domain, $seen, true)) {
                $field = match ($type) {
                    'subdomain' => 'primary_domain',
                    'website' => 'website_domain',
                    default => 'sistem_domain',
                };
                $errors[$field] = 'Subdomain dan domain khusus harus berbeda.';
            }
            $seen[] = $domain;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $connection = (string) config('tenancy.database.central_connection', config('database.default'));
        foreach ($domains as $type => $domain) {
            if ($domain === null) {
                continue;
            }

            $query = DB::connection($connection)->table('domains')->where('domain', $domain);
            if ($tenant !== null) {
                $query->where('tenant_id', '!=', $tenant->getKey());
            }
            if ($query->exists()) {
                $field = match ($type) {
                    'subdomain' => 'primary_domain',
                    'website' => 'website_domain',
                    default => 'sistem_domain',
                };
                $errors[$field] = 'Domain tersebut sudah digunakan oleh mitra lain.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @param  array{subdomain: ?string, website: ?string, sistem: ?string}  $domains
     */
    private function syncDomains(Tenant $tenant, array $domains, bool $creating): void
    {
        $values = array_filter($domains, static fn (?string $domain): bool => filled($domain));
        foreach (['subdomain', 'website', 'sistem'] as $type) {
            $domain = $domains[$type];
            if (! filled($domain)) {
                if (! $creating) {
                    $tenant->domains()->where('type', $type)->delete();
                }

                continue;
            }

            // Ganti pemetaan lama pada tipe yang sama, bukan menambah domain
            // yatim ketika operator mengedit subdomain atau domain sistem.
            $tenant->domains()
                ->where('type', $type)
                ->where('domain', '!=', $domain)
                ->delete();
            $tenant->domains()->updateOrCreate(
                ['domain' => $domain],
                [
                    'type' => $type,
                    'is_primary' => $type !== 'subdomain' || count($values) === 1,
                ],
            );
        }
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : strtolower($value);
    }
}
