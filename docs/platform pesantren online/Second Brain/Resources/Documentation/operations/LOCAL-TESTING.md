# Menjalankan pemeriksaan lokal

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

Perintah `createdb` hanya perlu dijalankan sekali dan akan gagal bila database sudah ada. Base `Tests\\TestCase` dan trait database menerima `TEST_DB_*` dengan fallback ke `DB_*`; gunakan hanya database disposable, jangan arahkan ke database produksi.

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

MFA email dikirim melalui mailer log. Untuk memperoleh kode, periksa entri terbaru di `storage/logs/laravel.log` pada mesin lokal. Hentikan server dengan `Ctrl+C`. Tes berikutnya dapat mengosongkan sebagian tabel di database uji, jadi jalankan ulang tes hanya setelah selesai menjelajahi preview.

## Akses superadmin platform

Di server yang sudah memakai `.env` dan database pusat yang benar, buat akun pemilik platform dengan perintah interaktif berikut. Perintah meminta sandi secara tersembunyi, tidak memiliki sandi bawaan, dan hanya membuat akun pusat (`tenant_id = null`):

```bash
php artisan platform:super-admin pemilik@contoh.id --name="Nama Pemilik"
```

Login ke `/platform/login`. Login superadmin mewajibkan MFA email; pastikan mailer server dapat mengirim email. Untuk mereset sandi akun superadmin pusat yang sudah ada, tambahkan `--reset-password`. Perintah menolak email yang terikat ke akun tenant atau akun pusat biasa.

Dasbor platform menampilkan waktu pemeriksaan, konektivitas database dan antrean, pekerjaan gagal, beban kasus dukungan, tenant, serta heartbeat scheduler dan tiga worker. Migrasi tabel heartbeat termasuk dalam rilis aplikasi. Konfigurasi produksi menjalankan service `scheduler`; worker harus memakai antrean default/notifikasi, broadcast, dan AI sesuai `docker-compose.production.yml`. Sinyal heartbeat berumur lebih dari tiga menit ditandai perlu ditinjau.
