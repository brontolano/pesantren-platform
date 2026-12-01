<?php

namespace App\Services\Support;

use App\Models\Organization;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Models\SupportTicketMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SupportTicketService
{
    public function __construct(private readonly SupportAttachmentScanner $attachmentScanner) {}

    public function create(Organization $organization, int $tenantAdminId, array $data, array $files): SupportTicket
    {
        $this->scanAttachments($files);
        $storedPaths = [];

        try {
            return DB::connection('central')->transaction(function () use ($organization, $tenantAdminId, $data, $files, &$storedPaths): SupportTicket {
                $ticket = SupportTicket::query()->create([
                    'organization_id' => $organization->getKey(),
                    'created_by_tenant_admin_id' => $tenantAdminId,
                    'ticket_code' => 'SUP-'.now()->format('ymd').'-'.Str::upper(Str::random(8)),
                    'category' => $data['category'],
                    'subject' => $data['subject'],
                    'impact' => $data['impact'],
                    'priority' => $data['impact'] === 'kritis' ? 'urgent' : ($data['impact'] === 'tinggi' ? 'high' : 'normal'),
                    'status' => 'open',
                ]);
                $message = $ticket->messages()->create([
                    'actor_type' => 'tenant_admin',
                    'actor_id' => $tenantAdminId,
                    'is_internal' => false,
                    'body' => $data['body'],
                ]);
                $this->storeAttachments($message, $ticket, $files, $storedPaths);

                return $ticket;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }
    }

    public function reply(SupportTicket $ticket, string $actorType, int $actorId, string $body, bool $internal, array $files = []): SupportTicketMessage
    {
        $this->scanAttachments($files);
        $storedPaths = [];

        try {
            return DB::connection('central')->transaction(function () use ($ticket, $actorType, $actorId, $body, $internal, $files, &$storedPaths): SupportTicketMessage {
                $locked = SupportTicket::query()->lockForUpdate()->findOrFail($ticket->getKey());
                abort_if($locked->status === 'closed', 409, 'Tiket ini sudah ditutup. Buat tiket baru jika masih perlu bantuan.');
                $message = $locked->messages()->create([
                    'actor_type' => $actorType,
                    'actor_id' => $actorId,
                    'is_internal' => $internal,
                    'body' => $body,
                ]);
                $this->storeAttachments($message, $locked, $files, $storedPaths);

                if (! $internal) {
                    $locked->forceFill([
                        'status' => $actorType === 'tenant_admin' ? 'waiting_on_platform' : 'waiting_on_tenant',
                        'resolved_at' => null,
                    ])->save();
                } else {
                    $locked->touch();
                }

                return $message->load('attachments');
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }
    }

    /** @param array<int, UploadedFile> $files */
    private function scanAttachments(array $files): void
    {
        foreach ($files as $file) {
            if ($file instanceof UploadedFile) {
                $this->attachmentScanner->assertClean($file);
            }
        }
    }

    /** @param array<int, UploadedFile> $files */
    private function storeAttachments(SupportTicketMessage $message, SupportTicket $ticket, array $files, array &$storedPaths): void
    {
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $mime = (string) $file->getMimeType();
            $extension = match ($mime) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'application/pdf' => 'pdf',
                default => abort(422, 'Lampiran hanya menerima JPG, PNG, atau PDF.'),
            };
            $path = $file->storeAs('support-tickets/'.$ticket->getKey(), Str::uuid().'.'.$extension, 'local');
            $storedPaths[] = $path;
            $originalName = Str::of(basename($file->getClientOriginalName()))
                ->replaceMatches('/[^\pL\pN._ -]/u', '_')
                ->limit(180, '')
                ->toString();

            SupportTicketAttachment::query()->create([
                'support_ticket_message_id' => $message->getKey(),
                'original_name' => $originalName ?: 'lampiran.'.$extension,
                'storage_path' => $path,
                'mime_type' => $mime,
                'size_bytes' => $file->getSize() ?: 0,
            ]);
        }
    }
}
