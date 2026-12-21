<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan_perubahan_status_santri', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id');
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->string('status_asal', 20);
            $table->string('status_tujuan', 20);
            $table->date('tanggal_status');
            $table->text('alasan');
            $table->unsignedInteger('durasi_cuti_hari')->nullable();
            $table->text('file_surat_path')->nullable();
            $table->json('data')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'santri_id', 'created_at'], 'perm_status_santri_tenant_santri_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_perubahan_status_santri');
    }
};
