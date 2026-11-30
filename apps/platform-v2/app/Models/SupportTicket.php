<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    protected $connection = 'central';

    protected $fillable = [
        'organization_id', 'created_by_tenant_admin_id', 'assigned_operator_id', 'ticket_code',
        'category', 'subject', 'impact', 'priority', 'status', 'resolved_at', 'closed_at',
    ];

    protected function casts(): array
    {
        return ['resolved_at' => 'immutable_datetime', 'closed_at' => 'immutable_datetime'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(PlatformOperator::class, 'assigned_operator_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportTicketMessage::class);
    }
}
