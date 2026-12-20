# Handoff development website pusat dan admin platform

| Atribut | Nilai |
|---|---|
| Status | Catatan implementasi lokal pada branch `codex/central-admin-sis-mvp` |
| Requirement utama | WEB-01–WEB-04, TEN-01–TEN-05, MOD-01–MOD-04, SUP-01–SUP-04, ISO-01 |
| Sumber produk | [PRD aktif](../product/PRD-REDESIGN-PESANTREN-ONLINE.md) |
| Kontrak akses | [Autentikasi operator platform](../architecture/PLATFORM-AUTHENTICATION-CONTRACT.md), [akses dukungan](../architecture/PLATFORM-SUPPORT-ACCESS-CONTRACT.md) |

Dokumen ini mencatat batas website pusat, login, dan panel admin pusat yang dikerjakan dalam codebase Laravel yang sama. Ini bukan bukti bahwa staging atau production telah diverifikasi.

## Website pusat

- Aplikasi root menangani halaman publik, konten pusat, konsultasi, blog, dan jalur masuk ke platform. Perubahan website pusat tetap berada pada root project dan asetnya; project `pesantren-v2-live`/`pesantren-v2-stage` tidak digunakan.
- Katalog pada situs menjelaskan arah modul dan tingkat kesiapan; penyebutan katalog bukan klaim bahwa modul siap dipakai atau pilot.
- Tombol utama publik mengarahkan ke konsultasi. Demo tetap tidak dibuka oleh implementasi website pusat.
- `WEB-01`–`WEB-04` meliputi pemahaman produk, konsultasi, status layanan yang disetujui, dan aksesibilitas responsif. `WEB-05` tetap gate terpisah untuk demo publik.

### Katalog modul pada registry

- **Inti (5):** Inti Sistem, Kesantrian, Keuangan, Notifikasi WA, Website & CMS.
- **Pilihan dirilis (16):** PPDB, Portal Wali, Buku Besar (Akuntansi), Pajak, Payroll, Pembiayaan, Pengadaan, Akademik, Asrama, Tahfidz, Kesehatan & Konseling, Kegiatan & Perizinan, Mutu / SYAMIL, CRM & Penawaran, Koperasi / POS, AI Khadim Digital.
- **Pengembangan (1):** File Storage.

Jumlah 22 adalah entri katalog `ModuleRegistrySeeder`, bukan klaim bahwa seluruh modul sudah lengkap atau siap pilot. SIS belum menjadi satu key registry tersendiri; alur yang ditelusuri terbagi di PPDB, Kesantrian, Akademik, dan Alumni.

## Login dan ruang admin `/platform`

### Jalur akun

1. Operator pusat masuk melalui `/platform/login` memakai email dan kata sandi.
2. Akses panel pusat mensyaratkan akun tanpa `tenant_id` dan hak pusat yang ditentukan `CentralBlogAccess::canEnterPanel()`/`User::canAccessPanel()`.
3. Pemulihan kata sandi menggunakan broker Laravel melalui konfigurasi Filament. Perilaku kirim email harus diverifikasi pada environment yang disetujui.
4. Profil operator berada pada surface Filament auth yang tetap dipakai; perubahan email/kata sandi meminta validasi kata sandi saat ini dan audit tanpa mencatat nilai kredensial.
5. Sesi pusat memiliki batas idle/absolut, pemeriksaan revoke, dan audit seperti yang dirinci pada kontrak autentikasi.

### Aksi sensitif

- Aksi dengan middleware `platform.step-up` meminta kata sandi saat ini, terikat pada operator/sesi/fingerprint kredensial, dibatasi percobaannya, dan berlaku singkat.
- Step-up tidak menggantikan izin RBAC atau pemeriksaan tenant; tindakan tertahan harus dikirim ulang setelah autentikasi ulang.
- Kebijakan saat ini password-only sesuai keputusan pemilik produk. Passkey/MFA bukan bagian dari perubahan ini.

### Navigasi dan preferensi

- Sidebar menerima item dari `PlatformNavigation` sesudah izin server diperiksa.
- `/platform/pengaturan-menu` menyimpan preferensi menu tersembunyi per operator pada browser; preferensi hanya mengubah tampilan sidebar dan pencarian navigasi.
- Item menu yang disembunyikan tidak memberikan atau mencabut izin. Akses halaman tetap diputuskan di server.
- Route preferensi harus memakai gerbang masuk panel pusat yang sama seperti surface platform lain; pemeriksaan hanya `tenant_id === null` tidak cukup.

## Area kerja pusat

Panel mengelompokkan pekerjaan tim pusat, termasuk lembaga/onboarding, dukungan/layanan, konten/komunikasi, AI, keandalan, serta pengaturan/audit. Beberapa workflow dan service telah disesuaikan agar perubahan state domain dan audit terkait berjalan pada transaksi pusat yang sama. Integrasi dengan email, database tenant terpisah, antrean, storage, scanner, dan provider tetap dapat mempunyai efek eksternal yang tidak atomik; lihat catatan keterbatasan di kontrak autentikasi dan log development.

## Data, akses, dan risiko

- Pusat dan tenant memakai konteks yang berbeda. Akun tenant tidak boleh membuka `/platform` hanya dengan mengakses URL langsung.
- Menu serta tombol bukan batas keamanan. Controller/service tetap mengulang validasi role, permission, kepemilikan objek, grant JIT, dan batas tenant.
- Audit tidak menyimpan kata sandi, token, rahasia, isi kredensial, atau data santri yang tidak diperlukan.
- Pengembangan SIS berikutnya hanya berjalan di branch dan lingkungan lokal yang disetujui. Tidak ada izin deploy ke `demo.pesantren.online`, membuka akses publik, atau mengubah production dalam scope ini.

## Bukti verifikasi

Catat perintah dan hasil aktual di `docs/development/records/progress.md` setelah pemeriksaan berakhir. Tes lokal tidak menyatakan keberhasilan email, DNS/TLS, staging, data produksi, atau jalur deploy. Untuk release, ikuti `AGENTS.md`; jangan memakai project deployment lama dan jangan melakukan push ke `main` sebagai jalan samping.

## Pembaruan discovery SIS — 21 Desember 2026

Pemetaan lanjutan sistem informasi santri tersedia di [`SIS-MVP-SANTRI.md`](../product/SIS-MVP-SANTRI.md). Catatan tersebut memisahkan PPDB, rekam induk Kesantrian, enrollment Akademik, dan proses Alumni; ia juga mencatat bahwa model penugasan pengabdian belum diputuskan. Modul SIS belum menjadi satu key registry tersendiri.

Riset KMA/EMIS, PMA 7/2026 tentang Satu Data Kementerian Agama, UU PDP, Frappe Education, dan OpenEMIS digunakan sebagai pembanding proses dan tata kelola data, bukan dasar untuk mengklaim integrasi otomatis, kepatuhan hukum, atau kesiapan pilot. Uji route PPDB terbaru lulus **4 tes / 66 assertion** dan uji route kedisiplinan lulus **6 tes / 40 assertion** pada host tenant dengan role baca/pengelola; hasil lengkap ada di progress log. Cakupan ini tidak menutup audit seluruh resource, lampiran, dan matriks tenant/peran.
