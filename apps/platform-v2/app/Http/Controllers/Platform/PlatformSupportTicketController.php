<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformOperator;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Services\Support\SupportTicketService;
use App\Support\PlatformAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PlatformSupportTicketController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:160'],
            'status' => ['nullable', 'in:active,open,in_progress,waiting_on_platform,waiting_on_tenant,resolved,closed'],
            'priority' => ['nullable', 'in:urgent,high,normal,low'],
        ]);
        $tickets = SupportTicket::query()->with(['organization', 'assignee'])
            ->when($filters['q'] ?? null, function ($query, string $term): void {
                $query->where(function ($nested) use ($term): void {
                    $nested->where('ticket_code', 'like', '%'.trim($term).'%')
                        ->orWhere('subject', 'like', '%'.trim($term).'%')
                        ->orWhereHas('organization', fn ($organization) => $organization->where('name', 'like', '%'.trim($term).'%'));
                });
            })
            ->when(($filters['status'] ?? null) === 'active', fn ($query) => $query->whereNotIn('status', ['resolved', 'closed']))
            ->when(($filters['status'] ?? null) && $filters['status'] !== 'active', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['priority'] ?? null, fn ($query, string $priority) => $query->where('priority', $priority))
            ->latest('updated_at')->paginate(15)->withQueryString();

        return view('platform.support-tickets.index', compact('tickets', 'filters'));
    }

    public function show(SupportTicket $ticket): View
    {
        $ticket->load(['organization', 'assignee']);
        $messages = $ticket->messages()->with('attachments')->latest('id')->paginate(50);
        $messages->setCollection($messages->getCollection()->reverse()->values());
        $operators = PlatformOperator::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'role']);

        return view('platform.support-tickets.show', compact('ticket', 'operators', 'messages'));
    }

    public function update(SupportTicket $ticket, Request $request, PlatformAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,waiting_on_platform,waiting_on_tenant,resolved,closed'],
            'priority' => ['required', 'in:urgent,high,normal,low'],
            'assigned_operator_id' => ['nullable', 'integer', 'exists:central.platform_operators,id'],
        ]);
        $assignee = $data['assigned_operator_id'] ? PlatformOperator::query()->findOrFail($data['assigned_operator_id']) : null;
        abort_if($assignee && (! $assignee->is_active || ! $assignee->hasPlatformPermission('support.tickets.view')), 422, 'Penanggung jawab harus memiliki akun aktif dengan akses tiket dukungan.');
        $previous = ['status' => $ticket->status, 'priority' => $ticket->priority, 'assigned_operator_id' => $ticket->assigned_operator_id];
        $ticket->forceFill([
            'status' => $data['status'],
            'priority' => $data['priority'],
            'assigned_operator_id' => $assignee?->getKey(),
            'resolved_at' => $data['status'] === 'resolved' ? ($ticket->resolved_at ?? now()) : null,
            'closed_at' => $data['status'] === 'closed' ? ($ticket->closed_at ?? now()) : null,
        ])->save();
        $audit->record('support.ticket_updated', $ticket->organization_id, [
            'ticket_code' => $ticket->ticket_code,
            'from' => $previous,
            'to' => ['status' => $ticket->status, 'priority' => $ticket->priority, 'assigned_operator_id' => $ticket->assigned_operator_id],
        ], SupportTicket::class, $ticket->getKey());

        return back()->with('success', 'Status, prioritas, dan penanggung jawab tiket diperbarui.');
    }

    public function reply(SupportTicket $ticket, Request $request, SupportTicketService $service, PlatformAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'is_internal' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:3'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        $internal = (bool) ($data['is_internal'] ?? false);
        $message = $service->reply($ticket, 'platform_operator', (int) $request->user('platform')->getAuthIdentifier(), $data['body'], $internal, $request->file('attachments', []));
        $audit->record('support.ticket_message_created', $ticket->organization_id, [
            'ticket_code' => $ticket->ticket_code,
            'visibility' => $internal ? 'internal' : 'tenant_visible',
            'attachment_count' => $message->attachments->count(),
        ], SupportTicket::class, $ticket->getKey());

        return back()->with('success', $internal ? 'Catatan internal disimpan.' : 'Balasan terkirim kepada pesantren.');
    }

    public function downloadAttachment(SupportTicket $ticket, SupportTicketAttachment $attachment, PlatformAudit $audit): StreamedResponse
    {
        abort_unless((int) $attachment->message?->support_ticket_id === (int) $ticket->getKey(), 404);
        abort_unless(Storage::disk('local')->exists($attachment->storage_path), 404);
        $audit->record('support.ticket_attachment_downloaded', $ticket->organization_id, [
            'ticket_code' => $ticket->ticket_code,
            'attachment_id' => $attachment->getKey(),
        ], SupportTicketAttachment::class, $attachment->getKey());

        return Storage::disk('local')->download($attachment->storage_path, $attachment->original_name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
