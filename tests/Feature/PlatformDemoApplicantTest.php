<?php

namespace Tests\Feature;

use App\Models\PlatformInstitutionLead;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PlatformDemoApplicantService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformDemoApplicantTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenant;

    private string $host;

    private string $central;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions', 'model_has_roles',
            'platform_institution_leads',
        ]);
        $this->truncatePpdbTables([
            'model_has_roles', 'domains', 'tenants', 'users', 'roles', 'permissions',
            'platform_institution_leads',
        ]);

        $this->central = (string) config('tenancy.database.central_connection', 'pgsql');
        $this->tenant = $this->createProvisionedTenant(
            'demo-applicant-'.str()->lower(str()->random(6)),
            'Pesantren Demo Pendaftar',
            'demo-applicant-'.str()->lower(str()->random(6)).'.localhost',
        );
        $this->host = (string) $this->tenant->domains()->where('type', 'subdomain')->value('domain');
        config(['demo.autologin_tenant' => $this->tenant->getTenantKey()]);
    }

    protected function tearDown(): void
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        if (isset($this->tenant)) {
            $this->cleanupProvisionedTenantDatabase((string) $this->tenant->getTenantKey());
        }

        parent::tearDown();
    }

    public function test_pendaftar_mendapatkan_akun_demo_dan_status_tidak_membocorkan_catatan_pusat(): void
    {
        $lead = $this->rejectedLead();
        $service = app(PlatformDemoApplicantService::class);

        $service->provisionFor($lead);

        $user = $this->tenant->run(function () use ($lead): User {
            return User::withoutGlobalScopes()->where('email', $lead->email)->firstOrFail();
        });

        $status = $this->tenant->run(function () use ($service, $user): array {

            $this->assertTrue(Hash::check('kata-sandi-demo-123', (string) $user->getRawOriginal('password')));
            $this->assertTrue($user->hasRole('super_admin'));

            return $service->statusFor($user) ?? [];
        });

        $this->assertSame('rejected', $status['status']);
        $this->assertSame('Ditolak', $status['status_label']);
        $this->assertSame('Alasan yang aman untuk pemohon.', $status['rejection_reason']);
        $this->assertTrue($status['can_resubmit']);
        $this->assertCount(1, $status['history']);
        $this->assertArrayNotHasKey('processed_by_user_id', $status);
        $this->assertArrayNotHasKey('processor', $status);

        $response = $this
            ->actingAs($user)
            ->withHeaders(['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest'])
            ->call('GET', "http://{$this->host}/akun", [], [], [], [
                'HTTP_HOST' => $this->host,
                'SERVER_NAME' => $this->host,
            ]);

        $response->assertInertia(fn ($page) => $page
            ->component('Akun/Profil')
            ->where('application.status', 'rejected')
            ->where('application.rejection_reason', 'Alasan yang aman untuk pemohon.')
        );
    }

    public function test_pendaftaran_publik_tetap_menjadi_konsultasi_saat_flag_demo_lama_aktif(): void
    {
        config(['demo.public_applicant_provisioning' => true]);

        $centralHost = (string) config('tenancy.central_domains.0');
        $email = 'pendaftar-end-to-end-'.str()->lower(str()->random(8)).'@example.test';
        $payload = [
            'organization' => 'Pesantren Demo Langsung',
            'institution_type' => 'Pesantren',
            'contact_name' => 'Pengelola Langsung',
            'email' => $email,
            'whatsapp' => '081234567892',
            'location' => 'Bandung',
            'need' => 'Website dan ruang kerja.',
            'consent' => '1',
            'idempotency_key' => 'registration-demo-'.str()->lower(str()->random(12)),
            'source' => 'website',
        ];

        $response = $this->post("http://{$centralHost}/daftar", $payload);

        $response->assertRedirect(route('public.register'));
        $response->assertSessionHas('reference');
        $response->assertSessionMissing('demo_login_url');

        $lead = PlatformInstitutionLead::on($this->central)
            ->where('email', $email)
            ->firstOrFail();

        $this->assertSame('new', $lead->status);
        $this->assertNull($lead->password_hash);
        $this->tenant->run(function () use ($email): void {
            $this->assertDatabaseMissing('users', ['email' => $email]);
        });
    }

    public function test_pendaftaran_publik_tidak_menyiapkan_demo_saat_flag_lama_nonaktif(): void
    {
        config(['demo.public_applicant_provisioning' => false]);

        $centralHost = (string) config('tenancy.central_domains.0');
        $email = 'pendaftar-gated-'.str()->lower(str()->random(8)).'@example.test';
        $payload = [
            'organization' => 'Pesantren Demo Tergate',
            'institution_type' => 'Pesantren',
            'contact_name' => 'Pengelola Tergate',
            'email' => $email,
            'whatsapp' => '081234567893',
            'location' => 'Bandung',
            'need' => 'Konsultasi website.',
            'consent' => '1',
            'idempotency_key' => 'registration-gated-'.str()->lower(str()->random(12)),
            'source' => 'website',
        ];

        $response = $this->post("http://{$centralHost}/daftar", $payload);

        $response->assertRedirect(route('public.register'));
        $response->assertSessionHas('reference');
        $response->assertSessionMissing('demo_login_url');

        $this->tenant->run(function () use ($email): void {
            $this->assertDatabaseMissing('users', ['email' => $email]);
        });
    }

    public function test_pengajuan_ulang_membuat_versi_baru_idempoten_dan_terisolasi_di_demo(): void
    {
        $lead = $this->rejectedLead();
        $service = app(PlatformDemoApplicantService::class);
        $service->provisionFor($lead);

        $user = $this->tenant->run(fn (): User => User::withoutGlobalScopes()->where('email', $lead->email)->firstOrFail());
        $payload = [
            'organization' => 'Pesantren Demo Pendaftar Diperbaiki',
            'institution_type' => 'Pesantren',
            'contact_name' => 'Pengelola Demo',
            'whatsapp' => '081234567890',
            'location' => 'Bandung Barat',
            'unit_count' => 2,
            'need' => 'Website, PPDB, dan ruang kerja.',
            'idempotency_key' => 'platform-resubmit-'.$lead->getKey(),
        ];

        tenancy()->initialize($this->tenant);
        $response = $this
            ->actingAs($user)
            ->call('POST', "http://{$this->host}/akun/pengajuan-ulang", $payload, [], [], [
                'HTTP_HOST' => $this->host,
                'SERVER_NAME' => $this->host,
            ]);

        $response->assertRedirect();
        tenancy()->end();

        $latest = PlatformInstitutionLead::on($this->central)
            ->where('email', $lead->email)
            ->orderByDesc('id')
            ->firstOrFail();

        $this->assertNotSame($lead->getKey(), $latest->getKey());
        $this->assertSame('new', $latest->status);
        $this->assertSame($lead->getKey(), $latest->previous_lead_id);
        $this->assertSame('Pesantren', $latest->institution_type);
        $this->assertSame($lead->password_hash, $latest->password_hash);

        $status = $this->tenant->run(fn (): array => $service->statusFor($user) ?? []);
        $changes = $status['history'][0]['changes'] ?? [];
        $this->assertTrue($status['is_resubmission']);
        $this->assertTrue($status['history'][0]['is_resubmission']);
        $this->assertSame('Pesantren Demo Pendaftar Diperbaiki', $status['history'][0]['fields'][0]['value']);
        $this->assertArrayNotHasKey('password_hash', $status['history'][0]['fields']);
        $this->assertSame(['organization', 'location', 'need'], array_column($changes, 'field'));
        $this->assertSame('Pesantren Demo Pendaftar', $changes[0]['old']);
        $this->assertSame('Pesantren Demo Pendaftar Diperbaiki', $changes[0]['new']);
        $this->assertArrayNotHasKey('password_hash', $changes[0]);

        // Mengulang request dengan key yang sama tidak membuat versi ketiga.
        tenancy()->initialize($this->tenant);
        $second = $service->resubmit($user, $payload);
        tenancy()->end();

        $this->assertSame($latest->getKey(), $second->getKey());
        $this->assertSame(2, PlatformInstitutionLead::on($this->central)->where('email', $lead->email)->count());
    }

    public function test_tenant_lain_tidak_mendapatkan_status_pengajuan_demo(): void
    {
        $lead = $this->rejectedLead();
        $other = $this->createProvisionedTenant(
            'other-applicant-'.str()->lower(str()->random(6)),
            'Pesantren Lain',
            'other-applicant-'.str()->lower(str()->random(6)).'.localhost',
        );

        $user = $other->run(function () use ($lead, $other): User {
            return User::withoutGlobalScopes()->create([
                'name' => 'Akun Lain',
                'email' => $lead->email,
                'password' => Hash::make('kata-sandi-lain-123'),
                'tenant_id' => $other->getTenantKey(),
            ]);
        });

        $status = $other->run(fn () => app(PlatformDemoApplicantService::class)->statusFor($user));

        $this->assertNull($status);
        $this->cleanupProvisionedTenantDatabase((string) $other->getTenantKey());
    }

    private function rejectedLead(): PlatformInstitutionLead
    {
        return PlatformInstitutionLead::on($this->central)->create([
            'reference' => 'PO-DEMO-'.strtoupper(str()->random(8)),
            'idempotency_key' => 'demo-lead-'.str()->lower(str()->random(12)),
            'organization' => 'Pesantren Demo Pendaftar',
            'institution_type' => 'Pesantren',
            'contact_name' => 'Pengelola Demo',
            'email' => 'pendaftar-demo-'.str()->lower(str()->random(8)).'@example.test',
            'whatsapp' => '081234567890',
            'location' => 'Bandung',
            'unit_count' => 2,
            'need' => 'Website dan ruang kerja.',
            'consent' => true,
            'source' => 'website',
            'status' => 'rejected',
            'rejection_reason' => 'Alasan yang aman untuk pemohon.',
            'rejected_at' => now(),
            'password_hash' => Hash::make('kata-sandi-demo-123'),
        ]);
    }
}
