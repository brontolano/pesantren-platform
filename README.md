# Pesantren Platform

Platform ERP pesantren white-label berbasis Laravel multi-tenant. Repo ini memuat aplikasi production utama dan modul operasional pesantren.

## Stack

- Laravel 13
- Filament 5
- stancl/tenancy
- spatie/laravel-permission
- nwidart/laravel-modules
- Inertia.js + Vue 3
- PostgreSQL 16
- Redis 7
- Docker Compose + Traefik
- FrankenPHP + Caddy internal untuk menjalankan Laravel

Routing produksi: Traefik menangani HTTPS dan routing publik; FrankenPHP menjalankan HTTP internal aplikasi. Caddy tetap menjadi web server internal FrankenPHP, bukan reverse proxy publik.

## Mulai dari sini untuk pengembangan

Sebelum mengubah modul, baca [peta dokumentasi aktif](docs/README.md). Urutan konteks yang disarankan:

1. [TEAM-CONTEXT](docs/development/TEAM-CONTEXT.md) — konteks ekosistem, pembagian tanggung jawab tim, batas tenancy, dan status implementasi.
2. [PRD redesign](docs/product/PRD-REDESIGN-PESANTREN-ONLINE.md) — arah produk utama situs pusat, dashboard, tenant, dan modul.
3. [PRD Dashboard Platform](docs/product/PRD-DASHBOARD-PLATFORM.md) — kebutuhan `/platform`, Live Chat AI, Blog Pusat, notifikasi, dan monitoring.
4. [Rencana modul dashboard](docs/development/PRD-DASHBOARD-MODULE-PLAN.md) — breakdown requirement ID, acceptance criteria, risiko, dan gate verifikasi.
5. [Owner decisions](docs/development/OWNER-DECISIONS.md) — keputusan produk yang sudah disetujui dan tidak boleh diimprovisasi ulang.
6. [Local testing](docs/operations/LOCAL-TESTING.md) — cara menjalankan pemeriksaan lokal terkecil yang relevan.

`docs/product/PRD.md` tetap menjadi PRD operasional lama dan tidak boleh dicampur dengan PRD redesign tanpa keputusan pemilik produk.

## Menjalankan Lokal

### Langkah 1 — Hosts file (sekali saja)

Tambahkan ke `C:\Windows\System32\drivers\etc\hosts` (sebagai Administrator):

```text
127.0.0.1 asy-syifaa.localhost demo.localhost
```

### Langkah 2 — Build & jalankan container

Pada Windows, jika perintah `docker` belum dikenali oleh PowerShell, tambahkan path Docker Desktop untuk sesi terminal tersebut:

```powershell
$env:Path = "C:\Users\User\AppData\Local\Programs\DockerDesktop\resources\bin;$env:Path"
```

Lalu jalankan:

```bash
docker compose up -d --build
```

Development lokal saat ini menjalankan app, PostgreSQL, dan Redis. `n8n` serta `WAHA` berada di profile `notifikasi` dan tidak dijalankan sebelum integrasi lokalnya disiapkan:

```bash
docker compose --profile notifikasi up -d
```

### Langkah 3 — Setup (WAJIB setelah build pertama)

```bash
bash scripts/dev-setup.sh
```

Script ini otomatis: install vendor, migrasi, seeder, cache Filament, cache Laravel.

**Mengapa wajib?** Platform ini punya 40+ Filament resources dari 12 modul. Tanpa cache, panel admin timeout 30 detik saat loading. `filament:cache-components` menyelesaikan masalah ini.

### Langkah 4 — Buat tenant

```bash
docker compose exec app php artisan tenant:create "Asy-Syifaa" asy-syifaa
docker compose exec app php artisan tenant:create "Demo" demo
```

### URL Lokal

- `http://localhost:8000` — Landing page
- `http://asy-syifaa.localhost:8000/admin` — Panel admin Asy-Syifaa
- `http://demo.localhost:8000/admin` — Panel admin Demo

Login: `admin@asy-syifaa.localhost` / `password`

### Setelah update kode

```bash
# Jika mengubah resource/page Filament baru:
docker compose exec app php artisan filament:cache-components

# Jika mengubah route:
docker compose exec app php artisan route:cache

# Jika mengubah config:
docker compose exec app php artisan config:cache

# Jika ada masalah aneh — clear semua cache:
docker compose exec app php artisan optimize:clear && bash scripts/dev-setup.sh
```

## Testing Lokal

Jalankan test dari host atau CI runner. `phpunit.xml` memakai `DB_HOST=127.0.0.1` agar cocok dengan service PostgreSQL yang diekspos oleh Docker/Actions.

```bash
php artisan test
```

Prasyarat:

- container PostgreSQL dan Redis sudah hidup
- port `5432` dan `6379` terbuka di host lokal

Jika ingin menjalankan test dari dalam container `app`, override host database saat eksekusi:

```bash
docker compose exec -e DB_HOST=postgres app php artisan test
```

### Gate WAJIB pra-deploy: render-test panel ter-autentikasi

Setiap perubahan yang menyentuh panel Filament (resource, page, widget, ikon
navigasi, `navigationGroup`, provider panel) **WAJIB** lulus smoke test authed
sebelum deploy — halaman login tetap 200 walau dashboard/resource 500, jadi
smoke tak-login TIDAK cukup (riwayat insiden 500 produksi: ikon grup nav
Filament v5, `statePath`, unwrap Setting array):

```bash
php -d memory_limit=2G vendor/bin/phpunit --filter TenantPanelAuthedSmokeTest
```

Test ini me-render dashboard + daftar path inti + **sweep dinamis semua
resource yang terdaftar di panel tenant** (resource baru otomatis ikut teruji).
Perubahan jalur uang (Tagihan/Pembayaran/Ledger) juga wajib lulus
`TagihanRutinIdempotencyTest`, `PembayaranInvarianTest`, `IntegritasUangTest`,
dan `LedgerAutoJurnalTest`.

### Gate CI hijau: Lint

`lint.yml` menjalankan `vendor/bin/pint --test` tanpa basis data. Periksa hasil
run terbaru sebelum menganggap suatu pemeriksaan sebagai syarat merge. Deploy
cron VPS tidak menunggu status CI.

## CI/CD

### CI

Workflow [lint.yml](.github/workflows/lint.yml) dan [test.yml](.github/workflows/test.yml) berjalan pada `push` serta `pull_request` ke `main`. Pemeriksaan CI tidak otomatis menahan cron deploy VPS.

### CD

Produksi saat ini memakai pola VPS menarik perubahan dari GitHub. Cron di VPS memeriksa `origin/main` sekitar setiap lima menit lalu menjalankan `/opt/deploy.sh` hanya saat commit berubah. Detail dan batasnya ada di [docs/DEPLOY-VPS.md](docs/DEPLOY-VPS.md).

Workflow [deploy.yml](.github/workflows/deploy.yml) hanya memiliki pemicu manual. Jangan menganggap push ke `main` memulai workflow deploy GitHub Actions.

## Dokumentasi

Indeks dokumentasi aktif ada di [docs/README.md](docs/README.md). Dokumentasi historis, mockup, dan eksperimen tidak disimpan di repository aktif.

## Halaman error

Saat ini tersedia halaman custom `403`. Halaman `404` dan `500` masih memakai fallback Laravel sampai dibuat dan diuji.

## Mengembangkan dengan Codex

Codex membaca [AGENTS.md](AGENTS.md) sebagai petunjuk proyek. Mulai dari satu
alur pengguna, petakan ke ID di PRD baru, lalu implementasikan setelah rencana
ditinjau. Lihat [panduan kerja Codex](docs/VIBE-CODING-PRD.md) untuk prompt
yang bisa langsung dipakai.

## Monitoring

Monitoring memakai tool siap pakai, bukan dibangun sendiri:

- Lokal/opsional: service `uptime-kuma` dengan profile `monitoring`
- Production ringan: Uptime Kuma self-hosted atau UptimeRobot

Menjalankan Uptime Kuma lokal:

```bash
docker compose --profile monitoring up -d uptime-kuma
```

URL monitoring lokal:

- `http://localhost:3001`

Monitor minimum yang disarankan:

- `http://localhost:8000`
- `http://localhost:8000/admin`
- health endpoint tenant/production yang nanti dipakai live

## Catatan Operasional

- Server production harus sudah memiliki Docker Engine + Docker Compose plugin.
- Container `app` harus dapat menjalankan `php artisan` dan `composer install`.
- Bila struktur production berbeda dari asumsi workflow ini, ubah nilai `VPS_PATH` atau perintah di workflow sebelum dipakai live.
