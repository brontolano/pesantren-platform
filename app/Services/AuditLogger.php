<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Contracts\Auth\Authenticatable;

class AuditLogger
{
    private const REDACTED = '[REDACTED]';

    private const USAGE_TOKEN_KEYS = [
        'ai_tokens',
        'central_tokens',
        'completion_tokens',
        'input_token_count',
        'input_tokens',
        'output_token_count',
        'output_tokens',
        'prompt_tokens',
        'token_count',
        'token_usage',
        'tokens_count',
        'tokens_total',
        'tokens_used',
        'total_token_count',
        'total_tokens',
        'unclassified_tokens',
        'independent_tokens',
    ];

    public function log(
        string $action,
        ?Authenticatable $user = null,
        ?object $subject = null,
        array $metadata = [],
    ): AuditLog {
        $userAgent = request()->userAgent();

        return AuditLog::create([
            'tenant_id' => data_get($user, 'tenant_id', tenant('id')),
            'user_id' => $user?->getAuthIdentifier(),
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => ($subject && method_exists($subject, 'getKey')) ? $subject->getKey() : null,
            'ip_address' => request()->ip(),
            'user_agent' => is_string($userAgent) ? $this->redactSensitiveString($userAgent) : null,
            'metadata' => $this->redactMetadata($metadata),
            'created_at' => now(),
        ]);
    }

    public function redactSensitiveString(string $value): string
    {
        return $this->redactText($value);
    }

    /** @param array<array-key, mixed> $metadata
     *  @return array<array-key, mixed>
     */
    private function redactMetadata(array $metadata): array
    {
        $redacted = [];

        foreach ($metadata as $key => $value) {
            $redacted[$key] = $this->isSensitiveKey((string) $key, $value)
                ? self::REDACTED
                : $this->redactValue($value);
        }

        return $redacted;
    }

    private function isSensitiveKey(string $key, mixed $value): bool
    {
        $normalized = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $key) ?? $key, '_'));

        if (in_array($normalized, self::USAGE_TOKEN_KEYS, true) && is_numeric($value)) {
            return false;
        }

        return str_contains($normalized, 'token')
            || preg_match('/(?:password|passwd|secret|api_?key|private_?key|authorization|cookie|credential|signature|otp|recovery_?code|verification_?code|bearer)/', $normalized) === 1;
    }

    private function redactValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return $this->redactMetadata($value);
        }

        if (is_string($value)) {
            return $this->redactText($value);
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        if ($value instanceof \JsonSerializable) {
            return $this->redactValue($value->jsonSerialize());
        }

        if (is_object($value) || is_resource($value)) {
            return self::REDACTED;
        }

        return $value;
    }

    private function redactText(string $value): string
    {
        $patterns = [
            '/-----BEGIN [A-Z0-9 ]*PRIVATE KEY-----[\s\S]*?-----END [A-Z0-9 ]*PRIVATE KEY-----/i' => self::REDACTED,
            '/(?<![A-Za-z0-9_-])eyJ[A-Za-z0-9_-]{8,}\.[A-Za-z0-9_-]{8,}\.[A-Za-z0-9_-]{8,}={0,2}(?![A-Za-z0-9_-])/' => self::REDACTED,
            '/\bBearer\s+[A-Za-z0-9._~+\/=-]+/i' => 'Bearer '.self::REDACTED,
            '/((?:["\']?)(?:password|passwd|secret|api[_-]?key|private[_-]?key|access[_-]?token|refresh[_-]?token|activation[_-]?token|reset[_-]?token|csrf[_-]?token|authorization|cookie|credential|signature|otp|recovery[_-]?code|verification[_-]?code|client[_-]?secret|bearer[_-]?token|token)(?:["\']?)\s*[:=]\s*)(?:"[^"]*"|\'[^\']*\'|[^\s,;]+)/i' => '$1'.self::REDACTED,
            '/([?&](?:password|secret|api[_-]?key|access[_-]?token|refresh[_-]?token|activation[_-]?token|reset[_-]?token|csrf[_-]?token|token)=)[^&\s#]*/i' => '$1'.self::REDACTED,
        ];

        foreach ($patterns as $pattern => $replacement) {
            $value = preg_replace($pattern, $replacement, $value) ?? $value;
        }

        return $value;
    }
}
