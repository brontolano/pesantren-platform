<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu outcome broadcast per event, kanal, dan penerima tanpa nomor manual. */
class PlatformBroadcastDelivery extends Model
{
    protected $fillable = [
        'platform_broadcast_id',
        'platform_announcement_id',
        'event_key',
        'channel',
        'recipient_key',
        'tenant_id',
        'status',
        'failure_reason',
        'sent_at',
    ];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(PlatformBroadcast::class, 'platform_broadcast_id');
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(PlatformAnnouncement::class, 'platform_announcement_id');
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }
}
