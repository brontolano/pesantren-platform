<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlatformBroadcast extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_WITHDRAWN = 'withdrawn';

    public const DISPATCH_NOT_QUEUED = 'not_queued';

    public const DISPATCH_QUEUED = 'queued';

    public const DISPATCH_PROCESSING = 'processing';

    public const DISPATCH_COMPLETED = 'completed';

    public const DISPATCH_FAILED = 'failed';

    public const TARGET_ALL = 'all';

    public const TARGET_TENANT = 'tenant';

    public const CHANNEL_INBOX = 'inbox';

    public const CHANNEL_WHATSAPP = 'whatsapp';

    public const CHANNEL_PUSH = 'push';

    protected $fillable = [
        'target_scope',
        'tenant_id',
        'platform_announcement_id',
        'title',
        'body',
        'impact_summary',
        'action_required',
        'support_note',
        'internal_note',
        'category',
        'priority',
        'channels',
        'status',
        'created_by_user_id',
        'updated_by_user_id',
        'published_by_user_id',
        'confirmed_by_user_id',
        'confirmed_at',
        'published_at',
        'delivery_dispatch_status',
        'delivery_dispatch_queued_at',
        'delivery_dispatch_started_at',
        'delivery_dispatch_completed_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'channels' => 'array',
            'confirmed_at' => 'datetime',
            'published_at' => 'datetime',
            'delivery_dispatch_queued_at' => 'datetime',
            'delivery_dispatch_started_at' => 'datetime',
            'delivery_dispatch_completed_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(PlatformAnnouncement::class, 'platform_announcement_id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(PlatformBroadcastDelivery::class);
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }
}
