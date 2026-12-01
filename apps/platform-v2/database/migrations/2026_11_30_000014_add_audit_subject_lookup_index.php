<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->table('audit_events', function (Blueprint $table): void {
            $table->index(['subject_type', 'subject_id'], 'audit_events_subject_lookup_index');
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('audit_events', function (Blueprint $table): void {
            $table->dropIndex('audit_events_subject_lookup_index');
        });
    }
};
