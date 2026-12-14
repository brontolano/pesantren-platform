<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\AI\Models\CentralChatConversation;

class CentralChatHandoff extends Model
{
    protected $table = 'central_chat_handoffs';

    protected $fillable = [
        'conversation_id',
        'token_hash',
        'session_token_encrypted',
        'source_host',
        'destination_host',
        'expires_at',
        'used_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }

    public function conversation()
    {
        return $this->belongsTo(CentralChatConversation::class, 'conversation_id');
    }
}
