<?php

namespace Database\Seeders;

use App\Models\ModuleCatalogItem;
use Illuminate\Database\Seeder;

class ModuleCatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['key' => 'identity', 'name' => 'Identitas organisasi', 'description' => 'Profil internal, nama, alamat, dan informasi dasar lembaga.', 'primary_users' => 'Admin lembaga dan pengelola profil', 'prerequisites' => ['Identitas dasar diisi saat pembuatan tenant.', 'Domain kanonis diverifikasi sebelum penyiapan tenant.'], 'available' => true, 'implemented' => true],
            ['key' => 'public-site', 'name' => 'Situs publik', 'description' => 'Menerbitkan informasi lembaga untuk pengunjung umum.', 'primary_users' => 'Admin lembaga dan operator konten', 'prerequisites' => ['Status modul masih belum didukung di katalog v2.', 'Persyaratan aktivasi perlu ditetapkan sebelum modul tersedia.'], 'available' => false, 'implemented' => false],
            ['key' => 'ppdb', 'name' => 'Penerimaan santri baru (PPDB)', 'description' => 'Rencana pengelolaan informasi dan proses penerimaan santri baru.', 'primary_users' => 'Panitia penerimaan dan admin lembaga', 'prerequisites' => ['Belum ditetapkan; modul belum didukung di fondasi v2.'], 'available' => false, 'implemented' => false],
            ['key' => 'kesantrian', 'name' => 'Administrasi kesantrian', 'description' => 'Rencana pengelolaan administrasi dan layanan santri.', 'primary_users' => 'Pengelola administrasi santri dan admin lembaga', 'prerequisites' => ['Belum ditetapkan; modul belum didukung di fondasi v2.'], 'available' => false, 'implemented' => false],
            ['key' => 'keuangan', 'name' => 'Administrasi keuangan', 'description' => 'Rencana pencatatan administrasi keuangan lembaga.', 'primary_users' => 'Bendahara dan pengelola keuangan lembaga', 'prerequisites' => ['Belum ditetapkan; modul belum didukung di fondasi v2.'], 'available' => false, 'implemented' => false],
            ['key' => 'portal-orang-tua', 'name' => 'Portal orang tua', 'description' => 'Rencana akses informasi lembaga bagi orang tua/wali.', 'primary_users' => 'Orang tua/wali dan admin lembaga', 'prerequisites' => ['Belum ditetapkan; modul belum didukung di fondasi v2.'], 'available' => false, 'implemented' => false],
        ] as $module) {
            ModuleCatalogItem::query()->updateOrCreate(['key' => $module['key']], $module);
        }
    }
}
