<?php

namespace App\Support;

use LogicException;

final class ProductionRuntimeGuard
{
    /** @return list<string> */
    public function violations(): array
    {
        if (in_array(config('app.env'), ['local', 'testing'], true)) {
            return [];
        }

        $violations = [];
        $appKey = (string) config('app.key', '');
        $decodedKey = str_starts_with($appKey, 'base64:')
            ? base64_decode(substr($appKey, 7), true)
            : $appKey;
        $appUrl = parse_url((string) config('app.url'));
        $mailHost = strtolower((string) config('mail.mailers.smtp.host', ''));
        $mailFrom = (string) config('mail.from.address', '');
        $trustedProxies = config('security.trusted_proxies', []);

        if (config('app.debug') !== false) {
            $violations[] = 'app.debug';
        }
        if (! is_string($decodedKey) || strlen($decodedKey) !== 32) {
            $violations[] = 'app.key';
        }
        if (config('security.platform_mfa_required') !== true) {
            $violations[] = 'security.platform_mfa_required';
        }
        if (config('session.secure') !== true || config('session.http_only') !== true) {
            $violations[] = 'session.secure';
        }
        $appHost = strtolower((string) ($appUrl['host'] ?? ''));
        if (($appUrl['scheme'] ?? null) !== 'https' || in_array($appHost, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($appHost, '.test') || str_ends_with($appHost, '.localhost')) {
            $violations[] = 'app.url';
        }
        if (config('database.connections.central.driver') !== 'pgsql') {
            $violations[] = 'database.connections.central.driver';
        }
        if (strtolower((string) config('database.connections.central.sslmode')) !== 'verify-full') {
            $violations[] = 'database.connections.central.sslmode';
        }
        if (config('session.driver') !== 'database') {
            $violations[] = 'session.driver';
        }
        if (config('queue.default') !== 'database' || ! config('queue.connections.database.after_commit')) {
            $violations[] = 'queue.default';
        }
        if (config('cache.default') !== 'database') {
            $violations[] = 'cache.default';
        }
        if (
            config('mail.default') !== 'smtp'
            || config('mail.mailers.smtp.url') !== null
            || config('mail.mailers.smtp.scheme') !== 'smtps'
            || (int) config('mail.mailers.smtp.port') !== 465
            || $mailHost === ''
            || in_array($mailHost, ['localhost', '127.0.0.1', '::1', 'mailpit'], true)
            || str_ends_with($mailHost, '.test')
            || filter_var($mailFrom, FILTER_VALIDATE_EMAIL) === false
            || str_ends_with(strtolower(substr(strrchr($mailFrom, '@') ?: '', 1)), '.test')
        ) {
            $violations[] = 'mail.default';
        }
        if (! is_array($trustedProxies) || $trustedProxies === [] || array_intersect($trustedProxies, ['*', '**', '0.0.0.0/0', '::/0']) !== []) {
            $violations[] = 'security.trusted_proxies';
        }

        return $violations;
    }

    public function assertSafe(): void
    {
        $violations = $this->violations();

        if ($violations !== []) {
            throw new LogicException('Unsafe non-local runtime configuration: '.implode(', ', $violations));
        }
    }
}
