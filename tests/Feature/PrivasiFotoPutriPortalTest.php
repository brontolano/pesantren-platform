<?php

namespace Tests\Feature;

use App\Models\AccessWali;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Modules\Core\Models\Document;
use Modules\Kesantrian\Models\HandwritingSample;
use Modules\Kesantrian\Models\JenisPelanggaran;
use Modules\Kesantrian\Models\PelanggaranSantri;
use Modules\Kesantrian\Models\Santri;
use Modules\Kesantrian\Models\SantriEnrollment;
use Modules\Kesantrian\Models\StatusSantri;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

/**
 * #340 — Privasi foto santri PUTRI di luar panel admin:
 * - Portal Guru pos gerbang: guru bukan peran berhak → avatar inisial, bukan foto asli.
 * - Portal Wali: wali melihat foto ANAK SENDIRI (diizinkan), anak lain tak terjangkau.
 */
class PrivasiFotoPutriPortalTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private ?Tenant $tenant = null;

    /** @var list<string> */
    private array $tenantIdsForCleanup = [];

    private string $host = '';

    private const FOTO_PUTRI = 'santri/foto/putri-rahasia.jpg';

    private const FOTO_PUTRA = 'santri/foto/putra-biasa.jpg';

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensurePpdbTestingSchemaReady(['tenants', 'domains']);
        $this->truncatePpdbTables(['domains', 'tenants']);
    }

    protected function tearDown(): void
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        foreach (array_unique($this->tenantIdsForCleanup) as $tenantId) {
            $this->cleanupProvisionedTenantDatabase($tenantId);
        }

        parent::tearDown();
    }

    private function buatSantri(string $nis, string $jk, string $foto): Santri
    {
        return Santri::create([
            'tenant_id' => tenant('id'),
            'nis' => $nis,
            'nama' => 'Santri '.$nis,
            'tanggal_lahir' => '2011-05-05',
            'jenis_kelamin' => $jk,
            'status' => 'aktif',
            'photo_url' => $foto,
        ]);
    }

    private function bukaGerbang(User $petugas, string $nis): string
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        $response = $this->actingAs($petugas)->get("http://{$this->host}/guru/gerbang?nis={$nis}", [
            'Host' => $this->host,
        ]);

        $response->assertOk();

        return (string) $response->getContent();
    }

    private function bukaTenantStorage(?User $pengguna, string $path): TestResponse
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        $url = "http://{$this->host}/_tenant-storage/{$path}";
        $headers = [
            'Host' => $this->host,
        ];

        if ($pengguna === null) {
            Auth::logout();
            $request = $this->get($url, $headers);
        } else {
            $request = $this->actingAs($pengguna)->get($url, $headers);
        }

        return $request;
    }

    private function bootTenant(string $slug): Tenant
    {
        $suffix = str()->lower(str()->random(8));
        $id = "{$slug}-{$suffix}";
        $this->host = "{$id}.pesantren.online";
        $this->tenant = $this->createProvisionedTenant($id, 'Pesantren '.$slug, $this->host);
        $this->tenantIdsForCleanup[] = $this->tenant->getKey();

        tenancy()->initialize($this->tenant);
        $this->seedTenantRow($this->tenant);
        Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RolesAndPermissionsSeeder', '--force' => true]);

        return $this->tenant;
    }

    private function bootGerbang(string $slug): User
    {
        $this->bootTenant($slug);

        $petugas = User::withoutGlobalScopes()->create([
            'name' => 'Guru Pos Gerbang',
            'email' => 'satpam@'.tenant('id').'.localhost',
            'password' => 'password',
            'tenant_id' => tenant('id'),
        ]);
        $petugas->givePermissionTo('akses_pwa_guru');

        return $petugas;
    }

    /** @param list<string> $paths */
    private function hapusFileTenant(array $paths): void
    {
        if ($this->tenant === null) {
            return;
        }

        if (tenancy()->initialized && tenant('id') !== $this->tenant->getKey()) {
            tenancy()->end();
        }

        if (! tenancy()->initialized) {
            tenancy()->initialize($this->tenant);
        }

        foreach ($paths as $path) {
            Storage::disk('public')->delete($path);
        }

        tenancy()->end();
    }

    public function test_gerbang_foto_putri_tidak_bocor_ke_guru_tak_berhak(): void
    {
        $petugas = $this->bootGerbang('foto-gerbang-putri');
        $this->buatSantri('GP001', 'P', self::FOTO_PUTRI);
        Storage::disk('public')->put(self::FOTO_PUTRI, 'fixture-photo-bytes');

        try {
            $html = $this->bukaGerbang($petugas, 'GP001');

            $this->assertStringNotContainsString('putri-rahasia.jpg', $html);
            $this->assertStringContainsString('ui-avatars.com', $html);
            $this->assertSame(403, $this->bukaTenantStorage($petugas, self::FOTO_PUTRI)->getStatusCode());
        } finally {
            $this->hapusFileTenant([self::FOTO_PUTRI]);
        }
    }

    public function test_gerbang_foto_putra_tetap_tampil(): void
    {
        $petugas = $this->bootGerbang('foto-gerbang-putra');
        $this->buatSantri('GP002', 'L', self::FOTO_PUTRA);
        Storage::disk('public')->put(self::FOTO_PUTRA, 'fixture-photo-bytes');

        try {
            $html = $this->bukaGerbang($petugas, 'GP002');

            $this->assertStringContainsString('putra-biasa.jpg', $html);
            $this->assertSame(200, $this->bukaTenantStorage($petugas, self::FOTO_PUTRA)->getStatusCode());
        } finally {
            $this->hapusFileTenant([self::FOTO_PUTRA]);
        }
    }

    public function test_gerbang_foto_putri_tampil_untuk_kepala(): void
    {
        $petugas = $this->bootGerbang('foto-gerbang-kepala');
        $petugas->assignRole('kepala');
        $this->buatSantri('GP003', 'P', self::FOTO_PUTRI);
        Storage::disk('public')->put(self::FOTO_PUTRI, 'fixture-photo-bytes');

        try {
            $html = $this->bukaGerbang($petugas, 'GP003');

            $this->assertStringContainsString('putri-rahasia.jpg', $html);
            $this->assertSame(200, $this->bukaTenantStorage($petugas, self::FOTO_PUTRI)->getStatusCode());
        } finally {
            $this->hapusFileTenant([self::FOTO_PUTRI]);
        }
    }

    public function test_wali_tetap_melihat_foto_anak_putri_sendiri(): void
    {
        $tenant = $this->bootTenant('foto-wali-anak');
        $host = $this->host;

        $putri = $this->buatSantri('WP001', 'P', self::FOTO_PUTRI);

        $wali = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Wali Putri',
            'email' => 'wali-putri@test.local',
            'password' => 'password',
        ]);
        $wali->assignRole('wali');

        AccessWali::create([
            'tenant_id' => $tenant->id,
            'wali_id' => $wali->id,
            'santri_id' => $putri->id,
            'relationship_type' => 'ayah',
            'is_primary' => true,
        ]);
        tenancy()->end();

        $response = $this->actingAs($wali)->get("http://{$host}/wali/santri/{$putri->id}", [
            'HTTP_HOST' => $host,
            'SERVER_NAME' => $host,
        ]);

        $response->assertOk();
        // Kebijakan #340: wali melihat foto ANAK SENDIRI = wajar & diizinkan.
        $this->assertStringContainsString('putri-rahasia.jpg', $response->getContent());
    }

    public function test_wali_tidak_bisa_membuka_profil_anak_orang_lain(): void
    {
        $tenant = $this->bootTenant('foto-wali-asing');
        $host = $this->host;

        $putriLain = $this->buatSantri('WP002', 'P', self::FOTO_PUTRI);

        $wali = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Wali Tanpa Anak Ini',
            'email' => 'wali-asing@test.local',
            'password' => 'password',
        ]);
        $wali->assignRole('wali');
        tenancy()->end();

        $this->actingAs($wali)
            ->get("http://{$host}/wali/santri/{$putriLain->id}", [
                'HTTP_HOST' => $host,
                'SERVER_NAME' => $host,
            ])
            ->assertNotFound();
    }

    public function test_berkas_foto_dan_enrollment_santri_tidak_dapat_diakses_publik(): void
    {
        $this->bootGerbang('foto-file-public');
        $this->assertTrue($this->tenant?->domains()->where('domain', $this->host)->exists() ?? false);
        $santri = $this->buatSantri('GF004', 'P', 'santri/foto/foto-putri-private.jpg');
        $paths = [
            $santri->photo_url,
            "enrollment/{$santri->id}/foto-private.jpg",
            "handwriting-samples/{$santri->id}/latin-private.jpg",
            'documents/arsip-santri-private.pdf',
            'disiplin/bukti-private.jpg',
            'santri/foto/orphan-private.jpg',
        ];

        foreach ($paths as $path) {
            Storage::disk('public')->put($path, 'fixture-private-file');
        }

        try {
            foreach ($paths as $path) {
                $response = $this->bukaTenantStorage(null, $path);
                $this->assertSame(
                    403,
                    $response->getStatusCode(),
                    "Berkas santri {$path} tidak boleh terbuka tanpa login.",
                );
            }

            $this->assertSame(404, $this->bukaTenantStorage(null, 'ppdb-documents/1/ijazah/private.pdf')->getStatusCode());
        } finally {
            Auth::logout();
            $this->hapusFileTenant($paths);
        }
    }

    public function test_foto_putri_di_tenant_storage_memerlukan_peran_yang_diizinkan(): void
    {
        $this->bootGerbang('foto-file-role');
        $pathPutri = 'santri-photos/foto-putri-private.jpg';
        $pathPutra = 'santri-photos/foto-putra.jpg';
        $putri = $this->buatSantri('GF005', 'P', $pathPutri);
        $pathEnrollmentPutri = "enrollment/{$putri->id}/foto-putri-private.jpg";
        $putri->enrollments()->create([
            'tenant_id' => tenant('id'),
            'step' => 'foto',
            'status' => 'done',
            'file_path' => $pathEnrollmentPutri,
        ]);
        $this->buatSantri('GF006', 'L', $pathPutra);
        $viewer = User::withoutGlobalScopes()->create([
            'name' => 'Petugas Lihat Santri',
            'email' => 'viewer-foto@test.local',
            'password' => 'password',
            'tenant_id' => tenant('id'),
        ]);
        $viewer->givePermissionTo('view_santri');
        $kepala = User::withoutGlobalScopes()->create([
            'name' => 'Kepala Pondok',
            'email' => 'kepala-foto@test.local',
            'password' => 'password',
            'tenant_id' => tenant('id'),
        ]);
        $kepala->assignRole('kepala');
        $kepala->givePermissionTo('view_santri');

        foreach ([$pathPutri, $pathPutra, $pathEnrollmentPutri] as $path) {
            Storage::disk('public')->put($path, 'fixture-photo-bytes');
        }

        try {
            $this->assertSame(403, $this->bukaTenantStorage($viewer, $pathPutri)->getStatusCode());
            $this->assertSame(403, $this->bukaTenantStorage($viewer, $pathEnrollmentPutri)->getStatusCode());
            $this->assertSame(200, $this->bukaTenantStorage($viewer, $pathPutra)->getStatusCode());
            $this->assertSame(200, $this->bukaTenantStorage($kepala, $pathPutri)->getStatusCode());
            $this->assertSame(200, $this->bukaTenantStorage($kepala, $pathEnrollmentPutri)->getStatusCode());
        } finally {
            Auth::logout();
            foreach ([$pathPutri, $pathPutra, $pathEnrollmentPutri] as $path) {
                $this->hapusFileTenant([$path]);
            }
        }
    }

    public function test_wali_hanya_dapat_membuka_foto_santri_sendiri_secara_langsung(): void
    {
        $tenant = $this->bootTenant('foto-file-wali');
        $path = 'santri/foto/foto-putri-wali.jpg';
        $putri = $this->buatSantri('GF007', 'P', $path);

        $wali = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Wali Anak Sendiri',
            'email' => 'wali-sendiri-foto@test.local',
            'password' => 'password',
        ]);
        $wali->assignRole('wali');
        AccessWali::create([
            'tenant_id' => $tenant->id,
            'wali_id' => $wali->id,
            'santri_id' => $putri->id,
            'relationship_type' => 'ayah',
            'is_primary' => true,
        ]);

        $waliLain = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Wali Anak Lain',
            'email' => 'wali-lain-foto@test.local',
            'password' => 'password',
        ]);
        $waliLain->assignRole('wali');
        Storage::disk('public')->put($path, 'fixture-photo-bytes');

        try {
            $this->assertSame(200, $this->bukaTenantStorage($wali, $path)->getStatusCode());
            $this->assertSame(403, $this->bukaTenantStorage($waliLain, $path)->getStatusCode());
        } finally {
            Auth::logout();
            $this->hapusFileTenant([$path]);
        }
    }

    public function test_berkas_santri_dan_disiplin_memerlukan_record_serta_izin_domain(): void
    {
        $tenant = $this->bootTenant('sis-file-permission');
        $santri = $this->buatSantri('GF008', 'L', 'santri/foto/known.jpg');

        $santriViewer = User::withoutGlobalScopes()->create([
            'name' => 'Petugas SIS',
            'email' => 'sis-viewer@test.local',
            'password' => 'password',
            'tenant_id' => $tenant->id,
        ]);
        $santriViewer->givePermissionTo('view_santri');

        $wali = User::withoutGlobalScopes()->create([
            'name' => 'Wali tanpa izin disiplin',
            'email' => 'wali-disiplin@test.local',
            'password' => 'password',
            'tenant_id' => $tenant->id,
        ]);
        $wali->assignRole('wali');

        $disciplineViewer = User::withoutGlobalScopes()->create([
            'name' => 'Petugas disiplin',
            'email' => 'disiplin-viewer@test.local',
            'password' => 'password',
            'tenant_id' => $tenant->id,
        ]);
        $disciplineViewer->givePermissionTo('view_kedisiplinan');

        $pwaGuru = User::withoutGlobalScopes()->create([
            'name' => 'Guru PWA',
            'email' => 'pwa-guru@test.local',
            'password' => 'password',
            'tenant_id' => $tenant->id,
        ]);
        $pwaGuru->givePermissionTo('akses_pwa_guru');

        $pathEnrollment = "enrollment/{$santri->id}/ttd-known.svg";
        $pathHandwriting = "handwriting-samples/{$santri->id}/latin-known.jpg";
        $pathMutasi = 'mutasi/surat-keluar-known.pdf';
        $pathDisiplin = 'disiplin/bukti-known.jpg';
        $pathFotoOrphan = 'santri/foto/orphan.jpg';
        $pathEnrollmentOrphan = "enrollment/{$santri->id}/ttd-orphan.svg";
        $pathHandwritingOrphan = "handwriting-samples/{$santri->id}/latin-orphan.jpg";
        $pathMutasiOrphan = 'mutasi/surat-keluar-orphan.pdf';
        $pathDisiplinOrphan = 'disiplin/bukti-orphan.jpg';

        SantriEnrollment::create([
            'tenant_id' => $tenant->id,
            'santri_id' => $santri->id,
            'step' => 'ttd',
            'status' => 'done',
            'file_path' => $pathEnrollment,
        ]);
        HandwritingSample::create([
            'tenant_id' => $tenant->id,
            'santri_id' => $santri->id,
            'script' => 'latin',
            'file_path' => $pathHandwriting,
        ]);
        StatusSantri::create([
            'tenant_id' => $tenant->id,
            'santri_id' => $santri->id,
            'status' => 'keluar',
            'tanggal_status' => now()->toDateString(),
            'alasan' => 'Mutasi uji',
            'file_surat_path' => $pathMutasi,
        ]);
        $jenis = JenisPelanggaran::create([
            'tenant_id' => $tenant->id,
            'nama' => 'Jenis uji',
            'kategori' => 'ringan',
            'poin' => 1,
            'aktif' => true,
        ]);
        PelanggaranSantri::create([
            'tenant_id' => $tenant->id,
            'santri_id' => $santri->id,
            'jenis_pelanggaran_id' => $jenis->id,
            'waktu_kejadian' => now(),
            'kronologi' => 'Bukti untuk uji akses file disiplin.',
            'foto_bukti' => $pathDisiplin,
            'pencatat_id' => $disciplineViewer->id,
        ]);

        $paths = [
            $pathEnrollment, $pathHandwriting, $pathMutasi, $pathDisiplin, $pathFotoOrphan,
            $pathEnrollmentOrphan, $pathHandwritingOrphan, $pathMutasiOrphan, $pathDisiplinOrphan,
        ];
        foreach ($paths as $path) {
            Storage::disk('public')->put($path, 'fixture-private-file');
        }

        try {
            $this->assertSame(200, $this->bukaTenantStorage($santriViewer, $pathEnrollment)->getStatusCode());
            $this->assertSame(200, $this->bukaTenantStorage($santriViewer, $pathHandwriting)->getStatusCode());
            $this->assertSame(200, $this->bukaTenantStorage($santriViewer, $pathMutasi)->getStatusCode());
            $this->assertSame(404, $this->bukaTenantStorage($santriViewer, $pathFotoOrphan)->getStatusCode());
            $this->assertSame(403, $this->bukaTenantStorage($wali, $pathDisiplin)->getStatusCode());
            $this->assertSame(200, $this->bukaTenantStorage($disciplineViewer, $pathDisiplin)->getStatusCode());
            $this->assertSame(200, $this->bukaTenantStorage($pwaGuru, $pathDisiplin)->getStatusCode());
            $this->assertSame(404, $this->bukaTenantStorage($santriViewer, $pathEnrollmentOrphan)->getStatusCode());
            $this->assertSame(404, $this->bukaTenantStorage($santriViewer, $pathHandwritingOrphan)->getStatusCode());
            $this->assertSame(404, $this->bukaTenantStorage($santriViewer, $pathMutasiOrphan)->getStatusCode());
            $this->assertSame(404, $this->bukaTenantStorage($disciplineViewer, $pathDisiplinOrphan)->getStatusCode());
        } finally {
            Auth::logout();
            $this->hapusFileTenant($paths);
        }
    }

    public function test_unduh_dokumen_memerlukan_metadata_dan_hak_akses_yang_cocok(): void
    {
        $tenant = $this->bootTenant('sis-document-permission');
        $santri = $this->buatSantri('GF009', 'L', 'santri/foto/dokumen.jpg');

        $santriViewer = User::withoutGlobalScopes()->create([
            'name' => 'Petugas SIS Dokumen',
            'email' => 'sis-document-viewer@test.local',
            'password' => 'password',
            'tenant_id' => $tenant->id,
        ]);
        $santriViewer->givePermissionTo('view_santri');

        $documentManager = User::withoutGlobalScopes()->create([
            'name' => 'Pengelola Dokumen',
            'email' => 'document-manager@test.local',
            'password' => 'password',
            'tenant_id' => $tenant->id,
        ]);
        $documentManager->givePermissionTo('kelola_dokumen');

        $pathSantri = 'transkrip/ijazah-known.html';
        $pathStandalone = 'documents/arsip-known.pdf';
        $pathOrphan = 'documents/arsip-orphan.pdf';
        Document::create([
            'tenant_id' => $tenant->id,
            'documentable_type' => Santri::class,
            'documentable_id' => $santri->id,
            'kategori' => 'ijazah',
            'judul' => 'Ijazah uji',
            'path' => $pathSantri,
        ]);
        Document::create([
            'tenant_id' => $tenant->id,
            'kategori' => 'lainnya',
            'judul' => 'Arsip uji',
            'path' => $pathStandalone,
        ]);

        $paths = [$pathSantri, $pathStandalone, $pathOrphan];
        foreach ($paths as $path) {
            Storage::disk('public')->put($path, 'fixture-private-file');
        }

        try {
            $this->assertSame(200, $this->bukaTenantStorage($santriViewer, $pathSantri)->getStatusCode());
            $this->assertSame(403, $this->bukaTenantStorage($santriViewer, $pathStandalone)->getStatusCode());
            $this->assertSame(200, $this->bukaTenantStorage($documentManager, $pathStandalone)->getStatusCode());
            $this->assertSame(404, $this->bukaTenantStorage($documentManager, $pathOrphan)->getStatusCode());
        } finally {
            Auth::logout();
            $this->hapusFileTenant($paths);
        }
    }

    public function test_path_lampiran_sis_tenant_lain_tidak_dapat_dibuka_tanpa_rekam_terkait(): void
    {
        $tenantA = $this->bootTenant('sis-file-record-a');
        $hostA = $this->host;
        $santriA = $this->buatSantri('GF014', 'L', 'santri/foto/cross-tenant-record.jpg');
        $paths = [
            "enrollment/{$santriA->id}/ttd-cross-tenant.svg",
            "handwriting-samples/{$santriA->id}/latin-cross-tenant.jpg",
            'mutasi/cross-tenant.pdf',
            'documents/cross-tenant.pdf',
            'disiplin/cross-tenant.jpg',
        ];

        SantriEnrollment::create([
            'tenant_id' => $tenantA->id,
            'santri_id' => $santriA->id,
            'step' => 'ttd',
            'status' => 'done',
            'file_path' => $paths[0],
        ]);
        HandwritingSample::create([
            'tenant_id' => $tenantA->id,
            'santri_id' => $santriA->id,
            'script' => 'latin',
            'file_path' => $paths[1],
        ]);
        StatusSantri::create([
            'tenant_id' => $tenantA->id,
            'santri_id' => $santriA->id,
            'status' => 'keluar',
            'tanggal_status' => now()->toDateString(),
            'alasan' => 'Mutasi sintetis lintas tenant',
            'file_surat_path' => $paths[2],
        ]);
        Document::create([
            'tenant_id' => $tenantA->id,
            'documentable_type' => Santri::class,
            'documentable_id' => $santriA->id,
            'kategori' => 'ijazah',
            'judul' => 'Dokumen sintetis lintas tenant',
            'path' => $paths[3],
        ]);
        $jenis = JenisPelanggaran::create([
            'tenant_id' => $tenantA->id,
            'nama' => 'Jenis sintetis lintas tenant',
            'kategori' => 'ringan',
            'poin' => 1,
            'aktif' => true,
        ]);
        $pencatat = User::withoutGlobalScopes()->create([
            'name' => 'Pencatat sintetis lintas tenant',
            'email' => 'pencatat-cross-tenant@'.tenant('id').'.test',
            'password' => 'password',
            'tenant_id' => $tenantA->id,
        ]);
        PelanggaranSantri::create([
            'tenant_id' => $tenantA->id,
            'santri_id' => $santriA->id,
            'jenis_pelanggaran_id' => $jenis->id,
            'waktu_kejadian' => now(),
            'kronologi' => 'Bukti sintetis lintas tenant.',
            'foto_bukti' => $paths[4],
            'pencatat_id' => $pencatat->id,
        ]);

        foreach ($paths as $path) {
            Storage::disk('public')->put($path, 'tenant-a-synthetic-private-file');
        }

        $tenantB = null;

        try {
            $tenantB = $this->bootTenant('sis-file-record-b');
            $hostB = $this->host;
            $viewerB = User::withoutGlobalScopes()->create([
                'name' => 'Viewer SIS Tenant B',
                'email' => 'viewer-cross-tenant@'.tenant('id').'.test',
                'password' => 'password',
                'tenant_id' => $tenantB->id,
            ]);
            $viewerB->givePermissionTo('view_santri');
            $viewerB->givePermissionTo('view_kedisiplinan');
            $viewerB->givePermissionTo('kelola_dokumen');

            // Pastikan 404 berasal dari rekam yang hilang di tenant B, bukan
            // berkas fisik yang tidak ada di disk tenant tersebut.
            foreach ($paths as $path) {
                Storage::disk('public')->put($path, 'tenant-b-unrelated-synthetic-file');
            }

            foreach ($paths as $path) {
                $this->host = $hostB;
                $this->assertSame(404, $this->bukaTenantStorage($viewerB, $path)->getStatusCode());
            }
        } finally {
            Auth::logout();
            $this->tenant = $tenantA;
            $this->host = $hostA;
            $this->hapusFileTenant($paths);

            if ($tenantB !== null) {
                $this->tenant = $tenantB;
                $this->hapusFileTenant($paths);
            }
        }
    }

    public function test_path_foto_yang_dipakai_bersama_mengikuti_semua_izin_santri_terkait(): void
    {
        $this->bootTenant('sis-shared-photo');
        $path = 'santri-photos/foto-shared-putra-putri.jpg';
        $this->buatSantri('GF010', 'L', $path);
        $this->buatSantri('GF011', 'P', $path);

        $viewer = User::withoutGlobalScopes()->create([
            'name' => 'Petugas SIS Foto Bersama',
            'email' => 'sis-shared-photo-viewer@test.local',
            'password' => 'password',
            'tenant_id' => tenant('id'),
        ]);
        $viewer->givePermissionTo('view_santri');

        $kepala = User::withoutGlobalScopes()->create([
            'name' => 'Kepala Foto Bersama',
            'email' => 'kepala-shared-photo@test.local',
            'password' => 'password',
            'tenant_id' => tenant('id'),
        ]);
        $kepala->assignRole('kepala');
        $kepala->givePermissionTo('view_santri');

        Storage::disk('public')->put($path, 'fixture-photo-bytes');

        try {
            $this->assertSame(403, $this->bukaTenantStorage($viewer, $path)->getStatusCode());
            $this->assertSame(200, $this->bukaTenantStorage($kepala, $path)->getStatusCode());
        } finally {
            Auth::logout();
            $this->hapusFileTenant([$path]);
        }
    }

    public function test_file_dengan_path_sama_tetap_terisolasi_antar_tenant(): void
    {
        $tenantA = $this->bootTenant('sis-file-tenant-a');
        $hostA = $this->host;
        $path = 'santri-photos/foto-antar-tenant.jpg';
        $this->buatSantri('GF012', 'L', $path);
        $viewerA = User::withoutGlobalScopes()->create([
            'name' => 'Petugas Tenant A',
            'email' => 'tenant-a-viewer@test.local',
            'password' => 'password',
            'tenant_id' => $tenantA->id,
        ]);
        $viewerA->givePermissionTo('view_santri');
        Storage::disk('public')->put($path, 'tenant-a-private-photo');

        $tenantB = $this->bootTenant('sis-file-tenant-b');
        $hostB = $this->host;
        $this->buatSantri('GF013', 'L', $path);
        $viewerB = User::withoutGlobalScopes()->create([
            'name' => 'Petugas Tenant B',
            'email' => 'tenant-b-viewer@test.local',
            'password' => 'password',
            'tenant_id' => $tenantB->id,
        ]);
        $viewerB->givePermissionTo('view_santri');

        try {
            $this->host = $hostA;
            $this->assertSame(200, $this->bukaTenantStorage($viewerA, $path)->getStatusCode());

            $this->host = $hostB;
            $this->assertSame(404, $this->bukaTenantStorage($viewerB, $path)->getStatusCode());
        } finally {
            Auth::logout();
            $this->tenant = $tenantA;
            $this->hapusFileTenant([$path]);
        }
    }
}
