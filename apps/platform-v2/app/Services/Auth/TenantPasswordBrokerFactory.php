<?php

namespace App\Services\Auth;

use Illuminate\Auth\Passwords\DatabaseTokenRepository;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Creates a password broker bound to the tenant connection active for this request.
 *
 * Laravel caches brokers by name. A cached broker is unsafe for tenant databases
 * because the `tenant` connection is reconfigured between organization requests.
 */
class TenantPasswordBrokerFactory
{
    public function make(): PasswordBroker
    {
        $config = config('auth.passwords.tenant-admins');
        $key = (string) config('app.key');

        if (str_starts_with($key, 'base64:')) {
            $key = (string) base64_decode(substr($key, 7), true);
        }

        $tokens = new DatabaseTokenRepository(
            DB::connection($config['connection'] ?? 'tenant'),
            app('hash'),
            $config['table'],
            $key,
            ($config['expire'] ?? 60) * 60,
            $config['throttle'] ?? 0,
        );

        return new PasswordBroker(
            $tokens,
            Auth::createUserProvider($config['provider']),
            app('events'),
        );
    }
}
