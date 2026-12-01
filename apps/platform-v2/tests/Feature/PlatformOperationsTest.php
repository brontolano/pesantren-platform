<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\Organization;
use App\Models\PlatformOperator;
use App\Models\TechnicalCheck;
use App\Models\TenantDomain;
use App\Services\Platform\WebsiteHealthProbe;
use App\Services\Provisioning\TenantDatabaseProvisioner;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\Support\FakeTenantDatabaseProvisioner;
use Tests\TestCase;

class PlatformOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_state_and_technical_health_are_separate_and_audited(): void
    {
        $operator = PlatformOperator::query()->create(['name' => 'Operator Uji', 'email' => 'operator@example.test', 'password' => 'test-password', 'is_active' => true]);
        $organization = Organization::query()->create([
            'name' => 'Pondok Operasi Fiktif',
            'slug' => 'pondok-operasi-fiktif',
            'organization_type' => 'pesantren',
            'canonical_domain' => 'operasi-pesantren.test',
            'first_admin_email' => 'admin@operasi-pesantren.test',
            'setup_state' => 'ready',
            'service_state' => 'inactive',
        ]);
        TenantDomain::query()->create(['organization_id' => $organization->id, 'domain' => $organization->canonical_domain, 'is_canonical' => true, 'verified_at' => now()]);
        $this->app->instance(TenantDatabaseProvisioner::class, new FakeTenantDatabaseProvisioner);
        app(TenantDatabaseProvisioner::class)->provision($organization);

        $this->actingAs($operator, 'platform')
            ->post(route('platform.organizations.service-state', $organization), ['service_state' => 'active'])
            ->assertRedirect();

        $this->actingAs($operator, 'platform')
            ->post(route('platform.organizations.check', $organization))
            ->assertRedirect();

        $organization->refresh();
        $this->assertSame('ready', $organization->setup_state);
        $this->assertSame('active', $organization->service_state);
        $this->assertSame('healthy', $organization->last_technical_check_state);
        $this->assertDatabaseHas('audit_events', ['event' => 'organization.service_state_changed', 'organization_id' => $organization->id], 'central');
        $this->assertDatabaseHas('audit_events', ['event' => 'organization.technical_check', 'organization_id' => $organization->id], 'central');

        $event = AuditEvent::query()->firstOrFail();
        $this->expectException(\LogicException::class);
        $event->update(['event' => 'rewritten']);
    }

    public function test_verified_public_website_checks_are_recorded_and_audited_only_when_the_state_changes(): void
    {
        $operator = PlatformOperator::query()->create(['name' => 'Operator Situs', 'email' => 'website-operator@example.test', 'password' => 'test-password', 'is_active' => true]);
        $organization = Organization::query()->create([
            'name' => 'Pondok Situs Fiktif',
            'slug' => 'pondok-situs-fiktif',
            'organization_type' => 'pesantren',
            'canonical_domain' => 'login-situs.test',
            'first_admin_email' => 'admin@login-situs.test',
            'setup_state' => 'ready',
            'service_state' => 'active',
        ]);
        $domain = TenantDomain::query()->create([
            'organization_id' => $organization->id,
            'domain' => 'situs-publik.test',
            'purpose' => 'public',
            'verified_at' => now(),
        ]);
        $probe = Mockery::mock(WebsiteHealthProbe::class);
        $probe->shouldReceive('check')->twice()->with('situs-publik.test')->andReturn(
            ['state' => 'failed', 'failure_code' => 'website_https_unreachable', 'recovery_step' => 'Periksa DNS dan HTTPS.'],
            ['state' => 'healthy', 'failure_code' => null, 'recovery_step' => 'Website merespons melalui HTTPS.'],
        );
        $this->app->instance(WebsiteHealthProbe::class, $probe);

        $this->actingAs($operator, 'platform')->post(route('platform.organizations.check', $organization))->assertRedirect();
        $this->assertDatabaseHas('technical_checks', [
            'organization_id' => $organization->id,
            'tenant_domain_id' => $domain->id,
            'check_key' => 'public_website',
            'state' => 'failed',
            'failure_code' => 'website_https_unreachable',
        ], 'central');
        $this->assertSame(1, AuditEvent::query()->where('event', 'organization.website_check')->count());

        $this->actingAs($operator, 'platform')->post(route('platform.organizations.check', $organization))->assertRedirect();
        $this->assertDatabaseHas('technical_checks', [
            'tenant_domain_id' => $domain->id,
            'check_key' => 'public_website',
            'state' => 'healthy',
        ], 'central');
        $this->assertSame(2, AuditEvent::query()->where('event', 'organization.website_check')->count());

        $dashboard = $this->get(route('platform.dashboard'))->assertOk();
        $this->assertSame(1, $dashboard->viewData('websiteHealthCounts')['healthy']);
        $this->assertSame(0, $dashboard->viewData('websiteHealthCounts')['failed']);
        $this->get(route('platform.organizations.index'))->assertOk()->assertSee('situs-publik.test')->assertSee('Sehat');
        $this->get(route('platform.organizations.index', ['website_health' => 'healthy']))->assertOk()->assertSee('Pondok Situs Fiktif');
        $this->get(route('platform.organizations.index', ['website_health' => 'failed']))->assertOk()->assertDontSee('Pondok Situs Fiktif');
    }

    public function test_scheduled_website_monitor_only_checks_verified_public_domains_for_active_services(): void
    {
        $organization = Organization::query()->create([
            'name' => 'Pondok Terpantau Fiktif',
            'slug' => 'pondok-terpantau-fiktif',
            'organization_type' => 'pesantren',
            'canonical_domain' => 'login-terpantau.test',
            'first_admin_email' => 'admin@login-terpantau.test',
            'setup_state' => 'ready',
            'service_state' => 'active',
        ]);
        TenantDomain::query()->create(['organization_id' => $organization->id, 'domain' => 'terpantau.test', 'purpose' => 'public', 'verified_at' => now()]);
        TenantDomain::query()->create(['organization_id' => $organization->id, 'domain' => 'belum-terverifikasi.test', 'purpose' => 'public']);
        $probe = Mockery::mock(WebsiteHealthProbe::class);
        $probe->shouldReceive('check')->once()->with('terpantau.test')->andReturn([
            'state' => 'healthy', 'failure_code' => null, 'recovery_step' => 'Website merespons melalui HTTPS.',
        ]);
        $this->app->instance(WebsiteHealthProbe::class, $probe);

        $this->artisan('platform:websites:check')
            ->expectsOutput('Pemeriksaan website selesai: 1 domain, 0 bermasalah, 0 perlu ditinjau.')
            ->assertExitCode(0);

        $this->assertSame(1, TechnicalCheck::query()->where('check_key', 'public_website')->count());
        $this->assertSame('healthy', TechnicalCheck::query()->where('check_key', 'public_website')->value('state'));
    }

    public function test_platform_operation_pages_do_not_load_student_records(): void
    {
        $operator = PlatformOperator::query()->create(['name' => 'Operator Uji', 'email' => 'operator2@example.test', 'password' => 'test-password', 'is_active' => true]);
        $this->actingAs($operator, 'platform')
            ->get(route('platform.modules'))
            ->assertOk()
            ->assertDontSee('Nama santri uji');

        $this->assertFalse(Schema::connection('central')->hasTable('students'));
        $this->assertFalse(Schema::connection('central')->hasTable('santri'));
    }

    public function test_organization_primary_address_is_optional_internal_and_audited_on_update(): void
    {
        $operator = PlatformOperator::query()->create(['name' => 'Operator Alamat', 'email' => 'address-operator@example.test', 'password' => 'test-password', 'role' => 'operations', 'is_active' => true]);
        $address = 'Jalan Pesantren No. 10, Sumedang';

        $this->actingAs($operator, 'platform')->post(route('platform.organizations.store'), [
            'name' => 'Pondok Alamat Fiktif',
            'organization_type' => 'pesantren',
            'primary_address' => $address,
            'canonical_domain' => 'alamat-fiktif.test',
            'first_admin_email' => 'admin@alamat-fiktif.test',
        ])->assertRedirect();

        $organization = Organization::query()->where('canonical_domain', 'alamat-fiktif.test')->firstOrFail();
        $this->assertSame($address, $organization->primary_address);
        $this->assertArrayNotHasKey('primary_address', $organization->toArray());
        $this->assertDatabaseHas('audit_events', [
            'event' => 'organization.draft_created',
            'organization_id' => $organization->id,
        ], 'central');

        $this->get(route('platform.organizations.address.edit', $organization))
            ->assertOk()->assertSee('Alamat ini hanya untuk kebutuhan internal platform.')->assertSee($address);

        $updatedAddress = 'Jalan Pesantren No. 12, Sumedang';
        $this->patch(route('platform.organizations.address.update', $organization), ['primary_address' => $updatedAddress])
            ->assertRedirect(route('platform.organizations.index'));

        $this->assertSame($updatedAddress, $organization->fresh()->primary_address);
        $event = AuditEvent::query()->where('event', 'organization.primary_address_updated')->firstOrFail();
        $this->assertSame(['from_set' => true, 'to_set' => true], $event->metadata);
        $this->assertStringNotContainsString($updatedAddress, json_encode($event->metadata, JSON_THROW_ON_ERROR));

        $productOperator = PlatformOperator::query()->create(['name' => 'Operator Produk', 'email' => 'address-product@example.test', 'password' => 'test-password', 'role' => 'product', 'is_active' => true]);
        $this->flushSession();
        $this->actingAs($productOperator, 'platform')
            ->get(route('platform.organizations.address.edit', $organization))
            ->assertForbidden();
    }

    public function test_organization_identity_captures_distinct_names_and_contact_without_auditing_pii(): void
    {
        $operator = PlatformOperator::query()->create(['name' => 'Operator Identitas', 'email' => 'identity-operator@example.test', 'password' => 'test-password', 'role' => 'operations', 'is_active' => true]);
        $contactEmail = 'penanggung-jawab@pondok-identitas.test';
        $contactPhone = '+62 812-3456-7890';

        $this->actingAs($operator, 'platform')->post(route('platform.organizations.store'), [
            'name' => 'Pondok Identitas Publik',
            'official_name' => 'Yayasan Pendidikan Pondok Identitas',
            'organization_type' => 'pesantren',
            'contact_name' => 'Ustazah Aminah',
            'contact_email' => $contactEmail,
            'contact_phone' => $contactPhone,
            'canonical_domain' => 'identitas-fiktif.test',
            'first_admin_email' => 'admin@identitas-fiktif.test',
        ])->assertRedirect();

        $organization = Organization::query()->where('canonical_domain', 'identitas-fiktif.test')->firstOrFail();
        $this->assertSame('Pondok Identitas Publik', $organization->name);
        $this->assertSame('Yayasan Pendidikan Pondok Identitas', $organization->official_name);
        $this->assertSame($contactEmail, $organization->contact_email);
        $this->assertSame($contactPhone, $organization->contact_phone);
        $serialized = json_encode($organization->toArray(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString($contactEmail, $serialized);
        $this->assertStringNotContainsString($contactPhone, $serialized);

        $this->get(route('platform.organizations.identity.edit', $organization))
            ->assertOk()->assertSee('Kontak ini dipakai untuk koordinasi internal platform.')->assertSee($contactEmail);

        $updatedEmail = 'sekretariat@pondok-identitas.test';
        $this->patch(route('platform.organizations.identity.update', $organization), [
            'name' => 'Pondok Identitas Baru',
            'official_name' => 'Yayasan Pendidikan Identitas Baru',
            'contact_name' => 'Ustazah Salma',
            'contact_email' => $updatedEmail,
            'contact_phone' => '+62 812-9876-5432',
        ])->assertRedirect(route('platform.organizations.index'));

        $this->assertSame('Pondok Identitas Baru', $organization->fresh()->name);
        $event = AuditEvent::query()->where('event', 'organization.identity_updated')->firstOrFail();
        $this->assertSame(['changed_fields' => ['name', 'official_name', 'contact_name', 'contact_email', 'contact_phone']], $event->metadata);
        $metadata = json_encode($event->metadata, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString($updatedEmail, $metadata);
        $this->assertStringNotContainsString('+62 812-9876-5432', $metadata);

        $productOperator = PlatformOperator::query()->create(['name' => 'Operator Produk Identitas', 'email' => 'identity-product@example.test', 'password' => 'test-password', 'role' => 'product', 'is_active' => true]);
        $this->flushSession();
        $this->actingAs($productOperator, 'platform')
            ->get(route('platform.organizations.identity.edit', $organization))
            ->assertForbidden();
    }

    public function test_audit_events_cannot_be_rewritten_through_direct_database_queries(): void
    {
        $event = AuditEvent::query()->create([
            'actor_type' => 'system',
            'event' => 'test.append_only',
            'metadata' => [],
            'created_at' => now(),
        ]);

        $this->expectException(QueryException::class);
        DB::connection('central')->table('audit_events')->where('id', $event->id)->update(['event' => 'test.rewritten']);
    }
}

