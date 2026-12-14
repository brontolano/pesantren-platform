<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\PlatformOperationsSnapshot;
use App\Support\PlatformNavigation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformServerController extends Controller
{
    public function __invoke(Request $request, PlatformOperationsSnapshot $snapshot): Response
    {
        $user = $request->user();

        abort_unless($user?->isPlatformSuperAdmin(), 403);

        $metricRange = $request->string('metricRange')->toString();
        $metricRange = in_array($metricRange, ['24h', '7d', '30d'], true) ? $metricRange : '24h';

        return Inertia::render('Platform/Server', [
            'operator' => PlatformNavigation::operator($user),
            'snapshot' => $snapshot->capture(metricRange: $metricRange),
            'navigation' => PlatformNavigation::items('server'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
        ]);
    }
}
