<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlatformVisitSchedule extends Model
{
    protected $table = 'platform_visit_schedules';

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }

    protected $fillable = [
        'tenant_id',
        'type',
        'scheduled_at',
        'status',
        'officer_user_id',
        'superadmin_contact',
        'notes',
        'needs',
        'location',
        'original_scheduled_at',
        'pending_scheduled_at',
        'cancelled_at',
        'cancelled_by_user_id',
        'cancellation_reason',
        'support_ticket_id',
        'created_by_user_id',
        'created_by_tenant_user_id',
        'created_by_tenant_user_snapshot',
        'completed_at',
        'change_history',
        'cancelled_by_tenant_user_id',
        'cancelled_by_tenant_user_snapshot',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'superadmin_contact' => 'array',
        'needs' => 'array',
        'original_scheduled_at' => 'datetime',
        'pending_scheduled_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'completed_at' => 'datetime',
        'change_history' => 'array',
        'created_by_tenant_user_snapshot' => 'array',
        'cancelled_by_tenant_user_snapshot' => 'array',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'officer_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(PlatformVisitReport::class, 'platform_visit_schedule_id');
    }

    public function scopeWaitingContact(Builder $query): Builder
    {
        return $query->where('status', 'waiting_contact');
    }

    public function scopeCoordinating(Builder $query): Builder
    {
        return $query->where('status', 'coordinating');
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', 'scheduled');
    }

    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', 'cancelled');
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('status', '!=', 'completed')
            ->where('status', '!=', 'cancelled')
            ->orderBy('scheduled_at');
    }

    public function scopeThisWeek(Builder $query): Builder
    {
        return $query->whereBetween('scheduled_at', [now()->startOfWeek(), now()->endOfWeek()]);
    }
}
