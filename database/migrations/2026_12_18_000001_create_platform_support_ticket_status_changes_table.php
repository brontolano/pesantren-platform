<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_support_ticket_status_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('platform_support_ticket_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 20)->default('transition');
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->unsignedBigInteger('actor_user_id')->nullable()->index();
            $table->string('actor_name', 160);
            $table->timestamp('created_at')->index();
            $table->index(['platform_support_ticket_id', 'id']);
        });

        DB::table('platform_support_tickets')
            ->select(['id', 'status', 'created_at', 'status_updated_at'])
            ->orderBy('id')
            ->chunkById(500, function ($tickets): void {
                $now = now();
                $changes = $tickets->map(fn ($ticket): array => [
                    'platform_support_ticket_id' => $ticket->id,
                    'event_type' => 'baseline',
                    'from_status' => null,
                    'to_status' => $ticket->status ?: 'open',
                    'actor_user_id' => null,
                    'actor_name' => 'Riwayat sebelumnya tidak tersedia',
                    'created_at' => $ticket->status_updated_at ?? $ticket->created_at ?? $now,
                ])->all();

                DB::table('platform_support_ticket_status_changes')->insert($changes);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_support_ticket_status_changes');
    }
};
