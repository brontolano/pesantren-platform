<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PlatformTenantInstallationAttempt;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlatformTenantDomain;
use Illuminate\Support\Facades\DB;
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

        $stage = 'tenant_record_and_database_setup';
        $centralConnection = config('tenancy.database.central_connection', config('database.default'));
        $attempt = PlatformTenantInstallationAttempt::on($centralConnection)->create([
            'tenant_id' => $slug,
            'actor_id' => $actor->getKey(),
            'status' => PlatformTenantInstallationAttempt::STATUS_RUNNING,
            'stage' => $stage,
            'started_at' => now(),
        ]);

        try {
            $tenant = Tenant::create([
                'id' => $slug,
                'name' => trim((string) $data['name']),
                'public_name' => filled($data['public_name'] ?? null) ? trim((string) $data['public_name']) : null,
                // Tenant baru tidak dapat diakses sampai provisioning dan health check lulus.
                'is_active' => false,
                'status' => 'registered',
            ]);

            $stage = 'tenant_contact_details';
            $this->markAttempt($attempt, PlatformTenantInstallationAttempt::STATUS_RUNNING, $stage);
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

            $stage = 'domain_setup';
            $this->markAttempt($attempt, PlatformTenantInstallationAttempt::STATUS_RUNNING, $stage);
            $this->syncDomains($tenant, $data);

            $adminEmail = Str::lower(trim((string) $data['admin_email']));
            $stage = 'foundation_provisioning';
            $this->markAttempt($attempt, PlatformTenantInstallationAttempt::STATUS_RUNNING, $stage);
            $credentials = app(TenantProvisioner::class)->provision($tenant, $adminEmail);
            $stage = 'initial_profile_setup';
            $this->markAttempt($attempt, PlatformTenantInstallationAttempt::STATUS_RUNNING, $stage);
            $this->applyInitialProfile($tenant, $data);
            $healthCheck = app(TenantHealthCheck::class);
            $stage = 'foundational_health_checks';
            $this->markAttempt($attempt, PlatformTenantInstallationAttempt::STATUS_RUNNING, $stage);
            $checks = $healthCheck->run($tenant, withRender: false);

            if (collect($checks)->every(fn (array $check): bool => $check['ok'])) {
                // Pemeriksaan render membutuhkan tenant aktif. Jika render gagal,
                // tenant langsung dikembalikan ke status nonaktif dan kredensial ditahan.
                $stage = 'activation_and_render_check';
                $this->markAttempt($attempt, PlatformTenantInstallationAttempt::STATUS_RUNNING, $stage);
                $this->setTenantActive($tenant, true);
                try {
                    $checks = $healthCheck->run($tenant);
                } catch (\Throwable $exception) {
                    $this->setTenantActive($tenant, false);

                    throw $exception;
                }

                if (! collect($checks)->every(fn (array $check): bool => $check['ok'])) {
                    $this->setTenantActive($tenant, false);
                }
            } else {
                $checks[] = [
                    'key' => 'render',
                    'label' => 'Render panel /admin (authed)',
                    'ok' => false,
                    'detail' => 'Tidak dijalankan karena pemeriksaan fondasi belum lulus.',
                ];
            }

            $stage = 'platform_audit';
            $this->markAttempt($attempt, PlatformTenantInstallationAttempt::STATUS_RUNNING, $stage);
            try {
                app(AuditLogger::class)->log(
                    'tenant.created',
                    $actor,
                    $tenant,
                    ['after' => app(PlatformTenantManagementService::class)->auditSnapshot($tenant), 'source' => 'platform_installation_theme_1'],
                );
                app(PlatformTenantLocationHistoryService::class)->record($tenant, $actor, 'platform_install');
            } catch (\Throwable $exception) {
                if ($tenant->is_active) {
                    $this->setTenantActive($tenant, false);
                }

                throw $exception;
            }

            $allChecksPassed = collect($checks)->every(fn (array $check): bool => $check['ok']);
            $this->markAttempt(
                $attempt,
                $allChecksPassed
                    ? PlatformTenantInstallationAttempt::STATUS_COMPLETED
                    : PlatformTenantInstallationAttempt::STATUS_NEEDS_MANUAL_REVIEW,
                $allChecksPassed ? 'completed' : 'readiness_checks_failed',
                $allChecksPassed ? null : 'readiness_checks_failed',
                finished: true,
            );

            return [
                'tenant' => $tenant->refresh(),
                'credentials' => $allChecksPassed ? $credentials : ['email' => $adminEmail, 'password' => null],
                'checks' => $checks,
            ];
        } catch (\Throwable $exception) {
            if (isset($tenant) && $tenant->is_active) {
                $this->setTenantActive($tenant, false);
            }

            $this->markAttempt(
                $attempt,
                PlatformTenantInstallationAttempt::STATUS_NEEDS_MANUAL_REVIEW,
                $stage,
                'installation_step_failed',
                finished: true,
            );

            throw $exception;
        }
    }

    private function markAttempt(
        PlatformTenantInstallationAttempt $attempt,
        string $status,
        string $stage,
        ?string $failureCode = null,
        bool $finished = false,
    ): void {
        $attempt->forceFill([
            'status' => $status,
            'stage' => $stage,
            'failure_code' => $failureCode,
            'finished_at' => $finished ? now() : null,
        ])->save();
    }

    private function setTenantActive(Tenant $tenant, bool $active): void
    {
        if ($active) {
            $updated = $tenant->run(fn (): int => DB::table('tenants')
                ->where('id', $tenant->getKey())
                ->update(['is_active' => true, 'updated_at' => now()]));

            if ($updated !== 1) {
                throw new \RuntimeException('Baris tenant lokal tidak tersedia untuk aktivasi.');
            }

            $tenant->forceFill(['is_active' => true])->save();

            return;
        }

        // Tutup akses pusat lebih dahulu; tenant lokal kemudian diselaraskan.
        $tenant->forceFill(['is_active' => false])->save();
        $tenant->run(fn () => DB::table('tenants')
            ->where('id', $tenant->getKey())
            ->update(['is_active' => false, 'updated_at' => now()]));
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
