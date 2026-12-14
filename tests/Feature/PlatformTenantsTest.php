<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformTenantsTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithPpdbTestDatabase;

    private string $runId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->runId = bin2hex(random_bytes(3));
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'tenants', 'domains', 'users', 'roles', 'permissions', 'model_has_roles',
            'tenant_modules', 'platform_domain_health_checks', 'platform_support_tickets',
            'platform_visit_schedules', 'platform_tenant_location_histories',
        ]);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_superadmin_melihat_registry_mitra_dengan_urutan_dampak(): void
    {
        $admin = $this->makeUser('mitra-list-'.$this->runId.'@pesantren.test', null, 'super_admin');
        $normal = $this->makeTenant('mitra-normal-'.$this->runId, 'Mitra Normal '.$this->runId, 'normal-'.$this->runId.'.pesantren.online', true);
        $attention = $this->makeTenant('mitra-attention-'.$this->runId, 'Mitra Perlu Perhatian '.$this->runId, 'attention-'.$this->runId.'.example.test', false);
        $attention->domains()->where('domain', 'attention.example.test')->update(['verification_token' => 'uji-token']);

        $response = $this->actingAs($admin)->get('/platform/tenants?q='.$this->runId);

        $response->assertOk()->assertInertia(fn ($page) => $page
            ->component('Platform/Tenants')
            ->has('summary')
            ->has('tenants.data', 2)
            ->where('tenants.data.0.name', 'Mitra Perlu Perhatian '.$this->runId)
            ->where('tenants.data.0.highest_impact', 'high')
            ->where('tenants.data.1.name', 'Mitra Normal '.$this->runId));
    }

    public function test_detail_mitra_menampilkan_tiga_tab_dan_status_dapat_diubah(): void
    {
        $admin = $this->makeUser('mitra-detail-'.$this->runId.'@pesantren.test', null, 'super_admin');
        $tenant = $this->makeTenant('mitra-detail-'.$this->runId, 'Pesantren Detail '.$this->runId, 'detail-'.$this->runId.'.pesantren.online', true);
        DB::table('tenants')->where('id', $tenant->id)->update(['data' => json_encode([
            'contact_person' => 'Ustaz Detail',
            'contact_email' => 'detail@pesantren.test',
            'contact_phone' => '081234567890',
            'contact_address' => 'Jl. Detail No. 1',
        ])]);
        TenantModule::query()->create(['tenant_id' => $tenant->id, 'module_name' => 'cms', 'is_active' => true, 'installed_at' => now()]);

        $this->actingAs($admin)
            ->get('/platform/tenants/'.$tenant->id.'?tab=location')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/TenantDetail')
                ->where('tenant.name', 'Pesantren Detail '.$this->runId)
                ->where('tenant.contact.person', 'Ustaz Detail')
                ->where('tenant.modules.0.name', 'cms')
                ->has('tenant.location')
                ->has('tenant.visits'));

        $this->withTestingCsrfToken()->actingAs($admin)
            ->post('/platform/tenants/'.$tenant->id.'/status', [
                'status' => 'suspended',
                'reason' => 'Perlu peninjauan sementara.',
            ])
            ->assertRedirect('/platform/tenants/'.$tenant->id);

        $this->assertDatabaseHas('tenants', ['id' => $tenant->id, 'status' => 'suspended', 'is_active' => false]);
    }

    public function test_akun_tenant_tidak_dapat_membuka_registry_pusat(): void
    {
        $tenant = $this->makeTenant('mitra-private-'.$this->runId, 'Mitra Private '.$this->runId, 'private-'.$this->runId.'.pesantren.online', true);
        $tenantUser = $this->makeUser('tenant-user-'.$this->runId.'@pesantren.test', $tenant->id, 'super_admin');

        $this->actingAs($tenantUser)->get('/platform/tenants')->assertForbidden();
        $this->actingAs($tenantUser)->get('/platform/tenants/'.$tenant->id)->assertForbidden();
    }

    public function test_superadmin_membuka_editor_mitra_theme_1_dari_blank(): void
    {
        $admin = $this->makeUser('mitra-editor-'.$this->runId.'@pesantren.test', null, 'super_admin');

        $this->actingAs($admin)
            ->get('/platform/tenants/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/TenantEditor')
                ->where('mode', 'create')
                ->where('tenant', null)
                ->has('statusOptions', 4)
                ->has('actions.save'));
    }

    public function test_editor_mitra_edit_menyimpan_profil_dan_domain_dengan_audit(): void
    {
        $admin = $this->makeUser('mitra-edit-'.$this->runId.'@pesantren.test', null, 'super_admin');
        $tenant = $this->makeTenant('mitra-edit-'.$this->runId, 'Mitra Lama '.$this->runId, 'lama-'.$this->runId.'.pesantren.online', true);

        $this->actingAs($admin)
            ->get('/platform/tenants/'.$tenant->id.'/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/TenantEditor')
                ->where('mode', 'edit')
                ->where('tenant.id', $tenant->id)
                ->where('tenant.primary_domain', 'lama-'.$this->runId.'.pesantren.online'));

        $this->withTestingCsrfToken()->actingAs($admin)
            ->patch('/platform/tenants/'.$tenant->id, [
                'name' => 'Mitra Baru '.$this->runId,
                'contact_person' => 'PIC Baru',
                'contact_email' => 'pic-'.$this->runId.'@pesantren.test',
                'contact_phone' => '081234567890',
                'contact_address' => 'Jl. Baru No. 1',
                'location_latitude' => '-6.2',
                'location_longitude' => '106.8',
                'status' => 'active',
                'primary_domain' => 'baru-'.$this->runId.'.pesantren.online',
                'website_domain' => '',
                'sistem_domain' => '',
            ])
            ->assertRedirect('/platform/tenants/'.$tenant->id);

        $this->assertDatabaseHas('tenants', ['id' => $tenant->id, 'name' => 'Mitra Baru '.$this->runId, 'status' => 'active']);
        $this->assertDatabaseHas('domains', ['domain' => 'baru-'.$this->runId.'.pesantren.online', 'tenant_id' => $tenant->id]);
        $this->assertDatabaseMissing('domains', ['domain' => 'lama-'.$this->runId.'.pesantren.online']);
    }

    public function test_editor_mitra_create_memakai_provisioner_dan_mengembalikan_kredensial_satu_kali(): void
    {
        $admin = $this->makeUser('mitra-create-'.$this->runId.'@pesantren.test', null, 'super_admin');
        Event::fake();
        $this->mock(\App\Services\TenantProvisioner::class, function ($mock): void {
            $mock->shouldReceive('provision')->once()->andReturn([
                'email' => 'admin-baru@create-'.$this->runId.'.localhost',
                'password' => 'Sementara123',
            ]);
        });

        $this->withTestingCsrfToken()->actingAs($admin)
            ->post('/platform/tenants', [
                'id' => 'mitra-baru-'.$this->runId,
                'name' => 'Mitra Baru '.$this->runId,
                'contact_person' => 'PIC Create',
                'contact_email' => 'create-'.$this->runId.'@pesantren.test',
                'contact_phone' => '081234567890',
                'contact_address' => 'Jl. Create No. 1',
                'location_latitude' => '-6.2',
                'location_longitude' => '106.8',
                'status' => 'registered',
                'primary_domain' => 'create-'.$this->runId.'.pesantren.online',
                'website_domain' => '',
                'sistem_domain' => '',
            ])
            ->assertRedirect('/platform/tenants/mitra-baru-'.$this->runId);

        $this->assertDatabaseHas('tenants', ['id' => 'mitra-baru-'.$this->runId, 'name' => 'Mitra Baru '.$this->runId]);
        $this->get('/platform/tenants/mitra-baru-'.$this->runId)
            ->assertInertia(fn ($page) => $page
                ->component('Platform/TenantDetail')
                ->where('credentials.email', 'admin-baru@create-'.$this->runId.'.localhost')
                ->where('credentials.password', 'Sementara123'));
    }

    private function makeTenant(string $id, string $name, string $domain, bool $verified): Tenant
    {
        $tenant = Tenant::withoutEvents(fn () => Tenant::create([
            'id' => $id,
            'name' => $name,
            'is_active' => true,
            'status' => 'active',
            'data' => json_encode([]),
        ]));
        $tenant->domains()->create([
            'domain' => $domain,
            'type' => str_contains($domain, '.pesantren.online') ? 'subdomain' : 'website',
            'verified_at' => $verified ? now() : null,
        ]);

        return $tenant->fresh();
    }

    private function makeUser(string $email, ?string $tenantId, string $role): User
    {
        $user = User::withoutGlobalScopes()->create([
            'name' => 'Operator Uji',
            'email' => $email,
            'tenant_id' => $tenantId,
            'password' => 'kata-sandi-uji',
        ]);
        $user->assignRole($role);

        return $user;
    }
}
