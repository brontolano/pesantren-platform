<?php

namespace Tests\Feature;

use App\Filament\Resources\Santri\SantriResource;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Testing\TestResponse;
use Modules\Kesantrian\Filament\Resources\Alumni\AlumniResource;
use Modules\Kesantrian\Filament\Resources\Kelas\KelasResource;
use Modules\Kesantrian\Models\Alumni;
use Modules\Kesantrian\Models\Kelas;
use Modules\Kesantrian\Models\Santri;
use Modules\Keuangan\Services\EmisExportService;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class SantriExportAccessTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    private Tenant $tenantA;

    private Tenant $tenantB;

    private string $hostA;

    private int $kelasAId;

    private int $kelasBId;

    private int $santriBId;

    private int $alumniBId;

    private User $viewer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'users', 'roles', 'permissions', 'model_has_roles', 'model_has_permissions',
            'santri', 'kelas',
        ]);
        $this->truncatePpdbTables(['domains', 'tenants']);
        Filament::setCurrentPanel(Filament::getPanel('tenant'));

        $this->tenantA = $this->createRuntimeTenant('santri-export-a', 'Pesantren Export A');
        $this->tenantB = $this->createRuntimeTenant('santri-export-b', 'Pesantren Export B');
        $this->hostA = "{$this->tenantA->id}.pesantren.online";
        $this->tenantA->domains()->update(['domain' => $this->hostA]);

        $this->tenantA->run(function (): void {
            $this->seedTenantRow($this->tenantA);
            $this->seed(RolesAndPermissionsSeeder::class);

            $kelas = Kelas::create([
                'nama_kelas' => 'Export A',
                'tingkat' => '7',
                'is_active' => true,
            ]);
            $this->kelasAId = (int) $kelas->getKey();
            Santri::create([
                'nis' => 'EXPORT-A-001',
                'nama' => 'Santri Export Tenant A',
                'tanggal_lahir' => '2012-01-01',
                'jenis_kelamin' => 'L',
                'status' => 'aktif',
                'kelas_id' => $kelas->getKey(),
                'nama_ayah' => 'Wali A',
                'nama_ibu' => 'Ibu A',
                'no_hp_wali' => '0811111111',
            ]);

            $this->viewer = User::withoutGlobalScopes()->create([
                'tenant_id' => $this->tenantA->id,
                'name' => 'Pembaca Santri Export',
                'email' => 'viewer@santri-export-a.test',
                'password' => 'x12345678',
            ]);
            $this->viewer->givePermissionTo('view_santri');
        });

        $this->tenantB->run(function (): void {
            $this->seedTenantRow($this->tenantB);
            Kelas::create([
                'nama_kelas' => 'Export B Placeholder',
                'tingkat' => '7',
                'is_active' => true,
            ]);
            $kelas = Kelas::create([
                'nama_kelas' => 'Export B',
                'tingkat' => '7',
                'is_active' => true,
            ]);
            $this->kelasBId = (int) $kelas->getKey();
            Santri::create([
                'nis' => 'EXPORT-B-001',
                'nama' => 'Santri Export Tenant B',
                'tanggal_lahir' => '2012-01-01',
                'jenis_kelamin' => 'L',
                'status' => 'aktif',
                'kelas_id' => $kelas->getKey(),
                'nama_ayah' => 'Wali B',
                'nama_ibu' => 'Ibu B',
                'no_hp_wali' => '0822222222',
            ]);

            // Pastikan ID record tenant B tidak bertabrakan dengan record A
            // jika test memakai satu database bersama, dan tetap menjadi ID
            // foreign yang tidak ada pada DB A jika tenant memakai DB terpisah.
            for ($i = 2; $i <= 4; $i++) {
                $santri = Santri::create([
                    'nis' => "EXPORT-B-00{$i}",
                    'nama' => "Santri Tenant B {$i}",
                    'tanggal_lahir' => '2012-01-01',
                    'jenis_kelamin' => 'P',
                    'status' => 'aktif',
                ]);
            }
            $this->santriBId = (int) $santri->getKey();
            $this->alumniBId = (int) Alumni::create([
                'tenant_id' => $this->tenantB->id,
                'santri_id' => $santri->getKey(),
                'tahun_lulus' => '2026',
            ])->getKey();
        });
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        parent::tearDown();
    }

    public function test_class_export_is_tenant_scoped_and_requires_santri_read_permission(): void
    {
        $response = $this->tenantGet($this->viewer, "/admin/kesantrian/santri/export/csv?kelas_id={$this->kelasAId}");

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('Santri Export Tenant A', $content);
        $this->assertStringContainsString('0811111111', $content);
        $this->assertStringNotContainsString('Santri Export Tenant B', $content);
        $this->assertStringNotContainsString('0822222222', $content);

        $crossTenantClass = $this->tenantGet($this->viewer, "/admin/kesantrian/santri/export/csv?kelas_id={$this->kelasBId}");
        $this->assertSame(303, $crossTenantClass->getStatusCode());
        $this->assertStringEndsWith('/admin/santri/santris', (string) $crossTenantClass->headers->get('Location'));
        $noPermissionUser = $this->createTenantUser(
            'no-permission@santri-export-a.test',
            'Tanpa Izin Santri',
        );
        $denied = $this->tenantGet($noPermissionUser, "/admin/kesantrian/santri/export/csv?kelas_id={$this->kelasAId}");
        $denied->assertRedirect("http://{$this->hostA}/admin");
    }

    public function test_direct_sis_record_routes_reject_another_tenants_record_ids(): void
    {
        $manager = $this->createTenantUser(
            'sis-direct-route-manager@santri-export-a.test',
            'Pengelola Route SIS',
            ['manage_santri', 'manage_akademik', 'manage_alumni'],
        );

        $foreignRecordUrls = [
            SantriResource::getUrl('view', ['record' => $this->santriBId]),
            KelasResource::getUrl('edit', ['record' => $this->kelasBId]),
            AlumniResource::getUrl('edit', ['record' => $this->alumniBId]),
        ];

        foreach ($foreignRecordUrls as $url) {
            $path = parse_url($url, PHP_URL_PATH);
            $this->assertIsString($path);
            $this->tenantGet($manager, $path)->assertNotFound();
        }
    }

    public function test_emis_student_export_requires_santri_and_finance_permissions(): void
    {
        $santriViewer = $this->tenantGet($this->viewer, '/admin/emis/export/csv?kategori=santri');
        $santriViewer->assertRedirect("http://{$this->hostA}/admin");

        $financeOnly = $this->createTenantUser(
            'finance-only@santri-export-a.test',
            'Baca Keuangan Tanpa Kelola Santri',
            ['view_keuangan'],
        );
        $financeDenied = $this->tenantGet($financeOnly, '/admin/emis/export/csv?kategori=santri');
        $financeDenied->assertRedirect("http://{$this->hostA}/admin");

        $manager = $this->createTenantUser(
            'manager-emis@santri-export-a.test',
            'Pengelola Ekspor EMIS',
            ['manage_santri', 'view_keuangan'],
        );
        $service = \Mockery::mock(EmisExportService::class);
        $service->shouldReceive('barisFor')->once()->with('santri')->andReturn([]);
        $service->shouldReceive('peringatan')->once()->with('santri')->andReturn([]);
        $this->app->instance(EmisExportService::class, $service);

        $allowed = $this->tenantGet($manager, '/admin/emis/export/csv?kategori=santri');
        $allowed->assertOk();
        $this->assertStringContainsString('NIK', $allowed->streamedContent());
    }

    /** @param array<int, string> $permissions */
    private function createTenantUser(string $email, string $name, array $permissions = []): User
    {
        return $this->tenantA->run(function () use ($email, $name, $permissions): User {
            $user = User::withoutGlobalScopes()->create([
                'tenant_id' => $this->tenantA->id,
                'name' => $name,
                'email' => $email,
                'password' => 'x12345678',
            ]);

            if ($permissions !== []) {
                $user->givePermissionTo($permissions);
            }

            return $user;
        });
    }

    private function tenantGet(User $user, string $path): TestResponse
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        $response = $this->actingAs($user)->call('GET', "http://{$this->hostA}{$path}", [], [], [], [
            'HTTP_HOST' => $this->hostA,
            'SERVER_NAME' => $this->hostA,
            'HTTP_REFERER' => "http://{$this->hostA}/admin/santri/santris",
        ]);

        if (tenancy()->initialized) {
            tenancy()->end();
        }

        return $response;
    }
}
