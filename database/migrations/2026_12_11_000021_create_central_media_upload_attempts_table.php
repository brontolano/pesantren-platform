<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('central_media_upload_attempts', function (Blueprint $table): void {
            $table->id();
            $table->string('token', 80)->unique();
            $table->string('disk', 100);
            $table->string('path', 2048);
            $table->string('original_name', 255);
            $table->text('alt_text')->nullable();
            $table->string('status', 16)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('failure_reason')->nullable();
            $table->foreignId('central_media_file_id')->nullable()->constrained('central_media_files')->nullOnDelete();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('expires_at');
            $table->timestampsTz();
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('central_media_upload_attempts');
    }
};
