<?php

namespace Tests\Feature;

use App\Models\PlatformInstitutionLead;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformLeadsTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions', 'model_has_roles',
            'platform_institution_leads', 'platform_institution_activation_tokens', 'audit_logs',
        ]);
        $this->truncatePpdbTables([
            'platform_institution_activation_tokens', 'platform_institution_leads', 'model_has_roles',
            'model_has_permissions', 'role_has_permissions', 'domains', 'tenants', 'users', 'roles', 'permissions',
        ]);
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    }

    public function test_superadmin_melihat_antrean_pendaftaran_dengan_filter_status(): void
    {
        $admin = $this->makeUser('leads-admin-'.bin2hex(random_bytes(3)).'@pesantren.test', null);
        $lead = $this->makeLead('PO-CUSTOM-'.bin2hex(random_bytes(3)), 'Pesantren Cahaya', 'new');

        $this->actingAs($admin)->get('/platform/platform-institution-leads?status=new')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Leads')
                ->where('filters.status', 'new')
                ->where('leads.data.0.organization', 'Pesantren Cahaya')
                ->where('leads.data.0.status_label', 'Baru'));

        $this->actingAs($admin)->get('/platform/platform-institution-leads/'.$lead->getKey())
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/LeadDetail')
                ->where('lead.organization', 'Pesantren Cahaya')
                ->where('lead.status', 'new'));
    }

    public function test_operator_dapat_memulai_menerima_dan_menolak_melalui_route_server(): void
    {
        Mail::fake();
        $admin = $this->makeUser('leads-actions-'.bin2hex(random_bytes(3)).'@pesantren.test', null);
        $lead = $this->makeLead('PO-ACTION-'.bin2hex(random_bytes(3)), 'Pesantren Action', 'new');

        $this->actingAs($admin)->post('/platform/platform-institution-leads/'.$lead->getKey().'/process')->assertRedirect();
        $this->assertDatabaseHas('platform_institution_leads', ['id' => $lead->getKey(), 'status' => 'processing']);

        $this->actingAs($admin)->post('/platform/platform-institution-leads/'.$lead->getKey().'/accept')->assertRedirect();
        $this->assertDatabaseHas('platform_institution_leads', ['id' => $lead->getKey(), 'status' => 'accepted']);

        $rejected = $this->makeLead('PO-REJECT-'.bin2hex(random_bytes(3)), 'Pesantren Reject', 'new');
        $this->actingAs($admin)->post('/platform/platform-institution-leads/'.$rejected->getKey().'/reject', ['rejection_reason' => 'Data perlu dilengkapi.'])->assertRedirect();
        $this->assertDatabaseHas('platform_institution_leads', ['id' => $rejected->getKey(), 'status' => 'rejected', 'rejection_reason' => 'Data perlu dilengkapi.']);
    }

    public function test_akun_tenant_ditolak_dari_antrean_pusat(): void
    {
        $tenant = $this->createTestTenant('lead-ui-tenant-'.bin2hex(random_bytes(3)), 'Tenant UI');
        $user = $this->makeUser('leads-tenant-'.bin2hex(random_bytes(3)).'@pesantren.test', $tenant->id);
        $this->actingAs($user)->get('/platform/platform-institution-leads')->assertForbidden();
    }

    private function makeLead(string $reference, string $organization, string $status): PlatformInstitutionLead
    {
        return PlatformInstitutionLead::query()->create([
            'reference' => $reference,
            'idempotency_key' => strtolower($reference),
            'organization' => $organization,
            'institution_type' => 'Pesantren',
            'contact_name' => 'Pengelola Uji',
            'email' => strtolower($reference).'@uji.test',
            'whatsapp' => '081234567890',
            'location' => 'Bandung',
            'unit_count' => 2,
            'need' => 'Website dan ruang kerja',
            'consent' => true,
            'source' => 'website',
            'status' => $status,
        ]);
    }

    private function makeUser(string $email, ?string $tenantId): User
    {
        $user = User::withoutGlobalScopes()->create(['name' => 'Operator Uji', 'email' => $email, 'tenant_id' => $tenantId, 'password' => 'kata-sandi-uji']);
        $user->assignRole('super_admin');

        return $user;
    }
}
