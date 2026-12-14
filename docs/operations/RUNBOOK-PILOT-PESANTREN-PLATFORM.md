# Runbook pilot Pesantren Platform

Status dokumen: draf operasional untuk review pemilik produk.

Runbook ini dipakai untuk menilai kandidat pilot dari kode lokal atau staging. Dokumen ini tidak memberi persetujuan rilis produksi. Rilis tetap mengikuti `AGENTS.md`, terutama penggunaan project Compose `pesantren-platform`, routing Traefik, runtime FrankenPHP, dan pemeriksaan health setelah rilis.

## 1. Batas pilot

Pilot harus menguji satu alur utuh dari konsol pusat sampai ruang kerja tenant. Gunakan data sintetis atau data yang sudah disetujui. Jangan memakai data santri nyata pada fixture, log, screenshot, atau hasil terminal.

Keputusan produk untuk delivery, provider/knowledge AI, retensi Chat, role editorial, serta kebijakan kuota dan scanning media sudah tercatat pada PRD. Namun, pilot belum boleh mengaktifkan integrasi eksternal atau menganggap fitur siap produksi sebelum pemeriksaan environment, consent, worker, dan acceptance pada bagian ini lulus.

## 2. Prasyarat pemeriksaan

1. Pastikan branch dan perubahan lokal sudah dipahami. Jangan memakai `git reset --hard` atau menghapus database tanpa persetujuan.
2. Pastikan Docker Desktop dan Docker Engine berstatus `Running` bila pemeriksaan memakai Compose.
3. Pastikan database pengujian terpisah dari database produksi.
4. Pastikan domain tenant uji sudah diverifikasi bila alurnya menguji login atau website tenant.
5. Catat commit, waktu pemeriksaan, environment, database uji, dan nama penguji. Jangan mencatat token, kata sandi, nomor WhatsApp, atau isi percakapan.

Pemeriksaan dasar lokal:

```powershell
docker compose config --quiet
Invoke-WebRequest http://localhost:8000/up -UseBasicParsing
php artisan platform:media-runtime-check
php artisan platform:chat-runtime-check
```

Jika server lokal belum berjalan, ikuti [LOCAL-TESTING.md](LOCAL-TESTING.md). Jangan mengarahkan `TEST_DB_*` ke database produksi.

Jika perintah dijalankan dari dalam service `app` pada Compose, gunakan host database service, bukan loopback container:

```powershell
docker compose exec -e DB_HOST=postgres -T app php artisan platform:media-runtime-check
docker compose exec -e DB_HOST=postgres -T app php artisan platform:chat-runtime-check
docker compose exec -e DB_HOST=postgres -T app php artisan test tests/Feature/<TestYangDipilih>.php
```

Strict check media dapat memakai driver sementara tanpa mengubah `.env` development:

```powershell
docker compose exec -e DB_HOST=postgres -e CENTRAL_MEDIA_SCANNER=clamav -e CENTRAL_MEDIA_METADATA_DRIVER=ffprobe -T app php artisan platform:media-runtime-check --strict
```

Konfigurasi development default `disabled` memang tidak mengaktifkan scanner atau extractor; mode strict hanya dinyatakan lulus jika driver diaktifkan dan binary/database siap.

Pemeriksaan Compose production bersifat read-only dan wajib dilakukan pada host release sebelum tindakan deploy:

```powershell
docker compose -f docker-compose.production.yml config --quiet
```

Jalankan perintah tersebut dengan `.env` production yang sebenarnya; jangan mengganti secret dengan nilai dummy pada host release. Jika variabel wajib seperti `DB_PASSWORD` atau `MINIO_ROOT_PASSWORD` belum tersedia, pemeriksaan harus berhenti dan secret dilengkapi melalui pengelola environment. Jangan mencetak nilai secret ke terminal, log, screenshot, atau catatan proyek. Pemeriksaan lokal dengan placeholder hanya membuktikan sintaks Compose, bukan kesiapan production. Warning credential WAHA/n8n juga harus diselesaikan sebelum delivery eksternal diuji.

Untuk acceptance media, jalankan `php artisan platform:media-runtime-check --strict` setelah image baru dibangun dan environment menetapkan `CENTRAL_MEDIA_SCANNER=clamav` serta `CENTRAL_MEDIA_METADATA_DRIVER=ffprobe`. Mode strict harus menunjukkan antivirus dan extractor berstatus `ready`; jika antivirus tidak siap, periksa database definisi ClamAV sebelum mengaktifkan upload media production.

Pada topology production, database signature ClamAV disimpan pada volume `clamav_data` yang dipakai bersama `app`, worker, dan `clamav-updater`. Service `clamav-updater` menjalankan `freshclam` berkala; database harian dapat berformat `daily.cvd` atau `daily.cld`, dan service tidak memerlukan daemon `clamd` karena aplikasi menjalankan `clamscan` langsung. Setelah container dibuat ulang atau database diperbarui, ulangi strict check dari service `app`; volume signature dan nilai `.env` production harus diverifikasi sebelum pilot.

Untuk acceptance Live Chat AI, jalankan `php artisan platform:chat-runtime-check --strict` setelah `CENTRAL_CHAT_ENABLED=true` dan `CENTRAL_CHAT_AI_ENABLED=true`. Command hanya memanggil health endpoint provider (`/api/tags` untuk Ollama), tidak menjalankan prompt/inferensi, dan harus menemukan minimal satu provider sehat.

## 3. Urutan penerimaan pilot

### 3.1 Konsol pusat dan pendaftaran

- Buka `/`, `/daftar`, `/blog`, dan `/platform/login` sebagai tamu.
- Pastikan `/platform` mengarahkan tamu ke login pusat.
- Dengan akun superadmin uji, periksa dashboard, Detail Mitra, Log Gangguan, agenda, Server, AI Platform, dan antrean pendaftaran.
- Uji penerimaan, penolakan, token aktivasi, resend, kedaluwarsa, klik ulang, dan benturan email.
- Pastikan catatan internal pusat tidak tampil pada tenant.

Bukti lokal yang sudah tersedia berada pada `PlatformOperationsConsoleTest`, `PlatformInstitutionLeadTest`, dan suite aktivasi tenant. Provisioning database tenant nyata, provider email, serta login tenant pilot tetap menjadi gate terpisah.

### 3.2 CMS Blog Pusat dan media

- Buat draf, simpan, pratinjau desktop dan ponsel, jadwalkan, tarik publikasi, lalu periksa URL publik.
- Gunakan satu media pada dua artikel. Lepaskan dari satu artikel dan pastikan artikel kedua tetap dapat membacanya.
- Uji media privat sebelum publikasi, media publik setelah publikasi, media terhapus, dan media yang masih direferensikan.
- Uji galeri, video, PDF, embed yang diizinkan, embed yang ditolak, serta fallback tautan HTTP(S).
- Dari tenant, pastikan pustaka dan pratinjau draf pusat tidak dapat dibuka.

Retry registrasi per berkas, scanning, kuota, retensi, durasi media, dan role editorial sudah memiliki keputusan produk serta fondasi regresi lokal. Konfigurasi scanner/ffprobe nyata, browser editor/mobile, staging, dan production tetap menjadi gate BLOG-03/04.

### 3.3 Live Chat AI dan Customer Service

- Pastikan widget dan `/chat` tetap mati ketika flag fitur default OFF.
- Saat fitur diaktifkan pada environment uji, buat session hanya setelah consent eksplisit.
- Pindah dari halaman modul ke `/chat`, minta handoff, kirim balasan petugas, tutup atau buka kembali percakapan, lalu kembalikan ke AI oleh petugas yang ditugaskan.
- Pastikan scheduler Chat juga mendaftarkan `platform:chat-handoff-prune` setiap 10 menit agar kode handoff yang kedaluwarsa dibersihkan dari koneksi pusat.
- Tutup bubble, buat balasan petugas, dan pastikan badge unread muncul tanpa mengubah read state saat polling tertutup.
- Daftarkan akun uji dan pastikan riwayat guest tertaut tanpa membuat conversation kedua.
- Pastikan chat pusat tidak membaca `ai_chunk`, `ai_knowledge_source`, atau knowledge internal tenant.

Scope knowledge resmi, retensi, jam layanan, pemilik antrean, SLA, dan eskalasi sudah diputuskan. Provider eksternal, worker, staging, production, dan approval aset maskot final masih menjadi gate; jangan mengaktifkan provider eksternal pada pilot sebelum runtime environment disetujui.

Eskalasi WhatsApp Chat memakai opt-in terpisah `CENTRAL_CHAT_WA_ENABLED=true` selain webhook dan daftar penerima. Default-nya `false`; URL webhook yang terisi saja tidak cukup untuk mengirim pesan. Kegagalan atau kanal yang belum mendapat consent hanya dicatat sebagai `not_configured`/`failed` tanpa retry atau fallback otomatis.

### 3.4 Isolasi tenant

Siapkan tenant A dan tenant B dengan data yang sengaja memiliki nama atau target yang sama. Jalankan pemeriksaan berikut:

- akun A pada host B ditolak untuk AI tenant, akun, Portal Wali, dan halaman pusat;
- media draf, preview, lampiran tiket, export, dan laporan tenant A tidak dapat dibaca dari B;
- notification recipient, broadcast, OTP, queue payload, dan cache tenant A tidak muncul pada B;
- chat pusat tidak mendapat konteks knowledge tenant;
- user wali A tidak dapat membuka dashboard atau data anak melalui host B.

Boundary server-side harus diuji melalui URL langsung atau job payload. Menyembunyikan menu bukan bukti isolasi.

## 4. Backup, restore, dan pemulihan

Bukti lokal saat ini:

```powershell
php artisan test tests/Feature/CadanganPemulihanTest.php tests/Feature/CadanganWebsiteTest.php tests/Feature/TenantRecoveryGateTest.php tests/Feature/TenantResetTest.php
```

Suite tersebut sudah lulus **10 test / 41 assertion** pada database lokal. Bukti itu mencakup pembatasan role, pemisahan scope website, path storage tenant, backup pengaman sebelum reset, dan pemulihan yang diuji dengan shell backup ter-stub.

Sebelum pilot staging, lakukan drill berikut pada environment kosong:

1. Ambil backup database pusat, database tenant, dan storage media sesuai [RUNBOOK-PEMULIHAN-BENCANA.md](RUNBOOK-PEMULIHAN-BENCANA.md).
2. Pulihkan globals, database pusat, database tenant, aplikasi, dan storage.
3. Jalankan migrasi yang diperlukan dan pemeriksaan rekonsiliasi.
4. Uji landing pusat, login platform, satu domain tenant, media publik, dan antrean.
5. Catat RTO, kendala, checksum atau ukuran artefak, serta hasil pemeriksaan.

Jangan mencatat isi backup atau data pribadi dalam laporan drill. Backup/restore produksi, storage eksternal, jadwal backup, dan drill staging belum terverifikasi pada workspace ini.

## 5. Kriteria berhenti

Hentikan pilot dan jangan lanjut ke rilis jika:

- health atau routing host gagal;
- user tenant dapat membaca atau mengubah data tenant lain;
- migration gagal atau database target tidak jelas;
- backup tidak dapat dipulihkan dan diverifikasi;
- provider eksternal berjalan tanpa consent, konfigurasi, atau keputusan pemilik produk;
- error browser, antrean gagal, atau data sensitif masuk ke log;
- owner belum menyetujui scope pilot dan akun penguji.

## 6. Catatan hasil

| Waktu | Environment | Commit | Penguji | Scope | Hasil | Tindak lanjut |
|---|---|---|---|---|---|---|
| 14 Desember 2026 | local disposable / Compose PostgreSQL | working tree lokal (belum di-commit) | Codex | Chat pusat, handoff lintas-origin, tenant isolation A→B, widget Theme 1, maskot Lottie/drag/reduced-motion | **LULUS — 41 test / 400 assertion**; fixture tenant dan data uji dibersihkan | Bukan approval pilot; provider/delivery eksternal, staging, production, dan review aset visual tetap terbuka |

Lampirkan tautan ke hasil test, screenshot tanpa data pribadi, dan log ringkas yang sudah disunting. Tandai setiap bukti sebagai `lokal`, `staging`, atau `produksi`; jangan mencampur ketiganya.
