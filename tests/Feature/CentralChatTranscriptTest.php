<?php

namespace Tests\Feature;

use App\Livewire\CentralChatTranscript;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Modules\AI\Models\CentralChatConversation;
use Modules\AI\Models\CentralChatMessage;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class CentralChatTranscriptTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'roles', 'model_has_roles', 'central_chat_conversations', 'central_chat_messages',
        ]);
        if (! Schema::connection('pgsql')->hasTable('central_chat_messages')) {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }
        $this->truncatePpdbTables([
            'central_chat_messages', 'central_chat_conversations', 'model_has_roles', 'roles', 'users',
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    }

    public function test_operator_dapat_memuat_pesan_lama_dengan_pagination(): void
    {
        $operator = User::withoutGlobalScopes()->create([
            'name' => 'Operator Transcript',
            'email' => 'operator-transcript@example.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);
        $operator->assignRole('super_admin');
        $conversation = CentralChatConversation::query()->create([
            'session_hash' => hash('sha256', 'transcript-pagination'),
            'status' => CentralChatConversation::STATUS_HANDOFF,
            'handoff_at' => now(),
            'last_activity_at' => now(),
            'consented_at' => now(),
        ]);

        for ($index = 0; $index < 125; $index++) {
            CentralChatMessage::query()->create([
                'conversation_id' => $conversation->id,
                'sender' => CentralChatMessage::SENDER_GUEST,
                'body_redacted' => 'Pesan transcript '.$index,
                'created_at' => now()->addSeconds($index),
            ]);
        }

        $this->actingAs($operator);
        Livewire::test(CentralChatTranscript::class, ['conversationId' => $conversation->id])
            ->assertSee('Pesan transcript 124')
            ->assertDontSee('Pesan transcript 0')
            ->call('loadOlder')
            ->assertSee('Pesan transcript 74')
            ->assertDontSee('Pesan transcript 124');
    }
}
