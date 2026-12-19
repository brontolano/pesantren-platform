<?php

namespace App\Models;

use App\Models\Builders\AppendOnlyAuditLogBuilder;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseEloquentBuilder(AppendOnlyAuditLogBuilder::class)]
#[Fillable([
    'tenant_id',
    'user_id',
    'action',
    'subject_type',
    'subject_id',
    'ip_address',
    'user_agent',
    'metadata',
])]
class AuditLog extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(static function (self $auditLog): void {
            throw new \LogicException('Audit log records are append-only.');
        });

        static::deleting(static function (self $auditLog): void {
            throw new \LogicException('Audit log records are append-only.');
        });
    }

    protected function performUpdate(Builder $query)
    {
        throw new \LogicException('Audit log records are append-only.');
    }

    protected function performDeleteOnModel()
    {
        throw new \LogicException('Audit log records are append-only.');
    }

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
