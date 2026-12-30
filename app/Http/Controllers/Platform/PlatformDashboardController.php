<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\PlatformOperationsSnapshot;
use App\Services\PlatformSupportAccessService;
use App\Support\PlatformDashboardData;
use App\Support\PlatformNavigation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

final class PlatformDashboardController extends Controller
{
    public function __invoke(Request $request, PlatformOperationsSnapshot $snapshot): HttpResponse
    {
        $user = $request->user();
        abort_unless($user?->isPlatformSuperAdmin(), 403);

        // The HTML export stays outside public/ and is only returned after the session checks.
        $page = base_path('frontend/central/out/platform/index.html');
        if (is_file($page)) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));

            return response($html)->header('Cache-Control', 'private, no-store');
        }

        abort(404, 'Next dashboard export is missing.');
    }

    public function data(Request $request, PlatformOperationsSnapshot $snapshot, PlatformSupportAccessService $access): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->isPlatformSuperAdmin(), 403);

        $grant = $access->activeFor($user, $request->session()->getId());
        $supportAccess = $grant ? [
            'id' => $grant->getKey(),
            'tenant_id' => (string) $grant->tenant_id,
            'tenant_name' => (string) ($grant->tenant?->public_name ?: $grant->tenant?->name ?: $grant->tenant_id),
            'ticket_number' => (string) $grant->ticket_number,
            'scope' => $grant->scope ?: PlatformSupportAccessService::SCOPE_DIAGNOSTICS_READ_ONLY,
            'expires_at' => $grant->expires_at?->toIso8601String(),
            'scope_label' => $grant->scope === PlatformSupportAccessService::SCOPE_TICKET_CONTENT_READ_ONLY ? 'Isi tiket' : 'Diagnostik tenant',
            'show_url' => $grant->scope === PlatformSupportAccessService::SCOPE_TICKET_CONTENT_READ_ONLY
                ? url('/platform/support-desk?ticket='.$grant->ticket_id)
                : route('platform.support-access.show', $grant),
            'end_url' => route('platform.support-access.end', $grant),
        ] : null;

        return response()->json([
            'ok' => true,
            'data' => [
                'operator' => ['id' => $user->getKey(), 'name' => $user->name],
                'navigation' => PlatformNavigation::items('home', $user),
                'groups' => PlatformNavigation::groups(),
                'supportAccess' => $supportAccess,
                'snapshot' => PlatformDashboardData::fromSnapshot($snapshot->capture(now()->startOfMonth(), '24h')),
            ],
        ])->header('Cache-Control', 'private, no-store');
    }
}
