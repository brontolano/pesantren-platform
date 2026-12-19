<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Str;

final class EnsurePlatformStepUp
{
    public const VALIDITY_SECONDS = 300;

    public function handle(Request $request, Closure $next): Response
    {
        $operator = $request->user();
        abort_unless($operator instanceof User && $operator->tenant_id === null, 403);

        $session = $request->session();
        $boundOperatorId = (string) $session->get('platform.step_up_user_id', '');
        $expiresAt = (int) $session->get('platform.step_up_expires_at', 0);
        $passwordFingerprint = self::credentialFingerprint((string) $operator->getAuthPassword());
        $hasTotp = $operator instanceof HasAppAuthentication
            && AppAuthentication::make()->isEnabled($operator)
            && filled($operator->getAppAuthenticationSecret());
        $totpFingerprint = $hasTotp
            ? self::credentialFingerprint((string) $operator->getAppAuthenticationSecret())
            : '';

        if ($hasTotp
            && $boundOperatorId === (string) $operator->getAuthIdentifier()
            && $expiresAt > now()->getTimestamp()
            && hash_equals((string) $session->get('platform.step_up_password_fingerprint', ''), $passwordFingerprint)
            && hash_equals((string) $session->get('platform.step_up_totp_fingerprint', ''), $totpFingerprint)) {
            return $next($request);
        }

        $session->forget([
            'platform.step_up_user_id',
            'platform.step_up_expires_at',
            'platform.step_up_password_fingerprint',
            'platform.step_up_totp_fingerprint',
        ]);

        $referer = $request->headers->get('referer');
        $target = $request->routeIs('platform.audit.export')
            ? route('platform.audit.index')
            : url('/platform');
        $refererParts = is_string($referer) ? parse_url($referer) : false;

        if (is_array($refererParts)
            && strtolower((string) ($refererParts['host'] ?? '')) === strtolower($request->getHost())
            && (int) ($refererParts['port'] ?? (($refererParts['scheme'] ?? '') === 'https' ? 443 : 80)) === (int) $request->getPort()) {
            $refererPath = (string) ($refererParts['path'] ?? '/');
            $refererQuery = isset($refererParts['query']) ? '?'.$refererParts['query'] : '';
            $requestPath = $request->getPathInfo().($request->getQueryString() ? '?'.$request->getQueryString() : '');

            if ($refererPath.$refererQuery !== $requestPath) {
                $target = url($refererPath.$refererQuery);
            }
        }

        return redirect()->to($target)->with('platform_step_up_challenge', (string) Str::uuid());
    }

    public static function credentialFingerprint(string $credential): string
    {
        return hash_hmac('sha256', $credential, (string) config('app.key'));
    }
}
