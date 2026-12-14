<?php

namespace App\Services;

use App\Models\PlatformChatNotificationLog;
use App\Models\PlatformSupportTicket;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\AI\Models\CentralChatConversation;
use Throwable;

final class CentralChatWhatsappNotifier
{
    public function notify(PlatformSupportTicket $ticket, CentralChatConversation $conversation): void
    {
        $targets = array_values(array_filter(array_map(
            static fn (mixed $target): string => trim((string) $target),
            (array) config('services.platform_chat.whatsapp_recipients', []),
        )));
        $webhook = trim((string) config('services.platform_chat.whatsapp_webhook', ''));
        $enabled = (bool) config('services.platform_chat.whatsapp_enabled', false);

        if (! $enabled || $targets === [] || $webhook === '') {
            $this->log(
                $conversation,
                $ticket,
                '-',
                'not_configured',
                ! $enabled
                    ? 'Eskalasi WhatsApp Chat belum mendapat consent operasional pada environment ini.'
                    : 'Target atau webhook WhatsApp platform belum dikonfigurasi.',
                [],
            );

            return;
        }

        $message = implode("\n", [
            'Eskalasi Live Chat Pusat',
            'Tiket: '.$ticket->ticket_number,
            'Percakapan: #'.$conversation->getKey(),
            'Respons pertama telah melewati SLA 15 menit.',
            'Silakan buka /platform untuk mengambil alih antrean Customer Service.',
        ]);

        foreach ($targets as $target) {
            try {
                $response = Http::timeout(8)->post($webhook, [
                    'to' => $target,
                    'message' => $message,
                    'ticket_number' => $ticket->ticket_number,
                    'conversation_id' => $conversation->getKey(),
                    'source' => 'central_chat_sla',
                ]);
                $responsePayload = $response->json();
                $sent = is_array($responsePayload) ? ($responsePayload['sent'] ?? null) : null;

                if (! $response->successful() || $sent === false) {
                    $this->log(
                        $conversation,
                        $ticket,
                        $target,
                        'failed',
                        'Gateway WhatsApp melaporkan kegagalan pengiriman.',
                        ['http_status' => $response->status(), 'sent' => $sent],
                    );

                    continue;
                }

                $this->log(
                    $conversation,
                    $ticket,
                    $target,
                    'sent',
                    null,
                    ['http_status' => $response->status()],
                );
            } catch (Throwable $e) {
                Log::warning('central_chat.sla_whatsapp_failed', [
                    'ticket_id' => $ticket->getKey(),
                    'conversation_id' => $conversation->getKey(),
                    'target' => $target,
                    'error' => $e->getMessage(),
                ]);
                $this->log(
                    $conversation,
                    $ticket,
                    $target,
                    'failed',
                    'Gateway WhatsApp tidak dapat dihubungi.',
                    [],
                );
            }
        }
    }

    private function log(
        CentralChatConversation $conversation,
        PlatformSupportTicket $ticket,
        string $target,
        string $status,
        ?string $error,
        array $payload,
    ): void {
        PlatformChatNotificationLog::query()->create([
            'conversation_id' => $conversation->getKey(),
            'ticket_id' => $ticket->getKey(),
            'channel' => 'whatsapp',
            'target' => $target,
            'status' => $status,
            'error_message' => $error,
            'payload' => $payload,
            'created_at' => now(),
        ]);
    }
}
