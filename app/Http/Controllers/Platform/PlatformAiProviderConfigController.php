<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlatformNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\AI\Models\AiTenantProviderConfig;
use Modules\AI\Services\Gateway\AiProviderEndpointPolicy;
use App\Services\PlatformTenantAiProviderHealthService;

final class PlatformAiProviderConfigController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->guard($request);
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

    public function create(Request $request): Response
    {
        return $this->editor($request, null);
    }

    public function edit(Request $request, AiTenantProviderConfig $config): Response
    {
        $user = $this->guard($request);

        return Inertia::render('Platform/AiProviderConfigs', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('ai'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'mode' => 'edit', 'filters' => ['q' => ''], 'configs' => null,
            'record' => $this->mapConfig($config), 'tenants' => $this->tenants(), 'actions' => $this->actions($config),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->guard($request);
        $data = $this->validateConfig($request);
        AiTenantProviderConfig::query()->create([...$data, 'is_enabled' => (bool) ($data['is_enabled'] ?? false)]);

        return redirect()->to(url('/platform/platform-ai-provider-configs'))->with('success', 'Provider AI tenant disimpan.');
    }

    public function update(Request $request, AiTenantProviderConfig $config): RedirectResponse
    {
        $this->guard($request);
        $data = $this->validateConfig($request, $config);
        if (! filled($data['api_key'] ?? null)) {
            unset($data['api_key']);
        }
        $config->forceFill([...$data, 'is_enabled' => (bool) ($data['is_enabled'] ?? false)])->save();

        return redirect()->to(url('/platform/platform-ai-provider-configs/'.$config->getKey().'/edit'))->with('success', 'Provider AI tenant diperbarui.');
    }

    public function health(Request $request, AiTenantProviderConfig $config): RedirectResponse
    {
        $this->guard($request);
        app(PlatformTenantAiProviderHealthService::class)->check($config->fresh(['tenant']));

        return redirect()->to(url('/platform/platform-ai-provider-configs'))->with('success', 'Pemeriksaan provider dijalankan.');
    }

    private function guard(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isPlatformSuperAdmin(), 403);

        return $user;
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
