<?php

namespace App\Services;

use App\Models\PlatformDomainHealth;
use App\Models\PlatformAnnouncement;
use App\Models\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Stancl\Tenancy\Database\Models\Domain;

class PlatformDomainMonitoringService
{
    public function __construct(
        private readonly PlatformDomainProbe $probe,
        private readonly PlatformIncidentService $incidents,
    ) {
    }

    /** @return array{checked: int, skipped: int, failed: int} */
    public function checkAll(?int $actorId = null): array
    {
        if (! (bool) config('platform.domain_monitoring.enabled', true)
            || ! Schema::connection(config('tenancy.database.central_connection', config('database.default')))
                ->hasTable('platform_domain_health_checks')) {
            return ['checked' => 0, 'skipped' => 0, 'failed' => 0];
        }

        $result = ['checked' => 0, 'skipped' => 0, 'failed' => 0];
        Tenant::query()->with('domains')->orderBy('id')->each(function (Tenant $tenant) use (&$result, $actorId): void {
            $domain = $this->publicDomain($tenant);
            if ($domain === null) {
                $result['skipped']++;

                return;
            }

            $result['checked']++;
            $health = $this->checkDomain($tenant, $domain, $actorId);
            if (in_array($health->status, ['unavailable', 'slow', 'dns_mismatch', 'https_expired'], true)) {
                $result['failed']++;
            }

            $fallback = $this->fallbackDomain($tenant, $domain);
            if ($fallback === null) {
                if ($health->fallback_active) {
                    $health->forceFill(['fallback_active' => false, 'fallback_domain' => null])->save();
                }

                return;
            }
            if ($domain->type !== 'website' && ! $health->fallback_active) {
                return;
            }

            // Probe fallback only while the custom website is unavailable or
            // sedang memakai fallback. Domain subdomain tidak dipantau ganda
            // pada setiap siklus normal.
            if ($health->status !== 'unavailable' && ! $health->fallback_active) {
                return;
            }

            $result['checked']++;
            $fallbackHealth = $this->checkDomain($tenant, $fallback, $actorId);
            if (in_array($fallbackHealth->status, ['unavailable', 'slow', 'dns_mismatch', 'https_expired'], true)) {
                $result['failed']++;
            }
            $this->syncFallbackState($health, $fallback, $fallbackHealth);
        });

        return $result;
    }

    public function checkDomain(Tenant $tenant, Domain $domain, ?int $actorId = null): PlatformDomainHealth
    {
        $health = PlatformDomainHealth::query()->firstOrNew([
            'tenant_id' => (string) $tenant->getKey(),
            'domain' => (string) $domain->domain,
        ]);
        $previousStatus = (string) ($health->status ?: 'monitoring');
        $previousIssue = $health->active_issue_key;
        $previousCertificateExpiry = $health->https_expires_at;
        $probe = $this->probe->probe((string) $domain->domain);
        $now = now();

        $health->fill([
            'domain_id' => $domain->getKey(),
            'domain_type' => (string) ($domain->type ?: 'subdomain'),
            'last_checked_at' => $now,
            'response_ms' => $probe['response_ms'],
            'http_status' => $probe['http_status'],
            'dns_addresses' => $probe['dns_addresses'],
            'https_expires_at' => $probe['https_expires_at'],
            'evidence' => [$probe],
        ]);

        if ($previousCertificateExpiry !== null
            && $health->https_expires_at !== null
            && ! $previousCertificateExpiry->equalTo($health->https_expires_at)) {
            $health->https_warning_stage = null;
        }
        $announcementId = $this->sendHttpsExpiryReminder($tenant, $health, $now);

        $issue = $this->classify($health, $probe, $now);
        $health->status = $issue['status'];

        if ($issue['failure']) {
            $health->active_issue_key = $issue['incident_key'];
            $health->last_failure_at = $now;
            $health->consecutive_normal = 0;
            if ($health->first_failure_at === null) {
                $health->first_failure_at = $now;
            }
            if ($issue['count_failure']) {
                $health->consecutive_failures = (int) $health->consecutive_failures + 1;
            }
            if ($issue['slow']) {
                $health->consecutive_slow = (int) $health->consecutive_slow + 1;
            } else {
                $health->consecutive_slow = 0;
            }

            if ($previousIssue !== null && $previousIssue !== $issue['incident_key']) {
                $this->incidents->recordNormal((string) $tenant->getKey(), $this->componentFor($previousIssue), $previousIssue, ['result' => 'issue_changed'], $actorId);
            }
            if ($issue['open_incident']) {
                $this->incidents->recordFailure(
                    (string) $tenant->getKey(),
                    $issue['component'],
                    $issue['incident_key'],
                    $probe,
                    $issue['impact'],
                    'domain_monitoring',
                    $actorId,
                    $announcementId,
                );
            }
        } else {
            $health->consecutive_failures = 0;
            $health->consecutive_slow = 0;
            $health->consecutive_normal = (int) $health->consecutive_normal + 1;
            $health->last_success_at = $now;
            if ($previousIssue !== null) {
                // Setiap probe sehat harus diteruskan ke lifecycle insiden.
                // Dengan begitu probe sehat pertama menjadi `recovering` dan
                // probe sehat kedua menutup insiden serta tiketnya.
                $this->incidents->recordNormal(
                    (string) $tenant->getKey(),
                    $this->componentFor($previousIssue),
                    $previousIssue,
                    ['result' => 'healthy', ...$probe],
                    $actorId,
                );

                if ($health->consecutive_normal >= (int) config('platform.domain_monitoring.normal_consecutive_threshold', 2)) {
                    $health->active_issue_key = null;
                    $health->first_failure_at = null;
                    $health->last_failure_at = null;
                    $health->status = 'normal';
                } else {
                    $health->status = $previousStatus;
                }
            } else {
                $health->status = $previousStatus;
            }

            if ($previousIssue === null) {
                $health->status = 'normal';
            }
        }

        $health->save();

        return $health;
    }

    private function publicDomain(Tenant $tenant): ?Domain
    {
        $domains = $tenant->domains->whereIn('type', ['website', 'subdomain']);

        return $domains->firstWhere('is_primary', true)
            ?? $domains->firstWhere('type', 'website')
            ?? $domains->first();
    }

    private function fallbackDomain(Tenant $tenant, Domain $primary): ?Domain
    {
        if ((string) $primary->type !== 'website') {
            return null;
        }

        return $tenant->domains
            ->where('type', 'subdomain')
            ->where('domain', '!=', $primary->domain)
            ->sortByDesc('is_primary')
            ->first();
    }

    private function syncFallbackState(
        PlatformDomainHealth $primaryHealth,
        Domain $fallback,
        PlatformDomainHealth $fallbackHealth,
    ): void {
        $fallbackIsFresh = $fallbackHealth->last_checked_at?->greaterThanOrEqualTo(now()->subMinutes(10)) ?? false;
        $canFallback = $primaryHealth->status === 'unavailable'
            && $fallbackHealth->status === 'normal'
            && $fallbackIsFresh;

        if ($canFallback) {
            $primaryHealth->forceFill([
                'fallback_active' => true,
                'fallback_domain' => (string) $fallback->domain,
            ])->save();

            return;
        }

        $fallbackIsHealthy = $fallbackHealth->status === 'normal' && $fallbackIsFresh;
        $primaryIsRestored = $primaryHealth->status === 'normal'
            && (int) $primaryHealth->consecutive_normal >= (int) config('platform.domain_monitoring.normal_consecutive_threshold', 2);
        if ($primaryHealth->fallback_active && ($primaryIsRestored || ! $fallbackIsHealthy)) {
            $primaryHealth->forceFill([
                'fallback_active' => false,
                'fallback_domain' => null,
            ])->save();
        }
    }

    /** @param array<string, mixed> $probe */
    private function classify(PlatformDomainHealth $health, array $probe, Carbon $now): array
    {
        if (($probe['dns_ok'] ?? null) === false) {
            return $this->issue('dns_mismatch', 'dns', 'dns-mismatch', 'high', true, true);
        }
        if (($probe['https_ok'] ?? null) === false) {
            return $this->issue('https_expired', 'https', 'https-expired', 'high', true, true);
        }
        if (! ($probe['accessible'] ?? false)) {
            $firstFailure = $health->first_failure_at ?? $now;
            $active = $firstFailure->diffInHours($now) >= (int) config('platform.domain_monitoring.unavailable_after_hours', 24);

            return $this->issue($active ? 'unavailable' : 'monitoring', 'website', 'website-unavailable', 'high', $active, true);
        }
        if (($probe['response_ms'] ?? null) !== null && (int) $probe['response_ms'] > (int) config('platform.domain_monitoring.slow_response_ms', 3000)) {
            $slow = (int) $health->consecutive_slow + 1 >= (int) config('platform.domain_monitoring.slow_consecutive_threshold', 3);

            return $this->issue($slow ? 'slow' : 'monitoring', 'website', 'website-slow', 'medium', $slow, false, true);
        }

        return ['status' => 'normal', 'component' => 'website', 'incident_key' => null, 'impact' => 'low', 'failure' => false, 'open_incident' => false, 'count_failure' => false, 'slow' => false];
    }

    private function issue(string $status, string $component, string $incidentKey, string $impact, bool $openIncident, bool $countFailure, bool $slow = false): array
    {
        return [
            'status' => $status,
            'component' => $component,
            'incident_key' => $incidentKey,
            'impact' => $impact,
            'open_incident' => $openIncident,
            'count_failure' => $countFailure,
            'slow' => $slow,
            'failure' => true,
        ];
    }

    private function componentFor(string $incidentKey): string
    {
        return match ($incidentKey) {
            'dns-mismatch' => 'dns',
            'https-expired' => 'https',
            default => 'website',
        };
    }

    private function sendHttpsExpiryReminder(Tenant $tenant, PlatformDomainHealth $health, Carbon $now): ?int
    {
        $expiresAt = $health->https_expires_at;
        if ($expiresAt === null || $expiresAt->lessThanOrEqualTo($now)) {
            return null;
        }

        $daysRemaining = $now->diffInDays($expiresAt);
        $stage = match (true) {
            $daysRemaining <= 1 => 1,
            $daysRemaining <= 7 => 7,
            $daysRemaining <= 30 => 30,
            default => null,
        };
        if (! Schema::connection(config('tenancy.database.central_connection', config('database.default')))
            ->hasTable('platform_announcements')) {
            return null;
        }
        if ($stage === null) {
            return null;
        }
        if ($health->https_warning_stage !== null && $stage >= $health->https_warning_stage) {
            return PlatformAnnouncement::query()
                ->where('target_scope', 'tenant')
                ->where('tenant_id', (string) $tenant->getKey())
                ->where('title', 'like', 'HTTPS '.$health->domain.' perlu diperpanjang%')
                ->latest('id')
                ->value('id');
        }

        try {
            $announcement = PlatformAnnouncement::query()->create([
                'target_scope' => 'tenant',
                'tenant_id' => (string) $tenant->getKey(),
                'title' => "HTTPS {$health->domain} perlu diperpanjang (H-{$stage})",
                'body' => "Sertifikat HTTPS untuk {$health->domain} diperkirakan berakhir pada {$expiresAt->timezone(config('app.timezone'))->format('d M Y H:i')}. Mohon perpanjang sebelum layanan terganggu.",
                'category' => 'teknis',
                'priority' => $stage === 1 ? 'mendesak' : 'penting',
                'status' => 'published',
                'published_at' => $now,
            ]);
            $health->https_warning_stage = $stage;

            return (int) $announcement->getKey();
        } catch (\Throwable $exception) {
            Log::warning('platform_domain.https_expiry_reminder_failed', [
                'tenant_id' => (string) $tenant->getKey(),
                'domain' => $health->domain,
                'stage' => $stage,
                'error' => $exception->getMessage(),
            ]);
        }

        return null;
    }
}
