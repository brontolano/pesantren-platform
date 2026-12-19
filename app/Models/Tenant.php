<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    public static function getCustomColumns(): array
    {
        return [
            'id',
            'name',
            'is_active',
            'status',
        ];
    }

    protected $fillable = [
        'id',
        'name',
        'is_active',
        'status',
        'public_name',
        'last_health_check_at',
        'health_check_payload',
        'suspended_reason',
        'suspended_at',
        'suspended_by_user_id',
        'contact_address',
        'location_latitude',
        'location_longitude',
        'support_access_policy',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'status' => 'string',
        'last_health_check_at' => 'datetime',
        'health_check_payload' => 'array',
        'suspended_at' => 'datetime',
    ];

    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class);
    }

    public function visitSchedules(): HasMany
    {
        return $this->hasMany(PlatformVisitSchedule::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(\App\Models\PlatformSupportTicket::class, 'tenant_id', 'id');
    }

    public function domainHealthChecks(): HasMany
    {
        return $this->hasMany(PlatformDomainHealth::class, 'tenant_id', 'id');
    }

    public function getActiveAttribute(): bool
    {
        return $this->status === 'active';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeSuspended(Builder $query): Builder
    {
        return $query->where('status', 'suspended');
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('status', 'inactive');
    }

    public function scopeRegistered(Builder $query): Builder
    {
        return $query->where('status', 'registered');
    }

    public function getActiveIssues(): Collection
    {
        $issues = collect();

        // Domain issues
        $domainIssues = $this->domains
            ->where('type', '!=', 'subdomain')
            ->filter(fn ($d) => ! $d->verified_at)
            ->map(fn ($d) => [
                'category' => 'domain',
                'label' => "Domain {$d->domain} belum terverifikasi",
                'impact' => 'high',
                'detail' => $d,
            ]);
        $issues = $issues->concat($domainIssues);

        if (Schema::connection(config('tenancy.database.central_connection', config('database.default')))
            ->hasTable('platform_domain_health_checks')) {
            $healthChecks = $this->relationLoaded('domainHealthChecks')
                ? $this->domainHealthChecks
                : $this->domainHealthChecks()->get();
            $issues = $issues->concat($healthChecks
                ->whereIn('status', ['monitoring', 'unavailable', 'slow', 'dns_mismatch', 'https_expired'])
                ->map(fn (PlatformDomainHealth $health): array => [
                    'category' => 'domain',
                    'label' => match ($health->status) {
                        'monitoring' => "Situs {$health->domain} dalam pemantauan",
                        'unavailable' => "Situs {$health->domain} tidak dapat diakses",
                        'slow' => "Situs {$health->domain} lambat",
                        'dns_mismatch' => "DNS {$health->domain} salah arah",
                        'https_expired' => "HTTPS {$health->domain} bermasalah",
                        default => "Domain {$health->domain} perlu ditinjau",
                    },
                    'impact' => match ($health->status) {
                        'dns_mismatch', 'https_expired', 'unavailable' => 'high',
                        'slow' => 'medium',
                        default => 'low',
                    },
                    'detail' => $health,
                ]));
        }

        // Support ticket issues
        $ticketIssues = ($this->relationLoaded('supportTickets')
            ? $this->supportTickets
            : \App\Models\PlatformSupportTicket::query()
                ->where('tenant_id', $this->getKey())
                ->whereIn('status', ['open', 'waiting'])
                ->whereIn('priority', ['high', 'urgent'])
                ->get())
            ->map(fn ($t) => [
                'category' => 'system',
                'label' => 'Kasus dukungan berprioritas tinggi',
                'impact' => $t->priority === 'urgent' ? 'critical' : 'high',
            ]);
        $issues = $issues->concat($ticketIssues);

        // Visit schedule issues (waiting contact)
        $visitSchedules = $this->relationLoaded('visitSchedules')
            ? $this->visitSchedules->where('status', 'waiting_contact')
            : $this->visitSchedules()->where('status', 'waiting_contact')->get();
        $visitIssues = $visitSchedules
            ->map(fn ($v) => [
                'category' => 'mentoring',
                'label' => "Kunjungan {$v->type} menunggu koordinasi",
                'impact' => 'medium',
                'detail' => $v,
            ]);
        $issues = $issues->concat($visitIssues);

        return $issues;
    }

    public function getHighestImpact(): string
    {
        $impactOrder = ['critical' => 4, 'high' => 3, 'medium' => 2, 'low' => 1, 'none' => 0];
        $max = 'none';

        foreach ($this->getActiveIssues() as $issue) {
            if (($impactOrder[$issue['impact']] ?? 0) > ($impactOrder[$max] ?? 0)) {
                $max = $issue['impact'];
            }
        }

        return $max;
    }
}
