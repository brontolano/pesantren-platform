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

class PortalWaliNotificationController extends Controller
{
    use ResolvesPortalWaliContext;

    public function __invoke(Request $request, PortalWaliService $portalWaliService): SymfonyResponse|JsonResponse
    {
        if (! $request->expectsJson()) return response()->file(base_path('frontend/central/out/portal-wali-notifikasi/index.html'));
        $wali = $this->currentWali($request);
        $dashboard = $portalWaliService->getDashboardPayload($wali);

        return response()->json([
            'wali' => [
                'id' => $wali->id,
                'name' => $wali->name,
                'email' => $wali->email,
                'phone' => $wali->phone ?? $wali->no_hp ?? null,
            ],
            'children' => $dashboard['children'],
            'navigation' => $this->navigationItems($dashboard['children']),
            // F6 — Web Push opt-in: kunci publik VAPID (kosong = tombol
            // disembunyikan sisi client, fitur belum dikonfigurasi).
            'vapidPublicKey' => (string) config('services.webpush.public_key'),
            ...$portalWaliService->getNotificationPayload($wali),
        ]);
    }
}
