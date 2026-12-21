<?php

namespace Modules\Akademik\Services;

use App\Models\Setting;
use App\Models\User;
use App\Services\StorageQuotaService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;
use Modules\Akademik\Models\KeputusanKenaikan;
use Modules\Akademik\Models\PeriodeAkademik;
use Modules\Kesantrian\Models\Alumni;
use Modules\Kesantrian\Models\Kelas;
use Modules\Kesantrian\Models\PermintaanPerubahanStatusSantri;
use Modules\Kesantrian\Models\Santri;
use Modules\Kesantrian\Services\SantriStatusChangeService;
use RuntimeException;

/**
 * WP-08 — Kelulusan & Mutasi.
 *
 * prosesLulus: ajukan keputusan 'lulus' yang SUDAH FINAL di sidang WP-07 ke
 * mesin approval tenant. Status, alumni, jejak status_santri, dan penempatan
 * baru berubah setelah disetujui. Riwayat nilai & penempatan tetap utuh.
 *
 * Catatan status: enum santri.status = aktif|cuti|lulus|keluar|dikeluarkan —
 * 'alumni' diwakili 'lulus' (+ baris tabel alumni), mutasi keluar diwakili
 * 'keluar' (+ jejak status_santri beralasan). Tidak ada ALTER enum.
 *
 * Syahadah: template per lembaga via Setting `akademik.template_syahadah.{lembaga_id}`
 * (fallback `.default` → bawaan) — pola SkPenugasanService (repo belum punya
 * model SuratTemplate). Nomor seri: counter race-safe per (tenant, tahun_lulus)
 * pola SuratService; format via Setting `akademik.format_nomor_syahadah`.
 */
class KelulusanService
{
    public const SETTING_FORMAT_NOMOR = 'akademik.format_nomor_syahadah';

    public const SETTING_TEMPLATE_PREFIX = 'akademik.template_syahadah.';

    public const DEFAULT_FORMAT_NOMOR = '{counter}/SYH/{lembaga}/{tahun}';

    public const DEFAULT_TEMPLATE = <<<'TXT'
SYAHADAH
Nomor: {{nomor}}

Bismillahirrahmanirrahim.

Pimpinan {{pesantren}} menyatakan bahwa:

Nama          : {{nama}}
NIS           : {{nis}}
NISN          : {{nisn}}
Tempat/Tgl Lahir : {{ttl}}

telah menyelesaikan pendidikan pada {{lembaga}} dan dinyatakan LULUS pada tahun {{tahun_lulus}}.

Semoga ilmunya bermanfaat dan menjadi bekal khidmah bagi umat.

Diterbitkan pada tanggal {{tanggal_cetak}}.

Pimpinan {{pesantren}}
TXT;

    // ------------------------------------------------------------------
    // 1) Proses kelulusan
    // ------------------------------------------------------------------

    /**
     * Ajukan permintaan kelulusan untuk keputusan 'lulus' FINAL pada satu
     * periode (opsional satu kelas asal). Status dan alumni menunggu approval.
     *
     * @return int jumlah permintaan kelulusan baru
     */
    public function prosesLulus(PeriodeAkademik $periode, ?Kelas $kelasAsal = null, ?User $actor = null): int
    {
        $this->ensureTenantContext();
        if ($actor === null || (string) $actor->tenant_id !== (string) tenancy()->tenant->getTenantKey()) {
            throw new RuntimeException('Pengguna tenant yang berwenang wajib mengajukan permintaan kelulusan.');
        }

        return DB::transaction(function () use ($periode, $kelasAsal, $actor): int {
            $keputusanLulus = KeputusanKenaikan::query()
                ->where('periode_akademik_id', $periode->id)
                ->when($kelasAsal, fn ($q) => $q->where('kelas_asal_id', $kelasAsal->id))
                ->where('keputusan', 'lulus')
                ->whereNotNull('finalized_at')
                ->lockForUpdate()
                ->get();

            $tahunLulus = (string) $periode->tanggal_akhir->year;
            $jumlah = 0;

            foreach ($keputusanLulus as $keputusan) {
                $santri = Santri::query()->lockForUpdate()->find($keputusan->santri_id);

                if (! $santri) {
                    continue;
                }

                if ($santri->status === 'lulus'
                    || Alumni::query()->where('santri_id', $santri->id)->exists()
                    || ! in_array($santri->status, ['aktif', 'cuti'], true)) {
                    continue;
                }

                $sedangMenunggu = PermintaanPerubahanStatusSantri::query()
                    ->where('santri_id', $santri->id)
                    ->where('status_asal', $santri->status)
                    ->where('status_tujuan', 'lulus')
                    ->whereHas('approvalRequests', fn ($query) => $query->where('status', 'menunggu'))
                    ->exists();
                if ($sedangMenunggu) {
                    continue;
                }

                app(SantriStatusChangeService::class)->ajukan($santri, 'lulus', [
                    'tanggal_status' => now()->toDateString(),
                    'alasan' => 'Lulus — '.$periode->nama.' ('.$periode->tahun_akademik.')',
                    'tahun_lulus' => $tahunLulus,
                    'lembaga_id' => Kelas::query()->find($keputusan->kelas_asal_id)?->lembaga_id,
                ], $actor);

                $jumlah++;
            }

            return $jumlah;
        });
    }

    // ------------------------------------------------------------------
    // 2) Syahadah — nomor seri race-safe + render template per lembaga
    // ------------------------------------------------------------------

    /**
     * Terbitkan nomor syahadah utk satu alumni (idempoten: sudah bernomor →
     * kembalikan apa adanya). Counter per (tenant, tahun_lulus) di dalam
     * transaksi + lock; partial unique index jadi backstop balapan → retry sekali.
     */
    public function generateNomorSyahadah(Alumni $alumni): Alumni
    {
        $this->ensureTenantContext();

        if ($alumni->nomor_syahadah !== null) {
            return $alumni;
        }

        $simpan = function () use ($alumni): Alumni {
            return DB::transaction(function () use ($alumni): Alumni {
                $terkunci = Alumni::query()->lockForUpdate()->findOrFail($alumni->getKey());

                if ($terkunci->nomor_syahadah !== null) {
                    return $terkunci;
                }

                // PG tak mengizinkan FOR UPDATE + agregat → lock baris urut tertinggi.
                $urut = 1 + (int) Alumni::query()
                    ->where('tahun_lulus', $terkunci->tahun_lulus)
                    ->whereNotNull('nomor_syahadah_urut')
                    ->orderByDesc('nomor_syahadah_urut')
                    ->lockForUpdate()
                    ->value('nomor_syahadah_urut');

                $terkunci->forceFill([
                    'nomor_syahadah_urut' => $urut,
                    'nomor_syahadah' => $this->formatNomorSyahadah($terkunci, $urut),
                ])->save();

                return $terkunci;
            });
        };

        try {
            return $simpan();
        } catch (QueryException $e) {
            if (in_array($e->getCode(), ['23505', '23000'], true)) {
                return $simpan(); // kalah balapan urut — retry sekali
            }
            throw $e;
        }
    }

    public function formatNomorSyahadah(Alumni $alumni, int $urut): string
    {
        $format = Setting::getTenantStringValue(self::SETTING_FORMAT_NOMOR) ?: self::DEFAULT_FORMAT_NOMOR;

        $lembaga = $alumni->lembaga?->nama ?? 'PESANTREN';
        $kodeLembaga = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', collect(explode(' ', $lembaga))
            ->map(fn (string $kata) => mb_substr($kata, 0, 1))
            ->implode('')) ?: 'PES');

        return strtr($format, [
            '{counter}' => sprintf('%03d', $urut),
            '{lembaga}' => $kodeLembaga,
            '{tahun}' => (string) $alumni->tahun_lulus,
        ]);
    }

    /** Render isi syahadah dari template per lembaga (Setting → bawaan). */
    public function renderSyahadah(Alumni $alumni): string
    {
        $alumni->loadMissing(['santri', 'lembaga']);

        $template = ($alumni->lembaga_id
            ? Setting::getTenantStringValue(self::SETTING_TEMPLATE_PREFIX.$alumni->lembaga_id)
            : null)
            ?: Setting::getTenantStringValue(self::SETTING_TEMPLATE_PREFIX.'default')
            ?: self::DEFAULT_TEMPLATE;

        $santri = $alumni->santri;

        return strtr($template, [
            '{{nomor}}' => $alumni->nomor_syahadah ?? '.../SYH/...',
            '{{nama}}' => $santri?->nama ?? '—',
            '{{nis}}' => $santri?->nis ?? '—',
            '{{nisn}}' => ($santri?->nisn ?: null) ?? '—',
            '{{nspp}}' => ($alumni->lembaga?->nomor_statistik ?: null) ?? '—',
            '{{jenjang}}' => ($alumni->lembaga?->jenjang ?: null) ?? '—',
            '{{nomor_ijazah}}' => $alumni->nomor_ijazah ?? '—',
            '{{ttl}}' => trim(($santri?->tempat_lahir ? $santri->tempat_lahir.', ' : '')
                .($santri?->tanggal_lahir?->translatedFormat('d F Y') ?? '—')),
            '{{lembaga}}' => $alumni->lembaga?->nama ?? 'pesantren ini',
            '{{tahun_lulus}}' => (string) $alumni->tahun_lulus,
            '{{tanggal_cetak}}' => now()->translatedFormat('d F Y'),
            '{{pesantren}}' => tenant('name') ?? config('app.name'),
        ]);
    }

    // ------------------------------------------------------------------
    // 4) Mutasi keluar (pindah pondok)
    // ------------------------------------------------------------------

    /**
     * Ajukan mutasi keluar. Status, riwayat, dan penempatan hanya berubah
     * sesudah permintaan disetujui oleh role tenant yang dikonfigurasi.
     *
     * $fileSurat: UploadedFile (disimpan service) ATAU string path yang sudah
     * tersimpan di disk tenant (mis. hasil FileUpload Filament).
     */
    public function mutasiKeluar(Santri $santri, string $tanggal, string $alasan, UploadedFile|string|null $fileSurat = null, ?User $actor = null): PermintaanPerubahanStatusSantri
    {
        $this->ensureTenantContext();
        if ($actor === null) {
            throw new RuntimeException('Pengguna tenant yang berwenang wajib mengajukan mutasi keluar.');
        }
        if ((string) $actor->tenant_id !== (string) tenancy()->tenant->getTenantKey() || ! $actor->can('manage_santri')) {
            throw new AuthorizationException('Pengguna tenant tidak berwenang mengajukan mutasi keluar.');
        }

        $path = is_string($fileSurat) ? ($fileSurat ?: null) : null;
        $pathDisimpanDiService = false;
        if ($fileSurat instanceof UploadedFile) {
            // Hanya pdf/jpg/png — html/svg via /_tenant-storage = stored XSS.
            $ekstensi = strtolower($fileSurat->getClientOriginalExtension());
            if (! in_array($ekstensi, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
                throw new RuntimeException('Surat mutasi harus PDF/JPG/PNG.');
            }
            $disimpan = Storage::disk(StorageQuotaService::diskName())
                ->putFile('mutasi', $fileSurat);
            if ($disimpan === false) {
                throw new RuntimeException('Arsip surat mutasi tidak dapat disimpan.');
            }
            $path = $disimpan;
            $pathDisimpanDiService = true;
        }

        try {
            return app(SantriStatusChangeService::class)->ajukan($santri, 'keluar', [
                'tanggal_status' => $tanggal,
                'alasan' => $alasan,
                'file_surat_path' => $path,
            ], $actor);
        } catch (Throwable $exception) {
            if ($pathDisimpanDiService && $path !== null) {
                Storage::disk(StorageQuotaService::diskName())->delete($path);
            }

            throw $exception;
        }
    }

    // ------------------------------------------------------------------
    // Internal
    // ------------------------------------------------------------------

    private function ensureTenantContext(): void
    {
        if (! tenancy()->initialized || tenancy()->tenant === null) {
            throw new RuntimeException('Tenant context belum aktif.');
        }
    }
}
