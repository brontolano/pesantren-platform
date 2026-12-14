<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\CentralChatAccess;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Modules\AI\Models\CentralChatConversation;
use Modules\AI\Models\CentralChatMessage;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformCustomerServiceUiTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions',
            'central_chat_conversations', 'central_chat_messages',
        ]);
        if (! Schema::connection('pgsql')->hasColumn('central_chat_conversations', 'assigned_to_user_id')) {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }
        $this->truncatePpdbTables([
            'central_chat_messages', 'central_chat_conversations', 'model_has_roles', 'model_has_permissions', 'role_has_permissions',
            'domains', 'tenants', 'users', 'roles', 'permissions',
        ]);
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    }

    public function test_workspace_live_chat_merender_antrean_dan_thread(): void
    {
        $admin = $this->admin('chat-ui');
        $guest = User::withoutGlobalScopes()->create([
            'name' => 'Pengunjung Demo',
            'email' => 'pengunjung-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        $conversation = CentralChatConversation::query()->create([
            'session_hash' => hash('sha256', 'chat-ui-'.bin2hex(random_bytes(3))),
            'user_id' => $guest->id,
            'status' => CentralChatConversation::STATUS_HANDOFF,
            'handoff_at' => now()->subMinutes(12),
            'last_activity_at' => now()->subMinute(),
            'consented_at' => now()->subMinutes(13),
        ]);
        $conversation->messages()->create([
            'sender' => CentralChatMessage::SENDER_GUEST,
            'body_redacted' => 'Saya ingin tahu cara mendaftar.',
        ]);
        $conversation->messages()->create([
            'sender' => CentralChatMessage::SENDER_AI,
            'body_redacted' => 'Saya akan bantu mengarahkan.',
        ]);

        $this->actingAs($admin)->get('/platform/central-chat-conversations?conversation='.$conversation->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/CustomerService')
                ->where('selected.id', $conversation->id)
                ->where('selected.guest_label', 'Pengunjung Demo')
                ->where('selected.messages.0.body', 'Saya ingin tahu cara mendaftar.')
                ->where('summary.queue', 1));
    }

    public function test_petugas_dapat_mengambil_membalas_dan_mengembalikan_chat_ke_ai(): void
    {
        $admin = $this->admin('chat-actions');
        $conversation = CentralChatConversation::query()->create([
            'session_hash' => hash('sha256', 'chat-actions-'.bin2hex(random_bytes(3))),
            'status' => CentralChatConversation::STATUS_HANDOFF,
            'handoff_at' => now()->subMinute(),
            'last_activity_at' => now(),
            'consented_at' => now(),
        ]);
        $conversation->messages()->create(['sender' => CentralChatMessage::SENDER_GUEST, 'body_redacted' => 'Tolong dibantu.']);

        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/central-chat-conversations/'.$conversation->id.'/claim')->assertRedirect();
        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/central-chat-conversations/'.$conversation->id.'/reply', ['body' => 'Baik, kami bantu.'])->assertRedirect();
        $this->assertDatabaseHas('central_chat_messages', ['conversation_id' => $conversation->id, 'sender' => CentralChatMessage::SENDER_AGENT, 'body_redacted' => 'Baik, kami bantu.']);
        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/central-chat-conversations/'.$conversation->id.'/return-to-ai')->assertRedirect();
        $this->assertSame(CentralChatConversation::STATUS_AI, $conversation->fresh()->status);
    }

    public function test_akun_tenant_ditolak_dan_operator_tanpa_izin_ditolak(): void
    {
        $tenant = $this->createTestTenant('chat-boundary-'.bin2hex(random_bytes(3)), 'Mitra Chat Boundary');
        $tenantUser = User::withoutGlobalScopes()->create([
            'name' => 'Staf Tenant', 'email' => 'chat-tenant-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji', 'tenant_id' => $tenant->id,
        ]);
        $plainUser = User::withoutGlobalScopes()->create([
            'name' => 'Pengguna Pusat', 'email' => 'chat-plain-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji', 'tenant_id' => null,
        ]);
        $operator = User::withoutGlobalScopes()->create([
            'name' => 'Operator Customer Service', 'email' => 'chat-operator-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji', 'tenant_id' => null,
        ]);
        $operator->givePermissionTo(CentralChatAccess::OPERATOR);

        $this->actingAs($tenantUser)->get('/platform/central-chat-conversations')->assertForbidden();
        $this->actingAs($plainUser)->get('/platform/central-chat-conversations')->assertForbidden();
        $this->actingAs($operator)->get('/platform/central-chat-conversations')->assertOk();
    }

    private function admin(string $prefix): User
    {
        $admin = User::withoutGlobalScopes()->create([
            'name' => 'Admin Customer Service',
            'email' => $prefix.'-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        $admin->assignRole('super_admin');

        return $admin;
    }
}
