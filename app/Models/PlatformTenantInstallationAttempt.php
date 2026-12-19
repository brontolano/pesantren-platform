<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

final class PlatformTenantInstallationAttempt extends Model
{
    protected $keyType = 'string';

    public $incrementing = false;

    public const STATUS_RUNNING = 'running';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_NEEDS_MANUAL_REVIEW = 'needs_manual_review';

    protected $fillable = [
        'id',
        'tenant_id',
        'actor_id',
        'status',
        'stage',
        'failure_code',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $attempt): void {
            $attempt->id ??= (string) Str::uuid();
        });
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
