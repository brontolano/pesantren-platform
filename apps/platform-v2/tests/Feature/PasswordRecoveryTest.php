<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\PlatformOperator;
use App\Models\TenantAdmin;
use App\Models\TenantDomain;
use App\Notifications\PasswordResetLinkNotification;
use App\Services\Provisioning\TenantDatabaseProvisioner;
use App\Services\Tenancy\TenantConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Support\FakeTenantDatabaseProvisioner;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private array $tenantDirectories = [];

    protected function tearDown(): void
    {
        foreach (array_unique($this->tenantDirectories) as $directory) {
            File::deleteDirectory($directory);
        }

        parent::tearDown();
    }

    public function test_platform_password_recovery_is_generic_one_time_and_rejects_old_sessions(): void
    {
        Notification::fake();
        $operator = PlatformOperator::query()->create([
            'name' => 'Operator Pemulihan',
            'email' => 'operator-reset@example.test',
            'password' => 'password-lama-yang-panjang',
            'is_active' => true,
        ]);
        $genericMessage = 'Jika alamat email terdaftar, tautan pemulihan akan dikirim. Periksa kotak masuk Anda.';

        $this->post(route('platform.password.email'), ['email' => $operator->email])
            ->assertRedirect()->assertSessionHas('status', $genericMessage);
        $this->post(route('platform.password.email'), ['email' => 'tidak-terdaftar@example.test'])
            ->assertRedirect()->assertSessionHas('status', $genericMessage);
        Notification::assertSentTo($operator, PasswordResetLinkNotification::class);
        $notification = Notification::sent($operator, PasswordResetLinkNotification::class)->first();
        $this->assertSame('127.0.0.1', parse_url($notification->toMail($operator)->actionUrl, PHP_URL_HOST));
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $operator->email], 'central');

        $this->get(route('platform.password.reset', ['token' => $notification->token, 'email' => $operator->email]))
            ->assertOk()->assertSee('Atur kata sandi baru');

        $this->actingAs($operator, 'platform')->get('/platform')->assertOk();
        auth('platform')->logout();

        $this->post(route('platform.password.update'), [
            'token' => $notification->token,
            'email' => $operator->email,
            'password' => 'password-baru-yang-panjang-123',
            'password_confirmation' => 'password-baru-yang-panjang-123',
        ])->assertRedirect(route('platform.login'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('password-baru-yang-panjang-123', $operator->fresh()->password));
        $this->assertSame(2, $operator->fresh()->access_version);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $operator->email], 'central');
        $this->post(route('platform.password.update'), [
            'token' => $notification->token,
            'email' => $operator->email,
            'password' => 'password-ketiga-yang-panjang-123',
            'password_confirmation' => 'password-ketiga-yang-panjang-123',
        ])->assertSessionHasErrors('email');

        $this->actingAs($operator->fresh(), 'platform')
            ->get('/platform')
            ->assertRedirect(route('platform.login'));
    }

    public function test_tenant_password_tokens_are_stored_and_used_only_on_their_tenant_domain(): void
    {
        Notification::fake();
        $first = $this->readyOrganization('pemulihan-satu.test');
        $second = $this->readyOrganization('pemulihan-dua.test');
        $firstAdmin = $this->createTenantAdmin($first, 'admin@pemulihan.test');
        $secondAdmin = $this->createTenantAdmin($second, 'admin@pemulihan.test');
        $genericMessage = 'Jika alamat email terdaftar, tautan pemulihan akan dikirim. Periksa kotak masuk Anda.';

        $this->post('http://'.$first->canonical_domain.'/pondok/password/email', ['email' => $firstAdmin->email])
            ->assertRedirect()->assertSessionHas('status', $genericMessage);
        Notification::assertSentTo($firstAdmin, PasswordResetLinkNotification::class);
        $notification = Notification::sent($firstAdmin, PasswordResetLinkNotification::class)->first();
        $this->assertSame($first->canonical_domain, parse_url($notification->toMail($firstAdmin)->actionUrl, PHP_URL_HOST));

        $connections = app(TenantConnection::class);
        $connections->forOrganization($first);
        try {
            $this->assertDatabaseHas('password_reset_tokens', ['email' => $firstAdmin->email], 'tenant');
        } finally {
            $connections->clear();
        }
        $this->post('http://'.$second->canonical_domain.'/pondok/password/reset', [
            'token' => $notification->token,
            'email' => $secondAdmin->email,
            'password' => 'kata-sandi-baru-tenant-123',
            'password_confirmation' => 'kata-sandi-baru-tenant-123',
        ])->assertSessionHasErrors('email');

        $this->get('http://'.$first->canonical_domain.'/pondok/password/reset/'.$notification->token.'?email='.urlencode($firstAdmin->email))
            ->assertOk()->assertSee('Atur kata sandi baru');
        $this->actingAs($firstAdmin, 'tenant')->withSession(['tenant_context_id' => $first->id])
            ->get('http://'.$first->canonical_domain.'/pondok/beranda')->assertOk();
        auth('tenant')->logout();

        $this->post('http://'.$first->canonical_domain.'/pondok/password/reset', [
            'token' => $notification->token,
            'email' => $firstAdmin->email,
            'password' => 'kata-sandi-baru-tenant-123',
            'password_confirmation' => 'kata-sandi-baru-tenant-123',
        ])->assertRedirect(route('tenant.login'))->assertSessionHas('success');

        $this->assertTenantPassword($first, $firstAdmin->getKey(), 'kata-sandi-baru-tenant-123');
        $this->assertTenantPassword($second, $secondAdmin->getKey(), 'kata-sandi-lama-tenant-123');

        $connections->forOrganization($first);
        try {
            $updatedAdmin = TenantAdmin::query()->findOrFail($firstAdmin->getKey());
        } finally {
            $connections->clear();
        }

        $this->actingAs($updatedAdmin, 'tenant')->withSession(['tenant_context_id' => $first->id])
            ->get('http://'.$first->canonical_domain.'/pondok/beranda')
            ->assertRedirect(route('tenant.login'));
    }

    private function readyOrganization(string $domain): Organization
    {
        $organization = Organization::query()->create([
            'name' => 'Pondok '.str_replace('.test', '', $domain),
            'slug' => str_replace('.', '-', $domain),
            'organization_type' => 'pesantren',
            'canonical_domain' => $domain,
            'first_admin_email' => 'admin@'.$domain,
            'setup_state' => 'ready',
            'service_state' => 'active',
        ]);
        TenantDomain::query()->create([
            'organization_id' => $organization->id,
            'domain' => $domain,
            'is_canonical' => true,
            'verified_at' => now(),
        ]);

        $provisioner = new FakeTenantDatabaseProvisioner;
        $this->app->instance(TenantDatabaseProvisioner::class, $provisioner);
        $provisioner->provision($organization);
        $ready = $organization->fresh();
        $this->tenantDirectories[] = dirname($ready->tenant_database_name);

        return $ready;
    }

    private function createTenantAdmin(Organization $organization, string $email): TenantAdmin
    {
        $connections = app(TenantConnection::class);
        $connections->forOrganization($organization);
        try {
            return TenantAdmin::query()->create([
                'name' => 'Admin Pemulihan',
                'email' => $email,
                'password' => 'kata-sandi-lama-tenant-123',
                'is_active' => true,
            ]);
        } finally {
            $connections->clear();
        }
    }

    private function assertTenantPassword(Organization $organization, int $adminId, string $password): void
    {
        $connections = app(TenantConnection::class);
        $connections->forOrganization($organization);
        try {
            $admin = TenantAdmin::query()->findOrFail($adminId);
            $this->assertTrue(Hash::check($password, $admin->password));
        } finally {
            $connections->clear();
        }
    }
}
