<?php

namespace App\Services;

use App\Models\ModuleRegistry;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\TenantStorage;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\AI\Services\Metering\AiBudgetProvisioner;
use Modules\AI\Services\Settings\AiSettingProvisioner;
use Modules\Akademik\Database\Seeders\KalenderLiburNasionalSeeder;
use Modules\Akademik\Database\Seeders\KomponenNilaiSeeder;
use Modules\Akademik\Database\Seeders\LembagaSeeder;
use Modules\Kesantrian\Database\Seeders\JenisPelanggaranSeeder;
use Modules\Keuangan\Database\Seeders\PosKategoriSeeder;
use Modules\Ledger\Database\Seeders\LedgerSeeder;
use Modules\Notifikasi\Database\Seeders\TemplateNotifikasiSeeder;
use Modules\Pajak\Database\Seeders\PajakSeeder;
use Modules\Pajak\Database\Seeders\TerPph21Seeder;
use Modules\Payroll\Database\Seeders\JabatanSeeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Lengkapi tenant baru setelah database-nya dibuat & dimigrasi.
 *
 * Dipakai oleh DUA jalur pembuatan tenant (panel CreateTenant & command
 * tenant:create) agar konsisten/DRY. Menutup gap onboarding:
 *  - DB tenant baru belum punya roles  -> seed RolesAndPermissionsSeeder
 *  - Tabel `tenants` LOKAL kosong (FK)  -> sisipkan baris tenant
 *  - Belum ada user admin               -> buat super_admin + password kuat
 *
 * Idempotent: aman dipanggil ulang.
 */
class TenantProvisioner
{
    /**
     * @return array{email: string, password: ?string}
     *                                                 password = null bila user admin sudah ada sebelumnya.
     */
    public function provision(
        Tenant $tenant,
        ?string $adminEmail = null,
        ?string $adminPassword = null,
        ?string $adminPasswordHash = null,
    ): array
    {
        $adminEmail ??= 'admin@'.$tenant->getKey().'.localhost';

        // Kuota penyimpanan default (CENTRAL) — seperti OS memberi disk default.
        TenantStorage::firstOrCreate(
            ['tenant_id' => $tenant->getKey()],
            ['quota_gb' => StorageQuotaService::DEFAULT_GB],
        );

        // Aktivasi modul "released" non-core (CENTRAL) agar nav modul langsung
        // tampil tanpa setup manual — menutup error "modul tak tampil".
        $this->seedModules($tenant);

        // T-A002: budget AI default (anggaran tanpa batas, alert 80%) + saldo
        // awal ledger alokasi 0 (CENTRAL). Idempoten — aman tenant:reprovision.
        app(AiBudgetProvisioner::class)
            ->provision((string) $tenant->getKey());

        return $tenant->run(function () use ($tenant, $adminEmail, $adminPassword, $adminPasswordHash): array {
            // (a0) Extension pgvector untuk Modul AI (RAG/embeddings).
            // Idempoten; toleran bila server PG belum menyediakan extension
            // (mis. dev lokal tanpa pgvector) — provisioning tidak boleh gagal
            // karena fitur add-on.
            $this->ensurePgvectorExtension();

            // (a) Roles & permissions untuk DB tenant ini.
            Artisan::call('db:seed', [
                '--class' => RolesAndPermissionsSeeder::class,
                '--force' => true,
            ]);
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            // (b) Baris tenant LOKAL — target FK semua tabel operasional.
            DB::table('tenants')->updateOrInsert(
                ['id' => $tenant->getKey()],
                [
                    'name' => $tenant->name,
                    'is_active' => $tenant->is_active ?? true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            // (b2) Branding default non-destruktif (tenant DB) — agar tema &
            // jadwal sholat punya nilai sejak lahir (sumber error tema).
            $this->seedBranding($tenant);

            // (b3) Bagan Akun (COA) standar + sumber dana + kebijakan kehalalan.
            // Idempoten (updateOrCreate by kode) — memastikan akun inti SELALU ada
            // di tiap tenant (mis. penyusutan 5-7000/1-2900, pelepasan 4-6000/5-8000)
            // sehingga modul keuangan/aset tidak gagal karena COA belum di-seed.
            Artisan::call('db:seed', [
                '--class' => LedgerSeeder::class,
                '--force' => true,
            ]);

            // (b3b) F0-PWA: komponen nilai default (Harian 40/UTS 30/UAS 30).
            // Idempoten (firstOrCreate by nama) — tenant yang sudah mengubah
            // bobotnya tidak ditimpa.
            Artisan::call('db:seed', [
                '--class' => KomponenNilaiSeeder::class,
                '--force' => true,
            ]);

            // (b3c) WP-01: lembaga default "Pondok" — payung kelas/periode.
            // Idempoten (firstOrCreate by nama) — tenant lama tak berubah perilaku.
            Artisan::call('db:seed', [
                '--class' => LembagaSeeder::class,
                '--force' => true,
            ]);

            // (b3d) WP-02: kalender akademik — libur nasional 2026 (statis,
            // bisa diedit tenant). Idempoten (firstOrCreate tenant+tanggal_mulai
            // +keterangan) — entri yang diedit tenant TIDAK ditimpa.
            Artisan::call('db:seed', [
                '--class' => KalenderLiburNasionalSeeder::class,
                '--force' => true,
            ]);

            // (b3e) WP-03: master jabatan ±15 entri riset (mapping role_spatie
            // hanya ke role eksisting). Idempoten (firstOrCreate by nama) —
            // jabatan yang diubah/ditambah tenant TIDAK ditimpa.
            Artisan::call('db:seed', [
                '--class' => JabatanSeeder::class,
                '--force' => true,
            ]);

            // (b3f) WP-09: master jenis pelanggaran ±12 contoh (poin contoh,
            // tenant bebas ubah; prestasi berpoin negatif). Idempoten
            // (firstOrCreate by nama) — editan tenant TIDAK ditimpa.
            Artisan::call('db:seed', [
                '--class' => JenisPelanggaranSeeder::class,
                '--force' => true,
            ]);

            // (b3g) Notifikasi: 23 template WA bawaan (pengumuman, tagihan, izin,
            // mutu, dll, channel 'wa'). Idempoten (updateOrCreate tenant+kode) —
            // agar tenant baru langsung punya template di dropdown Broadcast.
            Artisan::call('db:seed', [
                '--class' => TemplateNotifikasiSeeder::class,
                '--force' => true,
            ]);

            // (b3h) Keuangan: kategori POS Kas/Kantin bawaan. Idempoten
            // (updateOrCreate by kode) — agar Loket Kas/Kasir Kantin tak buntu
            // hari pertama (dropdown kategori tak kosong).
            Artisan::call('db:seed', [
                '--class' => PosKategoriSeeder::class,
                '--force' => true,
            ]);

            // (b3i) Pajak: tarif pajak (PMK 59/2022) + lapisan TER PPh21. Idempoten
            // (updateOrCreate) — agar kalkulator pajak tak selalu 0 & tabel Tarif
            // Pajak tak kosong-buntu (canCreate=false).
            Artisan::call('db:seed', [
                '--class' => PajakSeeder::class,
                '--force' => true,
            ]);
            Artisan::call('db:seed', [
                '--class' => TerPph21Seeder::class,
                '--force' => true,
            ]);

            // (b4) T-A010: pengaturan AI default konservatif versi 1 'aktif'
            // (tabel TENANT — wajib di dalam $tenant->run()). Idempoten:
            // tenant yang sudah punya versi apa pun tidak disentuh.
            app(AiSettingProvisioner::class)
                ->provision((string) $tenant->getKey());

            // (c) User admin super_admin.
            $existing = User::withoutGlobalScopes()->where('email', $adminEmail)->first();
            if ($existing) {
                if ((string) $existing->tenant_id !== (string) $tenant->getKey()) {
                    throw new \RuntimeException('Email admin sudah terhubung ke ruang kerja lain.');
                }

                $existing->assignRole('super_admin');

                return ['email' => $adminEmail, 'password' => null];
            }

            // Alfanumerik (tanpa simbol) — mudah diketik & aman ditampilkan.
            $password = $adminPassword ?? Str::password(14, letters: true, numbers: true, symbols: false);
            $admin = User::withoutGlobalScopes()->create([
                'email' => $adminEmail,
                'name' => 'Admin '.$tenant->name,
                'tenant_id' => $tenant->getKey(),
                'password' => $adminPasswordHash ?? Hash::make($password),
            ]);
            $admin->assignRole('super_admin');

            return ['email' => $adminEmail, 'password' => $adminPasswordHash === null ? $password : null];
        });
    }

    /**
     * CREATE EXTENSION vector di DB tenant aktif (konteks $tenant->run()).
     * Dipisah agar bisa dipanggil ulang oleh tenant:reprovision untuk
     * tenant eksisting setelah image postgres diganti ke pgvector.
     */
    private function ensurePgvectorExtension(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        try {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
        } catch (\Throwable $e) {
            logger()->warning('pgvector belum tersedia di server PostgreSQL — fitur AI butuh image pgvector/pgvector:pg16.', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Default branding non-destruktif untuk tenant aktif (di DB tenant).
     * firstOrCreate per key → TIDAK menimpa pengaturan yang sudah diisi admin.
     * Bentuk value JSON mengikuti PengaturanBranding (kunci text/color/logo_path).
     *
     * Harus dipanggil dari dalam konteks tenant ($tenant->run()).
     */
    private function seedBranding(Tenant $tenant): void
    {
        $defaults = [
            'branding_name' => ['text' => $tenant->name],
            'branding_tagline' => ['text' => null],
            'branding_primary_color' => ['color' => '#14532d'],
            'branding_secondary_color' => ['color' => '#c2410c'],
            'branding_font' => ['text' => 'default'],
            // Placeholder: path null → TenantBranding::logoUrl() balik null → UI fallback.
            'branding_logo' => ['logo_path' => null],
            'branding_latitude' => ['text' => '-6.85'],
            'branding_longitude' => ['text' => '107.49'],
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    /**
     * Aktifkan modul "released" non-core untuk tenant di tabel CENTRAL
     * tenant_modules (idempotent). Modul core selalu aktif (tak perlu baris);
     * modul development hanya untuk tenant demo (tak diaktifkan di sini).
     *
     * Harus dipanggil dari konteks CENTRAL (di luar $tenant->run()).
     */
    private function seedModules(Tenant $tenant): void
    {
        // Default BARU: tenant baru lahir RAMPING — hanya modul INTI yang aktif
        // (selalu aktif lewat is_core, tak perlu baris). Modul released dipasang
        // sendiri oleh admin pesantren lewat Pusat Modul (self-installer).
        // Flag rollback tenant_modules.default_active_released untuk perilaku lama.
        if (! config('tenant_modules.default_active_released', false)) {
            return;
        }

        $released = ModuleRegistry::query()
            ->where('status', 'released')
            ->where('is_core', false)
            ->pluck('key');

        foreach ($released as $key) {
            TenantModule::firstOrCreate(
                ['tenant_id' => $tenant->getKey(), 'module_name' => $key],
                ['is_active' => true, 'installed_at' => now(), 'configured_at' => now()],
            );
        }
    }
}
