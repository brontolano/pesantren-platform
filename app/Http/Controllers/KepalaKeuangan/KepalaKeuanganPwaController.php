<?php

declare(strict_types=1);

namespace App\Http\Controllers\KepalaKeuangan;

use App\Http\Controllers\Controller;
use App\Services\KepalaKeuangan\KepalaKeuanganBrandingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * PWA Kepala Keuangan — 13 layar Inertia (Vue).
 * Semua data berat di-lazy-load via KepalaKeuanganApiController.
 */
class KepalaKeuanganPwaController extends Controller
{
    public function __construct(
        private readonly KepalaKeuanganBrandingService $brandingService,
    ) {}

    private function can(): array
    {
        $u = Auth::user();

        return [
            'manage_keuangan' => $u?->can('manage_keuangan') ?? false,
            'view_ledger' => $u?->can('view_ledger') ?? false,
            'manage_ledger' => $u?->can('manage_ledger') ?? false,
            'close_period' => $u?->can('close_period') ?? false,
            'approve_pencairan' => $u?->can('approve_pencairan') ?? false,
            'run_payroll' => $u?->can('run_payroll') ?? false,
            'manage_pajak' => $u?->can('manage_pajak') ?? false,
            'manage_dana_kebajikan' => $u?->can('manage_dana_kebajikan') ?? false,
            'view_laporan_pimpinan' => $u?->can('view_laporan_pimpinan') ?? false,
            'operate_pos' => $u?->can('operate_pos') ?? false,
            'setor_tabungan' => $u?->can('setor_tabungan') ?? false,
        ];
    }

    private function baseProps(): array
    {
        return [
            'can' => $this->can(),
            'userName' => Auth::user()?->name,
            'branding' => $this->brandingService->resolve(),
        ];
    }

    private function page(Request $request, string $route): Response|JsonResponse
    {
        $payload = $this->baseProps();
        return $request->expectsJson()
            ? response()->json($payload)
            : response()->file(base_path("frontend/central/out/{$route}/index.html"));
    }

    // ── 01 Beranda ──────────────────────────────────────────────

    public function beranda(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan');
    }

    // ── 02 Penerimaan ───────────────────────────────────────────

    public function tagihan(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-penerimaan-tagihan');
    }

    public function verifikasi(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-penerimaan-verifikasi');
    }

    public function loket(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-penerimaan-loket');
    }

    // ── 03 Kas Harian ───────────────────────────────────────────

    public function tabungan(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-kas-tabungan');
    }

    public function pos(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-kas-pos');
    }

    // ── 04 Pengeluaran ──────────────────────────────────────────

    public function approval(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-pengeluaran-approval');
    }

    public function payroll(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-pengeluaran-payroll');
    }

    // ── 05 Ledger ───────────────────────────────────────────────

    public function jurnal(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-ledger-jurnal');
    }

    public function anggaran(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-ledger-anggaran');
    }

    // ── 06 Pusat Laporan ────────────────────────────────────────

    public function laporan(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-laporan');
    }

    public function neracaLr(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-laporan-neraca-lr');
    }

    public function arusKas(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-laporan-arus-kas');
    }

    public function laporanOperasional(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-laporan-operasional');
    }

    public function laporanDana(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-laporan-dana');
    }

    public function laporanNeracaSaldo(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-laporan-neraca-saldo');
    }

    public function pajak(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-pajak');
    }

    public function laporanPsak109(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-laporan-psak109');
    }

    public function laporanIsak35(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-laporan-isak35');
    }

    public function rekapTahunan(Request $request): Response|JsonResponse
    {
        return $this->page($request, 'keuangan-laporan-rekap-tahunan');
    }
}
