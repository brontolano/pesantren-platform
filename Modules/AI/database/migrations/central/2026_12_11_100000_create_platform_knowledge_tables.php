<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_knowledge_sources', function (Blueprint $table): void {
            $table->id();
            $table->uuid('source_key');
            $table->unsignedInteger('version')->default(1);
            $table->string('title', 180);
            $table->text('content');
            $table->char('content_hash', 64);
            $table->string('status', 24)->default('draft'); // draft|pending_approval|approved|rejected|revoked
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('rejected_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('submitted_at')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('rejected_at')->nullable();
            $table->timestampTz('revoked_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->jsonb('meta')->nullable();
            $table->timestampsTz();

            $table->unique(['source_key', 'version']);
            $table->index(['status', 'approved_at']);
            $table->index('source_key');
        });

        Schema::create('platform_knowledge_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('platform_knowledge_source_id')
                ->constrained('platform_knowledge_sources')
                ->cascadeOnDelete();
            $table->string('action', 32);
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24)->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->jsonb('meta')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['platform_knowledge_source_id', 'created_at']);
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_knowledge_audits');
        Schema::dropIfExists('platform_knowledge_sources');
    }
};
