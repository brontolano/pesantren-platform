<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlatformMaintenanceWindow extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const TARGET_ALL = 'all';

    public const TARGET_TENANT = 'tenant';

    protected $fillable = [
        'service_key',
        'service_label',
        'target_scope',
        'tenant_id',
        'title',
        'description',
        'change_note',
        'status',
        'channels',
        'delivery_revision',
        'starts_at',
        'ends_at',
        'announced_at',
        'started_at',
        'cancelled_at',
        'cancellation_reason',
        'recovered_at',
        'recovery_note',
        'created_by_user_id',
        'updated_by_user_id',
        'cancelled_by_user_id',
        'recovered_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'announced_at' => 'datetime',
            'started_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'recovered_at' => 'datetime',
            'channels' => 'array',
            'delivery_revision' => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(PlatformMaintenanceDelivery::class, 'platform_maintenance_window_id');
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SCHEDULED)
            ->whereNotNull('starts_at');
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true);
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }
}
