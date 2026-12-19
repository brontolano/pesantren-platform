<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PlatformOperatorSessionService;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsureCentralPlatformMfa
{
    private const PLATFORM_IDLE_TIMEOUT_SECONDS = 1800;

    private const PLATFORM_ABSOLUTE_TIMEOUT_SECONDS = 28800;

    public function handle(Request $request, Closure $next): Response
    {
        $isCentralHost = in_array($request->getHost(), config('tenancy.central_domains', []), true);
        $isPlatformRequest = $isCentralHost && $request->is('platform', 'platform/*');
        $isCentralLivewireRequest = $isCentralHost && $request->routeIs('*livewire.update', '*livewire.upload-file');

        if (! $isPlatformRequest && ! $isCentralLivewireRequest) {
            return $next($request);
        }

        $user = $request->user();

        if (! $user instanceof User || $user->tenant_id !== null) {
            return $next($request);
        }

        // Filament actions/profile requests arrive through Livewire endpoints,
        // not /platform/*. Include those central-host requests in the same
        // operator session checks without changing unrelated public routes.

        $timeoutResponse = $this->enforcePlatformSessionTimeout($request, $user);
        if ($timeoutResponse !== null) {
            return $timeoutResponse;
        }

        $operatorSession = app(PlatformOperatorSessionService::class)->touch($request, $user);
        if ($operatorSession?->revoked_at !== null) {
            return $this->terminatePlatformSession($request, $user, 'revoked');
        }

        $panel = Filament::getCurrentOrDefaultPanel();
        $hasEnabledMultiFactorProvider = collect($panel->getMultiFactorAuthenticationProviders())
            ->contains(fn ($provider): bool => $provider->isEnabled($user));

        if ($hasEnabledMultiFactorProvider) {
            return $next($request);
        }

        $setupRoute = $panel->getSetUpRequiredMultiFactorAuthenticationRouteName();

        if ($request->routeIs($setupRoute)) {
            return $next($request);
        }

        $setupUrl = $panel->getSetUpRequiredMultiFactorAuthenticationUrl();
        abort_unless(filled($setupUrl), 403);

        if (! $request->isMethodSafe()) {
            redirect()->setIntendedUrl(url('/platform'));
        }

        return redirect()->guest($setupUrl);
    }

    private function enforcePlatformSessionTimeout(Request $request, User $user): ?Response
    {
        $session = $request->session();
        $now = now()->getTimestamp();
        $startedAt = (int) $session->get('platform.authenticated_at', 0);
        $lastActivityAt = (int) $session->get('platform.last_activity_at', 0);

        if ($startedAt <= 0 || $startedAt > $now) {
            $startedAt = $now;
        }
        if ($lastActivityAt <= 0 || $lastActivityAt > $now) {
            $lastActivityAt = $now;
        }

        $reason = $now - $startedAt >= self::PLATFORM_ABSOLUTE_TIMEOUT_SECONDS
            ? 'absolute_timeout'
            : ($now - $lastActivityAt >= self::PLATFORM_IDLE_TIMEOUT_SECONDS ? 'idle_timeout' : null);

        if ($reason !== null) {
            return $this->terminatePlatformSession($request, $user, $reason);
        }

        $session->put('platform.authenticated_at', $startedAt);
        $session->put('platform.last_activity_at', $now);

        return null;
    }

    private function terminatePlatformSession(Request $request, User $user, string $reason): Response
    {
        try {
            app(AuditLogger::class)->log(
                $reason === 'revoked' ? 'platform.session.revoked_access_denied' : 'platform.session.expired',
                $user,
                null,
                [
                    'reason' => $reason,
                    'idle_timeout_seconds' => self::PLATFORM_IDLE_TIMEOUT_SECONDS,
                    'absolute_timeout_seconds' => self::PLATFORM_ABSOLUTE_TIMEOUT_SECONDS,
                ],
            );
        } catch (Throwable) {
            // A failed audit write must not keep an expired or revoked session active.
        }

        $panel = Filament::getCurrentOrDefaultPanel();
        Auth::guard($panel->getAuthGuard())->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to(url('/platform/login'))
            ->with('warning', 'Sesi operator berakhir atau telah dicabut. Masuk kembali untuk melanjutkan.');
    }
}
