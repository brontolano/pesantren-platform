<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Knowledge audit wajib append-only agar jejak approval tidak dapat diubah. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_knowledge_audits')) {
            return;
        }

        if (DB::connection($this->getConnection())->getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION platform_knowledge_audit_append_only() RETURNS trigger AS $$
                BEGIN
                    RAISE EXCEPTION 'platform_knowledge_audits bersifat append-only: % tidak diizinkan.', TG_OP;
                END;
                $$ LANGUAGE plpgsql;

                DROP TRIGGER IF EXISTS trg_platform_knowledge_audit_append_only ON platform_knowledge_audits;
                CREATE TRIGGER trg_platform_knowledge_audit_append_only
                    BEFORE UPDATE OR DELETE ON platform_knowledge_audits
                    FOR EACH ROW EXECUTE FUNCTION platform_knowledge_audit_append_only();
            SQL);
        }
    }

    public function down(): void
    {
        if (DB::connection($this->getConnection())->getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_platform_knowledge_audit_append_only ON platform_knowledge_audits');
            DB::unprepared('DROP FUNCTION IF EXISTS platform_knowledge_audit_append_only()');
        }
    }
};
