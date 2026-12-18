<?php

namespace Tests\Feature;

use App\Filament\Resources\PlatformVisitSchedules\Pages\ListPlatformVisitSchedules;
use App\Filament\Resources\PlatformVisitSchedules\PlatformVisitScheduleResource;
use App\Models\PlatformVisitSchedule;
use App\Models\User;
use App\Services\PlatformVisitService;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformVisitTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions', 'model_has_roles',
            'platform_visit_schedules', 'platform_visit_reports', 'platform_support_tickets', 'platform_support_ticket_status_changes',
            'platform_support_replies', 'platform_support_attachments',
        ]);
        $this->truncatePpdbTables([
            'platform_visit_reports', 'platform_visit_schedules', 'platform_support_replies',
            'platform_support_ticket_status_changes', 'platform_support_attachments', 'platform_support_tickets', 'model_has_roles',
            'domains', 'tenants', 'users', 'roles', 'permissions',
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        DB::table('tenants')->insert([
            'id' => 'visit-a', 'name' => 'Pesantren A', 'is_active' => true, 'status' => 'active',
            'data' => json_encode([]), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tenants')->insert([
            'id' => 'visit-b', 'name' => 'Pesantren B', 'is_active' => true, 'status' => 'active',
            'data' => json_encode([]), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_one_visit_per_day_reschedule_keeps_old_date_until_confirmed(): void
    {
        $actor = $this->makeAdmin();
        $service = app(PlatformVisitService::class);

        $first = $service->create([
            'tenant_id' => 'visit-a',
            'type' => 'technical',
            'scheduled_at' => '2026-12-15 09:00:00',
            'status' => 'scheduled',
            'needs' => ['Server', 'DNS'],
        ], $actor->id);

        try {
            $service->create([
                'tenant_id' => 'visit-b',
                'type' => 'workshop',
                'scheduled_at' => '2026-12-15 14:00:00',
                'status' => 'scheduled',
            ], $actor->id);
            $this->fail('Tanggal yang sudah terisi harus ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('scheduled_at', $exception->errors());
        }

        $rescheduled = $service->reschedule($first, '2026-12-16 10:00:00', $actor->id, 'Staf Superadmin memilih tanggal pengganti');
        $this->assertSame('coordinating', $rescheduled->status);
        $this->assertSame('2026-12-15', $rescheduled->scheduled_at->format('Y-m-d'));
        $this->assertSame('2026-12-16', $rescheduled->pending_scheduled_at->format('Y-m-d'));

        $confirmed = $service->confirm($rescheduled, $actor->id);
        $this->assertSame('scheduled', $confirmed->status);
        $this->assertSame('2026-12-16', $confirmed->scheduled_at->format('Y-m-d'));
        $this->assertNull($confirmed->pending_scheduled_at);
        $history = $confirmed->fresh()->change_history;
        $this->assertSame(['rescheduled', 'schedule_confirmed'], collect($history)->pluck('event')->all());
        $this->assertSame($actor->id, data_get($history, '0.actor_user_id'));
        $this->assertSame('Staf Superadmin memilih tanggal pengganti', data_get($history, '0.reason'));
        $this->assertNotNull(data_get($history, '0.recorded_at'));

        $this->assertDatabaseCount('platform_visit_schedules', 1);
    }

    public function test_mitra_dapat_mengajukan_pendampingan_tanpa_tanggal_dan_membatalkannya_saat_menunggu(): void
    {
        $actor = $this->makeAdmin();
        $service = app(PlatformVisitService::class);

        $visit = $service->request([
            'tenant_id' => 'visit-a',
            'type' => 'technical',
            'needs' => ['description' => 'Pendampingan konfigurasi website dan pelatihan admin.'],
            'location' => 'Jl. Pesantren No. 1',
            'superadmin_contact' => ['name' => 'Admin Pesantren', 'wa' => '628111111111'],
        ], $actor->id);

        $this->assertSame('waiting_contact', $visit->status);
        $this->assertNull($visit->scheduled_at);
        $this->assertSame('visit-a', $visit->tenant_id);

        $cancelled = $service->cancel($visit, $actor->id, 'Kebutuhan sudah selesai melalui bantuan online.');
        $this->assertSame('cancelled', $cancelled->status);
        $this->assertNotNull($cancelled->cancelled_at);
        $this->assertSame('cancelled', data_get($cancelled->change_history, '0.event'));
        $this->assertSame($actor->id, data_get($cancelled->change_history, '0.actor_user_id'));
    }

    public function test_resource_pendampingan_hanya_untuk_superadmin_platform(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin);

        Livewire::test(ListPlatformVisitSchedules::class)
            ->assertSuccessful();
        $this->assertTrue(PlatformVisitScheduleResource::canAccess());

        $tenantUser = User::withoutGlobalScopes()->create([
            'name' => 'Admin Visit Tenant',
            'email' => 'tenant-visit@pesantren.test',
            'tenant_id' => 'visit-a',
            'password' => 'kata-sandi-uji',
        ]);
        $tenantUser->assignRole('super_admin');
        $this->actingAs($tenantUser);

        $this->assertFalse(PlatformVisitScheduleResource::canAccess());
    }

    public function test_cancel_report_and_follow_up_ticket_keep_visit_history(): void
    {
        $actor = $this->makeAdmin();
        $service = app(PlatformVisitService::class);

        $visit = $service->create([
            'tenant_id' => 'visit-a',
            'type' => 'workshop',
            'scheduled_at' => '2026-12-18 09:00:00',
            'status' => 'scheduled',
            'needs' => ['Workshop pengguna'],
        ], $actor->id);

        $report = $service->report($visit, $actor->id, [
            'objective' => 'Memastikan workshop berjalan.',
            'activities' => ['Sesi 1', 'Sesi 2'],
            'results' => ['Dua kebutuhan terselesaikan'],
            'follow_up' => ['Perlu konfigurasi modul'],
            'documentation' => ['foto-1.jpg'],
        ]);

        $this->assertSame('completed', $visit->fresh()->status);
        $this->assertSame('Pesantren A', $report->tenant->name);

        $ticket = $service->createFollowUpTicket($visit, $actor->id, [
            'subject' => 'Konfigurasi modul setelah kunjungan',
            'description' => 'Hasil workshop memerlukan tindak lanjut teknis.',
            'priority' => 'high',
        ]);

        $this->assertSame('visit-a', $ticket->tenant_id);
        $this->assertSame($ticket->getKey(), $visit->fresh()->support_ticket_id);

        $cancelled = $service->create([
            'tenant_id' => 'visit-b',
            'type' => 'technical',
            'scheduled_at' => '2026-12-19 09:00:00',
            'status' => 'scheduled',
        ], $actor->id);
        $cancelled = $service->cancel($cancelled, $actor->id, 'Mitra membatalkan jadwal');

        $this->assertSame('cancelled', $cancelled->status);
        $this->assertSame('Mitra membatalkan jadwal', $cancelled->cancellation_reason);
        $this->assertNotNull($cancelled->cancelled_at);
    }

    public function test_detail_kunjungan_merender_kebutuhan_kontak_dan_riwayat_baca_saja(): void
    {
        $actor = $this->makeAdmin();
        $visit = app(PlatformVisitService::class)->create([
            'tenant_id' => 'visit-a',
            'type' => 'technical',
            'scheduled_at' => '2026-12-20 09:00:00',
            'status' => 'scheduled',
            'needs' => ['description' => 'Konfigurasi domain dan pelatihan admin.'],
            'location' => 'Jl. Pesantren No. 1',
            'superadmin_contact' => ['name' => 'Admin Pesantren', 'wa' => '628111111111'],
        ], $actor->id)->load(['tenant', 'officer', 'creator', 'reports']);

        $html = view('filament.platform-visit-schedules.detail', [
            'record' => $visit,
            'history' => collect(),
            'centralActors' => collect(),
        ])->render();

        $this->assertStringContainsString('Pesantren A', $html);
        $this->assertStringContainsString('Konfigurasi domain dan pelatihan admin.', $html);
        $this->assertStringContainsString('Admin Pesantren', $html);
        $this->assertStringContainsString('Belum ada perubahan tersimpan.', $html);
    }

    private function makeAdmin(): User
    {
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Petugas VIS',
            'email' => 'vis@pesantren.test',
            'tenant_id' => null,
            'password' => 'kata-sandi-uji',
        ]);
        $admin->assignRole('super_admin');

        return $admin;
    }
}
