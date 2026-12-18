<?php

namespace Tests\Feature;

use App\Models\PlatformVisitSchedule;
use App\Models\User;
use App\Services\PlatformVisitService;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformVisitsUiTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions', 'model_has_roles', 'platform_visit_schedules', 'platform_visit_reports',
            'platform_support_tickets', 'platform_support_ticket_status_changes', 'platform_support_replies', 'platform_support_attachments',
        ]);
        $this->truncatePpdbTables([
            'platform_visit_reports', 'platform_visit_schedules', 'platform_support_ticket_status_changes', 'platform_support_replies', 'platform_support_attachments', 'platform_support_tickets',
            'model_has_roles', 'domains', 'tenants', 'users', 'roles', 'permissions',
        ]);
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    }

    public function test_pendampingan_merender_antrean_dan_kalender_theme_1(): void
    {
        $admin = $this->admin('vis-ui');
        $tenant = $this->createTestTenant('vis-ui-'.bin2hex(random_bytes(3)), 'Pesantren Kunjungan UI');
        app(PlatformVisitService::class)->create([
            'tenant_id' => $tenant->id, 'type' => 'technical', 'scheduled_at' => now()->addDay(), 'status' => 'scheduled',
            'needs' => ['description' => 'Konfigurasi domain dan pelatihan admin.'], 'location' => 'Kampus uji',
        ], $admin->id);

        $this->actingAs($admin)->get('/platform/platform-visit-schedules?view=month')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Visits')
                ->where('visits.0.tenant', 'Pesantren Kunjungan UI')
                ->where('visits.0.status_label', 'Terjadwal')
                ->where('calendar.days', fn ($days) => count($days) >= 28));
    }

    public function test_lifecycle_reschedule_dan_confirm_menggunakan_service(): void
    {
        $admin = $this->admin('vis-actions');
        $tenant = $this->createTestTenant('vis-actions-'.bin2hex(random_bytes(3)), 'Pesantren Action Visit');
        $visit = app(PlatformVisitService::class)->create([
            'tenant_id' => $tenant->id, 'type' => 'workshop', 'scheduled_at' => now()->addDays(2), 'status' => 'scheduled',
            'needs' => ['description' => 'Workshop admin.'],
        ], $admin->id);
        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/platform-visit-schedules/'.$visit->id.'/reschedule', [
            'scheduled_at' => now()->addDays(3)->format('Y-m-d H:i:s'), 'reason' => 'Petugas berhalangan.',
        ])->assertRedirect();
        $this->assertSame('coordinating', $visit->fresh()->status);
        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/platform-visit-schedules/'.$visit->id.'/confirm')->assertRedirect();
        $this->assertSame('scheduled', $visit->fresh()->status);
        $this->assertNull($visit->fresh()->pending_scheduled_at);
    }

    public function test_akun_tenant_ditolak(): void
    {
        $tenant = $this->createTestTenant('vis-boundary-'.bin2hex(random_bytes(3)), 'Pesantren Boundary Visit');
        $user = User::withoutGlobalScopes()->create([
            'name' => 'Staf Tenant', 'email' => 'vis-boundary-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji', 'tenant_id' => $tenant->id,
        ]);
        $this->actingAs($user)->get('/platform/platform-visit-schedules')->assertForbidden();
    }

    private function admin(string $prefix): User
    {
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Pendampingan', 'email' => $prefix.'-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji', 'tenant_id' => null,
        ]);
        $admin->assignRole('super_admin');

        return $admin;
    }
}
