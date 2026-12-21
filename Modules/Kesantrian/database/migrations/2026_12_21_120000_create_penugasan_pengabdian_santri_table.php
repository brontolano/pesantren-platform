<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penugasan_pengabdian_santri', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id');
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->string('jenis_tugas', 120);
            $table->string('unit', 120)->nullable();
            $table->date('periode_mulai');
            $table->date('periode_selesai')->nullable();
            $table->boolean('aktif')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'santri_id', 'periode_mulai'], 'pgs_tenant_santri_start_idx');
            $table->index(['tenant_id', 'aktif', 'periode_mulai'], 'pgs_tenant_active_start_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penugasan_pengabdian_santri');
    }
};
