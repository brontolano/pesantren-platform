<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_visit_schedules', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->string('type')->default('technical'); // technical, workshop, tutoring
            $table->timestampTz('scheduled_at');
            $table->string('status')->default('waiting_contact'); // waiting_contact, coordinating, scheduled, cancelled, completed
            $table->foreignId('officer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('superadmin_contact')->nullable(); // nama, wa, email
            $table->text('notes')->nullable();
            $table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampsTz();

            $table->index(['tenant_id', 'status']);
            $table->index(['scheduled_at', 'status']);
            $table->index(['officer_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_visit_schedules');
    }
};