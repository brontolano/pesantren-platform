<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Filament\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Auth\Pages\PasswordReset\ResetPassword;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PasswordResetFlowTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenant;

    private User $user;

    private string $tenantId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady(['tenants', 'domains', 'tenant_storage']);
        $this->truncatePpdbTables(['tenant_storage', 'domains', 'tenants']);

        $this->tenantId = 'tenant-reset-'.Str::lower(Str::random(6));
        $host = $this->tenantId.'.localhost';
        $this->tenant = $this->createProvisionedTenant($this->tenantId, 'Tenant Reset', $host);

        tenancy()->initialize($this->tenant);
        $this->user = User::create([
            'name' => 'Reset User',
            'email' => 'reset@'.$host,
            'password' => 'password',
            'tenant_id' => $this->tenant->id,
        ]);
        tenancy()->end();

        // Pengguna yang diuji adalah staf tenant; reset password harus
        // berjalan pada panel tenant (/admin), bukan panel pusat (/platform).
        Filament::setCurrentPanel('tenant');
    }

    protected function tearDown(): void
    {
        tenancy()->end();
        Filament::setCurrentPanel(null);

        $this->cleanupProvisionedTenantDatabase($this->tenantId);

        parent::tearDown();
    }

    public function test_user_can_request_password_reset_link_from_filament_panel(): void
    {
        tenancy()->initialize($this->tenant);
        Notification::fake();

        Livewire::test(RequestPasswordReset::class)
            ->set('data.email', $this->user->email)
            ->call('request');

        Notification::assertSentTo($this->user, ResetPasswordNotification::class);
    }

    public function test_user_can_reset_password_with_valid_token(): void
    {
        tenancy()->initialize($this->tenant);

        $token = Password::broker()->createToken($this->user);

        Livewire::withQueryParams([
            'email' => $this->user->email,
            'token' => $token,
        ])
            ->test(ResetPassword::class)
            ->set('password', 'new-password-123')
            ->set('passwordConfirmation', 'new-password-123')
            ->call('resetPassword');

        $this->user->refresh();

        $this->assertTrue(Hash::check('new-password-123', $this->user->password));
    }
}
