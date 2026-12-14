<?php

namespace Tests\Feature;

use App\Filament\Pages\TenantVisits;
use App\Models\PlatformVisitSchedule;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class TenantVisitsTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions', 'model_has_roles',
            'platform_visit_schedules', 'platform_visit_reports',
        ]);
        $this->truncatePpdbTables([
            'platform_visit_reports', 'platform_visit_schedules', 'model_has_roles',
            'domains', 'tenants', 'users', 'roles', 'permissions',
        ]);

        $this->tenant = $this->createProvisionedTenant(
            'tenant-visits-'.str()->lower(str()->random(6)),
            'Pesantren Uji Pendampingan',
            'tenant-visits-'.str()->lower(str()->random(6)).'.localhost',
        );
        tenancy()->initialize($this->tenant);
        Filament::setCurrentPanel(Filament::getPanel('tenant'));
    }

    protected function tearDown(): void
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        if (isset($this->tenant)) {
            $this->cleanupProvisionedTenantDatabase((string) $this->tenant->getTenantKey());
        }

        parent::tearDown();
    }

    public function test_halaman_tenant_mengirim_permohonan_tanpa_tanggal_dengan_kontak_superadmin(): void
    {
        $superadmin = $this->buatPenggunaTenant('Superadmin Kontak', 'kontak-superadmin@tenant.test', '628111111111', 'super_admin');
        $pengaju = $this->buatPenggunaTenant('Admin Pengaju', 'admin-pengaju@tenant.test', '628222222222', 'admin_pesantren');
        $this->actingAs($pengaju);

        $halaman = Livewire::test(TenantVisits::class)
            ->assertOk()
            ->set('type', 'technical')
            ->set('needs', 'Pendampingan konfigurasi website dan pelatihan admin.')
            ->call('requestVisit')
            ->assertHasNoFormErrors();

        $visit = PlatformVisitSchedule::query()->where('tenant_id', $this->tenant->getTenantKey())->latest('id')->firstOrFail();

        $this->assertSame('waiting_contact', $visit->status);
        $this->assertNull($visit->scheduled_at);
        $selectedSuperadmin = User::withoutGlobalScopes()
            ->whereHas('roles', fn ($query) => $query->where('name', 'super_admin')->where('guard_name', 'web'))
            ->orderBy('id')
            ->firstOrFail();
        $this->assertSame($selectedSuperadmin->name, data_get($visit->superadmin_contact, 'name'));
        $this->assertSame($selectedSuperadmin->email, data_get($visit->superadmin_contact, 'email'));
        $this->assertSame((string) ($selectedSuperadmin->phone ?? ''), data_get($visit->superadmin_contact, 'wa'));
        $this->assertNotSame($pengaju->email, data_get($visit->superadmin_contact, 'email'));
        $this->assertNull($visit->created_by_user_id);
        $this->assertSame($pengaju->id, $visit->created_by_tenant_user_id);
        $this->assertSame($pengaju->email, data_get($visit->created_by_tenant_user_snapshot, 'email'));
        $this->assertSame('waiting_contact', $halaman->instance()->getViewData()['visits']->first()->status);

        $halaman->set('cancellationReason', 'Kebutuhan sudah selesai melalui bantuan online.')
            ->call('cancelVisit', $visit->id)
            ->assertHasNoFormErrors();
        $visit->refresh();
        $this->assertSame('cancelled', $visit->status);
        $this->assertNull($visit->cancelled_by_user_id);
        $this->assertSame($pengaju->id, $visit->cancelled_by_tenant_user_id);
        $this->assertSame($pengaju->email, data_get($visit->cancelled_by_tenant_user_snapshot, 'email'));
        $this->assertSame('tenant', data_get($visit->change_history, '0.actor_scope'));
    }

    public function test_halaman_tenant_memiliki_kalender_minggu_bulan_dan_menampilkan_jadwal(): void
    {
        $superadmin = $this->buatPenggunaTenant('Superadmin Kalender', 'kalender-superadmin@tenant.test', null, 'super_admin');
        $this->actingAs($superadmin);
        $scheduledAt = now()->startOfMonth()->startOfWeek(Carbon::MONDAY)->addDays(2)->setTime(9, 30);

        $visit = PlatformVisitSchedule::query()->create([
            'tenant_id' => $this->tenant->getTenantKey(),
            'type' => 'workshop',
            'scheduled_at' => $scheduledAt,
            'original_scheduled_at' => $scheduledAt,
            'status' => 'scheduled',
            'needs' => ['description' => 'Workshop penggunaan modul.'],
            'location' => 'Aula Pesantren',
            'superadmin_contact' => ['name' => $superadmin->name],
            'created_by_user_id' => null,
            'created_by_tenant_user_id' => $superadmin->id,
            'created_by_tenant_user_snapshot' => ['name' => $superadmin->name],
        ]);

        $halaman = Livewire::test(TenantVisits::class)
            ->assertOk()
            ->assertSee('Kalender dan riwayat pendampingan')
            ->assertSee('Workshop')
            ->assertSet('calendarView', 'month')
            ->call('setCalendarView', 'week')
            ->assertSet('calendarView', 'week')
            ->assertSee($visit->scheduled_at->format('H:i'));

        $calendar = $halaman->instance()->getViewData()['calendarDays'];
        $this->assertTrue(collect($calendar)->contains(
            fn (array $day): bool => $day['date'] === $visit->scheduled_at->toDateString()
                && $day['visits']->contains(fn (PlatformVisitSchedule $item): bool => $item->is($visit)),
        ));
    }

    private function buatPenggunaTenant(string $name, string $email, ?string $phone, string $role): User
    {
        $user = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->getTenantKey(),
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => 'kata-sandi-uji',
        ]);
        $user->assignRole($role);

        return $user->fresh();
    }
}
