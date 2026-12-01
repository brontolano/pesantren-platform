<?php

namespace Tests\Feature;

use App\Models\DonationBankAccount;
use App\Models\DonationRequest;
use App\Models\Organization;
use App\Models\PlatformOperator;
use App\Models\TenantAdmin;
use App\Models\TenantDomain;
use App\Services\Platform\DonationSettingsService;
use App\Services\Provisioning\TenantDatabaseProvisioner;
use App\Services\Tenancy\TenantConnection;
use App\Support\PlatformAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeTenantDatabaseProvisioner;
use Tests\TestCase;

class PlatformDonationTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_transfer_is_reported_by_tenant_and_confirmed_by_a_different_operator(): void
    {
        Storage::fake('public');
        $owner = $this->operator('owner', 'donation-owner@example.test');
        $creator = $this->operator('operations', 'donation-creator@example.test');
        $organization = $this->readyOrganization('donasi-pesantren.test', 'Pondok Donasi Fiktif');

        $this->asPlatform($owner)->post($this->centralRoute('platform.donations.banks.store'), [
            'bank_name' => 'Bank Syariah Indonesia',
            'account_name' => 'Yayasan Uji',
            'account_number' => '1234 5678 90',
            'instructions' => 'Cantumkan nama pesantren bila memungkinkan.',
            'sort_order' => 0,
            'logo' => UploadedFile::fake()->image('bank-syariah.png', 200, 100),
        ])->assertRedirect();

        $account = DonationBankAccount::query()->firstOrFail();
        $this->assertSame('1234567890', $account->account_number);
        $this->assertNotNull($account->logo_path);
        Storage::disk('public')->assertExists($account->logo_path);

        $this->asPlatform($creator);
        $this->assertAuthenticatedAs($creator, 'platform');
        $requestResponse = $this->post($this->centralRoute('platform.donations.requests.store'), [
            'organization_id' => $organization->id,
            'suggested_amount' => 100000,
            'message' => 'Dukungan sukarela untuk operasional platform.',
        ]);
        $requestResponse->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(
            'Permintaan donasi sukarela dibuat. Layanan pesantren tidak berubah jika permintaan ini tidak dibayar.',
            session('success'),
            'Unexpected donation request redirect: '.$requestResponse->headers->get('Location').' '.json_encode(session()->all()),
        );

        $donationRequest = DonationRequest::query()->firstOrFail();
        $this->assertSame('pending', $donationRequest->status);
        $this->assertSame(100000, $donationRequest->suggested_amount);
        $this->assertNull($donationRequest->confirmed_amount);
        $this->assertSame($creator->id, $donationRequest->requested_by);
        $this->assertSame('active', $organization->fresh()->service_state);

        $this->createTenantAdmin($organization, 'admin@donasi-pesantren.test');
        $this->tenantLogin($organization, 'admin@donasi-pesantren.test');
        $this->get('http://'.$organization->canonical_domain.'/pondok/donasi')
            ->assertOk()
            ->assertSee('Donasi bersifat sukarela')
            ->assertSee('1234567890')
            ->assertSee('Logo Bank Syariah Indonesia')
            ->assertSee('Atas nama');
        $this->post('http://'.$organization->canonical_domain.'/pondok/donasi/'.$donationRequest->id.'/lapor-transfer', [
            'reported_amount' => 95000,
        ])->assertRedirect();

        $donationRequest->refresh();
        $this->assertSame('reported', $donationRequest->status);
        $this->assertSame(95000, $donationRequest->reported_amount);
        $this->assertNull($donationRequest->confirmed_amount);

        $this->asPlatform($creator)->patch($this->centralRoute('platform.donations.requests.confirm', $donationRequest), [
            'confirmed_amount' => 95000,
        ])->assertForbidden();
        $this->assertSame('reported', $donationRequest->fresh()->status);

        $this->asPlatform($owner)->patch($this->centralRoute('platform.donations.requests.confirm', $donationRequest), [
            'confirmed_amount' => 95000,
        ])->assertRedirect();

        $donationRequest->refresh();
        $this->assertSame('confirmed', $donationRequest->status);
        $this->assertSame(95000, $donationRequest->confirmed_amount);
        $this->assertSame($owner->id, $donationRequest->confirmed_by);
        $this->assertSame('active', $organization->fresh()->service_state);
        $this->assertDatabaseHas('audit_events', ['event' => 'donation.transfer_reported', 'organization_id' => $organization->id], 'central');
        $this->assertDatabaseHas('audit_events', ['event' => 'donation.confirmed_manually', 'organization_id' => $organization->id], 'central');
        $this->assertDatabaseMissing('audit_events', ['metadata->account_number' => '1234567890'], 'central');
    }

    public function test_recurring_requests_default_off_and_generate_once_per_period_without_changing_service(): void
    {
        $owner = $this->operator('owner', 'donation-scheduler-owner@example.test');
        $organization = $this->readyOrganization('donasi-berkala.test', 'Pondok Donasi Berkala');
        DonationBankAccount::query()->create([
            'bank_name' => 'Bank Contoh',
            'account_name' => 'Yayasan Uji',
            'account_number' => '9876543210',
            'is_active' => true,
            'created_by' => $owner->id,
            'updated_by' => $owner->id,
        ]);

        $this->assertFalse(app(DonationSettingsService::class)->current()->automatic_requests_enabled);
        $this->artisan('donations:generate-recurring')->assertExitCode(0);
        $this->assertDatabaseCount('donation_requests', 0, 'central');

        app(DonationSettingsService::class)->update([
            'automatic_requests_enabled' => true,
            'cadence_months' => 1,
            'message' => 'Dukungan sukarela; layanan tetap berjalan.',
        ], $owner, app(PlatformAudit::class));

        $this->artisan('donations:generate-recurring')->assertExitCode(0);
        $this->artisan('donations:generate-recurring')->assertExitCode(0);

        $this->assertDatabaseCount('donation_requests', 1, 'central');
        $this->assertDatabaseHas('donation_requests', [
            'organization_id' => $organization->id,
            'source' => 'recurring',
            'period_key' => now()->format('Y-m'),
            'status' => 'pending',
            'suggested_amount' => null,
            'confirmed_amount' => null,
        ], 'central');
        $this->assertSame('active', $organization->fresh()->service_state);
    }

    private function operator(string $role, string $email): PlatformOperator
    {
        return PlatformOperator::query()->create([
            'name' => 'Operator Uji Donasi',
            'email' => $email,
            'password' => 'test-password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function asPlatform(PlatformOperator $operator): static
    {
        $this->flushSession();

        return $this->actingAs($operator, 'platform')->withSession([
            'platform_access_version' => $operator->access_version,
        ]);
    }

    private function readyOrganization(string $domain, string $name): Organization
    {
        $organization = Organization::query()->create([
            'name' => $name,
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
            'purpose' => 'login',
            'is_canonical' => true,
            'verified_at' => now(),
        ]);
        $this->app->instance(TenantDatabaseProvisioner::class, new FakeTenantDatabaseProvisioner);
        app(TenantDatabaseProvisioner::class)->provision($organization);

        return $organization->fresh();
    }

    private function createTenantAdmin(Organization $organization, string $email): void
    {
        $this->get('http://'.$organization->canonical_domain.'/pondok/login')->assertOk();
        $connections = app(TenantConnection::class);
        $connections->forOrganization($organization);
        try {
            TenantAdmin::query()->create([
                'name' => 'Admin Uji Donasi',
                'email' => $email,
                'password' => 'password-test-1234',
                'is_active' => true,
            ]);
        } finally {
            $connections->clear();
        }
    }

    private function tenantLogin(Organization $organization, string $email): void
    {
        $this->post('http://'.$organization->canonical_domain.'/pondok/login', [
            'email' => $email,
            'password' => 'password-test-1234',
        ])->assertRedirect('/pondok/beranda');
    }

    private function centralRoute(string $name, mixed $parameters = []): string
    {
        return rtrim((string) config('app.url', 'http://localhost'), '/').route($name, $parameters, false);
    }
}
