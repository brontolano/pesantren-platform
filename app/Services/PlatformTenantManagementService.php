<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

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
     * @param array<string, mixed> $data
     * @return array{tenant: Tenant, credentials: array{email: string, password: ?string}}
     */
    public function create(array $data, User $actor): array
    {
        [$attributes, $domains] = $this->splitFormData($data);
        $tenant = Tenant::create($attributes);

        $this->syncDomains($tenant, $domains, creating: true);
        $adminDomain = $domains['sistem'] ?? $domains['website'] ?? (($domains['subdomain'] ?? $tenant->getKey()).'.localhost');
        $credentials = app(TenantProvisioner::class)->provision($tenant, 'admin@'.$adminDomain);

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
     * @param array<string, mixed> $data
     */
    public function update(Tenant $tenant, array $data, User $actor): Tenant
    {
        $connection = (string) config('tenancy.database.central_connection', config('database.default'));

        return DB::connection($connection)->transaction(function () use ($tenant, $data, $actor): Tenant {
            $before = $this->auditSnapshot($tenant);
            [$attributes, $domains] = $this->splitFormData($data);
            unset($attributes['id']);

            $tenant->update($attributes);
            $this->syncDomains($tenant, $domains, creating: false);
            $tenant->refresh();

            app(AuditLogger::class)->log(
                'tenant.updated',
                $actor,
                $tenant,
                ['before' => $before, 'after' => $this->auditSnapshot($tenant)],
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
            'contact_person' => $tenant->getAttribute('contact_person'),
            'contact_email' => $tenant->getAttribute('contact_email'),
            'contact_phone' => $tenant->getAttribute('contact_phone'),
            'contact_address' => $tenant->getAttribute('contact_address') ?? $tenant->getAttribute('address'),
            'location_latitude' => $tenant->getAttribute('location_latitude'),
            'location_longitude' => $tenant->getAttribute('location_longitude'),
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

    /**
     * @param array<string, mixed> $data
     * @return array{0: array<string, mixed>, 1: array{subdomain: ?string, website: ?string, sistem: ?string}}
     */
    private function splitFormData(array $data): array
    {
        $domains = [
            'subdomain' => $this->nullableString($data['primary_domain'] ?? null),
            'website' => $this->nullableString($data['website_domain'] ?? null),
            'sistem' => $this->nullableString($data['sistem_domain'] ?? null),
        ];

        $attributes = Arr::except($data, ['primary_domain', 'website_domain', 'sistem_domain', 'address']);
        if (array_key_exists('address', $data) && ! array_key_exists('contact_address', $attributes)) {
            $attributes['contact_address'] = $data['address'];
        }
        $attributes['status'] = $attributes['status'] ?? 'registered';
        $attributes['is_active'] = in_array($attributes['status'], ['registered', 'active'], true);

        return [$attributes, $domains];
    }

    /**
     * @param array{subdomain: ?string, website: ?string, sistem: ?string} $domains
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

        return $value === '' ? null : $value;
    }
}
