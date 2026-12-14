<?php

namespace App\Filament\Pages;

use App\Models\Tenant;
use App\Models\ModuleRegistry;
use App\Models\Setting;
use App\Models\TenantModule;
use App\Services\ModuleService;
use App\Support\ModuleRecommendationRegistry;
use App\Support\ModuleSetupMap;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * Pusat Modul — "toko fitur" self-installer (panel TENANT).
 *
 * Super admin pesantren MEMASANG fitur (modul released) satu per satu, dipandu
 * wizard yang sudah ada (SetupUnit). Navigasi hanya menampilkan modul yang SIAP;
 * di sinilah modul "tersedia / perlu disiapkan" hidup sebelum muncul di menu.
 *
 * Pemisahan wewenang (resolusi blocker platform-only): GRANT/izin paket tetap di
 * panel platform (AktivasiModulTenant); PASANG/aktif ada di sini, digerbang
 * permission manage_modules + isTenantStaff, hanya menulis tenant sendiri.
 *
 * JEBAKAN: panel tenant = koneksi default tenant, tetapi tenant_modules CENTRAL →
 * SEMUA tulis dibungkus tenancy()->central().
 */
class PusatModul extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-squares-plus';

    protected static ?string $navigationLabel = 'Pusat Modul';

    protected static string|\UnitEnum|null $navigationGroup = 'Fitur Pesantren';

    protected static ?int $navigationSort = -10;

    protected static ?string $title = 'Pusat Modul — Pilih Fitur Pesantren';

    protected string $view = 'filament.pages.pusat-modul';

    /** Alasan terakhir ketika pemasangan diblokir sebelum menyentuh central DB. */
    private ?string $installBlockReason = null;

    /** Penjelasan awam tiap fitur (1 kalimat). */
    private const DESKRIPSI = [
        'ppdb' => 'Penerimaan santri baru: formulir pendaftaran online, seleksi, & pengumuman.',
        'portal_wali' => 'Wali pantau tagihan, tabungan, & perkembangan anak lewat HP.',
        'akademik' => 'Lembaga, kelas, mata pelajaran, jadwal, nilai, & rapor.',
        'asrama' => 'Blok/kamar, penempatan santri, & presensi asrama.',
        'tahfidz' => 'Halaqah, setoran hafalan, & munaqasyah.',
        'kesehatan' => 'UKS: stok obat, rekam pemeriksaan, & konseling.',
        'kegiatan' => 'Agenda kegiatan & perizinan santri.',
        'mutu' => 'Sasaran & rapor mutu pesantren (SYAMIL).',
        'ledger' => 'Buku besar akuntansi (double-entry) untuk laporan keuangan.',
        'pajak' => 'Perhitungan & laporan pajak.',
        'payroll' => 'Gaji/bisyaroh pegawai & guru.',
        'pembiayaan' => 'Aset & inventaris pesantren.',
        'pengadaan' => 'Pembelian, stok, & supplier.',
        'crm' => 'Funnel/pipeline calon santri (PPDB) + penawaran (quotation).',
        'koperasi' => 'Koperasi/POS: stok barang, lokasi gudang, batch & kedaluwarsa.',
        'file_storage' => 'Penyimpanan dokumen dan media pesantren sesuai kapasitas layanan.',
        'ai' => 'Asisten AI berbasis konten pengetahuan pesantren yang disetujui pengurus.',
    ];

    /** Pengguna utama agar katalog tidak hanya memakai nama teknis modul. */
    private const PENGGUNA_UTAMA = [
        'ppdb' => 'Panitia PPDB dan admin pesantren',
        'portal_wali' => 'Admin pesantren dan wali santri',
        'akademik' => 'Kepala madrasah, guru, dan admin akademik',
        'asrama' => 'Pengasuh, musyrif, dan admin pesantren',
        'tahfidz' => 'Ustadz tahfidz dan pengasuh',
        'kesehatan' => 'Petugas UKS dan admin pesantren',
        'kegiatan' => 'Panitia kegiatan dan pengasuh',
        'mutu' => 'Tim penjaminan mutu dan pimpinan',
        'ledger' => 'Bendahara dan akuntan pesantren',
        'pajak' => 'Bendahara dan petugas pajak',
        'payroll' => 'Bendahara dan admin kepegawaian',
        'pembiayaan' => 'Pengurus sarana dan bendahara',
        'pengadaan' => 'Petugas pengadaan dan gudang',
        'crm' => 'Panitia PPDB dan tim penerimaan',
        'koperasi' => 'Pengelola koperasi dan gudang',
        'file_storage' => 'Admin pesantren dan pengelola dokumen',
        'ai' => 'Admin konten pengetahuan dan pimpinan',
    ];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return Filament::getCurrentPanel()?->getId() === 'tenant'
            && $user !== null
            && $user->isTenantStaff()              // hanya staf tenant (defense-in-depth)
            && $user->can('manage_modules');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function getViewData(): array
    {
        $svc = app(ModuleService::class);
        $tenant = tenancy()->initialized ? tenant() : null;
        $rekomendasi = ModuleRecommendationRegistry::untukTenantSaatIni();

        $inti = [];
        $aktif = [];
        $perluDisiapkan = [];
        $disarankan = [];
        $lainnya = [];
        $belumDidukung = [];

        foreach (ModuleRegistry::query()->orderBy('sort')->get() as $m) {
            if ($m->is_core) {
                $inti[] = ['key' => $m->key, 'label' => $m->label];

                continue;
            }

            $status = $svc->moduleStatus($m->key, $tenant);

            $kartu = [
                'key' => $m->key,
                'label' => $m->label,
                'deskripsi' => self::DESKRIPSI[$m->key] ?? '',
                'pengguna' => self::PENGGUNA_UTAMA[$m->key] ?? null,
                'unit' => ModuleSetupMap::unit($m->key),
                'setupUrl' => $this->setupUrl($m->key),
                'progress' => $this->langkahProgress($m->key),
                'prasyarat' => $this->labelPrasyarat($m->key),
                'dampak' => $this->dampakPemasangan($m->key, $tenant, $svc, $status),
                'direkomendasikan' => in_array($m->key, $rekomendasi, true),
            ];

            match ($status) {
                ModuleService::STATUS_READY => $aktif[] = $kartu,
                ModuleService::STATUS_INSTALLED => $perluDisiapkan[] = $kartu,
                ModuleService::STATUS_LOCKED => $belumDidukung[] = $kartu,
                default => $kartu['direkomendasikan'] ? $disarankan[] = $kartu : $lainnya[] = $kartu,
            };
        }

        return [
            'inti' => $inti,
            'aktif' => $aktif,
            'perluDisiapkan' => $perluDisiapkan,
            'disarankan' => $disarankan,
            'lainnya' => $lainnya,
            'belumDidukung' => $belumDidukung,
        ];
    }

    /** Tombol header: pasang sekaligus semua modul yang disarankan (+ prasyaratnya). */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('modeSalaf')
                ->label('Terapkan Mode Salaf')
                ->icon('heroicon-o-moon')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Terapkan Mode Salaf?')
                ->modalDescription(fn (): string => $this->ringkasanModeSalaf())
                ->modalSubmitActionLabel('Ya, terapkan Mode Salaf')
                ->action(fn () => $this->terapkanModeSalaf()),
            Action::make('pasangDisarankan')
                ->label('Pasang Semua yang Disarankan')
                ->icon('heroicon-o-sparkles')
                ->color('primary')
                ->visible(fn (): bool => $this->adaDisarankanTersedia())
                ->requiresConfirmation()
                ->modalHeading('Pasang fitur yang disarankan')
                ->modalDescription(fn (): string => $this->ringkasanPemasanganDisarankan())
                ->modalSubmitActionLabel('Ya, pasang semua')
                ->action(fn () => $this->pasangDisarankan()),
        ];
    }

    /** Pasang satu fitur (dipanggil dari kartu via wire:click + wire:confirm). */
    public function pasang(string $module): void
    {
        $this->pastikanBoleh();

        $dipasang = $this->installModules([$module]);

        if ($this->installBlockReason !== null) {
            Notification::make()
                ->title('Fitur belum bisa dipasang')
                ->body($this->installBlockReason)
                ->warning()
                ->send();

            return;
        }

        if ($dipasang === []) {
            Notification::make()->title('Fitur sudah terpasang.')->info()->send();

            return;
        }

        // Bila modul utama masih perlu langkah setup → antar ke wizard.
        if (! ModuleSetupMap::ready($module) && ($url = $this->setupUrl($module)) !== null) {
            Notification::make()
                ->title('Fitur dipasang 🎉')
                ->body('Sekarang lengkapi datanya supaya siap dipakai.')
                ->success()
                ->send();

            $this->redirect($url);

            return;
        }

        Notification::make()
            ->title('Fitur dipasang & siap dipakai 🎉')
            ->body('Menunya kini muncul di navigasi.')
            ->success()
            ->send();

        $this->redirect(static::getUrl());
    }

    /** Pasang semua modul yang disarankan & belum terpasang. */
    public function pasangDisarankan(): void
    {
        $this->pastikanBoleh();

        $svc = app(ModuleService::class);
        $tenant = tenancy()->initialized ? tenant() : null;

        $target = array_values(array_filter(
            ModuleRecommendationRegistry::untukTenantSaatIni(),
            fn (string $k): bool => $svc->moduleStatus($k, $tenant) === ModuleService::STATUS_AVAILABLE,
        ));

        $dipasang = $this->installModules($target);

        if ($this->installBlockReason !== null) {
            Notification::make()
                ->title('Sebagian prasyarat belum tersedia')
                ->body($this->installBlockReason)
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title(count($dipasang).' fitur dipasang')
            ->body('Lengkapi data tiap fitur agar siap dipakai (lihat kartu "Perlu dilengkapi").')
            ->success()
            ->send();

        $this->redirect(static::getUrl());
    }

    /**
     * Mode Salaf (issue #331) — preset minimalis: nyalakan modul inti pesantren
     * salaf, matikan SEMUA modul lanjutan lain. Idempoten; modul yang dimatikan
     * tetap bisa dipasang lagi kapan saja dari halaman ini (data tak dihapus).
     */
    public function terapkanModeSalaf(): void
    {
        $this->pastikanBoleh();

        [$nyalakan, $matikan] = $this->rencanaModeSalaf();

        $dipasang = $this->installModules($nyalakan);

        if ($this->installBlockReason !== null) {
            Notification::make()
                ->title('Mode Salaf belum bisa diterapkan')
                ->body($this->installBlockReason)
                ->warning()
                ->send();

            return;
        }

        if ($matikan !== []) {
            $tid = tenant('id');
            // JEBAKAN: tenant_modules = tabel CENTRAL → wajib tenancy()->central().
            tenancy()->central(function () use ($tid, $matikan): void {
                TenantModule::query()
                    ->where('tenant_id', $tid)
                    ->whereIn('module_name', $matikan)
                    ->update(['is_active' => false, 'updated_at' => now()]);
            });
            app()->forgetInstance('__active_modules_'.$tid);
            app()->forgetInstance('__configured_modules_'.$tid);
        }

        // Selaraskan arketipe rekomendasi (Setting tenant, aman ditulis dari panel tenant).
        try {
            Setting::updateOrCreate(['key' => 'setup.preset'], ['value' => ['text' => 'salafiyah-kecil']]);
        } catch (\Throwable) {
            // settings belum siap → rekomendasi pakai fallback; bukan penghalang.
        }

        if ($dipasang === [] && $matikan === []) {
            Notification::make()
                ->title('Sudah dalam Mode Salaf')
                ->body('Tidak ada yang perlu diubah.')
                ->info()
                ->send();

            return;
        }

        Notification::make()
            ->title('Mode Salaf diterapkan 🎉')
            ->body(count($dipasang).' fitur dinyalakan, '.count($matikan).' fitur lanjutan disembunyikan. Semua bisa diaktifkan lagi dari halaman ini.')
            ->success()
            ->send();

        $this->redirect(static::getUrl());
    }

    /**
     * Rencana Mode Salaf: [modul yang akan dinyalakan, modul aktif yang akan dimatikan].
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    private function rencanaModeSalaf(): array
    {
        $svc = app(ModuleService::class);
        $tenant = tenancy()->initialized ? tenant() : null;

        $nyalakan = [];
        $matikan = [];

        foreach (ModuleRegistry::query()->where('is_core', false)->orderBy('sort')->get() as $m) {
            $status = $svc->moduleStatus($m->key, $tenant);
            $target = in_array($m->key, ModuleRecommendationRegistry::MODE_SALAF_ON, true);

            if ($target && $status === ModuleService::STATUS_AVAILABLE) {
                $nyalakan[] = $m->key;
            } elseif (! $target && in_array($status, [ModuleService::STATUS_INSTALLED, ModuleService::STATUS_READY], true)) {
                $matikan[] = $m->key;
            }
        }

        return [$nyalakan, $matikan];
    }

    /** Ringkasan awam untuk modal konfirmasi Mode Salaf. */
    private function ringkasanModeSalaf(): string
    {
        [$nyalakan, $matikan] = $this->rencanaModeSalaf();
        $label = fn (array $keys): string => $keys === []
            ? '—'
            : ModuleRegistry::query()->whereIn('key', $keys)->orderBy('sort')->pluck('label')->implode(', ');

        return 'Paket ramping untuk pesantren salaf: hanya menu inti yang tampil. '
            .'Dinyalakan: '.$label($nyalakan).'. '
            .'Disembunyikan: '.$label($matikan).'. '
            .'Fitur yang disembunyikan TIDAK dihapus — datanya aman & bisa diaktifkan lagi kapan saja dari halaman ini.';
    }

    /** Nonaktifkan fitur (reversible — data TIDAK dihapus). */
    public function nonaktif(string $module): void
    {
        $this->pastikanBoleh();

        $svc = app(ModuleService::class);
        if ($svc->isCore($module)) {
            Notification::make()->title('Modul inti tak bisa dimatikan.')->warning()->send();

            return;
        }

        $tid = tenant('id');
        tenancy()->central(function () use ($tid, $module): void {
            $row = TenantModule::query()
                ->where('tenant_id', $tid)
                ->where('module_name', $module)
                ->first();
            if ($row !== null) {
                $row->forceFill(['is_active' => false])->save();
            }
        });

        app()->forgetInstance('__active_modules_'.$tid);

        Notification::make()
            ->title('Fitur dinonaktifkan')
            ->body('Menunya disembunyikan. Datanya tetap aman — bisa diaktifkan lagi kapan saja.')
            ->success()
            ->send();

        $this->redirect(static::getUrl());
    }

    /**
     * Tulis aktivasi modul + prasyaratnya (resolusi topologis) ke CENTRAL.
     * Mengembalikan daftar key yang BARU dipasang (yang sebelumnya tak aktif).
     *
     * @param  list<string>  $modules
     * @return list<string>
     */
    private function installModules(array $modules): array
    {
        $this->installBlockReason = null;

        $svc = app(ModuleService::class);
        $tenant = tenancy()->initialized ? tenant() : null;

        // Susun urutan: prasyarat dulu, lalu modul (anti-siklus).
        $urut = [];
        foreach ($modules as $m) {
            $this->resolveDeps($m, $urut);
        }

        // Validasi seluruh rantai dependency sebelum menulis satu pun baris.
        // Sebelumnya dependency yang hilang/terkunci dilewati, lalu modul utama
        // tetap aktif dan meninggalkan status yang tidak dapat dipakai tenant.
        $blocked = [];
        foreach ($urut as $k) {
            if ($svc->isCore($k)) {
                continue;
            }

            if (! $svc->isRegistered($k)) {
                $blocked[] = $k.' belum tersedia di katalog platform';

                continue;
            }

            if ($svc->moduleStatus($k, $tenant) === ModuleService::STATUS_LOCKED) {
                $blocked[] = $this->moduleLabel($k).' belum diizinkan untuk tenant ini';
            }
        }

        if ($blocked !== []) {
            $this->installBlockReason = 'Pemasangan dibatalkan: '.implode('; ', $blocked).'.';

            return [];
        }

        // Hitung kesiapan instan SEBELUM masuk central() (UnitSetupRegistry baca DB tenant).
        $instan = [];
        $baru = [];
        foreach ($urut as $k) {
            if ($svc->isCore($k) || ! $svc->isRegistered($k)) {
                continue; // inti/tak terdaftar tak perlu dipasang
            }
            // Jangan pasang modul TERKUNCI (development utk tenant non-dev / di luar
            // paket) — cegah baris orphan yang auto-aktif saat modul dipromosikan.
            if ($svc->moduleStatus($k, $tenant) === ModuleService::STATUS_LOCKED) {
                continue;
            }
            $sudahAktif = $tenant !== null && $svc->isEnabledForTenant($k, $tenant->getKey());
            if (! $sudahAktif) {
                $baru[] = $k;
            }
            $instan[$k] = ModuleSetupMap::ready($k);
        }

        if ($baru === []) {
            return [];
        }

        $tid = tenant('id');
        tenancy()->central(function () use ($baru, $instan, $tid): void {
            foreach ($baru as $k) {
                $row = TenantModule::firstOrNew(['tenant_id' => $tid, 'module_name' => $k]);
                $row->is_active = true;
                if ($row->installed_at === null) {
                    $row->installed_at = now();
                }
                // Modul tanpa langkah wajib → tandai siap langsung (1 klik).
                if (($instan[$k] ?? false) && $row->configured_at === null) {
                    $row->configured_at = now();
                }
                $row->save();
            }
        });

        // Buang cache set modul (baca-setelah-tulis konsisten tanpa andalkan redirect).
        app()->forgetInstance('__active_modules_'.$tid);
        app()->forgetInstance('__configured_modules_'.$tid);

        return $baru;
    }

    private function moduleLabel(string $module): string
    {
        return (string) (ModuleRegistry::query()->where('key', $module)->value('label') ?? $module);
    }

    /**
     * Kumpulkan prasyarat (DFS) → modul, urut prasyarat duluan. Anti-siklus via $acc.
     *
     * @param  list<string>  $acc
     */
    private function resolveDeps(string $key, array &$acc): void
    {
        foreach (ModuleSetupMap::deps($key) as $dep) {
            if (! in_array($dep, $acc, true)) {
                $this->resolveDeps($dep, $acc);
            }
        }
        if (! in_array($key, $acc, true)) {
            $acc[] = $key;
        }
    }

    private function setupUrl(string $module): ?string
    {
        $unit = ModuleSetupMap::unit($module);
        if ($unit === null) {
            return null;
        }

        try {
            return SetupUnit::getUrl(['unit' => $unit, 'from' => 'toko']);
        } catch (\Throwable) {
            return null;
        }
    }

    /** Progres langkah WAJIB modul: {selesai, total}. */
    private function langkahProgress(string $module): array
    {
        $steps = ModuleSetupMap::requiredSteps($module);
        $total = count($steps);
        $selesai = collect($steps)->where('done', true)->count();
        $labels = collect($steps)
            ->map(fn (array $step): string => (string) ($step['label'] ?? $step['key'] ?? ''))
            ->filter()
            ->values()
            ->all();

        return ['selesai' => $selesai, 'total' => $total, 'labels' => $labels];
    }

    /** Label prasyarat awam, mis. "Butuh: Buku Besar (Akuntansi)". */
    private function labelPrasyarat(string $module): ?string
    {
        $deps = ModuleSetupMap::deps($module);
        if ($deps === []) {
            return null;
        }

        $labels = ModuleRegistry::query()->whereIn('key', $deps)->pluck('label')->all();

        return 'Butuh: '.implode(', ', $labels);
    }

    /** Ringkasan dampak yang dibaca pengguna sebelum pemasangan tenant. */
    private function dampakPemasangan(string $module, ?Tenant $tenant, ModuleService $svc, ?string $status = null): string
    {
        if ($status === ModuleService::STATUS_LOCKED) {
            return 'Modul belum didukung untuk tenant ini. Pemasangan belum tersedia sampai platform merilisnya.';
        }

        $urut = [];
        $this->resolveDeps($module, $urut);
        $deps = array_values(array_filter($urut, fn (string $key): bool => $key !== $module));

        $dependencyImpact = $deps === []
            ? 'Tidak ada prasyarat tambahan.'
            : 'Prasyarat: '.collect($deps)
                ->map(function (string $key) use ($tenant, $svc): string {
                    $status = $svc->moduleStatus($key, $tenant);
                    $state = match ($status) {
                        ModuleService::STATUS_READY => 'sudah siap',
                        ModuleService::STATUS_INSTALLED => 'sudah dipasang, perlu setup',
                        ModuleService::STATUS_LOCKED => 'belum diizinkan',
                        default => 'akan dipasang',
                    };

                    return $this->moduleLabel($key).' ('.$state.')';
                })
                ->implode('; ').'.';

        $progress = $this->langkahProgress($module);
        $remaining = max(0, $progress['total'] - $progress['selesai']);
        $setupImpact = $remaining > 0
            ? $remaining.' langkah setup perlu diselesaikan setelah pemasangan.'
            : 'Langsung siap setelah pemasangan.';

        $activationImpact = match ($status) {
            ModuleService::STATUS_READY => 'Modul sudah aktif dan siap untuk tenant ini.',
            ModuleService::STATUS_INSTALLED => 'Modul sudah aktif untuk tenant ini, tetapi setup belum lengkap.',
            default => 'Modul akan aktif untuk tenant ini setelah pemasangan.',
        };

        return $activationImpact.' '.$dependencyImpact.' '.$setupImpact;
    }

    /** Dampak gabungan untuk aksi pemasangan paket rekomendasi. */
    private function ringkasanPemasanganDisarankan(): string
    {
        $svc = app(ModuleService::class);
        $tenant = tenancy()->initialized ? tenant() : null;
        $target = array_values(array_filter(
            ModuleRecommendationRegistry::untukTenantSaatIni(),
            fn (string $key): bool => $svc->moduleStatus($key, $tenant) === ModuleService::STATUS_AVAILABLE,
        ));

        if ($target === []) {
            return 'Tidak ada fitur rekomendasi baru yang perlu dipasang.';
        }

        $dampak = collect($target)
            ->map(fn (string $key): string => $this->moduleLabel($key).': '.$this->dampakPemasangan($key, $tenant, $svc, ModuleService::STATUS_AVAILABLE))
            ->implode(' ');

        return 'Fitur berikut akan aktif untuk tenant ini. Prasyarat yang belum aktif ikut dipasang dan data setup yang tersisa perlu dilengkapi setelahnya: '.$dampak;
    }

    private function adaDisarankanTersedia(): bool
    {
        $svc = app(ModuleService::class);
        $tenant = tenancy()->initialized ? tenant() : null;

        foreach (ModuleRecommendationRegistry::untukTenantSaatIni() as $k) {
            if ($svc->moduleStatus($k, $tenant) === ModuleService::STATUS_AVAILABLE) {
                return true;
            }
        }

        return false;
    }

    /** Defense-in-depth: tegakkan izin di server, bukan hanya nav. */
    private function pastikanBoleh(): void
    {
        abort_unless(static::canAccess(), 403);
    }
}
