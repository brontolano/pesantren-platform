<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class PlatformInstitutionActivationToken extends Model
{
    protected $fillable = [
        'platform_institution_lead_id',
        'token_hash',
        'expires_at',
        'revoked_at',
        'used_at',
        'delivery_trigger',
        'delivery_status',
        'delivery_attempted_at',
        'delivery_error',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
        'used_at' => 'datetime',
        'delivery_attempted_at' => 'datetime',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(PlatformInstitutionLead::class, 'platform_institution_lead_id');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isUsed(): bool
    {
        return $this->used_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at?->isPast() ?? true;
    }
}
