<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Modules\AI\Models\CentralChatConversation;
use Modules\AI\Models\CentralChatMessage;

final class CentralChatResponseStatistics
{
    public const TIMEZONE = 'Asia/Jakarta';

    public const SLA_MINUTES = 15;

    /** Batasi jumlah conversation yang di-hydrate sekaligus saat membuat laporan. */
    private const CONVERSATION_CHUNK_SIZE = 250;

    public function responseSlaDeadline(CarbonInterface $guestAt): CarbonImmutable
    {
        return $this->slaDeadline(
            CarbonImmutable::instance($guestAt)->setTimezone(self::TIMEZONE),
        );
    }

    public function forMonth(CarbonInterface|string|null $month = null): array
    {
        $period = $this->normalizeMonth($month);
        $start = $period->startOfMonth();
        $end = $period->endOfMonth();
        $databaseTimezone = (string) config('app.timezone', 'UTC');

        $rows = collect();

        // Satu baris laporan mewakili satu conversation. Jangan hydrate seluruh
        // histori pesan bulanan sekaligus: pada volume besar hal itu dapat
        // menghabiskan memory sebelum CSV/PDF mulai dibuat.
        CentralChatConversation::query()
            ->select(['id', 'created_at', 'handoff_at', 'assigned_to_user_id'])
            ->whereBetween('created_at', [
                $start->setTimezone($databaseTimezone),
                $end->setTimezone($databaseTimezone),
            ])
            ->with(['messages' => fn ($query) => $query
                ->select(['id', 'conversation_id', 'sender', 'meta', 'created_at'])
                ->orderBy('created_at')
                ->orderBy('id')])
            ->chunkById(self::CONVERSATION_CHUNK_SIZE, function (Collection $conversations) use (&$rows): void {
                $rows = $rows->concat(
                    $conversations
                        ->map(fn (CentralChatConversation $conversation): ?array => $this->summarizeConversation($conversation))
                        ->filter()
                        ->values(),
                );
            });

        $rows = $rows->values();

        $agentNames = $this->agentNames($rows);

        return [
            'month' => $period->format('Y-m'),
            'period_label' => $this->periodLabel($period),
            'timezone' => self::TIMEZONE,
            'sla_minutes' => self::SLA_MINUTES,
            'totals' => $this->summarizeRows($rows),
            'by_agent' => $this->summarizeByAgent($rows, $agentNames),
            'daily' => $this->summarizeDaily($rows, $start, $end),
        ];
    }

    private function summarizeConversation(CentralChatConversation $conversation): ?array
    {
        $messages = $conversation->messages->sortBy([
            ['created_at', 'asc'],
            ['id', 'asc'],
        ])->values();

        $firstGuest = $messages->first(
            fn (CentralChatMessage $message): bool => $message->sender === CentralChatMessage::SENDER_GUEST
        );

        if ($firstGuest === null) {
            return null;
        }

        $firstGuestAt = CarbonImmutable::instance($firstGuest->created_at)->setTimezone(self::TIMEZONE);
        $serviceStartAt = $conversation->handoff_at !== null
            ? CarbonImmutable::instance($conversation->handoff_at)->setTimezone(self::TIMEZONE)
            : $firstGuestAt;
        $firstAgent = $messages->first(
            fn (CentralChatMessage $message): bool => $message->sender === CentralChatMessage::SENDER_AGENT
                && $message->created_at !== null
                && CarbonImmutable::instance($message->created_at)->setTimezone(self::TIMEZONE)->greaterThanOrEqualTo($serviceStartAt)
        );

        $firstAgentAt = $firstAgent?->created_at
            ? CarbonImmutable::instance($firstAgent->created_at)->setTimezone(self::TIMEZONE)
            : null;
        $responseSeconds = $firstAgentAt === null
            ? null
            : max(0, $serviceStartAt->diffInSeconds($firstAgentAt));
        $agentId = $this->agentId($firstAgent) ?? ($conversation->assigned_to_user_id !== null
            ? (int) $conversation->assigned_to_user_id
            : null);

        return [
            'conversation_id' => (int) $conversation->getKey(),
            'agent_id' => $agentId,
            'first_guest_at' => $serviceStartAt,
            'first_agent_at' => $firstAgentAt,
            'response_seconds' => $responseSeconds,
            'within_sla' => $firstAgentAt !== null
                && $firstAgentAt->lessThanOrEqualTo($this->slaDeadline($serviceStartAt)),
        ];
    }

    /** @param Collection<int, array<string, mixed>> $rows */
    private function summarizeRows(Collection $rows): array
    {
        $responded = $rows->filter(fn (array $row): bool => $row['response_seconds'] !== null);
        $withinSla = $responded->where('within_sla', true);
        $responseSeconds = $responded
            ->pluck('response_seconds')
            ->filter(fn (mixed $seconds): bool => is_int($seconds) || is_float($seconds))
            ->values();

        return [
            'incoming_chats' => $rows->count(),
            'responded_chats' => $responded->count(),
            'unanswered_chats' => $rows->count() - $responded->count(),
            'within_sla_chats' => $withinSla->count(),
            'sla_rate_percent' => $responded->isEmpty()
                ? null
                : round(($withinSla->count() / $responded->count()) * 100, 1),
            'average_response_seconds' => $responseSeconds->isEmpty()
                ? null
                : (int) round($responseSeconds->avg()),
        ];
    }

    /** @param Collection<int, array<string, mixed>> $rows */
    private function summarizeByAgent(Collection $rows, Collection $agentNames): array
    {
        return $rows
            ->filter(fn (array $row): bool => $row['agent_id'] !== null)
            ->groupBy('agent_id')
            ->map(function (Collection $agentRows, string|int $agentId) use ($agentNames): array {
                $responded = $agentRows->filter(fn (array $row): bool => $row['response_seconds'] !== null);
                $withinSla = $responded->where('within_sla', true);

                return [
                    'agent_id' => (int) $agentId,
                    'agent_name' => $agentNames->get((int) $agentId, 'Petugas tidak ditemukan'),
                    'responded_chats' => $responded->count(),
                    'within_sla_chats' => $withinSla->count(),
                    'sla_rate_percent' => $responded->isEmpty()
                        ? null
                        : round(($withinSla->count() / $responded->count()) * 100, 1),
                    'average_response_seconds' => $responded->isEmpty()
                        ? null
                        : (int) round($responded->pluck('response_seconds')->avg()),
                ];
            })
            ->sortBy('agent_name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    /**
     * Menyediakan satu titik untuk setiap hari dalam bulan agar grafik dapat
     * membedakan hari tanpa chat dari data yang belum tersedia. Presentasi
     * grafik sengaja tetap berada di UI setelah pilihan owner ditetapkan.
     *
     * @param Collection<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function summarizeDaily(Collection $rows, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $daily = [];

        for ($day = $start->startOfDay(); $day->lte($end->startOfDay()); $day = $day->addDay()) {
            $date = $day->toDateString();
            $dayRows = $rows->filter(fn (array $row): bool =>
                $row['first_guest_at'] instanceof CarbonInterface
                && $row['first_guest_at']->toDateString() === $date
            );
            $summary = $this->summarizeRows($dayRows);

            $daily[] = [
                'date' => $date,
                'label' => $day->format('d M'),
                ...$summary,
            ];
        }

        return $daily;
    }

    /** @param Collection<int, array<string, mixed>> $rows */
    private function agentNames(Collection $rows): Collection
    {
        $ids = $rows->pluck('agent_id')->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        $central = (string) config('tenancy.database.central_connection', config('database.default'));

        return User::on($central)->withoutGlobalScopes()
            ->whereIn('id', $ids)
            ->pluck('name', 'id');
    }

    private function agentId(?CentralChatMessage $message): ?int
    {
        if ($message === null) {
            return null;
        }

        $userId = data_get($message->meta, 'user_id');

        return is_numeric($userId) ? (int) $userId : null;
    }

    private function normalizeMonth(CarbonInterface|string|null $month): CarbonImmutable
    {
        if ($month instanceof CarbonInterface) {
            return CarbonImmutable::instance($month)->setTimezone(self::TIMEZONE)->startOfMonth();
        }

        if (is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month) === 1) {
            return CarbonImmutable::createFromFormat('!Y-m-d', $month.'-01', self::TIMEZONE);
        }

        return CarbonImmutable::now(self::TIMEZONE)->startOfMonth();
    }

    private function periodLabel(CarbonImmutable $period): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return ($months[$period->month] ?? $period->format('F')).' '.$period->year;
    }

    private function slaDeadline(CarbonImmutable $guestAt): CarbonImmutable
    {
        $cursor = $this->moveToServiceStart($guestAt);
        $remainingMinutes = self::SLA_MINUTES;

        while (true) {
            $serviceEnd = $cursor->setTime(17, 0);
            $availableMinutes = $cursor->diffInMinutes($serviceEnd);

            if ($remainingMinutes <= $availableMinutes) {
                return $cursor->addMinutes($remainingMinutes);
            }

            $remainingMinutes -= $availableMinutes;
            $cursor = $this->nextServiceStart($cursor);
        }
    }

    private function moveToServiceStart(CarbonImmutable $value): CarbonImmutable
    {
        $cursor = $value->setTimezone(self::TIMEZONE);

        if ($cursor->isWeekend() || $cursor->hour >= 17) {
            return $this->nextServiceStart($cursor);
        }

        if ($cursor->hour < 8) {
            return $cursor->setTime(8, 0);
        }

        return $cursor;
    }

    private function nextServiceStart(CarbonImmutable $value): CarbonImmutable
    {
        $cursor = $value->addDay()->startOfDay()->setTime(8, 0);

        while ($cursor->isWeekend()) {
            $cursor = $cursor->addDay();
        }

        return $cursor;
    }
}
