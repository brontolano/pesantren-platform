<?php

namespace Tests\Feature;

use App\Filament\Pages\AktivasiModulTenant;
use App\Models\ModuleRegistry;
use App\Models\User;
use Database\Seeders\ModuleRegistrySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use ReflectionMethod;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

/**
 * Anti-500 panel PLATFORM (central, id 'admin', path /platform) TER-AUTENTIKASI.
 *
 * JEBAKAN: panel platform = id 'admin', path 'platform' (KEBALIKAN panel tenant
 * yg id 'tenant', path 'admin'). Central pakai koneksi DB central (pgsql), BUKAN
 * tenant DB; platform super_admin = tenant_id NULL + role super_admin
 * (isPlatformSuperAdmin()). Tidak menyentuh tenant apa pun (mis. albakids).
 *
 * Cakupan:
 *  - render route pusat Theme 1 setelah migrasi dari UI Filament,
 *  - memastikan panel pusat tidak mendaftarkan resource/page/widget legacy,
 *  - penulisan ulang halaman Aktivasi Modul (toggle per klasifikasi).
 */
class PlatformPanelAuthedSmokeTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite(); // stub manifest aset → render layout tak gagal di @vite
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions',
            'model_has_roles', 'role_has_permissions', 'module_registry', 'tenant_modules',
            'plans', 'tenant_subscriptions', 'platform_invoices', 'dev_projects', 'dev_tasks',
        ]);
        $this->truncatePpdbTables(['model_has_roles', 'domains', 'tenants', 'users', 'module_registry']);
    }

    private function superAdminPlatform(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(ModuleRegistrySeeder::class);

        $super = User::withoutGlobalScopes()->create([
            'tenant_id' => null, // pemilik platform (central)
            'name' => 'Platform Super',
            'email' => 'platform-super@t.local',
            'password' => 'password',
        ]);
        $super->assignRole('super_admin');

        return $super;
    }

    public function test_panel_platform_authed_render_inti_tidak_500(): void
    {
        $super = $this->superAdminPlatform();

        // Tiap rute membangun seluruh sidebar (navigationGroups PRD baru) → menangkap
        // regresi konfigurasi panel (mis. grup berikon bentrok item berikon di
        // Filament v5). Aktivasi Modul juga merender form yang ditulis ulang.
        $paths = [
            'platform',                        // dashboard
            'platform/central-articles',       // Blog Pusat
            'platform/platform-broadcasts',    // Pusat Notifikasi
        ];

        foreach ($paths as $path) {
            $status = $this->actingAs($super)->get("/{$path}")->getStatusCode();
            $this->assertLessThan(500, $status, "Render /{$path} mengembalikan {$status} (>=500). Panel platform rusak.");
        }
    }

    public function test_panel_platform_tidak_mendaftarkan_widget_legacy(): void
    {
        $super = $this->superAdminPlatform();
        $this->actingAs($super);

        $panel = Filament::getPanel('admin');
        $this->assertSame([], $panel->getWidgets(), 'Panel pusat tidak boleh mendaftarkan widget Filament lama.');
    }

    public function test_panel_platform_tidak_mendaftarkan_resource_dan_page_legacy(): void
    {
        $super = $this->superAdminPlatform();
        $this->actingAs($super);

        $panel = Filament::getPanel('admin');
        $this->assertSame([], $panel->getResources(), 'Panel pusat tidak boleh mendaftarkan resource Filament lama.');

        foreach ([
            \App\Filament\Platform\Pages\PlatformDashboard::class,
            \App\Filament\Pages\PlatformDomainWebsite::class,
            \App\Filament\Pages\LogGangguan::class,
            \App\Filament\Pages\PlatformServer::class,
            \App\Filament\Pages\PlatformAi::class,
            \App\Filament\Pages\PlatformKnowledge::class,
            \App\Filament\Pages\SupportDesk::class,
        ] as $legacyPage) {
            $this->assertNotContains($legacyPage, $panel->getPages(), "Page pusat legacy {$legacyPage} masih terdaftar.");
        }
        $this->assertNotContains(\Modules\AI\Filament\Pages\SuaraPasar::class, $panel->getPages(), 'Telemetry Suara Pasar legacy tidak boleh menjadi UI pusat user-facing.');
    }

    public function test_sidebar_platform_grup_terdaftar_lengkap_tanpa_orphan(): void
    {
        $resp = $this->actingAs($this->superAdminPlatform())->get('/platform/aktivasi-modul-tenant');

        $resp->assertSuccessful()->assertInertia(fn ($page) => $page
            ->component('Platform/ModuleActivation')
            ->where('navigation', function ($navigation): bool {
                $labels = collect($navigation)->pluck('label');
                $required = ['Beranda', 'Mitra', 'Pendaftaran', 'Domain & Website', 'Tiket Sistem', 'Pendampingan', 'Server', 'AI', 'Knowledge Resmi', 'Log Gangguan', 'Customer Service', 'Pusat Notifikasi', 'Blog Pusat'];

                return collect($required)->every(fn (string $label): bool => $labels->contains($label))
                    && $labels->doesntContain('Langganan & Billing')
                    && $labels->doesntContain('Manajemen Proyek')
                    && $labels->doesntContain('Billing SaaS');
            }));
    }

    public function test_sidebar_platform_memiliki_toggle_desktop_dan_persistensi(): void
    {
        $layout = (string) file_get_contents(resource_path('js/Layouts/PlatformAppLayout.vue'));
        $styles = (string) file_get_contents(resource_path('css/platform.css'));

        $this->assertStringContainsString('platform-sidebar-toggle', $layout);
        $this->assertStringContainsString('pesantren.platform.sidebar-collapsed', $layout);
        $this->assertStringContainsString('aria-expanded', $layout);
        $this->assertStringContainsString('is-sidebar-collapsed', $styles);
        $this->assertStringContainsString('platform-menu-button', $styles);
    }

    public function test_panel_platform_mengeluarkan_resource_legacy_dari_registrasi(): void
    {
        $this->superAdminPlatform();
        $panel = Filament::getPanel('admin');
        $resources = $panel->getResources();

        $this->assertNotContains(\App\Filament\Resources\Billing\PlanResource::class, $resources);
        $this->assertNotContains(\App\Filament\Resources\Billing\PlatformInvoiceResource::class, $resources);
        $this->assertNotContains(\App\Filament\Resources\Billing\TenantSubscriptionResource::class, $resources);
        $this->assertNotContains(\App\Filament\Resources\Modules\ModuleResource::class, $resources);
        $this->assertNotContains(\App\Filament\Resources\PlatformAnnouncements\PlatformAnnouncementResource::class, $resources);
        $this->assertNotContains(\App\Filament\Resources\DevProjects\DevProjectResource::class, $resources);
        $this->assertNotContains(\App\Filament\Resources\DevTasks\DevTaskResource::class, $resources);
    }

    public function test_klasifikasi_modul_partisi_lengkap_tanpa_tumpang_tindih(): void
    {
        $this->superAdminPlatform();

        $page = new AktivasiModulTenant;
        $ref = new ReflectionMethod($page, 'moduleToggles');
        $ref->setAccessible(true);

        $core = $ref->invoke($page, 'core');
        $optional = $ref->invoke($page, 'optional');
        $development = $ref->invoke($page, 'development');

        // OPSI B — invarian partisi (tahan pertumbuhan katalog; katalog kini 23,
        // tak lagi hard-code 5/13/2 basi). Maksud asli tetap dijaga: partisi
        // LENGKAP tanpa tumpang-tindih.

        // (1) Tiap grup TIDAK kosong (klasifikasi benar-benar terisi).
        $this->assertNotEmpty($core, 'Grup modul inti tidak boleh kosong.');
        $this->assertNotEmpty($optional, 'Grup modul opsional tidak boleh kosong.');
        $this->assertNotEmpty($development, 'Grup modul pengembangan tidak boleh kosong.');

        // (2) LENGKAP → jumlah ketiganya == total katalog (tak ada modul tercecer).
        $total = ModuleRegistry::query()->count();
        $this->assertSame(
            $total,
            count($core) + count($optional) + count($development),
            'Partisi tidak lengkap: ada modul katalog yang tak masuk grup mana pun.'
        );

        // (3) SALING LEPAS → irisan antar-grup kosong (tak ada modul di >1 grup).
        // Nama toggle mengkodekan key modul: "modules.{key}".
        $keys = fn (array $toggles): array => array_map(
            fn ($t): string => $t->getName(),
            $toggles
        );
        $coreKeys = $keys($core);
        $optionalKeys = $keys($optional);
        $developmentKeys = $keys($development);

        $this->assertEmpty(array_intersect($coreKeys, $optionalKeys), 'Modul muncul di grup inti DAN opsional.');
        $this->assertEmpty(array_intersect($coreKeys, $developmentKeys), 'Modul muncul di grup inti DAN pengembangan.');
        $this->assertEmpty(array_intersect($optionalKeys, $developmentKeys), 'Modul muncul di grup opsional DAN pengembangan.');

        // Gabungan unik = total → konfirmasi ulang partisi bebas duplikat.
        $gabungan = array_merge($coreKeys, $optionalKeys, $developmentKeys);
        $this->assertCount($total, array_unique($gabungan), 'Ada key modul duplikat lintas grup.');
    }
}
