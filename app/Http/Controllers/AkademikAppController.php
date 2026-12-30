<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Modules\Akademik\Models\PresensiSantri;
use Modules\Kesantrian\Models\Alumni;
use Modules\Kesantrian\Models\Kelas;

/**
 * PWA native "Akademik" (alur linear menu staf HP): Kelas (view + isi kelas)
 * dan Rekap Presensi Santri (view per tanggal). Data & gerbang izin = SAMA
 * dengan KelasResource/PresensiSantriResource panel (view_akademik dkk) —
 * permukaan baca versi PWA, tanpa logika baru. Input presensi tetap di
 * PWA Guru (/guru/presensi — default hadir), bukan diduplikasi di sini.
 */
class AkademikAppController extends Controller
{
    public function kelas(): SymfonyResponse
    {
        $page = base_path('frontend/central/out/akademik-kelas/index.html');
        abort_unless(is_file($page), 503, 'Next.js akademik-kelas export is missing.');

        return response(file_get_contents($page))->header('Cache-Control', 'private, no-store');
    }

    public function kelasData(): JsonResponse
    {
        $daftar = Kelas::query()
            ->withCount('santri')
            ->with('waliKelas:id,name')
            ->orderBy('nama_kelas')
            ->limit(100)
            ->get()
            ->map(fn (Kelas $k): array => [
                'id' => $k->id,
                'nama' => $k->nama_kelas,
                'tingkat' => $k->tingkat,
                'jurusan' => $k->jurusan,
                'kapasitas' => $k->capacity,
                'jumlah' => $k->santri_count,
                'wali' => $k->waliKelas?->name,
            ])->values()->all();

        return response()->json(['daftar' => $daftar]);
    }

    /** Isi kelas (detail): daftar santri satu kelas. */
    public function kelasDetail(Kelas $kelas): SymfonyResponse
    {
        $page = base_path('frontend/central/out/akademik-kelas-detail/index.html');
        abort_unless(is_file($page), 503, 'Next.js akademik-kelas-detail export is missing.');

        return response(file_get_contents($page))->header('Cache-Control', 'private, no-store');
    }

    public function kelasDetailData(Kelas $kelas): JsonResponse
    {
        return response()->json([
            'kelas' => [
                'id' => $kelas->id,
                'nama' => $kelas->nama_kelas,
                'tingkat' => $kelas->tingkat,
                'wali' => $kelas->waliKelas?->name,
            ],
            'santri' => $kelas->santri()->orderBy('nama')->get(['id', 'nis', 'nama', 'status'])
                ->map(fn ($s) => ['id' => $s->id, 'nis' => $s->nis, 'nama' => $s->nama, 'status' => $s->status])
                ->values()->all(),
        ]);
    }

    /** Alumni (view) — gate route terpisah can:view_alumni (sama AlumniResource). */
    public function alumni(): SymfonyResponse
    {
        $page = base_path('frontend/central/out/akademik-alumni/index.html');
        abort_unless(is_file($page), 503, 'Next.js akademik-alumni export is missing.');

        return response(file_get_contents($page))->header('Cache-Control', 'private, no-store');
    }

    public function alumniData(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $daftar = Alumni::query()
            ->with(['santri:id,nis,nama', 'lembaga:id,nama'])
            ->when($q !== '', fn ($b) => $b->whereHas('santri', fn ($s) => $s->where('nama', 'ilike', "%{$q}%")))
            ->orderByDesc('tahun_lulus')
            ->limit(100)
            ->get()
            ->map(fn ($a): array => [
                'id' => $a->id,
                'nama' => $a->santri?->nama,
                'nis' => $a->santri?->nis,
                'tahun' => $a->tahun_lulus,
                'lembaga' => $a->lembaga?->nama,
                'lanjutan' => $a->status_lanjutan,
            ])->values()->all();

        return response()->json(['daftar' => $daftar, 'q' => $q]);
    }

    /** Rekap presensi santri per tanggal (default hari ini). */
    public function presensi(Request $request): SymfonyResponse
    {
        $page = base_path('frontend/central/out/akademik-presensi/index.html');
        abort_unless(is_file($page), 503, 'Next.js akademik-presensi export is missing.');
        return response(file_get_contents($page))->header('Cache-Control', 'private, no-store');
    }

    public function presensiData(Request $request): JsonResponse
    {
        $tanggal = (string) $request->query('tanggal', now()->toDateString());

        $rows = PresensiSantri::query()
            ->with(['santri:id,nis,nama', 'kelas:id,nama_kelas'])
            ->whereDate('tanggal', $tanggal)
            ->orderBy('kelas_id')
            ->limit(500)
            ->get();

        $ringkas = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
        foreach ($rows as $r) {
            if (isset($ringkas[$r->status])) {
                $ringkas[$r->status]++;
            }
        }

        return response()->json([
            'tanggal' => $tanggal,
            'ringkas' => $ringkas,
            'rows' => $rows->map(fn (PresensiSantri $p): array => [
                'id' => $p->id,
                'nis' => $p->santri?->nis,
                'nama' => $p->santri?->nama,
                'kelas' => $p->kelas?->nama_kelas,
                'status' => $p->status,
            ])->values()->all(),
        ]);
    }
}
