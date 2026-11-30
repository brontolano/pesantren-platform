<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class QueueInfrastructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_queue_is_after_commit_and_tracks_failed_jobs(): void
    {
        $this->assertSame('database', config('queue.connections.database.driver'));
        $this->assertSame('central', config('queue.connections.database.connection'));
        $this->assertTrue(config('queue.connections.database.after_commit'));
        $this->assertSame('database-uuids', config('queue.failed.driver'));
        $this->assertSame('central', config('queue.failed.database'));
    }

    public function test_central_queue_tables_are_created_and_file_cache_is_available(): void
    {
        foreach (['jobs', 'job_batches', 'failed_jobs'] as $table) {
            $this->assertTrue(Schema::connection('central')->hasTable($table), "Missing central queue table: {$table}");
        }

        $this->assertSame('file', config('cache.stores.file.driver'));
        $this->assertSame(storage_path('framework/cache/data'), config('cache.stores.file.path'));
    }
}
