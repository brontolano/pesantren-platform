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
use Modules\Kesantrian\Models\Santri;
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

        if ($this->tenant !== null) {
            $this->cleanupProvisionedTenantDatabase($this->tenant->getKey());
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
}
