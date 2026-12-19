<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformIncident extends Model
{
    protected $table = 'platform_incidents';

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }

    protected $fillable = [
        'tenant_id', 'component', 'incident_key', 'status', 'impact', 'source',
        'support_ticket_id', 'platform_announcement_id', 'platform_maintenance_window_id', 'started_at', 'resolved_at', 'consecutive_normal_results',
        'reopen_count', 'evidence', 'recovery_evidence', 'resolved_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
            'consecutive_normal_results' => 'integer',
            'reopen_count' => 'integer',
            'evidence' => 'array',
            'recovery_evidence' => 'array',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(PlatformSupportTicket::class, 'support_ticket_id');
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(PlatformAnnouncement::class, 'platform_announcement_id');
    }

    public function maintenanceWindow(): BelongsTo
    {
        return $this->belongsTo(PlatformMaintenanceWindow::class, 'platform_maintenance_window_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ['active', 'recovering']);
    }

    public function scopeRecovered(Builder $query): Builder
    {
        return $query->where('status', 'recovered');
    }
}
