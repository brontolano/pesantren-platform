<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformChatNotificationLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'platform_chat_notification_logs';

    protected $fillable = [
        'conversation_id', 'ticket_id', 'channel', 'target', 'status', 'error_message', 'payload', 'created_at',
    ];

    protected function casts(): array
    {
        return ['payload' => 'array', 'created_at' => 'datetime'];
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }
}
