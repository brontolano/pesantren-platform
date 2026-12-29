<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\PlatformOperationsSnapshot;
use App\Support\PlatformDashboardData;
use App\Support\PlatformNavigation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

final class PlatformDashboardController extends Controller
{
    public function __invoke(Request $request, PlatformOperationsSnapshot $snapshot): Response|HttpResponse
    {
        $user = $request->user();
        abort_unless($user?->isPlatformSuperAdmin(), 403);

        // The HTML export stays outside public/ and is only returned after the session checks.
        $page = base_path('frontend/central/out/platform/index.html');
        if (is_file($page)) {
            // Returning from an existing Inertia module requires a full page navigation.
            if ($request->header('X-Inertia')) {
                return Inertia::location($request->fullUrl());
            }

            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));

            return response($html)->header('Cache-Control', 'private, no-store');
        }

        // Development checkouts without a Next export keep the original dashboard.
        return Inertia::render('Platform/Dashboard', [
            'operator' => PlatformNavigation::operator($user),
            'snapshot' => $snapshot->capture(now()->startOfMonth(), '24h'),
            'navigation' => PlatformNavigation::items('home'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
        ]);
    }

    public function data(Request $request, PlatformOperationsSnapshot $snapshot): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->isPlatformSuperAdmin(), 403);

        return response()->json([
            'ok' => true,
            'data' => [
                'operator' => ['id' => $user->getKey(), 'name' => $user->name],
                'navigation' => PlatformNavigation::items('home', $user),
                'groups' => PlatformNavigation::groups(),
                'supportAccess' => value(Inertia::getShared('supportAccess')),
                'snapshot' => PlatformDashboardData::fromSnapshot($snapshot->capture(now()->startOfMonth(), '24h')),
            ],
        ])->header('Cache-Control', 'private, no-store');
    }
}
