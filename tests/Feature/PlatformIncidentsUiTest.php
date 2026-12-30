<?php

namespace Tests\Feature;

use App\Models\PlatformIncident;
use App\Models\PlatformAnnouncement;
use App\Models\PlatformSupportTicket;
use App\Models\User;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformIncidentsUiTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions', 'model_has_roles', 'platform_incidents',
            'platform_support_tickets', 'platform_support_ticket_status_changes', 'platform_support_replies', 'platform_support_attachments', 'platform_announcements',
            'audit_logs',
        ]);
        $this->truncatePpdbTables([
            'platform_incidents', 'platform_support_ticket_status_changes', 'platform_support_replies', 'platform_support_attachments', 'platform_support_tickets',
            'platform_announcements', 'model_has_roles', 'domains', 'tenants', 'users', 'roles', 'permissions',
            'audit_logs',
        ]);
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    }

    public function test_log_gangguan_merender_ledger_baca_saja_dengan_urutan_dampak(): void
    {
        $admin = $this->admin('incident-ui');
        $tenant = $this->createTestTenant('incident-ui-'.bin2hex(random_bytes(3)), 'Pesantren Insiden UI');
        $ticket = PlatformSupportTicket::query()->create([
            'ticket_number' => 'INC-UI-001', 'tenant_id' => $tenant->id, 'created_by_user_id' => $admin->id,
            'category' => 'website', 'impact' => 'banyak_pengguna', 'priority' => 'urgent', 'subject' => 'DNS bermasalah',
            'description' => 'Bukti gangguan.', 'status' => 'open',
        ]);
        $announcement = PlatformAnnouncement::query()->create([
            'target_scope' => 'tenant', 'tenant_id' => $tenant->id, 'title' => 'DNS sedang ditangani',
            'body' => 'Informasi tindak lanjut DNS.', 'category' => 'teknis', 'priority' => 'penting',
            'status' => 'published', 'published_at' => now(),
        ]);
        PlatformIncident::query()->create([
            'tenant_id' => $tenant->id, 'component' => 'dns', 'incident_key' => 'dns:mismatch', 'status' => 'active',
            'impact' => 'critical', 'source' => 'monitoring', 'support_ticket_id' => $ticket->id, 'platform_announcement_id' => $announcement->id, 'started_at' => now(),
            'consecutive_normal_results' => 0, 'reopen_count' => 0, 'evidence' => [['message' => 'DNS tidak sesuai.']],
        ]);

        $this->actingAs($admin)->get('/platform/log-gangguan?status=active')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Incidents')
                ->where('filters.status', 'active')
                ->where('incidents.data.0.tenant', 'Pesantren Insiden UI')
                ->where('incidents.data.0.impact_label', 'Kritis')
                ->where('incidents.data.0.announcement.title', 'DNS sedang ditangani')
                ->where('incidents.data.0.ticket_status', 'open'));
    }

    public function test_akun_tenant_ditolak(): void
    {
        $tenant = $this->createTestTenant('incident-boundary-'.bin2hex(random_bytes(3)), 'Pesantren Boundary Incident');
        $user = User::withoutGlobalScopes()->create([
            'name' => 'Staf Tenant', 'email' => 'incident-boundary-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji', 'tenant_id' => $tenant->id,
        ]);
        $this->actingAs($user)->get('/platform/log-gangguan')->assertForbidden();
    }

    public function test_operator_dapat_menautkan_pengumuman_yang_sesuai_dan_tidak_dapat_melintasi_tenant(): void
    {
        $admin = $this->admin('incident-link');
        $tenant = $this->createTestTenant('incident-link-'.bin2hex(random_bytes(3)), 'Pesantren Link');
        $otherTenant = $this->createTestTenant('incident-other-'.bin2hex(random_bytes(3)), 'Pesantren Other');
        $incident = PlatformIncident::query()->create([
            'tenant_id' => $tenant->id, 'component' => 'website', 'incident_key' => 'website:timeout',
            'status' => 'active', 'impact' => 'high', 'source' => 'monitoring', 'started_at' => now(),
            'consecutive_normal_results' => 0, 'reopen_count' => 0, 'evidence' => [['result' => 'timeout']],
        ]);
        $matching = PlatformAnnouncement::query()->create([
            'target_scope' => 'tenant', 'tenant_id' => $tenant->id, 'title' => 'Komunikasi Pesantren Link',
            'body' => 'Tindak lanjut.', 'category' => 'teknis', 'priority' => 'penting', 'status' => 'draft',
        ]);
        $wrongTenant = PlatformAnnouncement::query()->create([
            'target_scope' => 'tenant', 'tenant_id' => $otherTenant->id, 'title' => 'Komunikasi Pesantren Other',
            'body' => 'Bukan untuk tenant ini.', 'category' => 'teknis', 'priority' => 'penting', 'status' => 'published',
            'published_at' => now(),
        ]);

        $this->authenticateSensitiveActions($admin);
        $this->actingAs($admin)
            ->patch('/platform/log-gangguan/'.$incident->id.'/announcement', ['announcement_id' => $matching->id])
            ->assertRedirect('/platform/log-gangguan')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('platform_incidents', [
            'id' => $incident->id,
            'platform_announcement_id' => $matching->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'platform_incident.announcement_linked',
            'subject_id' => (string) $incident->id,
        ]);

        $this->actingAs($admin)
            ->patch('/platform/log-gangguan/'.$incident->id.'/announcement', ['announcement_id' => $wrongTenant->id])
            ->assertNotFound();
        $this->assertDatabaseHas('platform_incidents', [
            'id' => $incident->id,
            'platform_announcement_id' => $matching->id,
        ]);

        $this->actingAs($admin)
            ->patch('/platform/log-gangguan/'.$incident->id.'/announcement', ['announcement_id' => null])
            ->assertRedirect('/platform/log-gangguan');
        $this->assertDatabaseHas('platform_incidents', [
            'id' => $incident->id,
            'platform_announcement_id' => null,
        ]);
    }

    private function admin(string $prefix): User
    {
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Insiden', 'email' => $prefix.'-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji', 'tenant_id' => null,
        ]);
        $admin->assignRole('super_admin');

        return $admin;
    }

    private function authenticateSensitiveActions(User $operator): void
    {
        $this->from('/platform')->actingAs($operator)->withTestingCsrfToken()
            ->post('/platform/security/step-up/verify', ['current_password' => 'kata-sandi-uji'])
            ->assertRedirect('/platform');
    }
}
