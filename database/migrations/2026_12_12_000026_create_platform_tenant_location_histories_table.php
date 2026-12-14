<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_tenant_location_histories', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id');
            $table->unsignedBigInteger('changed_by_user_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('actor_email')->nullable();
            $table->string('source', 40);
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 11, 7)->nullable();
            $table->timestampTz('changed_at')->useCurrent();

            $table->index(['tenant_id', 'changed_at'], 'platform_tenant_location_history_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_tenant_location_histories');
    }
};
