<?php

namespace Tests\Feature;

use App\Filament\Resources\Tenants\Pages\ViewTenant;
use App\Filament\Resources\Tenants\TenantResource;
use App\Models\PlatformVisitSchedule;
use App\Models\PlatformTenantLocationHistory;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Stancl\Tenancy\Database\Models\Domain;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class TenantResourceTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'users', 'roles', 'permissions',
            'model_has_roles', 'model_has_permissions', 'platform_tenant_location_histories',
        ]);

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_super_admin_can_access_tenant_resource(): void
    {
        DB::table('tenants')->insert([
            'id' => 'asy-syifaa',
            'name' => 'Asy-Syifaa',
            'is_active' => true,
            'status' => 'active',
            'data' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $tenant = Tenant::query()->findOrFail('asy-syifaa');
        $tenant->domains()->create(['domain' => 'asy-syifaa']);

        $user = User::withoutGlobalScopes()->create([
            'name' => 'Super Admin',
            'email' => 'admin@platform.localhost',
            'password' => 'password',
            'tenant_id' => null,
        ]);
        $user->assignRole('super_admin');

        $this->actingAs($user);

        $this->assertTrue(TenantResource::canAccess());
        $this->assertTrue(TenantResource::canViewAny());
        $this->assertTrue(TenantResource::canView($tenant));
        $this->assertTrue(Route::has('filament.admin.resources.tenants.view'));
        $this->assertTrue(Route::has('filament.admin.resources.tenants.index'));
    }

    public function test_non_super_admin_cannot_access_tenant_resource(): void
    {
        DB::table('tenants')->insert([
            'id' => 'demo',
            'name' => 'Demo',
            'is_active' => true,
            'status' => 'active',
            'data' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $tenant = Tenant::query()->findOrFail('demo');
        $tenant->domains()->create(['domain' => 'demo']);

        $user = User::withoutGlobalScopes()->create([
            'name' => 'TU',
            'email' => 'tu@demo.localhost',
            'password' => 'password',
            'tenant_id' => 'demo',
        ]);
        $user->assignRole('tu');

        $this->actingAs($user);

        $this->assertFalse(TenantResource::canAccess());
        $this->assertFalse(TenantResource::canViewAny());
        $this->assertFalse(TenantResource::canView($tenant));
    }

    public function test_ringkasan_domain_membedakan_tujuan_dan_status_verifikasi(): void
    {
        $tenant = new Tenant;
        $tenant->setRelation('domains', collect([
            new Domain(['domain' => 'demo.pesantren.online', 'type' => 'subdomain']),
            new Domain(['domain' => 'demo.sch.id', 'type' => 'website', 'verification_token' => 'token-uji']),
            new Domain(['domain' => 'sistem.demo.sch.id', 'type' => 'sistem', 'verified_at' => now()]),
        ]));

        $summary = TenantResource::domainStatusSummary($tenant);

        $this->assertStringContainsString('subdomain platform: dikelola platform', $summary);
        $this->assertStringContainsString('website publik: menunggu bukti', $summary);
        $this->assertStringContainsString('sistem/login: terverifikasi', $summary);
    }

    public function test_superadmin_dapat_membuka_detail_tenant_dengan_tiga_tab(): void
    {
        DB::table('tenants')->insert([
            'id' => 'detail-tenant',
            'name' => 'Pesantren Detail',
            'is_active' => true,
            'status' => 'active',
            'data' => json_encode([
                'contact_person' => 'Ustaz Detail',
                'contact_email' => 'detail@pesantren.test',
                'contact_phone' => '081234567890',
                'contact_address' => 'Jl. Detail No. 1',
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $tenant = Tenant::query()->findOrFail('detail-tenant');
        $tenant->domains()->create(['domain' => 'detail.pesantren.online', 'type' => 'subdomain']);

        $user = User::withoutGlobalScopes()->create([
            'name' => 'Super Admin Detail',
            'email' => 'detail-admin@platform.localhost',
            'password' => 'password',
            'tenant_id' => null,
        ]);
        $user->assignRole('super_admin');

        TenantModule::query()->create([
            'tenant_id' => $tenant->id,
            'module_name' => 'resepsionis',
            'is_active' => true,
            'installed_at' => now(),
        ]);
        PlatformVisitSchedule::query()->create([
            'tenant_id' => $tenant->id,
            'type' => 'technical',
            'scheduled_at' => now()->addDay(),
            'status' => 'scheduled',
            'created_by_user_id' => $user->id,
        ]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($user);

        Livewire::test(ViewTenant::class, ['record' => $tenant->id])
            ->assertOk()
            ->assertSee('Informasi')
            ->assertSee('Lokasi')
            ->assertSee('Kendala & Kunjungan')
            ->assertSee('Pesantren Detail')
            ->assertSee('resepsionis')
            ->assertSee('detail.pesantren.online')
            ->assertSee('technical');
    }

    public function test_detail_tenant_menampilkan_pin_google_maps_dan_riwayat_lokasi(): void
    {
        DB::table('tenants')->insert([
            'id' => 'lokasi-tenant',
            'name' => 'Pesantren Lokasi',
            'is_active' => true,
            'status' => 'active',
            'data' => json_encode([
                'contact_address' => 'Jl. Lokasi No. 7',
                'location_latitude' => '-6.9175000',
                'location_longitude' => '107.6191000',
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $tenant = Tenant::query()->findOrFail('lokasi-tenant');

        $history = PlatformTenantLocationHistory::query()->create([
            'tenant_id' => $tenant->getKey(),
            'actor_name' => 'Admin Mitra',
            'source' => 'tenant_admin',
            'address' => 'Jl. Lokasi No. 7',
            'latitude' => '-6.9175000',
            'longitude' => '107.6191000',
            'changed_at' => now(),
        ]);

        $this->assertNotNull($history->getKey());
        $this->assertSame('-6.9175000, 107.6191000', TenantResource::locationCoordinates($tenant));
        $this->assertSame(
            'https://www.google.com/maps/search/?api=1&query=-6.9175000%2C%20107.6191000',
            TenantResource::googleMapsUrl($tenant),
        );
        $this->assertSame('Jl. Lokasi No. 7', $history->address);
    }
}
