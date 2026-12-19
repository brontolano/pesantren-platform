<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

class PlatformLogin extends BaseLogin
{
    protected static string $layout = 'filament-panels::components.layout.base';

    protected string $view = 'filament.pages.auth.platform-login';

    public function authenticate(): ?LoginResponse
    {
        // Sesi operator pusat tidak boleh memakai cookie remember-me berdurasi panjang.
        $this->data = array_merge($this->data ?? [], ['remember' => false]);

        $email = Str::lower(trim((string) data_get($this->data, 'email')));
        $component = self::class.'|account:unknown';

        if ($email !== '') {
            $component = self::class.'|account:'.hash('sha256', $email);
        }

        try {
            // Tambahkan limit per akun+IP. Login Filament tetap menjalankan
            // limit bawaan per IP di parent::authenticate().
            $this->rateLimit(5, 60, 'authenticate', $component);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $response = parent::authenticate();

        if (($response !== null) && ($email !== '')) {
            $authenticatedAt = now()->getTimestamp();
            request()->session()->put('platform.authenticated_at', $authenticatedAt);
            request()->session()->put('platform.last_activity_at', $authenticatedAt);
            $this->clearRateLimiter('authenticate', $component);
        }

        return $response;
    }
}
