<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\CentralChatAccess;
use App\Support\PlatformNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Modules\AI\Models\CentralChatConversation;
use Modules\AI\Models\CentralChatMessage;
use Modules\AI\Services\CentralChatService;

final class PlatformChatController extends Controller
{
    public function index(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        $user = $this->guard($request);
        $page = base_path('frontend/central/out/platform/chat/index.html');
        if (is_file($page) && ! $request->header('X-Inertia')) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }
        $status = $request->string('status')->toString();
        $status = in_array($status, ['queue', 'ai', 'closed'], true) ? $status : 'all';
        $search = mb_substr(trim($request->string('q')->toString()), 0, 120);
        $selectedId = $request->integer('conversation') ?: null;

        $base = CentralChatConversation::query();
        $conversations = (clone $base)
            ->with(['user', 'assignedTo'])
            ->withCount([
                'messages as unread_guest_messages_count' => fn ($query) => $query
                    ->where('sender', CentralChatMessage::SENDER_GUEST)
                    ->whereNull('read_at'),
            ])
            ->when($status === 'queue', fn ($query) => $query->where(function ($nested): void {
                $nested->where('status', CentralChatConversation::STATUS_HANDOFF)
                    ->orWhereRaw("meta->>'follow_up_pending' = 'true'");
            }))
            ->when($status === 'ai', fn ($query) => $query->where('status', CentralChatConversation::STATUS_AI)
                ->whereRaw("coalesce(meta->>'follow_up_pending', 'false') <> 'true'"))
            ->when($status === 'closed', fn ($query) => $query->where('status', CentralChatConversation::STATUS_CLOSED))
            ->when($search !== '', fn ($query) => $query->where(function ($nested) use ($search): void {
                $nested->where('id', is_numeric($search) ? (int) $search : 0)
                    ->orWhereHas('user', fn ($userQuery) => $userQuery
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%'));
            }))
            ->orderByRaw("CASE WHEN status = ? OR meta->>'follow_up_pending' = 'true' THEN 0 ELSE 1 END", [CentralChatConversation::STATUS_HANDOFF])
            ->orderByRaw("CASE WHEN status = ? OR meta->>'follow_up_pending' = 'true' THEN handoff_at END ASC NULLS LAST", [CentralChatConversation::STATUS_HANDOFF])
            ->orderByDesc('last_activity_at')
            ->limit(100)
            ->get();

        $selected = $selectedId !== null
            ? CentralChatConversation::query()->with(['user', 'assignedTo'])->find($selectedId)
            : $conversations->first();
        if ($selected) {
            $selected->load(['user', 'assignedTo', 'messages' => fn ($query) => $query->orderBy('created_at')]);
        }

        return Inertia::render('Platform/CustomerService', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('chat'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'filters' => ['status' => $status, 'q' => $search, 'conversation' => $selected?->getKey()],
            'summary' => [
                'all' => (clone $base)->count(),
                'queue' => (clone $base)->where(function ($query): void {
                    $query->where('status', CentralChatConversation::STATUS_HANDOFF)
                        ->orWhereRaw("meta->>'follow_up_pending' = 'true'");
                })->count(),
                'ai' => (clone $base)->where('status', CentralChatConversation::STATUS_AI)
                    ->whereRaw("coalesce(meta->>'follow_up_pending', 'false') <> 'true'")->count(),
                'closed' => (clone $base)->where('status', CentralChatConversation::STATUS_CLOSED)->count(),
            ],
            'conversations' => $conversations->map(fn (CentralChatConversation $conversation): array => $this->mapConversation($conversation))->values(),
            'selected' => $selected ? $this->mapConversation($selected, true) : null,
            'actions' => [
                'index' => url('/platform/central-chat-conversations'),
                'base' => url('/platform/central-chat-conversations'),
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $user=$this->guard($request); $base=CentralChatConversation::query(); $rows=(clone $base)->with(['user','assignedTo'])->withCount(['messages as unread_guest_messages_count'=>fn($q)=>$q->where('sender',CentralChatMessage::SENDER_GUEST)->whereNull('read_at')])->latest('last_activity_at')->limit(100)->get()->map(fn(CentralChatConversation $c):array=>$this->mapConversation($c))->values();
        return response()->json(['ok'=>true,'data'=>['rows'=>$rows,'summary'=>['all'=>$base->count(),'queue'=>(clone $base)->where('status',CentralChatConversation::STATUS_HANDOFF)->count(),'ai'=>(clone $base)->where('status',CentralChatConversation::STATUS_AI)->count(),'closed'=>(clone $base)->where('status',CentralChatConversation::STATUS_CLOSED)->count()]]])->header('Cache-Control','private,no-store');
    }

    public function claim(Request $request, CentralChatConversation $conversation): RedirectResponse
    {
        $user = $this->guard($request);
        DB::connection($this->centralConnection())->transaction(function () use ($conversation, $user): void {
            $current = $this->lockConversation($conversation);
            app(CentralChatService::class)->claim($current, $user);
            $this->auditChatAction('platform.chat.claimed', $user, $current);
        });

        return $this->back($conversation, 'Percakapan diambil alih.');
    }

    public function reply(Request $request, CentralChatConversation $conversation): RedirectResponse
    {
        $user = $this->guard($request);
        $data = $request->validate(['body' => ['required', 'string', 'min:1', 'max:4000']]);
        DB::connection($this->centralConnection())->transaction(function () use ($conversation, $user, $data): void {
            $current = $this->lockConversation($conversation);
            $message = app(CentralChatService::class)->agentReply($current, trim((string) $data['body']), $user);
            $this->auditChatAction('platform.chat.replied', $user, $current, [
                'message_id' => $message->getKey(),
            ]);
        });

        return $this->back($conversation, 'Balasan petugas tersimpan.');
    }

    public function returnToAi(Request $request, CentralChatConversation $conversation): RedirectResponse
    {
        $user = $this->guard($request);
        DB::connection($this->centralConnection())->transaction(function () use ($conversation, $user): void {
            $current = $this->lockConversation($conversation);
            app(CentralChatService::class)->returnToAi($current, $user);
            $this->auditChatAction('platform.chat.returned_to_ai', $user, $current);
        });

        return $this->back($conversation, 'Percakapan dikembalikan ke AI.');
    }

    public function markRead(Request $request, CentralChatConversation $conversation): RedirectResponse
    {
        $user = $this->guard($request);
        DB::connection($this->centralConnection())->transaction(function () use ($conversation, $user): void {
            $current = $this->lockConversation($conversation);
            $readCount = app(CentralChatService::class)->markGuestMessagesRead($current);
            $this->auditChatAction('platform.chat.marked_read', $user, $current, [
                'messages_marked_read' => $readCount,
            ]);
        });

        return $this->back($conversation, 'Pesan ditandai sudah dibaca.');
    }

    public function close(Request $request, CentralChatConversation $conversation): RedirectResponse
    {
        $user = $this->guard($request);
        DB::connection($this->centralConnection())->transaction(function () use ($conversation, $user): void {
            $current = $this->lockConversation($conversation);
            app(CentralChatService::class)->close($current);
            $this->auditChatAction('platform.chat.closed', $user, $current);
        });

        return $this->back($conversation, 'Percakapan ditutup.');
    }

    public function reopen(Request $request, CentralChatConversation $conversation): RedirectResponse
    {
        $user = $this->guard($request);
        DB::connection($this->centralConnection())->transaction(function () use ($conversation, $user): void {
            $current = $this->lockConversation($conversation);
            app(CentralChatService::class)->reopen($current);
            $this->auditChatAction('platform.chat.reopened', $user, $current);
        });

        return $this->back($conversation, 'Percakapan masuk antrean kembali.');
    }

    private function guard(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && CentralChatAccess::can($user), 403);

        return $user;
    }

    private function lockConversation(CentralChatConversation $conversation): CentralChatConversation
    {
        return CentralChatConversation::query()
            ->whereKey($conversation->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    /** @param array<string, int> $metadata */
    private function auditChatAction(string $action, User $user, CentralChatConversation $conversation, array $metadata = []): void
    {
        app(AuditLogger::class)->log($action, $user, $conversation, [
            'conversation_id' => (int) $conversation->getKey(),
            ...$metadata,
        ]);
    }

    private function centralConnection(): string
    {
        return (string) config('tenancy.database.central_connection', config('database.default'));
    }

    private function back(CentralChatConversation $conversation, string $message): RedirectResponse
    {
        return redirect()->to(url('/platform/central-chat-conversations?conversation='.$conversation->getKey()))
            ->with('success', $message);
    }

    /** @return array<string, mixed> */
    private function mapConversation(CentralChatConversation $conversation, bool $detail = false): array
    {
        $pending = $conversation->hasPendingFollowUp();
        $data = [
            'id' => $conversation->getKey(),
            'guest_name' => $conversation->user?->name,
            'guest_email' => $conversation->user?->email,
            'guest_label' => $conversation->user?->name ?: 'Tamu website',
            'status' => $conversation->status,
            'status_label' => $pending ? 'AI aktif · tindak lanjut' : match ($conversation->status) {
                CentralChatConversation::STATUS_AI => 'AI aktif',
                CentralChatConversation::STATUS_HANDOFF => 'Menunggu petugas',
                CentralChatConversation::STATUS_CLOSED => 'Ditutup',
                default => (string) $conversation->status,
            },
            'is_pending_follow_up' => $pending,
            'assigned_to_id' => $conversation->assigned_to_user_id,
            'assigned_to' => $conversation->assignedTo?->name,
            'unread_count' => (int) ($conversation->unread_guest_messages_count ?? $conversation->messages()->where('sender', CentralChatMessage::SENDER_GUEST)->whereNull('read_at')->count()),
            'handoff_at' => $conversation->handoff_at?->toIso8601String(),
            'last_activity_at' => $conversation->last_activity_at?->toIso8601String(),
            'created_at' => $conversation->created_at?->toIso8601String(),
        ];

        if ($detail) {
            $data['messages'] = $conversation->messages->map(fn (CentralChatMessage $message): array => [
                'id' => $message->getKey(),
                'sender' => $message->sender,
                'sender_label' => match ($message->sender) {
                    CentralChatMessage::SENDER_GUEST => $conversation->user?->name ?: 'Tamu',
                    CentralChatMessage::SENDER_AI => 'Live Chat AI',
                    CentralChatMessage::SENDER_AGENT => 'Petugas Customer Service',
                    default => 'Sistem',
                },
                'body' => $message->body_redacted,
                'created_at' => $message->created_at?->toIso8601String(),
            ])->values();
        }

        return $data;
    }
}
