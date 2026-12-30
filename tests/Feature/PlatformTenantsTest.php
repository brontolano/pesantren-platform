<?php

namespace Tests\Feature;

use App\Models\PlatformAnnouncement;
use App\Models\PlatformSupportTicket;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Services\TenantProvisioner;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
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
            'platform_visit_schedules', 'platform_tenant_location_histories', 'platform_announcements',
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

    public function test_detail_mitra_menampilkan_ringkasan_dan_tiga_tab_lain_dan_status_dapat_diubah(): void
    {
        $admin = $this->makeUser('mitra-detail-'.$this->runId.'@pesantren.test', null, 'super_admin');
        $tenant = $this->makeTenant('mitra-detail-'.$this->runId, 'Pesantren Detail '.$this->runId, 'detail-'.$this->runId.'.pesantren.online', true);
        $otherTenant = $this->makeTenant('mitra-other-'.$this->runId, 'Pesantren Lain '.$this->runId, 'other-'.$this->runId.'.pesantren.online', true);
        PlatformSupportTicket::query()->create([
            'ticket_number' => 'TKT-DETAIL-'.$this->runId,
            'tenant_id' => $tenant->getKey(),
            'created_by_user_id' => $admin->getKey(),
            'category' => 'teknis',
            'impact' => 'sebagian_terhambat',
            'priority' => 'high',
            'subject' => 'Tiket tenant detail',
            'description' => 'Perlu tindak lanjut teknis.',
            'status' => 'open',
        ]);
        PlatformSupportTicket::query()->create([
            'ticket_number' => 'TKT-OTHER-'.$this->runId,
            'tenant_id' => $otherTenant->getKey(),
            'created_by_user_id' => $admin->getKey(),
            'category' => 'teknis',
            'impact' => 'sebagian_terhambat',
            'priority' => 'urgent',
            'subject' => 'Tiket tenant lain',
            'description' => 'Tidak boleh muncul pada detail tenant pertama.',
            'status' => 'open',
        ]);
        PlatformAnnouncement::query()->create([
            'target_scope' => 'tenant',
            'tenant_id' => $tenant->getKey(),
            'title' => 'Pemberitahuan tenant detail',
            'body' => 'Informasi teknis untuk tenant detail.',
            'category' => 'teknis',
            'priority' => 'penting',
            'status' => 'published',
            'published_at' => now(),
        ]);
        PlatformAnnouncement::query()->create([
            'target_scope' => 'tenant',
            'tenant_id' => $otherTenant->getKey(),
            'title' => 'Pemberitahuan tenant lain',
            'body' => 'Tidak boleh muncul pada tenant detail.',
            'category' => 'teknis',
            'priority' => 'mendesak',
            'status' => 'published',
            'published_at' => now(),
        ]);
        DB::table('tenants')->where('id', $tenant->id)->update(['data' => json_encode([
            'contact_person' => 'Ustaz Detail',
            'contact_email' => 'detail@pesantren.test',
            'contact_phone' => '081234567890',
            'contact_address' => 'Jl. Detail No. 1',
        ])]);
        $this->authenticateSensitiveActions($admin);
        TenantModule::query()->create(['tenant_id' => $tenant->id, 'module_name' => 'cms', 'is_active' => true, 'installed_at' => now()]);
        $tenant->domains()->create([
            'domain' => 'custom-'.$this->runId.'.example.test',
            'type' => 'website',
            'verification_token' => 'detail-secret-token-'.$this->runId,
        ]);

        $this->actingAs($admin)
            ->get('/platform/tenants/'.$tenant->id.'?tab=location')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/TenantDetail')
                ->where('tenant.name', 'Pesantren Detail '.$this->runId)
                ->where('tenant.contact.person', 'Ustaz Detail')
                ->where('tenant.modules.0.name', 'cms')
                ->where('tenant.overview.support.total', 1)
                ->where('tenant.overview.support.latest.0.subject', 'Tiket tenant detail')
                ->where('tenant.overview.notifications.important', 1)
                ->where('tenant.overview.notifications.latest.0.title', 'Pemberitahuan tenant detail')
                ->where('tenant.overview.domains.items', function ($items): bool {
                    $rows = collect($items);
                    $platformDomain = $rows->firstWhere('purpose', 'Subdomain platform');
                    $customDomain = $rows->firstWhere('purpose', 'Website publik');

                    return $platformDomain !== null
                        && $platformDomain['verification'] === 'Dikelola platform'
                        && $platformDomain['owner'] === 'Platform'
                        && $platformDomain['health_label'] === 'Belum ada sample'
                        && $customDomain !== null
                        && $customDomain['verification'] === 'Menunggu bukti'
                        && $customDomain['owner'] === 'PIC tenant / operator domain'
                        && str_contains($customDomain['next_action'], 'TXT')
                        && ! str_contains(json_encode($rows->all(), JSON_THROW_ON_ERROR), 'detail-secret-token-'.$this->runId);
                })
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

        $this->authenticateSensitiveActions($admin);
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
        $this->mock(TenantProvisioner::class, function ($mock): void {
            $mock->shouldReceive('provision')->once()->withArgs(function ($tenant, string $email): bool {
                return $tenant->getKey() === 'mitra-baru-'.$this->runId
                    && $email === 'admin@mitra-baru-'.$this->runId.'.localhost';
            })->andReturn([
                'email' => 'admin-baru@create-'.$this->runId.'.localhost',
                'password' => 'Sementara123',
            ]);
        });

        $this->authenticateSensitiveActions($admin);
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
                'website_domain' => 'site-create-'.$this->runId.'.example.test',
                'sistem_domain' => 'sistem-create-'.$this->runId.'.example.test',
            ])
            ->assertRedirect('/platform/tenants/mitra-baru-'.$this->runId);

        $this->assertDatabaseHas('tenants', ['id' => 'mitra-baru-'.$this->runId, 'name' => 'Mitra Baru '.$this->runId]);
        $this->assertDatabaseHas('domains', [
            'tenant_id' => 'mitra-baru-'.$this->runId,
            'domain' => 'site-create-'.$this->runId.'.example.test',
            'type' => 'website',
            'verified_at' => null,
        ]);
        $this->assertDatabaseHas('domains', [
            'tenant_id' => 'mitra-baru-'.$this->runId,
            'domain' => 'sistem-create-'.$this->runId.'.example.test',
            'type' => 'sistem',
            'verified_at' => null,
        ]);
        $this->get('/platform/tenants/mitra-baru-'.$this->runId)
            ->assertInertia(fn ($page) => $page
                ->component('Platform/TenantDetail')
                ->where('credentials.email', 'admin-baru@create-'.$this->runId.'.localhost')
                ->where('credentials.admin_url', 'https://create-'.$this->runId.'.pesantren.online/admin')
                ->where('credentials.password', 'Sementara123'));
    }

    public function test_editor_mitra_menolak_domain_yang_sama_untuk_tujuan_berbeda(): void
    {
        $admin = $this->makeUser('mitra-domain-duplicate-'.$this->runId.'@pesantren.test', null, 'super_admin');

        $this->authenticateSensitiveActions($admin);
        $this->withTestingCsrfToken()->actingAs($admin)
            ->post('/platform/tenants', [
                'id' => 'mitra-domain-duplicate-'.$this->runId,
                'name' => 'Mitra Domain Ganda '.$this->runId,
                'status' => 'registered',
                'primary_domain' => 'Pondok-'.$this->runId.'.Pesantren.Online',
                'website_domain' => 'pondok-'.$this->runId.'.pesantren.online',
                'sistem_domain' => '',
            ])
            ->assertSessionHasErrors(['primary_domain', 'website_domain']);

        $this->assertDatabaseMissing('tenants', ['id' => 'mitra-domain-duplicate-'.$this->runId]);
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

    private function authenticateSensitiveActions(User $operator): void
    {
        $this->from('/platform')->actingAs($operator)->withTestingCsrfToken()
            ->post('/platform/security/step-up/verify', ['current_password' => 'kata-sandi-uji'])
            ->assertRedirect('/platform');
    }
}
