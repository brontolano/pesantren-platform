<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu outcome delivery per event, channel, dan penerima maintenance. */
class PlatformMaintenanceDelivery extends Model
{
    protected $fillable = [
        'platform_maintenance_window_id',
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

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }

    public function window(): BelongsTo
    {
        return $this->belongsTo(PlatformMaintenanceWindow::class, 'platform_maintenance_window_id');
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(PlatformAnnouncement::class, 'platform_announcement_id');
    }
}
