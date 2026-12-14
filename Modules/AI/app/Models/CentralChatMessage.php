<?php

namespace Modules\AI\Models;

use Illuminate\Database\Eloquent\Model;

class CentralChatMessage extends Model
{
    public const UPDATED_AT = null;

    public const SENDER_GUEST = 'guest';

    public const SENDER_AI = 'ai';

    public const SENDER_AGENT = 'agent';

    public const SENDER_SYSTEM = 'system';

    protected $table = 'central_chat_messages';

    protected $fillable = ['conversation_id', 'sender', 'body_redacted', 'meta', 'read_at'];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }
}
