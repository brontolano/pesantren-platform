<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_usage_event')) {
            return;
        }

        $connection = Schema::getConnection();

        // Provisioning can be retried after DDL succeeded but before the
        // migration ledger was written. PostgreSQL's IF NOT EXISTS keeps that
        // retry safe and also repairs the missing index independently.
        if ($connection->getDriverName() === 'pgsql') {
            $connection->statement('ALTER TABLE "ai_usage_event" ADD COLUMN IF NOT EXISTS "runtime_scope" varchar(32) NULL');
            $connection->statement('CREATE INDEX IF NOT EXISTS "ai_usage_event_runtime_scope_index" ON "ai_usage_event" ("runtime_scope")');

            return;
        }

        if (Schema::hasColumn('ai_usage_event', 'runtime_scope')) {
            return;
        }

        Schema::table('ai_usage_event', function (Blueprint $table): void {
            // Historical rows remain honest: events written before runtime
            // classification existed must not be guessed as central.
            $table->string('runtime_scope', 32)->nullable()->after('degraded');
            $table->index('runtime_scope');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ai_usage_event')) {
            return;
        }

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::connection(Schema::getConnection()->getName())
                ->statement('DROP INDEX IF EXISTS "ai_usage_event_runtime_scope_index"');
            DB::connection(Schema::getConnection()->getName())
                ->statement('ALTER TABLE "ai_usage_event" DROP COLUMN IF EXISTS "runtime_scope"');

            return;
        }

        if (Schema::hasColumn('ai_usage_event', 'runtime_scope')) {
            Schema::table('ai_usage_event', function (Blueprint $table): void {
                $table->dropIndex(['runtime_scope']);
                $table->dropColumn('runtime_scope');
            });
        }
    }
};
