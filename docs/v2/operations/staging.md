# Persiapan staging dan batas rilis

Dokumen ini menjelaskan syarat teknis sebelum Pesantren.online v2 diuji di staging atau dirilis. Rilis publik belum dinyatakan siap sampai seluruh syarat penerimaan di bagian akhir dipenuhi.

## Konfigurasi runtime

Di luar lingkungan lokal dan pengujian, aplikasi menolak konfigurasi dasar yang tidak aman. Syaratnya mencakup APP_KEY yang valid, APP_DEBUG=false, APP_URL HTTPS, MFA operator wajib, cookie sesi Secure dan HttpOnly, PostgreSQL dengan verifikasi sertifikat, antrean dan cache persisten, SMTP dengan TLS implisit, serta daftar proxy tepercaya yang eksplisit. Pesan konfigurasi yang ditolak hanya menyebut nama kunci, bukan nilainya.

Pasang sertifikat CA PostgreSQL yang sesuai dan atur DB_SSLROOTCERT bila sertifikat tidak tersedia di trust store sistem. Simpan APP_KEY, kredensial database dan email, serta nilai pemindai lampiran di pengelola rahasia. Jangan masukkan rahasia produksi ke image atau repositori. Lengkapi konfigurasi runtime sebelum menyalakan aplikasi, penjadwal, atau pekerja antrean.

Pengiriman email undangan dan pemulihan akun harus memakai akun SMTP yang disetujui pemilik. Untuk Hostinger Email, gunakan `smtp.hostinger.com` dengan SSL pada port `465` (STARTTLS port `587` dapat digunakan bila ada masalah enkripsi), `MAIL_SCHEME=smtps`, username mailbox penuh, dan alamat pengirim yang sama ([panduan resmi Hostinger](https://www.hostinger.com/support/1575756-how-to-get-email-account-configuration-details-for-hostinger-email/)). Mailbox `admin@pesantren.online` sudah dibuat, tetapi password SMTP belum disiapkan untuk aplikasi dan uji kirim/terima belum dilakukan. Simpan password hanya di pengelola rahasia.

## Proses aplikasi

Migrasi aplikasi menyiapkan tabel antrean pusat. Jalankan pekerja antrean dengan perintah php artisan queue:work database --queue=default --tries=3 --timeout=60; retry_after adalah 90 detik. Jalankan penjadwal secara terpisah dengan php artisan schedule:work atau tugas terjadwal yang dikendalikan platform. Pantau heartbeat, antrean tertunda, pekerjaan gagal, dan hasil pengiriman email. Uji proses pekerja dan penjadwal di staging.

Aplikasi tidak menjalankan migrasi otomatis saat startup. Jalankan migrasi melalui prosedur rilis yang sudah ditinjau. Pastikan cadangan yang dapat dipulihkan tersedia sebelum migrasi dan verifikasi pemulihan sebelum membuka akses pengguna.

## Image dan jaringan

apps/platform-v2/Dockerfile membangun aplikasi v2 dari root repositori agar paket desain lokal tersedia. Image menggunakan PHP 8.3, memasang dependensi produksi, membangun aset Vite, menjalankan proses sebagai pengguna non-root, dan menyediakan pemeriksaan kesehatan di /up. Aset bernama hash dapat disajikan dengan cache jangka panjang. Konteks Docker mengecualikan berkas rahasia, dependensi lokal, fixture pengujian, tembolok, dan unggahan.

Image melayani HTTP internal pada port 8080. Image tidak mengatur domain, sertifikat, proxy, database, atau volume persisten. Pin image dasar ke digest yang disetujui untuk setiap kandidat rilis; tag yang dapat berubah bukan bukti build yang dapat diulang.

Laravel hanya mempercayai X-Forwarded-* dari alamat atau rentang CIDR di TRUSTED_PROXIES. Nilai kosong adalah bawaan dan wildcard tidak boleh digunakan. Ingress HTTPS harus mengganti header kiriman klien sebelum meneruskan permintaan. Uji alur TLS dan header proxy di staging.

Pasang v2 sebagai lingkungan aplikasi terpisah dengan basis data, penyimpanan, jaringan, dan rahasia tersendiri. Pertahankan layanan yang sudah ada selama uji staging. Jangan mengubah lalu lintas produksi sebelum pemeriksaan kapasitas, pemulihan, dan rollback selesai.

Status staging 1 Desember 2026: inventori Hostinger mengonfirmasi project Compose `pesantren-v2-stage` terpisah dan berjalan dengan lima container; container web sehat memakai image tag `pesantren-online-v2:bc892fe`. Browser membuka halaman login di `https://v2-staging.pesantren.online/platform/login`. GitHub mengidentifikasi image tag sebagai commit `bc892fe0c369003b1d9f063402a399ad482a1df2`; enam commit sampai head PR `b31ae994ae06acaa44f0269ff4ac153ff172f252` hanya mengubah dua dokumen, sehingga kode aplikasi pada image cocok dengan kode aplikasi di PR. Ini membuktikan versi kode staging, bukan penerimaan pra-rilis. Project lama `pesantren-platform` tetap berjalan, dan belum ada cutover ke `pesantren.online`.

## Keamanan dan lampiran

Middleware mengatur X-Content-Type-Options, X-Frame-Options, Referrer-Policy, dan Permissions-Policy. CSP produksi membatasi skrip, koneksi, formulir, dan aset ke origin yang disetujui. HSTS hanya berlaku pada permintaan HTTPS di luar lingkungan lokal dan pengujian. Rute konsol dan tenant menggunakan private, no-store.

Uji kebijakan tersebut terhadap aset aplikasi, ingress, dan laporan pelanggaran peramban di staging. Pemeriksaan ini tidak menggantikan audit keamanan independen.

Lampiran tiket dukungan hanya boleh aktif bila pemindai ClamAV privat tersedia di jaringan aplikasi. Atur SUPPORT_ATTACHMENT_SCAN_HOST, SUPPORT_ATTACHMENT_SCAN_PORT, dan SUPPORT_ATTACHMENT_SCAN_TIMEOUT. Aplikasi menolak unggahan saat konfigurasi kosong, pemindai tidak tersedia, atau berkas terdeteksi berbahaya. Uji berkas bersih, berkas uji EICAR sintetis yang disetujui, dan kondisi pemindai tidak tersedia. Jangan kirim data tenant ke layanan pemindaian publik.

## Keputusan operasional yang belum disahkan

| Keputusan | Status | Dampak |
| --- | --- | --- |
| Mitra pilot dan alur operasional awal | Pondok Pesantren Islam Internasional Terpadu Asy-Syifaa Wal Mahmuudiyyah dipilih sebagai calon pilot; pemilik ingin memperbaiki website internal `pesantren.online` lebih dahulu, sehingga alur uji operasional berikutnya masih TBD. | Jangan mulai modul operasional pilot sebelum alur dan pemilik penerimaannya disetujui. |
| Penerima kontribusi sukarela, tata kelola, syarat, pengembalian, dan koreksi | Belum ditetapkan. Kontribusi manual bersifat sukarela dan layanan tetap berjalan bila tidak ada kontribusi. | Jangan menerbitkan rekening atau permintaan kontribusi sampai penerima, tata kelola, dan kanal komplain disahkan. |
| Dukungan jarak jauh dan kunjungan langsung | Dukungan AI dan teknis jarak jauh diminta 24/7; dukungan langsung perlu jadwal. Kapasitas, kanal kontak, dan target respons belum ditetapkan. | Jangan menyebut target respons sebagai SLA sebelum kapasitas disetujui. |
| Retensi data | Belum ditetapkan | Jangan memasukkan data nyata ke staging atau pilot sebelum kebijakan dan dasar pemrosesan ditinjau. |
| Target RPO dan RTO | Belum ditetapkan | Cadangan dan pemulihan belum dapat dinyatakan memenuhi target layanan. |

CMS dapat menyimpan pengaturan operasional setelah pemilik menetapkan nilainya. Isian CMS tidak menghapus data otomatis dan tidak membuktikan cadangan atau pemulihan telah berjalan.

## Daftar penerimaan pra-rilis

Sebelum staging menerima data nyata atau rilis publik dimulai:

- Seluruh tes otorisasi, pengulangan operasi, undangan, login, dan isolasi tenant lulus di PostgreSQL.
- MFA operator aktif dan prosedur bootstrap pemilik mengikuti kebijakan akses.
- Pemulihan basis data pusat, basis data tenant, dan berkas privat diuji dari cadangan baru.
- Prosedur migrasi serta rollback diuji pada kandidat rilis.
- Pemeriksaan isolasi memastikan satu tenant tidak dapat membaca data tenant lain.
- Uji aksesibilitas mencakup papan ketik, fokus, pembaca layar, kontras, pembesaran, dan susun ulang tampilan.
- Catat LCP, INP, CLS, serta p95 dengan versi peramban, konfigurasi, dan data uji yang disebutkan.
- Uji pengiriman email, antrean, penjadwal, pemindai lampiran, dan health check.
- Pemilik produk menyetujui alur pilot, kebijakan kontribusi, retensi, sasaran pemulihan, dan akun operator staging.

## Verifikasi domain tenant

Superadmin dapat meminta verifikasi TXT untuk domain login kanonis. Pemilik domain memasang catatan TXT pada _pesantren-online-verification.<domain> dengan nilai pesantren-online-verification=<token>, lalu operator menjalankan pemeriksaan. Domain situs publik, bila digunakan, harus diverifikasi terpisah; verifikasi domain situs publik tidak mengaktifkan login tenant.

Tantangan berlaku selama tujuh hari. Aplikasi menyimpan ringkasan SHA-256 token; nilai mentah hanya ditampilkan sementara kepada operator yang membuat tantangan dan tidak dicatat di audit. Domain login hanya menerima rute ruang kerja tenant. Host domain publik hanya menerima halaman situs publik. Domain yang belum diverifikasi tidak menerima fungsi tersebut.

Pemeriksaan TXT tidak memeriksa sertifikat TLS. DNS dan TLS memiliki status serta pemilik tindak lanjut yang berbeda. Perubahan DNS dilakukan oleh pemilik domain. Fixture demo lokal boleh menandai domain demo sebagai terverifikasi untuk pengujian lokal, tetapi seeder tidak boleh menyatakan kepemilikan domain publik.
