<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Services\PlatformTenantAiProviderHealthService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Modules\AI\Models\AiTenantProviderConfig;
use Modules\AI\Models\AiTenantSetting;
use Modules\AI\Services\Gateway\AiGenerateRequest;
use Modules\AI\Services\Gateway\AiGateway;
use Modules\AI\Services\Gateway\AiRuntimeProfile;
use Modules\AI\Services\Gateway\AiRuntimeResolver;
use Modules\AI\Services\Settings\AiSettingProvisioner;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

/** CHAT-01: runtime AI pusat dan mandiri tenant tidak boleh tercampur. */
class AiRuntimeSeparationTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePpdbTestingSchemaReady([
            'ai_tenant_setting',
            'ai_approval',
            'ai_tenant_provider_config',
            'ai_model_config',
            'ai_audit_log',
            'ai_credit_ledger',
            'ai_tenant_budget',
        ]);
        $this->truncatePpdbTables(['domains', 'tenants', 'ai_tenant_provider_config']);
        DB::table('module_registry')->delete();
        Cache::flush();
        config()->set('ai.gateway.tenant_provider.allowed_hosts', ['*.example.test']);
        config()->set('ai.gateway.tenant_provider.allow_http', false);
    }

    protected function tearDown(): void
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        parent::tearDown();
    }

    public function test_di_luar_tenant_runtime_selalu_ai_pusat(): void
    {
        $profile = app(AiRuntimeResolver::class)->resolve();

        $this->assertSame(AiRuntimeProfile::CENTRAL, $profile->scope);
        $this->assertSame('central', $profile->status());
    }

    public function test_tenant_bawaan_memakai_ai_pusat_dan_tidak_membaca_config_tenant_lain(): void
    {
        $tenantA = $this->siapkanTenant('runtime-a');
        AiTenantProviderConfig::create([
            'tenant_id' => $tenantA->id,
            'provider' => 'compatible',
            'endpoint' => 'https://ai-a.example.test/v1',
            'api_key' => 'secret-a',
            'models' => ['ekonomis' => 'model-a'],
        ]);

        tenancy()->end();
        $tenantB = $this->siapkanTenant('runtime-b');
        $profile = app(AiRuntimeResolver::class)->resolve();

        $this->assertSame($tenantB->id, $profile->tenantId);
        $this->assertSame(AiRuntimeProfile::TENANT_CENTRAL, $profile->scope);
        $this->assertSame('using_central', $profile->status());
        $this->assertDatabaseMissing('ai_tenant_provider_config', [
            'tenant_id' => $tenantB->id,
        ], 'pgsql');

        tenancy()->end();
        tenancy()->initialize($tenantA);
        $this->assertSame('secret-a', AiTenantProviderConfig::query()->where('tenant_id', $tenantA->id)->value('api_key'));
    }

    public function test_mode_mandiri_tanpa_endpoint_fail_closed(): void
    {
        $tenant = $this->siapkanTenant('runtime-missing');
        $this->ubahSumberAi('mandiri');

        $profile = app(AiRuntimeResolver::class)->resolve();

        $this->assertSame(AiRuntimeProfile::TENANT_INDEPENDENT, $profile->scope);
        $this->assertFalse($profile->ready);
        $this->assertSame('not_configured', $profile->status());

        Http::fake();
        $result = app(AiGateway::class)->generate(new AiGenerateRequest(
            prompt: 'Tes mode mandiri',
            agent: 'uji',
            tier: 'ekonomis',
            channel: 'internal',
        ));

        $this->assertTrue($result->degraded);
        $this->assertTrue($result->recommendCentral);
        $this->assertSame(AiRuntimeProfile::TENANT_INDEPENDENT, $result->runtimeScope);
        Http::assertNothingSent();
    }

    public function test_provider_mandiri_gagal_tidak_fallback_ke_ollama_dan_masuk_gateway(): void
    {
        $tenant = $this->siapkanTenant('runtime-fail');
        $this->ubahSumberAi('mandiri');
        $config = AiTenantProviderConfig::create([
            'tenant_id' => $tenant->id,
            'provider' => 'compatible',
            'endpoint' => 'https://ai-fail.example.test/v1',
            'api_key' => 'tenant-secret',
            'models' => ['ekonomis' => 'tenant-model'],
        ]);
        $profile = app(\Modules\AI\Services\Gateway\AiRuntimeResolver::class)->resolve();
        $this->assertTrue($profile->ready);
        $this->assertSame('compatible', $profile->provider);

        $raw = DB::connection('pgsql')->table('ai_tenant_provider_config')->where('tenant_id', $tenant->id)->value('api_key');
        $this->assertNotSame('tenant-secret', $raw, 'API key harus tersimpan terenkripsi.');
        $this->assertSame('tenant-secret', $config->fresh()->api_key);

        config()->set('ai.gateway.retry_connection_max', 0);
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'ai-fail.example.test')) {
                return Http::response(['error' => 'provider down'], 503);
            }

            throw new \RuntimeException('Provider pusat tidak boleh dipanggil.');
        });

        $result = app(AiGateway::class)->generate(new AiGenerateRequest(
            prompt: 'Tes fallback tenant',
            agent: 'uji',
            tier: 'ekonomis',
            channel: 'internal',
        ));

        $this->assertTrue($result->degraded);
        $this->assertTrue($result->recommendCentral);
        $this->assertSame(AiRuntimeProfile::TENANT_INDEPENDENT, $result->runtimeScope);
        $this->assertCount(1, Http::recorded(), $result->text);
        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'ai-fail.example.test'));
    }

    public function test_circuit_breaker_provider_mandiri_terisolasi_per_tenant(): void
    {
        config()->set('ai.gateway.circuit_breaker.failure_threshold', 1);
        config()->set('ai.gateway.retry_connection_max', 0);

        $tenantA = $this->siapkanTenant('runtime-cb-a');
        $this->ubahSumberAi('mandiri');
        AiTenantProviderConfig::create([
            'tenant_id' => $tenantA->id,
            'provider' => 'compatible',
            'endpoint' => 'https://ai-cb-a.example.test/v1',
            'models' => ['ekonomis' => 'tenant-model-a'],
        ]);

        Http::fake(function ($request) {
            if (str_contains($request->url(), 'ai-cb-a.example.test')) {
                return Http::response(['error' => 'provider down'], 503);
            }

            if (str_contains($request->url(), 'ai-cb-b.example.test')) {
                return Http::response([
                    'choices' => [['message' => ['content' => 'Jawaban tenant B']]],
                    'usage' => ['prompt_tokens' => 2, 'completion_tokens' => 3],
                ], 200);
            }

            throw new \RuntimeException('Provider lain tidak boleh dipanggil.');
        });

        $gagal = app(AiGateway::class)->generate(new AiGenerateRequest(
            prompt: 'Uji tenant A',
            agent: 'uji',
            tier: 'ekonomis',
            channel: 'internal',
        ));

        $this->assertTrue($gagal->degraded);
        $this->assertSame('open', app(AiGateway::class)->circuitStates()['compatible']);

        tenancy()->end();
        $tenantB = $this->siapkanTenant('runtime-cb-b');
        $this->ubahSumberAi('mandiri');
        AiTenantProviderConfig::create([
            'tenant_id' => $tenantB->id,
            'provider' => 'compatible',
            'endpoint' => 'https://ai-cb-b.example.test/v1',
            'models' => ['ekonomis' => 'tenant-model-b'],
        ]);

        $berhasil = app(AiGateway::class)->generate(new AiGenerateRequest(
            prompt: 'Uji tenant B',
            agent: 'uji',
            tier: 'ekonomis',
            channel: 'internal',
        ));

        $this->assertFalse($berhasil->degraded);
        $this->assertSame('compatible', $berhasil->provider);
        $this->assertSame('closed', app(AiGateway::class)->circuitStates()['compatible']);
        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'ai-cb-b.example.test'));
    }

    public function test_health_mode_mandiri_hanya_memeriksa_provider_tenant(): void
    {
        $tenant = $this->siapkanTenant('runtime-health');
        $this->ubahSumberAi('mandiri');
        AiTenantProviderConfig::create([
            'tenant_id' => $tenant->id,
            'provider' => 'compatible',
            'endpoint' => 'https://ai-health.example.test/v1',
            'models' => ['ekonomis' => 'tenant-model'],
        ]);

        Http::fake(function ($request) {
            if (str_contains($request->url(), 'ai-health.example.test')) {
                return Http::response(['data' => [['id' => 'tenant-model']]], 200);
            }

            throw new \RuntimeException('Health provider pusat tidak boleh dipanggil.');
        });

        $health = app(AiGateway::class)->providerHealth();

        $this->assertTrue($health['compatible']['ok']);
        $this->assertSame(['tenant-model'], $health['compatible']['models']);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'ai-health.example.test'));
    }

    public function test_endpoint_tidak_diizinkan_fail_closed_tanpa_request(): void
    {
        $tenant = $this->siapkanTenant('runtime-blocked');
        $this->ubahSumberAi('mandiri');
        AiTenantProviderConfig::create([
            'tenant_id' => $tenant->id,
            'provider' => 'compatible',
            'endpoint' => 'https://127.0.0.1:11434/v1',
            'models' => ['ekonomis' => 'tenant-model'],
        ]);

        $profile = app(AiRuntimeResolver::class)->resolve();
        $this->assertFalse($profile->ready);

        Http::fake();
        $result = app(AiGateway::class)->generate(new AiGenerateRequest(
            prompt: 'Endpoint harus diblokir',
            agent: 'uji',
            tier: 'ekonomis',
            channel: 'internal',
        ));

        $this->assertTrue($result->degraded);
        $this->assertTrue($result->recommendCentral);
        Http::assertNothingSent();
    }

    public function test_probe_provider_tenant_menyimpan_health_di_registry_tanpa_inferensi(): void
    {
        $tenant = $this->createProvisionedTenant(
            'runtime-health-record',
            'Pesantren runtime health record',
            'runtime-health-record.localhost',
        );

        try {
            tenancy()->initialize($tenant);
            $this->ubahSumberAi('mandiri');
            $config = AiTenantProviderConfig::create([
                'tenant_id' => $tenant->id,
                'provider' => 'compatible',
                'endpoint' => 'https://ai-health-record.example.test/v1',
                'models' => ['ekonomis' => 'tenant-model'],
            ]);

            tenancy()->end();
            Http::fake(fn ($request) => str_ends_with($request->url(), '/models')
                ? Http::response(['data' => [['id' => 'tenant-model']]], 200)
                : Http::response([], 404));

            $reading = app(PlatformTenantAiProviderHealthService::class)->check($config->fresh());

            $this->assertSame('ok', $reading['status']);
            $this->assertSame(['tenant-model'], $reading['models']);
            $this->assertNotNull($config->fresh()->last_health_at);
            $this->assertSame('ok', data_get($config->fresh()->last_health, 'status'));
            $this->assertSame('tenant_independent', data_get($config->fresh()->last_health, 'scope'));
            Http::assertSentCount(1);
            Http::assertSent(fn ($request): bool => str_contains($request->url(), 'ai-health-record.example.test'));
        } finally {
            $this->cleanupProvisionedTenantDatabase($tenant->id);
        }
    }

    private function siapkanTenant(string $prefix): Tenant
    {
        $tenant = $this->createRuntimeTenant($prefix, 'Pesantren '.$prefix);
        tenancy()->initialize($tenant);
        $this->seedTenantRow($tenant);
        app(AiSettingProvisioner::class)->provision((string) $tenant->id);

        return $tenant;
    }

    private function ubahSumberAi(string $sumber): void
    {
        $setting = AiTenantSetting::query()->where('status', AiTenantSetting::STATUS_AKTIF)->firstOrFail();
        $payload = (array) $setting->payload;
        $payload['sumber_ai'] = $sumber;
        $setting->update(['payload' => $payload]);
    }
}
