<?php

namespace App\Services;

use App\Models\PlatformBroadcastDelivery;
use App\Models\PlatformDomainHealth;
use App\Models\PlatformIncident;
use App\Models\PlatformMaintenanceDelivery;
use App\Models\PlatformSupportAccessGrant;
use App\Models\PlatformSupportTicket;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Throwable;

final class PlatformSupportAccessService
{
    public const SCOPE_DIAGNOSTICS_READ_ONLY = 'diagnostics_read_only';

    public const SCOPE_TICKET_CONTENT_READ_ONLY = 'ticket_content_read_only';

    public const POLICY_CASE_ASSIGNED_AUDITED = 'case_assigned_audited';

    public const POLICY_TENANT_APPROVAL_REQUIRED = 'tenant_approval_required';

    public const MAX_DURATION_MINUTES = 30;

    public function ticketContentPolicy(?Tenant $tenant): string
    {
        if (! $tenant instanceof Tenant) {
            return self::POLICY_TENANT_APPROVAL_REQUIRED;
        }

        $policy = trim((string) $tenant->getAttribute('support_access_policy'));
        if ($policy === '') {
            return self::POLICY_CASE_ASSIGNED_AUDITED;
        }

        return in_array($policy, [self::POLICY_CASE_ASSIGNED_AUDITED, self::POLICY_TENANT_APPROVAL_REQUIRED], true)
            ? $policy
            : self::POLICY_TENANT_APPROVAL_REQUIRED;
    }

    public function canReadTicketContentForTenant(?Tenant $tenant): bool
    {
        return $this->ticketContentPolicy($tenant) === self::POLICY_CASE_ASSIGNED_AUDITED;
    }

    public function activeFor(User $operator, string $sessionId): ?PlatformSupportAccessGrant
    {
        if (! $operator->isPlatformSuperAdmin() || $sessionId === '') {
            return null;
        }

        $central = (string) config('tenancy.database.central_connection', config('database.default'));
        if (! Schema::connection($central)->hasTable('platform_support_access_grants')) {
            return null;
        }
        if (! Schema::connection($central)->hasColumn('platform_support_access_grants', 'operator_session_hash')) {
            return null;
        }

        $grants = PlatformSupportAccessGrant::query()
            ->where('operator_id', $operator->getKey())
            ->where('status', PlatformSupportAccessGrant::STATUS_ACTIVE)
            ->orderByDesc('started_at')
            ->get();

        foreach ($grants as $grant) {
            if ($grant->expires_at === null || $grant->expires_at->lessThanOrEqualTo(now())) {
                $this->finish($grant, null, PlatformSupportAccessGrant::STATUS_EXPIRED, 'expired');

                continue;
            }

            if (! $this->ticketIsEligible($grant->ticket_id, $grant->tenant_id, $grant->scope, (int) $operator->getKey())) {
                $this->finish($grant, null, PlatformSupportAccessGrant::STATUS_ENDED, $this->ineligibleTicketReason($grant));

                continue;
            }

            // A read from another browser session must not terminate a valid
            // grant bound to that session. It simply cannot reuse the grant;
            // explicit grant creation can replace it after fresh step-up.
            if (! $this->grantMatchesSession($grant, $sessionId)) {
                continue;
            }

            return $grant->loadMissing(['tenant:id,name,public_name', 'ticket:id,ticket_number']);
        }

        return null;
    }

    public function start(
        User $operator,
        Tenant $tenant,
        int $ticketId,
        string $justification,
        string $sessionId,
        string $scope = self::SCOPE_DIAGNOSTICS_READ_ONLY,
    ): PlatformSupportAccessGrant
    {
        abort_unless($operator->isPlatformSuperAdmin(), 403);
        abort_unless($sessionId !== '', 403);
        abort_unless(in_array($scope, [self::SCOPE_DIAGNOSTICS_READ_ONLY, self::SCOPE_TICKET_CONTENT_READ_ONLY], true), 403);
        $central = (string) config('tenancy.database.central_connection', config('database.default'));
        $now = now();

        if (! Schema::connection($central)->hasTable('platform_support_access_grants')
            || ! Schema::connection($central)->hasTable('platform_support_tickets')) {
            throw ValidationException::withMessages([
                'ticket_id' => 'Fitur akses dukungan belum siap. Coba lagi setelah layanan support tersedia.',
            ]);
        }
        $hasScopeColumn = Schema::connection($central)->hasColumn('platform_support_access_grants', 'scope');
        $hasSessionHashColumn = Schema::connection($central)->hasColumn('platform_support_access_grants', 'operator_session_hash');
        if (! $hasScopeColumn || ! $hasSessionHashColumn) {
            throw ValidationException::withMessages([
                'reason' => 'Grant akses dukungan belum tersedia. Coba lagi setelah pembaruan akses dukungan selesai.',
            ]);
        }
        $sessionHash = $this->sessionHash($sessionId);

        return DB::connection($central)->transaction(function () use ($operator, $tenant, $ticketId, $justification, $sessionId, $sessionHash, $scope, $hasScopeColumn, $hasSessionHashColumn, $now): PlatformSupportAccessGrant {
            $operator = User::query()->whereKey($operator->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($operator->isPlatformSuperAdmin(), 403);
            $tenant = Tenant::query()->whereKey($tenant->getKey())->lockForUpdate()->firstOrFail();

            $ticket = PlatformSupportTicket::query()
                ->whereKey($ticketId)
                ->where('tenant_id', (string) $tenant->getKey())
                ->whereIn('status', ['open', 'waiting'])
                ->when($scope === self::SCOPE_TICKET_CONTENT_READ_ONLY, fn ($query) => $query->where('assigned_to_user_id', $operator->getKey()))
                ->lockForUpdate()
                ->first();

            if (! $ticket instanceof PlatformSupportTicket) {
                throw ValidationException::withMessages([
                    'ticket_id' => 'Pilih tiket terbuka atau menunggu yang terkait dengan tenant ini.',
                ]);
            }

            if ($scope === self::SCOPE_TICKET_CONTENT_READ_ONLY && ! $this->canReadTicketContentForTenant($tenant)) {
                throw ValidationException::withMessages([
                    'reason' => 'Kontrak tenant mewajibkan persetujuan admin. Alur persetujuan belum tersedia, sehingga isi tiket tetap tertutup.',
                ]);
            }

            $activeGrants = PlatformSupportAccessGrant::query()
                ->where('operator_id', $operator->getKey())
                ->where('status', PlatformSupportAccessGrant::STATUS_ACTIVE)
                ->lockForUpdate()
                ->get();

            foreach ($activeGrants as $activeGrant) {
                if (! $this->grantMatchesSession($activeGrant, $sessionId)) {
                    $this->finish($activeGrant, null, PlatformSupportAccessGrant::STATUS_ENDED, 'session_changed');

                    continue;
                }

                if ($activeGrant->expires_at === null || $activeGrant->expires_at->lessThanOrEqualTo($now)) {
                    $this->finish($activeGrant, null, PlatformSupportAccessGrant::STATUS_EXPIRED, 'expired');

                    continue;
                }

                if (! $this->ticketIsEligible($activeGrant->ticket_id, $activeGrant->tenant_id, $activeGrant->scope, (int) $operator->getKey())) {
                    $this->finish($activeGrant, null, PlatformSupportAccessGrant::STATUS_ENDED, $this->ineligibleTicketReason($activeGrant));

                    continue;
                }

                throw ValidationException::withMessages([
                    'ticket_id' => 'Akhiri atau tunggu grant aktif Anda berakhir sebelum membuka tenant lain.',
                ]);
            }

            $grantAttributes = [
                'tenant_id' => (string) $tenant->getKey(),
                'operator_id' => $operator->getKey(),
                'operator_session_hash' => $sessionHash,
                'operator_name' => mb_substr((string) $operator->name, 0, 160),
                'ticket_id' => $ticket->getKey(),
                'ticket_number' => (string) $ticket->ticket_number,
                'justification' => trim($justification),
                'status' => PlatformSupportAccessGrant::STATUS_ACTIVE,
                'started_at' => $now,
                'expires_at' => $now->copy()->addMinutes(self::MAX_DURATION_MINUTES),
            ];
            if ($hasScopeColumn && $hasSessionHashColumn) {
                $grantAttributes['scope'] = $scope;
            }
            $grant = PlatformSupportAccessGrant::query()->create($grantAttributes);

            app(AuditLogger::class)->log('support_access.activated', $operator, $grant, [
                'grant_id' => $grant->getKey(),
                'tenant_id' => (string) $tenant->getKey(),
                'ticket_id' => (int) $ticket->getKey(),
                'ticket_number' => (string) $ticket->ticket_number,
                'scope' => $scope,
                'duration_seconds' => self::MAX_DURATION_MINUTES * 60,
                'expires_at' => $grant->expires_at,
            ]);

            return $grant;
        });
    }

    public function authorize(User $operator, PlatformSupportAccessGrant $grant, string $sessionId): PlatformSupportAccessGrant
    {
        abort_unless($operator->isPlatformSuperAdmin(), 403);

        $current = $this->activeFor($operator, $sessionId);
        if ($current === null
            || (int) $current->getKey() !== (int) $grant->getKey()
            || $current->scope !== self::SCOPE_DIAGNOSTICS_READ_ONLY) {
            throw new AccessDeniedHttpException('Grant akses dukungan tidak aktif.');
        }

        return $current;
    }

    public function authorizeTicketContent(User $operator, PlatformSupportTicket $ticket, string $sessionId): PlatformSupportAccessGrant
    {
        abort_unless($operator->isPlatformSuperAdmin(), 403);
        abort_unless($ticket->tenant_id !== null && (int) $ticket->assigned_to_user_id === (int) $operator->getKey(), 403);

        $grant = $this->activeFor($operator, $sessionId);
        if ($grant === null
            || $grant->scope !== self::SCOPE_TICKET_CONTENT_READ_ONLY
            || (int) $grant->ticket_id !== (int) $ticket->getKey()
            || (string) $grant->tenant_id !== (string) $ticket->tenant_id) {
            throw new AccessDeniedHttpException('Grant baca isi tiket tidak aktif untuk kasus ini.');
        }

        return $grant;
    }

    public function recordTicketContentView(User $operator, PlatformSupportAccessGrant $grant): void
    {
        app(AuditLogger::class)->log('support_access.ticket_content_viewed', $operator, $grant, [
            'grant_id' => $grant->getKey(),
            'tenant_id' => (string) $grant->tenant_id,
            'ticket_id' => (int) $grant->ticket_id,
            'ticket_number' => (string) $grant->ticket_number,
            'scope' => self::SCOPE_TICKET_CONTENT_READ_ONLY,
        ]);
    }

    public function recordDiagnosticView(User $operator, PlatformSupportAccessGrant $grant): void
    {
        app(AuditLogger::class)->log('support_access.diagnostics_viewed', $operator, $grant, [
            'grant_id' => $grant->getKey(),
            'tenant_id' => (string) $grant->tenant_id,
            'ticket_id' => (int) $grant->ticket_id,
            'ticket_number' => (string) $grant->ticket_number,
            'scope' => self::SCOPE_DIAGNOSTICS_READ_ONLY,
        ]);
    }

    public function end(User $operator, PlatformSupportAccessGrant $grant, string $sessionId): void
    {
        abort_unless($operator->isPlatformSuperAdmin(), 403);
        $current = $this->activeFor($operator, $sessionId);
        if ($current === null || (int) $current->getKey() !== (int) $grant->getKey()) {
            throw new AccessDeniedHttpException('Grant akses dukungan tidak aktif.');
        }
        $grant = $current;
        $this->finish($grant, $operator, PlatformSupportAccessGrant::STATUS_ENDED, 'operator_ended');
    }

    public function endTenantTicketContentGrants(Tenant $tenant, User $actor): void
    {
        $central = (string) config('tenancy.database.central_connection', config('database.default'));
        $schema = Schema::connection($central);
        if (! $schema->hasTable('platform_support_access_grants')
            || ! $schema->hasColumn('platform_support_access_grants', 'scope')) {
            return;
        }

        PlatformSupportAccessGrant::query()
            ->where('tenant_id', (string) $tenant->getKey())
            ->where('scope', self::SCOPE_TICKET_CONTENT_READ_ONLY)
            ->where('status', PlatformSupportAccessGrant::STATUS_ACTIVE)
            ->orderBy('id')
            ->get()
            ->each(fn (PlatformSupportAccessGrant $grant) => $this->finish(
                $grant,
                $actor,
                PlatformSupportAccessGrant::STATUS_ENDED,
                'tenant_policy_changed',
            ));
    }

    /** @return array<string, mixed> */
    public function diagnostics(PlatformSupportAccessGrant $grant): array
    {
        $tenant = Tenant::query()->find($grant->tenant_id);
        if (! $tenant instanceof Tenant) {
            throw new ModelNotFoundException('Tenant tidak ditemukan.');
        }

        $modules = TenantModule::query()
            ->where('tenant_id', $grant->tenant_id)
            ->where('is_active', true)
            ->orderBy('module_name')
            ->get(['module_name', 'installed_at'])
            ->map(fn (TenantModule $module): array => [
                'name' => (string) $module->module_name,
                'installed_at' => $module->installed_at?->toIso8601String(),
            ])->values()->all();

        return [
            'tenant' => [
                'id' => (string) $tenant->getKey(),
                'name' => (string) ($tenant->public_name ?: $tenant->name),
                'status' => (string) ($tenant->status ?: ($tenant->is_active ? 'active' : 'inactive')),
            ],
            'domains' => $this->domainDiagnostics($tenant),
            'storage' => $this->storageDiagnostics($tenant),
            'delivery' => $this->deliveryDiagnostics((string) $tenant->getKey()),
            'queue' => [
                'status' => 'unknown',
                'failed_count' => null,
                'source' => 'Belum ada sumber antrean per tenant yang terukur.',
                'measured_at' => null,
            ],
            'support' => $this->supportDiagnostics((string) $tenant->getKey()),
            'modules' => $modules,
            'active_incidents' => $this->activeIncidentCount((string) $tenant->getKey()),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function domainDiagnostics(Tenant $tenant): array
    {
        $healthByDomain = collect();
        $central = (string) config('tenancy.database.central_connection', config('database.default'));

        try {
            if (Schema::connection($central)->hasTable('platform_domain_health_checks')) {
                $healthByDomain = PlatformDomainHealth::query()
                    ->where('tenant_id', (string) $tenant->getKey())
                    ->orderByDesc('last_checked_at')
                    ->get()
                    ->unique('domain')
                    ->keyBy('domain');
            }
            $domains = $tenant->domains()->get(['id', 'domain', 'type', 'verified_at']);
        } catch (Throwable) {
            return [];
        }

        return $domains->map(function ($domain) use ($healthByDomain): array {
            $health = $healthByDomain->get($domain->domain);
            $probe = is_array($health?->evidence) ? ($health->evidence[0] ?? null) : null;
            $expectedDnsTargets = (array) data_get($probe, 'dns_expected_addresses', []);

            return [
                'domain' => (string) $domain->domain,
                'type' => (string) $domain->type,
                'verified' => (string) $domain->type === 'subdomain' || filled($domain->verified_at),
                'health' => (string) ($health?->status ?? 'no_sample'),
                'dns' => match (data_get($probe, 'dns_ok')) {
                    true => $expectedDnsTargets === [] ? 'Ada record DNS' : 'Sesuai target',
                    false => $expectedDnsTargets === [] ? 'Tidak ditemukan' : 'Tidak sesuai target',
                    default => is_array($probe) ? 'Belum ada data' : 'Belum diperiksa',
                },
                'https' => match (data_get($probe, 'https_ok')) {
                    true => 'Sertifikat valid',
                    false => 'Sertifikat bermasalah',
                    default => is_array($probe) ? 'Tidak diperiksa' : 'Belum diperiksa',
                },
                'https_expires_at' => $health?->https_expires_at?->toIso8601String(),
                'last_checked_at' => $health?->last_checked_at?->toIso8601String(),
                'source' => 'platform_domain_health_checks',
            ];
        })->values()->all();
    }

    /** @return array<string, mixed> */
    private function storageDiagnostics(Tenant $tenant): array
    {
        $tenantId = (string) $tenant->getKey();

        return Cache::remember('platform.support_access.storage.'.$tenantId, now()->addMinutes(5), function () use ($tenant, $tenantId): array {
            try {
                return $tenant->run(function () use ($tenantId): array {
                    $quota = app(StorageQuotaService::class);
                    $quotaGb = $quota->quotaGb($tenantId);
                    $breakdown = $quota->telemetryBreakdown();
                    $available = $breakdown['media_bytes'] !== null
                        && $breakdown['disk_bytes'] !== null
                        && $breakdown['db_bytes'] !== null;
                    $usedBytes = $breakdown['media_bytes'];

                    return [
                        'status' => $available ? 'measured' : 'partial',
                        'quota_gb' => $quotaGb,
                        'used_gb' => $usedBytes !== null ? round($usedBytes / 1073741824, 2) : null,
                        'percent' => $usedBytes !== null && $quotaGb > 0
                            ? min(100, round($usedBytes / ($quotaGb * 1073741824) * 100, 1))
                            : null,
                        'disk_bytes' => $breakdown['disk_bytes'],
                        'database_bytes' => $breakdown['db_bytes'],
                        'measured_at' => now()->toIso8601String(),
                        'source' => 'StorageQuotaService::telemetryBreakdown',
                    ];
                });
            } catch (Throwable) {
                return [
                    'status' => 'unknown',
                    'quota_gb' => null,
                    'used_gb' => null,
                    'percent' => null,
                    'disk_bytes' => null,
                    'database_bytes' => null,
                    'measured_at' => null,
                    'source' => 'StorageQuotaService; probe gagal',
                ];
            }
        });
    }

    /** @return array<string, mixed> */
    private function deliveryDiagnostics(string $tenantId): array
    {
        $central = (string) config('tenancy.database.central_connection', config('database.default'));
        $since = now()->subDays(30);
        $tables = [
            'broadcast' => [PlatformBroadcastDelivery::class, 'platform_broadcast_deliveries'],
            'maintenance' => [PlatformMaintenanceDelivery::class, 'platform_maintenance_deliveries'],
        ];
        $summary = [];
        $measuredAt = null;

        foreach ($tables as $key => [$model, $table]) {
            try {
                if (! Schema::connection($central)->hasTable($table)) {
                    $summary[$key] = ['status' => 'unknown', 'counts' => [], 'last_at' => null];
                    continue;
                }
                $query = $model::query()->where('tenant_id', $tenantId)->where('created_at', '>=', $since);
                $counts = $query->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status')->map(fn ($count): int => (int) $count)->all();
                $lastAt = $model::query()->where('tenant_id', $tenantId)->where('created_at', '>=', $since)->max('created_at');
                $summary[$key] = ['status' => 'measured', 'counts' => $counts, 'last_at' => $lastAt];
                if ($lastAt !== null && ($measuredAt === null || $lastAt > $measuredAt)) {
                    $measuredAt = $lastAt;
                }
            } catch (Throwable) {
                $summary[$key] = ['status' => 'unknown', 'counts' => [], 'last_at' => null];
            }
        }

        return [
            'status' => collect($summary)->contains(fn (array $item): bool => $item['status'] === 'measured') ? 'measured' : 'unknown',
            'period_days' => 30,
            'by_channel' => $summary,
            'measured_at' => $measuredAt,
            'source' => 'platform_broadcast_deliveries + platform_maintenance_deliveries',
        ];
    }

    /** @return array{status: string, open: ?int, waiting: ?int, closed: ?int} */
    private function supportDiagnostics(string $tenantId): array
    {
        try {
            if (! Schema::connection((string) config('tenancy.database.central_connection', config('database.default')))->hasTable('platform_support_tickets')) {
                throw new \RuntimeException('Support ticket table unavailable.');
            }

            $counts = PlatformSupportTicket::query()
                ->where('tenant_id', $tenantId)
                ->selectRaw('status, COUNT(*) AS total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->map(fn ($count): int => (int) $count)
                ->all();

            return [
                'status' => 'measured',
                'open' => $counts['open'] ?? 0,
                'waiting' => $counts['waiting'] ?? 0,
                'closed' => $counts['closed'] ?? 0,
            ];
        } catch (Throwable) {
            return ['status' => 'unknown', 'open' => null, 'waiting' => null, 'closed' => null];
        }
    }

    private function activeIncidentCount(string $tenantId): ?int
    {
        try {
            return PlatformIncident::query()
                ->where('tenant_id', $tenantId)
                ->whereIn('status', ['active', 'recovering'])
                ->count();
        } catch (Throwable) {
            return null;
        }
    }

    private function ticketIsEligible(int|string $ticketId, string $tenantId, ?string $scope = null, ?int $operatorId = null): bool
    {
        $central = (string) config('tenancy.database.central_connection', config('database.default'));
        if (! Schema::connection($central)->hasTable('platform_support_tickets')) {
            return false;
        }

        $eligible = PlatformSupportTicket::query()
            ->whereKey($ticketId)
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['open', 'waiting'])
            ->when($scope === self::SCOPE_TICKET_CONTENT_READ_ONLY && $operatorId !== null, fn ($query) => $query->where('assigned_to_user_id', $operatorId))
            ->exists();
        if (! $eligible || $scope !== self::SCOPE_TICKET_CONTENT_READ_ONLY) {
            return $eligible;
        }

        return $this->canReadTicketContentForTenant(Tenant::query()->find($tenantId));
    }

    private function grantMatchesSession(PlatformSupportAccessGrant $grant, string $sessionId): bool
    {
        $stored = (string) $grant->operator_session_hash;

        return $stored !== '' && hash_equals($stored, $this->sessionHash($sessionId));
    }

    private function sessionHash(string $sessionId): string
    {
        return hash_hmac('sha256', $sessionId, (string) config('app.key'));
    }

    private function ineligibleTicketReason(PlatformSupportAccessGrant $grant): string
    {
        if ($grant->scope === self::SCOPE_TICKET_CONTENT_READ_ONLY
            && ! $this->canReadTicketContentForTenant(Tenant::query()->find($grant->tenant_id))) {
            return 'tenant_approval_required';
        }

        return $grant->scope === self::SCOPE_TICKET_CONTENT_READ_ONLY
            ? 'ticket_closed_or_reassigned'
            : 'ticket_closed';
    }

    private function finish(
        PlatformSupportAccessGrant $grant,
        ?User $actor,
        string $status,
        string $reason,
    ): void {
        $central = (string) config('tenancy.database.central_connection', config('database.default'));
        DB::connection($central)->transaction(function () use ($grant, $actor, $status, $reason): void {
            $updated = PlatformSupportAccessGrant::query()
                ->whereKey($grant->getKey())
                ->where('status', PlatformSupportAccessGrant::STATUS_ACTIVE)
                ->update([
                    'status' => $status,
                    'ended_at' => now(),
                    'end_reason' => $reason,
                    'updated_at' => now(),
                ]);

            if ($updated === 0) {
                return;
            }

            $grant->refresh();
            app(AuditLogger::class)->log(
                $status === PlatformSupportAccessGrant::STATUS_EXPIRED ? 'support_access.expired' : 'support_access.ended',
                $actor,
                $grant,
                [
                    'grant_id' => $grant->getKey(),
                    'operator_id' => (int) $grant->operator_id,
                    'tenant_id' => (string) $grant->tenant_id,
                    'ticket_id' => (int) $grant->ticket_id,
                    'ticket_number' => (string) $grant->ticket_number,
                    'scope' => $grant->scope ?: self::SCOPE_DIAGNOSTICS_READ_ONLY,
                    'end_reason' => $reason,
                ],
            );
        });
    }
}
