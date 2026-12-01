# Tes, verifikasi, dan CI

CI `platform-v2.yml` berjalan pada push dan pull request yang menyentuh aplikasi, paket sistem desain, atau dokumentasi v2. Job bekerja dari `apps/platform-v2`, menyiapkan PHP 8.3 dan PostgreSQL 16 disposable, memvalidasi Composer, menjalankan Laravel Pint, migrasi dan tes aplikasi, lalu membangun aset frontend. Izin token GitHub hanya baca. Workflow ini tidak memuat build/push/deploy ke server.

## Perintah lokal

```sh
cd apps/platform-v2
composer validate --strict
composer install
vendor/bin/pint --test
php artisan test
npm ci
npm run build
```

Jalankan tes terhadap database lokal khusus disposable; jangan memakai `.env` produksi. Di PowerShell, `Copy-Item .env.example .env` lalu isi database uji lokal sebelum menjalankan migrasi. CI memakai kredensial PostgreSQL sintetis di environment service; kredensial itu bukan secret akun.

## Bukti pemeriksaan lokal (30 November 2026)

- **Sintaks PHP:** `php -l` berhasil pada 570 file PHP di source aplikasi v2, paket design system, aplikasi lama, dan konfigurasi yang masuk cakupan. Pemeriksaan ini hanya memastikan file dapat diparse; ini bukan bukti route, view, migrasi, integrasi, atau perilaku aplikasi berjalan.
- **Build aset produksi:** `npm run build` berhasil dari `apps/platform-v2` dengan Vite 7.3.8 setelah perubahan menu terakhir. Bundel menghasilkan CSS 59,94 kB (11,53 kB gzip) dan JavaScript 4,05 kB (1,61 kB gzip), serta manifest Vite.
- **Build aset aplikasi root:** `npm run build` dari akar checkout berhasil dengan Vite 8.0.16 dan mentransformasi 795 modul. Cakupan ini terutama aset aplikasi lama dan tidak membuktikan halaman Blade/landing dapat dirender; build aplikasi v2 dicatat terpisah di atas.
- **Kompilasi Blade aplikasi root:** `php artisan view:cache` dari akar checkout selesai dengan pesan sukses. Ini membuktikan template Blade root, termasuk landing, dapat dikompilasi; ini bukan smoke test HTTP atau validasi render pada browser, dan tidak mencakup template aplikasi v2.
- **Smoke test HTTP lokal:** `GET http://127.0.0.1:8000/` dan `GET http://127.0.0.1:8001/platform/login` sama-sama mengembalikan HTTP 200. Tiga sampel landing memerlukan 6,29; 4,74; dan 2,64 detik. Halaman login v2 memerlukan 19,36 detik pada permintaan pertama yang terukur, lalu 1,41 dan 0,97 detik. Ini pengamatan server development lokal, bukan benchmark kapasitas; respons landing dan pemanasan pertama v2 perlu diperiksa lagi pada runtime produksi dengan OPcache.
- **Tes lampiran tiket dukungan:** Setelah ClamAV fail-closed ditambahkan, tes terarah yang disetujui pemilik lulus 9 tes dan 84 assertion dalam 37,79 detik. Cakupannya termasuk unggahan saat membuat dan membalas tiket, pemindai tidak dikonfigurasi, serta hasil terinfeksi tanpa menyimpan tiket/berkas. Tes ini belum membuktikan koneksi ke daemon ClamAV nyata; uji protokol dan signature tetap wajib di staging privat.
- **Whitespace diff:** `git diff --check` selesai tanpa temuan. Git menampilkan peringatan normalisasi CRLF pada beberapa file yang berubah; tidak ada whitespace error.
- **Belum dibuktikan oleh hasil di atas:** suite fitur/unit lengkap setelah perubahan terakhir, build aset terbaru, pemeriksaan browser/pembaca layar, CI, staging, isolasi tenant end-to-end, pemulihan backup, performa, dan kesiapan publik. Catat hasil masing-masing hanya setelah pemeriksaan yang sesuai dijalankan.

## Skenario penerimaan

- Operator dapat masuk, melihat Ringkasan, membuat draf, memperbarui identitas/domain, dan menelusuri audit action.
- Landing pusat meminta nama lembaga dan konteks kebutuhan, menyiapkan draf WhatsApp di browser, tidak mengirim field ke server, mencegah klik ganda, dan menjelaskan bahwa pengunjung tetap harus menekan Kirim di WhatsApp. Tes lokal membuktikan handoff dan teks halaman; status pengiriman eksternal perlu pemeriksaan operasional.
- Form tenant memisahkan nama publik dari nama resmi, menampilkan slug sistem sebagai pengenal stabil, serta menerima kontak penanggung jawab opsional. Hanya `organizations.manage` yang dapat mengubahnya; serialisasi umum menyembunyikan alamat dan kontak, sementara metadata audit hanya mencatat nama field yang berubah tanpa nilai PII.
- Alamat lokasi utama dapat disimpan saat membuat draf dan diperbarui hanya oleh operator `organizations.manage`; nilai alamat tidak muncul pada serialisasi umum dan audit hanya merekam perubahan status isi, bukan alamatnya.
- Admin tenant ditolak pada route pusat. Domain duplikat/canonical collision ditolak.
- Setup sukses, gagal pada langkah yang dipilih, dan retry pada organization yang sama tidak menggandakan database/domain/admin.
- Token undangan kedaluwarsa atau yang sudah dipakai ditolak. Token aktif mengundang admin fiktif melalui mail sink dan admin menyelesaikan login tenant.
- Pemulihan kata sandi menampilkan respons generik, dibatasi lajunya, memakai token sekali pakai, membatalkan sesi lama, dan memastikan token admin tenant hanya valid pada database/domain asal. Pengiriman email staging tetap harus diuji melalui SMTP staging.
- Setelah operator menyimpan draf tenant dan kembali ke daftar, identitas/domain tetap terlihat serta tindakan berikutnya diarahkan ke verifikasi domain. Jika domain sudah diverifikasi, tombol siapkan tenant tersedia; kegagalan provisioning dapat dilanjutkan pada organisasi yang sama.
- Tenant A tidak mengakses data tenant B melalui URL, ID, API, ekspor, atau job. Gunakan dua database uji berbeda.
- Pengelolaan status layanan tidak menghapus data. Probe teknis memiliki waktu/status dan tidak mengubah status layanan secara tersembunyi.
- Katalog modul nonaktif ditolak oleh server walau endpoint dipanggil langsung. Tidak ada data santri pada panel, audit, atau monitor pusat.
- Modul yang belum diimplementasikan tidak dapat diaktifkan global maupun per organisasi; perubahan entitlement dicatat pada audit pusat. Route tenant mensyaratkan modul tersedia, diimplementasikan, dan dimiliki tenant.
- Katalog tenant menjelaskan pengguna utama, prasyarat, dan kesiapan; permintaan aktivasi modul siap diarahkan ke tiket dukungan yang terisi konteks, sementara modul belum didukung menawarkan permintaan informasi. Tiket hanya meminta tinjauan operator dan tidak mengaktifkan entitlement otomatis.
- Operator yang diwajibkan MFA harus menyelesaikan enrolment TOTP sebelum membuka konsol. Kode pemulihan hanya dapat digunakan sekali dan counter TOTP mencegah replay.
- Landing menampilkan tautan yang jelas menuju login Konsol Superadmin; login dan dashboard disediakan aplikasi V2.
- Pemeriksaan aksesibilitas statis landing memastikan dokumen berbahasa Indonesia, tautan lewati konten, fokus keyboard terlihat pada tautan/disclosure/tombol/field, target interaktif utama sekurangnya 24×24 CSS px, dan indikator langkah emas memenuhi kontras teks 4.5:1. Pemeriksaan ini bukan pengganti uji browser nyata, pembaca layar, zoom, viewport 320 px, atau penerimaan staging.
- Profil terbit, halaman terbit, dan navigasi situs publik di-cache terpisah per organisasi selama maksimal 60 detik. Publikasi/pemulihan menghapus snapshot terkait. Tes `TenantWebsite` membuktikan kunci cache antartenant terpisah, cache menyimpan hasil untuk profil/halaman/navigasi, versi publik berubah setelah publikasi/pemulihan, dan permintaan profil berulang tidak menambah kueri tenant setelah cache terisi; ini belum menjadi benchmark LCP/p95 atau uji kapasitas.
- Tiket dukungan membatasi setiap tiket/percakapan ke tenant pemilik, menyembunyikan catatan internal dan lampirannya dari tenant, menyimpan berkas di disk privat, serta mencatat perubahan dan unduhan di audit. Hak antrean operator diuji menurut peran.
- Pengumuman harus melewati pratinjau audiens/konten dan konfirmasi, tenant hanya melihat audiens global/organisasinya dalam masa berlaku, receipt baca/arsip per admin tidak bercampur lintas tenant, dan urgensi mendesak tetap terlihat.
- Aksi mutasi penting dicatat. Pencarian, status kosong, validasi dan kesalahan memberi pesan bahasa Indonesia yang dapat diperbaiki.
- UI shell, Ringkasan, dan wizard memakai komponen/token v2. Tabel desktop menyesuaikan lebar; pada ponsel tiap nilai tetap berlabel dalam kartu/baris bertumpuk tanpa clipping atau horizontal scroll wajib.

Alur tiket dan batas lampiran dijelaskan di [panduan dukungan](../operations/support-tickets.md). Fixture unggahan harus sintetis; lampiran produksi tetap menunggu pemindaian malware dan kebijakan retensi.
Alur pengumuman dalam aplikasi dan batas kanal dijelaskan di [panduan pengumuman](../operations/announcements.md); status kirim email/WhatsApp belum tersedia.

## Bukti dan pengukuran

Bedakan hasil tes otomatis, tinjauan antarmuka lab, target desain, dan telemetri pengguna. Laporkan perintah/versi runtime, DB, hasil tes, viewport/perangkat, dan keterbatasan. LCP, INP, CLS, serta p95 daftar organisasi dihitung pada fixture sintetis dan lingkungan yang disebutkan. Jangan menyalin target ke kolom hasil, dan jangan menyebut data sintetis sebagai ukuran pengguna nyata.
