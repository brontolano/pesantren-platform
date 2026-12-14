<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\PlatformOperationsSnapshot;
use App\Support\PlatformNavigation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard pusat versi internal Pesantren Platform UI.
 *
 * Controller ini sengaja memakai layanan operasional yang sudah ada. UI baru
 * tidak membuat jalur data atau otorisasi baru; ia hanya mengganti lapisan
 * presentasi yang sebelumnya diberikan oleh Filament.
 */
final class PlatformDashboardController extends Controller
{
    public function __invoke(Request $request, PlatformOperationsSnapshot $snapshot): Response
    {
        $user = $request->user();

        // Snapshot ini merangkum seluruh mitra dan resource pusat. Capability
        // operator untuk Chat/Blog tidak boleh membuka data lintas-mitra.
        abort_unless($user?->isPlatformSuperAdmin(), 403);

        return Inertia::render('Platform/Dashboard', [
            'operator' => PlatformNavigation::operator($user),
            'snapshot' => $snapshot->capture(now()->startOfMonth(), '24h'),
            'navigation' => PlatformNavigation::items('home'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
        ]);
    }
}
