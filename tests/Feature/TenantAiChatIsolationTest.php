<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Tenant;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class TenantAiChatIsolationTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('ai.n8n_chat.enabled', true);
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'module_registry', 'tenant_modules',
        ]);
        $this->truncatePpdbTables([
            'tenant_modules', 'module_registry', 'domains', 'tenants', 'users',
        ]);
        $this->seed(ModuleRegistrySeeder::class);
    }

    public function test_akun_tenant_a_tidak_dapat_memakai_chat_pada_domain_tenant_b(): void
    {
        $tenantA = $this->createChatTenant('Pesantren Chat A', 'chat-iso-a.localhost');
        $tenantB = $this->createChatTenant('Pesantren Chat B', 'chat-iso-b.localhost');

        DB::table('tenant_modules')->insert([
            'tenant_id' => $tenantB->id,
            'module_name' => 'ai',
            'is_active' => true,
            'installed_at' => now(),
            'configured_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $userA = User::withoutGlobalScopes()->create([
            'tenant_id' => $tenantA->id,
            'name' => 'Staf Chat A',
            'email' => 'staf-chat-a@pesantren.test',
            'password' => 'password',
        ]);

        $this->withTestingCsrfToken()->actingAs($userA)
            ->postJson('http://chat-iso-b.localhost/ai/khadim-chat', [
                'chatInput' => 'Baca data tenant B',
            ])
            ->assertForbidden();
    }

    public function test_akun_tenant_a_tidak_dapat_mengirim_tanya_ustadz_ke_domain_tenant_b(): void
    {
        [$tenantA, $tenantB, $userA] = $this->tenantsDenganUserA();

        $this->withTestingCsrfToken()->actingAs($userA)
            ->postJson("http://{$tenantB->domains()->value('domain')}/ai/tanya-ustadz", [
                'pertanyaan' => 'Pertanyaan lintas tenant',
            ])
            ->assertForbidden();
    }

    public function test_akun_tenant_a_tidak_dapat_mengirim_rating_ke_domain_tenant_b(): void
    {
        [$tenantA, $tenantB, $userA] = $this->tenantsDenganUserA();

        $this->withTestingCsrfToken()->actingAs($userA)
            ->postJson("http://{$tenantB->domains()->value('domain')}/ai/rating-jawaban", [
                'agent' => 'wali_chat',
                'rating' => 5,
            ])
            ->assertForbidden();
    }

    public function test_akun_tenant_a_ditolak_pada_endpoint_ekspor_draf_di_domain_tenant_b(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $tenantA = $this->createChatTenant('Pesantren Chat A', 'chat-iso-a.localhost');
        $tenantB = $this->createChatTenant('Pesantren Chat B', 'chat-iso-b.localhost');

        DB::table('tenant_modules')->insert([
            'tenant_id' => $tenantB->id,
            'module_name' => 'ai',
            'is_active' => true,
            'installed_at' => now(),
            'configured_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $userA = User::withoutGlobalScopes()->create([
            'tenant_id' => $tenantA->id,
            'name' => 'Staf Ekspor A',
            'email' => 'staf-ekspor-a@pesantren.test',
            'password' => 'password',
        ]);
        $userA->givePermissionTo([
            'ai.generator.soal',
            'ai.generator.rpp',
            'ai.generator.ikhtisar',
        ]);

        $host = $tenantB->domains()->value('domain');

        $this->actingAs($userA)
            ->get("http://{$host}/ai/draf-soal/999999/cetak")
            ->assertForbidden();

        tenancy()->end();

        $this->actingAs($userA)
            ->get("http://{$host}/ai/draf-rpp/999999/cetak")
            ->assertForbidden();

        tenancy()->end();

        $this->actingAs($userA)
            ->get("http://{$host}/ai/draf-ikhtisar/999999/cetak")
            ->assertForbidden();
    }

    /** @return array{0: \App\Models\Tenant, 1: \App\Models\Tenant, 2: User} */
    private function tenantsDenganUserA(): array
    {
        $tenantA = $this->createChatTenant('Pesantren Chat A', 'chat-iso-a.localhost');
        $tenantB = $this->createChatTenant('Pesantren Chat B', 'chat-iso-b.localhost');

        DB::table('tenant_modules')->insert([
            'tenant_id' => $tenantB->id,
            'module_name' => 'ai',
            'is_active' => true,
            'installed_at' => now(),
            'configured_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $userA = User::withoutGlobalScopes()->create([
            'tenant_id' => $tenantA->id,
            'name' => 'Staf Chat A',
            'email' => 'staf-chat-a@pesantren.test',
            'password' => 'password',
        ]);

        return [$tenantA, $tenantB, $userA];
    }

    private function createChatTenant(string $name, string $domain): Tenant
    {
        $id = 'chat-iso-'.str()->lower(str()->random(10));

        ob_start();
        try {
            return $this->createProvisionedTenant($id, $name, $domain);
        } finally {
            ob_end_clean();
        }
    }
}
