<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'tenant';

    public function up(): void
    {
        Schema::connection('tenant')->create('tenant_site_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->json('draft_snapshot');
            $table->unsignedInteger('draft_version')->default(1);
            $table->unsignedBigInteger('published_revision_id')->nullable()->index();
            $table->timestampTz('published_at')->nullable();
            $table->timestampsTz();
        });

        Schema::connection('tenant')->create('tenant_site_page_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_site_page_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedInteger('draft_version');
            $table->json('snapshot');
            $table->foreignId('published_by_tenant_admin_id')->nullable()->constrained('tenant_admins')->nullOnDelete();
            $table->timestampTz('published_at');
            $table->timestampsTz();
            $table->index(['tenant_site_page_id', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::connection('tenant')->dropIfExists('tenant_site_page_revisions');
        Schema::connection('tenant')->dropIfExists('tenant_site_pages');
    }
};
