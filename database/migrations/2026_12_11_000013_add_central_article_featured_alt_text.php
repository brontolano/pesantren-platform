<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('central_articles', function (Blueprint $table): void {
            if (! Schema::hasColumn('central_articles', 'featured_alt_text')) {
                $table->string('featured_alt_text', 500)->nullable();
            }

            if (! Schema::hasColumn('central_articles', 'draft_featured_alt_text')) {
                $table->string('draft_featured_alt_text', 500)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('central_articles', function (Blueprint $table): void {
            $columns = [];

            if (Schema::hasColumn('central_articles', 'featured_alt_text')) {
                $columns[] = 'featured_alt_text';
            }

            if (Schema::hasColumn('central_articles', 'draft_featured_alt_text')) {
                $columns[] = 'draft_featured_alt_text';
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
