<?php

namespace App\Services\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class ClamAvSupportAttachmentScanner implements SupportAttachmentScanner
{
    public function assertClean(UploadedFile $file): void
    {
        $host = trim((string) config('support.attachments.clamav.host'));
        $port = (int) config('support.attachments.clamav.port', 3310);
        $timeout = (float) config('support.attachments.clamav.timeout', 5);

        if ($host === '' || preg_match('/\A[a-zA-Z0-9.-]+\z/', $host) !== 1 || $port < 1 || $port > 65535 || $timeout <= 0) {
            $this->unavailable('configuration');
        }

        $path = $file->getRealPath();
        if ($path === false || ! is_file($path) || ! is_readable($path)) {
            $this->unavailable('upload');
        }

        $socket = @stream_socket_client("tcp://{$host}:{$port}", $errorCode, $errorMessage, $timeout, STREAM_CLIENT_CONNECT);
        if (! is_resource($socket)) {
            $this->unavailable('connect', $errorCode);
        }

        $stream = @fopen($path, 'rb');
        if (! is_resource($stream)) {
            fclose($socket);
            $this->unavailable('read');
        }

        stream_set_timeout($socket, (int) ceil($timeout));

        try {
            $this->writeAll($socket, "zINSTREAM\0");

            while (! feof($stream)) {
                $chunk = fread($stream, 8192);
                if ($chunk === false) {
                    $this->unavailable('read');
                }

                if ($chunk === '') {
                    continue;
                }

                $this->writeAll($socket, pack('N', strlen($chunk)).$chunk);
            }

            $this->writeAll($socket, pack('N', 0));
            $response = @stream_get_line($socket, 4096, "\0");

            if ($response === false || trim($response) === '') {
                $this->unavailable('response');
            }

            if (preg_match('/:\s*OK\s*\z/i', trim($response)) === 1) {
                return;
            }

            if (preg_match('/:\s*.+\s+FOUND\s*\z/i', trim($response)) === 1) {
                abort(422, 'Lampiran ditolak karena terdeteksi berbahaya.');
            }

            $this->unavailable('scanner-error');
        } catch (HttpExceptionInterface $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            $this->unavailable('protocol');
        } finally {
            fclose($stream);
            fclose($socket);
        }
    }

    /** @param resource $socket */
    private function writeAll($socket, string $data): void
    {
        $offset = 0;
        $length = strlen($data);

        while ($offset < $length) {
            $written = @fwrite($socket, substr($data, $offset));
            if ($written === false || $written === 0) {
                $this->unavailable('write');
            }

            $offset += $written;
        }
    }

    private function unavailable(string $stage, ?int $errorCode = null): never
    {
        Log::warning('Support attachment scanning failed closed.', [
            'stage' => $stage,
            'error_code' => $errorCode,
        ]);

        throw new ServiceUnavailableHttpException(null, 'Lampiran belum dapat diperiksa. Coba kembali nanti.');
    }
}
