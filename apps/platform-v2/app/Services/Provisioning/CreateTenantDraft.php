<?php

namespace App\Services\Provisioning;

use App\Models\ModuleCatalogItem;
use App\Models\Organization;
use App\Models\TenantDomain;
use App\Support\DomainCanonicalizer;
use App\Support\PlatformAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateTenantDraft
{
    public function __construct(private readonly DomainCanonicalizer $domains, private readonly PlatformAudit $audit) {}

    public function handle(array $input): Organization
    {
        $domain = $this->domains->normalize($input['canonical_domain']);
        $publicDomain = filled($input['public_domain'] ?? null) ? $this->domains->normalize($input['public_domain'], 'public_domain') : null;
        if ($publicDomain === $domain) {
            throw ValidationException::withMessages(['public_domain' => 'Domain situs publik harus berbeda dari domain login.']);
        }
        if (TenantDomain::query()->where('domain', $domain)->exists()) {
            throw ValidationException::withMessages(['canonical_domain' => 'Domain ini sudah dipakai organisasi lain.']);
        }
        if ($publicDomain !== null && TenantDomain::query()->where('domain', $publicDomain)->exists()) {
            throw ValidationException::withMessages(['public_domain' => 'Domain situs publik ini sudah dipakai organisasi lain.']);
        }

        return DB::connection('central')->transaction(function () use ($input, $domain, $publicDomain): Organization {
            $slug = Str::slug($input['name']);
            if (Organization::query()->where('slug', $slug)->exists()) {
                $slug = $slug.'-'.Str::lower(Str::random(5));
            }

            $organization = Organization::query()->create([
                'name' => trim($input['name']),
                'official_name' => filled($input['official_name'] ?? null) ? trim($input['official_name']) : null,
                'contact_name' => filled($input['contact_name'] ?? null) ? trim($input['contact_name']) : null,
                'contact_email' => filled($input['contact_email'] ?? null) ? mb_strtolower(trim($input['contact_email'])) : null,
                'contact_phone' => filled($input['contact_phone'] ?? null) ? trim($input['contact_phone']) : null,
                'slug' => $slug,
                'organization_type' => $input['organization_type'],
                'primary_address' => filled($input['primary_address'] ?? null) ? trim($input['primary_address']) : null,
                'canonical_domain' => $domain,
                'first_admin_email' => mb_strtolower(trim($input['first_admin_email'])),
                'setup_state' => 'draft',
                'service_state' => 'inactive',
                'setup_steps' => ['identity' => true, 'domain' => true, 'first_admin' => true, 'reviewed' => false],
            ]);

            TenantDomain::query()->create([
                'organization_id' => $organization->id,
                'domain' => $domain,
                'purpose' => 'login',
                'is_canonical' => true,
            ]);
            if ($publicDomain !== null) {
                TenantDomain::query()->create([
                    'organization_id' => $organization->id,
                    'domain' => $publicDomain,
                    'purpose' => 'public',
                    'is_canonical' => false,
                ]);
            }

            $identityModule = ModuleCatalogItem::query()
                ->where('key', 'identity')
                ->where('available', true)
                ->where('implemented', true)
                ->first();
            if ($identityModule) {
                $organization->moduleEntitlements()->firstOrCreate(
                    ['module_catalog_item_id' => $identityModule->id],
                    ['enabled_at' => now()],
                );
            }

            $this->audit->record('organization.draft_created', $organization->id, [
                'organization_type' => $organization->organization_type,
                'domain' => $organization->canonical_domain,
                'has_public_domain' => $publicDomain !== null,
                'has_primary_address' => filled($organization->primary_address),
                'has_official_name' => filled($organization->official_name),
                'has_responsible_contact' => filled($organization->contact_name) || filled($organization->contact_email) || filled($organization->contact_phone),
            ], Organization::class, $organization->id);

            return $organization;
        });
    }
}
