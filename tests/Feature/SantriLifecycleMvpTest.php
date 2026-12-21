<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\ApprovalRequest;
use Modules\Core\Models\ApprovalRule;
use Modules\Kesantrian\Models\Alumni;
use Modules\Kesantrian\Models\PermintaanPerubahanStatusSantri;
use Modules\Kesantrian\Models\PenempatanKelas;
use Modules\Kesantrian\Models\Santri;
use Modules\Kesantrian\Models\StatusSantri;
use Modules\Kesantrian\Services\SantriService;
use Modules\Kesantrian\Services\SantriStatusChangeService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use RuntimeException;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class SantriLifecycleMvpTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenant;

    private ?Tenant $tenantBForIsolation = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'users', 'santri', 'status_santri', 'alumni',
            'approval_rule', 'approval_request', 'permintaan_perubahan_status_santri',
            'roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions',
        ]);
        $suffix = str()->lower(str()->random(8));
        $this->tenant = $this->createProvisionedTenant("sis-lifecycle-{$suffix}", 'Tenant SIS Uji', "sis-lifecycle-{$suffix}.localhost");
        tenancy()->initialize($this->tenant);
    }

    protected function tearDown(): void
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        if ($this->tenantBForIsolation !== null) {
            $this->cleanupProvisionedTenantDatabase($this->tenantBForIsolation->getKey());
        }

        parent::tearDown();
    }

    public function test_new_student_and_initial_status_roll_back_together(): void
    {
        $failNextStatusWrite = true;
        StatusSantri::creating(function () use (&$failNextStatusWrite): void {
            if ($failNextStatusWrite) {
                $failNextStatusWrite = false;
                throw new RuntimeException('simulated initial status write failure');
            }
        });

        try {
            app(SantriService::class)->create([
                'tenant_id' => $this->tenant->getKey(),
                'nis' => 'SIS-ROLLBACK-CREATE',
                'nama' => 'Santri Uji Rollback',
                'tanggal_lahir' => '2012-01-01',
                'jenis_kelamin' => 'L',
            ]);
            $this->fail('Student creation should fail when the initial status cannot be written.');
        } catch (RuntimeException $exception) {
            $this->assertSame('simulated initial status write failure', $exception->getMessage());
        }

        $this->assertSame(0, Santri::query()->where('nis', 'SIS-ROLLBACK-CREATE')->count());
        $this->assertSame(0, StatusSantri::query()->where('tenant_id', $this->tenant->getKey())->count());
    }

    public function test_legacy_direct_status_mutation_service_is_closed(): void
    {
        $santri = app(SantriService::class)->create([
            'tenant_id' => $this->tenant->getKey(),
            'nis' => 'SIS-ROLLBACK-STATUS',
            'nama' => 'Santri Uji Status',
            'tanggal_lahir' => '2012-01-01',
            'jenis_kelamin' => 'L',
        ]);

        try {
            app(SantriService::class)->ubahStatus($santri, 'cuti', 'Uji rollback');
            $this->fail('Legacy direct status mutations must be closed.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('SantriStatusChangeService', $exception->getMessage());
        }

        try {
            $santri->update(['status' => 'cuti']);
            $this->fail('A direct model update must not bypass the approval workflow.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('alur persetujuan', $exception->getMessage());
        }

        $this->assertSame('aktif', $santri->fresh()->status);
        $this->assertSame(['aktif'], $santri->statusHistory()->orderBy('id')->pluck('status')->all());
    }

    public function test_create_cannot_set_lulus_without_alumni_lifecycle(): void
    {
        try {
            app(SantriService::class)->create([
                'tenant_id' => $this->tenant->getKey(),
                'nis' => 'SIS-NO-ORPHAN-ALUMNI-CREATE',
                'nama' => 'Santri Uji Alumni Create',
                'tanggal_lahir' => '2012-01-01',
                'jenis_kelamin' => 'L',
                'status' => 'lulus',
            ]);
            $this->fail('Santri berstatus lulus harus melewati alur yang membuat record alumni.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertSame(
                'Status awal tidak valid; kelulusan harus melalui alur luluskan agar record alumni dibuat.',
                $exception->getMessage(),
            );
        }

        $this->assertDatabaseCount('santri', 0);
        $this->assertDatabaseCount('status_santri', 0);
        $this->assertDatabaseCount('alumni', 0);
    }

    public function test_generic_status_change_cannot_mark_santri_graduated_without_alumni_record(): void
    {
        $santri = app(SantriService::class)->create([
            'tenant_id' => $this->tenant->getKey(),
            'nis' => 'SIS-NO-ORPHAN-ALUMNI',
            'nama' => 'Santri Uji Jalur Lulus',
            'tanggal_lahir' => '2012-01-01',
            'jenis_kelamin' => 'L',
        ]);

        try {
            app(SantriService::class)->ubahStatus($santri, 'lulus', 'Uji jalur generik');
            $this->fail('Kelulusan harus memakai alur yang membuat status dan record alumni bersama.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('SantriStatusChangeService', $exception->getMessage());
        }

        $this->assertSame('aktif', $santri->fresh()->status);
        $this->assertSame(['aktif'], $santri->statusHistory()->orderBy('id')->pluck('status')->all());
        $this->assertDatabaseMissing('alumni', ['santri_id' => $santri->getKey()]);
    }

    public function test_legacy_status_and_graduation_methods_cannot_bypass_approval(): void
    {
        $service = app(SantriService::class);
        $santri = $service->create([
            'tenant_id' => $this->tenant->getKey(),
            'nis' => 'SIS-001',
            'nama' => 'Santri Sintetis',
            'tanggal_lahir' => '2012-01-01',
            'jenis_kelamin' => 'L',
        ]);

        $this->assertSame('aktif', $santri->fresh()->status);
        $this->assertDatabaseHas('status_santri', [
            'tenant_id' => $this->tenant->getKey(),
            'santri_id' => $santri->getKey(),
            'status' => 'aktif',
            'alasan' => 'Pendaftaran baru',
        ]);

        foreach ([
            fn () => $service->ubahStatus($santri, 'cuti', 'Sakit', 14),
            fn () => $service->reaktivasi($santri),
            fn () => $service->luluskan($santri, '2026', 'Kuliah', 'Universitas Uji'),
        ] as $legacyMutation) {
            try {
                $legacyMutation();
                $this->fail('Legacy status or graduation methods must not mutate SIS data.');
            } catch (\LogicException) {
                $this->assertSame('aktif', $santri->fresh()->status);
            }
        }

        $this->assertSame(['aktif'], $santri->statusHistory()->orderBy('id')->pluck('status')->all());
        $this->assertDatabaseMissing('alumni', ['santri_id' => $santri->getKey()]);
    }

    public function test_status_request_waits_for_configured_approver_and_is_idempotent(): void
    {
        $santri = app(SantriService::class)->create([
            'tenant_id' => $this->tenant->getKey(), 'nis' => 'SIS-APPROVAL-001',
            'nama' => 'Santri Persetujuan', 'tanggal_lahir' => '2012-01-01', 'jenis_kelamin' => 'L',
        ]);
        $requester = $this->userWithPermissions('pengaju-status', ['manage_santri']);
        $approver = $this->userWithRole('pimpinan-uji');
        $otherApprover = $this->userWithRole('staf-uji');
        $this->approvalRule('aktif', 'cuti', 'pimpinan-uji');

        $payload = ['tanggal_status' => '2026-12-20', 'alasan' => 'Pemulihan kesehatan', 'durasi_cuti_hari' => 14];
        $proposal = app(SantriStatusChangeService::class)->ajukan($santri, 'cuti', $payload, $requester);
        $again = app(SantriStatusChangeService::class)->ajukan($santri, 'cuti', $payload, $requester);

        $this->assertSame($proposal->getKey(), $again->getKey());
        $this->assertSame('aktif', $santri->fresh()->status);
        $this->assertSame(['aktif'], $santri->statusHistory()->orderBy('id')->pluck('status')->all());

        try {
            app(SantriStatusChangeService::class)->setujui($proposal->approvalMenunggu(), $otherApprover);
            $this->fail('A user without the configured role must not approve a status request.');
        } catch (AuthorizationException) {
            $this->assertSame('menunggu', $proposal->approvalMenunggu()->fresh()->status);
        }

        $this->assertTrue(app(SantriStatusChangeService::class)->setujui($proposal->approvalMenunggu(), $approver));
        $this->assertSame('cuti', $santri->fresh()->status);
        $this->assertSame(['aktif', 'cuti'], $santri->statusHistory()->orderBy('id')->pluck('status')->all());
        $this->assertSame('disetujui', $proposal->approvalMenunggu()?->status ?? ApprovalRequest::query()->where('approvable_type', PermintaanPerubahanStatusSantri::class)->firstOrFail()->status);
    }

    public function test_approver_from_another_tenant_cannot_decide_status_request(): void
    {
        $santri = app(SantriService::class)->create([
            'tenant_id' => $this->tenant->getKey(), 'nis' => 'SIS-TENANT-APPROVAL-001',
            'nama' => 'Santri Isolasi Approval', 'tanggal_lahir' => '2012-01-01', 'jenis_kelamin' => 'L',
        ]);
        $requester = $this->userWithPermissions('pengaju-isolasi', ['manage_santri']);
        $approverA = $this->userWithRole('pimpinan-isolasi');
        $this->approvalRule('aktif', 'cuti', 'pimpinan-isolasi');
        $proposal = app(SantriStatusChangeService::class)->ajukan($santri, 'cuti', [
            'tanggal_status' => '2026-12-20', 'alasan' => 'Cuti kesehatan', 'durasi_cuti_hari' => 7,
        ], $requester);
        $approval = $proposal->approvalMenunggu();
        $this->assertNotNull($approval);

        $suffix = str()->lower(str()->random(8));
        $tenantB = $this->createProvisionedTenant("sis-approval-isolation-{$suffix}", 'Tenant Approval B', "sis-approval-isolation-{$suffix}.localhost");
        $this->tenantBForIsolation = $tenantB;
        tenancy()->initialize($tenantB);
        $roleB = Role::findOrCreate('pimpinan-isolasi', 'web');
        $approverB = User::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->getKey(), 'name' => 'Pimpinan Tenant B',
            'email' => "pimpinan-{$suffix}@sis-lifecycle.test", 'password' => 'password123',
        ]);
        $approverB->assignRole($roleB);

        try {
            app(SantriStatusChangeService::class)->setujui($approval, $approverB);
            $this->fail('An approver from another tenant must not decide this request.');
        } catch (ModelNotFoundException) {
            // Tenant B cannot load Tenant A's approval request.
        }

        tenancy()->end();
        tenancy()->initialize($this->tenant);
        $this->assertSame('aktif', $santri->fresh()->status);
        $this->assertSame('menunggu', ApprovalRequest::query()->findOrFail($approval->getKey())->status);
    }

    public function test_missing_rule_and_cancellation_leave_status_unchanged(): void
    {
        $santri = app(SantriService::class)->create([
            'tenant_id' => $this->tenant->getKey(), 'nis' => 'SIS-APPROVAL-002',
            'nama' => 'Santri Pembatalan', 'tanggal_lahir' => '2012-01-01', 'jenis_kelamin' => 'L',
        ]);
        $requester = $this->userWithPermissions('pengaju-cancel', ['manage_santri']);
        $service = app(SantriStatusChangeService::class);

        try {
            $service->ajukan($santri, 'cuti', [
                'tanggal_status' => '2026-12-20', 'alasan' => 'Sakit', 'durasi_cuti_hari' => 5,
            ], $requester);
            $this->fail('Missing exact approval rule must fail closed.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('belum dikonfigurasi', $exception->getMessage());
        }

        $this->approvalRule('aktif', 'cuti', 'pimpinan-uji');
        $proposal = $service->ajukan($santri, 'cuti', [
            'tanggal_status' => '2026-12-20', 'alasan' => 'Sakit', 'durasi_cuti_hari' => 5,
        ], $requester);
        $service->batalkan($proposal, $requester, 'Koreksi tanggal dan durasi');

        $this->assertSame('aktif', $santri->fresh()->status);
        $this->assertSame(['aktif'], $santri->statusHistory()->orderBy('id')->pluck('status')->all());
        $this->assertSame('dibatalkan', ApprovalRequest::query()->where('approvable_type', PermintaanPerubahanStatusSantri::class)->firstOrFail()->status);
        $this->assertSame(1, PermintaanPerubahanStatusSantri::query()->count());
    }

    public function test_graduation_applies_alumni_status_and_closes_placement_only_after_approval(): void
    {
        $santri = app(SantriService::class)->create([
            'tenant_id' => $this->tenant->getKey(), 'nis' => 'SIS-APPROVAL-003',
            'nama' => 'Santri Lulus', 'tanggal_lahir' => '2012-01-01', 'jenis_kelamin' => 'L',
        ]);
        $kelas = \Modules\Kesantrian\Models\Kelas::create([
            'tenant_id' => $this->tenant->getKey(), 'nama_kelas' => 'XII-UJI', 'tingkat' => '12',
            'capacity' => 30, 'is_active' => true,
        ]);
        PenempatanKelas::create([
            'tenant_id' => $this->tenant->getKey(), 'santri_id' => $santri->getKey(), 'kelas_id' => $kelas->getKey(),
            'tahun_akademik' => '2026/2027', 'tanggal_penempatan' => '2026-07-01', 'is_current' => true,
        ]);
        $requester = $this->userWithPermissions('pengaju-lulus', ['manage_alumni']);
        $approver = $this->userWithRole('pimpinan-lulus-uji');
        $this->approvalRule('aktif', 'lulus', 'pimpinan-lulus-uji');

        $proposal = app(SantriStatusChangeService::class)->ajukan($santri, 'lulus', [
            'tanggal_status' => '2026-12-20', 'alasan' => 'Kelulusan tahun 2026', 'tahun_lulus' => '2026',
        ], $requester);
        $this->assertSame('aktif', $santri->fresh()->status);
        $this->assertDatabaseMissing('alumni', ['santri_id' => $santri->getKey()]);
        $this->assertSame(1, PenempatanKelas::query()->where('santri_id', $santri->getKey())->where('is_current', true)->count());

        $failNextAlumniCreate = true;
        Alumni::creating(function () use (&$failNextAlumniCreate): void {
            if ($failNextAlumniCreate) {
                $failNextAlumniCreate = false;
                throw new RuntimeException('simulated alumni write failure');
            }
        });
        try {
            app(SantriStatusChangeService::class)->setujui($proposal->approvalMenunggu(), $approver);
            $this->fail('A failed alumni write must roll back the status transition and approval decision.');
        } catch (RuntimeException $exception) {
            $this->assertSame('simulated alumni write failure', $exception->getMessage());
        }

        $this->assertSame('aktif', $santri->fresh()->status);
        $this->assertSame('menunggu', ApprovalRequest::query()->firstOrFail()->status);
        $this->assertDatabaseMissing('alumni', ['santri_id' => $santri->getKey()]);

        app(SantriStatusChangeService::class)->setujui($proposal->approvalMenunggu(), $approver);
        $alumni = Alumni::query()->where('santri_id', $santri->getKey())->firstOrFail();
        $this->assertSame('2026', $alumni->tahun_lulus);
        $this->assertSame('lulus', $santri->fresh()->status);
        $this->assertNull($santri->fresh()->kelas_id);
        $this->assertSame(0, PenempatanKelas::query()->where('santri_id', $santri->getKey())->where('is_current', true)->count());
        $this->assertSame(['aktif', 'lulus'], $santri->statusHistory()->orderBy('id')->pluck('status')->all());
    }

    private function userWithPermissions(string $name, array $permissions): User
    {
        $user = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->getKey(), 'name' => $name,
            'email' => $name.'@sis-lifecycle.test', 'password' => 'password123',
        ]);
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
            $user->givePermissionTo($permission);
        }

        return $user;
    }

    private function userWithRole(string $name): User
    {
        $role = Role::findOrCreate($name, 'web');
        $user = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->getKey(), 'name' => $name,
            'email' => $name.'@sis-lifecycle.test', 'password' => 'password123',
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function approvalRule(string $from, string $to, string $role): void
    {
        ApprovalRule::create([
            'tenant_id' => $this->tenant->getKey(),
            'approvable_type' => PermintaanPerubahanStatusSantri::class,
            'nama' => "{$from} ke {$to}",
            'field' => 'transition_code',
            'operator' => '=',
            'nilai' => PermintaanPerubahanStatusSantri::transitionCode($from, $to),
            'approver_role' => $role,
            'mode' => 'wajib',
            'urutan' => 1,
            'aktif' => true,
        ]);
    }
}
