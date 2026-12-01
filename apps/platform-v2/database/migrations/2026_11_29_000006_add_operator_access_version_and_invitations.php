<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->table('platform_operators', function (Blueprint $table): void {
            $table->unsignedInteger('access_version')->default(1);
        });

        Schema::connection('central')->create('platform_operator_invitations', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('email')->index();
            $table->string('role', 32);
            $table->string('token_hash', 64)->unique();
            $table->foreignId('invited_by')->nullable()->constrained('platform_operators')->nullOnDelete();
            $table->timestampTz('expires_at')->index();
            $table->timestampTz('accepted_at')->nullable();
            $table->timestampsTz();
            $table->index(['email', 'accepted_at', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('platform_operator_invitations');
        Schema::connection('central')->table('platform_operators', function (Blueprint $table): void {
            $table->dropColumn('access_version');
        });
    }
};
