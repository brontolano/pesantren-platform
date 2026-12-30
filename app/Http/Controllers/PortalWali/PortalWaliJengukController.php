<?php

namespace App\Http\Controllers\PortalWali;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PortalWali\Concerns\ResolvesPortalWaliContext;
use App\Services\PortalWali\PortalWaliService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use InvalidArgumentException;
use Modules\Kegiatan\Models\PengajuanJenguk;
use Modules\Kegiatan\Services\PenjengukanService;

/**
 * WP-30 — Portal Wali: ajukan slot jenguk + lihat status pengajuan.
 * Wali hanya untuk anaknya sendiri (access_wali) — dijaga di
 * PenjengukanService::ajukan (403) + daftar anak dari payload dashboard.
 */
class PortalWaliJengukController extends Controller
{
    use ResolvesPortalWaliContext;

    public function __construct(private readonly PenjengukanService $penjengukan) {}

    public function index(Request $request, PortalWaliService $portalWaliService): SymfonyResponse|JsonResponse|Response
    {
        $wali = $this->currentWali($request);
        $dashboard = $portalWaliService->getDashboardPayload($wali);
        $jadwal = $this->penjengukan->jadwal();

        $pengajuan = PengajuanJenguk::query()
            ->with('santri:id,nama,nis')
            ->where('pengaju_id', $wali->id)
            ->orderByDesc('tanggal')
            ->limit(30)
            ->get()
            ->map(fn (PengajuanJenguk $p): array => [
                'id' => $p->id,
                'santri' => $p->santri?->nama,
                'tanggal' => $p->tanggal->format('d-m-Y'),
                'status' => $p->status,
                'catatan' => $p->catatan,
            ])->values();

        $props = [
            'wali' => ['id' => $wali->id, 'name' => $wali->name, 'email' => $wali->email],
            'children' => $dashboard['children'],
            'navigation' => $this->navigationItems($dashboard['children']),
            'jadwal' => $jadwal,
            'pengajuan' => $pengajuan,
        ];
        if ($request->expectsJson()) return response()->json($props);
        return response()->file(base_path('frontend/central/out/portal-wali-jenguk/index.html'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'santri_id' => ['required', 'integer'],
            'tanggal' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'client_ref' => ['required', 'uuid'],
        ]);

        try {
            $pengajuan = $this->penjengukan->ajukan($this->currentWali($request), $data);
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson()) return response()->json(['message' => $e->getMessage()], 422);
            return back()->withErrors(['tanggal' => $e->getMessage()]);
        }

        $pesan = $pengajuan->status === 'dikonfirmasi'
            ? 'Slot jenguk DIKONFIRMASI. Sampai jumpa di pesantren.'
            : 'Pengajuan jenguk terkirim — menunggu konfirmasi pengurus.';

        if ($request->expectsJson()) return response()->json(['message' => $pesan, 'id' => $pengajuan->id], 201);
        return back()->with('success', $pesan);
    }

    /** Batalkan pengajuan milik sendiri (diajukan|dikonfirmasi → batal). */
    public function batal(Request $request, PengajuanJenguk $pengajuan): RedirectResponse|JsonResponse
    {
        try {
            $this->penjengukan->batal($pengajuan, $this->currentWali($request));
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson()) return response()->json(['message' => $e->getMessage()], 422);
            return back()->withErrors(['batal' => $e->getMessage()]);
        }

        if ($request->expectsJson()) return response()->json(['message' => 'Pengajuan jenguk dibatalkan.']);
        return back()->with('success', 'Pengajuan jenguk dibatalkan.');
    }
}
