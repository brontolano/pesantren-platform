<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonationRequest extends Model
{
    protected $connection = 'central';

    protected $fillable = [
        'organization_id', 'request_code', 'source', 'suggested_amount', 'reported_amount', 'reported_at',
        'confirmed_amount', 'confirmed_at', 'confirmed_by', 'status', 'message', 'period_key', 'requested_by',
    ];

    protected function casts(): array
    {
        return [
            'suggested_amount' => 'integer', 'reported_amount' => 'integer', 'confirmed_amount' => 'integer',
            'reported_at' => 'immutable_datetime', 'confirmed_at' => 'immutable_datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(PlatformOperator::class, 'confirmed_by');
    }
}
