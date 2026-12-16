<?php

namespace Tests\Feature;

use App\Models\PlatformMetricSample;
use App\Models\PlatformBroadcast;
use App\Models\PlatformBroadcastDelivery;
use App\Services\PlatformMetricSampleStore;
use App\Services\PlatformMetricsAdapter;
use App\Services\PlatformOperationsSnapshot;
use App\Services\PlatformOnlineAccountsCollector;
use App\Services\PlatformAiProviderHealthCollector;
use App\Services\PlatformTenantTelemetryCollector;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Modules\AI\Models\AiTenantProviderConfig;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformMetricsTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensurePpdbTestingSchemaReady(['platform_metric_samples', 'sessions', 'tenants', 'domains', 'ai_tenant_provider_config', 'platform_announcements', 'platform_broadcasts', 'platform_broadcast_deliveries']);
        $this->truncatePpdbTables(['platform_metric_samples', 'sessions', 'ai_tenant_provider_config', 'platform_broadcast_deliveries', 'platform_broadcasts', 'platform_announcements', 'domains', 'tenants']);
    }

    public function test_adapter_tidak_mengarang_data_saat_telemetry_dimatikan(): void
    {
        Config::set('platform.metrics.source', 'disabled');

        $readings = app(PlatformMetricsAdapter::class)->capture();

        $this->assertSame('unknown', $readings['cpu']['status']);
        $this->assertNull($readings['cpu']['value']);
        $this->assertSame('unknown', $readings['ram']['status']);
        $this->assertSame('unknown', $readings['storage_total']['status']);
    }

    public function test_snapshot_mengukur_tiga_queue_secara_terpisah(): void
    {
        Config::set([
            'queue.default' => 'redis',
            'queue.connections.redis.driver' => 'redis',
            'queue.connections.redis-ai.driver' => 'redis',
        ]);

        $redisQueue = \Mockery::mock();
        $redisQueue->shouldReceive('size')->once()->with('default')->andReturn(2);
        $redisQueue->shouldReceive('size')->once()->with('broadcast')->andReturn(3);

        $aiQueue = \Mockery::mock();
        $aiQueue->shouldReceive('size')->once()->with('ai')->andReturn(4);

        Queue::shouldReceive('connection')->twice()->with('redis')->andReturn($redisQueue);
        Queue::shouldReceive('connection')->once()->with('redis-ai')->andReturn($aiQueue);

        $method = (new \ReflectionClass(PlatformOperationsSnapshot::class))->getMethod('getQueueHealth');
        $method->setAccessible(true);
        $health = $method->invoke(app(PlatformOperationsSnapshot::class));

        $this->assertSame(9, $health['pending']);
        $this->assertSame(2, $health['queues']['default']['pending']);
        $this->assertSame(3, $health['queues']['broadcast']['pending']);
        $this->assertSame(4, $health['queues']['ai']['pending']);
        $this->assertSame('probe antrean default, broadcast, dan AI', $health['source']);
    }

    public function test_snapshot_menandai_delivery_notifikasi_gagal_dengan_sumber_waktu_dan_tindakan(): void
    {
        $broadcast = PlatformBroadcast::query()->create([
            'target_scope' => PlatformBroadcast::TARGET_ALL,
            'title' => 'Broadcast operasional',
            'body' => 'Isi broadcast operasional.',
            'category' => 'teknis',
            'priority' => 'penting',
            'channels' => ['inbox'],
            'status' => PlatformBroadcast::STATUS_PUBLISHED,
        ]);
        PlatformBroadcastDelivery::query()->create([
            'platform_broadcast_id' => $broadcast->id,
            'event_key' => 'published',
            'channel' => 'inbox',
            'recipient_key' => 'tenant:monitoring',
            'status' => PlatformBroadcastDelivery::STATUS_FAILED,
        ]);

        $snapshot = app(PlatformOperationsSnapshot::class)->capture();
        $check = collect($snapshot['checks'])->firstWhere('label', 'Delivery notifikasi');

        $this->assertSame('warning', $check['status']);
        $this->assertStringContainsString('1 delivery gagal', $check['detail']);
        $this->assertSame('platform_broadcast_deliveries', $check['source']);
        $this->assertNotNull($check['measured_at']);
        $this->assertSame('/platform/platform-broadcasts?status=published', $check['action_url']);
    }

    public function test_adapter_mengubah_delta_netio_docker_menjadi_rate_bandwidth(): void
    {
        $previousAt = Carbon::create(2026, 12, 11, 12, 0, 0, 'UTC');
        PlatformMetricSample::query()->create([
            'metric_key' => PlatformMetricsAdapter::BANDWIDTH,
            'value' => 0,
            'unit' => 'MB/s',
            'source' => 'docker stats baseline',
            'measured_at' => $previousAt,
            'metadata' => [
                'rx_bytes' => 1000000,
                'tx_bytes' => 2000000,
            ],
        ]);

        $method = (new \ReflectionClass(PlatformMetricsAdapter::class))->getMethod('dockerBandwidth');
        $method->setAccessible(true);
        $reading = $method->invoke(
            app(PlatformMetricsAdapter::class),
            ['NetIO' => '3MB / 4MB'],
            $previousAt->copy()->addMinute(),
        );

        $this->assertSame('ok', $reading['status']);
        $this->assertEqualsWithDelta(0.064, $reading['value'], 0.001);
        $this->assertSame('MB/s', $reading['unit']);
        $this->assertSame('delta_docker_netio_rx_plus_tx_over_sample_interval', $reading['metadata']['definition']);
    }

    public function test_sample_store_menandai_data_baru_dan_stale(): void
    {
        PlatformMetricSample::query()->create([
            'metric_key' => 'cpu',
            'value' => 12.5,
            'unit' => '%',
            'source' => 'test',
            'measured_at' => now()->subSeconds(30),
            'metadata' => ['detail' => 'CPU uji'],
        ]);
        PlatformMetricSample::query()->create([
            'metric_key' => 'ram',
            'value' => 512,
            'unit' => 'MB',
            'source' => 'test',
            'measured_at' => now()->subMinutes(10),
            'metadata' => ['detail' => 'RAM uji'],
        ]);

        $readings = app(PlatformMetricSampleStore::class)->latest(['cpu', 'ram', 'storage_total']);

        $this->assertSame('ok', $readings['cpu']['status']);
        $this->assertSame(12.5, $readings['cpu']['value']);
        $this->assertSame('CPU uji', $readings['cpu']['detail']);
        $this->assertSame('stale', $readings['ram']['status']);
        $this->assertTrue($readings['ram']['stale']);
        $this->assertNull($readings['storage_total']);
    }

    public function test_store_menyimpan_hanya_sample_yang_memiliki_nilai(): void
    {
        $count = app(PlatformMetricSampleStore::class)->record([
            'cpu' => [
                'value' => 8.2,
                'unit' => '%',
                'source' => 'test',
                'detail' => 'CPU uji',
                'measured_at' => Carbon::now(),
            ],
            'ram' => [
                'value' => null,
                'unit' => 'MB',
                'source' => 'test',
                'detail' => 'Tidak tersedia',
            ],
        ]);

        $this->assertSame(1, $count);
        $this->assertSame(1, PlatformMetricSample::query()->count());
        $this->assertSame('cpu', PlatformMetricSample::query()->value('metric_key'));
    }

    public function test_sample_store_menyediakan_histori_berdasarkan_rentang_dan_tidak_mengisi_titik_kosong(): void
    {
        PlatformMetricSample::query()->create([
            'metric_key' => 'site_visits_central',
            'value' => 12,
            'unit' => 'kunjungan',
            'source' => 'test',
            'measured_at' => now()->subHours(2),
        ]);
        PlatformMetricSample::query()->create([
            'metric_key' => 'site_visits_central',
            'value' => 99,
            'unit' => 'kunjungan',
            'source' => 'test',
            'measured_at' => now()->subDays(31),
        ]);

        $history = app(PlatformMetricSampleStore::class)->history(['site_visits_central', 'bandwidth'], '7d');

        $this->assertSame('ok', $history['site_visits_central']['status']);
        $this->assertCount(1, $history['site_visits_central']['points']);
        $this->assertSame(12.0, $history['site_visits_central']['points'][0]['value']);
        $this->assertSame('unknown', $history['bandwidth']['status']);
        $this->assertSame([], $history['bandwidth']['points']);
    }

    public function test_command_prune_menjaga_retensi_histori_minimal_31_hari(): void
    {
        PlatformMetricSample::query()->create([
            'metric_key' => 'cpu',
            'value' => 10,
            'unit' => '%',
            'source' => 'test',
            'measured_at' => now()->subDays(32),
        ]);
        PlatformMetricSample::query()->create([
            'metric_key' => 'cpu',
            'value' => 20,
            'unit' => '%',
            'source' => 'test',
            'measured_at' => now()->subDays(30),
        ]);

        $this->artisan('platform:metrics-prune', ['--days' => 31])->assertSuccessful();

        $this->assertSame(1, PlatformMetricSample::query()->count());
        $this->assertSame(20.0, (float) PlatformMetricSample::query()->value('value'));
    }

    public function test_collector_menghitung_akun_pusat_unik_dalam_lima_menit(): void
    {
        Config::set('session.driver', 'database');
        $now = Carbon::create(2026, 12, 11, 12, 0, 0, 'UTC');

        DB::table('sessions')->insert([
            [
                'id' => 'online-a-1',
                'user_id' => 10,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'test',
                'payload' => 'x',
                'last_activity' => $now->timestamp - 60,
            ],
            [
                'id' => 'online-a-2',
                'user_id' => 10,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'test',
                'payload' => 'x',
                'last_activity' => $now->timestamp - 120,
            ],
            [
                'id' => 'online-b',
                'user_id' => 11,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'test',
                'payload' => 'x',
                'last_activity' => $now->timestamp - 301,
            ],
        ]);

        $reading = app(PlatformOnlineAccountsCollector::class)->capture($now);

        $this->assertContains($reading['status'], ['ok', 'warning']);
        $this->assertGreaterThanOrEqual(1, $reading['value']);
        $this->assertSame(1, $reading['metadata']['central_count']);
        $this->assertArrayHasKey('tenant_scan_complete', $reading['metadata']);
    }

    public function test_collector_akun_online_menangani_tenant_tanpa_database(): void
    {
        Config::set('session.driver', 'database');
        $now = Carbon::create(2026, 12, 11, 12, 0, 0, 'UTC');

        DB::table('sessions')->insert([
            'id' => 'online-central-only',
            'user_id' => 10,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'x',
            'last_activity' => $now->timestamp - 60,
        ]);
        $this->createTestTenant('tenant-online-missing-db', 'Pesantren Online Tanpa DB');

        $reading = app(PlatformOnlineAccountsCollector::class)->capture($now);

        $this->assertSame('warning', $reading['status']);
        $this->assertSame(1, $reading['value']);
        $this->assertSame(1, $reading['metadata']['tenant_unavailable']);
        $this->assertSame(0, $reading['metadata']['tenant_scanned']);
        $this->assertFalse(tenancy()->initialized, 'Collector wajib tetap berada pada konteks pusat.');
    }

    public function test_collector_tenant_menyimpan_rincian_dan_mengakhiri_konteks(): void
    {
        $tenant = $this->createTestTenant('tenant-telemetry-uji', 'Pesantren Telemetry Uji');

        $readings = app(PlatformTenantTelemetryCollector::class)->capture();

        $this->assertArrayHasKey('storage_per_tenant', $readings);
        $this->assertArrayHasKey('tokens_per_tenant', $readings);
        $this->assertSame(1, $readings['storage_per_tenant']['metadata']['scanned_count']);
        $this->assertSame($tenant->id, $readings['storage_per_tenant']['metadata']['tenants'][0]['tenant_id']);
        $this->assertSame($tenant->name, $readings['tokens_per_tenant']['metadata']['tenants'][0]['tenant_name']);
        $this->assertArrayHasKey('central_tokens', $readings['tokens_per_tenant']['metadata']);
        $this->assertArrayHasKey('independent_tokens', $readings['tokens_per_tenant']['metadata']);
        $this->assertArrayHasKey('ai_source', $readings['tokens_per_tenant']['metadata']['tenants'][0]);
        $this->assertFalse(tenancy()->initialized, 'Collector wajib mengakhiri konteks tenant setelah scan.');
    }

    public function test_collector_memisahkan_token_berdasarkan_runtime_scope_event(): void
    {
        $tenant = $this->createProvisionedTenant(
            'tenant-telemetry-scope',
            'Pesantren Telemetry Scope',
            'tenant-telemetry-scope.localhost',
        );

        try {
            $tenant->run(function (): void {
                DB::table('ai_usage_event')->insert([
                    [
                        'id' => (string) Str::ulid(),
                        'agent_key' => 'platform_chat',
                        'channel' => 'web',
                        'provider' => 'central',
                        'model' => 'central-model',
                        'tier' => 'standar',
                        'token_masuk' => 10,
                        'token_keluar' => 20,
                        'kredit' => 0,
                        'degraded' => false,
                        'runtime_scope' => 'tenant_central',
                        'idempotency_key' => 'telemetry-scope-central',
                        'created_at' => now(),
                    ],
                    [
                        'id' => (string) Str::ulid(),
                        'agent_key' => 'platform_chat',
                        'channel' => 'web',
                        'provider' => 'compatible',
                        'model' => 'tenant-model',
                        'tier' => 'standar',
                        'token_masuk' => 30,
                        'token_keluar' => 40,
                        'kredit' => 0,
                        'degraded' => false,
                        'runtime_scope' => 'tenant_independent',
                        'idempotency_key' => 'telemetry-scope-independent',
                        'created_at' => now(),
                    ],
                    [
                        'id' => (string) Str::ulid(),
                        'agent_key' => 'legacy',
                        'channel' => 'internal',
                        'provider' => 'legacy',
                        'model' => 'legacy-model',
                        'tier' => 'standar',
                        'token_masuk' => 5,
                        'token_keluar' => 5,
                        'kredit' => 0,
                        'degraded' => false,
                        'runtime_scope' => null,
                        'idempotency_key' => 'telemetry-scope-legacy',
                        'created_at' => now(),
                    ],
                ]);
            });

            $reading = app(PlatformTenantTelemetryCollector::class)->capture()['tokens_per_tenant'];
            $row = $reading['metadata']['tenants'][0];

            $this->assertSame(110, $row['total_tokens']);
            $this->assertSame(30, $row['central_tokens']);
            $this->assertSame(70, $row['independent_tokens']);
            $this->assertSame(10, $row['unclassified_tokens']);
            $this->assertSame('campuran', $row['ai_source']);
            $this->assertStringContainsString('dihitung dari sumber runtime setiap event', $reading['detail']);
        } finally {
            $this->cleanupProvisionedTenantDatabase($tenant->id);
        }
    }

    public function test_collector_tenant_dapat_dinonaktifkan_tanpa_mengarang_nilai(): void
    {
        Config::set('platform.metrics.tenant_telemetry_enabled', false);

        $readings = app(PlatformTenantTelemetryCollector::class)->capture();

        $this->assertSame('unknown', $readings['storage_per_tenant']['status']);
        $this->assertNull($readings['storage_per_tenant']['value']);
        $this->assertSame('unknown', $readings['tokens_per_tenant']['status']);
        $this->assertNull($readings['tokens_per_tenant']['value']);
    }

    public function test_probe_provider_ai_tidak_mengarang_status_saat_dinonaktifkan(): void
    {
        Config::set('platform.metrics.ai_provider_probe_enabled', false);

        $reading = app(PlatformAiProviderHealthCollector::class)->capture();

        $this->assertSame('unknown', $reading['status']);
        $this->assertNull($reading['value']);
        $this->assertStringContainsString('dinonaktifkan', $reading['detail']);
    }

    public function test_snapshot_health_menyertakan_status_probe_provider_mandiri_terakhir(): void
    {
        $tenant = $this->createTestTenant('tenant-ai-health', 'Pesantren AI Health');
        AiTenantProviderConfig::query()->create([
            'tenant_id' => $tenant->id,
            'provider' => 'compatible',
            'endpoint' => 'https://ai.example.test/v1',
            'models' => ['ekonomis' => 'tenant-model'],
            'last_health_at' => now()->subMinute(),
            'last_health' => [
                'status' => 'ok',
                'detail' => 'Terhubung, 1 model tersedia',
                'models' => ['tenant-model'],
                'scope' => 'tenant_independent',
                'latency_ms' => 42,
            ],
        ]);

        Config::set('platform.metrics.ai_provider_probe_enabled', false);
        $reading = app(PlatformAiProviderHealthCollector::class)->capture();

        $this->assertSame('unknown', $reading['status']);
        $this->assertArrayHasKey('tenant_providers', $reading['metadata']);
        $this->assertSame('ok', $reading['metadata']['tenant_providers'][0]['status']);
        $this->assertSame('Pesantren AI Health', $reading['metadata']['tenant_providers'][0]['tenant_name']);
    }

    public function test_snapshot_health_menandai_probe_provider_mandiri_stale_setelah_ambang(): void
    {
        $tenant = $this->createTestTenant('tenant-ai-health-stale', 'Pesantren AI Health Stale');
        AiTenantProviderConfig::query()->create([
            'tenant_id' => $tenant->id,
            'provider' => 'compatible',
            'endpoint' => 'https://ai-stale.example.test/v1',
            'models' => ['ekonomis' => 'tenant-model'],
            'last_health_at' => now()->subSeconds(181),
            'last_health' => [
                'status' => 'ok',
                'detail' => 'Terhubung pada pemeriksaan sebelumnya',
                'models' => ['tenant-model'],
                'scope' => 'tenant_independent',
                'latency_ms' => 42,
            ],
        ]);

        Config::set('platform.metrics.ai_provider_probe_enabled', false);
        Config::set('platform.metrics.stale_after_seconds', 180);
        $reading = app(PlatformAiProviderHealthCollector::class)->capture();

        $this->assertSame('stale', $reading['metadata']['tenant_providers'][0]['status']);
        $this->assertSame('Pesantren AI Health Stale', $reading['metadata']['tenant_providers'][0]['tenant_name']);
    }
}
