<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\Organization;
use App\Models\PlatformAnnouncement;
use App\Models\PlatformOperator;
use App\Models\TenantAdmin;
use App\Models\TenantDomain;
use App\Services\Provisioning\TenantDatabaseProvisioner;
use App\Services\Tenancy\TenantConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\FakeTenantDatabaseProvisioner;
use Tests\TestCase;

class PlatformAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_must_preview_audience_and_content_before_publishing(): void
    {
        $organization = $this->readyOrganization('announcement-preview.test', 'Pondok Pratinjau');
        $operator = $this->operator('operations');
        $payload = $this->announcementPayload(['title' => 'Pemeliharaan berkala', 'body' => 'Akses akan tersedia kembali setelah pemeliharaan.']);

        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->post(route('platform.announcements.preview.create'), $payload)->assertRedirect(route('platform.announcements.preview'));
        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->get(route('platform.announcements.preview'))->assertOk()->assertSee('Semua pesantren siap')->assertSee('Pemeliharaan berkala')->assertSee('Akses akan tersedia kembali setelah pemeliharaan.');

        $draft = app('session.store')->get('platform_announcement_preview');
        $this->assertIsArray($draft);
        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->post(route('platform.announcements.publish'), ['preview_token' => $draft['token'], 'confirmation' => '1'])
            ->assertRedirect(route('platform.announcements.index'));

        $announcement = PlatformAnnouncement::query()->firstOrFail();
        $this->assertSame('all', $announcement->audience);
        $this->assertSame('published', $announcement->state);
        $this->assertDatabaseHas('audit_events', ['event' => 'platform.announcement_published', 'subject_id' => (string) $announcement->id], 'central');
        $audit = AuditEvent::query()->where('event', 'platform.announcement_published')->firstOrFail();
        $this->assertArrayNotHasKey('body', $audit->metadata);
        $laterOrganization = $this->readyOrganization('announcement-later.test', 'Pondok Setelah Terbit');
        $this->assertDatabaseHas('announcement_recipients', ['platform_announcement_id' => $announcement->id, 'organization_id' => $organization->id], 'central');
        $this->assertDatabaseMissing('announcement_recipients', ['platform_announcement_id' => $announcement->id, 'organization_id' => $laterOrganization->id], 'central');
    }

    public function test_publication_requires_explicit_confirmation_and_preview_token(): void
    {
        $this->readyOrganization('announcement-confirmation.test', 'Pondok Konfirmasi');
        $operator = $this->operator('operations');
        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->post(route('platform.announcements.publish'), ['preview_token' => str_repeat('a', 48), 'confirmation' => '1'])
            ->assertStatus(409);
        $this->assertDatabaseCount('platform_announcements', 0, 'central');

        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->post(route('platform.announcements.preview.create'), $this->announcementPayload())
            ->assertRedirect();
        $draft = app('session.store')->get('platform_announcement_preview');
        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->post(route('platform.announcements.publish'), ['preview_token' => $draft['token']])
            ->assertSessionHasErrors('confirmation');
        $this->assertDatabaseCount('platform_announcements', 0, 'central');
    }

    public function test_targeted_announcement_resolves_a_ready_canonical_domain(): void
    {
        $organization = $this->readyOrganization('announcement-target.test', 'Pondok Tujuan');
        $operator = $this->operator('operations');
        $payload = $this->announcementPayload(['audience' => 'organization', 'organization_domain' => ' ANNOUNCEMENT-TARGET.TEST. ']);

        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->post(route('platform.announcements.preview.create'), $payload)->assertRedirect(route('platform.announcements.preview'));
        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->get(route('platform.announcements.preview'))->assertOk()->assertSee('Pondok Tujuan');

        $draft = app('session.store')->get('platform_announcement_preview');
        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->post(route('platform.announcements.publish'), ['preview_token' => $draft['token'], 'confirmation' => '1'])->assertRedirect();
        $this->assertDatabaseHas('platform_announcements', ['organization_id' => $organization->id, 'audience' => 'organization'], 'central');
    }

    public function test_publication_stops_if_ready_audience_changes_after_preview(): void
    {
        $this->readyOrganization('announcement-before.test', 'Pondok Sebelum');
        $operator = $this->operator('operations');
        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->post(route('platform.announcements.preview.create'), $this->announcementPayload())->assertRedirect();
        $draft = app('session.store')->get('platform_announcement_preview');

        $this->readyOrganization('announcement-after.test', 'Pondok Sesudah');
        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->post(route('platform.announcements.publish'), ['preview_token' => $draft['token'], 'confirmation' => '1'])
            ->assertStatus(409);
        $this->assertDatabaseCount('platform_announcements', 0, 'central');
    }

    public function test_tenant_sees_only_current_announcements_for_its_audience_and_can_archive_by_user(): void
    {
        $first = $this->readyOrganization('announcement-a.test', 'Pondok Audiens A');
        $second = $this->readyOrganization('announcement-b.test', 'Pondok Audiens B');
        $this->createTenantAdmin($first, 'admin@announcement-a.test');
        $this->createTenantAdmin($second, 'admin@announcement-b.test');
        $all = $this->announcement(['title' => 'Pengumuman semua', 'audience' => 'all', 'urgency' => 'normal']);
        $forFirst = $this->announcement(['title' => 'Khusus A', 'audience' => 'organization', 'organization_id' => $first->id, 'urgency' => 'mendesak']);
        $forSecond = $this->announcement(['title' => 'Khusus B', 'audience' => 'organization', 'organization_id' => $second->id]);
        $future = $this->announcement(['title' => 'Belum berlaku', 'audience' => 'all', 'starts_at' => now()->addDay()]);

        $this->tenantLogin($first, 'admin@announcement-a.test');
        $this->get('http://'.$first->canonical_domain.'/pondok/pesan')
            ->assertOk()->assertSee('Pengumuman semua')->assertSee('Khusus A')->assertDontSee('Khusus B')->assertDontSee('Belum berlaku');
        $this->get('http://'.$first->canonical_domain.'/pondok/pesan/'.$all->id)->assertOk()->assertSee($all->body);
        $this->assertDatabaseHas('announcement_receipts', ['platform_announcement_id' => $all->id, 'organization_id' => $first->id, 'tenant_admin_id' => 1], 'central');
        $this->post('http://'.$first->canonical_domain.'/pondok/pesan/'.$all->id.'/arsip')->assertRedirect();
        $this->get('http://'.$first->canonical_domain.'/pondok/pesan')->assertDontSee('Pengumuman semua')->assertSee('Khusus A');
        $this->get('http://'.$first->canonical_domain.'/pondok/pesan?archived=1')->assertOk()->assertSee('Pengumuman semua');
        $this->post('http://'.$first->canonical_domain.'/pondok/pesan/'.$forFirst->id.'/arsip')->assertUnprocessable();
        $this->get('http://'.$first->canonical_domain.'/pondok/pesan/'.$forSecond->id)->assertNotFound();

        $this->post('http://'.$first->canonical_domain.'/pondok/logout')->assertRedirect();
        $this->tenantLogin($second, 'admin@announcement-b.test');
        $this->get('http://'.$second->canonical_domain.'/pondok/pesan')->assertOk()->assertSee('Pengumuman semua')->assertSee('Khusus B')->assertDontSee('Khusus A');
        $this->assertDatabaseMissing('announcement_receipts', ['platform_announcement_id' => $all->id, 'organization_id' => $second->id, 'tenant_admin_id' => 1], 'central');
    }

    public function test_operator_roles_without_communications_permission_cannot_manage_announcements(): void
    {
        $operator = $this->operator('product');
        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->get(route('platform.announcements.index'))->assertForbidden();
    }

    private function operator(string $role): PlatformOperator
    {
        return PlatformOperator::query()->create([
            'name' => ucfirst($role).' operator',
            'email' => $role.'-announcement@example.test',
            'password' => 'test-password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function readyOrganization(string $domain, string $name): Organization
    {
        $organization = Organization::query()->create([
            'name' => $name, 'slug' => str_replace('.', '-', $domain), 'organization_type' => 'pesantren',
            'canonical_domain' => $domain, 'first_admin_email' => 'admin@'.$domain, 'setup_state' => 'ready', 'service_state' => 'active',
        ]);
        TenantDomain::query()->create(['organization_id' => $organization->id, 'domain' => $domain, 'is_canonical' => true, 'verified_at' => now()]);
        $this->app->instance(TenantDatabaseProvisioner::class, new FakeTenantDatabaseProvisioner);
        app(TenantDatabaseProvisioner::class)->provision($organization);

        return $organization->fresh();
    }

    private function createTenantAdmin(Organization $organization, string $email): void
    {
        $this->get('http://'.$organization->canonical_domain.'/pondok/login')->assertOk();
        $connection = app(TenantConnection::class);
        $connection->forOrganization($organization);
        try {
            TenantAdmin::query()->create(['name' => 'Admin Pengumuman', 'email' => $email, 'password' => 'password-test-1234', 'is_active' => true]);
        } finally {
            $connection->clear();
        }
    }

    private function tenantLogin(Organization $organization, string $email): void
    {
        $this->post('http://'.$organization->canonical_domain.'/pondok/login', ['email' => $email, 'password' => 'password-test-1234'])
            ->assertRedirect('/pondok/beranda');
    }

    private function announcementPayload(array $overrides = []): array
    {
        return array_merge([
            'audience' => 'all', 'title' => 'Informasi layanan', 'body' => 'Layanan tersedia seperti biasa.',
            'category' => 'informasi', 'urgency' => 'normal', 'starts_at' => now()->addMinute()->format('Y-m-d\\TH:i'),
        ], $overrides);
    }

    private function announcement(array $overrides = []): PlatformAnnouncement
    {
        $announcement = PlatformAnnouncement::query()->create(array_merge([
            'audience' => 'all', 'title' => 'Informasi semua', 'body' => 'Informasi platform.',
            'category' => 'informasi', 'urgency' => 'normal', 'state' => 'published',
            'starts_at' => now()->subMinute(), 'published_at' => now(),
        ], $overrides));
        $recipients = $announcement->audience === 'all'
            ? Organization::query()->where('setup_state', 'ready')->pluck('id')
            : Organization::query()->whereKey($announcement->organization_id)->where('setup_state', 'ready')->pluck('id');
        if ($recipients->isNotEmpty()) {
            DB::connection('central')->table('announcement_recipients')->insert($recipients->map(fn ($organizationId) => [
                'platform_announcement_id' => $announcement->id,
                'organization_id' => $organizationId,
                'created_at' => now(),
            ])->all());
        }

        return $announcement;
    }
}
