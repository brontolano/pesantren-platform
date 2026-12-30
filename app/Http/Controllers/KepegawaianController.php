<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\StafNav;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Payroll\Models\Cuti;
use Modules\Payroll\Models\Employee;
use Modules\Payroll\Models\PresensiStaf;
use Modules\Payroll\Models\SlipGaji;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * PWA "Kepegawaian" — menggantikan KepegawaianDemoController (data dummy
 * inline). Data nyata via model Modules\Payroll yang SUDAH dipakai panel
 * admin (EmployeeResource/CutiResource/PresensiStafResource/SlipGajiResource
 * — Modules/Payroll/app/Filament/Resources/*): tak ada logika/skema baru.
 *
 * Gate: middleware('auth') + can:run_payroll — permission yang SUDAH
 * dimiliki role `petugas_payroll` (RolesAndPermissionsSeeder) dan dipakai
 * SEMUA resource Payroll di atas via shouldRegisterNavigation()/canAccess().
 * `petugas_payroll` sebelumnya TIDAK punya beranda PWA apa pun di
 * AppLauncher::STAFF_APPS (tidak match tile mana pun) — jadi tile baru ini
 * BUKAN duplikat/dead-code, ia mengisi kekosongan.
 *
 * Cakupan (jujur, tanpa fitur baru):
 * - Beranda: ringkasan jumlah pegawai aktif, kontrak akan berakhir (<=60 hari,
 *   dari Employee.tanggal_selesai — kolom yang SUDAH ada), slip periode terbaru.
 * - Pegawai: daftar & detail dari Employee (+ jabatanAktif() via PenugasanPegawai
 *   yang SUDAH ada).
 * - Absensi: daftar presensi staf HARI INI dari PresensiStaf (model nyata,
 *   sudah dipakai PresensiStafResource) — read-only (pencatatan tetap di admin).
 * - Slip: daftar SlipGaji tenant (read-only) — sama dgn SlipGajiResource,
 *   TIDAK menduplikasi mesin hitung PayrollService.
 * - Cuti: daftar pengajuan Cuti (read-only, status Approvable) — sama dgn
 *   CutiResource. TIDAK ada aksi setujui/tolak baru di sini: itu tetap di
 *   panel admin (Approvable/F1 approval workflow) agar tak menduplikasi alur
 *   approval lintas-modul yang sudah ada.
 */
class KepegawaianController extends Controller
{
    private function nav(): array
    {
        // Bottom-nav STANDAR mockup (Beranda/Menu/Aktivitas/Akun) - owner 2026-07-06.
        return StafNav::items();
    }

    public function beranda(): SymfonyResponse
    {
        $path = base_path('frontend/central/out/kepegawaian/index.html');

        abort_unless(is_file($path), 503, 'Frontend Kepegawaian belum tersedia.');

        return response()->file($path);
    }

    public function berandaData(): JsonResponse
    {
        $kontrakSegera = Employee::query()
            ->where('aktif', true)
            ->whereNotNull('tanggal_selesai')
            ->whereDate('tanggal_selesai', '>=', now()->toDateString())
            ->whereDate('tanggal_selesai', '<=', now()->addDays(60)->toDateString())
            ->orderBy('tanggal_selesai')
            ->limit(5)
            ->get()
            ->map(fn (Employee $e): array => [
                'nama' => $e->nama,
                'jabatan' => $e->jabatanAktif()?->nama ?? $e->jabatan,
                'sisa_hari' => (int) now()->startOfDay()->diffInDays($e->tanggal_selesai, false),
                'berakhir' => $e->tanggal_selesai?->translatedFormat('d M Y'),
            ])
            ->values();

        $periodeTerbaru = SlipGaji::query()->max('periode');

        return response()->json([
            'userName' => Auth::user()?->name,
            'stats' => [
                'pegawai_aktif' => Employee::query()->where('aktif', true)->count(),
                'slip_periode_terbaru' => $periodeTerbaru,
                'kontrak_segera' => $kontrakSegera->count(),
                'cuti_menunggu' => Cuti::query()->where('status', 'diajukan')->count(),
            ],
            'kontrakSegera' => $kontrakSegera,
        ]);
    }

    public function pegawai(): SymfonyResponse
    {
        $path = base_path('frontend/central/out/kepegawaian-pegawai/index.html');

        abort_unless(is_file($path), 503, 'Frontend data pegawai belum tersedia.');

        return response()->file($path);
    }

    public function pegawaiData(): JsonResponse
    {
        $pegawai = Employee::query()
            ->orderBy('nama')
            ->get()
            ->map(fn (Employee $e): array => [
                'id' => $e->id,
                'nama' => $e->nama,
                'nip' => $e->nip,
                'jabatan' => $e->jabatanAktif()?->nama ?? $e->jabatan,
                'status_kepegawaian' => Employee::labelStatusKepegawaian($e->status_kepegawaian),
                'aktif' => $e->aktif,
            ])
            ->values();

        return response()->json(['pegawai' => $pegawai]);
    }

    public function detailPegawai(int $id): SymfonyResponse
    {
        $path = base_path('frontend/central/out/kepegawaian-detail/index.html');

        abort_unless(is_file($path), 503, 'Frontend detail pegawai belum tersedia.');

        return response()->file($path);
    }

    public function detailPegawaiData(int $id): JsonResponse
    {
        $pegawai = Employee::with(['penugasan.jabatan', 'penugasan.lembaga', 'sertifikasi'])->findOrFail($id);

        return response()->json([
            'pegawai' => [
                'id' => $pegawai->id,
                'nama' => $pegawai->nama,
                'nip' => $pegawai->nip,
                'nik' => $pegawai->nik,
                'jabatan' => $pegawai->jabatanAktif()?->nama ?? $pegawai->jabatan,
                'status_kepegawaian' => Employee::labelStatusKepegawaian($pegawai->status_kepegawaian),
                'aktif' => $pegawai->aktif,
                'tanggal_masuk' => $pegawai->tanggal_masuk?->translatedFormat('d M Y'),
                'tanggal_selesai' => $pegawai->tanggal_selesai?->translatedFormat('d M Y'),
                'pendidikan_terakhir' => $pegawai->pendidikan_terakhir,
            ],
            'penugasan' => $pegawai->penugasan
                ->map(fn ($p): array => [
                    'jabatan' => $p->jabatan?->nama,
                    'lembaga' => $p->lembaga?->nama,
                    'nomor_sk' => $p->nomor_sk,
                    'tanggal_mulai' => $p->tanggal_mulai?->translatedFormat('d M Y'),
                    'aktif' => $p->tanggal_selesai === null,
                ])
                ->values(),
        ]);
    }

    public function absensi(): SymfonyResponse
    {
        $path = base_path('frontend/central/out/kepegawaian-absensi/index.html');

        abort_unless(is_file($path), 503, 'Frontend absensi belum tersedia.');

        return response()->file($path);
    }

    public function absensiData(): JsonResponse
    {
        $hariIni = PresensiStaf::with('employee')
            ->whereDate('tanggal', now()->toDateString())
            ->get();

        return response()->json([
            'ringkasan' => [
                'hadir' => $hariIni->where('status', 'hadir')->count(),
                'izin' => $hariIni->where('status', 'izin')->count(),
                'alpa' => $hariIni->where('status', 'alpa')->count(),
            ],
            'absensi' => $hariIni
                ->map(fn (PresensiStaf $p): array => [
                    'nama' => $p->employee?->nama ?? '—',
                    'jabatan' => $p->employee?->jabatanAktif()?->nama ?? $p->employee?->jabatan,
                    'status' => $p->status,
                    'jam' => $p->jam_masuk ?? '—',
                ])
                ->values(),
        ]);
    }

    public function slip(): SymfonyResponse
    {
        $path = base_path('frontend/central/out/kepegawaian-slip/index.html');

        abort_unless(is_file($path), 503, 'Frontend slip gaji belum tersedia.');

        return response()->file($path);
    }

    public function slipData(): JsonResponse
    {
        $periode = SlipGaji::query()->max('periode');

        $slip = SlipGaji::with('ptk')
            ->when($periode, fn ($q) => $q->where('periode', $periode))
            ->orderByDesc('id')
            ->get()
            ->map(fn (SlipGaji $s): array => [
                'id' => $s->id,
                'nama' => $s->ptk?->name ?? '—',
                'status' => $s->status,
                'bruto' => (float) $s->bruto,
                'tunjangan' => (float) $s->tunjangan,
                'potongan' => (float) ($s->potongan_cuti + $s->potongan_kasbon + $s->pph21_dipotong + $s->bpjs_dipotong),
                'neto' => (float) $s->neto,
            ])
            ->values();

        return response()->json([
            'can' => ['proses_payroll' => (bool) Auth::user()?->can('run_payroll')],
            'periode' => $periode,
            'slip' => $slip->values(),
        ]);
    }

    public function cuti(): SymfonyResponse
    {
        return response()->file(base_path('frontend/central/out/kepegawaian-cuti/index.html'));
    }

    public function cutiData(): JsonResponse
    {
        $pengajuan = Cuti::with('employee')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (Cuti $c): array => [
                'id' => $c->id,
                'nama' => $c->employee?->nama ?? '—',
                'jabatan' => $c->employee?->jabatanAktif()?->nama ?? $c->employee?->jabatan,
                'jenis' => Cuti::JENIS[$c->jenis] ?? $c->jenis,
                'tanggal_mulai' => $c->tanggal_mulai?->translatedFormat('d M Y'),
                'tanggal_selesai' => $c->tanggal_selesai?->translatedFormat('d M Y'),
                'durasi' => $c->jumlah_hari,
                'alasan' => $c->alasan,
                'status' => $c->status,
            ])
            ->values();

        return response()->json(['pengajuan' => $pengajuan]);
    }
}
