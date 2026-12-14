<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_metric_samples', function (Blueprint $table): void {
            $table->id();
            $table->string('metric_key', 64);
            $table->decimal('value', 20, 6);
            $table->string('unit', 32);
            $table->string('source', 100);
            $table->timestamp('measured_at')->index();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['metric_key', 'measured_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_metric_samples');
    }
};
