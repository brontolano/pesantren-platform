# Staging dan batas rilis

## Pengaman konfigurasi runtime

Pada lingkungan selain `local` dan `testing`, bootstrap v2 menolak konfigurasi yang tidak memenuhi syarat dasar: `APP_KEY` Laravel valid, `APP_DEBUG=false`, `APP_URL` HTTPS publik, MFA operator wajib, cookie sesi `Secure` dan `HttpOnly`, PostgreSQL pusat memakai `sslmode=verify-full`, antrean dan cache memakai database pusat, mail memakai SMTP dengan implicit TLS (`MAIL_SCHEME=smtps`, port `465`, tanpa `MAIL_URL`), serta alamat proxy tepercaya eksplisit. Kebijakan debug, MFA, Secure cookie, dan TLS bawaan tidak dapat dilonggarkan lewat nilai environment pada produksi. Pesan penolakan hanya menyebut nama kunci konfigurasi, bukan nilainya.

Pasang sertifikat CA PostgreSQL yang sesuai pada host/container dan isi `DB_SSLROOTCERT` bila CA tidak ada di trust store sistem. Simpan `APP_KEY`, kredensial database, kredensial mail, dan nilai ClamAV melalui pengelola secret. Jangan membangun image dengan secret produksi. Image membuat struktur direktori dan symlink storage tanpa menjalankan aplikasi memakai kredensial palsu; konfigurasi runtime harus sudah lengkap sebelum web, scheduler, atau worker dinyalakan.

Migrasi v2 kini membuat tabel antrean pusat `jobs`, `job_batches`, dan `failed_jobs`. Jalankan worker dengan `php artisan queue:work database --queue=default --tries=3 --timeout=60`; `retry_after` database adalah 90 detik. Scheduler harus berjalan terpisah dan terus-menerus dengan `php artisan schedule:work`, atau memakai cron terkontrol. Pantau heartbeat, antrean tertunda, pekerjaan gagal, serta keberhasilan pengiriman email. Jadwal/perintah worker belum dibuktikan di staging.

V2 belum punya staging publik dari workflow repository. Sebelum staging disetujui, siapkan host/subdomain terpisah, database pusat dan database tenant v2, bucket/storage privat v2, kredensial runtime terpisah, mail sink, serta session cookie khusus. Set `APP_ENV=production` dan `PLATFORM_MFA_REQUIRED=true` secara eksplisit pada secret/config staging; kebijakan MFA wajib harus diverifikasi aktif sebelum operator memakai host tersebut. Validasi ulang role/policy, cookie Secure/HttpOnly/SameSite, TLS, proteksi CSRF, rate limit login/undangan, pencadangan, dan prosedur restore.

Middleware v2 memberi `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, dan `Permissions-Policy` pada seluruh respons. Di luar `local`/`testing`, CSP membatasi skrip, koneksi, formulir, dan aset ke origin sendiri; style inline tetap diizinkan untuk tema situs publik tenant. HSTS hanya diberikan pada request HTTPS di luar `local`/`testing`; rute `/platform/*` dan `/pondok/*` diberi `private, no-store`. Kebijakan ini tetap perlu diuji pada staging terhadap aset aktual, proxy/TLS, serta laporan pelanggaran browser; ia belum menggantikan audit keamanan independen.

Compose produksi root masih membangun aplikasi lama; jangan arahkan domain v2 ke Compose tersebut. V2 sekarang memiliki `apps/platform-v2/Dockerfile` yang dibangun dari root repo agar dependensi path `packages/pesantren-design-system` tersedia. Dockerfile memakai FrankenPHP/PHP 8.3, dependency Composer tanpa dev, build Vite, user runtime non-root, direktori tulis terbatas, endpoint health `/up`, dan cache immutable untuk aset bernama hash. `Dockerfile.dockerignore` mengecualikan `.env`, dependency lokal, fixture/test, cache, dan data unggahan agar tidak masuk build context. CI membangun image ini tanpa push; build image lokal belum terverifikasi pada workstation yang tidak memiliki Docker.

Image hanya melayani HTTP internal pada port 8080; ia tidak mempublikasikan port atau domain dan bukan deployment. Laravel menerima header `X-Forwarded-*` hanya dari IP/CIDR yang tercantum di `TRUSTED_PROXIES` (daftar dipisahkan koma); nilai kosong adalah default dan wildcard tidak digunakan. HTTPS ingress harus menimpa header forward dari klien sebelum meneruskan request. Target staging yang disetujui tetap harus menentukan alamat proxy tepercaya, menyediakan `APP_KEY`/database/session/mail/runtime secrets melalui secret manager, memasang storage privat dan publik persisten, menjalankan migrasi lewat prosedur terkontrol, serta menjalankan uji keamanan, isolasi tenant, restore dan performa. Image tidak menjalankan migrasi otomatis saat startup. Pin `FRANKENPHP_IMAGE` ke digest yang telah disetujui untuk setiap kandidat rilis; jangan gunakan tag bergerak sebagai bukti build reproducible.

Audit baca-saja melalui Hostinger Connector pada 29 November 2026 menemukan satu VPS dengan project Docker `pesantren-platform` yang berjalan untuk layanan lama. Inventaris tidak menampilkan project/container v2 atau staging terpisah. Hasil ini hanya menunjukkan metadata project/container; ia tidak membuktikan aplikasi sehat dari luar, pemetaan domain, kapasitas, backup, atau isolasi tenant.

Lampiran tiket dukungan hanya boleh diaktifkan setelah staging menyediakan ClamAV privat pada jaringan yang sama dengan aplikasi. Atur `SUPPORT_ATTACHMENT_SCAN_HOST`, `SUPPORT_ATTACHMENT_SCAN_PORT`, dan `SUPPORT_ATTACHMENT_SCAN_TIMEOUT`; unggahan akan ditolak jika konfigurasi kosong atau pemindai gagal. Verifikasi dengan berkas bersih, berkas uji EICAR sintetis yang disetujui untuk lingkungan uji, dan gangguan pemindai. Jangan mengirim data tenant ke layanan pemindaian publik.

Snapshot metrik Hostinger 22–29 November 2026 (336 sampel) mencatat CPU rata-rata 4,66% (p95 5,03%, maksimum 9,45%), RAM rata-rata 2,36 GiB (p95 2,40 GiB), dan ruang disk terpakai rata-rata 32,01 GiB pada VPS 100 GiB. Ini agregat seluruh beban yang sudah berjalan; ia tidak mengukur performa v2, beban puncak, I/O tenant, atau kapasitas aman untuk menambah aplikasi. Gunakan staging terisolasi untuk mengukur beban v2 sebelum mempertimbangkan produksi.

Kapasitas belum diketahui dari angka plan saja. VPS yang dipakai layanan lama menunjukkan 2 vCPU/8 GiB RAM, tetapi tak ada metrik headroom maupun beban sintetis untuk menilai apakah v2 aman ditambahkan. Ukur CPU/memori/p95 dan I/O pada staging terisolasi; jangan menambah runtime v2 ke server produksi atas asumsi kapasitas.

Rilis membutuhkan persetujuan terpisah. Jangan merge branch ke `main`, mengaktifkan workflow lama, mengubah DNS, atau memigrasikan data. Push ke branch v2 hanya menjalankan CI lint/test.

## Keputusan pemilik yang belum tersedia

| Keputusan | Status | Dampak |
| --- | --- | --- |
| Lembaga pilot dan satu alur operasional awal | Pondok Pesantren Islam Internasional Terpadu Asy-Syifaa Wal Mahmuudiyyah (`asy-syifaa.com`) dipilih; prioritas sekarang merapikan website internal `pesantren.online`; alur pilot berikutnya TBD | Jangan mulai modul operasional pilot sebelum alur disepakati. |
| Badan penerima kontribusi sukarela dan tata kelola, komplain, serta pengembalian | Penerima dan penanggung jawab tata kelola TBD; komplain direncanakan melalui WhatsApp tim support; nomor belum diberikan; model sukarela dan layanan tetap berjalan berlaku | Jangan terbitkan informasi rekening atau permintaan kontribusi sebelum penerima/tata kelola disahkan dan kanal komplain siap. |
| Dukungan AI/teknis jarak jauh dan onsite | Pemilik meminta dukungan AI dan teknis jarak jauh 24/7; onsite berdasarkan jadwal. Kapasitas, nomor WhatsApp, dan target respons/penyelesaian TBD | Jam yang dicatat bukan SLA. Jangan menjanjikan target respons sebelum kapasitas disetujui. |
| Retensi data | Belum ditetapkan. Menu CMS akan menampung kebijakan setelah diputuskan, tetapi tidak menjalankan penghapusan otomatis | Jangan masukkan data nyata tenant ke staging/pilot sebelum kebijakan dan dasar pemrosesannya ditinjau. |
| Target RPO/RTO | Belum dipahami/ditetapkan oleh pemilik. Menu CMS menjelaskan dan dapat mencatat target, tetapi tidak mengatur atau membuktikan backup/restore | Backup/restore belum dapat dinyatakan memenuhi target layanan. |

Pemilik meminta pengaturan operasional yang dapat disunting dari CMS. Perubahan ini menambah migrasi skema untuk database pusat, tetapi migrasi tidak dijalankan di lingkungan mana pun pada tahap lokal ini. Tidak ada staging, deployment, perubahan DNS, atau migrasi data.

## Checklist pra-staging

- Semua tes izin, retry, invite, login tenant dan isolation lulus pada PostgreSQL disposable.
- MFA operator aktif, akun bootstrap aman, tidak ada endpoint daftar publik operator.
- Restore database pusat, tenant, dan berkas diuji dari backup baru.
- Probe teknis tidak membaca isi data tenant.
- Review keamanan dilakukan pada domain canonicalization, dynamic connection, cookie/session, idempotency, race condition, token, audit, dan upload.

## Verifikasi domain tenant

Penyiapan tenant dan pengiriman undangan admin hanya tersedia setelah domain login kanonis lolos pemeriksaan TXT DNS. Superadmin membuat tantangan pada baris domain yang sesuai, memasang catatan TXT pada `_pesantren-online-verification.<domain>` dengan nilai `pesantren-online-verification=<token>`, lalu menjalankan pemeriksaan. Jika organisasi juga memiliki domain situs publik, domain tersebut harus mendapat tantangan dan verifikasi tersendiri; verifikasi domain publik tidak mengaktifkan login. Tantangan kedaluwarsa setelah tujuh hari; buat ulang untuk memutar token. Aplikasi menyimpan SHA-256 token pada registry pusat; nilai mentah hanya ditampilkan sementara kepada operator yang membuat tantangan dan tidak dimasukkan ke audit. Domain login hanya menerima rute ruang kerja `/pondok`; host domain publik hanya menerima beranda, logo, dan halaman situs publik. Domain yang belum terverifikasi tidak menerima fungsi tersebut. Pemeriksaan TXT bukan pemeriksaan sertifikat TLS; DNS dan TLS memiliki status serta pemilik tindak lanjut terpisah. Jangan mengubah DNS lewat otomasi; perubahan DNS tetap dikerjakan pemilik domain.

Fixture demo lokal dapat menandai domain demo sebagai terverifikasi agar login lokal tetap bisa dicoba. Seeder tidak boleh digunakan untuk membuat klaim kepemilikan domain publik.
- Uji keyboard, fokus, screen reader dasar, kontras, error form, dan viewport kecil selesai.
- LCP/INP/CLS dan p95 dicatat sebagai hasil lab beserta versi browser, server, ukuran fixture dan konfigurasi.
- Pemilik produk menyetujui host, akun operator, RPO/RTO, retensi, dan waktu staging.
