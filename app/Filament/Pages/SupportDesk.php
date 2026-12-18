<?php

namespace App\Filament\Pages;

use App\Models\PlatformSupportReply;
use App\Models\PlatformSupportTicket;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;

class SupportDesk extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = 'Tiket Sistem';

    protected static ?string $title = 'Dukungan Pesantren.online';

    protected static string|\UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.support-desk';

    #[Url(as: 'ticket')]
    public ?int $selectedTicketId = null;

    public string $replyBody = '';

    public bool $internalNote = false;

    public string $status = 'open';

    public string $priority = 'normal';

    public string $category = 'teknis';

    public ?int $assignedToUserId = null;

    public static function canAccess(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin'
            && (auth()->user()?->isPlatformSuperAdmin() ?? false);
    }

    public function getViewData(): array
    {
        $platformStaff = $this->platformStaff();
        $tickets = PlatformSupportTicket::query()->with(['tenant', 'assignedTo'])->withCount('replies')->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'waiting' THEN 1 ELSE 2 END")
            ->orderByDesc('last_reply_at')->orderByDesc('created_at')->limit(100)->get();
        $selected = $this->selectedTicketId
            ? PlatformSupportTicket::query()->with(['tenant', 'assignedTo', 'attachments', 'replies' => fn ($query) => $query->orderBy('created_at')])->find($this->selectedTicketId)
            : $tickets->first();

        if ($selected) {
            // The initial selection comes from the lightweight ticket list,
            // while an explicit selection already comes from the detail query.
            // Load both relations here so the first ticket does not trigger a
            // lazy-loading violation when the platform page renders.
            $selected->loadMissing([
                'attachments',
                'replies' => fn ($query) => $query->orderBy('created_at'),
            ]);
        }

        if ($selected && $this->selectedTicketId === null) {
            $this->selectedTicketId = (int) $selected->getKey();
            $this->status = $selected->status;
            $this->priority = $selected->priority;
            $this->category = $selected->category;
            $this->assignedToUserId = $selected->assigned_to_user_id;
        }

        return ['tickets' => $tickets, 'selected' => $selected, 'platformStaff' => $platformStaff];
    }

    public function selectTicket(int $ticketId): void
    {
        abort_unless(static::canAccess(), 403);
        $ticket = PlatformSupportTicket::query()->findOrFail($ticketId);
        $this->selectedTicketId = $ticketId;
        $this->status = (string) $ticket->status;
        $this->priority = (string) $ticket->priority;
        $this->category = (string) $ticket->category;
        $this->assignedToUserId = $ticket->assigned_to_user_id;
        $this->replyBody = '';
    }

    public function reply(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->validate(['replyBody' => ['required', 'string', 'min:2', 'max:10000'], 'internalNote' => ['boolean']]);
        $ticket = PlatformSupportTicket::query()->findOrFail($this->selectedTicketId);
        $user = auth()->user();

        PlatformSupportReply::query()->create([
            'platform_support_ticket_id' => $ticket->getKey(),
            'author_user_id' => $user->getKey(),
            'author_name' => $user->name,
            'is_internal' => (bool) $data['internalNote'],
            'body' => trim($data['replyBody']),
        ]);
        $ticketChanges = ['last_reply_at' => now()];
        if (! $data['internalNote'] && $ticket->status !== 'waiting') {
            $ticketChanges['status'] = 'waiting';
            $ticketChanges['status_updated_by'] = $user->getKey();
            $ticketChanges['status_updated_at'] = now();
        }
        $ticket->update($ticketChanges);
        $this->replyBody = '';
        Notification::make()->title($data['internalNote'] ? 'Catatan internal tersimpan' : 'Balasan dikirim; menunggu jawaban tenant')->success()->send();
    }

    public function updateStatus(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->validate([
            'category' => ['required', 'in:akun,website,modul,teknis,lainnya'],
            'status' => ['required', 'in:open,waiting,closed'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'assignedToUserId' => ['nullable', 'integer'],
        ]);
        $ticket = PlatformSupportTicket::query()->findOrFail($this->selectedTicketId);
        $assigneeId = $data['assignedToUserId'] !== null ? (int) $data['assignedToUserId'] : null;
        if ($assigneeId !== null && ! $this->platformStaff()->contains('id', $assigneeId)) {
            throw ValidationException::withMessages([
                'assignedToUserId' => 'Penanggung jawab harus merupakan superadmin platform.',
            ]);
        }
        $changes = [
            'assigned_to_user_id' => $assigneeId,
            'category' => $data['category'],
            'priority' => $data['priority'],
        ];
        if ($ticket->status !== $data['status']) {
            $changes['status'] = $data['status'];
            $changes['status_updated_by'] = auth()->id();
            $changes['status_updated_at'] = now();
        }
        $ticket->update($changes);
        Notification::make()->title('Kasus diperbarui')->success()->send();
    }

    private function platformStaff()
    {
        return User::withoutGlobalScopes()
            ->whereNull('tenant_id')
            ->whereHas('roles', fn ($query) => $query->where('name', 'super_admin')->where('guard_name', 'web'))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }
}
