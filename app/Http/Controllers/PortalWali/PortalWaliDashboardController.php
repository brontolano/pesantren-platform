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

class PortalWaliDashboardController extends Controller
{
    use ResolvesPortalWaliContext;

    public function __invoke(Request $request, PortalWaliService $portalWaliService): SymfonyResponse|JsonResponse
    {
        if (! $request->expectsJson()) {
            return response()->file(base_path('frontend/central/out/portal-wali/index.html'));
        }
        $user = $this->currentWali($request);
        $dashboard = $portalWaliService->getDashboardPayload($user);

        return response()->json([
            'wali' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'children' => $dashboard['children'],
            'summary' => $dashboard['summary'],
            'announcements' => $dashboard['announcements'] ?? [],
            'recentActivities' => $dashboard['recentActivities'] ?? [],
            'navigation' => $this->navigationItems($dashboard['children']),
        ]);
    }
}
