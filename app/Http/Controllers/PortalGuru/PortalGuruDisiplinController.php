<?php

declare(strict_types=1);

namespace App\Http\Controllers\PortalGuru;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Modules\Kesantrian\Models\JenisPelanggaran;
use Modules\Kesantrian\Models\PelanggaranSantri;
use Modules\Kesantrian\Models\Santri;
use Modules\Kesantrian\Services\DisiplinService;

/**
 * WP-24 — Portal Guru Disiplin pages (Vue/Inertia).
 * Serve daftar pelanggaran, form catat, dan poin view.
 */
class PortalGuruDisiplinController extends Controller
{
    public function __construct(private readonly DisiplinService $disiplinService) {}
    /**
     * GET /guru/disiplin/daftar — Daftar pelanggaran.
     */
    public function daftarPelanggaran(Request $request): SymfonyResponse|JsonResponse
    {
        if (! $request->expectsJson()) return response()->file(base_path('frontend/central/out/portal-guru-disiplin/index.html'));
        return response()->json([
            'hari' => now()->translatedFormat('l'),
            'tanggal' => now()->translatedFormat('j F Y'),
            'istilah' => $this->resolveIstilah(),
            'pelanggaran' => PelanggaranSantri::query()->whereBetween('waktu_kejadian', [now()->startOfMonth(), now()->endOfMonth()])
                ->with(['santri:id,nama,nis', 'jenis:id,nama,poin'])->latest('waktu_kejadian')->limit(100)->get()
                ->map(fn (PelanggaranSantri $p): array => ['id'=>$p->id, 'santri'=>$p->santri?->nama, 'jenis'=>$p->jenis?->nama, 'poin'=>$p->jenis?->poin, 'status'=>$p->status, 'waktu'=>$p->waktu_kejadian?->translatedFormat('d M Y H:i')])->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'santri_id' => ['required', 'integer'],
            'jenis_pelanggaran_id' => ['required', 'integer'],
            'alasan' => ['required', 'string', 'min:5', 'max:2000'],
            'lokasi' => ['nullable', 'string', 'max:255'],
        ]);
        $santri = Santri::where('tenant_id', tenant('id'))->where('status', 'aktif')->findOrFail($data['santri_id']);
        $jenis = JenisPelanggaran::where('tenant_id', tenant('id'))->where('aktif', true)->findOrFail($data['jenis_pelanggaran_id']);
        $pelanggaran = $this->disiplinService->catat($santri, $jenis, Auth::user(), [
            'kronologi' => $data['alasan'], 'lokasi' => $data['lokasi'] ?? null,
        ], paksaVerifikasiManual: true);
        return response()->json(['message' => 'Pelanggaran tercatat dan menunggu verifikasi.', 'id' => $pelanggaran->id], 201);
    }

    /**
     * GET /guru/disiplin/catat — Form catat pelanggaran.
     */
    public function formCatatPelanggaran(Request $request): SymfonyResponse|JsonResponse
    {
        $santri = Santri::query()
            ->where('status', 'aktif')
            ->select(['id', 'nama', 'nis', 'kelas_id'])
            ->with('kelas:id,nama')
            ->orderBy('nama')
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'nama' => $s->nama,
                'nis' => $s->nis,
                'kelas' => $s->kelas?->nama ?? '-',
            ]);

        $jenis = JenisPelanggaran::query()
            ->where('aktif', true)
            ->select(['id', 'nama', 'kategori', 'poin', 'sanksi_default'])
            ->orderBy('kategori')
            ->orderBy('nama')
            ->get();

        if (! $request->expectsJson()) return response()->file(base_path('frontend/central/out/portal-guru-disiplin-catat/index.html'));
        return response()->json([
            'hari' => now()->translatedFormat('l'),
            'tanggal' => now()->translatedFormat('j F Y'),
            'santriList' => $santri,
            'jenisList' => $jenis,
            'istilah' => $this->resolveIstilah(),
        ]);
    }

    /**
     * GET /guru/disiplin/poin — Poin terbaru.
     */
    public function poinView(Request $request): SymfonyResponse|JsonResponse
    {
        if (! $request->expectsJson()) return response()->file(base_path('frontend/central/out/portal-guru-disiplin-poin/index.html'));
        return response()->json([
            'hari' => now()->translatedFormat('l'),
            'tanggal' => now()->translatedFormat('j F Y'),
            'istilah' => $this->resolveIstilah(),
            'poin' => [],
        ]);
    }

    // ===== Helpers =====

    private function resolveIstilah(): array
    {
        return [
            'halaqah' => 'halaqah',
            'santri' => 'santri',
            'kelas' => 'kelas',
        ];
    }
}
