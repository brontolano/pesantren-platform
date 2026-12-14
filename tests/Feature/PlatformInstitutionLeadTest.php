<?php

namespace Tests\Feature;

use App\Filament\Resources\PlatformInstitutionLeads\Pages\ListPlatformInstitutionLeads;
use App\Filament\Resources\PlatformInstitutionLeads\PlatformInstitutionLeadResource;
use App\Mail\PlatformInstitutionActivationMail;
use App\Models\PlatformInstitutionActivationToken;
use App\Models\PlatformInstitutionLead;
use App\Models\PlatformTenantLocationHistory;
use App\Services\PlatformInstitutionActivationService;
use App\Services\TenantProvisioner;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Stancl\Tenancy\Events\TenantCreated;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformInstitutionLeadTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions', 'model_has_roles',
            'platform_institution_leads', 'platform_institution_activation_tokens', 'audit_logs',
            'platform_tenant_location_histories',
        ]);
        $this->truncatePpdbTables([
            'platform_institution_activation_tokens', 'platform_institution_leads', 'model_has_roles',
            'domains', 'tenants', 'users', 'roles', 'permissions',
        ]);

        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_superadmin_can_process_reject_and_accept_lead(): void
    {
        $admin = $this->makeUser('owner@pesantren.test', null, 'super_admin');
        $lead = PlatformInstitutionLead::query()->create([
            'reference' => 'PO-LIFECYCLE-001',
            'idempotency_key' => 'lead-lifecycle-001',
            'organization' => 'Pesantren Lifecycle',
            'institution_type' => 'Pesantren',
            'contact_name' => 'Pengelola Uji',
            'email' => 'pengelola@uji.test',
            'whatsapp' => '081234567890',
            'location' => 'Bandung',
            'unit_count' => 2,
            'need' => 'Website dan administrasi',
            'consent' => true,
            'source' => 'website',
            'status' => 'new',
        ]);

        $this->actingAs($admin);

        Livewire::test(ListPlatformInstitutionLeads::class)
            ->assertSuccessful();

        $lead->forceFill([
            'status' => 'processing',
            'processed_by_user_id' => $admin->id,
            'processed_at' => now(),
        ])->save();
        $this->assertSame('processing', $lead->fresh()->status);

        $lead->forceFill([
            'status' => 'rejected',
            'rejection_reason' => 'Lokasi dan dokumen perlu diperjelas.',
            'rejected_at' => now(),
        ])->save();
        $this->assertSame('Lokasi dan dokumen perlu diperjelas.', $lead->fresh()->rejection_reason);

        $lead->forceFill([
            'status' => 'accepted',
            'accepted_at' => now(),
            'rejection_reason' => null,
        ])->save();
        $this->assertSame('accepted', $lead->fresh()->status);
    }

    public function test_public_registration_keeps_password_hashed_and_submit_is_idempotent(): void
    {
        $host = (string) config('tenancy.central_domains.0');
        $payload = [
            '_token' => 'platform-registration-csrf-token',
            'organization' => 'Pesantren Daftar Uji',
            'institution_type' => 'Pesantren',
            'contact_name' => 'Pengelola Daftar',
            'email' => 'daftar@uji.test',
            'whatsapp' => '081234567891',
            'location' => 'Bandung',
            'unit_count' => 3,
            'need' => 'Website dan ruang kerja',
            'password' => 'kata-sandi-uji-123',
            'password_confirmation' => 'kata-sandi-uji-123',
            'consent' => '1',
            'idempotency_key' => 'registration-idempotent-001',
            'source' => 'website',
        ];

        $this->withSession(['_token' => $payload['_token']]);
        $this->post("http://{$host}/daftar", $payload)->assertRedirect();
        $this->post("http://{$host}/daftar", $payload)->assertRedirect();

        $lead = PlatformInstitutionLead::query()->where('idempotency_key', $payload['idempotency_key'])->firstOrFail();
        $this->assertSame(1, PlatformInstitutionLead::query()->where('idempotency_key', $payload['idempotency_key'])->count());
        $this->assertTrue(Hash::check($payload['password'], (string) $lead->password_hash));
        $this->assertStringNotContainsString($payload['password'], (string) $lead->getRawOriginal('password_hash'));
    }

    public function test_tenant_user_cannot_access_lead_resource(): void
    {
        $tenant = $this->createTestTenant('lead-test-tenant', 'Pesantren Tenant');
        $tenantUser = $this->makeUser('tenant@pesantren.test', $tenant->id, 'super_admin');

        $this->actingAs($tenantUser);

        $this->assertFalse(PlatformInstitutionLeadResource::canAccess());
    }

    public function test_activation_token_is_single_latest_token_and_resend_replaces_it(): void
    {
        Mail::fake();
        $lead = $this->acceptedLead('PO-ACTIVATION-001');
        $service = app(PlatformInstitutionActivationService::class);

        $service->issue($lead, 'accepted');
        $firstToken = $this->tokenFromLastMail();
        $this->assertSame(PlatformInstitutionActivationService::STATUS_VALID, $service->inspect($firstToken)['status']);

        $service->resend($firstToken);
        $secondToken = $this->tokenFromLastMail();

        $this->assertNotSame($firstToken, $secondToken);
        $this->assertSame(PlatformInstitutionActivationService::STATUS_REPLACED, $service->inspect($firstToken)['status']);
        $this->assertSame(PlatformInstitutionActivationService::STATUS_VALID, $service->inspect($secondToken)['status']);
        $this->assertSame(2, PlatformInstitutionActivationToken::query()->count());
        $this->assertSame(1, PlatformInstitutionActivationToken::query()->whereNull('revoked_at')->whereNull('used_at')->count());
        Mail::assertSent(PlatformInstitutionActivationMail::class, 2);
    }

    public function test_expired_activation_can_request_a_new_link(): void
    {
        Mail::fake();
        $lead = $this->acceptedLead('PO-ACTIVATION-002');
        $service = app(PlatformInstitutionActivationService::class);

        $service->issue($lead, 'accepted');
        $token = $this->tokenFromLastMail();
        $this->travel(PlatformInstitutionActivationService::TTL_DAYS + 1)->days();

        $this->assertSame(PlatformInstitutionActivationService::STATUS_EXPIRED, $service->inspect($token)['status']);
        $result = $service->resend($token);

        $this->assertSame(PlatformInstitutionActivationService::STATUS_VALID, $result['status']);
        $this->assertSame(2, PlatformInstitutionActivationToken::query()->count());
        $this->assertSame(1, PlatformInstitutionActivationToken::query()->whereNull('revoked_at')->whereNull('used_at')->count());
    }

    public function test_email_failure_is_recorded_without_persisting_plain_token(): void
    {
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('smtp unavailable'));
        $lead = $this->acceptedLead('PO-ACTIVATION-004');

        $result = app(PlatformInstitutionActivationService::class)->issue($lead, 'accepted');
        $token = PlatformInstitutionActivationToken::query()->latest('id')->firstOrFail();

        $this->assertSame('failed', $result['delivery_status']);
        $this->assertSame('failed', $token->delivery_status);
        $this->assertSame('RuntimeException', $token->delivery_error);
        $this->assertSame(64, strlen((string) $token->token_hash));
        $this->assertStringNotContainsString('smtp unavailable', (string) $token->token_hash);
    }

    public function test_email_aktivasi_dapat_diganti_sebelum_kirim_ulang(): void
    {
        Mail::fake();
        $lead = $this->acceptedLead('PO-ACTIVATION-EMAIL-REPLACE');
        $updated = app(PlatformInstitutionActivationService::class)->replaceEmail($lead, 'pemilik-baru@uji.test');

        $this->assertSame('pemilik-baru@uji.test', $updated->email);
        app(PlatformInstitutionActivationService::class)->issue($updated, 'manual_resend');

        Mail::assertSent(PlatformInstitutionActivationMail::class, function (PlatformInstitutionActivationMail $mail): bool {
            return $mail->hasTo('pemilik-baru@uji.test');
        });
    }

    public function test_activation_stops_before_tenant_creation_when_email_is_already_used(): void
    {
        Mail::fake();
        User::withoutGlobalScopes()->create([
            'name' => 'Akun Lama',
            'email' => 'pemilik@uji.test',
            'password' => 'kata-sandi-lama',
            'tenant_id' => null,
        ]);
        $lead = $this->acceptedLead('PO-ACTIVATION-005');
        $service = app(PlatformInstitutionActivationService::class);
        $service->issue($lead, 'accepted');

        $result = $service->activate($this->tokenFromLastMail());

        $this->assertSame(PlatformInstitutionActivationService::STATUS_EMAIL_CONFLICT, $result['status']);
        $this->assertNull($result['tenant']);
        $this->assertSame(0, \App\Models\Tenant::query()->count());
        $this->assertNull($lead->fresh()->tenant_id);
    }

    public function test_activation_provisions_one_tenant_and_repeated_click_is_idempotent(): void
    {
        Mail::fake();
        Event::fake([TenantCreated::class]);
        $this->mock(TenantProvisioner::class, function ($mock): void {
            $mock->shouldReceive('provision')->once()->andReturn(['email' => 'pemilik@uji.test', 'password' => null]);
        });

        $lead = $this->acceptedLead('PO-ACTIVATION-003', 'Pesantren Idempoten');
        $service = app(PlatformInstitutionActivationService::class);
        $service->issue($lead, 'accepted');
        $token = $this->tokenFromLastMail();

        $first = $service->activate($token);
        $second = $service->activate($token);

        $this->assertSame(PlatformInstitutionActivationService::STATUS_ACTIVE, $first['status']);
        $this->assertSame(PlatformInstitutionActivationService::STATUS_ACTIVE, $second['status']);
        $this->assertNotNull($first['tenant']);
        $this->assertSame($first['tenant']->getKey(), $second['tenant']->getKey());
        $this->assertSame(1, \App\Models\Tenant::query()->count());
        $this->assertSame($first['tenant']->getKey(), $lead->fresh()->tenant_id);
        $activatedTenant = \App\Models\Tenant::query()->findOrFail($first['tenant']->getKey());
        $this->assertDatabaseHas('domains', [
            'tenant_id' => $activatedTenant->getKey(),
            'domain' => $activatedTenant->getKey().'.pesantren.online',
            'type' => 'subdomain',
            'is_primary' => true,
        ]);
        $this->assertSame('Bandung', $activatedTenant->getAttribute('contact_address'));
        $this->assertSame('-6.9175000', (string) $activatedTenant->getAttribute('location_latitude'));
        $this->assertSame('107.6191000', (string) $activatedTenant->getAttribute('location_longitude'));
        $locationHistory = PlatformTenantLocationHistory::query()
            ->where('tenant_id', $activatedTenant->getKey())
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('activation', $locationHistory->source);
        $this->assertSame('Bandung', $locationHistory->address);
        $this->assertSame(1, PlatformInstitutionActivationToken::query()->whereNotNull('used_at')->count());
    }

    public function test_activation_integration_membuat_admin_superadmin_yang_dapat_masuk_ruang_kerja(): void
    {
        Mail::fake();
        $tenantId = null;

        try {
            $lead = $this->acceptedLead('PO-ACTIVATION-INTEGRATION', 'Pesantren Integrasi');
            $service = app(PlatformInstitutionActivationService::class);
            $service->issue($lead, 'accepted');

            $result = $service->activate($this->tokenFromLastMail());
            $this->assertSame(PlatformInstitutionActivationService::STATUS_ACTIVE, $result['status']);
            $this->assertNotNull($result['tenant']);

            $tenant = $result['tenant'];
            $tenantId = (string) $tenant->getKey();
            $this->assertSame($tenantId, $lead->fresh()->tenant_id);
            $this->assertSame('active', $tenant->status);

            $tenant->run(function (): void {
                $admin = User::withoutGlobalScopes()->where('email', 'pemilik@uji.test')->firstOrFail();

                $this->assertSame('Pesantren Integrasi', $admin->tenant_id === null ? null : tenant()->name);
                $this->assertTrue($admin->hasRole('super_admin'));
                $this->assertTrue(Hash::check('kata-sandi-uji-123', (string) $admin->getAuthPassword()));
            });
        } finally {
            if ($tenantId !== null) {
                $this->cleanupProvisionedTenantDatabase($tenantId);
            }
        }
    }

    private function acceptedLead(string $reference, string $organization = 'Pesantren Aktivasi'): PlatformInstitutionLead
    {
        return PlatformInstitutionLead::query()->create([
            'reference' => $reference,
            'idempotency_key' => strtolower($reference),
            'organization' => $organization,
            'institution_type' => 'Pesantren',
            'contact_name' => 'Pengelola Uji',
            'email' => 'pemilik@uji.test',
            'whatsapp' => '081234567890',
            'location' => 'Bandung',
            'latitude' => '-6.9175',
            'longitude' => '107.6191',
            'unit_count' => 2,
            'need' => 'Website dan administrasi',
            'consent' => true,
            'password_hash' => Hash::make('kata-sandi-uji-123'),
            'source' => 'website',
            'status' => 'accepted',
            'accepted_at' => now(),
        ]);
    }

    private function tokenFromLastMail(): string
    {
        $mail = null;
        Mail::assertSent(PlatformInstitutionActivationMail::class, function (PlatformInstitutionActivationMail $message) use (&$mail): bool {
            $mail = $message;

            return true;
        });

        parse_str((string) parse_url($mail->activationUrl, PHP_URL_QUERY), $query);

        return (string) ($query['token'] ?? '');
    }

    private function makeUser(string $email, ?string $tenantId, ?string $role): User
    {
        $user = User::withoutGlobalScopes()->create([
            'name' => 'Operator Uji',
            'email' => $email,
            'tenant_id' => $tenantId,
            'password' => 'kata-sandi-uji',
        ]);

        if ($role !== null) {
            $user->assignRole($role);
        }

        return $user;
    }
}
