<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsurePlatformStepUp;
use App\Models\Tenant;
use App\Models\User;
use Filament\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class MfaConfigurationTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenant;

    private string $testSuffix;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady(['tenants', 'domains']);
        $this->testSuffix = str()->lower(str()->random(8));
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->tenant = $this->createProvisionedTenant("mfa-test-{$this->testSuffix}", 'Tenant MFA Uji', "mfa-test-{$this->testSuffix}.localhost");
    }

    protected function tearDown(): void
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        if (isset($this->tenant)) {
            $this->cleanupProvisionedTenantDatabase($this->tenant->getKey());
        }

        parent::tearDown();
    }

    public function test_platform_panel_uses_email_password_and_has_password_reset_without_mfa(): void
    {
        $panel = Filament::getDefaultPanel();

        $this->assertTrue(Route::has('filament.admin.auth.profile'));
        $this->assertTrue($panel->hasProfile());
        $this->assertTrue($panel->hasPasswordReset());
        $this->assertNotNull($panel->getRequestPasswordResetUrl());
        $this->assertFalse($panel->hasMultiFactorAuthentication());
    }

    public function test_central_operator_can_request_password_reset_email_link(): void
    {
        $operator = User::create([
            'name' => 'Operator Pusat',
            'email' => "operator-reset-{$this->testSuffix}@pesantren.online",
            'password' => 'password',
            'tenant_id' => null,
        ]);
        $operator->assignRole('super_admin');
        Filament::setCurrentPanel('admin');
        Notification::fake();

        Livewire::test(RequestPasswordReset::class)
            ->set('data.email', $operator->email)
            ->call('request');

        Notification::assertSentTo($operator, ResetPasswordNotification::class);
    }

    public function test_tenant_user_cannot_request_central_password_reset_email_link(): void
    {
        $tenantUser = User::create([
            'name' => 'Admin Tenant',
            'email' => "tenant-reset-{$this->testSuffix}@mfa-test-{$this->testSuffix}.localhost",
            'password' => 'password',
            'tenant_id' => $this->tenant->getKey(),
        ]);
        Filament::setCurrentPanel('admin');
        Notification::fake();

        Livewire::test(RequestPasswordReset::class)
            ->set('data.email', $tenantUser->email)
            ->call('request');

        Notification::assertNotSentTo($tenantUser, ResetPasswordNotification::class);
    }

    public function test_central_operator_can_access_platform_without_mfa_setup(): void
    {
        $user = User::create([
            'name' => 'Operator Pusat',
            'email' => "operator-{$this->testSuffix}@pesantren.online",
            'password' => 'password',
            'tenant_id' => null,
        ]);
        $user->assignRole('super_admin');

        $panel = Filament::getDefaultPanel();

        $this->assertNull($user->tenant_id);
        $this->assertTrue($user->canAccessPanel($panel));
        $this->assertFalse($panel->isMultiFactorAuthenticationRequired());
    }

    public function test_platform_step_up_accepts_current_password_without_totp(): void
    {
        $operator = User::create([
            'name' => 'Operator Pusat',
            'email' => "operator-step-up-{$this->testSuffix}@pesantren.online",
            'password' => 'password',
            'tenant_id' => null,
        ]);
        $operator->assignRole('super_admin');

        $response = $this->from('/platform')
            ->actingAs($operator)
            ->post(route('platform.security.step-up.verify'), [
                'current_password' => 'password',
            ]);

        $response->assertRedirect('/platform')
            ->assertSessionHas('platform.step_up_user_id', (string) $operator->getAuthIdentifier())
            ->assertSessionHas(
                'platform.step_up_password_fingerprint',
                EnsurePlatformStepUp::credentialFingerprint((string) $operator->getAuthPassword()),
            );
        $this->assertFalse(session()->has('platform.step_up_totp_fingerprint'));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $operator->getKey(),
            'action' => 'platform.security.step_up.succeeded',
        ]);
    }

    public function test_user_can_toggle_email_mfa_flag(): void
    {
        tenancy()->initialize($this->tenant);

        $user = User::create([
            'name' => 'Admin',
            'email' => "admin2-{$this->testSuffix}@mfa-test-{$this->testSuffix}.localhost",
            'password' => 'password',
        ]);

        $this->assertFalse($user->hasEmailAuthentication());

        $user->toggleEmailAuthentication(true);
        $user->refresh();

        $this->assertTrue($user->hasEmailAuthentication());

        tenancy()->end();
    }
}
