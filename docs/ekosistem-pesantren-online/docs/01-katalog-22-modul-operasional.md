# Katalog 22 Modul Operasional — pesantren.online

## Definisi Modul Operasional

Berdasarkan konteks brand `pesantren.online`, **Modul operasional** adalah gabungan kemampuan yang dirancang menjadi aplikasi atau ruang kerja khusus untuk membantu unit lembaga menyelesaikan pekerjaan tertentu. Beberapa modul dapat digabungkan dan diaktifkan secara bertahap menjadi sistem kerja yang lebih luas sesuai kesiapan data dan kebutuhan lembaga.

## Daftar Resmi 22 Modul (`ModuleRegistrySeeder::CATALOG`)

Status di bawah mengikuti `database/seeders/ModuleRegistrySeeder.php` (verifikasi 8 Desember 2026). `released` berarti tersedia untuk diaktifkan sesuai izin dan kesiapan tenant, bukan otomatis aktif pada semua tenant.

| No. | Key | Label | Status | Core |
| :-: | :--- | :--- | :--- | :-: |
| 1 | `core` | Inti Sistem | `released` | Ya |
| 2 | `kesantrian` | Kesantrian | `released` | Ya |
| 3 | `keuangan` | Keuangan | `released` | Ya |
| 4 | `notifikasi` | Notifikasi WA | `released` | Ya |
| 5 | `cms` | Website & CMS | `released` | Ya |
| 6 | `ppdb` | PPDB | `released` | Tidak |
| 7 | `portal_wali` | Portal Wali | `released` | Tidak |
| 8 | `ledger` | Buku Besar (Akuntansi) | `released` | Tidak |
| 9 | `pajak` | Pajak | `released` | Tidak |
| 10 | `payroll` | Payroll | `released` | Tidak |
| 11 | `pembiayaan` | Pembiayaan | `released` | Tidak |
| 12 | `pengadaan` | Pengadaan | `released` | Tidak |
| 13 | `akademik` | Akademik | `released` | Tidak |
| 14 | `asrama` | Asrama | `released` | Tidak |
| 15 | `tahfidz` | Tahfidz | `released` | Tidak |
| 16 | `kesehatan` | Kesehatan & Konseling | `released` | Tidak |
| 17 | `kegiatan` | Kegiatan & Perizinan | `released` | Tidak |
| 18 | `mutu` | Mutu / SYAMIL | `released` | Tidak |
| 19 | `crm` | CRM & Penawaran | `released` | Tidak |
| 20 | `koperasi` | Koperasi / POS | `released` | Tidak |
| 21 | `file_storage` | File Storage | `development` | Tidak |
| 22 | `ai` | AI Khadim Digital | `released` | Tidak |

## Klasifikasi Operasional (6 Kelompok)

Acuan visual: `gambar/00-ekosistem-22-modul-operasional.jpg`

| No | Klasifikasi | Daftar Modul | Fokus Operasional |
| :-: | :--- | :--- | :--- |
| 1 | **Inti & Fondasi** | `Core`, `Notifikasi`, `File Storage`, `AI` | Pengaturan tenant, autentikasi & hak akses (RBAC), notifikasi otomatis, penyimpanan berkas terpusat, serta dukungan kecerdasan buatan. |
| 2 | **Publik & Relasi** | `CMS`, `PPDB`, `Portal Wali`, `CRM` | Situs publik lembaga, penerimaan peserta didik/santri baru, akses transparansi orang tua/wali, dan pengelolaan relasi donatur/jemaah/mitra. |
| 3 | **Pendidikan & Mutu** | `Akademik`, `Tahfidz`, `Mutu` | Proses belajar-mengajar, pencatatan setoran & muroja'ah hafalan, serta penjaminan mutu pendidikan lembaga. |
| 4 | **Kesantrian & Asrama** | `Kesantrian`, `Asrama`, `Kesehatan`, `Kegiatan` | Data induk santri/anak asuh, pengelolaan kamar & perizinan asrama, layanan klinik/kesehatan, serta manajemen agenda kegiatan. |
| 5 | **Keuangan & Akuntansi** | `Keuangan`, `Ledger`, `Pajak`, `Payroll`, `Pembiayaan` | Tagihan & kas operasional, buku besar akuntansi, kepatuhan perpajakan, penggajian SDM/asatidz, serta skema pembiayaan/cicilan. |
| 6 | **Logistik & Usaha** | `Pengadaan`, `Koperasi` | Pengadaan barang/perlengkapan lembaga dan pengelolaan unit usaha/koperasi/POS. |
