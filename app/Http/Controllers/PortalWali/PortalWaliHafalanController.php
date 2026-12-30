<?php

namespace App\Http\Controllers\PortalWali;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PortalWali\Concerns\ResolvesPortalWaliContext;
use App\Services\PortalWali\PortalWaliService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PortalWaliHafalanController extends Controller
{
    use ResolvesPortalWaliContext;

    public function __invoke(Request $request, PortalWaliService $portalWaliService): SymfonyResponse|JsonResponse
    {
        if (! $request->expectsJson()) return response()->file(base_path('frontend/central/out/portal-wali-hafalan/index.html'));
        $wali = $this->currentWali($request);
        $child = $this->accessibleSantri($request, $portalWaliService, (string) $request->route('santri'));
        $dashboard = $portalWaliService->getDashboardPayload($wali);

        return response()->json([
            'wali' => ['id' => $wali->id, 'name' => $wali->name],
            'children' => $dashboard['children'],
            'santri' => [
                'id' => $child->id,
                'nama' => $child->nama,
                'nis' => $child->nis,
            ],
            'navigation' => $this->navigationItems($dashboard['children'], $child->id),
            ...$portalWaliService->getHafalanPayload($child),
        ]);
    }
}
