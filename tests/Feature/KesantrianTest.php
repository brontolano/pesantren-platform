<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\Tenant;
use Illuminate\Database\QueryException;
use Modules\Kesantrian\Models\Alumni;
use Modules\Kesantrian\Models\Kelas;
use Modules\Kesantrian\Models\PenempatanKelas;
use Modules\Kesantrian\Models\Santri;
use Modules\Kesantrian\Models\StatusSantri;
use Modules\Kesantrian\Services\PenempatanKelasService;
use Modules\Kesantrian\Services\SantriService;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class KesantrianTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenantA;

    private Tenant $tenantB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady(['tenants', 'domains']);
        $suffix = str()->lower(str()->random(8));

        // Tenant provisioning creates databases, so it must run outside the
        // RefreshDatabase transaction used by the older fixture.
        $this->tenantA = $this->createProvisionedTenant("kesantrian-a-{$suffix}", 'Tenant A', "kesantrian-a-{$suffix}.localhost");
        $this->tenantB = $this->createProvisionedTenant("kesantrian-b-{$suffix}", 'Tenant B', "kesantrian-b-{$suffix}.localhost");
    }

    protected function tearDown(): void
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        if (isset($this->tenantA)) {
            $this->cleanupProvisionedTenantDatabase($this->tenantA->getKey());
        }

        if (isset($this->tenantB)) {
            $this->cleanupProvisionedTenantDatabase($this->tenantB->getKey());
        }

        parent::tearDown();
    }

    // =====================================================
    // T1.4.1 — NIS Unique per Tenant
    // =====================================================

    public function test_nis_unique_within_same_tenant(): void
    {
        tenancy()->initialize($this->tenantA);

        $kelas = Kelas::create([
            'tenant_id' => $this->tenantA->getKey(),
            'nama_kelas' => 'VII-A',
            'tingkat' => '7',
            'capacity' => 35,
        ]);

        Santri::create([
            'tenant_id' => $this->tenantA->getKey(),
            'nis' => 'S001',
            'nama' => 'Ahmad',
            'tanggal_lahir' => '2012-01-01',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);

        // NIS yang sama di tenant yang sama harus gagal (unique constraint)
        $this->expectException(QueryException::class);

        Santri::create([
            'tenant_id' => $this->tenantA->getKey(),
            'nis' => 'S001',
            'nama' => 'Umar',
            'tanggal_lahir' => '2012-06-01',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);

        tenancy()->end();
    }

    public function test_nis_can_be_same_across_different_tenants(): void
    {
        // Tenant A
        tenancy()->initialize($this->tenantA);
        Santri::create([
            'tenant_id' => $this->tenantA->getKey(),
            'nis' => 'S001',
            'nama' => 'Ahmad Tenant A',
            'tanggal_lahir' => '2012-01-01',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);
        tenancy()->end();

        // Tenant B — NIS sama, harus sukses
        tenancy()->initialize($this->tenantB);
        $santriB = Santri::create([
            'tenant_id' => $this->tenantB->getKey(),
            'nis' => 'S001',
            'nama' => 'Ahmad Tenant B',
            'tanggal_lahir' => '2012-01-01',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);
        tenancy()->end();

        $this->assertNotNull($santriB->id);
        $this->assertEquals($this->tenantB->getKey(), $santriB->tenant_id);
    }

    // =====================================================
    // T1.4.2 — Engine Mu'adalah vs Linear
    // =====================================================

    public function test_engine_linear_kenaikan_kelas(): void
    {
        tenancy()->initialize($this->tenantA);

        // Set mode linear
        Setting::create(['tenant_id' => $this->tenantA->getKey(), 'key' => 'kelas_mode', 'value' => 'linear']);

        $kelas7 = Kelas::create(['tenant_id' => $this->tenantA->getKey(), 'nama_kelas' => 'VII', 'tingkat' => '7', 'capacity' => 35]);
        $kelas8 = Kelas::create(['tenant_id' => $this->tenantA->getKey(), 'nama_kelas' => 'VIII', 'tingkat' => '8', 'capacity' => 35]);

        $santri = Santri::create([
            'tenant_id' => $this->tenantA->getKey(),
            'nis' => 'L001',
            'nama' => 'Ahmad Linear',
            'tanggal_lahir' => '2012-01-01',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
            'kelas_id' => $kelas7->id,
        ]);

        $service = new PenempatanKelasService;
        $hasil = $service->prosesKenaikanKelas('2027/2028', [$kelas7->id => $kelas8->id]);

        $this->assertEquals(1, $hasil['berhasil']);
        $this->assertEquals($kelas8->id, $santri->fresh()->kelas_id);

        tenancy()->end();
    }

    public function test_engine_muadahah_dengan_override(): void
    {
        tenancy()->initialize($this->tenantA);

        // Set mode muadahah
        Setting::create(['tenant_id' => $this->tenantA->getKey(), 'key' => 'kelas_mode', 'value' => 'muadahah']);

        $kelas7 = Kelas::create(['tenant_id' => $this->tenantA->getKey(), 'nama_kelas' => 'VII-M', 'tingkat' => '7', 'capacity' => 35]);
        $kelas8 = Kelas::create(['tenant_id' => $this->tenantA->getKey(), 'nama_kelas' => 'VIII-M', 'tingkat' => '8', 'capacity' => 35]);
        $kelas9 = Kelas::create(['tenant_id' => $this->tenantA->getKey(), 'nama_kelas' => 'IX-M', 'tingkat' => '9', 'capacity' => 35]);

        $santriNormal = Santri::create([
            'tenant_id' => $this->tenantA->getKey(), 'nis' => 'M001', 'nama' => 'Normal',
            'tanggal_lahir' => '2012-01-01', 'jenis_kelamin' => 'L',
            'status' => 'aktif', 'kelas_id' => $kelas7->id,
        ]);

        $santriLoncat = Santri::create([
            'tenant_id' => $this->tenantA->getKey(), 'nis' => 'M002', 'nama' => 'Loncat',
            'tanggal_lahir' => '2012-06-01', 'jenis_kelamin' => 'P',
            'status' => 'aktif', 'kelas_id' => $kelas7->id,
        ]);

        $service = new PenempatanKelasService;
        $hasil = $service->prosesKenaikanKelas(
            '2027/2028',
            [$kelas7->id => $kelas8->id],
            [$santriLoncat->id => $kelas9->id] // Override: loncat ke kelas 9
        );

        $this->assertEquals(2, $hasil['berhasil']);
        $this->assertEquals($kelas8->id, $santriNormal->fresh()->kelas_id); // Normal → VIII
        $this->assertEquals($kelas9->id, $santriLoncat->fresh()->kelas_id); // Loncat → IX

        tenancy()->end();
    }

    // =====================================================
    // T1.4.3 — Mutasi santri tidak double-count
    // =====================================================

    public function test_mutasi_santri_tidak_double_count(): void
    {
        tenancy()->initialize($this->tenantA);

        $kelasA = Kelas::create(['tenant_id' => $this->tenantA->getKey(), 'nama_kelas' => 'VII-A-DC', 'tingkat' => '7', 'capacity' => 35]);
        $kelasB = Kelas::create(['tenant_id' => $this->tenantA->getKey(), 'nama_kelas' => 'VII-B-DC', 'tingkat' => '7', 'capacity' => 35]);

        $santri = Santri::create([
            'tenant_id' => $this->tenantA->getKey(), 'nis' => 'DC001', 'nama' => 'Mutasi Test',
            'tanggal_lahir' => '2012-01-01', 'jenis_kelamin' => 'L',
            'status' => 'aktif', 'kelas_id' => $kelasA->id,
        ]);

        $service = new PenempatanKelasService;

        // Penempatan awal
        $service->tempatkan($santri, $kelasA, '2026/2027');

        // Mutasi ke kelas B
        $service->mutasi($santri, $kelasB, '2026/2027', 'Pindah kelas');

        // Santri hanya ada di 1 kelas (kelas B)
        $this->assertEquals($kelasB->id, $santri->fresh()->kelas_id);

        // Hanya 1 penempatan aktif
        $penempatanAktif = PenempatanKelas::where('santri_id', $santri->id)
            ->where('is_current', true)
            ->count();
        $this->assertEquals(1, $penempatanAktif);

        // Total riwayat = 2
        $totalPenempatan = PenempatanKelas::where('santri_id', $santri->id)->count();
        $this->assertEquals(2, $totalPenempatan);

        tenancy()->end();
    }

    // =====================================================
    // T1.4.4 — Report santri per kelas akurat
    // =====================================================

    public function test_report_santri_per_kelas_akurat(): void
    {
        tenancy()->initialize($this->tenantA);

        $kelas = Kelas::create(['tenant_id' => $this->tenantA->getKey(), 'nama_kelas' => 'VII-RPT', 'tingkat' => '7', 'capacity' => 35]);

        for ($i = 1; $i <= 5; $i++) {
            Santri::create([
                'tenant_id' => $this->tenantA->getKey(),
                'nis' => "RPT00{$i}",
                'nama' => "Santri Report {$i}",
                'tanggal_lahir' => '2012-01-01',
                'jenis_kelamin' => $i <= 3 ? 'L' : 'P',
                'status' => $i <= 4 ? 'aktif' : 'cuti',
                'kelas_id' => $kelas->id,
            ]);
        }

        $service = new SantriService;
        $listAktif = $service->listPerKelas($kelas->id);

        $this->assertCount(4, $listAktif); // 4 aktif, 1 cuti
        $this->assertEquals(4, $kelas->jumlahSantriAktif());
        $this->assertEquals(31, $kelas->sisaKapasitas()); // 35 - 4

        tenancy()->end();
    }

    // =====================================================
    // T1.4.5 — Isolasi tenant: santri Tenant A tidak terlihat di Tenant B
    // =====================================================

    public function test_santri_tenant_a_tidak_terlihat_di_tenant_b(): void
    {
        // Buat santri di Tenant A
        tenancy()->initialize($this->tenantA);
        Santri::create([
            'tenant_id' => $this->tenantA->getKey(), 'nis' => 'ISO001', 'nama' => 'Santri Tenant A',
            'tanggal_lahir' => '2012-01-01', 'jenis_kelamin' => 'L', 'status' => 'aktif',
        ]);
        $countA = Santri::count();
        tenancy()->end();

        // Buat santri di Tenant B
        tenancy()->initialize($this->tenantB);
        Santri::create([
            'tenant_id' => $this->tenantB->getKey(), 'nis' => 'ISO002', 'nama' => 'Santri Tenant B',
            'tanggal_lahir' => '2012-01-01', 'jenis_kelamin' => 'P', 'status' => 'aktif',
        ]);
        $countB = Santri::count();
        tenancy()->end();

        $this->assertEquals(1, $countA);
        $this->assertEquals(1, $countB);

        // Verifikasi dari Tenant A tidak bisa lihat Tenant B
        tenancy()->initialize($this->tenantA);
        $santriFromA = Santri::all();
        $this->assertCount(1, $santriFromA);
        $this->assertEquals('Santri Tenant A', $santriFromA->first()->nama);
        tenancy()->end();
    }

    public function test_kelas_tenant_a_tidak_terlihat_di_tenant_b(): void
    {
        tenancy()->initialize($this->tenantA);
        Kelas::create(['tenant_id' => $this->tenantA->getKey(), 'nama_kelas' => 'VII-ISO-A', 'tingkat' => '7', 'capacity' => 30]);
        tenancy()->end();

        tenancy()->initialize($this->tenantB);
        Kelas::create(['tenant_id' => $this->tenantB->getKey(), 'nama_kelas' => 'VII-ISO-B', 'tingkat' => '7', 'capacity' => 30]);
        $kelasTenantB = Kelas::all();
        tenancy()->end();

        $this->assertCount(1, $kelasTenantB);
        $this->assertEquals('VII-ISO-B', $kelasTenantB->first()->nama_kelas);
    }

    public function test_penempatan_tenant_a_tidak_terlihat_di_tenant_b(): void
    {
        tenancy()->initialize($this->tenantA);
        $kelasA = Kelas::create([
            'tenant_id' => $this->tenantA->getKey(), 'nama_kelas' => 'VII-PLACEMENT-A', 'tingkat' => '7', 'capacity' => 30,
        ]);
        $santriA = Santri::create([
            'tenant_id' => $this->tenantA->getKey(), 'nis' => 'PLACEMENT-A-001', 'nama' => 'Santri Placement A',
            'tanggal_lahir' => '2012-01-01', 'jenis_kelamin' => 'L', 'status' => 'aktif',
        ]);
        PenempatanKelas::create([
            'tenant_id' => $this->tenantA->getKey(), 'santri_id' => $santriA->getKey(), 'kelas_id' => $kelasA->getKey(),
            'tahun_akademik' => '2026/2027', 'tanggal_penempatan' => '2026-07-01', 'is_current' => true,
        ]);
        $penempatanA = PenempatanKelas::query()->with(['santri', 'kelas'])->get();
        tenancy()->end();

        tenancy()->initialize($this->tenantB);
        $kelasB = Kelas::create([
            'tenant_id' => $this->tenantB->getKey(), 'nama_kelas' => 'VII-PLACEMENT-B', 'tingkat' => '7', 'capacity' => 30,
        ]);
        $santriB = Santri::create([
            'tenant_id' => $this->tenantB->getKey(), 'nis' => 'PLACEMENT-B-001', 'nama' => 'Santri Placement B',
            'tanggal_lahir' => '2012-01-01', 'jenis_kelamin' => 'P', 'status' => 'aktif',
        ]);
        PenempatanKelas::create([
            'tenant_id' => $this->tenantB->getKey(), 'santri_id' => $santriB->getKey(), 'kelas_id' => $kelasB->getKey(),
            'tahun_akademik' => '2026/2027', 'tanggal_penempatan' => '2026-07-01', 'is_current' => true,
        ]);
        $penempatanB = PenempatanKelas::query()->with(['santri', 'kelas'])->get();
        tenancy()->end();

        $this->assertCount(1, $penempatanA);
        $this->assertSame('Santri Placement A', $penempatanA->first()->santri->nama);
        $this->assertSame('VII-PLACEMENT-A', $penempatanA->first()->kelas->nama_kelas);
        $this->assertCount(1, $penempatanB);
        $this->assertSame('Santri Placement B', $penempatanB->first()->santri->nama);
        $this->assertSame('VII-PLACEMENT-B', $penempatanB->first()->kelas->nama_kelas);
    }

    // =====================================================
    // Test tambahan: SantriService flow lengkap
    // =====================================================

    public function test_santri_service_ubah_status_cuti_dan_reaktivasi(): void
    {
        tenancy()->initialize($this->tenantA);

        $santri = Santri::create([
            'tenant_id' => $this->tenantA->getKey(), 'nis' => 'CUTI001', 'nama' => 'Santri Cuti',
            'tanggal_lahir' => '2012-01-01', 'jenis_kelamin' => 'L', 'status' => 'aktif',
        ]);

        $service = new SantriService;

        try {
            $service->ubahStatus($santri, 'cuti', 'Sakit', 30);
            $this->fail('Direct status changes must use the tenant approval workflow.');
        } catch (\LogicException) {
            $this->assertEquals('aktif', $santri->fresh()->status);
        }

        try {
            $service->reaktivasi($santri);
            $this->fail('Direct reactivation must use the tenant approval workflow.');
        } catch (\LogicException) {
            $this->assertEquals(0, StatusSantri::where('santri_id', $santri->id)->where('status', 'cuti')->count());
        }

        tenancy()->end();
    }

    public function test_santri_service_luluskan(): void
    {
        tenancy()->initialize($this->tenantA);

        $santri = Santri::create([
            'tenant_id' => $this->tenantA->getKey(), 'nis' => 'LULUS001', 'nama' => 'Santri Lulus',
            'tanggal_lahir' => '2012-01-01', 'jenis_kelamin' => 'P', 'status' => 'aktif',
        ]);

        $service = new SantriService;
        try {
            $service->luluskan($santri, '2026', 'Kuliah', 'UIN Bandung');
            $this->fail('Direct graduation must use the tenant approval workflow.');
        } catch (\LogicException) {
            $this->assertEquals('aktif', $santri->fresh()->status);
            $this->assertNull(Alumni::where('santri_id', $santri->id)->first());
        }

        tenancy()->end();
    }
}
