<?php

namespace App\Http\Controllers;

use App\Support\StafNav;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Modules\Ledger\Models\Akun;
use Modules\Ledger\Models\DivisiUnit;
use Modules\Ledger\Models\SumberDana;

/**
 * Shell PWA "Keuangan Lapangan" (Vue/Inertia). Memakai API api/keuangan/* yang
 * sudah teruji. Beranda berbasis peran (operator/kasir vs pimpinan vs asatidz).
 */
class KeuanganPwaController extends Controller
{
    private function can(): array
    {
        $u = Auth::user();

        return [
            'input_belanja' => $u?->can('input_belanja') ?? false,
            'setor_tabungan' => $u?->can('setor_tabungan') ?? false,
            'approve_pencairan' => $u?->can('approve_pencairan') ?? false,
            'view_laporan_pimpinan' => $u?->can('view_laporan_pimpinan') ?? false,
            'view_slip_sendiri' => $u?->can('view_slip_sendiri') ?? false,
        ];
    }

    /**
     * Item bottom-nav (kontrak {key,label,href,active}) — di-gate per izin
     * `can.*` & ditandai aktif via nama rute. Dipakai KeuanganLapanganLayout.
     */
    private function nav(array $can): array
    {
        // Bottom-nav STANDAR mockup (Beranda/Menu/Aktivitas/Akun) - owner 2026-07-06.
        return StafNav::items();
    }

    public function beranda(Request $request): SymfonyResponse|JsonResponse
    {
        $can = $this->can();

        abort_unless(in_array(true, $can, true), 403);

        $props = [
            'can' => $can,
            'navigation' => $this->nav($can),
            'userName' => Auth::user()?->name,
        ];
        if ($request->expectsJson()) return response()->json($props);
        return response()->file(base_path('frontend/central/out/keuangan-pwa/index.html'));
    }

    public function catatBelanja(Request $request): SymfonyResponse|JsonResponse
    {
        abort_unless(Auth::user()?->can('input_belanja') ?? false, 403);

        $props = [
            'navigation' => $this->nav($this->can()),
            'sumberDana' => SumberDana::orderBy('kode_dana')->get(['id', 'kode_dana', 'nama_sumber']),
            'divisi' => DivisiUnit::orderBy('nama_divisi')->get(['id', 'nama_divisi']),
            'akunBeban' => Akun::whereIn('tipe', ['BEBAN', 'ASET'])->where('is_postable', true)->orderBy('kode')->get(['id', 'kode', 'nama']),
            'akunKas' => Akun::where('is_kas_bank', true)->where('is_postable', true)->orderBy('kode')->get(['id', 'kode', 'nama']),
        ];
        if ($request->expectsJson()) return response()->json($props);
        return response()->file(base_path('frontend/central/out/keuangan-pwa-belanja/index.html'));
    }

    public function catatPemasukan(Request $request): SymfonyResponse|JsonResponse
    {
        abort_unless(Auth::user()?->can('input_belanja') ?? false, 403);

        $props = [
            'navigation' => $this->nav($this->can()),
        ];
        if ($request->expectsJson()) return response()->json($props);
        return response()->file(base_path('frontend/central/out/keuangan-pwa-pemasukan/index.html'));
    }

    public function dasbor(Request $request): SymfonyResponse|JsonResponse
    {
        abort_unless(Auth::user()?->can('view_laporan_pimpinan') ?? false, 403);

        $props = [
            'navigation' => $this->nav($this->can()),
        ];
        if ($request->expectsJson()) return response()->json($props);
        return response()->file(base_path('frontend/central/out/keuangan-pwa-dasbor/index.html'));
    }

    public function slipSaya(Request $request): SymfonyResponse|JsonResponse
    {
        abort_unless(Auth::user()?->can('view_slip_sendiri') ?? false, 403);

        $props = [
            'navigation' => $this->nav($this->can()),
        ];
        if ($request->expectsJson()) return response()->json($props);
        return response()->file(base_path('frontend/central/out/keuangan-pwa-slip/index.html'));
    }

    /** WP-32: Setor Keliling — pilih kamar → santri → setoran draf (offline-ready). */
    public function setorKeliling(Request $request): SymfonyResponse|JsonResponse
    {
        abort_unless(Auth::user()?->can('setor_tabungan') ?? false, 403);

        $props = [
            'navigation' => $this->nav($this->can()),
        ];
        if ($request->expectsJson()) return response()->json($props);
        return response()->file(base_path('frontend/central/out/keuangan-pwa-setor/index.html'));
    }
}
