<?php

namespace Tests\Feature;

use App\Models\PlatformOperator;
use App\Services\Auth\PlatformMfaService;
use App\Services\Auth\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlatformMfaTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_operator_can_enroll_totp_and_receive_recovery_codes_once(): void
    {
        config(['security.platform_mfa_required' => true]);
        $operator = $this->operator();

        $this->actingAs($operator, 'platform')
            ->get(route('platform.dashboard'))
            ->assertRedirect(route('platform.security.mfa'));

        $this->actingAs($operator, 'platform')
            ->post(route('platform.security.mfa.start'), ['password' => 'correct-password'])
            ->assertRedirect(route('platform.security.mfa'));

        $secret = (string) $this->app['session.store']->get('platform_mfa_enrollment_secret');
        $code = app(TotpService::class)->codeForCounter($secret, intdiv(time(), 30));
        $this->actingAs($operator, 'platform')
            ->post(route('platform.security.mfa.confirm'), ['code' => $code])
            ->assertRedirect(route('platform.security.mfa'));

        $enabled = $operator->fresh();
        $this->assertTrue($enabled->mfa_enabled);
        $this->assertSame($secret, $enabled->mfa_secret);
        $this->assertNotSame($secret, DB::connection('central')->table('platform_operators')->where('id', $operator->id)->value('mfa_secret'));
        $this->assertCount(10, $this->app['session.store']->get('platform_mfa_recovery_codes_once'));

        $this->actingAs($enabled, 'platform')
            ->get(route('platform.security.mfa'))
            ->assertOk()
            ->assertSee('Simpan kode pemulihan');
        $this->assertNull($this->app['session.store']->get('platform_mfa_recovery_codes_once'));
    }

    public function test_login_requires_a_fresh_totp_code_and_rejects_reuse(): void
    {
        $totp = app(TotpService::class);
        $secret = 'JBSWY3DPEHPK3PXP';
        $operator = $this->operator([
            'mfa_enabled' => true,
            'mfa_secret' => $secret,
            'mfa_last_counter' => null,
            'mfa_recovery_codes' => [],
        ]);

        $this->post(route('platform.login.store'), ['email' => $operator->email, 'password' => 'correct-password'])
            ->assertRedirect(route('platform.mfa.challenge'));
        $this->assertGuest('platform');
        $this->get(route('platform.dashboard'))->assertRedirect(route('platform.login'));

        $counter = intdiv(time(), 30);
        $code = $totp->codeForCounter($secret, $counter);
        $this->post(route('platform.mfa.challenge.store'), ['code' => $code])
            ->assertRedirect(route('platform.dashboard'));
        $this->assertAuthenticatedAs($operator, 'platform');
        $this->get(route('platform.dashboard'))->assertOk();

        $this->post(route('platform.logout'))->assertRedirect(route('platform.login'));
        $this->post(route('platform.login.store'), ['email' => $operator->email, 'password' => 'correct-password'])
            ->assertRedirect(route('platform.mfa.challenge'));
        $this->post(route('platform.mfa.challenge.store'), ['code' => $code])
            ->assertSessionHasErrors('code');
        $this->assertGuest('platform');
    }

    public function test_recovery_codes_are_single_use(): void
    {
        $operator = $this->operator();
        $mfa = app(PlatformMfaService::class);
        $codes = $mfa->generateRecoveryCodes();
        $operator->forceFill([
            'mfa_enabled' => true,
            'mfa_secret' => 'JBSWY3DPEHPK3PXP',
            'mfa_recovery_codes' => $mfa->hashRecoveryCodes($codes),
        ])->save();

        $this->assertTrue($mfa->verifyAndConsume($operator, $codes[0]));
        $this->assertFalse($mfa->verifyAndConsume($operator->fresh(), $codes[0]));
        $this->assertCount(9, $operator->fresh()->mfa_recovery_codes);
    }

    public function test_mfa_cannot_be_disabled_when_platform_policy_requires_it(): void
    {
        config(['security.platform_mfa_required' => true]);
        $operator = $this->operator([
            'mfa_enabled' => true,
            'mfa_secret' => 'JBSWY3DPEHPK3PXP',
        ]);

        $this->actingAs($operator, 'platform')
            ->post(route('platform.security.mfa.disable'), ['password' => 'correct-password', 'code' => '123456'])
            ->assertForbidden();
    }

    private function operator(array $attributes = []): PlatformOperator
    {
        return PlatformOperator::query()->create(array_merge([
            'name' => 'Operator Uji',
            'email' => 'operator-'.bin2hex(random_bytes(3)).'@example.test',
            'password' => 'correct-password',
            'is_active' => true,
            'mfa_enabled' => false,
        ], $attributes));
    }
}
