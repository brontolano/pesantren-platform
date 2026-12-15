<?php

use Illuminate\Database\Migrations\Migration;
use Modules\AI\Database\Seeders\PlatformKnowledgeSeeder;

return new class extends Migration
{
    /**
     * Production deploys run migrations but intentionally do not run the
     * complete DatabaseSeeder. Install the idempotent system knowledge here
     * so a fresh central database can serve the public chat safely.
     */
    public function up(): void
    {
        (new PlatformKnowledgeSeeder)->run();
    }

    /**
     * Do not remove an approved knowledge source during rollback. Operators
     * may already have created revisions or audit history from this source.
     */
    public function down(): void
    {
        // Intentionally left blank.
    }
};
