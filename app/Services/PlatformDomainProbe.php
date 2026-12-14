<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Probe read-only untuk satu domain publik tenant.
 *
 * Probe sengaja dipisahkan dari lifecycle/incident service agar scheduler dapat
 * diuji dengan fake tanpa melakukan request DNS, TLS, atau HTTP nyata.
 */
class PlatformDomainProbe
{
    /** @return array<string, mixed> */
    public function probe(string $domain): array
    {
        $host = strtolower(trim($domain));
        $dns = $this->resolveDns($host);
        $certificate = $this->inspectCertificate($host);
        $responseMs = null;
        $httpStatus = null;
        $accessible = false;
        $error = null;

        if ($certificate['ok'] !== false) {
            try {
                $started = hrtime(true);
                $response = Http::timeout((float) config('platform.domain_monitoring.timeout_seconds', 8))
                    ->connectTimeout((float) config('platform.domain_monitoring.connect_timeout_seconds', 3))
                    ->get("https://{$host}/");
                $responseMs = (int) round((hrtime(true) - $started) / 1_000_000);
                $httpStatus = $response->status();
                // Redirect, client error, and successful responses all prove
                // that the public site is reachable. A 5xx response is an
                // application outage rather than a healthy public endpoint.
                $accessible = $httpStatus >= 200 && $httpStatus < 500;
                if (! $accessible) {
                    $error = 'HTTP '.$httpStatus;
                }
            } catch (Throwable $exception) {
                $error = $exception->getMessage();
            }
        } else {
            $error = $certificate['error'] ?? 'Sertifikat HTTPS tidak dapat diverifikasi.';
        }

        return [
            'domain' => $host,
            'dns_ok' => $dns['ok'],
            'dns_addresses' => $dns['addresses'],
            'dns_expected_addresses' => $dns['expected_addresses'],
            'https_ok' => $certificate['ok'],
            'https_expires_at' => $certificate['expires_at'],
            'accessible' => $accessible,
            'http_status' => $httpStatus,
            'response_ms' => $responseMs,
            'error' => $error,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    /** @return array{ok: bool, addresses: list<string>, expected_addresses: list<string>} */
    protected function resolveDns(string $host): array
    {
        $addresses = [];
        foreach (@dns_get_record($host, DNS_A | DNS_AAAA) ?: [] as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;
            if (is_string($address) && $address !== '') {
                $addresses[] = $address;
            }
        }
        $addresses = array_values(array_unique($addresses));
        $expected = array_values(array_filter((array) config('platform.domain_monitoring.expected_ips', [])));

        return [
            'ok' => $addresses !== [] && ($expected === [] || array_intersect($addresses, $expected) !== []),
            'addresses' => $addresses,
            'expected_addresses' => $expected,
        ];
    }

    /** @return array{ok: bool|null, expires_at: ?Carbon, error: ?string} */
    protected function inspectCertificate(string $host): array
    {
        if (! (bool) config('platform.domain_monitoring.verify_tls', true)) {
            return ['ok' => null, 'expires_at' => null, 'error' => null];
        }

        $context = stream_context_create([
            'ssl' => [
                'capture_peer_cert' => true,
                'verify_peer' => true,
                'verify_peer_name' => true,
                'SNI_enabled' => true,
                'peer_name' => $host,
            ],
        ]);
        $client = @stream_socket_client(
            "ssl://{$host}:443",
            $errno,
            $errstr,
            (float) config('platform.domain_monitoring.connect_timeout_seconds', 3),
            STREAM_CLIENT_CONNECT,
            $context,
        );

        if (! is_resource($client)) {
            return ['ok' => false, 'expires_at' => null, 'error' => $errstr !== '' ? $errstr : "TLS {$errno}"];
        }

        $params = stream_context_get_params($client);
        fclose($client);
        $certificate = $params['options']['ssl']['peer_certificate'] ?? null;
        $parsed = $certificate !== null ? @openssl_x509_parse($certificate) : false;
        $expiresAt = is_array($parsed) && isset($parsed['validTo_time_t'])
            ? Carbon::createFromTimestamp((int) $parsed['validTo_time_t'])
            : null;

        return [
            'ok' => $expiresAt !== null && $expiresAt->isFuture(),
            'expires_at' => $expiresAt,
            'error' => $expiresAt === null ? 'Sertifikat TLS tidak memiliki tanggal berlaku yang dapat dibaca.' : null,
        ];
    }
}
