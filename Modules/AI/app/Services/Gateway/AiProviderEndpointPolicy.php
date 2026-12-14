<?php

namespace Modules\AI\Services\Gateway;

/**
 * Kebijakan endpoint provider AI pusat dan provider mandiri tenant.
 *
 * Endpoint bukan input publik: hanya konfigurasi platform yang boleh memilih
 * host. Allowlist tetap diwajibkan agar perubahan konfigurasi tidak berubah
 * menjadi request arbitrary dari worker aplikasi.
 */
final class AiProviderEndpointPolicy
{
    /** @return array{allowed: bool, reason: string} */
    public function check(string $endpoint): array
    {
        return $this->evaluate($endpoint, [
            'allowed_hosts' => config('ai.gateway.tenant_provider.allowed_hosts', []),
            'allow_http' => (bool) config('ai.gateway.tenant_provider.allow_http', false),
            'allow_private_hosts' => false,
        ]);
    }

    /** @return array{allowed: bool, reason: string} */
    public function checkCentral(string $endpoint): array
    {
        return $this->evaluate($endpoint, [
            'allowed_hosts' => config('ai.central_provider.allowed_hosts', []),
            'allow_http' => (bool) config('ai.central_provider.allow_http', false),
            'allow_private_hosts' => (bool) config('ai.central_provider.allow_private_hosts', false),
        ]);
    }

    /** @return array{allowed: bool, reason: string} */
    private function evaluate(string $endpoint, array $policy): array
    {
        $endpoint = trim($endpoint);

        if ($endpoint === '' || preg_match('/[\x00-\x20\x7f]/', $endpoint) === 1) {
            return $this->deny('Endpoint kosong atau memuat karakter kontrol.');
        }

        $parts = parse_url($endpoint);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return $this->deny('Endpoint harus berupa URL dengan scheme dan host.');
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return $this->deny('Endpoint hanya boleh memakai HTTP atau HTTPS.');
        }

        if ($scheme === 'http' && ! (bool) ($policy['allow_http'] ?? false)) {
            return $this->deny('HTTP hanya boleh diaktifkan eksplisit untuk jaringan internal.');
        }

        if (array_key_exists('user', $parts)
            || array_key_exists('pass', $parts)
            || array_key_exists('query', $parts)
            || array_key_exists('fragment', $parts)) {
            return $this->deny('Endpoint tidak boleh memuat userinfo, query, atau fragment.');
        }

        $host = strtolower(rtrim((string) $parts['host'], '.'));
        if ($host === '') {
            return $this->deny('Host endpoint tidak valid.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            if (! (bool) ($policy['allow_private_hosts'] ?? false)) {
                return $this->deny('IP privat atau reserved tidak boleh dipakai sebagai endpoint.');
            }
        }

        if (! $this->hostAllowed($host, (array) ($policy['allowed_hosts'] ?? []))) {
            return $this->deny('Host endpoint belum masuk allowlist platform.');
        }

        return ['allowed' => true, 'reason' => 'Endpoint diizinkan oleh kebijakan platform.'];
    }

    public function allows(string $endpoint): bool
    {
        return $this->check($endpoint)['allowed'];
    }

    /** @return array{allowed: bool, reason: string} */
    private function deny(string $reason): array
    {
        return ['allowed' => false, 'reason' => $reason];
    }

    private function hostAllowed(string $host, array $allowedHosts): bool
    {
        if (! is_array($allowedHosts) || $allowedHosts === []) {
            return false;
        }

        foreach ($allowedHosts as $allowed) {
            $allowed = strtolower(rtrim(trim((string) $allowed), '.'));
            if ($allowed === '') {
                continue;
            }

            if (str_starts_with($allowed, '*.')) {
                $suffix = substr($allowed, 2);
                if ($suffix !== '' && $host !== $suffix && str_ends_with($host, '.'.$suffix)) {
                    return true;
                }
                continue;
            }

            if ($host === $allowed) {
                return true;
            }
        }

        return false;
    }
}
