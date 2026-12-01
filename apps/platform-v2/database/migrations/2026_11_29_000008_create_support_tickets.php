<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->create('support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('created_by_tenant_admin_id')->nullable();
            $table->foreignId('assigned_operator_id')->nullable()->constrained('platform_operators')->nullOnDelete();
            $table->string('ticket_code', 32)->unique();
            $table->string('category', 32);
            $table->string('subject', 160);
            $table->string('impact', 24);
            $table->string('priority', 24)->default('normal');
            $table->string('status', 32)->default('open');
            $table->timestampTz('resolved_at')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->timestampsTz();
            $table->index(['organization_id', 'status', 'updated_at']);
            $table->index(['status', 'priority', 'updated_at']);
        });

        Schema::connection('central')->create('support_ticket_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('actor_type', 32);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->boolean('is_internal')->default(false);
            $table->text('body');
            $table->timestampsTz();
            $table->index(['support_ticket_id', 'is_internal', 'id']);
        });

        Schema::connection('central')->create('support_ticket_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('support_ticket_message_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('original_name', 180);
            $table->string('storage_path', 500)->unique();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('support_ticket_attachments');
        Schema::connection('central')->dropIfExists('support_ticket_messages');
        Schema::connection('central')->dropIfExists('support_tickets');
    }
};
