<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Modules\Kesantrian\Models\Kelas;
use Modules\Kesantrian\Models\Santri;
use Stancl\Tenancy\Bootstrappers\DatabaseTenancyBootstrapper;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class SantriImportCommandTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        // Import berjalan dengan koneksi tenant yang dipetakan ke database uji
        // bersama. Jangan membuat database fisik saat RefreshDatabase membuka
        // transaksi PostgreSQL.
        config([
            'tenancy.bootstrappers' => array_values(array_filter(
                config('tenancy.bootstrappers', []),
                static fn (string $bootstrapper): bool => $bootstrapper
                    !== DatabaseTenancyBootstrapper::class,
            )),
        ]);

        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'santri', 'kelas', 'status_santri',
        ]);
        $this->truncatePpdbTables(['status_santri', 'santri', 'kelas', 'domains', 'tenants']);

        $this->tenant = $this->createTestTenant('asy-syifaa', 'Asy-Syifaa', 'asy-syifaa');
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        parent::tearDown();
    }

    public function test_can_import_santri_from_csv_and_auto_create_kelas(): void
    {
        $file = $this->makeCsv([
            ['NIS', 'Nama Lengkap', 'Tanggal Lahir', 'Jenis Kelamin', 'Nama Kelas', 'Tahun Angkatan', 'No HP Wali'],
            ['SYN-IMPORT-001', 'Santri Sintetis 001', '2012-01-01', 'L', 'Kelas Sintetis A', '2024', '080000000001'],
            ['SYN-IMPORT-002', 'Santri Sintetis 002', '2012-02-02', 'P', 'Kelas Sintetis B', '2024', '080000000002'],
        ]);

        $this->artisan('santri:import', [
            'tenant' => 'asy-syifaa',
            'file' => $file,
        ])->assertExitCode(0);

        tenancy()->initialize($this->tenant);

        $this->assertEquals(2, Santri::count());
        $this->assertEquals(2, Kelas::count());
        $this->assertDatabaseHas('santri', [
            'tenant_id' => 'asy-syifaa',
            'nis' => 'SYN-IMPORT-001',
            'nama' => 'Santri Sintetis 001',
        ]);
        $this->assertDatabaseHas('santri', [
            'tenant_id' => 'asy-syifaa',
            'nis' => 'SYN-IMPORT-002',
            'nama' => 'Santri Sintetis 002',
        ]);

        tenancy()->end();
    }

    public function test_dry_run_does_not_persist_data(): void
    {
        $file = $this->makeCsv([
            ['nis', 'nama', 'tanggal_lahir', 'jenis_kelamin', 'kelas'],
            ['S-010', 'Dry Run', '2012-04-05', 'L', 'IX-A'],
        ]);

        $this->artisan('santri:import', [
            'tenant' => 'asy-syifaa',
            'file' => $file,
            '--dry-run' => true,
        ])->assertExitCode(0);

        tenancy()->initialize($this->tenant);
        $this->assertEquals(0, Santri::count());
        $this->assertEquals(0, Kelas::count());
        tenancy()->end();
    }

    public function test_duplicate_nis_is_skipped_and_invalid_row_fails(): void
    {
        tenancy()->initialize($this->tenant);
        Santri::create([
            'tenant_id' => 'asy-syifaa',
            'nis' => 'S-001',
            'nama' => 'Sudah Ada',
            'tanggal_lahir' => '2012-01-01',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);
        tenancy()->end();

        $file = $this->makeCsv([
            ['nis', 'nama', 'tanggal_lahir', 'jenis_kelamin', 'kelas'],
            ['S-001', 'Duplikat', '2012-04-05', 'L', 'IX-A'],
            ['S-002', '', '2012-04-05', 'P', 'IX-A'],
        ]);

        $this->artisan('santri:import', [
            'tenant' => 'asy-syifaa',
            'file' => $file,
        ])->assertExitCode(1);

        tenancy()->initialize($this->tenant);
        $this->assertEquals(1, Santri::count());
        tenancy()->end();
    }

    public function test_import_does_not_conflate_pengabdian_with_lulus_and_keeps_legacy_status_mapping(): void
    {
        $file = $this->makeCsv([
            ['Status', 'Tahun Masuk', 'Kelas', 'Kelas Detail', 'NIS', 'Nama lengkap', 'Tanggal Lahir', 'Jenis Kelamin', 'Nama Ayah Kandung', 'Nama Ibu Kandung', 'Nomor Telepon Wali'],
            ['Aktif', '2024', '1', '1-A', 'SYN-STATUS-001', 'Santri Sintetis Aktif', '2012-01-02', 'Laki-Laki', 'Ayah Sintetis Satu', 'Ibu Sintetis Satu', '080000000021'],
            ['Pengabdian', '2022', '2', '2-B', 'SYN-STATUS-002', 'Santri Sintetis Pengabdian', '2008-02-03', 'Laki-Laki', 'Ayah Sintetis Dua', 'Ibu Sintetis Dua', '080000000022'],
            ['Alumni', '2020', '3', '3-C', 'SYN-STATUS-003', 'Santri Sintetis Alumni', '2006-03-04', 'Perempuan', 'Ayah Sintetis Tiga', 'Ibu Sintetis Tiga', '080000000023'],
            ['Tendik', '2020', '3', '3-D', 'SYN-STATUS-004', 'Santri Sintetis Tendik', '2007-04-05', 'Perempuan', 'Ayah Sintetis Empat', 'Ibu Sintetis Empat', '080000000024'],
        ]);

        $this->artisan('santri:import', [
            'tenant' => 'asy-syifaa',
            'file' => $file,
        ])->assertExitCode(1);

        tenancy()->initialize($this->tenant);

        $this->assertDatabaseHas('santri', [
            'tenant_id' => 'asy-syifaa',
            'nis' => 'SYN-STATUS-001',
            'status' => 'aktif',
        ]);

        $this->assertDatabaseMissing('santri', [
            'tenant_id' => 'asy-syifaa',
            'nis' => 'SYN-STATUS-002',
        ]);

        $this->assertDatabaseMissing('santri', [
            'tenant_id' => 'asy-syifaa',
            'nis' => 'SYN-STATUS-003',
        ]);

        $this->assertDatabaseHas('santri', [
            'tenant_id' => 'asy-syifaa',
            'nis' => 'SYN-STATUS-004',
            'status' => 'keluar',
            'jenis_kelamin' => 'P',
        ]);

        $this->assertDatabaseHas('kelas', [
            'tenant_id' => 'asy-syifaa',
            'nama_kelas' => '3-D',
        ]);

        tenancy()->end();
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function makeCsv(array $rows): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('santri-import-', true).'.csv';
        $handle = fopen($path, 'wb');

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        fclose($handle);

        return $path;
    }
}
