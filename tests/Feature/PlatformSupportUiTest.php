<?php

namespace Tests\Feature;

use App\Models\PlatformSupportReply;
use App\Models\PlatformSupportTicket;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformSupportUiTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions',
            'platform_support_tickets', 'platform_support_ticket_status_changes', 'platform_support_replies', 'platform_support_attachments',
        ]);
        $this->truncatePpdbTables([
            'platform_support_ticket_status_changes', 'platform_support_replies', 'platform_support_attachments', 'platform_support_tickets', 'model_has_roles', 'model_has_permissions',
            'role_has_permissions', 'domains', 'tenants', 'users', 'roles', 'permissions',
        ]);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_workspace_tiket_merender_antrean_dan_detail(): void
    {
        $admin = $this->admin('support-ui');
        $tenant = $this->createTestTenant('support-ui-'.bin2hex(random_bytes(3)), 'Pesantren Dukungan UI');
        $ticket = $this->ticket($admin, $tenant->id, 'Tiket tampilan baru');
        $ticket->forceFill(['assigned_to_user_id' => $admin->getKey()])->save();
        PlatformSupportReply::query()->create([
            'platform_support_ticket_id' => $ticket->id,
            'author_user_id' => $admin->id,
            'author_name' => 'Pengguna Uji',
            'body' => 'Mohon bantu diperiksa.',
        ]);

        $this->actingAs($admin)->get('/platform/support-desk?ticket='.$ticket->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/SupportTickets')
                ->where('selected.ticket_number', 'SUP-UI-001')
                ->where('selected.assigned_to_user_id', $admin->getKey())
                ->where('selected.assigned_to', $admin->name)
                ->where('selected.reply_count', 1)
                ->where('selected.content_access_requires_approval', false)
                ->missing('selected.replies')
                ->where('summary.open', 1));
    }

    public function test_status_dan_assignment_dan_diaudit_server(): void
    {
        $admin = $this->admin('support-actions');
        $ticket = $this->ticket($admin, 'support-actions-tenant', 'Tiket aksi');

        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/support-desk/'.$ticket->id.'/update', [
            'status' => 'waiting', 'priority' => 'high', 'category' => 'website', 'assigned_to_user_id' => $admin->id,
        ])->assertRedirect();
        $fresh = $ticket->fresh();
        $this->assertSame('waiting', $fresh->status);
        $this->assertSame('high', $fresh->priority);
        $this->assertSame('website', $fresh->category);
        $this->assertDatabaseCount('platform_support_ticket_status_changes', 2);
        $this->assertDatabaseHas('platform_support_ticket_status_changes', [
            'platform_support_ticket_id' => $ticket->id,
            'event_type' => 'transition',
            'from_status' => 'open',
            'to_status' => 'waiting',
            'actor_user_id' => $admin->id,
            'actor_name' => $admin->name,
        ]);
    }

    public function test_penanggung_jawab_tiket_dapat_dikosongkan(): void
    {
        $admin = $this->admin('support-clear-assignee');
        $ticket = $this->ticket($admin, 'support-clear-assignee-tenant', 'Tiket lepas tugas');
        $ticket->forceFill(['assigned_to_user_id' => $admin->getKey()])->save();

        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/support-desk/'.$ticket->id.'/update', [
            'status' => 'open', 'priority' => 'normal', 'category' => 'teknis', 'assigned_to_user_id' => null,
        ])->assertRedirect();

        $this->assertNull($ticket->fresh()->assigned_to_user_id);
    }

    public function test_akun_tenant_ditolak(): void
    {
        $tenant = $this->createTestTenant('support-boundary-'.bin2hex(random_bytes(3)), 'Pesantren Boundary Support');
        $ticket = $this->ticket($this->admin('support-boundary-owner'), $tenant->id, 'Tiket boundary support');
        $user = User::withoutGlobalScopes()->create([
            'name' => 'Staf Tenant', 'email' => 'support-boundary-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji', 'tenant_id' => $tenant->id,
        ]);
        $this->actingAs($user)->get('/platform/support-desk')->assertForbidden();
        $this->withTestingCsrfToken()->actingAs($user)
            ->post('/platform/support-desk/'.$ticket->id.'/update', [
                'status' => 'waiting', 'priority' => 'normal', 'category' => 'teknis',
            ])->assertForbidden();
    }

    private function admin(string $prefix): User
    {
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Support', 'email' => $prefix.'-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji', 'tenant_id' => null,
        ]);
        $admin->assignRole('super_admin');

        return $admin;
    }

    private function ticket(User $admin, string $tenantId, string $subject): PlatformSupportTicket
    {
        return PlatformSupportTicket::query()->create([
            'ticket_number' => 'SUP-UI-001', 'tenant_id' => $tenantId, 'created_by_user_id' => $admin->id,
            'category' => 'teknis', 'impact' => 'sebagian_terhambat', 'priority' => 'normal',
            'subject' => $subject, 'description' => 'Deskripsi kasus uji.', 'status' => 'open',
        ]);
    }
}
