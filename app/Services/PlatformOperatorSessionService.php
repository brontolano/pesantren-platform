<?php

namespace App\Services;

use App\Models\PlatformOperatorSession;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

final class PlatformOperatorSessionService
{
    private const SESSION_RECORD_RETENTION_DAYS = 30;

    public function tableReady(): bool
    {
        $central = (string) config('tenancy.database.central_connection', config('database.default'));

        return Cache::remember(
            'platform.operator_sessions.table_ready.'.$central,
            now()->addMinute(),
            fn (): bool => Schema::connection($central)->hasTable('platform_operator_sessions'),
        );
    }

    public function currentHash(Request $request): string
    {
        return $this->hashSessionId((string) $request->session()->getId());
    }

    public function hashSessionId(string $sessionId): string
    {
        return hash_hmac('sha256', $sessionId, (string) config('app.key'));
    }

    public function touch(Request $request, User $operator): ?PlatformOperatorSession
    {
        if ($operator->tenant_id !== null || ! $this->tableReady()) {
            return null;
        }

        $now = now();
        $hash = $this->currentHash($request);
        $authenticatedAt = (int) $request->session()->get('platform.authenticated_at', 0);
        $startedAt = $authenticatedAt > 0 && $authenticatedAt <= $now->getTimestamp()
            ? $now->copy()->setTimestamp($authenticatedAt)
            : $now;
        $record = PlatformOperatorSession::query()->where('session_hash', $hash)->first();

        if ($record === null) {
            try {
                $record = PlatformOperatorSession::query()->create([
                    'operator_id' => $operator->getKey(),
                    'session_hash' => $hash,
                    'user_agent' => $this->safeUserAgent($request->userAgent()),
                    'started_at' => $startedAt,
                    'last_activity_at' => $now,
                ]);
            } catch (QueryException) {
                // A concurrent request may have created the unique hash first.
                $record = PlatformOperatorSession::query()->where('session_hash', $hash)->first();
                if ($record === null) {
                    throw new \RuntimeException('Sesi operator tidak dapat dicatat.');
                }
            }
        }

        if ((int) $record->operator_id !== (int) $operator->getKey()) {
            if ($record->revoked_at === null) {
                $record->forceFill(['revoked_at' => $now])->save();
            }

            return $record;
        }

        if ($record->revoked_at !== null) {
            return $record;
        }

        $requestTouchAt = (int) $request->session()->get('platform.session_registry_touch_at', 0);
        if ($requestTouchAt <= 0 || $now->getTimestamp() - $requestTouchAt >= 300) {
            PlatformOperatorSession::query()
                ->whereKey($record->getKey())
                ->whereNull('revoked_at')
                ->update([
                    'user_agent' => $this->safeUserAgent($request->userAgent()),
                    'last_activity_at' => $now,
                    'updated_at' => $now,
                ]);
            $record->last_activity_at = $now;
            $request->session()->put('platform.session_registry_touch_at', $now->getTimestamp());
        }

        $this->pruneOldRecords($now);

        return $record;
    }

    public function revokeOtherSessions(User $operator, string $currentHash): int
    {
        return PlatformOperatorSession::query()
            ->where('operator_id', $operator->getKey())
            ->where('session_hash', '!=', $currentHash)
            ->whereNull('revoked_at')
            ->where('started_at', '>=', now()->subHours(8))
            ->where('last_activity_at', '>=', now()->subMinutes(30))
            ->update(['revoked_at' => now(), 'updated_at' => now()]);
    }

    public function revokeSession(User $operator, PlatformOperatorSession $session, string $currentHash): bool
    {
        abort_unless((int) $session->operator_id === (int) $operator->getKey(), 404);
        abort_if(hash_equals((string) $session->session_hash, $currentHash), 422, 'Sesi yang sedang digunakan tidak dapat dicabut dari halaman ini.');

        return PlatformOperatorSession::query()
            ->whereKey($session->getKey())
            ->where('operator_id', $operator->getKey())
            ->where('session_hash', '!=', $currentHash)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'updated_at' => now()]) > 0;
    }

    private function pruneOldRecords(\Illuminate\Support\Carbon $now): void
    {
        if (! Cache::add('platform.operator_sessions.prune_lock', true, now()->addDay())) {
            return;
        }

        PlatformOperatorSession::query()
            ->where('last_activity_at', '<', $now->copy()->subDays(self::SESSION_RECORD_RETENTION_DAYS))
            ->delete();
    }

    private function safeUserAgent(?string $userAgent): ?string
    {
        if (! is_string($userAgent) || $userAgent === '') {
            return null;
        }

        return mb_substr(app(AuditLogger::class)->redactSensitiveString($userAgent), 0, 1000);
    }
}
