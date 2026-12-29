# Panduan rilis aplikasi

Panduan ini menjelaskan cara menyiapkan rilis tanpa membuka konfigurasi lingkungan produksi. Nilai rahasia dan detail host harus disimpan di pengelola rahasia, bukan di repositori.

## Target produksi yang berlaku

Produksi hanya menggunakan project Docker **`pesantren-platform`** di `/opt/pesantren-platform` dan Dockerfile di root repository. Push ke `main` diambil oleh cron VPS melalui `/opt/deploy.sh`.

Jangan membuat atau memilih `pesantren-v2-live` maupun `pesantren-v2-stage`. `apps/platform-v2` adalah referensi pengembangan, bukan target image production. Halaman utama dan dashboard pusat memakai ekspor Next.js dari `frontend/central` yang dilayani Laravel. Hanya aset `/_next/static/` yang dipublikasikan langsung. Dokumen HTML panel tetap berada di luar `public/`.

Sesudah rilis, pastikan halaman utama memuat “Kerja rapi.” beserta aset `/_next/static/`. Periksa `/up`, `/platform/login`, dan akses tanpa sesi ke `/platform/api/dashboard` dengan header `Accept: application/json`. API wajib menolak tamu. Masuk sebagai superadmin pusat, buka `/platform`, lalu uji tombol Perbarui dan navigasi ke modul. Jangan menyalin isi respons admin atau token sesi ke log.

Sebelum rilis, verifikasi route `pesantren.online` tidak memiliki file tenant Caddy lama, lalu cek `/` dan `/platform/login` berstatus HTTP 200. Jangan menghapus volume, database, atau project `pesantren-platform`.

Repositori tidak menetapkan bahwa setiap perubahan branch otomatis menjadi rilis produksi. Sebelum merge atau rilis, periksa konfigurasi pipeline yang aktif dan pastikan targetnya lingkungan yang dimaksud.

## Prosedur deployment VPS yang menjadi acuan

Gunakan prosedur ini ketika commit sudah berada di `origin/main` tetapi versi live perlu dipastikan mengikuti commit terbaru. Jalankan dari `/opt/pesantren-platform` di VPS:

```bash
cd /opt/pesantren-platform
git fetch origin main
git reset --hard origin/main
docker compose -f docker-compose.production.yml config --quiet
docker compose -f docker-compose.production.yml up -d --build app
docker compose -f docker-compose.production.yml exec -T app php artisan optimize:clear
curl -sS https://pesantren.online/ | grep -o '<title>[^<]*</title>'
```

Deployment dianggap berhasil jika `git rev-parse HEAD` sama dengan `git rev-parse origin/main`, container `app` berstatus `healthy`, dan pemeriksaan HTTP menampilkan judul versi terbaru. Periksa log dengan `tail -80 /var/log/pesantren-platform-deploy.log` bila hasilnya belum berubah.

Jangan menghapus volume, database, atau project Docker `pesantren-platform`. Jangan menjalankan `git reset --hard` pada VPS lain atau project retired.

## Alur rilis

1. Tinjau perubahan kode, migrasi, izin, dan dokumentasi. Pastikan pemeriksaan CI untuk commit kandidat lulus.
2. Bangun image dari commit yang ditinjau dan catat digest serta hasil build.
3. Pasang image di staging terisolasi menggunakan rahasia yang disiapkan di luar repositori.
4. Jalankan migrasi sesuai prosedur yang disetujui. Aplikasi tidak menjalankan migrasi otomatis saat startup.
5. Uji login pusat dengan email + kata sandi dan tautan reset email, autentikasi yang berlaku pada panel tenant, isolasi tenant, email, antrean, penjadwal, unggahan privat, aksesibilitas, pemulihan cadangan, serta pemantauan.
6. Dapatkan persetujuan pemilik sebelum perubahan lalu lintas produksi. Siapkan cara mengembalikan layanan ke versi sebelumnya.

Jangan gunakan data santri nyata di staging sebelum kebijakan akses, retensi, dan pemulihan disetujui. Gunakan akun serta data sintetis.

## Rahasia dan data

Sediakan APP_KEY, kredensial PostgreSQL, SMTP, penyimpanan berkas, dan kredensial pemindai lampiran melalui pengelola rahasia. Jangan memasukkannya ke image, berkas contoh, log, tiket, atau tangkapan layar.

Simpan data pusat, basis data tenant, unggahan privat, dan berkas publik pada volume persisten yang terpisah sesuai klasifikasi data. Batasi akses operator dan proses aplikasi. Uji pemulihan dari cadangan sebelum rilis.

## Pemantauan dan pemulihan

Periksa health check aplikasi, log proses, antrean tertunda/gagal, hasil pengiriman email, dan status migrasi setelah pemasangan. Hindari mencatat kata sandi, token, isi tiket, atau data pribadi dalam log.

Sebelum rilis, uji prosedur rollback dengan kandidat dan data sintetis. Kembalikan lalu lintas ke versi sebelumnya bila pemeriksaan kesehatan atau fungsi utama gagal. Jangan menghapus volume atau menjalankan migrasi mundur yang menghapus data tanpa rencana pemulihan yang sudah diuji.

## Status kandidat saat ini

V2 belum memiliki penerimaan staging yang lengkap. Belum ada bukti end-to-end untuk pemulihan seluruh data tenant dan berkas, pengukuran performa staging, uji aksesibilitas, pengiriman email nyata, atau latihan rollback. Jangan menafsirkan build image atau tes lokal sebagai persetujuan rilis produksi.
