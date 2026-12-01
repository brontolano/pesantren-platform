<?php

namespace App\Services\Platform;

use App\Models\Organization;
use App\Models\TechnicalCheck;
use App\Models\TenantDomain;
use App\Services\Tenancy\TenantConnection;
use App\Support\PlatformAudit;
use Illuminate\Support\Facades\DB;

class TechnicalMonitor
{
    public function __construct(
        private readonly PlatformAudit $audit,
        private readonly TenantConnection $tenantConnection,
        private readonly WebsiteHealthProbe $websiteProbe,
    ) {}

    public function check(Organization $organization): TechnicalCheck
    {
        $state = 'failed';
        $failure = 'tenant_database_unavailable';
        $recovery = 'Lanjutkan setup organisasi untuk memeriksa database tenant.';

        if ($organization->setup_state === 'ready' && $organization->tenant_database_name) {
            try {
                $this->tenantConnection->forOrganization($organization);
                DB::connection('tenant')->selectOne('SELECT 1');
                $state = 'healthy';
                $failure = null;
                $recovery = 'Tidak ada tindakan yang diperlukan.';
            } catch (\Throwable) {
                $failure = 'tenant_database_probe_failed';
                $recovery = 'Periksa ketersediaan database tenant dan jalankan kembali pemeriksaan.';
            } finally {
                $this->tenantConnection->clear();
            }
        }

        $check = DB::connection('central')->transaction(function () use ($organization, $state, $failure, $recovery): TechnicalCheck {
            $check = TechnicalCheck::query()->create([
                'organization_id' => $organization->id,
                'check_key' => 'tenant_database',
                'state' => $state,
                'checked_at' => now(),
                'failure_code' => $failure,
                'recovery_step' => $recovery,
            ]);
            $locked = Organization::query()->lockForUpdate()->findOrFail($organization->getKey());
            $locked->forceFill(['last_technical_check_at' => $check->checked_at, 'last_technical_check_state' => $state])->save();
            $this->audit->record('organization.technical_check', $organization->id, ['state' => $state, 'failure_code' => $failure], TechnicalCheck::class, $check->id);

            return $check;
        });

        $organization->domains()
            ->where('purpose', 'public')
            ->whereNotNull('verified_at')
            ->get()
            ->each(fn (TenantDomain $domain) => $this->checkWebsite($domain));

        return $check;
    }

    public function checkWebsite(TenantDomain $domain): TechnicalCheck
    {
        $result = $domain->purpose === 'public' && $domain->verified_at !== null
            ? $this->websiteProbe->check($domain->domain)
            : ['state' => 'failed', 'failure_code' => 'website_domain_unverified', 'recovery_step' => 'Verifikasi domain situs publik sebelum memeriksa koneksi HTTPS.'];

        return DB::connection('central')->transaction(function () use ($domain, $result): TechnicalCheck {
            $lockedDomain = TenantDomain::query()->lockForUpdate()->findOrFail($domain->getKey());
            $previous = TechnicalCheck::query()
                ->where('tenant_domain_id', $lockedDomain->id)
                ->where('check_key', 'public_website')
                ->latest('checked_at')
                ->first();
            $check = TechnicalCheck::query()->updateOrCreate(
                ['tenant_domain_id' => $lockedDomain->id, 'check_key' => 'public_website'],
                [
                    'organization_id' => $lockedDomain->organization_id,
                    'state' => $result['state'],
                    'checked_at' => now(),
                    'failure_code' => $result['failure_code'],
                    'recovery_step' => $result['recovery_step'],
                ],
            );

            if ($previous === null || $previous->state !== $check->state || $previous->failure_code !== $check->failure_code) {
                $this->audit->record('organization.website_check', $domain->organization_id, [
                    'domain_id' => $lockedDomain->id,
                    'state' => $check->state,
                    'failure_code' => $check->failure_code,
                ], TechnicalCheck::class, $check->id);
            }

            return $check;
        });
    }
}

