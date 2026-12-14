<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformDomainHealth extends Model
{
    protected $table = 'platform_domain_health_checks';

    protected $fillable = [
        'domain_id',
        'tenant_id',
        'domain',
        'domain_type',
        'status',
        'last_checked_at',
        'first_failure_at',
        'last_failure_at',
        'last_success_at',
        'https_expires_at',
        'https_warning_stage',
        'consecutive_failures',
        'consecutive_slow',
        'consecutive_normal',
        'response_ms',
        'http_status',
        'dns_addresses',
        'active_issue_key',
        'evidence',
        'fallback_active',
        'fallback_domain',
    ];

    protected function casts(): array
    {
        return [
            'last_checked_at' => 'datetime',
            'first_failure_at' => 'datetime',
            'last_failure_at' => 'datetime',
            'last_success_at' => 'datetime',
            'https_expires_at' => 'datetime',
            'https_warning_stage' => 'integer',
            'consecutive_failures' => 'integer',
            'consecutive_slow' => 'integer',
            'consecutive_normal' => 'integer',
            'response_ms' => 'integer',
            'http_status' => 'integer',
            'dns_addresses' => 'array',
            'evidence' => 'array',
            'fallback_active' => 'boolean',
        ];
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function scopeProblematic($query)
    {
        return $query->whereIn('status', ['monitoring', 'unavailable', 'slow', 'dns_mismatch', 'https_expired']);
    }
}
