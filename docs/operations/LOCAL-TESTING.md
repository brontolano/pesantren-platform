# Menjalankan pemeriksaan lokal

Untuk panduan non-teknis tentang perbedaan Docker Desktop, `localhost`, dan
staging, lihat [`OWNER-TESTING-GUIDE.md`](OWNER-TESTING-GUIDE.md).

## Prasyarat

- Dependensi PHP dan Node sudah dipasang dari `composer.lock` dan `package-lock.json`.
- Docker Desktop sudah berjalan dan status Docker Engine menunjukkan `Running`.
- Pada instalasi Windows ini, Docker CLI berada di `C:\Users\User\AppData\Local\Programs\DockerDesktop\resources\bin`. Jika `docker` belum dikenali, tambahkan folder tersebut ke `PATH` atau jalankan perintah dari terminal baru.
- PHP 8.3 dan PostgreSQL 16 tersedia. Pada workspace pengembangan ini, runtime portable berada di folder `.runtime` yang satu tingkat di atas repository.
- Database khusus pengujian bernama `pesantren_test_asrama_solo` tersedia di `127.0.0.1:5432`.

## Status development saat ini

Stack lokal yang sudah diverifikasi:

- `app`: sehat di `http://localhost:8000`.
- PostgreSQL: sehat di port `5432`.
- Redis: sehat di port `6379`.
- `n8n` dan `WAHA`: belum dijalankan. Keduanya berada di profile Compose `notifikasi` dan ditunda sampai konfigurasi integrasi lokal siap.

Jalankan pemeriksaan konfigurasi dan stack utama dengan perintah berikut di PowerShell:

```powershell
$env:Path = "C:\Users\User\AppData\Local\Programs\DockerDesktop\resources\bin;$env:Path"
docker compose config --quiet
docker compose up -d --build
docker compose ps
```

Endpoint health aplikasi:

```powershell
Invoke-WebRequest http://localhost:8000/up -UseBasicParsing
```

Untuk menyalakan `n8n` dan `WAHA` nanti, gunakan profile secara eksplisit:

```powershell
docker compose --profile notifikasi up -d
```

Compose development tidak lagi menetapkan `container_name` tetap. Nama container dikelola Compose agar tidak bentrok dengan stack lain di mesin yang sama.

Worker development bersifat opsional dan berada pada profile `workers`, sehingga stack default tidak menjalankan scheduler atau queue worker. Profile ini juga menjalankan updater signature ClamAV pada volume bersama; strict media check baru boleh dinyatakan lulus setelah service `clamav-updater` sehat. `freshclam` dapat menyimpan database harian sebagai `daily.cvd` atau `daily.cld`; healthcheck Compose menerima keduanya, dan updater tidak menjalankan daemon `clamd` karena aplikasi memindai langsung dengan `clamscan`. Untuk acceptance scheduler, media scanner, notifikasi, atau AI, gunakan:

```powershell
docker compose --profile workers up -d --build scheduler worker worker-broadcast worker-ai clamav-updater
docker compose --profile workers ps
```

Setelah database signature ClamAV siap, ulangi pemeriksaan runtime:

```powershell
docker compose exec -T -e DB_HOST=postgres -e CENTRAL_MEDIA_SCANNER=clamav -e CENTRAL_MEDIA_METADATA_DRIVER=ffprobe app php artisan platform:media-runtime-check --strict
```

`CENTRAL_MEDIA_SCANNER` dan `CENTRAL_MEDIA_METADATA_DRIVER` sengaja tetap `disabled` pada konfigurasi development ringan. Karena itu, menjalankan `--strict` tanpa override di atas harus fail-closed dan tidak boleh dicatat sebagai bukti scanner siap. Override tersebut hanya berlaku untuk proses pemeriksaan/acceptance; jangan menyalin secret atau mengubah `.env` secara otomatis.

Scheduler pusat juga mendaftarkan `platform:chat-handoff-prune` setiap 10 menit. Wiring dapat diperiksa dengan `docker compose exec -T app php artisan schedule:list --json` tanpa menjalankan cleanup atau worker.

Hentikan worker setelah acceptance agar command terjadwal atau queue tidak berjalan tanpa pengawasan:

```powershell
docker compose --profile workers stop scheduler worker worker-broadcast worker-ai
```

## Perintah

```powershell
.\scripts\test-local.ps1
```

Pilih suite atau tes tertentu dengan meneruskan argumen PHPUnit/Laravel:

```powershell
.\scripts\test-local.ps1 tests/Unit
.\scripts\test-local.ps1 tests/Feature/PlatformCommunicationPostgresTest.php
```

Jika suite dijalankan dari service `app` Compose, gunakan database test terpisah dan environment testing secara eksplisit agar bootstrap tenancy tidak memakai loopback container atau mode `local`:

```powershell
docker compose exec -T postgres createdb -U postgres pesantren_test_asrama_solo
docker compose exec -T -e APP_ENV=testing -e TEST_DB_HOST=postgres -e TEST_DB_PORT=5432 -e TEST_DB_USERNAME=postgres -e TEST_DB_PASSWORD=secret -e TEST_DB_DATABASE=pesantren_test_asrama_solo app php artisan test tests/Feature/PlatformOperationsConsoleTest.php --no-ansi
```

Perintah `createdb` hanya perlu dijalankan sekali dan akan gagal bila database sudah ada. Base `Tests\\TestCase` dan trait database menerima `TEST_DB_*` dengan fallback ke `DB_*`; script Windows di atas tetap memakai database disposable portable sesuai konfigurasi semula.

Stack Compose lokal menetapkan `shm_size: 512m` pada service PostgreSQL agar migrasi dan suite Filament tidak kehabisan shared memory. Pengaturan ini hanya ada di `docker-compose.yml`; konfigurasi production tidak ikut diubah.

Skrip memakai kredensial pengujian yang sama dengan `phpunit.xml` dan memastikan hanya database `pesantren_test_asrama_solo` yang dipilih. Tes dapat menjalankan migrasi dan menghapus data pada database itu; jangan arahkan konfigurasi ini ke database produksi.

Di Windows sandbox, PostgreSQL portable mungkin tidak dapat memulai proses server karena pembatasan restricted token. Bila database sudah berjalan, skrip cukup memeriksa koneksi dan meneruskan tes. Jika perlu menyalakan server, jalankan skrip dari PowerShell lokal.

## Menjalankan panel lokal untuk dicoba

Jalankan tes terlebih dahulu agar database uji siap, lalu buka server lokal:

```powershell
.\scripts\test-local.ps1
.\scripts\start-local.ps1 -Port 8088 -CreateSuperAdmin
```

Perintah kedua meminta sandi secara tersembunyi, membuat akun `superadmin@pesantren.test` hanya di database uji, menjalankan migrasi yang belum diterapkan, lalu membuka server di `http://127.0.0.1:8088/platform`. Port 8088 dipakai untuk sesi preview ini karena port 8000 sudah tertahan. Jangan gunakan alamat email/sandi ini sebagai akun produksi. Jika akun uji sudah dibuat, `-CreateSuperAdmin` mereset sandinya; jalankan tanpa opsi itu untuk sekadar membuka server.

Setelah login, alur CMS-02 dapat dicoba dari Website Builder: simpan draf, buka pratinjau, terbitkan, lalu pulihkan versi lama dari riwayat dan terbitkan kembali.

Untuk memeriksa halaman konfigurasi Provider AI Tenant secara visual, gunakan database uji dan smoke browser berikut. Perintah ini membuat akun superadmin disposable hanya pada database `pesantren_test_asrama_solo`; masukkan sandi secara interaktif dan jangan gunakan akun tersebut untuk production:

```powershell
.\scripts\start-local.ps1 -Port 18088 -CreateSuperAdmin
```

Dengan server tetap berjalan, buka PowerShell kedua dan jalankan smoke auth. Sandi hanya dibaca dari environment proses dan tidak ditulis ke repo:

```powershell
$env:BROWSER_MVP_BASE_URL = 'http://127.0.0.1:18088'
$env:PLATFORM_BROWSER_EMAIL = 'superadmin@pesantren.test'
$env:PLATFORM_BROWSER_PASSWORD = '<sandi-yang-dimasukkan-interaktif>'
$env:PLATFORM_BROWSER_PATHS = '/platform/platform-ai-provider-configs'
python tools/browser_platform_dashboard_smoke.py
```

Smoke memeriksa login, route auth, dan heading list `Provider AI tenant` tanpa membuat atau mengubah konfigurasi provider. Setelah selesai, hentikan server dengan `Ctrl+C` dan hapus akun uji/database sesuai kebutuhan sebelum menjalankan suite lain.

Login operator pusat memakai email dan kata sandi, tanpa tantangan MFA. Untuk memeriksa reset password, gunakan mailbox uji terpisah dan jangan mengirim tautan pemulihan ke akun produksi. Hentikan server dengan `Ctrl+C`. Tes berikutnya dapat mengosongkan sebagian tabel di database uji, jadi jalankan ulang tes hanya setelah selesai menjelajahi preview.

## Checklist testing pemilik produk

Gunakan sesi superadmin disposable pada localhost. Jangan memakai akun production, tenant Asy-Syifaa aktif, atau tenant lama di VPS. Jalankan checklist ini setelah stack dan akun uji siap.

### 1. Ruang Kendali `/platform`

- Buka `/platform` dan pastikan judul, fokus harian, serta delapan pintasan tampil.
- Klik angka Pendaftaran dan Pendampingan; halaman tujuan harus terbuka dengan filter status yang sesuai.
- Periksa tabel mitra: urutannya dampak tertinggi lalu nama, kendala dikelompokkan, dan `Pemeriksaan terakhir` membedakan waktu, belum ada data, atau gagal.
- Buka detail kendala dari tabel, lalu tutup dengan tombol, Escape, dan klik overlay. Fokus harus kembali ke tombol pemicu.
- Uji agenda `Pekan` dan `Bulan`, navigasi bulan, serta tombol `24 jam`, `7 hari`, dan `30 hari` pada telemetri.
- Pastikan kondisi kosong atau `Belum Ada Data` tidak ditampilkan sebagai angka sehat. Pada mobile, gunakan lebar sekitar `390x844` dan pastikan konten tetap dapat dibaca.

### 2. Live Chat AI

- Buka `/`, `/daftar`, dan `/chat`; pastikan widget tidak muncul dua kali dan percakapan tetap tersambung saat berpindah halaman.
- Kirim pertanyaan umum platform sebagai tamu. Pastikan jawaban memakai pengetahuan resmi dan citation yang terlihat bila tersedia.
- Uji `Hubungi petugas`: status berubah menjadi menunggu petugas dan AI tidak mengirim balasan ganda.
- Pada sesi operator, ambil alih, kirim balasan, lalu gunakan `Kembalikan ke AI`. Uji badge pesan belum dibaca ketika panel ditutup.
- Uji tampilan ponsel dan `prefers-reduced-motion`. Maskot tetap terlihat, tidak menutupi pesan utama, dan animasi memiliki fallback.

### 3. Blog Pusat dan Pustaka Media

- Buka `/platform/central-articles`, buat draf parsial, simpan, tutup, lalu buka kembali.
- Gunakan pratinjau desktop dan ponsel; pastikan media draf belum dapat diakses sebagai publik.
- Unggah gambar, PDF, audio, atau video dari `/platform/central-media-files`. Periksa progress, metadata, alt text, caption, dan retry bila ada kegagalan transient.
- Sisipkan gambar/galeri/media/embed YouTube atau Google Maps. Provider lain harus menjadi tautan aman atau ditolak, bukan iframe bebas.
- Terbitkan artikel dan buka `/blog` sebagai tamu. Pastikan sampul, alt text, judul, ringkasan, tanggal, dan URL tampil.
- Revisi artikel yang sudah terbit; versi publik lama harus tetap terlihat sampai draf baru diterbitkan. Jangan menghapus media yang masih dirujuk artikel publik.

### 4. Format laporan hasil uji

Catat setiap temuan dengan format berikut agar mudah ditindaklanjuti:

```text
URL / modul:
Viewport:
Langkah:
Hasil yang diharapkan:
Hasil aktual:
Severity: blocker / tinggi / sedang / rendah
Screenshot atau waktu kejadian:
```

Checklist ini membuktikan acceptance manual localhost saja. Ia tidak menggantikan acceptance tenant pilot, staging, production, provider eksternal, delivery WhatsApp/SMTP/push, atau approval rilis.

## Akses superadmin platform

Di server yang sudah memakai `.env` dan database pusat yang benar, buat akun pemilik platform dengan perintah interaktif berikut. Perintah meminta sandi secara tersembunyi, tidak memiliki sandi bawaan, dan hanya membuat akun pusat (`tenant_id = null`):

```bash
php artisan platform:super-admin pemilik@contoh.id --name="Nama Pemilik"
```

Login ke `/platform/login` memakai email dan kata sandi. Operator pusat dapat meminta tautan reset kata sandi lewat email; pastikan mailer server dapat mengirim email sebelum memeriksa alur pemulihan. Untuk mengatur ulang kata sandi akun superadmin pusat secara langsung, tambahkan `--reset-password`. Perintah menolak email yang terikat ke akun tenant atau akun pusat biasa.

Dasbor platform menampilkan waktu pemeriksaan, konektivitas database dan antrean, pekerjaan gagal, beban kasus dukungan, tenant, serta heartbeat scheduler dan tiga worker. Migrasi tabel heartbeat termasuk dalam rilis aplikasi. Konfigurasi produksi menjalankan service `scheduler`; worker harus memakai antrean default/notifikasi, broadcast, dan AI sesuai `docker-compose.production.yml`. Sinyal heartbeat berumur lebih dari tiga menit ditandai perlu ditinjau.
