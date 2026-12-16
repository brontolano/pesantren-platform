<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Modules\AI\Database\Seeders\PlatformKnowledgeSeeder;

return new class extends Migration
{
    public function up(): void
    {
        $connection = (string) config('tenancy.database.central_connection', config('database.default'));
        $schema = Schema::connection($connection);

        if (! $schema->hasTable('platform_knowledge_sources') || ! $schema->hasTable('platform_knowledge_audits')) {
            return;
        }

        app(PlatformKnowledgeSeeder::class)->run();
    }

    public function down(): void
    {
        // Do not restore public-demo claims when rolling back application code.
    }
};
