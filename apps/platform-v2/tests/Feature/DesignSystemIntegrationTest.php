<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\ModuleCatalogItem;
use App\Models\Organization;
use App\Models\PlatformOperator;
use App\Models\SupportTicket;
use App\Models\TenantDomain;
use App\Models\TenantModuleEntitlement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesignSystemIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_shell_and_page_header_come_from_the_shared_blade_package(): void
    {
        $operator = PlatformOperator::query()->create(['name' => 'Operator Desain', 'email' => 'design@example.test', 'password' => 'test-password', 'is_active' => true]);

        $this->actingAs($operator, 'platform')
            ->get(route('platform.dashboard'))
            ->assertOk()
            ->assertSee('class="pu-shell"', false)
            ->assertSee('class="pu-page-header"', false)
            ->assertSee('data-drawer-toggle', false)
            ->assertSee('Superadmin')
            ->assertSee('pu-metric-card', false)
            ->assertSee('7 hari terakhir');
    }

    public function test_organization_table_supplies_a_mobile_labelled_card_layout(): void
    {
        $operator = PlatformOperator::query()->create(['name' => 'Operator Desain', 'email' => 'design2@example.test', 'password' => 'test-password', 'is_active' => true]);
        Organization::query()->create([
            'name' => 'Pondok Responsif Fiktif',
            'slug' => 'pondok-responsif-fiktif',
            'organization_type' => 'pesantren',
            'canonical_domain' => 'responsif-pesantren.test',
            'first_admin_email' => 'admin@responsif-pesantren.test',
        ]);

        $this->actingAs($operator, 'platform')
            ->get(route('platform.organizations.index'))
            ->assertOk()
            ->assertSee('class="pu-data-table__desktop"', false)
            ->assertSee('class="pu-data-table__mobile"', false)
            ->assertSee('aria-label="Daftar Pesantren: tampilan kartu"', false)
            ->assertSee('Pondok Responsif Fiktif');
    }

    public function test_dashboard_metrics_and_trend_use_real_central_records(): void
    {
        $operator = PlatformOperator::query()->create(['name' => 'Operator Metrik', 'email' => 'metrics@example.test', 'password' => 'test-password', 'is_active' => true]);
        Organization::query()->create([
            'name' => 'Pondok Gagal Metrik', 'slug' => 'pondok-gagal-metrik', 'organization_type' => 'pesantren',
            'canonical_domain' => 'gagal-metrik.test', 'first_admin_email' => 'admin@gagal-metrik.test', 'setup_state' => 'failed',
        ]);
        foreach (['draft', 'pending', 'running'] as $setupState) {
            Organization::query()->create([
                'name' => 'Pondok '.ucfirst($setupState).' Metrik', 'slug' => 'pondok-'.$setupState.'-metrik',
                'organization_type' => 'pesantren', 'canonical_domain' => $setupState.'-metrik.test',
                'first_admin_email' => 'admin-'.$setupState.'@metrik.test', 'setup_state' => $setupState,
            ]);
        }
        ModuleCatalogItem::query()->create(['key' => 'santri-metrik', 'name' => 'Data Santri', 'description' => 'Modul uji', 'available' => true, 'implemented' => true]);
        AuditEvent::query()->create(['actor_type' => PlatformOperator::class, 'actor_id' => $operator->id, 'event' => 'test.dashboard_event', 'created_at' => now()]);

        $response = $this->actingAs($operator, 'platform')->get(route('platform.dashboard'))->assertOk();

        $this->assertSame(['pesantren' => 4, 'operators' => 1, 'services' => 1], $response->viewData('counts'));
        $this->assertCount(30, $response->viewData('activitySeries'));
        $this->assertSame(1, $response->viewData('activityTotal'));
        $this->assertSame([
            'draft_setup' => 1,
            'pending_setup' => 1,
            'running_setup' => 1,
            'failed_setup' => 1,
            'suspended_service' => 0,
            'unverified_domains' => 0,
        ], $response->viewData('followUpCounts'));
        $response->assertSee(route('platform.organizations.index', ['setup_state' => 'draft']), false)
            ->assertSee(route('platform.organizations.index', ['setup_state' => 'pending']), false)
            ->assertSee(route('platform.organizations.index', ['setup_state' => 'running']), false);
        $response->assertSee('Aktivitas platform');
    }

    public function test_dashboard_links_domain_verification_and_unfinished_support_work_from_central_records(): void
    {
        $operator = PlatformOperator::query()->create(['name' => 'Operator Tindak Lanjut', 'email' => 'followup@example.test', 'password' => 'test-password', 'role' => 'owner', 'is_active' => true]);
        $unverified = Organization::query()->create([
            'name' => 'Pondok Domain Belum Terverifikasi', 'slug' => 'pondok-domain-belum-terverifikasi', 'organization_type' => 'pesantren',
            'canonical_domain' => 'belum-verifikasi.test', 'first_admin_email' => 'admin@belum-verifikasi.test', 'setup_state' => 'ready',
        ]);
        TenantDomain::query()->create(['organization_id' => $unverified->id, 'domain' => $unverified->canonical_domain, 'is_canonical' => true]);
        $verified = Organization::query()->create([
            'name' => 'Pondok Domain Terverifikasi', 'slug' => 'pondok-domain-terverifikasi', 'organization_type' => 'pesantren',
            'canonical_domain' => 'sudah-verifikasi.test', 'first_admin_email' => 'admin@sudah-verifikasi.test', 'setup_state' => 'ready',
        ]);
        TenantDomain::query()->create(['organization_id' => $verified->id, 'domain' => $verified->canonical_domain, 'is_canonical' => true, 'verified_at' => now()]);

        foreach ([[$unverified, 'TICKET-ACTIVE-1', 'open'], [$unverified, 'TICKET-ACTIVE-2', 'waiting_on_tenant'], [$verified, 'TICKET-DONE', 'resolved']] as [$organization, $ticketCode, $status]) {
            SupportTicket::query()->create([
                'organization_id' => $organization->id,
                'ticket_code' => $ticketCode,
                'category' => 'teknis',
                'subject' => $ticketCode,
                'impact' => 'sedang',
                'status' => $status,
            ]);
        }

        $dashboard = $this->actingAs($operator, 'platform')->get(route('platform.dashboard'))->assertOk();

        $this->assertSame(1, $dashboard->viewData('followUpCounts')['unverified_domains']);
        $this->assertSame(2, $dashboard->viewData('openSupportTicketCount'));
        $dashboard->assertSee(route('platform.organizations.index', ['domain_status' => 'unverified']), false)
            ->assertSee(route('platform.support.tickets.index', ['status' => 'active']), false);

        $this->get(route('platform.organizations.index', ['domain_status' => 'unverified']))
            ->assertOk()->assertSee('Pondok Domain Belum Terverifikasi')->assertDontSee('Pondok Domain Terverifikasi');
        $this->get(route('platform.support.tickets.index', ['status' => 'active']))
            ->assertOk()->assertSee('TICKET-ACTIVE-1')->assertSee('TICKET-ACTIVE-2')->assertDontSee('TICKET-DONE');

        $productOperator = PlatformOperator::query()->create(['name' => 'Operator Produk', 'email' => 'product@example.test', 'password' => 'test-password', 'role' => 'product', 'is_active' => true]);
        $this->flushSession();
        $this->actingAs($productOperator, 'platform')
            ->get(route('platform.dashboard'))
            ->assertOk()
            ->assertDontSee('Tiket dukungan belum selesai');
    }

    public function test_organization_filters_apply_service_state_and_available_module(): void
    {
        $operator = PlatformOperator::query()->create(['name' => 'Operator Filter', 'email' => 'filter@example.test', 'password' => 'test-password', 'is_active' => true]);
        $module = ModuleCatalogItem::query()->create(['key' => 'keuangan-filter', 'name' => 'Keuangan', 'description' => 'Modul uji', 'available' => true, 'implemented' => true]);
        $matched = Organization::query()->create([
            'name' => 'Pondok Aktif Filter', 'slug' => 'pondok-aktif-filter', 'organization_type' => 'pesantren',
            'canonical_domain' => 'aktif-filter.test', 'first_admin_email' => 'admin@aktif-filter.test', 'service_state' => 'active',
        ]);
        TenantModuleEntitlement::query()->create(['organization_id' => $matched->id, 'module_catalog_item_id' => $module->id]);
        Organization::query()->create([
            'name' => 'Pondok Nonaktif Filter', 'slug' => 'pondok-nonaktif-filter', 'organization_type' => 'pesantren',
            'canonical_domain' => 'nonaktif-filter.test', 'first_admin_email' => 'admin@nonaktif-filter.test', 'service_state' => 'inactive',
        ]);

        $this->actingAs($operator, 'platform')
            ->get(route('platform.organizations.index', ['service_state' => 'active', 'module_id' => $module->id]))
            ->assertOk()
            ->assertSee('Pondok Aktif Filter')
            ->assertDontSee('Pondok Nonaktif Filter')
            ->assertSee('value="active" selected', false)
            ->assertSee('value="'.$module->id.'" selected', false);
    }
}
