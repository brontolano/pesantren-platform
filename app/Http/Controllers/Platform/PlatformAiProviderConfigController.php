<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PlatformNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\AI\Models\AiTenantProviderConfig;
use Modules\AI\Services\Gateway\AiProviderEndpointPolicy;
use App\Services\PlatformTenantAiProviderHealthService;

final class PlatformAiProviderConfigController extends Controller
{
    public function view(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $this->guard($request);
        $page = base_path('frontend/central/out/platform/platform-ai-provider-configs/index.html');
        abort_unless(is_file($page), 404);
        $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
        return response($html)->header('Cache-Control', 'private, no-store');
    }

    public function data(Request $request): JsonResponse
    {
        $this->guard($request);
        if ($request->filled('config')) {
            $config = AiTenantProviderConfig::query()->with('tenant')->findOrFail($request->integer('config'));
            return response()->json(['ok' => true, 'data' => ['record' => $this->mapConfig($config), 'tenants' => $this->tenants()]])->header('Cache-Control', 'private, no-store');
        }
        $search = mb_substr(trim($request->string('q')->toString()), 0, 120);
        $configs = AiTenantProviderConfig::query()->with('tenant')
            ->when($search !== '', fn ($query) => $query->whereHas('tenant', fn ($tenant) => $tenant->where('name', 'like', '%'.$search.'%')))
            ->orderBy('tenant_id')->paginate(12)->withQueryString();
        $configs->setCollection($configs->getCollection()->map(fn (AiTenantProviderConfig $config): array => $this->mapConfig($config)));
        return response()->json(['ok' => true, 'data' => $configs])->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        $user = $this->guard($request);
        $page = base_path('frontend/central/out/platform/platform-ai-provider-configs/index.html');
        if (is_file($page) && ! $request->header('X-Inertia')) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }
        $search = mb_substr(trim($request->string('q')->toString()), 0, 120);
        $configs = AiTenantProviderConfig::query()
            ->with('tenant')
            ->when($search !== '', fn ($query) => $query->whereHas('tenant', fn ($tenant) => $tenant->where('name', 'like', '%'.$search.'%')))
            ->orderBy('tenant_id')
            ->paginate(12)
            ->withQueryString();
        $configs->setCollection($configs->getCollection()->map(fn (AiTenantProviderConfig $config): array => $this->mapConfig($config)));

        return Inertia::render('Platform/AiProviderConfigs', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('ai'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'mode' => 'list', 'filters' => ['q' => $search], 'configs' => $configs, 'record' => null,
            'tenants' => [], 'actions' => $this->actions(),
        ]);
    }

    public function create(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        if (is_file(base_path('frontend/central/out/platform/platform-ai-provider-config-editor/index.html')) && ! $request->header('X-Inertia')) return $this->editorView($request);
        return $this->editor($request, null);
    }

    public function edit(Request $request, AiTenantProviderConfig $config): Response|\Symfony\Component\HttpFoundation\Response
    {
        if (is_file(base_path('frontend/central/out/platform/platform-ai-provider-config-editor/index.html')) && ! $request->header('X-Inertia')) return $this->editorView($request);
        $user = $this->guard($request);

        return Inertia::render('Platform/AiProviderConfigs', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('ai'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'mode' => 'edit', 'filters' => ['q' => ''], 'configs' => null,
            'record' => $this->mapConfig($config), 'tenants' => $this->tenants(), 'actions' => $this->actions($config),
        ]);
    }

    public function editorPage(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        return $this->editorView($request);
    }

    private function editorView(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $this->guard($request);
        $page = base_path('frontend/central/out/platform/platform-ai-provider-config-editor/index.html');
        abort_unless(is_file($page), 404);
        $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
        return response($html)->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->guard($request);
        $data = $this->validateConfig($request);
        $isEnabled = (bool) ($data['is_enabled'] ?? false);

        DB::connection($this->centralConnection())->transaction(function () use ($data, $user, $isEnabled): void {
            $config = AiTenantProviderConfig::query()->create([...$data, 'is_enabled' => $isEnabled]);
            app(AuditLogger::class)->log('ai_tenant_provider.created', $user, $config, [
                'tenant_id' => (string) $config->tenant_id,
                'provider' => (string) $config->provider,
                'is_enabled' => $isEnabled,
                'key_configured' => filled($config->api_key),
                'model_tiers' => array_keys((array) $config->models),
            ]);
        });

        return redirect()->to(url('/platform/platform-ai-provider-configs'))->with('success', 'Provider AI tenant disimpan.');
    }

    public function update(Request $request, AiTenantProviderConfig $config): RedirectResponse
    {
        $user = $this->guard($request);
        $data = $this->validateConfig($request, $config);
        $keyUpdated = filled($data['api_key'] ?? null);
        if (! $keyUpdated) {
            unset($data['api_key']);
        }
        $isEnabled = (bool) ($data['is_enabled'] ?? false);

        DB::connection($this->centralConnection())->transaction(function () use ($config, $data, $user, $keyUpdated, $isEnabled): void {
            $config->forceFill([...$data, 'is_enabled' => $isEnabled])->save();
            app(AuditLogger::class)->log('ai_tenant_provider.updated', $user, $config, [
                'tenant_id' => (string) $config->tenant_id,
                'provider' => (string) $config->provider,
                'is_enabled' => $isEnabled,
                'key_updated' => $keyUpdated,
                'key_configured' => filled($config->api_key),
                'model_tiers' => array_keys((array) $config->models),
            ]);
        });

        return redirect()->to(url('/platform/platform-ai-provider-configs/'.$config->getKey().'/edit'))->with('success', 'Provider AI tenant diperbarui.');
    }

    public function health(Request $request, AiTenantProviderConfig $config): RedirectResponse
    {
        $user = $this->guard($request);
        $reading = app(PlatformTenantAiProviderHealthService::class)->check($config->fresh(['tenant']));
        app(AuditLogger::class)->log('ai_tenant_provider.health_checked', $user, $config, [
            'tenant_id' => (string) $config->tenant_id,
            'provider' => (string) ($reading['provider'] ?? $config->provider),
            'scope' => $reading['scope'] ?? null,
            'status' => $reading['status'] ?? 'unknown',
            'latency_ms' => $reading['latency_ms'] ?? null,
            'model_count' => count((array) ($reading['models'] ?? [])),
        ]);

        return redirect()->to(url('/platform/platform-ai-provider-configs'))->with('success', 'Pemeriksaan provider dijalankan.');
    }

    private function guard(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isPlatformSuperAdmin(), 403);

        return $user;
    }

    private function centralConnection(): string
    {
        return (string) config('tenancy.database.central_connection', config('database.default'));
    }

    private function editor(Request $request, ?AiTenantProviderConfig $config): Response
    {
        $user = $this->guard($request);

        return Inertia::render('Platform/AiProviderConfigs', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('ai'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'mode' => $config ? 'edit' : 'create', 'filters' => ['q' => ''], 'configs' => null,
            'record' => $config ? $this->mapConfig($config) : null, 'tenants' => $this->tenants(),
            'actions' => $this->actions($config),
        ]);
    }

    /** @return array<string, string> */
    private function actions(?AiTenantProviderConfig $config = null): array
    {
        return [
            'list' => url('/platform/platform-ai-provider-configs'),
            'create' => url('/platform/platform-ai-provider-configs/create'),
            'save' => $config ? url('/platform/platform-ai-provider-configs/'.$config->getKey()) : url('/platform/platform-ai-provider-configs'),
            'health' => $config ? url('/platform/platform-ai-provider-configs/'.$config->getKey().'/health') : '',
        ];
    }

    /** @return list<array{id: string, name: string}> */
    private function tenants(): array
    {
        return Tenant::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn (Tenant $tenant): array => ['id' => (string) $tenant->getKey(), 'name' => $tenant->name])->values()->all();
    }

    /** @return array<string, mixed> */
    private function validateConfig(Request $request, ?AiTenantProviderConfig $config = null): array
    {
        $data = $request->validate([
            'tenant_id' => ['required', 'string', 'exists:tenants,id', Rule::unique('ai_tenant_provider_config', 'tenant_id')->ignore($config?->getKey())],
            'provider' => ['required', 'in:compatible'],
            'endpoint' => ['required', 'url', 'max:500'],
            'api_key' => ['nullable', 'string', 'max:5000'],
            'models' => ['required', 'array'],
            'models.ekonomis' => ['nullable', 'string', 'max:180'],
            'models.standar' => ['nullable', 'string', 'max:180'],
            'models.premium' => ['nullable', 'string', 'max:180'],
            'models.embedding' => ['nullable', 'string', 'max:180'],
            'is_enabled' => ['boolean'],
        ]);
        $policy = app(AiProviderEndpointPolicy::class)->check((string) $data['endpoint']);
        if (! $policy['allowed']) {
            throw \Illuminate\Validation\ValidationException::withMessages(['endpoint' => $policy['reason']]);
        }
        $data['models'] = array_filter((array) $data['models'], fn ($model): bool => is_string($model) && trim($model) !== '');

        return $data;
    }

    /** @return array<string, mixed> */
    private function mapConfig(AiTenantProviderConfig $config): array
    {
        $health = is_array($config->last_health) ? $config->last_health : [];
        $data = [
            'id' => $config->getKey(), 'tenant_id' => (string) $config->tenant_id, 'tenant_name' => $config->tenant?->name ?? 'Belum ada data',
            'provider' => $config->provider ?: 'compatible', 'endpoint' => $config->endpoint, 'models' => $config->models ?? [],
            'is_enabled' => (bool) $config->is_enabled, 'has_api_key' => filled($config->api_key), 'health' => [
                'status' => $health['status'] ?? 'unknown', 'detail' => $health['detail'] ?? null, 'last_health_at' => $config->last_health_at?->toIso8601String(),
            ],
        ];
        return $data;
    }
}
