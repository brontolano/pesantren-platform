<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_institution_leads')) {
            return;
        }

        Schema::table('platform_institution_leads', function (Blueprint $table): void {
            if (Schema::hasColumn('platform_institution_leads', 'whatsapp')) {
                $table->string('whatsapp', 30)->nullable()->change();
            }
            if (Schema::hasColumn('platform_institution_leads', 'location')) {
                $table->string('location')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('platform_institution_leads')) {
            return;
        }

        DB::table('platform_institution_leads')->whereNull('whatsapp')->update(['whatsapp' => '']);
        DB::table('platform_institution_leads')->whereNull('location')->update(['location' => '']);

        Schema::table('platform_institution_leads', function (Blueprint $table): void {
            if (Schema::hasColumn('platform_institution_leads', 'whatsapp')) {
                $table->string('whatsapp', 30)->nullable(false)->change();
            }
            if (Schema::hasColumn('platform_institution_leads', 'location')) {
                $table->string('location')->nullable(false)->change();
            }
        });
    }
};
