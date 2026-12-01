# Pesantren.online v2

Pesantren.online v2 adalah fondasi SaaS multi-tenant berbasis Laravel 13 yang dikembangkan terpisah dari aplikasi lama. Aplikasi berada di `apps/platform-v2`; data pusat dan basis data tenant terpisah. Paket UI Laravel ada di `packages/pesantren-design-system` dan juga diterbitkan di [brontolano/pesantren-online-design-system](https://github.com/brontolano/pesantren-online-design-system).

## Status rilis

V2 masih dalam tahap pengembangan dan validasi lokal. Belum tersedia staging publik yang disetujui, dan aplikasi belum dinyatakan siap untuk produksi. Pilot, penerima dan tata kelola kontribusi sukarela, retensi data, target pemulihan, serta kapasitas dukungan masih menunggu keputusan. Lihat [status rilis dan batas yang belum dipenuhi](docs/v2/README.md#status-kesiapan).

## Mulai membaca

- [Indeks dokumentasi v2](docs/v2/README.md)
- [Panduan instalasi lokal](docs/v2/operations/installation.md)
- [Arsitektur dan tenancy](docs/v2/architecture/ADR-001-stack-tenancy.md)
- [Panduan UI dan paket desain](docs/v2/design-system/guide.md)
- [Model izin dan batas tenant](docs/v2/product/permissions-and-tenancy.md)
- [Prosedur verifikasi](docs/v2/testing/verification.md)
- [Batas staging dan rilis](docs/v2/operations/staging.md)

## Cakupan saat ini

Fondasi mencakup konsol operator platform, penyiapan tenant, undangan admin, katalog modul, domain, dukungan, pengumuman, kontribusi sukarela manual, dan profil situs publik tenant. Detail kemampuan serta backlog berada di [roadmap](docs/v2/product/roadmap.md).

PPDB, kesantrian, keuangan, dan Portal Orang Tua belum menjadi fitur aktif v2. Panel pusat tidak membaca data santri; modul yang belum dirilis harus tetap ditolak oleh otorisasi server. Penghapusan permanen dan impersonasi belum tersedia.

## Prinsip operasional

Pakai data sintetis dan kredensial lokal. Jangan hubungkan v2 ke basis data, bucket, sesi, antrean, atau domain aplikasi lama. Jangan mengaktifkan layanan publik sebelum semua gerbang keamanan, pencadangan/pemulihan, operasi, dan penerimaan staging dibuktikan lulus.

Laravel Boost bersifat opsional untuk bantuan IDE saat pengembangan. SDK runtime `laravel/ai` dan kredensial provider AI bukan bagian dari fondasi v2.
