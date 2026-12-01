<?php

namespace App\Services\Auth;

use App\Models\PlatformOperator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class PlatformMfaService
{
    public function __construct(private readonly TotpService $totp) {}

    /** @return list<string> */
    public function generateRecoveryCodes(int $count = 10): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $raw = strtoupper(bin2hex(random_bytes(6)));
            $codes[] = implode('-', str_split($raw, 4));
        }

        return $codes;
    }

    public function hashRecoveryCodes(array $codes): array
    {
        return array_map(fn (string $code): string => Hash::make(str_replace('-', '', $code)), $codes);
    }

    public function verifyAndConsume(PlatformOperator $operator, string $submitted): bool
    {
        $code = strtoupper(preg_replace('/[\s-]+/', '', trim($submitted)) ?? '');

        return DB::connection('central')->transaction(function () use ($operator, $code): bool {
            $locked = PlatformOperator::query()->lockForUpdate()->find($operator->getKey());
            if (! $locked?->mfa_enabled || ! $locked->mfa_secret) {
                return false;
            }

            $counter = $this->totp->matchingCounter($locked->mfa_secret, $code);
            if ($counter !== null && ($locked->mfa_last_counter === null || $counter > $locked->mfa_last_counter)) {
                $locked->forceFill(['mfa_last_counter' => $counter])->save();

                return true;
            }

            foreach ($locked->mfa_recovery_codes ?? [] as $index => $hash) {
                if (Hash::check($code, $hash)) {
                    $codes = $locked->mfa_recovery_codes;
                    unset($codes[$index]);
                    $locked->forceFill(['mfa_recovery_codes' => array_values($codes)])->save();

                    return true;
                }
            }

            return false;
        });
    }
}
