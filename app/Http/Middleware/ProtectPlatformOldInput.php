<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Response;

final class ProtectPlatformOldInput
{
    private const CIPHERTEXT_KEY = '_platform_old_input_ciphertext';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('platform', 'platform/*') || ! $request->hasSession()) {
            return $next($request);
        }

        $session = $request->session();
        $ciphertext = $session->pull(self::CIPHERTEXT_KEY);

        if (is_string($ciphertext) && $ciphertext !== '') {
            try {
                $oldInput = json_decode(Crypt::decryptString($ciphertext), true, 512, JSON_THROW_ON_ERROR);
            } catch (DecryptException|\JsonException) {
                $oldInput = null;
            }

            if (is_array($oldInput)) {
                $session->put('_old_input', $oldInput);
            }
        }

        $response = $next($request);
        $oldInput = $session->get('_old_input');
        $newFlashKeys = $session->get('_flash.new', []);

        if (is_array($oldInput) && in_array('_old_input', $newFlashKeys, true)) {
            $session->pull('_old_input');
            $session->flash(
                self::CIPHERTEXT_KEY,
                Crypt::encryptString(json_encode($oldInput, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)),
            );
        } else {
            // Keep reconstructed input available only for the current render.
            $session->forget('_old_input');
        }

        return $response;
    }
}
