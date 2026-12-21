<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Modules\PPDB\Models\CalonSantri;
use Modules\PPDB\Models\CalonSantriDokumen;
use Modules\PPDB\Models\TagihanPpdb;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

/**
 * F2 — keamanan akses berkas PPDB: hanya PEMILIK (user_id cocok) atau staf
 * dengan izin PPDB yang boleh membuka dokumen/bukti; penyusup ditolak 403;
 * URL signed menolak tanda tangan tidak sah.
 */
class PpdbFileSecurityTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'users', 'calon_santri', 'calon_santri_dokumen', 'tagihan_ppdb',
            'roles', 'permissions', 'role_has_permissions', 'model_has_roles', 'model_has_permissions',
        ]);
        $this->truncatePpdbTables(['tagihan_ppdb', 'calon_santri_dokumen', 'calon_santri', 'domains', 'tenants']);
    }

    /** @return array{0:Tenant,1:User,2:User,3:User,4:CalonSantri,5:CalonSantriDokumen} */
    private function boot(string $prefix): array
    {
        $domain = $prefix.'-'.str()->lower(str()->random(8)).'.pesantren.online';
        $tenant = $this->createRuntimeTenant($prefix, 'Pesantren '.$prefix, $domain);
        tenancy()->initialize($tenant);
        $this->seedTenantRow($tenant);
        (new RolesAndPermissionsSeeder)->run();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $mk = fn (string $n) => User::withoutGlobalScopes()->create([
            'name' => $n, 'email' => $n.'@'.tenant('id').'.localhost',
            'password' => 'password', 'tenant_id' => tenant('id'),
        ]);
        $pemilik = $mk('pemilik');
        $penyusup = $mk('penyusup');
        $staf = $mk('staf');
        $staf->assignRole('tu'); // punya manage_santri

        $calon = CalonSantri::create([
            'nomor_pendaftaran' => 'SEC-001', 'nama' => 'Calon Sec',
            'tanggal_lahir' => '2012-01-01', 'jenis_kelamin' => 'L',
            'status_pendaftaran' => 'baru', 'user_id' => $pemilik->id,
        ]);

        Storage::fake(config('filesystems.default', 'local'));
        $disk = config('filesystems.default', 'local');
        Storage::disk($disk)->put('ppdb-doc/rahasia.pdf', '%PDF-rahasia');
        $dok = CalonSantriDokumen::create([
            'calon_santri_id' => $calon->id, 'jenis_dokumen' => 'kk',
            'file_url' => 'ppdb-doc/rahasia.pdf', 'nama_file' => 'kk.pdf',
        ]);

        return [$tenant, $pemilik, $penyusup, $staf, $calon, $dok];
    }

    public function test_dokumen_hanya_pemilik_dan_staf_yang_boleh(): void
    {
        [$tenant, $pemilik, $penyusup, $staf, , $dok] = $this->boot('sec1');
        $domain = $tenant->domains()->value('domain');
        $url = "http://{$domain}/ppdb/file/dokumen/{$dok->id}";

        $this->actingAs($pemilik)->get($url)->assertOk();
        $this->actingAs($penyusup)->get($url)->assertForbidden();
        $this->actingAs($staf)->get($url)->assertOk();
        tenancy()->end();
    }

    public function test_izin_ppdb_membuka_dokumen_sedangkan_izin_santri_saja_tidak(): void
    {
        [$tenant, , , , , $dok] = $this->boot('sec4');
        $domain = $tenant->domains()->value('domain');
        $url = "http://{$domain}/ppdb/file/dokumen/{$dok->id}";

        $buatPengguna = fn (string $name, string $email): User => User::withoutGlobalScopes()->create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'tenant_id' => $tenant->id,
        ]);

        $ppdbViewer = $buatPengguna('ppdb-viewer', 'ppdb-viewer@akses.test');
        $ppdbViewer->givePermissionTo('view_ppdb');
        $ppdbManager = $buatPengguna('ppdb-manager', 'ppdb-manager@akses.test');
        $ppdbManager->givePermissionTo('manage_ppdb');
        $santriManager = $buatPengguna('santri-manager', 'santri-manager@akses.test');
        $santriManager->givePermissionTo('manage_santri');

        $this->actingAs($ppdbViewer)->get($url)->assertOk();
        $this->actingAs($ppdbManager)->get($url)->assertOk();
        $this->actingAs($santriManager)->get($url)->assertForbidden();

        tenancy()->end();
    }

    public function test_dokumen_ppdb_tenant_lain_tidak_dapat_dibuka(): void
    {
        [$tenantA, , , , , $dokumenTenantA] = $this->boot('sec5a');
        $idDokumenTenantA = $dokumenTenantA->getKey();
        tenancy()->end();

        $domainTenantB = 'sec5b-'.str()->lower(str()->random(8)).'.pesantren.online';
        $tenantB = $this->createRuntimeTenant('sec5b', 'Pesantren Sec5 B', $domainTenantB);
        tenancy()->initialize($tenantB);
        $this->seedTenantRow($tenantB);
        (new RolesAndPermissionsSeeder)->run();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $viewerTenantB = User::withoutGlobalScopes()->create([
            'name' => 'ppdb-viewer-tenant-b',
            'email' => 'ppdb-viewer@tenant-b.test',
            'password' => 'password',
            'tenant_id' => $tenantB->id,
        ]);
        $viewerTenantB->givePermissionTo('view_ppdb');

        $this->actingAs($viewerTenantB)
            ->get("http://{$domainTenantB}/ppdb/file/dokumen/{$idDokumenTenantA}")
            ->assertNotFound();

        tenancy()->end();
    }

    public function test_bukti_tagihan_ppdb_tenant_lain_tidak_dapat_dibuka(): void
    {
        [$tenantA, , , , $calonTenantA] = $this->boot('proof-a');
        $buktiPath = 'ppdb-doc/bukti-transfer.pdf';
        Storage::disk(config('filesystems.default', 'local'))->put($buktiPath, '%PDF-bukti-tenant-a');
        $tagihanTenantA = TagihanPpdb::create([
            'tenant_id' => $tenantA->id,
            'calon_santri_id' => $calonTenantA->getKey(),
            'tipe' => 'registrasi_ulang',
            'nominal' => 100000,
            'jatuh_tempo' => now()->toDateString(),
            'status' => 'menunggu_verifikasi',
            'bukti_transfer' => $buktiPath,
        ]);
        $idTagihanTenantA = $tagihanTenantA->getKey();
        tenancy()->end();

        $domainTenantB = 'proof-b-'.str()->lower(str()->random(8)).'.pesantren.online';
        $tenantB = $this->createRuntimeTenant('proof-b', 'Pesantren Proof B', $domainTenantB);
        tenancy()->initialize($tenantB);
        $this->seedTenantRow($tenantB);
        (new RolesAndPermissionsSeeder)->run();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $viewerTenantB = User::withoutGlobalScopes()->create([
            'name' => 'Viewer Proof Tenant B',
            'email' => 'viewer-proof@tenant-b.test',
            'password' => 'password',
            'tenant_id' => $tenantB->id,
        ]);
        $viewerTenantB->givePermissionTo('view_ppdb');

        $this->actingAs($viewerTenantB)
            ->get("http://{$domainTenantB}/ppdb/file/bukti/{$idTagihanTenantA}")
            ->assertNotFound();

        tenancy()->end();
    }

    public function test_dokumen_orphan_tanpa_pemilik_ditolak_untuk_non_staf(): void
    {
        [$tenant, , $penyusup, , $calon, $dok] = $this->boot('sec2');
        $calon->update(['user_id' => null]); // dokumen tanpa pemilik ter-link
        $domain = $tenant->domains()->value('domain');

        $this->actingAs($penyusup)
            ->get("http://{$domain}/ppdb/file/dokumen/{$dok->id}")
            ->assertForbidden();
        tenancy()->end();
    }

    public function test_signed_doc_menolak_tanda_tangan_tidak_sah(): void
    {
        [$tenant, , , , $calon] = $this->boot('sec3');
        $domain = $tenant->domains()->value('domain');

        // Tanpa signature → 403 (middleware signed).
        $this->get("http://{$domain}/ppdb/dok/{$calon->id}/kk?signature=palsu&expires=9999999999")
            ->assertForbidden();
        tenancy()->end();
    }

    public function test_signed_doc_valid_tenant_a_tidak_dapat_dipakai_di_tenant_b(): void
    {
        [$tenantA, , , , $calonTenantA] = $this->boot('signed-a');
        $domainTenantA = $tenantA->domains()->value('domain');
        $buktiPath = 'ppdb-doc/signed-bukti-tenant-a.pdf';
        Storage::disk(config('filesystems.default', 'local'))->put($buktiPath, '%PDF-signed-tenant-a');
        TagihanPpdb::create([
            'tenant_id' => $tenantA->id,
            'calon_santri_id' => $calonTenantA->getKey(),
            'tipe' => 'registrasi_ulang',
            'nominal' => 100000,
            'jatuh_tempo' => now()->toDateString(),
            'status' => 'menunggu_verifikasi',
            'bukti_transfer' => $buktiPath,
        ]);

        $urlGenerator = app('url');
        $urlGenerator->forceRootUrl("http://{$domainTenantA}");
        try {
            $signedUrlTenantA = $urlGenerator->temporarySignedRoute(
                'tenant.ppdb.signed-doc',
                now()->addMinutes(5),
                ['candidate' => $calonTenantA->getKey(), 'type' => 'bukti'],
            );
        } finally {
            $urlGenerator->forceRootUrl(null);
        }

        $this->get($signedUrlTenantA)->assertOk();
        tenancy()->end();

        $domainTenantB = 'signed-b-'.str()->lower(str()->random(8)).'.pesantren.online';
        $tenantB = $this->createRuntimeTenant('signed-b', 'Pesantren Signed B', $domainTenantB);
        tenancy()->initialize($tenantB);
        $this->seedTenantRow($tenantB);

        $signedUrlTenantB = str_replace("http://{$domainTenantA}", "http://{$domainTenantB}", $signedUrlTenantA);
        $this->get($signedUrlTenantB)->assertForbidden();

        tenancy()->end();
    }

    private function seedTenantRow(Tenant $tenant): void
    {
        DB::connection('tenant')->table('tenants')->updateOrInsert(
            ['id' => $tenant->id],
            ['name' => $tenant->name, 'is_active' => $tenant->is_active,
                'data' => json_encode([]), 'created_at' => now(), 'updated_at' => now()],
        );
    }
}
