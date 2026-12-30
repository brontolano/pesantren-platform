<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\StafNav;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Modules\PPDB\Models\CalonSantri;
use Modules\PPDB\Models\CalonSantriDokumen;
use Modules\PPDB\Models\HasilUjian;
use Modules\PPDB\Models\JadwalUjian;
use Modules\PPDB\Services\PpdbAdmissionDecisionService;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * PWA "PPDB Panitia" — persona panitia penerimaan santri baru. Menggantikan
 * PpdbPanitiaDemoController: data nyata via Modules\PPDB\CalonSantri +
 * CalonSantriDokumen (verifikasi berkas) + PpdbAdmissionDecisionService
 * (keputusan lulus/cadangan/ditolak — sudah ada, dipakai CalonSantriResource
 * di panel admin, termasuk notifikasi WA ke wali & kunci status pasca
 * daftar-ulang).
 *
 * Gate: middleware('auth') + can:manage_ppdb — permission yang SUDAH
 * dimiliki role `panitia_ppdb` (RolesAndPermissionsSeeder) dan sudah
 * dipakai CalonSantriResource::canAccess(), bukan permission baru.
 */
class PpdbPanitiaController extends Controller
{
    public function __construct(private PpdbAdmissionDecisionService $decisionService) {}

    private const STATUS_BELUM_DIPUTUS = ['pending', 'menunggu_verifikasi', 'verifikasi_berkas', 'cadangan'];

    private function nav(): array
    {
        // Bottom-nav STANDAR mockup (Beranda/Menu/Aktivitas/Akun) - owner 2026-07-06.
        return StafNav::items();
    }

    public function beranda(): SymfonyResponse
    {
        return response()->file(base_path('frontend/central/out/ppdb-panitia/index.html'));
    }
    public function berandaData(): JsonResponse
    {
        $gelombangList = CalonSantri::query()->distinct()->orderBy('gelombang')->pluck('gelombang')->filter()->values();

        $statistik = $gelombangList->mapWithKeys(function ($g): array {
            $base = CalonSantri::where('gelombang', $g);

            return [$g => [
                'total' => (clone $base)->count(),
                'menunggu' => (clone $base)->whereIn('status_pendaftaran', self::STATUS_BELUM_DIPUTUS)->count(),
                'lulus' => (clone $base)->where('status_pendaftaran', 'lulus')->count(),
                'ditolak' => (clone $base)->where('status_pendaftaran', 'ditolak')->count(),
            ]];
        });

        return response()->json([
            'userName' => Auth::user()?->name,
            'gelombang' => $gelombangList->map(fn ($g): array => ['value' => $g, 'label' => "Gel. {$g}"])->values(),
            'statistik' => $statistik,
            'navigation' => $this->nav(),
        ]);
    }

    public function pendaftar(Request $request): SymfonyResponse
    {
        return response()->file(base_path('frontend/central/out/ppdb-panitia-pendaftar/index.html'));
    }
    public function pendaftarData(Request $request): JsonResponse
    {
        $gelombang = $request->query('gelombang');

        $query = CalonSantri::query()->with('hasilUjian');
        if ($gelombang !== null && $gelombang !== '') {
            $query->where('gelombang', $gelombang);
        }

        $pendaftar = $query->orderByDesc('created_at')->limit(200)->get()->map(fn (CalonSantri $c): array => [
            'id' => $c->id,
            'no' => $c->nomor_pendaftaran,
            'nama' => $c->nama,
            'program' => $c->program_diminati,
            'gelombang' => $c->gelombang,
            'status' => $c->status_pendaftaran,
            'asal' => $c->asal_sekolah,
            'skor' => (float) $c->hasilUjian->avg('nilai'),
        ]);

        return response()->json([
            'pendaftar' => $pendaftar,
            'navigation' => $this->nav(),
        ]);
    }

    public function detail(CalonSantri $calonSantri): SymfonyResponse
    {
        return response()->file(base_path('frontend/central/out/ppdb-panitia-detail/index.html'));
    }

    public function detailData(CalonSantri $calonSantri): JsonResponse
    {
        $calonSantri->load('hasilUjian', 'dokumen');

        return response()->json([
            'calon' => [
                'id' => $calonSantri->id,
                'no' => $calonSantri->nomor_pendaftaran,
                'nama' => $calonSantri->nama,
                'status' => $calonSantri->status_pendaftaran,
                'program' => $calonSantri->program_diminati,
                'gelombang' => $calonSantri->gelombang,
                'token' => $calonSantri->tracking_token,
                'biodata' => [
                    ['label' => 'Tanggal Lahir', 'value' => optional($calonSantri->tanggal_lahir)->translatedFormat('d F Y') ?? '—'],
                    ['label' => 'Jenis Kelamin', 'value' => $calonSantri->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki'],
                    ['label' => 'Asal Sekolah', 'value' => $calonSantri->asal_sekolah ?? '—'],
                    ['label' => 'Nama Ayah', 'value' => $calonSantri->nama_ayah ?? '—'],
                    ['label' => 'Nama Ibu', 'value' => $calonSantri->nama_ibu ?? '—'],
                    ['label' => 'No. HP Wali', 'value' => $calonSantri->no_hp_wali ?? '—'],
                    ['label' => 'Alamat', 'value' => $calonSantri->alamat ?? '—'],
                ],
                'ujian' => $calonSantri->hasilUjian->map(fn ($u): array => [
                    'label' => $u->kategori_ujian,
                    'nilai' => (float) $u->nilai,
                    'maks' => 100,
                ]),
                'dokumen' => $calonSantri->dokumen->map(fn (CalonSantriDokumen $d): array => [
                    'nama' => $d->jenis_dokumen,
                    'status' => match ($d->effectiveStatus()) {
                        CalonSantriDokumen::STATUS_VERIFIED => 'terverifikasi',
                        CalonSantriDokumen::STATUS_REJECTED => 'ditolak',
                        default => 'menunggu',
                    },
                ]),
            ],
            'navigation' => $this->nav(),
        ]);
    }

    /**
     * Catat nilai ujian calon santri — sebelumnya tak ada layar tulis di PWA
     * sama sekali (panitia harus buka HasilUjianResource di admin). Model
     * sederhana/flat, tak ada service khusus (kategori_ujian teks bebas,
     * sama seperti admin) — idempoten per (calon_santri_id, kategori_ujian).
     */
    public function nilaiUjianStore(Request $request, CalonSantri $calonSantri): RedirectResponse
    {
        $data = $request->validate([
            'kategori_ujian' => ['required', 'string', 'max:100'],
            'nilai' => ['required', 'numeric', 'min:0', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        HasilUjian::updateOrCreate(
            ['calon_santri_id' => $calonSantri->id, 'kategori_ujian' => $data['kategori_ujian']],
            ['nilai' => $data['nilai'], 'catatan' => $data['catatan'] ?? null],
        );

        return redirect()->route('tenant.ppdb-panitia.detail', $calonSantri)->with('success', 'Nilai ujian tersimpan.');
    }

    public function verifikasi(CalonSantri $calonSantri): SymfonyResponse
    {
        return response()->file(base_path('frontend/central/out/ppdb-panitia-verifikasi/index.html'));
    }
    public function verifikasiData(CalonSantri $calonSantri): JsonResponse
    {
        $calonSantri->load('dokumen');

        return response()->json([
            'calon' => [
                'id' => $calonSantri->id,
                'no' => $calonSantri->nomor_pendaftaran,
                'nama' => $calonSantri->nama,
                'program' => $calonSantri->program_diminati,
                'gelombang' => $calonSantri->gelombang,
            ],
            'dokumen' => $calonSantri->dokumen->map(fn (CalonSantriDokumen $d): array => [
                'id' => $d->id,
                'nama' => $d->jenis_dokumen,
                'berkas' => $d->file_url,
                'status' => match ($d->effectiveStatus()) {
                    CalonSantriDokumen::STATUS_VERIFIED => 'terverifikasi',
                    CalonSantriDokumen::STATUS_REJECTED => 'ditolak',
                    default => 'menunggu',
                },
            ]),
            'navigation' => $this->nav(),
        ]);
    }

    public function verifikasiDokumen(Request $request, CalonSantriDokumen $dokumen): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:verified,rejected'],
            'catatan_verifikasi' => ['nullable', 'string', 'max:255'],
        ]);

        $dokumen->update([
            'status' => $data['status'],
            'verified_at' => now(),
            'verified_by' => Auth::id(),
            'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
        ]);

        return redirect()->route('tenant.ppdb-panitia.verifikasi', $dokumen->calon_santri_id)
            ->with('success', 'Status dokumen diperbarui.');
    }

    public function keputusan(CalonSantri $calonSantri): SymfonyResponse
    {
        return response()->file(base_path('frontend/central/out/ppdb-panitia-keputusan/index.html'));
    }
    public function keputusanData(CalonSantri $calonSantri): JsonResponse
    {
        $calonSantri->load('hasilUjian', 'dokumen');

        $dokumenLengkap = $calonSantri->dokumen->isNotEmpty()
            && $calonSantri->dokumen->every(fn (CalonSantriDokumen $d): bool => $d->isVerified());

        return response()->json([
            'calon' => [
                'id' => $calonSantri->id,
                'no' => $calonSantri->nomor_pendaftaran,
                'nama' => $calonSantri->nama,
                'program' => $calonSantri->program_diminati,
                'gelombang' => $calonSantri->gelombang,
                'asal' => $calonSantri->asal_sekolah,
                'dokumenLengkap' => $dokumenLengkap,
                'ujian' => $calonSantri->hasilUjian->map(fn ($u): array => [
                    'label' => $u->kategori_ujian,
                    'nilai' => (float) $u->nilai,
                ]),
                'rataRata' => (float) $calonSantri->hasilUjian->avg('nilai'),
                'statusSaatIni' => $calonSantri->status_pendaftaran,
                'terkunci' => $calonSantri->santri_id !== null || $calonSantri->status_pendaftaran === 'registrasi_ulang',
            ],
            'opsiKeputusan' => [
                ['value' => 'lulus', 'label' => 'Lulus', 'tone' => 'emerald'],
                ['value' => 'cadangan', 'label' => 'Cadangan', 'tone' => 'amber'],
                ['value' => 'ditolak', 'label' => 'Ditolak', 'tone' => 'rose'],
            ],
            'navigation' => $this->nav(),
        ]);
    }

    public function simpanKeputusan(Request $request, CalonSantri $calonSantri): RedirectResponse
    {
        $data = $request->validate([
            'status_pendaftaran' => ['required', 'in:lulus,cadangan,ditolak'],
            'catatan_keputusan' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->decisionService->decide($calonSantri, $data);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['status_pendaftaran' => $e->getMessage()]);
        }

        return redirect()->route('tenant.ppdb-panitia.hasil')->with('success', 'Keputusan tersimpan.');
    }

    /**
     * Jadwal ujian PPDB — sebelumnya tak ada layar PWA sama sekali (panitia
     * harus buka JadwalUjianResource di admin). Model flat sederhana, tak
     * ada service khusus.
     */
    public function jadwalUjian(): SymfonyResponse
    {
        return response()->file(base_path('frontend/central/out/ppdb-panitia-jadwal/index.html'));
    }
    public function jadwalUjianData(): JsonResponse
    {
        $jadwal = JadwalUjian::orderBy('tanggal')->orderBy('waktu_mulai')->get()
            ->map(fn (JadwalUjian $j): array => [
                'id' => $j->id,
                'kategori_ujian' => $j->kategori_ujian,
                'tanggal' => optional($j->tanggal)->translatedFormat('d M Y'),
                'waktu_mulai' => $j->waktu_mulai,
                'waktu_selesai' => $j->waktu_selesai,
                'ruang' => $j->ruang,
                'keterangan' => $j->keterangan,
            ]);

        return response()->json(['jadwal' => $jadwal]);
    }

    public function jadwalUjianStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kategori_ujian' => ['required', 'string', 'max:100'],
            'tanggal' => ['required', 'date'],
            'waktu_mulai' => ['required'],
            'waktu_selesai' => ['nullable'],
            'ruang' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        JadwalUjian::create($data);

        return back()->with('success', 'Jadwal ujian dibuat.');
    }

    public function hasil(): SymfonyResponse
    {
        return response()->file(base_path('frontend/central/out/ppdb-panitia-hasil/index.html'));
    }
    public function hasilData(): JsonResponse
    {
        $hasil = CalonSantri::whereIn('status_pendaftaran', ['lulus', 'cadangan', 'ditolak'])
            ->orderByDesc('tanggal_keputusan')
            ->limit(100)
            ->get()
            ->map(fn (CalonSantri $c): array => [
                'id' => $c->id,
                'no' => $c->nomor_pendaftaran,
                'nama' => $c->nama,
                'program' => $c->program_diminati,
                'keputusan' => $c->status_pendaftaran,
                'token' => $c->tracking_token,
                'tanggal' => optional($c->tanggal_keputusan)->translatedFormat('d M Y') ?? '—',
            ]);

        return response()->json(['hasil' => $hasil]);
    }
}
