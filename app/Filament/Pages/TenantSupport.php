<?php

namespace App\Filament\Pages;

use App\Models\PlatformSupportAttachment;
use App\Models\PlatformSupportReply;
use App\Models\PlatformSupportTicket;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

class TenantSupport extends Page
{
    use WithFileUploads;

    private const ALLOWED_ATTACHMENT_MIMES = ['application/pdf', 'image/jpeg', 'image/png', 'text/plain'];

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-lifebuoy';

    protected static ?string $navigationLabel = 'Minta Bantuan';

    protected static ?string $title = 'Bantuan Teknis';

    protected static string|\UnitEnum|null $navigationGroup = 'Komunikasi';

    protected static ?int $navigationSort = -4;

    protected string $view = 'filament.pages.tenant-support';

    public string $category = 'teknis';

    public string $impact = 'sebagian_terhambat';

    public string $subject = '';

    public string $description = '';

    public ?TemporaryUploadedFile $attachment = null;

    public ?int $selectedTicketId = null;

    public string $replyBody = '';

    public static function canAccess(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'tenant'
            && tenant() !== null
            && (auth()->user()?->isTenantStaff() ?? false);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canAccess()) {
            return null;
        }

        $count = PlatformSupportTicket::query()
            ->forTenant((string) tenant()->getTenantKey())
            ->where('status', '!=', 'closed')
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public function getViewData(): array
    {
        $tickets = PlatformSupportTicket::query()->forTenant((string) tenant()->getTenantKey())
            ->with([
                'attachments',
                'replies' => fn ($query) => $query->public()->orderBy('created_at'),
            ])
            ->orderByDesc('last_reply_at')->orderByDesc('created_at')->limit(50)->get();
        $selected = $this->selectedTicketId
            ? $tickets->firstWhere('id', $this->selectedTicketId)
            : $tickets->first();
        if ($selected) {
            $this->selectedTicketId = (int) $selected->getKey();
        }

        return ['tickets' => $tickets, 'selected' => $selected];
    }

    public function openTicket(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->validate([
            'category' => ['required', 'in:akun,website,modul,teknis,lainnya'],
            'impact' => ['required', 'in:tidak_bisa_kerja,sebagian_terhambat,pertanyaan'],
            'subject' => ['required', 'string', 'min:4', 'max:180'],
            'description' => ['required', 'string', 'min:10', 'max:10000'],
            'attachment' => ['nullable', 'file', 'max:10240', 'mimetypes:'.implode(',', self::ALLOWED_ATTACHMENT_MIMES)],
        ]);
        $tenantId = (string) tenant()->getTenantKey();
        $user = auth()->user();
        $attachment = $this->attachment;

        try {
            $ticket = DB::connection(config('tenancy.database.central_connection', config('database.default')))->transaction(function () use ($data, $tenantId, $user, $attachment): PlatformSupportTicket {
                $ticket = PlatformSupportTicket::query()->create([
                    'ticket_number' => 'PO-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
                    'tenant_id' => $tenantId,
                    'created_by_user_id' => $user->getKey(),
                    'category' => $data['category'],
                    'impact' => $data['impact'],
                    'priority' => 'normal',
                    'subject' => trim($data['subject']),
                    'description' => trim($data['description']),
                    'status' => 'open',
                    'status_updated_by' => $user->getKey(),
                    'status_updated_at' => now(),
                    'last_reply_at' => now(),
                ]);

                if ($attachment instanceof TemporaryUploadedFile) {
                    $this->storeAttachment($ticket, $attachment, (int) $user->getKey());
                }

                return $ticket;
            });
        } catch (Throwable $e) {
            report($e);
            Notification::make()
                ->title('Permintaan bantuan belum tersimpan')
                ->body('Lampiran tidak dapat disimpan. Periksa ukuran/jenis file lalu coba lagi.')
                ->danger()
                ->send();

            return;
        }

        $this->selectedTicketId = (int) $ticket->getKey();
        $this->subject = '';
        $this->description = '';
        $this->attachment = null;
        Notification::make()->title('Permintaan bantuan dibuat')->body('Nomor kasus: '.$ticket->ticket_number)->success()->send();
    }

    private function storeAttachment(PlatformSupportTicket $ticket, TemporaryUploadedFile $file, int $userId): PlatformSupportAttachment
    {
        $mime = (string) $file->getMimeType();
        $extension = match ($mime) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'text/plain' => 'txt',
            default => throw new \RuntimeException('Jenis lampiran tidak diizinkan.'),
        };
        $directory = 'platform-support/'.$ticket->tenant_id.'/tickets/'.$ticket->getKey();
        $filename = (string) Str::uuid().'.'.$extension;
        $path = Storage::disk('platform-private')->putFileAs($directory, $file, $filename);
        if (! is_string($path) || $path === '') {
            throw new \RuntimeException('Lampiran gagal disimpan.');
        }

        $hash = hash_file('sha256', $file->getRealPath());
        if (! is_string($hash)) {
            Storage::disk('platform-private')->delete($path);
            throw new \RuntimeException('Hash lampiran gagal dibuat.');
        }

        try {
            return $ticket->attachments()->create([
                'tenant_id' => $ticket->tenant_id,
                'uploaded_by_user_id' => $userId,
                'path' => $path,
                'original_name' => Str::limit(basename($file->getClientOriginalName()), 255, ''),
                'mime' => $mime,
                'size' => (int) $file->getSize(),
                'sha256' => $hash,
            ]);
        } catch (Throwable $e) {
            Storage::disk('platform-private')->delete($path);
            throw $e;
        }
    }

    public function reply(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->validate(['replyBody' => ['required', 'string', 'min:2', 'max:10000']]);
        $ticket = PlatformSupportTicket::query()
            ->forTenant((string) tenant()->getTenantKey())
            ->whereKey($this->selectedTicketId)
            ->where('status', '!=', 'closed')
            ->firstOrFail();
        $user = auth()->user();
        PlatformSupportReply::query()->create([
            'platform_support_ticket_id' => $ticket->getKey(),
            'author_user_id' => $user->getKey(),
            'author_name' => $user->name,
            'is_internal' => false,
            'body' => trim($data['replyBody']),
        ]);
        $ticketChanges = ['last_reply_at' => now()];
        if ($ticket->status !== 'open') {
            $ticketChanges['status'] = 'open';
            $ticketChanges['status_updated_by'] = $user->getKey();
            $ticketChanges['status_updated_at'] = now();
        }
        $ticket->update($ticketChanges);
        $this->replyBody = '';
        Notification::make()->title('Balasan terkirim')->success()->send();
    }
}
