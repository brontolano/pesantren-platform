<?php

namespace App\Services;

use App\Contracts\CentralChatSlaEscalationRunner;
use App\Models\PlatformSupportTicket;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\AI\Models\CentralChatConversation;
use Modules\AI\Models\CentralChatMessage;

final class CentralChatSlaEscalationService implements CentralChatSlaEscalationRunner
{
    public function __construct(
        private readonly CentralChatResponseStatistics $statistics,
        private readonly CentralChatWhatsappNotifier $whatsappNotifier,
    ) {}

    /**
     * Membuat satu tiket internal untuk setiap percakapan pusat yang melewati
     * SLA dan belum mendapat respons agent. Aman dipanggil berulang oleh scheduler.
     *
     * @return array{checked:int, escalated:int, ticket_ids:array<int,int>}
     */
    public function run(?CarbonInterface $now = null): array
    {
        $current = $now instanceof CarbonInterface
            ? CarbonImmutable::instance($now)->setTimezone(CentralChatResponseStatistics::TIMEZONE)
            : CarbonImmutable::now(CentralChatResponseStatistics::TIMEZONE);

        $conversations = CentralChatConversation::query()
            ->where(function ($query): void {
                $query->where('status', CentralChatConversation::STATUS_HANDOFF)
                    ->orWhere(function ($pendingQuery): void {
                        $pendingQuery
                            ->where('status', CentralChatConversation::STATUS_AI)
                            ->whereJsonContains('meta->follow_up_pending', true);
                    });
            })
            ->with(['messages' => fn ($query) => $query->orderBy('created_at')->orderBy('id')])
            ->orderBy('created_at')
            ->get();

        $ticketIds = [];

        foreach ($conversations as $conversation) {
            $escalation = $this->escalateConversation($conversation, $current);
            if ($escalation !== null) {
                $ticket = $escalation['ticket'];
                $ticketIds[] = (int) $ticket->getKey();
                if ($escalation['created']) {
                    $this->whatsappNotifier->notify($ticket, $conversation);
                }
            }
        }

        return [
            'checked' => $conversations->count(),
            'escalated' => count($ticketIds),
            'ticket_ids' => $ticketIds,
        ];
    }

    private function escalateConversation(
        CentralChatConversation $conversation,
        CarbonImmutable $current,
    ): ?array {
        $meta = is_array($conversation->meta) ? $conversation->meta : [];
        if (data_get($meta, 'response_sla_ticket_id') !== null) {
            return null;
        }

        $messages = $conversation->messages->values();
        $firstGuest = $messages->first(
            fn (CentralChatMessage $message): bool => $message->sender === CentralChatMessage::SENDER_GUEST
        );

        if ($firstGuest?->created_at === null) {
            return null;
        }

        $guestAt = CarbonImmutable::instance($firstGuest->created_at)
            ->setTimezone(CentralChatResponseStatistics::TIMEZONE);
        $serviceStartAt = $conversation->handoff_at !== null
            ? CarbonImmutable::instance($conversation->handoff_at)->setTimezone(CentralChatResponseStatistics::TIMEZONE)
            : $guestAt;
        $firstAgent = $messages->first(
            fn (CentralChatMessage $message): bool => $message->sender === CentralChatMessage::SENDER_AGENT
                && $message->created_at !== null
                && $message->created_at->greaterThanOrEqualTo($serviceStartAt)
        );

        if ($firstAgent !== null || ! $current->greaterThan($this->statistics->responseSlaDeadline($serviceStartAt))) {
            return null;
        }

        return DB::connection(config('tenancy.database.central_connection', config('database.default')))
            ->transaction(function () use ($conversation, $serviceStartAt, $current, $firstGuest): ?array {
                $locked = CentralChatConversation::query()->lockForUpdate()->findOrFail($conversation->getKey());
                $lockedMeta = is_array($locked->meta) ? $locked->meta : [];
                if (data_get($lockedMeta, 'response_sla_ticket_id') !== null) {
                    return [
                        'ticket' => PlatformSupportTicket::query()->findOrFail((int) $lockedMeta['response_sla_ticket_id']),
                        'created' => false,
                    ];
                }

                if ($locked->messages()
                    ->where('sender', CentralChatMessage::SENDER_AGENT)
                    ->where('created_at', '>=', $serviceStartAt)
                    ->exists()) {
                    return null;
                }

                $deadline = $this->statistics->responseSlaDeadline($serviceStartAt);
                $ticket = PlatformSupportTicket::query()->create([
                    'ticket_number' => 'CHAT-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
                    'tenant_id' => null,
                    'created_by_user_id' => null,
                    'category' => 'lainnya',
                    'impact' => 'sebagian_terhambat',
                    'priority' => 'high',
                    'subject' => 'Live Chat pusat belum mendapat respons',
                    'description' => implode("\n", [
                        'Tiket internal dibuat otomatis karena Live Chat pusat melewati SLA respons pertama.',
                        'Percakapan: #'.$locked->getKey(),
                        'Waktu mulai antrean: '.$serviceStartAt->format('Y-m-d H:i').' WIB',
                        'Tenggat SLA: '.$deadline->format('Y-m-d H:i').' WIB',
                        'Diperiksa: '.$current->format('Y-m-d H:i').' WIB',
                        'Isi percakapan tidak disalin ke tiket. Buka antrean Customer Service untuk konteks lengkap.',
                    ]),
                    'status' => 'open',
                    'last_reply_at' => now(),
                ]);

                $lockedMeta['response_sla_ticket_id'] = (int) $ticket->getKey();
                $lockedMeta['response_sla_escalated_at'] = now()->toIso8601String();
                $locked->forceFill(['meta' => $lockedMeta])->save();

                return ['ticket' => $ticket, 'created' => true];
            });
    }
}
