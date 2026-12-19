<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PlatformSupportAccessGrant extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_ENDED = 'ended';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'tenant_id',
        'operator_id',
        'operator_session_hash',
        'operator_name',
        'ticket_id',
        'ticket_number',
        'scope',
        'justification',
        'status',
        'started_at',
        'expires_at',
        'ended_at',
        'end_reason',
    ];

    protected $hidden = ['operator_session_hash', 'justification'];

    protected function casts(): array
    {
        return [
            'justification' => 'encrypted',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(PlatformSupportTicket::class, 'ticket_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }
}
