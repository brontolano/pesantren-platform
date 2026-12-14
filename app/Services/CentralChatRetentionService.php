<?php

namespace App\Services;

use App\Contracts\CentralChatRetentionRunner;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\AI\Models\CentralChatConversation;
use Modules\AI\Models\CentralChatMessage;

final class CentralChatRetentionService implements CentralChatRetentionRunner
{
    public const RETENTION_DAYS = 30;

    public const ANONYMIZED_BODY = '[Percakapan dianonimkan setelah masa simpan berakhir.]';

    /**
     * Anonimkan percakapan pusat yang lebih tua dari 30 hari.
     * Pengirim, timestamp, dan status respons tetap dipertahankan agar statistik
     * agregat tetap dapat dihitung tanpa menyimpan isi atau identitas pengguna.
     *
     * @return array{scanned:int, anonymized:int, messages:int}
     */
    public function anonymize(?CarbonInterface $now = null): array
    {
        $current = $now instanceof CarbonInterface
            ? CarbonImmutable::instance($now)->setTimezone(CentralChatResponseStatistics::TIMEZONE)
            : CarbonImmutable::now(CentralChatResponseStatistics::TIMEZONE);
        $cutoff = $current->subDays(self::RETENTION_DAYS);
        $databaseCutoff = $cutoff->setTimezone((string) config('app.timezone', 'UTC'));

        $ids = CentralChatConversation::query()
            ->where('created_at', '<', $databaseCutoff)
            ->orderBy('id')
            ->pluck('id');

        $anonymized = 0;
        $messageCount = 0;

        foreach ($ids as $id) {
            $result = DB::connection(config('tenancy.database.central_connection', config('database.default')))
                ->transaction(function () use ($id, $current): array {
                    $conversation = CentralChatConversation::query()->lockForUpdate()->find($id);
                    if ($conversation === null) {
                        return ['anonymized' => false, 'messages' => 0];
                    }

                    $meta = is_array($conversation->meta) ? $conversation->meta : [];
                    if (data_get($meta, 'retention_anonymized_at') !== null) {
                        return ['anonymized' => false, 'messages' => 0];
                    }

                    $safeMeta = array_filter([
                        'response_sla_ticket_id' => data_get($meta, 'response_sla_ticket_id'),
                        'response_sla_escalated_at' => data_get($meta, 'response_sla_escalated_at'),
                        'retention_anonymized_at' => $current->toIso8601String(),
                        'retention_version' => 1,
                    ], static fn (mixed $value): bool => $value !== null);

                    $conversation->forceFill([
                        'session_hash' => hash_hmac('sha256', Str::uuid()->toString(), (string) config('app.key')),
                        'user_id' => null,
                        'assigned_to_user_id' => null,
                        'status' => CentralChatConversation::STATUS_CLOSED,
                        'handoff_at' => null,
                        'meta' => $safeMeta,
                    ])->save();

                    $messages = $conversation->messages()->update([
                        'body_redacted' => self::ANONYMIZED_BODY,
                        'meta' => null,
                    ]);

                    return ['anonymized' => true, 'messages' => (int) $messages];
                });

            if ($result['anonymized']) {
                $anonymized++;
                $messageCount += $result['messages'];
            }
        }

        return [
            'scanned' => $ids->count(),
            'anonymized' => $anonymized,
            'messages' => $messageCount,
        ];
    }
}
