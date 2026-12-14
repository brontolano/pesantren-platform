<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Modules\PPDB\Models\CalonSantri;
use Modules\PPDB\Services\PpdbDocumentUploadService;
use RuntimeException;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PpdbDocumentUploadServiceTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenantA;

    private Tenant $tenantB;

    /** @var array<int, string> */
    private array $createdTenantIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'pgsql');
        Config::set('database.connections.pgsql.host', env('TEST_DB_HOST', env('DB_HOST', '127.0.0.1')));
        Config::set('database.connections.pgsql.port', env('TEST_DB_PORT', env('DB_PORT', '5432')));
        Config::set('database.connections.pgsql.database', env('TEST_DB_DATABASE', 'pesantren_platform_test'));
        Config::set('database.connections.pgsql.username', env('TEST_DB_USERNAME', env('DB_USERNAME', 'postgres')));
        Config::set('database.connections.pgsql.password', env('TEST_DB_PASSWORD', env('DB_PASSWORD', 'secret')));

        Artisan::call('migrate:fresh', ['--force' => true]);

        $tenantAId = 'ppdb-doc-a-'.Str::lower(Str::random(8));
        $this->tenantA = Tenant::create([
            'id' => $tenantAId,
            'name' => 'Pesantren A',
            'is_active' => true,
        ]);
        $this->createdTenantIds[] = $tenantAId;
        $this->tenantA->domains()->create(['domain' => $tenantAId]);

        $tenantBId = 'ppdb-doc-b-'.Str::lower(Str::random(8));
        $this->tenantB = Tenant::create([
            'id' => $tenantBId,
            'name' => 'Pesantren B',
            'is_active' => true,
        ]);
        $this->createdTenantIds[] = $tenantBId;
        $this->tenantB->domains()->create(['domain' => $tenantBId]);

        foreach ([$this->tenantA, $this->tenantB] as $tenant) {
            tenancy()->initialize($tenant);
            $this->seedTenantRow($tenant);
            tenancy()->end();
        }

        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        foreach ($this->createdTenantIds as $tenantId) {
            $this->cleanupProvisionedTenantDatabase($tenantId);
        }

        parent::tearDown();
    }

    public function test_upload_stores_document_and_metadata_for_candidate(): void
    {
        tenancy()->initialize($this->tenantA);

        $calon = CalonSantri::create([
            'nomor_pendaftaran' => 'PPDB-2026-001',
            'nama' => 'Ahmad',
            'tanggal_lahir' => '2012-01-01',
            'jenis_kelamin' => 'L',
            'status_pendaftaran' => 'baru',
        ]);

        $file = UploadedFile::fake()->create('ijazah-santri.pdf', 256, 'application/pdf');

        $dokumen = app(PpdbDocumentUploadService::class)->upload($calon, 'ijazah', $file, 'local');

        $this->assertSame($calon->id, $dokumen->calon_santri_id);
        $this->assertSame('ijazah', $dokumen->jenis_dokumen);
        $this->assertSame('local', $dokumen->metadata['disk']);
        $this->assertSame('ijazah-santri.pdf', $dokumen->metadata['original_name']);
        Storage::disk('local')->assertExists($dokumen->file_url);

        tenancy()->end();
    }

    public function test_upload_is_isolated_per_tenant(): void
    {
        tenancy()->initialize($this->tenantA);

        CalonSantri::create([
            'nomor_pendaftaran' => 'PPDB-2026-001',
            'nama' => 'Tenant A',
            'tanggal_lahir' => '2012-01-01',
            'jenis_kelamin' => 'L',
            'status_pendaftaran' => 'baru',
        ]);

        tenancy()->end();
        tenancy()->initialize($this->tenantB);

        $this->expectException(ModelNotFoundException::class);

        $file = UploadedFile::fake()->create('foto.png', 128, 'image/png');
        app(PpdbDocumentUploadService::class)->upload(1, 'foto', $file, 'local');

        tenancy()->end();
    }

    public function test_upload_rejects_unsupported_document_type(): void
    {
        tenancy()->initialize($this->tenantA);

        $calon = CalonSantri::create([
            'nomor_pendaftaran' => 'PPDB-2026-001',
            'nama' => 'Fatimah',
            'tanggal_lahir' => '2012-02-02',
            'jenis_kelamin' => 'P',
            'status_pendaftaran' => 'baru',
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Jenis dokumen PPDB tidak didukung');

        $file = UploadedFile::fake()->create('sertifikat.pdf', 128, 'application/pdf');
        app(PpdbDocumentUploadService::class)->upload($calon, 'sertifikat', $file, 'local');

        tenancy()->end();
    }

    public function test_upload_rejects_unsupported_file_extension(): void
    {
        tenancy()->initialize($this->tenantA);

        $calon = CalonSantri::create([
            'nomor_pendaftaran' => 'PPDB-2026-001',
            'nama' => 'Maryam',
            'tanggal_lahir' => '2012-03-03',
            'jenis_kelamin' => 'P',
            'status_pendaftaran' => 'baru',
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Format file dokumen PPDB tidak didukung');

        $file = UploadedFile::fake()->create('akta.exe', 64, 'application/octet-stream');
        app(PpdbDocumentUploadService::class)->upload($calon, 'akta_kelahiran', $file, 'local');

        tenancy()->end();
    }

    public function test_upload_requires_active_tenant_context(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Tenant context belum aktif');

        $file = UploadedFile::fake()->create('ijazah.pdf', 128, 'application/pdf');
        app(PpdbDocumentUploadService::class)->upload(1, 'ijazah', $file, 'local');
    }

    private function seedTenantRow(Tenant $tenant): void
    {
        DB::connection('tenant')->table('tenants')->updateOrInsert(
            ['id' => $tenant->id],
            [
                'name' => $tenant->name,
                'is_active' => true,
                'data' => json_encode([]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );
    }
}
