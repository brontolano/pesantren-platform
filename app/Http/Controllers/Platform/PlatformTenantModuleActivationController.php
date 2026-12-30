<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Filament\Resources\Tenants\TenantResource;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PlatformTenantModuleActivationService;
use App\Support\PlatformNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformTenantModuleActivationController extends Controller
{
    public function index(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        $user = $this->guard($request);
        $page = base_path('frontend/central/out/platform/module-activation/index.html');
        if (is_file($page)) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }
        abort(404, 'Next module activation export is missing.');
        $selectedId = trim($request->string('tenant')->toString());
        $tenant = $selectedId !== '' ? Tenant::query()->findOrFail($selectedId) : null;

        return $this->render($user, $tenant);
    }

    public function data(Request $request): JsonResponse
    {
        $user=$this->guard($request); $selectedId=trim($request->string('tenant')->toString()); $tenant=$selectedId!==''?Tenant::query()->findOrFail($selectedId):null;
        $tenants=Tenant::query()->orderBy('name')->limit(500)->get(['id','name','status'])->map(fn(Tenant $t):array=>['id'=>(string)$t->getKey(),'name'=>(string)$t->name,'status'=>(string)($t->status?:'registered')])->values();
        return response()->json(['ok'=>true,'data'=>['tenants'=>$tenants,'tenant'=>$tenant?['id'=>(string)$tenant->getKey(),'name'=>(string)$tenant->name,'status'=>(string)($tenant->status?:'registered')]:null,'modules'=>$tenant?app(PlatformTenantModuleActivationService::class)->catalog($tenant):[]]])->header('Cache-Control','private,no-store');
    }

    public function show(Request $request, Tenant $tenant): Response|\Symfony\Component\HttpFoundation\Response
    {
        $user = $this->guard($request);

        $page = base_path('frontend/central/out/platform/module-activation/index.html');
        if (is_file($page)) {
            return redirect()->to(url('/platform/aktivasi-modul-tenant?tenant='.$tenant->getKey()));
        }
        abort(404, 'Next module activation export is missing.');
        return $this->render($user, $tenant);
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $user = $this->guard($request);
        $data = $request->validate([
            'modules' => ['nullable', 'array'],
            'modules.*' => ['boolean'],
        ]);
        $result = app(PlatformTenantModuleActivationService::class)->sync($tenant, $data['modules'] ?? [], $user);
        $blockedActivationMessage = collect($result['blocked'] ?? [])
            ->map(fn (array $item): string => $item['label'].' (butuh: '.implode(', ', $item['missing']).')')
            ->implode('; ');
        $blockedDeactivationMessage = collect($result['blocked_deactivations'] ?? [])
            ->map(fn (array $item): string => $item['label'].' masih dibutuhkan oleh '.implode(', ', $item['dependents']))
            ->implode('; ');
        $blockedMessages = collect([
            $blockedActivationMessage !== '' ? 'Aktivasi ditahan karena prasyarat belum aktif: '.$blockedActivationMessage : null,
            $blockedDeactivationMessage !== '' ? 'Penonaktifan ditahan karena masih menjadi prasyarat: '.$blockedDeactivationMessage : null,
        ])->filter()->implode('. ');

        $redirect = redirect()
            ->to(url('/platform/tenants/'.$tenant->getKey().'/modules'))
            ->with('success', $result['changed'] === 0
                ? 'Tidak ada perubahan aktivasi modul.'
                : "Aktivasi modul diperbarui: {$result['enabled']} diaktifkan, {$result['disabled']} dinonaktifkan.");

        if ($blockedMessages !== '') {
            $redirect->with('warning', 'Sebagian perubahan ditahan. '.$blockedMessages.'.');
        }

        return $redirect;
    }

    private function render(User $user, ?Tenant $selected): Response
    {
        $tenants = Tenant::query()
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name', 'status'])
            ->map(fn (Tenant $tenant): array => [
                'id' => (string) $tenant->getKey(),
                'name' => (string) $tenant->name,
                'status' => (string) ($tenant->status ?: 'registered'),
            ])
            ->values();
        $catalog = $selected === null ? [] : app(PlatformTenantModuleActivationService::class)->catalog($selected);

        return Inertia::render('Platform/ModuleActivation', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('tenants'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'tenantOptions' => $tenants,
            'tenant' => $selected ? [
                'id' => (string) $selected->getKey(),
                'name' => (string) $selected->name,
                'status' => (string) ($selected->status ?: 'registered'),
            ] : null,
            'modules' => $catalog,
            'actions' => [
                'select' => url('/platform/aktivasi-modul-tenant'),
                'save' => $selected ? url('/platform/tenants/'.$selected->getKey().'/modules') : null,
                'detail' => $selected ? url('/platform/tenants/'.$selected->getKey()) : null,
            ],
        ]);
    }

    private function guard(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && TenantResource::canRecovery($user), 403);

        return $user;
    }
}
