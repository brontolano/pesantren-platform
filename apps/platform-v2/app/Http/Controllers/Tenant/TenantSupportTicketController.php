<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\ModuleCatalogItem;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Services\Support\SupportTicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantSupportTicketController extends Controller
{
    public function index(Request $request): View
    {
        $organization = app('current-organization');
        $tickets = SupportTicket::query()->where('organization_id', $organization->getKey())->latest('updated_at')->paginate(12);
        $module = ModuleCatalogItem::query()->where('key', $request->query('module'))->first();
        $moduleRequest = null;

        if ($module) {
            $enabled = $organization->moduleEntitlements()->where('module_catalog_item_id', $module->getKey())->exists();
            $canRequestActivation = $module->available && $module->implemented && $organization->setup_state === 'ready' && ! $enabled;
            $moduleRequest = [
                'subject' => ($canRequestActivation ? 'Permintaan aktivasi modul: ' : 'Pertanyaan kesiapan modul: ').$module->name,
                'body' => $canRequestActivation
                    ? 'Mohon tinjau aktivasi modul '.$module->name.' untuk organisasi kami. Kami memahami aktivasi mengikuti prasyarat yang tercantum dan pemeriksaan tim platform. Kebutuhan kami: '
                    : 'Mohon informasi tentang kesiapan dan prasyarat modul '.$module->name.' untuk organisasi kami. Kebutuhan kami: ',
            ];
        }

        $domainRequest = $request->query('category') === 'domain'
            ? [
                'subject' => 'Permintaan perubahan atau bantuan domain',
                'body' => 'Mohon tinjau permintaan domain lembaga kami. Domain yang ingin ditambahkan/diubah: ',
            ]
            : null;

        return view('tenant.support-tickets.index', compact('organization', 'tickets', 'moduleRequest', 'domainRequest'));
    }

    public function store(Request $request, SupportTicketService $service): RedirectResponse
    {
        $organization = app('current-organization');
        $data = $request->validate([
            'category' => ['required', 'in:akun,domain,website,modul,lainnya'],
            'subject' => ['required', 'string', 'max:160'],
            'impact' => ['required', 'in:rendah,sedang,tinggi,kritis'],
            'body' => ['required', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:3'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        $ticket = $service->create($organization, (int) $request->user('tenant')->getAuthIdentifier(), $data, $request->file('attachments', []));
        AuditEvent::query()->create([
            'organization_id' => $organization->getKey(),
            'actor_type' => 'tenant_admin',
            'actor_id' => $request->user('tenant')->getAuthIdentifier(),
            'event' => 'support.ticket_created',
            'subject_type' => SupportTicket::class,
            'subject_id' => (string) $ticket->getKey(),
            'metadata' => ['ticket_code' => $ticket->ticket_code, 'category' => $ticket->category, 'attachment_count' => count($request->file('attachments', []))],
            'created_at' => now(),
        ]);

        return redirect()->route('tenant.support-tickets.show', $ticket)->with('success', 'Tiket dibuat. Simpan nomor tiket untuk memantau tindak lanjut.');
    }

    public function show(SupportTicket $ticket): View
    {
        $organization = app('current-organization');
        abort_unless((int) $ticket->organization_id === (int) $organization->getKey(), 404);
        $messages = $ticket->messages()->where('is_internal', false)->with('attachments')->latest('id')->paginate(50);
        $messages->setCollection($messages->getCollection()->reverse()->values());

        return view('tenant.support-tickets.show', compact('organization', 'ticket', 'messages'));
    }

    public function reply(SupportTicket $ticket, Request $request, SupportTicketService $service): RedirectResponse
    {
        $organization = app('current-organization');
        abort_unless((int) $ticket->organization_id === (int) $organization->getKey(), 404);
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:3'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        $message = $service->reply($ticket, 'tenant_admin', (int) $request->user('tenant')->getAuthIdentifier(), $data['body'], false, $request->file('attachments', []));
        $this->audit($ticket, $request, 'support.ticket_message_created', $message->attachments->count());

        return back()->with('success', 'Balasan terkirim ke tim dukungan.');
    }

    public function downloadAttachment(SupportTicket $ticket, SupportTicketAttachment $attachment): StreamedResponse
    {
        $organization = app('current-organization');
        abort_unless((int) $ticket->organization_id === (int) $organization->getKey(), 404);
        abort_unless((int) $attachment->message?->support_ticket_id === (int) $ticket->getKey() && ! $attachment->message?->is_internal, 404);
        abort_unless(Storage::disk('local')->exists($attachment->storage_path), 404);
        AuditEvent::query()->create([
            'organization_id' => $organization->getKey(),
            'actor_type' => 'tenant_admin',
            'actor_id' => request()->user('tenant')?->getAuthIdentifier(),
            'event' => 'support.ticket_attachment_downloaded',
            'subject_type' => SupportTicketAttachment::class,
            'subject_id' => (string) $attachment->getKey(),
            'metadata' => ['ticket_code' => $ticket->ticket_code, 'attachment_id' => $attachment->getKey()],
            'created_at' => now(),
        ]);

        return Storage::disk('local')->download($attachment->storage_path, $attachment->original_name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function audit(SupportTicket $ticket, Request $request, string $event, int $attachmentCount): void
    {
        AuditEvent::query()->create([
            'organization_id' => $ticket->organization_id,
            'actor_type' => 'tenant_admin',
            'actor_id' => $request->user('tenant')->getAuthIdentifier(),
            'event' => $event,
            'subject_type' => SupportTicket::class,
            'subject_id' => (string) $ticket->getKey(),
            'metadata' => ['ticket_code' => $ticket->ticket_code, 'attachment_count' => $attachmentCount],
            'created_at' => now(),
        ]);
    }
}
