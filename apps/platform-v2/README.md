# Superadmin dan onboarding tenant v2

Aplikasi Laravel 13 mandiri untuk operator platform dan admin organisasi. UI Blade memakai Livewire 4 sebagai opsi interaksi lanjutan; shell dan komponen dasar berasal dari `brontolano/pesantren-online-design-system`, tanpa Filament. Registri pusat menggunakan PostgreSQL 16. Setiap organisasi mendapat database tenant tersendiri. Identitas operator dan admin tenant memakai guard serta cookie sesi berbeda.

## Kebutuhan

- PHP 8.3+, Composer 2, Node.js 24 LTS, PostgreSQL 16.
- Ekstensi PHP `ctype`, `json`, `mbstring`, `openssl`, `pdo`, dan `pdo_pgsql`.
- Mail sink lokal, misalnya Mailpit, pada `127.0.0.1:1025`.
- Provisioning role PostgreSQL terpisah dengan izin `CREATEDB` dan `CREATEROLE`; kredensialnya hanya diisi lewat lingkungan lokal/deployment.

## Menjalankan lokal

Jalankan perintah dari direktori `apps/platform-v2`:

```sh
cp .env.example .env
composer install
php artisan key:generate
```

Untuk menjalankan server lokal dengan PostgreSQL, isi koneksi registri, kredensial provisioning lokal, dan mail sink lokal di `.env`. Database registri harus sudah dibuat. Selanjutnya:

```sh
composer dump-autoload
php artisan vendor:publish --tag=pesantren-ui-assets --force
php artisan migrate --database=central --force
php artisan db:seed --database=central
php artisan platform:bootstrap-owner
npm ci
npm run build
php artisan serve
```

Perintah di atas hanya untuk pengembangan lokal. Jangan menjalankan `db:seed`, `php artisan serve`, atau build Node di server publik. Untuk staging/produksi, gunakan image melalui `apps/platform-v2/Dockerfile`, konfigurasi dan secret terpisah, serta manifest terisolasi [`compose.production.yml`](compose.production.yml). Lihat [panduan cutover produksi](../../docs/v2/operations/production-cutover.md) dan [batas staging/rilis](../../docs/v2/operations/staging.md). v2 kini live di `https://pesantren.online`; perubahan infrastruktur harus mempertahankan batas isolasi dan jalur rollback.

Jalankan `platform:bootstrap-owner` secara interaktif setelah migrasi pertama dan sebelum aplikasi dibuka ke operator. Perintah ini hanya berjalan saat belum ada pemilik aktif, meminta kata sandi tanpa mencetaknya, serta menulis jejak audit. Pemilik berikutnya diundang lewat menu **Akun Operator**. Owner pertama mengaktifkan MFA saat masuk sebelum mulai mengelola platform; kebijakan runtime produksi mewajibkan MFA.

### Pratinjau lokal tanpa server PostgreSQL

Mode ini hanya untuk pengembangan lokal. Ia memakai satu file SQLite untuk registri pusat dan satu file per database tenant. Provisioning PostgreSQL tetap menjadi jalur deployment.

```sh
cp .env.example .env
php artisan key:generate
```

Atur `APP_ENV=local`, `APP_URL=http://127.0.0.1:8001`, `DB_CENTRAL_DRIVER=sqlite`, `DB_CENTRAL_DATABASE=database/pesantren-v2-local.sqlite`, `SESSION_DRIVER=file`, `CACHE_STORE=file`, `MAIL_MAILER=log`, serta `DEMO_OPERATOR_EMAIL` dan `DEMO_OPERATOR_PASSWORD` unik untuk mesin lokal (minimal 16 karakter). Lalu jalankan:

```sh
composer install --no-interaction
php artisan migrate --database=central --force
php artisan db:seed --database=central
php artisan db:seed --class=DemoDataSeeder --database=central
php artisan storage:link
npm install
npm run build
php artisan serve --host=127.0.0.1 --port=8001
```

Login Konsol Superadmin tersedia langsung di `http://127.0.0.1:8001/platform/login`; dashboard setelah autentikasi ada di `http://127.0.0.1:8001/platform`. Landing utama lokal di `http://127.0.0.1:8000` menautkan ke halaman login itu melalui `PLATFORM_V2_URL`. Gunakan operator lokal yang diatur melalui `DEMO_OPERATOR_EMAIL` dan `DEMO_OPERATOR_PASSWORD`.

Halaman login platform dan admin pesantren menyediakan tautan **Lupa kata sandi?**. Permintaan pemulihan menampilkan respons generik untuk mencegah enumerasi akun, dibatasi lajunya, dan memakai token sekali pakai yang disimpan pada database akun terkait. Pemulihan admin pesantren hanya dapat dipakai melalui domain tenant yang benar. Pengiriman email mengikuti konfigurasi mail Laravel; gunakan `MAIL_MAILER=log` untuk pratinjau lokal. SMTP produksi sudah diarahkan ke Hostinger Email, tetapi password mailbox belum dimasukkan dan uji kirim/terima, SPF/DKIM/DMARC, serta pemantauan antrean belum diverifikasi; undangan dan pemulihan email belum aktif.

Untuk menghubungkan landing utama ke aplikasi pratinjau, setel `PLATFORM_V2_URL=http://127.0.0.1:8001` pada `.env` aplikasi utama, lalu mulai ulang server utama. Akses masuk operator lokal menggunakan nilai `DEMO_OPERATOR_EMAIL` dan `DEMO_OPERATOR_PASSWORD` yang Anda set sendiri. Jangan memakai kredensial demo lokal pada staging atau produksi.

Untuk mengisi ruang platform dengan data contoh fiktif, setel `DEMO_OPERATOR_EMAIL` dan `DEMO_OPERATOR_PASSWORD` lokal (minimal 16 karakter), lalu jalankan:

```sh
php artisan db:seed --class=DemoDataSeeder --database=central
```

Seeder menolak environment selain `local`. Draf contoh memakai domain `demo-pesantren-v2.test`; arahkan nama tersebut ke host lokal untuk mencoba alur admin tenant. Saat operator menyiapkan draf, database tenant dibuat, skema tenant dimigrasikan, dan undangan dikirim ke mail sink. Kode undangan berumur pendek, hanya tersimpan sebagai hash di registri, dan hanya dapat dipakai sekali.

### Dukungan donasi platform

Halaman `/platform/donasi` mengelola rekening bank dan logo raster, permintaan manual untuk pesantren dengan penyiapan siap dan layanan aktif, jadwal permintaan sukarela berkala untuk pesantren aktif, serta pencocokan transfer secara manual. Angka yang dikonfirmasi dicatat sebagai donasi sosial, bukan pendapatan langganan. Admin pesantren melaporkan transfer di `/pondok/donasi`; operator baru menandainya diterima setelah mencocokkan mutasi rekening. Tidak membayar permintaan donasi tidak mengubah akses layanan.

Jadwal otomatis mati secara default dan memerlukan minimal satu rekening aktif. Untuk menjalankannya di lokal, gunakan `php artisan schedule:work`; production harus menjalankan `php artisan schedule:run` setiap menit. Permintaan otomatis muncul di portal admin saat periode jatuh tempo dan tidak mengirim email.

Logo bank menerima PNG/JPG/WebP maksimal 1 MB melalui pemilik platform dan disajikan lewat disk publik Laravel. Jalankan `php artisan storage:link` setelah instalasi. Nomor rekening ditampilkan kepada admin pesantren agar mereka dapat transfer; akses pengaturannya dibatasi ke pemilik platform.

### Tiket dukungan tenant

Admin pesantren mengirim dan memantau tiket melalui `/pondok/dukungan`. Operator dengan izin `support.tickets.view` dan `support.tickets.manage` mengelola antrean di `/platform/dukungan/tiket`. Balasan tenant-visible terpisah dari catatan internal; percakapan tenant hanya menampilkan tiket organisasi yang domainnya sedang terverifikasi. Status, prioritas, penugasan, serta unduhan lampiran dicatat di audit.

Lampiran dibatasi hingga tiga file JPG/PNG/PDF, masing-masing maksimal 5 MB, dan disimpan privat (bukan disk `public`). Belum ada pemindaian malware atau target SLA. Sampai kontrol itu disepakati dan tersedia, jangan mengunggah berkas sensitif atau data santri. Lihat [panduan tiket dukungan](../../docs/v2/operations/support-tickets.md).

### Pengumuman platform

Operator berizin membuat pengumuman di `/platform/pengumuman`. Pengumuman melewati pratinjau audiens/konten dan konfirmasi; tujuannya dapat semua pesantren siap atau satu domain kanonis. Admin pesantren membaca dan mengarsipkan pesan pada `/pondok/pesan`; urgensi mendesak tidak bisa diarsipkan. Fitur ini hanya kotak masuk aplikasi, belum mengirim email atau WhatsApp. Lihat [panduan pengumuman](../../docs/v2/operations/announcements.md).

## Pemeriksaan

Feature test memakai registri SQLite `:memory:` secara default agar tidak menyentuh file demo lokal. CI mengganti driver ke PostgreSQL 16 dengan database khusus `platform_v2_test`; fixture database tenant menggunakan SQLite sementara. Jangan arahkan test ke registri produksi.

```sh
php artisan test
node scripts/verify-foundation.mjs
node scripts/verify-onboarding.mjs
node scripts/verify-tenant-boundary.mjs
node scripts/verify-operations.mjs
```

Setiap verifier menjalankan feature test terkait dan hanya mencetak marker sukses bila proses test berakhir sukses. Operator produksi harus menyelesaikan pendaftaran MFA pada sesi masuk pertama.

## Sistem desain lokal

Composer memakai path repository `../../packages/pesantren-design-system`. Instalasi produksi harus membawa paket itu di lokasi relatif yang sama, atau mengganti path repository dengan versi paket rilis. Setelah aset diterbitkan, layout memuat `public/vendor/pesantren-ui/pesantren-ui.css`. Komponen tabel menyediakan tabel semantik desktop dan kartu `<dl>` dengan label pada layar sempit.

`composer.lock` dan `package-lock.json` harus disimpan bersama perubahan dependensi dan ditinjau melalui `composer validate`, `composer install`, serta build frontend pada PHP 8.3 dan Node.js 24. Pada checkout aplikasi di luar monorepo, sertakan paket design system atau gunakan URL repositori GitHub yang didokumentasikan di README paket.
