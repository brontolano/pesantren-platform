<?php

namespace App\Services\Auth;

use InvalidArgumentException;

final class TotpService
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const PERIOD = 30;

    private const DIGITS = 6;

    public function generateSecret(int $bytes = 20): string
    {
        return $this->base32Encode(random_bytes($bytes));
    }

    public function provisioningUri(string $email, string $secret): string
    {
        $issuer = (string) config('app.name', 'Pesantren.online');
        $label = rawurlencode($issuer.':'.$email);

        return 'otpauth://totp/'.$label.'?'.http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => self::DIGITS,
            'period' => self::PERIOD,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function matchingCounter(string $secret, string $code, ?int $timestamp = null): ?int
    {
        if (! preg_match('/^\d{6}$/', $code)) {
            return null;
        }

        $current = intdiv($timestamp ?? time(), self::PERIOD);
        foreach ([$current, $current - 1, $current + 1] as $counter) {
            if ($counter >= 0 && hash_equals($this->codeForCounter($secret, $counter), $code)) {
                return $counter;
            }
        }

        return null;
    }

    public function codeForCounter(string $secret, int $counter, int $digits = self::DIGITS): string
    {
        if ($counter < 0 || $digits < 6 || $digits > 8) {
            throw new InvalidArgumentException('TOTP counter or digit count is invalid.');
        }

        $key = $this->base32Decode($secret);
        $message = pack('N2', intdiv($counter, 0x100000000), $counter % 0x100000000);
        $hash = hash_hmac('sha1', $message, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $binary = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;
        $modulo = 10 ** $digits;

        return str_pad((string) ($binary % $modulo), $digits, '0', STR_PAD_LEFT);
    }

    private function base32Encode(string $input): string
    {
        $buffer = 0;
        $bits = 0;
        $encoded = '';
        for ($i = 0, $length = strlen($input); $i < $length; $i++) {
            $buffer = ($buffer << 8) | ord($input[$i]);
            $bits += 8;
            while ($bits >= 5) {
                $bits -= 5;
                $encoded .= self::ALPHABET[($buffer >> $bits) & 31];
            }
        }
        if ($bits > 0) {
            $encoded .= self::ALPHABET[($buffer << (5 - $bits)) & 31];
        }

        return $encoded;
    }

    private function base32Decode(string $encoded): string
    {
        $encoded = strtoupper(rtrim(preg_replace('/\s+/', '', $encoded) ?? '', '='));
        if ($encoded === '' || ! preg_match('/^[A-Z2-7]+$/', $encoded)) {
            throw new InvalidArgumentException('TOTP secret is not valid Base32.');
        }

        $buffer = 0;
        $bits = 0;
        $decoded = '';
        for ($i = 0, $length = strlen($encoded); $i < $length; $i++) {
            $value = strpos(self::ALPHABET, $encoded[$i]);
            $buffer = ($buffer << 5) | $value;
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $decoded .= chr(($buffer >> $bits) & 255);
            }
        }

        if ($decoded === '') {
            throw new InvalidArgumentException('TOTP secret is too short.');
        }

        return $decoded;
    }
}
