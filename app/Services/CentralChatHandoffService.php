<?php

namespace App\Services;

use App\Models\CentralChatHandoff;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\AI\Models\CentralChatConversation;

final class CentralChatHandoffService
{
    /**
     * Create a short-lived, one-time bridge without exposing the Chat session
     * token in a URL or changing the conversation's canonical session hash.
     */
    public function issue(
        CentralChatConversation $conversation,
        string $sessionToken,
        string $sourceHost,
        string $destinationHost,
    ): string {
        if ($conversation->consented_at === null) {
            throw (new ModelNotFoundException)->setModel(CentralChatConversation::class, [$conversation->getKey()]);
        }

        $handoffToken = Str::random(64);

        CentralChatHandoff::query()->create([
            'conversation_id' => $conversation->getKey(),
            'token_hash' => hash_hmac('sha256', $handoffToken, (string) config('app.key')),
            'session_token_encrypted' => Crypt::encryptString($sessionToken),
            'source_host' => $sourceHost,
            'destination_host' => $destinationHost,
            'expires_at' => now()->addMinutes(max(1, (int) config('demo.chat_handoff_ttl_minutes', 5))),
        ]);

        return $handoffToken;
    }

    /** @return array{conversation: CentralChatConversation, session_token: string} */
    public function consume(string $handoffToken, string $destinationHost): array
    {
        $hash = hash_hmac('sha256', trim($handoffToken), (string) config('app.key'));
        $central = (string) config('tenancy.database.central_connection', config('database.default'));

        return DB::connection($central)->transaction(function () use ($hash, $destinationHost): array {
            $handoff = CentralChatHandoff::query()
                ->where('token_hash', $hash)
                ->where('destination_host', $destinationHost)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if ($handoff === null) {
                throw (new ModelNotFoundException)->setModel(CentralChatHandoff::class, [$hash]);
            }

            $sessionToken = Crypt::decryptString((string) $handoff->session_token_encrypted);
            $handoff->forceFill([
                'used_at' => now(),
                'session_token_encrypted' => null,
            ])->save();

            $conversation = CentralChatConversation::query()->findOrFail($handoff->conversation_id);

            return [
                'conversation' => $conversation,
                'session_token' => $sessionToken,
            ];
        });
    }
}
