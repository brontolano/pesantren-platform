<?php

namespace App\Services;

use App\Models\PlatformSupportTicket;
use App\Models\PlatformSupportTicketStatusChange;

class PlatformSupportTicketStatusHistory
{
    public function record(
        PlatformSupportTicket $ticket,
        ?string $fromStatus,
        string $toStatus,
        ?int $actorId,
        string $eventType,
    ): void {
        $authenticatedActor = auth()->user();
        $actorName = $actorId !== null
            && $authenticatedActor !== null
            && (string) $authenticatedActor->getAuthIdentifier() === (string) $actorId
                ? (string) $authenticatedActor->name
                : ($actorId === null ? 'Otomatisasi' : "Akun #{$actorId}");

        PlatformSupportTicketStatusChange::query()->create([
            'platform_support_ticket_id' => $ticket->getKey(),
            'event_type' => $eventType,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'actor_user_id' => $actorId,
            'actor_name' => mb_substr($actorName, 0, 160),
            'created_at' => $eventType === 'created'
                ? ($ticket->created_at ?? now())
                : ($ticket->status_updated_at ?? now()),
        ]);
    }
}
