<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->create('platform_announcements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('created_by_operator_id')->nullable()->constrained('platform_operators')->nullOnDelete();
            $table->string('audience', 24);
            $table->string('title', 160);
            $table->text('body');
            $table->string('category', 32);
            $table->string('urgency', 24);
            $table->string('state', 24)->default('published');
            $table->timestampTz('starts_at')->index();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->timestampsTz();
            $table->index(['audience', 'organization_id', 'state', 'starts_at']);
        });

        Schema::connection('central')->create('announcement_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('platform_announcement_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedBigInteger('tenant_admin_id');
            $table->timestampTz('read_at')->nullable();
            $table->timestampTz('archived_at')->nullable();
            $table->timestampsTz();
            $table->unique(['platform_announcement_id', 'organization_id', 'tenant_admin_id'], 'announcement_receipt_tenant_admin_unique');
            $table->index(['organization_id', 'tenant_admin_id', 'archived_at']);
        });

        Schema::connection('central')->create('announcement_recipients', function (Blueprint $table): void {
            $table->foreignId('platform_announcement_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->timestampTz('created_at')->useCurrent();
            $table->primary(['platform_announcement_id', 'organization_id'], 'announcement_recipients_primary');
            $table->index(['organization_id', 'platform_announcement_id']);
        });
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('announcement_receipts');
        Schema::connection('central')->dropIfExists('announcement_recipients');
        Schema::connection('central')->dropIfExists('platform_announcements');
    }
};
