<?php

namespace Tests\Feature;

use App\Filament\Pages\LogGangguan;
use App\Models\PlatformIncident;
use App\Models\PlatformAnnouncement;
use App\Models\PlatformSupportTicket;
use App\Models\User;
use App\Services\PlatformIncidentService;
use App\Services\PlatformOperationsSnapshot;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformIncidentTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions', 'model_has_roles',
            'platform_support_tickets', 'platform_support_ticket_status_changes', 'platform_support_replies', 'platform_support_attachments',
            'platform_incidents', 'platform_announcements',
        ]);
        $this->truncatePpdbTables([
            'platform_support_ticket_status_changes', 'platform_support_replies', 'platform_support_attachments', 'platform_support_tickets',
            'platform_incidents', 'platform_announcements', 'model_has_roles', 'domains', 'tenants', 'users', 'roles', 'permissions',
        ]);

        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_incident_berulang_dijaga_satu_tiket_dan_pulih_setelah_dua_sinyal_normal(): void
    {
        $actor = $this->makePlatformAdmin();

        DB::table('tenants')->insert([
            'id' => 'ops-tenant',
            'name' => 'Pesantren OPS',
            'is_active' => true,
            'status' => 'active',
            'data' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $announcement = PlatformAnnouncement::query()->create([
            'target_scope' => 'tenant', 'tenant_id' => 'ops-tenant', 'title' => 'HTTPS perlu diperpanjang',
            'body' => 'Tindak lanjut teknis untuk tenant.', 'category' => 'teknis', 'priority' => 'penting',
            'status' => 'published', 'published_at' => now(),
        ]);

        $service = app(PlatformIncidentService::class);

        $incident = $service->recordFailure(
            'ops-tenant',
            'website',
            'homepage-unreachable',
            ['result' => 'connection_timeout', 'response_ms' => null],
            'high',
            'monitoring',
            $actor->id,
            $announcement->id,
        );

        $repeat = $service->recordFailure(
            'ops-tenant',
            'website',
            'homepage-unreachable',
            ['result' => 'connection_timeout', 'response_ms' => null],
            'high',
            'monitoring',
            $actor->id,
        );

        $this->assertSame($incident->id, $repeat->id);
        $this->assertSame($announcement->id, $repeat->fresh()->platform_announcement_id);
        $this->assertDatabaseCount('platform_support_tickets', 1);
        $this->assertCount(2, $repeat->fresh()->evidence);

        $service->recordNormal(
            'ops-tenant',
            'website',
            'homepage-unreachable',
            ['result' => 'healthy', 'response_ms' => 420],
            $actor->id,
        );

        $recovering = $repeat->fresh();
        $this->assertSame('recovering', $recovering->status);
        $this->assertSame(1, $recovering->consecutive_normal_results);
        $this->assertDatabaseHas('platform_support_tickets', [
            'id' => $recovering->support_ticket_id,
            'status' => 'open',
        ]);

        $recovered = $service->recordNormal(
            'ops-tenant',
            'website',
            'homepage-unreachable',
            ['result' => 'healthy', 'response_ms' => 380],
            $actor->id,
        );

        $this->assertSame('recovered', $recovered?->status);
        $this->assertNotNull($recovered?->resolved_at);
        $this->assertDatabaseHas('platform_support_tickets', [
            'id' => $recovered->support_ticket_id,
            'status' => 'closed',
        ]);
        $this->assertDatabaseHas('platform_support_ticket_status_changes', [
            'platform_support_ticket_id' => $recovered->support_ticket_id,
            'event_type' => 'transition',
            'from_status' => 'open',
            'to_status' => 'closed',
            'actor_user_id' => $actor->id,
        ]);

        $reopened = $service->recordFailure(
            'ops-tenant',
            'website',
            'homepage-unreachable',
            ['result' => 'connection_timeout', 'response_ms' => null],
            'high',
            'monitoring',
            $actor->id,
        );

        $this->assertSame($incident->id, $reopened->id);
        $this->assertSame(1, $reopened->reopen_count);
        $this->assertDatabaseCount('platform_support_tickets', 1);
        $this->assertDatabaseHas('platform_support_tickets', [
            'id' => $reopened->support_ticket_id,
            'status' => 'open',
        ]);
        $this->assertDatabaseHas('platform_support_ticket_status_changes', [
            'platform_support_ticket_id' => $reopened->support_ticket_id,
            'event_type' => 'transition',
            'from_status' => 'closed',
            'to_status' => 'open',
            'actor_user_id' => $actor->id,
        ]);
    }

    public function test_snapshot_dan_log_gangguan_hanya_untuk_superadmin(): void
    {
        $actor = $this->makePlatformAdmin();

        DB::table('tenants')->insert([
            'id' => 'ops-snapshot',
            'name' => 'Pesantren Snapshot',
            'is_active' => true,
            'status' => 'active',
            'data' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(PlatformIncidentService::class)->recordFailure(
            'ops-snapshot',
            'database',
            'database-unavailable',
            ['result' => 'connection_failed'],
            'critical',
            'health_check',
            $actor->id,
        );

        $snapshot = app(PlatformOperationsSnapshot::class)->capture();
        $this->assertCount(1, $snapshot['active_incidents']);
        $this->assertSame('database-unavailable', $snapshot['active_incidents'][0]['incident_key']);
        $this->assertSame('Layanan teknis', $snapshot['active_incidents'][0]['service_scope']);
        $this->assertSame('ok', $snapshot['data_status']['incidents']['status']);

        $this->actingAs($actor);
        Livewire::test(LogGangguan::class)
            ->assertSuccessful()
            ->assertSee('database-unavailable');

        $tenantUser = User::withoutGlobalScopes()->create([
            'name' => 'Admin Tenant',
            'email' => 'tenant-ops@pesantren.test',
            'tenant_id' => 'ops-snapshot',
            'password' => 'kata-sandi-uji',
        ]);
        $this->actingAs($tenantUser);
        $this->assertFalse(LogGangguan::canAccess());
    }

    public function test_normal_result_tanpa_insiden_tidak_membuat_record_baru(): void
    {
        $service = app(PlatformIncidentService::class);

        $result = $service->recordNormal(
            'tenant-tanpa-insiden',
            'database',
            'database-available',
            ['result' => 'healthy'],
        );

        $this->assertNull($result);
        $this->assertDatabaseCount('platform_incidents', 0);
    }

    private function makePlatformAdmin(): User
    {
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Operator OPS',
            'email' => 'ops@pesantren.test',
            'tenant_id' => null,
            'password' => 'kata-sandi-uji',
        ]);
        $admin->assignRole('super_admin');

        return $admin;
    }
}
