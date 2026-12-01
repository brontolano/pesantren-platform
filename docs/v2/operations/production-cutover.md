# Cutover produksi platform v2

Manifest ini menjalankan project Compose `pesantren-v2-live` secara terpisah dari aplikasi lama dan staging. Hanya service web v2 bergabung ke network ingress `pesantren-v2-proxy`; PostgreSQL, ClamAV, worker, scheduler, dan storage menggunakan project serta volume baru. Pada VPS saat cutover, network ingress memakai subnet `172.30.0.0/24`: Caddy memiliki IP tetap `.2`, staging `.3`, dan web v2 `.4`. Root Compose production mengikat IP Caddy `.2`; Compose v2 mengikat IP web `.4`. Verifikasi subnet dan pastikan alamat belum dipakai sebelum startup. Jangan menghapus project lama atau volume-nya saat cutover.

## Siapkan host

Simpan manifest `apps/platform-v2/compose.production.yml`, skrip PostgreSQL init, dan `.env` di direktori khusus `/opt/pesantren-v2-live`. Buat `.env` dengan izin `0600` dari `.env.production.example`, isi `APP_KEY` acak 32-byte dan tiga password basis data yang berbeda. Jangan commit `.env` atau sertifikat privat.

Terbitkan CA serta sertifikat server PostgreSQL dengan SAN `DNS:central-db`. Pasang `server.key` dengan pemilik UID/GID PostgreSQL 999 dan mode `0600`; sertifikat CA/server dapat dibaca container. Jalankan `docker compose -p pesantren-v2-live -f compose.production.yml config --quiet` sebelum startup. `sslmode=verify-full` harus berhasil dari service web sebelum migrasi.

Image rilis berbentuk `ghcr.io/brontolano/pesantren-platform-v2:sha-<commit>`. Pipeline mempublikasikan image setelah workflow `Platform v2 quality` sukses pada branch `main`. Paket GHCR publik dan pull tanpa autentikasi telah diverifikasi pada VPS. Deploy selalu dengan tag SHA terverifikasi, bukan tag bergerak.

Jalankan project baru, pastikan PostgreSQL, ClamAV, dan web sehat, lalu migrasikan database project baru saja. Buat akun owner lewat `php artisan platform:bootstrap-owner` secara interaktif. Perintah ini tidak menulis password ke log; aktifkan MFA setelah login. Jangan men-seed akun demo di produksi.

## Alihkan dan pulihkan

Pastikan service Caddy terhubung ke network ingress dengan IP `.2`, dan service web v2 sehat pada `.4:8080`. Buat satu route host `pesantren.online` ke `172.30.0.4:8080`, validasi konfigurasi, lalu reload Caddy. Jangan mengubah DNS, route tenant lain, `asy-syifaa.com`, n8n, WAHA, atau project lama.

Uji `https://pesantren.online/`, `/platform/login`, `/up`, TLS, serta domain tenant yang sudah ada. Jika gagal, hapus route baru dan reload Caddy untuk kembali ke upstream lama; pertahankan project dan volume v2 untuk diagnosis. Jangan hapus volume project lama saat masa observasi.

## Catatan operasional

SMTP disiapkan pada Hostinger Email `smtp.hostinger.com:465`; kirim undangan/pemulihan akun belum berfungsi sampai pemilik memasukkan password mailbox secara rahasia ke `.env` dan pengiriman uji berhasil. Backup/restore v2, retensi purge satu tahun, RPO/RTO terukur, dan uji beban tetap merupakan gate sebelum menerima data lembaga.
