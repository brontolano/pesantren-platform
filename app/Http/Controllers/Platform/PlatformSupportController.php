<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformSupportReply;
use App\Models\PlatformSupportTicket;
use App\Models\User;
use App\Support\PlatformNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformSupportController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->guard($request);
        $status = $request->string('status')->toString();
        $status = in_array($status, ['open', 'waiting', 'closed'], true) ? $status : 'all';
        $search = mb_substr(trim($request->string('q')->toString()), 0, 120);
        $selectedId = $request->integer('ticket') ?: null;

        $base = PlatformSupportTicket::query();
        $tickets = (clone $base)
            ->with(['tenant', 'assignedTo'])
            ->withCount('replies')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(function ($nested) use ($search): void {
                $nested->where('ticket_number', 'like', '%'.$search.'%')
                    ->orWhere('subject', 'like', '%'.$search.'%')
                    ->orWhereHas('tenant', fn ($tenant) => $tenant->where('name', 'like', '%'.$search.'%'));
            }))
            ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'waiting' THEN 1 ELSE 2 END")
            ->orderByDesc('last_reply_at')
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        $selected = $selectedId !== null
            ? PlatformSupportTicket::query()->with(['tenant', 'assignedTo', 'attachments', 'statusChanges' => fn ($query) => $query->orderByDesc('id'), 'replies' => fn ($query) => $query->orderBy('created_at')])->find($selectedId)
            : $tickets->first();
        if ($selected) {
            $selected->loadMissing(['tenant', 'assignedTo', 'attachments', 'statusChanges' => fn ($query) => $query->orderByDesc('id'), 'replies' => fn ($query) => $query->orderBy('created_at')]);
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
            'selected' => $selected ? $this->mapTicket($selected, true) : null,
            'staff' => $this->staff()->map(fn (User $staff): array => ['id' => $staff->getKey(), 'name' => $staff->name])->values(),
            'actions' => [
                'index' => url('/platform/support-desk'),
                'update_base' => url('/platform/support-desk'),
                'reply_base' => url('/platform/support-desk'),
            ],
        ]);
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
        $ticket->forceFill($changes)->save();

        return $this->back($ticket, 'Kasus diperbarui.');
    }

    public function reply(Request $request, PlatformSupportTicket $ticket): RedirectResponse
    {
        $user = $this->guard($request);
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:10000'],
            'internal_note' => ['boolean'],
        ]);
        $internal = (bool) ($data['internal_note'] ?? false);
        PlatformSupportReply::query()->create([
            'platform_support_ticket_id' => $ticket->getKey(),
            'author_user_id' => $user->getKey(),
            'author_name' => $user->name,
            'is_internal' => $internal,
            'body' => trim($data['body']),
        ]);
        $changes = ['last_reply_at' => now()];
        if (! $internal && $ticket->status !== 'waiting') {
            $changes['status'] = 'waiting';
            $changes['status_updated_by'] = $user->getKey();
            $changes['status_updated_at'] = now();
        }
        $ticket->forceFill($changes)->save();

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
    private function mapTicket(PlatformSupportTicket $ticket, bool $detail = false): array
    {
        $data = [
            'id' => $ticket->getKey(),
            'ticket_number' => $ticket->ticket_number,
            'tenant' => $ticket->tenant?->name ?? ($ticket->tenant_id ?: 'Pusat / Live Chat Tamu'),
            'subject' => $ticket->subject,
            'impact' => $ticket->impact,
            'impact_label' => str_replace('_', ' ', ucfirst((string) $ticket->impact)),
            'category' => $ticket->category,
            'priority' => $ticket->priority,
            'status' => $ticket->status,
            'status_label' => match ($ticket->status) {
                'waiting' => 'Menunggu', 'closed' => 'Selesai', default => 'Terbuka'
            },
            'assigned_to' => $ticket->assignedTo?->name,
            'reply_count' => (int) ($ticket->replies_count ?? $ticket->replies?->count() ?? 0),
            'last_activity_at' => ($ticket->last_reply_at ?? $ticket->created_at)?->toIso8601String(),
            'select_url' => url('/platform/support-desk?ticket='.$ticket->getKey()),
        ];

        if ($detail) {
            $data['assigned_to_user_id'] = $ticket->assigned_to_user_id;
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
