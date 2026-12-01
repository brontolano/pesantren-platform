<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\Organization;
use App\Models\PlatformOperator;
use App\Models\TenantDomain;
use App\Services\Provisioning\CreateTenantDraft;
use App\Services\Tenancy\DomainTxtRecordResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantDomainVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_host_root_renders_the_public_platform_homepage(): void
    {
        $this->get('http://unrecognized-host.test/')
            ->assertOk()
            ->assertSee('Urusan digital pesantren, tertata dalam satu ruang kerja.');
    }

    public function test_onboarding_records_public_site_domain_separately_from_login_domain(): void
    {
        $organization = app(CreateTenantDraft::class)->handle([
            'name' => 'Pondok Domain Terpisah',
            'organization_type' => 'pesantren',
            'canonical_domain' => 'akun.pondok-terpisah.test',
            'public_domain' => 'www.pondok-terpisah.test',
            'first_admin_email' => 'admin@pondok-terpisah.test',
        ]);

        $loginDomain = TenantDomain::query()->where('organization_id', $organization->id)->where('purpose', 'login')->firstOrFail();
        $publicDomain = TenantDomain::query()->where('organization_id', $organization->id)->where('purpose', 'public')->firstOrFail();

        $this->assertSame($organization->canonical_domain, $loginDomain->domain);
        $this->assertTrue($loginDomain->is_canonical);
        $this->assertSame('www.pondok-terpisah.test', $publicDomain->domain);
        $this->assertFalse($publicDomain->is_canonical);
        $this->assertNull($publicDomain->verified_at);
    }

    public function test_public_domain_challenge_is_independent_and_blocks_login_routes(): void
    {
        [$organization, $loginDomain, $operator] = $this->unverifiedOrganization(setupState: 'ready', serviceState: 'active');
        $publicDomain = TenantDomain::query()->create([
            'organization_id' => $organization->id,
            'domain' => 'www.pondok-uji.test',
            'purpose' => 'public',
            'is_canonical' => false,
        ]);

        $this->get('http://www.pondok-uji.test/')->assertNotFound();
        $this->get('http://www.pondok-uji.test/pondok/login')->assertNotFound();
        $platformChallengePath = parse_url(route('platform.organizations.domain.challenge', $organization), PHP_URL_PATH);
        $platformOrganizationsPath = parse_url(route('platform.organizations.index'), PHP_URL_PATH);
        $this->actingAs($operator, 'platform')->from('http://localhost'.$platformOrganizationsPath)
            ->post('http://localhost'.$platformChallengePath, ['domain_id' => $publicDomain->id])
            ->assertRedirect('http://localhost'.$platformOrganizationsPath);

        $challenge = session('domain_verification');
        $this->assertSame($publicDomain->id, $challenge['domain_id']);
        $this->assertSame('public', $challenge['purpose']);
        $this->assertSame('_pesantren-online-verification.www.pondok-uji.test', $challenge['host']);
        $this->app->instance(DomainTxtRecordResolver::class, new class($challenge['value']) implements DomainTxtRecordResolver
        {
            public function __construct(private readonly string $value) {}

            public function values(string $host): array
            {
                return $host === '_pesantren-online-verification.www.pondok-uji.test' ? [$this->value] : [];
            }
        });

        $platformVerifyPath = parse_url(route('platform.organizations.domain.verify', $organization), PHP_URL_PATH);
        $this->actingAs($operator, 'platform')->post('http://localhost'.$platformVerifyPath, [
            'domain_id' => $publicDomain->id,
            'verification_token' => substr($challenge['value'], strlen('pesantren-online-verification=')),
        ])->assertSessionHas('success', 'Domain situs publik berhasil diverifikasi. Domain ini hanya melayani halaman publik.');

        $this->assertNotNull($publicDomain->fresh()->verified_at);
        $this->assertNull($loginDomain->fresh()->verified_at);
        $this->get('http://www.pondok-uji.test/pondok/login')->assertNotFound();
        $this->get('http://www.pondok-uji.test/platform/login')->assertNotFound();
        $this->get('http://www.pondok-uji.test/s/'.$organization->slug)->assertNotFound();
        $this->assertDatabaseHas('audit_events', [
            'event' => 'organization.domain_verified',
            'organization_id' => $organization->id,
            'subject_id' => (string) $publicDomain->id,
        ], 'central');
    }

    public function test_dns_challenge_is_hashed_then_verified_and_audited_without_recording_the_secret(): void
    {
        [$organization, $domain, $operator] = $this->unverifiedOrganization();

        $this->actingAs($operator, 'platform')
            ->from(route('platform.organizations.index'))
            ->post(route('platform.organizations.domain.challenge', $organization))
            ->assertRedirect(route('platform.organizations.index'))
            ->assertSessionHas('domain_verification');

        $challenge = session('domain_verification');
        $this->assertSame('_pesantren-online-verification.pondok-uji.test', $challenge['host']);
        $this->assertStringStartsWith('pesantren-online-verification=', $challenge['value']);
        $this->assertSame(hash('sha256', substr($challenge['value'], strlen('pesantren-online-verification='))), $domain->fresh()->verification_token_hash);
        $this->assertStringNotContainsString($challenge['value'], json_encode($domain->fresh()->getAttributes()));

        $this->app->instance(DomainTxtRecordResolver::class, new class($challenge['value']) implements DomainTxtRecordResolver
        {
            public function __construct(private readonly string $value) {}

            public function values(string $host): array
            {
                return $host === '_pesantren-online-verification.pondok-uji.test' ? [$this->value] : [];
            }
        });

        $this->actingAs($operator, 'platform')
            ->post(route('platform.organizations.domain.verify', $organization), ['verification_token' => substr($challenge['value'], strlen('pesantren-online-verification='))])
            ->assertRedirect()
            ->assertSessionHas('success', 'Domain berhasil diverifikasi. Penyiapan tenant kini dapat dilanjutkan.');

        $this->assertNotNull($domain->fresh()->verified_at);
        $this->assertNull($domain->fresh()->verification_token_hash);
        $this->assertDatabaseHas('audit_events', ['event' => 'organization.domain_verification_issued', 'organization_id' => $organization->id], 'central');
        $this->assertDatabaseHas('audit_events', ['event' => 'organization.domain_verified', 'organization_id' => $organization->id], 'central');
        $this->assertStringNotContainsString($challenge['value'], AuditEvent::query()->get()->toJson());
    }

    public function test_wrong_txt_value_does_not_verify_domain_and_expired_challenge_needs_reissue(): void
    {
        [$organization, $domain, $operator] = $this->unverifiedOrganization();
        $this->actingAs($operator, 'platform')->from(route('platform.organizations.index'))
            ->post(route('platform.organizations.domain.challenge', $organization));
        $firstChallenge = session('domain_verification');
        $firstHash = $domain->fresh()->verification_token_hash;
        $this->actingAs($operator, 'platform')->from(route('platform.organizations.index'))
            ->post(route('platform.organizations.domain.challenge', $organization));
        $challenge = session('domain_verification');
        $this->assertNotSame($firstHash, $domain->fresh()->verification_token_hash, 'Reissuing a challenge must rotate its token.');

        $this->app->instance(DomainTxtRecordResolver::class, new class($firstChallenge['value']) implements DomainTxtRecordResolver
        {
            public function values(string $host): array
            {
                return [$this->firstValue];
            }

            public function __construct(private readonly string $firstValue) {}
        });
        $this->actingAs($operator, 'platform')->post(route('platform.organizations.domain.verify', $organization), ['verification_token' => substr($challenge['value'], strlen('pesantren-online-verification='))])
            ->assertSessionHas('error');
        $this->assertNull($domain->fresh()->verified_at);

        $domain->forceFill(['verification_expires_at' => now()->subSecond()])->save();
        $this->actingAs($operator, 'platform')->post(route('platform.organizations.domain.verify', $organization), ['verification_token' => substr($challenge['value'], strlen('pesantren-online-verification='))])
            ->assertSessionHas('error');
        $this->assertNull($domain->fresh()->verified_at);
    }

    public function test_unverified_domain_cannot_open_tenant_login_or_public_site(): void
    {
        [$organization] = $this->unverifiedOrganization(setupState: 'ready', serviceState: 'active');

        $this->get('http://pondok-uji.test/pondok/login')->assertNotFound();
        $this->get(route('tenant.sites.show', $organization->slug))->assertNotFound();
    }

    private function unverifiedOrganization(string $setupState = 'draft', string $serviceState = 'inactive'): array
    {
        $operator = PlatformOperator::query()->create([
            'name' => 'Operator Domain Uji',
            'email' => 'domain-operator@example.test',
            'password' => 'test-password',
            'role' => 'owner',
            'is_active' => true,
        ]);
        $organization = Organization::query()->create([
            'name' => 'Pondok Uji Domain',
            'slug' => 'pondok-uji-domain',
            'organization_type' => 'pesantren',
            'canonical_domain' => 'pondok-uji.test',
            'first_admin_email' => 'admin@pondok-uji.test',
            'setup_state' => $setupState,
            'service_state' => $serviceState,
        ]);
        $domain = TenantDomain::query()->create([
            'organization_id' => $organization->id,
            'domain' => $organization->canonical_domain,
            'is_canonical' => true,
        ]);

        return [$organization, $domain, $operator];
    }
}

