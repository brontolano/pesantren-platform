# Pesantren Platform

Ekosistem digital yang modular dan multi-tenant untuk lembaga pendidikan, keagamaan, dan sosial—berangkat dari kebutuhan pesantren.

[Website resmi](https://pesantren.online) · [Dokumentasi](docs/README.md) · [PRD Pesantren.online](docs/product/PRD-REDESIGN-PESANTREN-ONLINE.md)

> **Fokus saat ini:** website pusat Pesantren.online dan panel admin pusat. Pengembangan demo.pesantren.online ditunda. Modul untuk kebutuhan tenant/mitra akan dirancang dan dikembangkan bersama pemilik produk pada tahap berikutnya.

## Tentang produk

Repositori ini berisi codebase Laravel utama untuk platform dan modul operasional pesantren. Satu registry pusat mengelola lembaga dan layanan; data serta akses tiap tenant harus tetap terisolasi.

Kemampuan platform dirancang modular agar lembaga dapat menggunakan fitur sesuai kebutuhan dan kesiapan. Isi PRD adalah arah produk dan tidak otomatis berarti semua fitur telah disetujui atau tersedia. Lihat status serta keputusan terbaru di dokumentasi produk.

## Teknologi

- Laravel 13 dan PHP 8.3
- Vue 3 dan Inertia.js
- Filament 5
- stancl/tenancy, spatie/laravel-permission, dan nwidart/laravel-modules
- PostgreSQL 16 dan Redis 7
- Docker Compose, Traefik, dan FrankenPHP

Di produksi, Traefik menangani HTTPS dan routing publik. FrankenPHP menjalankan aplikasi melalui Caddy internal; Caddy bukan reverse proxy TLS publik.

## Peta repositori

| Lokasi | Isi |
| --- | --- |
| app/ | Fondasi aplikasi Laravel |
| Modules/ | Modul operasional |
| resources/ | Antarmuka Vue, aset, dan view |
| routes/ | Routing aplikasi |
| docs/ | Dokumentasi produk, arsitektur, pengembangan, dan operasi |

## Mulai di sini

Sebelum mengubah aplikasi, baca:

1. [Indeks dokumentasi aktif](docs/README.md)
2. [Konteks dan handoff tim](docs/development/TEAM-CONTEXT.md)
3. [PRD Pesantren.online](docs/product/PRD-REDESIGN-PESANTREN-ONLINE.md)
4. [Blueprint arsitektur](docs/architecture/BLUEPRINT-ARSITEKTUR.md)
5. [Keputusan pemilik produk](docs/development/OWNER-DECISIONS.md)
6. [Petunjuk proyek](AGENTS.md)

docs/product/PRD.md adalah PRD operasional lama. Jangan mencampur cakupannya dengan PRD Pesantren.online tanpa keputusan pemilik produk.

## Pengembangan dan pengujian

Gunakan [panduan pemeriksaan lokal](docs/operations/LOCAL-TESTING.md) untuk prasyarat, setup, database uji, perintah test, dan preview lokal. Ikuti versi dependensi dari composer.lock dan package-lock.json.

- Gunakan database khusus pengujian; jangan arahkan test ke database produksi.
- Jangan memasukkan rahasia atau data santri ke GitHub.
- Perubahan tenant harus memeriksa konteks tenant dan otorisasi di server, termasuk query, ekspor, lampiran, antrean, cache, dan notifikasi.
- Untuk perubahan UI, cakup juga validasi, fokus keyboard, kondisi kosong/gagal, dan tampilan ponsel.

## CI dan deployment

Workflow lint dan test berjalan pada push serta pull request ke main. Produksi mengikuti origin/main melalui cron VPS sekitar setiap lima menit. Workflow [deploy.yml](.github/workflows/deploy.yml) hanya menyediakan pemicu manual; push ke main tidak memulai deploy GitHub Actions.

Sebelum rilis, ikuti [catatan deployment VPS](docs/operations/DEPLOY-VPS.md) dan persyaratan rilis di [AGENTS.md](AGENTS.md).
