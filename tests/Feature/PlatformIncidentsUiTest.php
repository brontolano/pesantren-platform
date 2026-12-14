<?php

namespace Tests\Feature;

use App\Models\PlatformIncident;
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
            'platform_support_tickets', 'platform_support_replies', 'platform_support_attachments',
        ]);
        $this->truncatePpdbTables([
            'platform_incidents', 'platform_support_replies', 'platform_support_attachments', 'platform_support_tickets',
            'model_has_roles', 'domains', 'tenants', 'users', 'roles', 'permissions',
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
        PlatformIncident::query()->create([
            'tenant_id' => $tenant->id, 'component' => 'dns', 'incident_key' => 'dns:mismatch', 'status' => 'active',
            'impact' => 'critical', 'source' => 'monitoring', 'support_ticket_id' => $ticket->id, 'started_at' => now(),
            'consecutive_normal_results' => 0, 'reopen_count' => 0, 'evidence' => [['message' => 'DNS tidak sesuai.']],
        ]);

        $this->actingAs($admin)->get('/platform/log-gangguan?status=active')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Incidents')
                ->where('filters.status', 'active')
                ->where('incidents.data.0.tenant', 'Pesantren Insiden UI')
                ->where('incidents.data.0.impact_label', 'Kritis'));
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

    private function admin(string $prefix): User
    {
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Insiden', 'email' => $prefix.'-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji', 'tenant_id' => null,
        ]);
        $admin->assignRole('super_admin');

        return $admin;
    }
}
