<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformSupportReply;
use App\Models\PlatformSupportTicket;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PlatformSupportAccessService;
use App\Support\PlatformNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformSupportController extends Controller
{
    public function index(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        $user = $this->guard($request);
        $page = base_path('frontend/central/out/platform/support-desk/index.html');
        if (is_file($page)) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }
        abort(404, 'Next support desk export is missing.');
        $status = $request->string('status')->toString();
        $status = in_array($status, ['open', 'waiting', 'closed'], true) ? $status : 'all';
        $search = mb_substr(trim($request->string('q')->toString()), 0, 120);
        $selectedId = $request->integer('ticket') ?: null;

        $metadataColumns = ['id', 'ticket_number', 'tenant_id', 'assigned_to_user_id', 'category', 'impact', 'priority', 'status', 'status_updated_at', 'last_reply_at', 'created_at', 'updated_at'];
        $base = PlatformSupportTicket::query()->select($metadataColumns);
        $tickets = (clone $base)
            ->with(['tenant', 'assignedTo'])
            ->withCount('replies')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(function ($nested) use ($search): void {
                $nested->where('ticket_number', 'like', '%'.$search.'%')
                    ->orWhereHas('tenant', fn ($tenant) => $tenant->where('name', 'like', '%'.$search.'%'));
            }))
            ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'waiting' THEN 1 ELSE 2 END")
            ->orderByDesc('last_reply_at')
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        app(AuditLogger::class)->log('support.ticket.queue.viewed', $user, null, [
            'result_count' => $tickets->count(),
            'ticket_ids' => $tickets->modelKeys(),
            'tenant_ids' => $tickets->pluck('tenant_id')->filter()->unique()->values()->all(),
            'access_channel' => 'platform_support_tickets',
        ]);

        $selected = $selectedId !== null
            ? PlatformSupportTicket::query()->select($metadataColumns)->with(['tenant', 'assignedTo'])->withCount('replies')->find($selectedId)
            : $tickets->first();
        $access = app(PlatformSupportAccessService::class);
        $sessionId = $request->session()->getId();
        $activeGrant = $access->activeFor($user, $sessionId);
        $canReadContent = $selected instanceof PlatformSupportTicket
            && $activeGrant?->scope === PlatformSupportAccessService::SCOPE_TICKET_CONTENT_READ_ONLY
            && (int) $activeGrant->ticket_id === (int) $selected->getKey()
            && (string) $activeGrant->tenant_id === (string) $selected->tenant_id
            && (int) $selected->assigned_to_user_id === (int) $user->getKey();

        if ($canReadContent) {
            $activeGrant = $access->authorizeTicketContent($user, $selected, $sessionId);
            $selected = PlatformSupportTicket::query()
                ->with(['tenant', 'assignedTo', 'attachments', 'statusChanges' => fn ($query) => $query->orderByDesc('id'), 'replies' => fn ($query) => $query->orderBy('created_at')])
                ->find($selected->getKey());
            if ($selected instanceof PlatformSupportTicket) {
                $activeGrant = $access->authorizeTicketContent($user, $selected, $sessionId);
                $access->recordTicketContentView($user, $activeGrant);
            } else {
                $canReadContent = false;
            }
        }
        if ($selected) {
            if ($canReadContent) {
                app(AuditLogger::class)->log('support.ticket.content.viewed', $user, $selected, [
                    'tenant_id' => $selected->tenant_id !== null ? (string) $selected->tenant_id : null,
                    'ticket_id' => (int) $selected->getKey(),
                    'access_channel' => 'platform_support_tickets',
                ]);
            }
        }

        return Inertia::render('Platform/SupportTickets', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('tickets'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'filters' => ['status' => $status, 'q' => $search, 'ticket' => $selected?->getKey()],
            'summary' => [
                'all' => (clone $base)->count(),
                'open' => (clone $base)->where('status', 'open')->count(),
                'waiting' => (clone $base)->where('status', 'waiting')->count(),
                'closed' => (clone $base)->where('status', 'closed')->count(),
            ],
            'tickets' => $tickets->map(fn (PlatformSupportTicket $ticket): array => $this->mapTicket($ticket))->values(),
            'selected' => $selected ? $this->mapTicket($selected, $canReadContent, $user, $activeGrant) : null,
            'staff' => $this->staff()->map(fn (User $staff): array => ['id' => $staff->getKey(), 'name' => $staff->name])->values(),
            'actions' => [
                'index' => url('/platform/support-desk'),
                'update_base' => url('/platform/support-desk'),
                'reply_base' => url('/platform/support-desk'),
                'content_access_base' => url('/platform/support-desk'),
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $user = $this->guard($request); $base = PlatformSupportTicket::query();
        $rows = (clone $base)->with(['tenant','assignedTo'])->withCount('replies')->orderByDesc('last_reply_at')->limit(100)->get()->map(fn (PlatformSupportTicket $ticket): array => $this->mapTicket($ticket))->values();
        return response()->json([
            'ok' => true,
            'data' => [
                'tickets' => $rows,
                'summary' => [
                    'all' => $base->count(),
                    'open' => (clone $base)->where('status', 'open')->count(),
                    'waiting' => (clone $base)->where('status', 'waiting')->count(),
                    'closed' => (clone $base)->where('status', 'closed')->count(),
                ],
                'staff' => $this->staff()->map(fn (User $staff): array => [
                    'id' => $staff->getKey(),
                    'name' => $staff->name,
                ])->values(),
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function startContentAccess(Request $request, PlatformSupportTicket $ticket, PlatformSupportAccessService $access): RedirectResponse
    {
        $user = $this->guard($request);
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:20', 'max:500'],
        ]);
        $reason = trim((string) $data['reason']);
        if (mb_strlen($reason) < 20) {
            throw ValidationException::withMessages(['reason' => 'Tuliskan alasan teknis yang menjelaskan kebutuhan membuka isi tiket.']);
        }

        $ticket->refresh();
        abort_unless((int) $ticket->assigned_to_user_id === (int) $user->getKey(), 403);
        $tenant = $ticket->tenant;
        abort_unless($tenant !== null, 404);

        $access->start(
            $user,
            $tenant,
            (int) $ticket->getKey(),
            $reason,
            $request->session()->getId(),
            PlatformSupportAccessService::SCOPE_TICKET_CONTENT_READ_ONLY,
        );

        return redirect()->to(url('/platform/support-desk?ticket='.$ticket->getKey()))
            ->with('success', 'Akses baca isi tiket aktif selama maksimal 30 menit.');
    }

    public function update(Request $request, PlatformSupportTicket $ticket): RedirectResponse
    {
        $user = $this->guard($request);
        $data = $request->validate([
            'category' => ['required', 'in:akun,website,modul,teknis,lainnya'],
            'status' => ['required', 'in:open,waiting,closed'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'assigned_to_user_id' => ['nullable', 'integer'],
        ]);
        $requestedAssigneeId = $data['assigned_to_user_id'] ?? null;
        $assigneeId = $requestedAssigneeId !== null && $requestedAssigneeId !== '' ? (int) $requestedAssigneeId : null;
        if ($assigneeId !== null && ! $this->staff()->contains('id', $assigneeId)) {
            throw ValidationException::withMessages(['assigned_to_user_id' => 'Penanggung jawab harus merupakan superadmin platform.']);
        }
        $before = [
            'assigned_to_user_id' => $ticket->assigned_to_user_id,
            'category' => (string) $ticket->category,
            'priority' => (string) $ticket->priority,
            'status' => (string) $ticket->status,
        ];
        $changes = [
            'assigned_to_user_id' => $assigneeId,
            'category' => $data['category'],
            'priority' => $data['priority'],
        ];
        if ($ticket->status !== $data['status']) {
            $changes['status'] = $data['status'];
            $changes['status_updated_by'] = $user->getKey();
            $changes['status_updated_at'] = now();
        }

        $central = (string) config('tenancy.database.central_connection', config('database.default'));
        DB::connection($central)->transaction(function () use ($ticket, $changes, $before, $user): void {
            $ticket->forceFill($changes)->save();
            $auditedChanges = [];
            foreach ($before as $field => $previous) {
                $next = $ticket->getAttribute($field);
                if ((string) ($previous ?? '') !== (string) ($next ?? '')) {
                    $auditedChanges[$field] = ['before' => $previous, 'after' => $next];
                }
            }

            if ($auditedChanges !== []) {
                app(AuditLogger::class)->log('support.ticket.updated', $user, $ticket, [
                    'tenant_id' => $ticket->tenant_id !== null ? (string) $ticket->tenant_id : null,
                    'ticket_id' => (int) $ticket->getKey(),
                    'changes' => $auditedChanges,
                    'access_channel' => 'platform_support_tickets',
                ]);
            }
        });

        return $this->back($ticket, 'Kasus diperbarui.');
    }

    public function reply(Request $request, PlatformSupportTicket $ticket): RedirectResponse
    {
        $user = $this->guard($request);
        $ticket->refresh();
        $grant = app(PlatformSupportAccessService::class)->authorizeTicketContent($user, $ticket, $request->session()->getId());
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:10000'],
            'internal_note' => ['boolean'],
        ]);
        $internal = (bool) ($data['internal_note'] ?? false);
        $central = (string) config('tenancy.database.central_connection', config('database.default'));
        DB::connection($central)->transaction(function () use ($ticket, $user, $data, $internal, $grant, $request): void {
            $currentTicket = PlatformSupportTicket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();
            $grant = app(PlatformSupportAccessService::class)->authorizeTicketContent($user, $currentTicket, $request->session()->getId());
            $reply = PlatformSupportReply::query()->create([
                'platform_support_ticket_id' => $currentTicket->getKey(),
                'author_user_id' => $user->getKey(),
                'author_name' => $user->name,
                'is_internal' => $internal,
                'body' => trim($data['body']),
            ]);
            $changes = ['last_reply_at' => now()];
            if (! $internal && $currentTicket->status !== 'waiting') {
                $changes['status'] = 'waiting';
                $changes['status_updated_by'] = $user->getKey();
                $changes['status_updated_at'] = now();
            }
            $currentTicket->forceFill($changes)->save();

            app(AuditLogger::class)->log('support.ticket.reply.created', $user, $currentTicket, [
                'tenant_id' => $currentTicket->tenant_id !== null ? (string) $currentTicket->tenant_id : null,
                'ticket_id' => (int) $currentTicket->getKey(),
                'reply_id' => (int) $reply->getKey(),
                'is_internal' => $internal,
                'access_channel' => 'platform_support_tickets',
            ]);
            app(AuditLogger::class)->log('support_access.ticket_content_used', $user, $grant, [
                'grant_id' => $grant->getKey(),
                'tenant_id' => (string) $currentTicket->tenant_id,
                'ticket_id' => (int) $currentTicket->getKey(),
                'action' => 'reply_created',
                'is_internal' => $internal,
                'scope' => PlatformSupportAccessService::SCOPE_TICKET_CONTENT_READ_ONLY,
            ]);
        });

        return $this->back($ticket, $internal ? 'Catatan internal tersimpan.' : 'Balasan dikirim; status menunggu jawaban tenant.');
    }

    private function guard(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isPlatformSuperAdmin(), 403);

        return $user;
    }

    private function back(PlatformSupportTicket $ticket, string $message): RedirectResponse
    {
        return redirect()->to(url('/platform/support-desk?ticket='.$ticket->getKey()))->with('success', $message);
    }

    private function staff()
    {
        return User::withoutGlobalScopes()
            ->whereNull('tenant_id')
            ->whereHas('roles', fn ($query) => $query->where('name', 'super_admin')->where('guard_name', 'web'))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    /** @return array<string, mixed> */
    private function mapTicket(
        PlatformSupportTicket $ticket,
        bool $contentAccess = false,
        ?User $viewer = null,
        ?\App\Models\PlatformSupportAccessGrant $activeGrant = null,
    ): array
    {
        $data = [
            'id' => $ticket->getKey(),
            'ticket_number' => $ticket->ticket_number,
            'tenant' => $ticket->tenant?->name ?? ($ticket->tenant_id ?: 'Pusat / Live Chat Tamu'),
            'impact' => $ticket->impact,
            'impact_label' => str_replace('_', ' ', ucfirst((string) $ticket->impact)),
            'category' => $ticket->category,
            'priority' => $ticket->priority,
            'status' => $ticket->status,
            'status_label' => match ($ticket->status) {
                'waiting' => 'Menunggu', 'closed' => 'Selesai', default => 'Terbuka'
            },
            'assigned_to' => $ticket->assignedTo?->name,
            'assigned_to_user_id' => $ticket->assigned_to_user_id,
            'reply_count' => (int) ($ticket->replies_count ?? $ticket->replies?->count() ?? 0),
            'last_activity_at' => ($ticket->last_reply_at ?? $ticket->created_at)?->toIso8601String(),
            'select_url' => url('/platform/support-desk?ticket='.$ticket->getKey()),
        ];

        $tenant = $ticket->tenant;
        $access = app(PlatformSupportAccessService::class);
        $data['content_access'] = $contentAccess;
        $data['content_access_unavailable'] = $ticket->tenant_id === null || $tenant === null;
        $data['content_access_requires_approval'] = $ticket->tenant_id !== null
            && $tenant !== null
            && ! $access->canReadTicketContentForTenant($tenant);
        $data['can_request_content_access'] = $viewer instanceof User
            && $ticket->tenant_id !== null
            && $access->canReadTicketContentForTenant($tenant)
            && (int) $ticket->assigned_to_user_id === (int) $viewer->getKey()
            && ($activeGrant === null || (int) $activeGrant->ticket_id === (int) $ticket->getKey());
        $data['active_grant_for_other_scope'] = $activeGrant !== null && ! $contentAccess;

        if ($contentAccess) {
            $data['subject'] = $ticket->subject;
            $data['description'] = $ticket->description;
            $data['created_at'] = $ticket->created_at?->toIso8601String();
            $data['replies'] = $ticket->replies->map(fn (PlatformSupportReply $reply): array => [
                'id' => $reply->getKey(), 'author_name' => $reply->author_name, 'body' => $reply->body,
                'is_internal' => (bool) $reply->is_internal, 'created_at' => $reply->created_at?->toIso8601String(),
            ])->values();
            $data['status_changes'] = $ticket->statusChanges->map(fn ($change): array => [
                'id' => $change->getKey(),
                'event_type' => $change->event_type,
                'event_type_label' => match ($change->event_type) {
                    'baseline' => 'Status tercatat',
                    'created' => 'Tiket dibuat',
                    default => 'Status berubah',
                },
                'from_status_label' => $change->from_status ? $this->statusLabel($change->from_status) : null,
                'to_status_label' => $this->statusLabel($change->to_status),
                'actor_name' => $change->actor_name,
                'created_at' => $change->created_at?->toIso8601String(),
            ])->values();
            $data['attachments'] = $ticket->attachments->map(fn ($attachment): array => [
                'id' => $attachment->getKey(), 'name' => $attachment->original_name, 'size' => $attachment->size,
                'url' => url('/support/attachments/'.$attachment->getKey()),
            ])->values();
        }

        return $data;
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'waiting' => 'Menunggu',
            'closed' => 'Selesai',
            default => 'Terbuka',
        };
    }
}
