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
