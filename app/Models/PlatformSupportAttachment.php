<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformSupportAttachment extends Model
{
    protected $fillable = [
        'platform_support_ticket_id', 'tenant_id', 'uploaded_by_user_id', 'path', 'original_name', 'mime', 'size', 'sha256',
    ];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(PlatformSupportTicket::class, 'platform_support_ticket_id');
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }
}
