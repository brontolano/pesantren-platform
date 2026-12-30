<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Filament\Resources\Tenants\TenantResource;
use App\Http\Controllers\Controller;
use App\Models\ModuleRegistry;
use App\Services\PlatformModuleCatalogService;
use App\Support\PlatformNavigation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformModuleCatalogController extends Controller
{
    public function index(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        $user = $this->guard($request);
        $page = base_path('frontend/central/out/platform/module-catalog/index.html');
        if (is_file($page)) {
            if ($request->header('X-Inertia')) {
                return Inertia::location($request->fullUrl());
            }
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }
        $service = app(PlatformModuleCatalogService::class);

        return Inertia::render('Platform/ModuleCatalog', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('module-catalog', $user),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl($user),
            'modules' => $service->catalog(),
            'statuses' => $service->statusOptions(),
            'actions' => [
                'updateBase' => url('/platform/katalog-modul'),
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $user = $this->guard($request);
        $service = app(PlatformModuleCatalogService::class);

        return response()->json([
            'ok' => true,
            'data' => [
                'operator' => ['id' => $user->getKey(), 'name' => $user->name],
                'modules' => $service->catalog(),
                'statuses' => $service->statusOptions(),
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, ModuleRegistry $module): RedirectResponse
    {
        $user = $this->guard($request);
        $service = app(PlatformModuleCatalogService::class);
        $data = $request->validate([
            'status' => ['required', Rule::in(PlatformModuleCatalogService::STATUSES)],
            'version' => ['required', 'string', 'max:32', 'regex:/^[A-Za-z0-9][A-Za-z0-9._+-]*$/'],
            'availability_note' => ['nullable', 'string', 'max:500'],
            'confirmation' => ['required', Rule::in(['TERAPKAN'])],
        ]);

        if ((bool) $module->is_core && $data['status'] !== 'released') {
            return back()->withErrors(['status' => 'Modul inti harus tetap berstatus tersedia.']);
        }

        try {
            $service->update($module, [
                'status' => (string) $data['status'],
                'version' => trim((string) $data['version']),
                'availability_note' => filled($data['availability_note'] ?? null)
                    ? trim((string) $data['availability_note'])
                    : null,
            ], $user);
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        return redirect()
            ->route('platform.module-catalog')
            ->with('success', "Katalog {$module->label} diperbarui. Perubahan tenant aktif tidak dilakukan otomatis.");
    }

    private function guard(Request $request): \App\Models\User
    {
        $user = $request->user();
        abort_unless($user instanceof \App\Models\User && TenantResource::canRecovery($user), 403);

        return $user;
    }
}
