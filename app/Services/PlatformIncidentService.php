<?php

namespace App\Services;

use App\Models\PlatformIncident;
use App\Models\PlatformSupportTicket;

class PlatformIncidentService
{
    public function recordFailure(
        string $tenantId,
        string $component,
        string $incidentKey,
        array $evidence,
        string $impact = 'medium',
        string $source = 'monitoring',
        ?int $actorId = null,
        ?int $announcementId = null,
    ): PlatformIncident {
        $active = PlatformIncident::query()
            ->where('tenant_id', $tenantId)
            ->where('component', $component)
            ->where('incident_key', $incidentKey)
            ->whereIn('status', ['active', 'recovering'])
            ->latest('started_at')
            ->first();

        if ($active) {
            $existingEvidence = (array) ($active->evidence ?? []);
            $existingEvidence[] = array_merge($evidence, ['recorded_at' => now()->toIso8601String()]);

            $attributes = [
                'status' => 'active',
                'impact' => $impact,
                'source' => $source,
                'consecutive_normal_results' => 0,
                'evidence' => $existingEvidence,
            ];
            if ($announcementId !== null && $active->platform_announcement_id === null) {
                $attributes['platform_announcement_id'] = $announcementId;
            }
            $active->forceFill($attributes)->save();

            return $active;
        }

        $recovered = PlatformIncident::query()
            ->where('tenant_id', $tenantId)
            ->where('component', $component)
            ->where('incident_key', $incidentKey)
            ->where('status', 'recovered')
            ->latest('resolved_at')
            ->first();

        if ($recovered) {
            $existingEvidence = (array) ($recovered->evidence ?? []);
            $existingEvidence[] = array_merge($evidence, ['recorded_at' => now()->toIso8601String()]);

            $attributes = [
                'status' => 'active',
                'impact' => $impact,
                'source' => $source,
                'started_at' => now(),
                'resolved_at' => null,
                'resolved_by_user_id' => null,
                'consecutive_normal_results' => 0,
                'reopen_count' => (int) $recovered->reopen_count + 1,
                'evidence' => $existingEvidence,
            ];
            if ($announcementId !== null) {
                $attributes['platform_announcement_id'] = $announcementId;
            }
            $recovered->forceFill($attributes)->save();

            if ($recovered->support_ticket_id) {
                $this->updateLinkedTicketStatus($tenantId, (int) $recovered->support_ticket_id, 'open', $actorId);
            }

            return $recovered;
        }

        $ticket = PlatformSupportTicket::query()->create([
            'ticket_number' => 'INC-'.strtoupper(substr(bin2hex(random_bytes(6)), 0, 10)),
            'tenant_id' => $tenantId,
            'created_by_user_id' => $actorId,
            'category' => $this->ticketCategory($component),
            'impact' => $impact === 'critical' || $impact === 'high' ? 'banyak_pengguna' : 'sebagian_terhambat',
            'priority' => $impact === 'critical' ? 'urgent' : ($impact === 'high' ? 'high' : 'normal'),
            'subject' => "Gangguan {$component}: {$incidentKey}",
            'description' => 'Insiden dibuka otomatis oleh pemeriksaan operasional.',
            'status' => 'open',
        ]);

        return PlatformIncident::query()->create([
            'tenant_id' => $tenantId,
            'component' => $component,
            'incident_key' => $incidentKey,
            'status' => 'active',
            'impact' => $impact,
            'source' => $source,
            'support_ticket_id' => $ticket?->getKey(),
            'platform_announcement_id' => $announcementId,
            'started_at' => now(),
            'consecutive_normal_results' => 0,
            'reopen_count' => 0,
            'evidence' => [array_merge($evidence, ['recorded_at' => now()->toIso8601String()])],
        ]);
    }

    public function recordNormal(
        string $tenantId,
        string $component,
        string $incidentKey,
        array $evidence,
        ?int $actorId = null,
    ): ?PlatformIncident {
        $incident = PlatformIncident::query()
            ->where('tenant_id', $tenantId)
            ->where('component', $component)
            ->where('incident_key', $incidentKey)
            ->whereIn('status', ['active', 'recovering'])
            ->latest('started_at')
            ->first();

        if (! $incident) {
            return null;
        }

        $recoveryEvidence = (array) ($incident->recovery_evidence ?? []);
        $recoveryEvidence[] = array_merge($evidence, ['recorded_at' => now()->toIso8601String()]);

        $consecutive = (int) $incident->consecutive_normal_results + 1;
        $incident->forceFill([
            'status' => $consecutive >= 2 ? 'recovered' : 'recovering',
            'consecutive_normal_results' => $consecutive,
            'recovery_evidence' => $recoveryEvidence,
            'resolved_at' => $consecutive >= 2 ? now() : null,
            'resolved_by_user_id' => $consecutive >= 2 ? $actorId : null,
        ])->save();

        if ($consecutive >= 2 && $incident->support_ticket_id) {
            $this->updateLinkedTicketStatus($tenantId, (int) $incident->support_ticket_id, 'closed', $actorId);
        }

        return $incident;
    }

    private function ticketCategory(string $component): string
    {
        return match ($component) {
            'website', 'dns', 'https' => 'website',
            'database', 'application', 'storage' => 'teknis',
            default => 'lainnya',
        };
    }

    private function updateLinkedTicketStatus(string $tenantId, int $ticketId, string $status, ?int $actorId): void
    {
        $ticket = PlatformSupportTicket::query()
            ->where('tenant_id', $tenantId)
            ->find($ticketId);
        if (! $ticket || $ticket->status === $status) {
            return;
        }

        $ticket->forceFill([
            'status' => $status,
            'status_updated_by' => $actorId,
            'status_updated_at' => now(),
        ])->save();
    }
}
