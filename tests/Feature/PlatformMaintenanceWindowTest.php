<?php

namespace Tests\Feature;

use App\Filament\Resources\PlatformMaintenanceWindows\PlatformMaintenanceWindowResource;
use App\Models\PlatformMaintenanceWindow;
use App\Models\User;
use App\Services\PlatformMaintenanceService;
use Illuminate\Validation\ValidationException;
use LogicException;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformMaintenanceWindowTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'platform_maintenance_windows', 'roles', 'permissions', 'model_has_roles',
        ]);
        if (! Schema::connection('pgsql')->hasColumn('platform_maintenance_windows', 'delivery_revision')) {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }
        $this->truncatePpdbTables([
            'platform_maintenance_windows', 'model_has_roles', 'domains', 'tenants', 'users', 'roles', 'permissions',
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    }

    public function test_draft_pemeliharaan_menormalkan_scope_semua_pesantren(): void
    {
        $admin = $this->admin();
        $window = app(PlatformMaintenanceService::class)->createDraft([
            'service_key' => 'platform-web',
            'service_label' => 'Website pusat',
            'target_scope' => PlatformMaintenanceWindow::TARGET_ALL,
            'tenant_id' => 'nilai-yang-dibuang',
            'title' => 'Pemeliharaan website',
            'description' => 'Website akan mengalami jeda singkat.',
        ], $admin);

        $this->assertSame(PlatformMaintenanceWindow::STATUS_DRAFT, $window->status);
        $this->assertNull($window->tenant_id);
        $this->assertSame($admin->id, $window->created_by_user_id);
    }

    public function test_scope_satu_pesantren_memerlukan_tenant_valid(): void
    {
        $tenant = $this->createTestTenant('maintenance-tenant', 'Pesantren Maintenance');
        $service = app(PlatformMaintenanceService::class);

        $window = $service->createDraft([
            'service_key' => 'database-pusat',
            'service_label' => 'Database pusat',
            'target_scope' => PlatformMaintenanceWindow::TARGET_TENANT,
            'tenant_id' => $tenant->id,
            'title' => 'Pemeliharaan khusus mitra',
            'description' => 'Pemeliharaan untuk layanan mitra.',
        ]);

        $this->assertSame($tenant->id, $window->tenant_id);
        $this->assertSame('Pesantren Maintenance', $service->preview($window)['audience']);
    }

    public function test_pratinjau_menghitung_reminder_dan_kanal_pengiriman(): void
    {
        $window = app(PlatformMaintenanceService::class)->createDraft($this->attributes());
        $preview = app(PlatformMaintenanceService::class)->preview($window);

        $this->assertSame(
            $window->starts_at->copy()->subDay()->toIso8601String(),
            $preview['reminder_24h_at']->toIso8601String(),
        );
        $this->assertSame(
            $window->starts_at->copy()->subHour()->toIso8601String(),
            $preview['reminder_1h_at']->toIso8601String(),
        );
        $this->assertTrue($preview['delivery_enabled']);
        $this->assertSame(['inbox', 'whatsapp'], $preview['channels']);
    }

    public function test_view_pratinjau_menampilkan_reminder_dan_delivery_tetap_nonaktif(): void
    {
        $window = app(PlatformMaintenanceService::class)->createDraft($this->attributes());
        $preview = app(PlatformMaintenanceService::class)->preview($window);
        $html = view('filament.platform-maintenance-windows.preview', compact('preview', 'window'))->render();

        $this->assertStringContainsString('Pengingat H-24', $html);
        $this->assertStringContainsString($preview['reminder_24h_at']->format('d M Y H:i'), $html);
        $this->assertStringContainsString('Pengingat H-1', $html);
        $this->assertStringContainsString($preview['reminder_1h_at']->format('d M Y H:i'), $html);
        $this->assertStringContainsString('Aktif', $html);
    }

    public function test_jadwal_menjalani_lifecycle_dan_operasi_idempoten(): void
    {
        $admin = $this->admin();
        $window = app(PlatformMaintenanceService::class)->createDraft($this->attributes(), $admin);

        $scheduled = app(PlatformMaintenanceService::class)->schedule($window, $admin);
        $announcedAt = $scheduled->announced_at?->toIso8601String();
        $scheduledAgain = app(PlatformMaintenanceService::class)->schedule($scheduled, $admin);
        $this->assertSame($announcedAt, $scheduledAgain->announced_at?->toIso8601String());

        $active = app(PlatformMaintenanceService::class)->start($scheduledAgain, $admin);
        $completed = app(PlatformMaintenanceService::class)->recover($active, $admin, 'Semua layanan normal kembali.');
        $completedAgain = app(PlatformMaintenanceService::class)->recover($completed, $admin, 'Catatan kedua diabaikan.');

        $this->assertSame(PlatformMaintenanceWindow::STATUS_ACTIVE, $active->status);
        $this->assertSame(PlatformMaintenanceWindow::STATUS_COMPLETED, $completed->status);
        $this->assertSame('Semua layanan normal kembali.', $completed->recovery_note);
        $this->assertSame($completed->recovery_note, $completedAgain->recovery_note);
        $this->assertTrue($completedAgain->isTerminal());
    }

    public function test_pembatalan_menyimpan_alasan_dan_tidak_mengubah_alasan_idempoten(): void
    {
        $admin = $this->admin();
        $window = app(PlatformMaintenanceService::class)->createDraft($this->attributes(), $admin);

        $cancelled = app(PlatformMaintenanceService::class)->cancel($window, $admin, 'Perubahan jadwal dari provider.');
        $again = app(PlatformMaintenanceService::class)->cancel($cancelled, $admin, 'Alasan kedua.');

        $this->assertSame(PlatformMaintenanceWindow::STATUS_CANCELLED, $cancelled->status);
        $this->assertSame('Perubahan jadwal dari provider.', $cancelled->cancellation_reason);
        $this->assertSame($cancelled->cancellation_reason, $again->cancellation_reason);
    }

    public function test_waktu_tidak_valid_ditolak_server_side(): void
    {
        $service = app(PlatformMaintenanceService::class);
        $attributes = $this->attributes();
        $attributes['starts_at'] = now()->addHours(2);
        $attributes['ends_at'] = now()->addHour();

        $this->expectException(ValidationException::class);
        $service->createDraft($attributes);
    }

    public function test_pengumuman_menolak_waktu_mulai_yang_sudah_lewat_server_side(): void
    {
        $service = app(PlatformMaintenanceService::class);
        $attributes = $this->attributes();
        $attributes['starts_at'] = now()->subMinute();
        $attributes['ends_at'] = now()->addMinute();
        $window = $service->createDraft($attributes);

        $this->expectException(ValidationException::class);
        $service->schedule($window, $this->admin());
    }

    public function test_edit_jadwal_terjadwal_mewajibkan_waktu_mulai_dan_selesai(): void
    {
        $service = app(PlatformMaintenanceService::class);
        $attributes = $this->attributes();
        $attributes['starts_at'] = null;
        $attributes['ends_at'] = null;

        try {
            $service->prepareScheduledAttributes($attributes);
            $this->fail('Jadwal terjadwal tanpa waktu seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('starts_at', $exception->errors());
            $this->assertArrayHasKey('ends_at', $exception->errors());
        }
    }

    public function test_edit_jadwal_terjadwal_menolak_waktu_mulai_yang_sudah_lewat(): void
    {
        $service = app(PlatformMaintenanceService::class);
        $attributes = $this->attributes();
        $attributes['starts_at'] = now()->subMinute();
        $attributes['ends_at'] = now()->addMinute();

        $this->expectException(ValidationException::class);
        $service->prepareScheduledAttributes($attributes);
    }

    public function test_transisi_pulih_dari_draft_ditolak_server_side(): void
    {
        $service = app(PlatformMaintenanceService::class);
        $window = $service->createDraft($this->attributes());

        $this->expectException(LogicException::class);
        $service->recover($window, null);
    }

    public function test_resource_pemeliharaan_hanya_dapat_diakses_superadmin_platform(): void
    {
        $tenant = $this->createTestTenant('maintenance-resource-tenant', 'Pesantren Resource Boundary');
        $tenantUser = User::withoutGlobalScopes()->create([
            'name' => 'Staf Tenant Maintenance',
            'email' => 'staf-maintenance-boundary@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => $tenant->id,
        ]);
        $this->actingAs($tenantUser);
        $this->assertFalse(PlatformMaintenanceWindowResource::canAccess());

        $this->actingAs($this->admin());
        $this->assertTrue(PlatformMaintenanceWindowResource::canAccess());
    }

    /** @return array<string, mixed> */
    private function attributes(): array
    {
        return [
            'service_key' => 'platform-web',
            'service_label' => 'Website pusat',
            'target_scope' => PlatformMaintenanceWindow::TARGET_ALL,
            'title' => 'Pemeliharaan terjadwal',
            'description' => 'Website pusat akan dipelihara.',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
        ];
    }

    private function admin(): User
    {
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Maintenance',
            'email' => 'admin-maintenance-'.str()->random(8).'@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        $admin->assignRole('super_admin');

        return $admin;
    }
}
