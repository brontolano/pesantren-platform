<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->create('donation_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('automatic_requests_enabled')->default(false);
            $table->unsignedTinyInteger('cadence_months')->default(1);
            $table->text('message')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('platform_operators')->nullOnDelete();
            $table->timestampsTz();
        });

        Schema::connection('central')->create('donation_bank_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('bank_name', 100);
            $table->string('account_name', 150);
            $table->string('account_number', 64);
            $table->string('logo_path')->nullable();
            $table->text('instructions')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('platform_operators')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('platform_operators')->nullOnDelete();
            $table->timestampsTz();
        });

        Schema::connection('central')->create('donation_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->string('request_code', 32)->unique();
            $table->string('source', 24)->default('manual')->index();
            $table->unsignedBigInteger('suggested_amount')->nullable();
            $table->unsignedBigInteger('reported_amount')->nullable();
            $table->timestampTz('reported_at')->nullable();
            $table->unsignedBigInteger('confirmed_amount')->nullable();
            $table->timestampTz('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('platform_operators')->nullOnDelete();
            $table->string('status', 24)->default('pending')->index();
            $table->text('message')->nullable();
            $table->string('period_key', 7)->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('platform_operators')->nullOnDelete();
            $table->timestampsTz();
            $table->unique(['organization_id', 'period_key']);
            $table->index(['organization_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('donation_requests');
        Schema::connection('central')->dropIfExists('donation_bank_accounts');
        Schema::connection('central')->dropIfExists('donation_settings');
    }
};
