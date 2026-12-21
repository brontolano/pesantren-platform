<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Modules\Kesantrian\Models\Alumni;
use Modules\Kesantrian\Models\Santri;
use Modules\Kesantrian\Models\StatusSantri;
use Modules\Kesantrian\Services\SantriService;
use RuntimeException;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class SantriLifecycleMvpTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady(['tenants', 'domains']);
        $suffix = str()->lower(str()->random(8));
        $this->tenant = $this->createProvisionedTenant("sis-lifecycle-{$suffix}", 'Tenant SIS Uji', "sis-lifecycle-{$suffix}.localhost");
        tenancy()->initialize($this->tenant);
    }

    protected function tearDown(): void
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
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

    public function test_status_and_history_roll_back_together(): void
    {
        $santri = app(SantriService::class)->create([
            'tenant_id' => $this->tenant->getKey(),
            'nis' => 'SIS-ROLLBACK-STATUS',
            'nama' => 'Santri Uji Status',
            'tanggal_lahir' => '2012-01-01',
            'jenis_kelamin' => 'L',
        ]);

        $failNextLeaveStatusWrite = true;
        StatusSantri::creating(function (StatusSantri $status) use (&$failNextLeaveStatusWrite): void {
            if ($failNextLeaveStatusWrite && $status->status === 'cuti') {
                $failNextLeaveStatusWrite = false;
                throw new RuntimeException('simulated status history write failure');
            }
        });

        try {
            app(SantriService::class)->ubahStatus($santri, 'cuti', 'Uji rollback');
            $this->fail('Status change should fail when its history cannot be written.');
        } catch (RuntimeException $exception) {
            $this->assertSame('simulated status history write failure', $exception->getMessage());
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
        } catch (\InvalidArgumentException $exception) {
            $this->assertSame(
                'Kelulusan harus melalui alur luluskan agar record alumni dibuat.',
                $exception->getMessage(),
            );
        }

        $this->assertSame('aktif', $santri->fresh()->status);
        $this->assertSame(['aktif'], $santri->statusHistory()->orderBy('id')->pluck('status')->all());
        $this->assertDatabaseMissing('alumni', ['santri_id' => $santri->getKey()]);
    }

    public function test_student_status_history_and_alumni_writes_are_atomic_and_idempotent(): void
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

        $service->ubahStatus($santri, 'cuti', 'Sakit', 14);
        $service->reaktivasi($santri);
        $this->assertSame(['aktif', 'cuti', 'aktif'], $santri->statusHistory()->orderBy('id')->pluck('status')->all());

        $failNextAlumniCreate = true;
        Alumni::creating(function () use (&$failNextAlumniCreate): void {
            if ($failNextAlumniCreate) {
                $failNextAlumniCreate = false;
                throw new RuntimeException('simulated alumni write failure');
            }
        });

        try {
            $service->luluskan($santri->fresh(), '2026', 'Kuliah', 'Universitas Uji');
            $this->fail('Graduation should fail when the alumni record cannot be written.');
        } catch (RuntimeException $exception) {
            $this->assertSame('simulated alumni write failure', $exception->getMessage());
        }

        $this->assertSame('aktif', $santri->fresh()->status);
        $this->assertDatabaseMissing('status_santri', ['santri_id' => $santri->getKey(), 'status' => 'lulus']);
        $this->assertDatabaseMissing('alumni', ['santri_id' => $santri->getKey()]);

        $service->luluskan($santri->fresh(), '2026', 'Kuliah', 'Universitas Uji');
        $service->luluskan($santri->fresh(), '2026', 'Kuliah', 'Universitas Uji');

        $this->assertSame('lulus', $santri->fresh()->status);
        $this->assertSame(1, Alumni::query()->where('santri_id', $santri->getKey())->count());
        $this->assertSame(1, StatusSantri::query()->where('santri_id', $santri->getKey())->where('status', 'lulus')->count());
    }
}
