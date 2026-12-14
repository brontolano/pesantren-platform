<?php

namespace Modules\AI\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use LogicException;
use Modules\AI\Models\CentralChatConversation;
use Modules\AI\Models\CentralChatMessage;
use Modules\AI\Services\Gateway\AiGateway;
use Modules\AI\Services\Gateway\AiGenerateRequest;
use Modules\AI\Services\Privacy\PiiRedactor;

class CentralChatService
{
    public function __construct(
        private readonly PiiRedactor $redactor,
        private readonly ?AiGateway $gateway = null,
        private readonly ?PlatformKnowledgeRetriever $knowledgeRetriever = null,
    ) {}

    /** @return array{conversation: CentralChatConversation, session_token: string, created: bool} */
    public function resolve(
        ?string $sessionToken,
        ?User $user = null,
        bool $consent = false,
        bool $create = true,
    ): array
    {
        $created = false;
        $sessionToken = $sessionToken !== null ? trim($sessionToken) : '';

        if ($sessionToken === '' || strlen($sessionToken) < 32) {
            if (! $create) {
                throw (new ModelNotFoundException)->setModel(CentralChatConversation::class);
            }

            $sessionToken = Str::random(64);
            $created = true;
        }

        $hash = hash_hmac('sha256', $sessionToken, (string) config('app.key'));
        $conversation = CentralChatConversation::query()->where('session_hash', $hash)->first();

        if ($conversation === null) {
            if (! $create) {
                throw (new ModelNotFoundException)->setModel(CentralChatConversation::class, [$hash]);
            }

            if (! $consent) {
                throw ValidationException::withMessages([
                    'consent' => 'Persetujuan diperlukan sebelum Live Chat Pusat dimulai.',
                ]);
            }

            $conversation = CentralChatConversation::query()->create([
                'session_hash' => $hash,
                'status' => CentralChatConversation::STATUS_AI,
                'last_activity_at' => now(),
                'consented_at' => now(),
            ]);
            $created = true;
        } elseif ($conversation->consented_at === null) {
            if (! $consent) {
                throw ValidationException::withMessages([
                    'consent' => 'Persetujuan diperlukan sebelum Live Chat Pusat dilanjutkan.',
                ]);
            }

            $conversation->forceFill(['consented_at' => now()])->save();
        }

        $this->refreshHandoffTimeout($conversation);

        if ($user !== null && $conversation->user_id === null) {
            $conversation->forceFill(['user_id' => $user->getAuthIdentifier()])->save();
        }

        return compact('conversation', 'sessionToken', 'created');
    }

    /** @return array{conversation: CentralChatConversation, guest: CentralChatMessage, reply: CentralChatMessage|null} */
    public function send(CentralChatConversation $conversation, string $text, ?int $userId = null): array
    {
        if ($conversation->status === CentralChatConversation::STATUS_CLOSED) {
            throw new LogicException('Percakapan yang sudah ditutup tidak dapat menerima pesan baru.');
        }

        $text = trim($text);
        $redacted = $this->redactor->redactPaksa($text)->text;
        $guest = $conversation->messages()->create([
            'sender' => CentralChatMessage::SENDER_GUEST,
            'body_redacted' => $redacted,
            'meta' => ['user_id' => $userId],
        ]);

        $conversation->forceFill(['last_activity_at' => now()])->save();

        if ($conversation->status === CentralChatConversation::STATUS_HANDOFF) {
            return ['conversation' => $conversation->fresh(), 'guest' => $guest, 'reply' => null];
        }

        if (! (bool) config('ai.central_chat.ai_enabled', false)) {
            $reply = $conversation->messages()->create([
                'sender' => CentralChatMessage::SENDER_AI,
                'body_redacted' => (string) config(
                    'ai.central_chat.disabled_message',
                    'Terima kasih. Live Chat AI sedang disiapkan; Anda dapat meminta bantuan petugas.',
                ),
                'meta' => ['kind' => 'ai_disabled'],
            ]);

            return ['conversation' => $conversation->fresh(), 'guest' => $guest, 'reply' => $reply];
        }

        $gateway = $this->gateway ?? app(AiGateway::class);
        $knowledge = ($this->knowledgeRetriever ?? app(PlatformKnowledgeRetriever::class))->retrieve();
        if ((bool) config('ai.central_chat.official_knowledge_enabled', true)
            && (! $knowledge['available'] || $knowledge['context'] === null)) {
            $reply = $conversation->messages()->create([
                'sender' => CentralChatMessage::SENDER_AI,
                'body_redacted' => (string) config(
                    'ai.central_chat.knowledge_unavailable_message',
                    'Pengetahuan resmi platform sedang disiapkan. Silakan hubungi petugas Customer Service untuk bantuan lebih lanjut.',
                ),
                'meta' => [
                    'kind' => 'official_knowledge_unavailable',
                    'knowledge_available' => $knowledge['available'],
                ],
            ]);

            return ['conversation' => $conversation->fresh(), 'guest' => $guest, 'reply' => $reply];
        }
        $knowledgeSummary = 'central guest chat';
        if ($knowledge['source_versions'] !== []) {
            $knowledgeSummary .= '; official knowledge: '.implode(', ', $knowledge['source_versions']);
        }

        $result = $gateway->generate(new AiGenerateRequest(
            prompt: $redacted,
            agent: (string) config('ai.central_chat.agent', 'platform_chat'),
            tier: (string) config('ai.central_chat.tier', 'ekonomis'),
            channel: 'web',
            userId: $userId,
            idempotencyKey: 'central-chat-'.Str::uuid()->toString(),
            context: $knowledge['context'],
            ringkasanKonteks: $knowledgeSummary,
        ));
        $reply = $conversation->messages()->create([
            'sender' => CentralChatMessage::SENDER_AI,
            'body_redacted' => $this->redactor->redactPaksa($result->text)->text,
            'meta' => [
                'provider' => $result->provider,
                'model' => $result->model,
                'degraded' => $result->degraded,
                'ditolak_policy' => $result->ditolakPolicy,
                'official_knowledge_source_ids' => $knowledge['source_ids'],
                'official_knowledge_source_versions' => $knowledge['source_versions'],
                'official_knowledge_citations' => $knowledge['citations'],
            ],
        ]);

        return ['conversation' => $conversation->fresh(), 'guest' => $guest, 'reply' => $reply];
    }

    public function requestHuman(CentralChatConversation $conversation, ?int $userId = null): CentralChatConversation
    {
        $this->refreshHandoffTimeout($conversation);

        if ($conversation->status !== CentralChatConversation::STATUS_HANDOFF) {
            $conversation->forceFill([
                'status' => CentralChatConversation::STATUS_HANDOFF,
                'handoff_at' => now(),
                'meta' => $this->followUpMeta($conversation, false),
                'last_activity_at' => now(),
            ])->save();
            $conversation->messages()->create([
                'sender' => CentralChatMessage::SENDER_SYSTEM,
                'body_redacted' => 'Permintaan Anda sudah masuk antrean Customer Service pusat.',
                'read_at' => now(),
                'meta' => ['kind' => 'handoff_requested', 'user_id' => $userId],
            ]);
        }

        return $conversation->fresh();
    }

    public function link(CentralChatConversation $conversation, User $user): CentralChatConversation
    {
        if ($conversation->user_id === null) {
            $conversation->forceFill(['user_id' => $user->getAuthIdentifier()])->save();
        }

        return $conversation->fresh();
    }

    public function claim(CentralChatConversation $conversation, User $agent): CentralChatConversation
    {
        $this->refreshHandoffTimeout($conversation);

        if ($conversation->status === CentralChatConversation::STATUS_CLOSED) {
            throw new LogicException('Percakapan yang sudah ditutup tidak dapat diambil alih.');
        }

        if ($conversation->assigned_to_user_id !== null
            && (int) $conversation->assigned_to_user_id !== (int) $agent->getAuthIdentifier()) {
            throw new AuthorizationException('Percakapan sudah ditugaskan kepada petugas lain.');
        }

        $conversation->forceFill([
            'status' => CentralChatConversation::STATUS_HANDOFF,
            'handoff_at' => $conversation->handoff_at ?? now(),
            'assigned_to_user_id' => $agent->getAuthIdentifier(),
            'meta' => $this->followUpMeta($conversation, false),
            'last_activity_at' => now(),
        ])->save();
        $this->markGuestMessagesRead($conversation);

        return $conversation->fresh();
    }

    public function agentReply(CentralChatConversation $conversation, string $text, User $agent): CentralChatMessage
    {
        $this->refreshHandoffTimeout($conversation);
        $text = trim($text);

        if ($text === '') {
            throw new LogicException('Balasan petugas tidak boleh kosong.');
        }

        if ($conversation->status !== CentralChatConversation::STATUS_HANDOFF
            && ! $conversation->hasPendingFollowUp()) {
            throw new LogicException('Balasan petugas hanya tersedia saat percakapan berada dalam antrean.');
        }

        if ($conversation->assigned_to_user_id !== null
            && (int) $conversation->assigned_to_user_id !== (int) $agent->getAuthIdentifier()) {
            throw new AuthorizationException('Percakapan sudah ditugaskan kepada petugas lain.');
        }

        if ($conversation->assigned_to_user_id === null) {
            $this->claim($conversation, $agent);
            $conversation = $conversation->fresh();
        }

        $message = $conversation->messages()->create([
            'sender' => CentralChatMessage::SENDER_AGENT,
            'body_redacted' => $this->redactor->redactPaksa($text)->text,
            'meta' => ['user_id' => $agent->getAuthIdentifier()],
        ]);
        $conversation->forceFill(['last_activity_at' => now()])->save();
        $this->markGuestMessagesRead($conversation);

        return $message;
    }

    public function returnToAi(CentralChatConversation $conversation, User $agent): CentralChatConversation
    {
        $this->refreshHandoffTimeout($conversation);

        if ($conversation->status !== CentralChatConversation::STATUS_HANDOFF) {
            throw new LogicException('Percakapan tidak sedang dilayani petugas.');
        }

        if ($conversation->assigned_to_user_id === null
            || (int) $conversation->assigned_to_user_id !== (int) $agent->getAuthIdentifier()) {
            throw new AuthorizationException('Hanya petugas yang mengambil alih yang dapat mengembalikan percakapan ke AI.');
        }

        $conversation->forceFill([
            'status' => CentralChatConversation::STATUS_AI,
            'handoff_at' => null,
            'assigned_to_user_id' => null,
            'meta' => $this->followUpMeta($conversation, false),
            'last_activity_at' => now(),
        ])->save();
        $conversation->messages()->create([
            'sender' => CentralChatMessage::SENDER_SYSTEM,
            'body_redacted' => 'Percakapan dikembalikan ke Live Chat AI.',
            'meta' => ['kind' => 'returned_to_ai', 'user_id' => $agent->getAuthIdentifier()],
        ]);

        return $conversation->fresh();
    }

    public function close(CentralChatConversation $conversation): CentralChatConversation
    {
        $conversation->forceFill([
            'status' => CentralChatConversation::STATUS_CLOSED,
            'handoff_at' => null,
            'meta' => $this->followUpMeta($conversation, false),
            'last_activity_at' => now(),
        ])->save();

        return $conversation->fresh();
    }

    public function reopen(CentralChatConversation $conversation): CentralChatConversation
    {
        $conversation->forceFill([
            'status' => CentralChatConversation::STATUS_HANDOFF,
            'handoff_at' => now(),
            'assigned_to_user_id' => null,
            'meta' => $this->followUpMeta($conversation, false),
            'last_activity_at' => now(),
        ])->save();
        $conversation->messages()->create([
            'sender' => CentralChatMessage::SENDER_SYSTEM,
            'body_redacted' => 'Percakapan dibuka kembali dan menunggu petugas Customer Service pusat.',
            'meta' => ['kind' => 'reopened'],
        ]);

        return $conversation->fresh();
    }

    public function markGuestMessagesRead(CentralChatConversation $conversation): int
    {
        return $conversation->messages()
            ->where('sender', CentralChatMessage::SENDER_GUEST)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function unreadCount(CentralChatConversation $conversation): int
    {
        return (int) $conversation->messages()
            ->whereIn('sender', [
                CentralChatMessage::SENDER_AI,
                CentralChatMessage::SENDER_AGENT,
                CentralChatMessage::SENDER_SYSTEM,
            ])
            ->whereNull('read_at')
            ->count();
    }

    public function messagesForGuest(CentralChatConversation $conversation): array
    {
        $this->refreshHandoffTimeout($conversation);
        $messages = $conversation->messages()->oldest('id')->get();
        $conversation->messages()
            ->whereIn('sender', [CentralChatMessage::SENDER_AI, CentralChatMessage::SENDER_AGENT, CentralChatMessage::SENDER_SYSTEM])
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return $messages->map(fn (CentralChatMessage $message): array => [
            'id' => $message->getKey(),
            'sender' => $message->sender,
            'text' => $message->body_redacted,
            'created_at' => $message->created_at?->toIso8601String(),
            'citations' => $this->publicCitations($message),
        ])->all();
    }

    /** @return list<array{title:string,version:int}> */
    public function publicCitations(CentralChatMessage $message): array
    {
        if ($message->sender !== CentralChatMessage::SENDER_AI) {
            return [];
        }

        return collect(data_get($message->meta, 'official_knowledge_citations', []))
            ->filter(static fn (mixed $citation): bool => is_array($citation)
                && filled($citation['title'] ?? null)
                && is_numeric($citation['version'] ?? null))
            ->map(static fn (array $citation): array => [
                'title' => trim((string) $citation['title']),
                'version' => (int) $citation['version'],
            ])
            ->values()
            ->all();
    }

    public function refreshHandoffTimeout(CentralChatConversation $conversation): void
    {
        $timeout = max(1, (int) config('ai.central_chat.handoff_timeout_minutes', 60));

        if ($conversation->status !== CentralChatConversation::STATUS_HANDOFF
            || $conversation->handoff_at === null
            || $conversation->assigned_to_user_id !== null
            || $conversation->handoff_at->isFuture()
            || $conversation->handoff_at->greaterThan(now()->subMinutes($timeout))) {
            return;
        }

        $conversation->forceFill([
            'status' => CentralChatConversation::STATUS_AI,
            'meta' => $this->followUpMeta($conversation, true),
            'last_activity_at' => now(),
        ])->save();
        $conversation->messages()->create([
            'sender' => CentralChatMessage::SENDER_SYSTEM,
            'body_redacted' => 'Belum ada petugas yang mengambil alih. Live Chat AI diaktifkan kembali.',
            'meta' => ['kind' => 'handoff_timeout'],
        ]);
    }

    public function refreshExpiredHandoffs(): int
    {
        $cutoff = now()->subMinutes(max(1, (int) config('ai.central_chat.handoff_timeout_minutes', 60)));
        $conversations = CentralChatConversation::query()
            ->where('status', CentralChatConversation::STATUS_HANDOFF)
            ->whereNull('assigned_to_user_id')
            ->whereNotNull('handoff_at')
            ->where('handoff_at', '<=', $cutoff)
            ->get();

        foreach ($conversations as $conversation) {
            $this->refreshHandoffTimeout($conversation);
        }

        return $conversations->count();
    }

    /** @return array<string, mixed> */
    private function followUpMeta(CentralChatConversation $conversation, bool $pending): array
    {
        $meta = is_array($conversation->meta) ? $conversation->meta : [];

        if ($pending) {
            $meta['follow_up_pending'] = true;
            $meta['follow_up_at'] = now()->toIso8601String();
        } else {
            unset($meta['follow_up_pending'], $meta['follow_up_at']);
        }

        return $meta;
    }
}
