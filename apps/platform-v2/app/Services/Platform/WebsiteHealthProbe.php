<?php

namespace App\Services\Platform;

class WebsiteHealthProbe
{
    public function __construct(private readonly PublicAddressResolver $addresses) {}

    /** @return array{state:string,failure_code:?string,recovery_step:string} */
    public function check(string $host): array
    {
        if (! $this->addresses->isHostname($host)) {
            return $this->failed('website_domain_invalid', 'Periksa kembali alamat domain situs publik.');
        }

        $ips = array_values(array_filter($this->addresses->resolve($host), $this->addresses->isPublicAddress(...)));
        if ($ips === []) {
            return $this->failed('website_dns_unavailable', 'Pastikan DNS domain situs mengarah ke alamat publik yang dapat dijangkau.');
        }

        foreach ($ips as $ip) {
            $target = str_contains($ip, ':') ? '['.$ip.']' : $ip;
            $context = stream_context_create([
                'ssl' => [
                    'peer_name' => $host,
                    'SNI_enabled' => true,
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => false,
                ],
            ]);
            $errorCode = 0;
            $errorMessage = '';
            $socket = @stream_socket_client('tls://'.$target.':443', $errorCode, $errorMessage, 3, STREAM_CLIENT_CONNECT, $context);

            if (! is_resource($socket)) {
                continue;
            }

            stream_set_timeout($socket, 3);
            $request = "GET / HTTP/1.1\r\nHost: {$host}\r\nUser-Agent: PesantrenOnline-Monitor/1.0\r\nAccept: */*\r\nConnection: close\r\n\r\n";
            $written = @fwrite($socket, $request);
            $statusLine = $written === false ? false : @fgets($socket, 512);
            fclose($socket);

            if (is_string($statusLine) && preg_match('/\AHTTP\/\d(?:\.\d)?\s+(\d{3})\b/', $statusLine, $matches) === 1) {
                $status = (int) $matches[1];

                if ($status >= 200 && $status < 300) {
                    return ['state' => 'healthy', 'failure_code' => null, 'recovery_step' => 'Website merespons melalui HTTPS.'];
                }

                if ($status >= 300 && $status < 400) {
                    return ['state' => 'degraded', 'failure_code' => 'website_redirected', 'recovery_step' => 'Periksa tujuan pengalihan domain dan pastikan alamat akhirnya sesuai.'];
                }

                return $this->failed('website_http_error', 'Periksa konfigurasi website dan respons server untuk domain ini.');
            }
        }

        return $this->failed('website_https_unreachable', 'Periksa DNS, sertifikat HTTPS, dan ketersediaan server website.');
    }

    /** @return array{state:string,failure_code:string,recovery_step:string} */
    private function failed(string $failureCode, string $recoveryStep): array
    {
        return ['state' => 'failed', 'failure_code' => $failureCode, 'recovery_step' => $recoveryStep];
    }
}

