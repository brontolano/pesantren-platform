<?php

namespace Tests\Unit;

use App\Services\Auth\TotpService;
use PHPUnit\Framework\TestCase;

class TotpServiceTest extends TestCase
{
    public function test_totp_matches_the_rfc_6238_sha1_example(): void
    {
        $totp = new TotpService;
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertSame('94287082', $totp->codeForCounter($secret, 1, 8));
        $this->assertSame(1, $totp->matchingCounter($secret, '287082', 59));
    }

    public function test_totp_rejects_malformed_codes_and_invalid_secrets(): void
    {
        $totp = new TotpService;

        $this->assertNull($totp->matchingCounter('JBSWY3DPEHPK3PXP', '12AB56', 1_700_000_000));
        $this->expectException(\InvalidArgumentException::class);
        $totp->codeForCounter('INVALID0', 1);
    }
}
