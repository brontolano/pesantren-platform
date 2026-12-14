<?php

namespace Modules\AI\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CentralChatConversation extends Model
{
    public const STATUS_AI = 'ai';

    public const STATUS_HANDOFF = 'handoff';

    public const STATUS_CLOSED = 'closed';

    protected $table = 'central_chat_conversations';

    protected $fillable = [
        'session_hash', 'user_id', 'assigned_to_user_id', 'status', 'handoff_at', 'last_activity_at',
        'consented_at', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'handoff_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'consented_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CentralChatMessage::class, 'conversation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function hasPendingFollowUp(): bool
    {
        return (bool) data_get($this->meta, 'follow_up_pending', false);
    }

    public function scopePendingFollowUp(Builder $query): Builder
    {
        return $query->whereRaw("meta->>'follow_up_pending' = 'true'");
    }
}
