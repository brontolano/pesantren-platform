# Progress log — Project MVP Pesantren.online

## Perapian struktur repo dan sinkronisasi dokumentasi — 20 Desember 2026

- Pada `main` (commit `0a6cb140`), berkas non-framework di root telah dirapikan: `GATES.md` dipindah ke `docs/brand/GATES.md`, `Pesantren.Online-Brand-Guidelines-v1.1.zip` ke `docs/brand/references/`, `findings.md`, `plan.md`, dan `task_plan.md` ke `docs/development/records/`, `testsprite_tests/` ke `tests/e2e/testsprite/`, serta `cj.txt` dihapus dari pelacakan Git dengan aturan `*.cookie`, `*.cookies`, dan `cj.txt` di `.gitignore`. Folder lokal rusak `vendor.broken.20261205153804/` juga dihapus.
- Sebanyak 67 skrip sekali-pakai `scripts/install-icon-batch1.php` sampai `install-icon-batch67.php` diarsipkan ke `scripts/arsip/icon-batches/`; folder `scripts/` kini menyisakan 18 skrip operasional aktif.
- Indeks dan tautan dokumentasi diselaraskan pada `README.md`, `docs/README.md`, `docs/architecture/README.md`, `docs/architecture/STRUKTUR-FOLDER.md`, `docs/brand/README.md`, `docs/content/README.md`, `docs/development/README.md`, `docs/operations/README.md`, `docs/product/README.md`, `docs/product/PLAN-CMS-PESANTREN-ONLINE.md`, `docs/product/PROJECT-MVP-PESANTREN-ONLINE.md`, `docs/onboarding/PANDUAN-TAMBAH-PESANTREN.md`, `docs/development/records/findings.md`, `docs/development/records/task_plan.md`, `docs/platform pesantren online/Dokumentasi proyek.md`, dan `docs/platform pesantren online/Second Brain/README.md`.
- Bukti pemeriksaan: audit tautan dokumentasi lokal (`audit_docs.py`), `git diff --check`, dan `git status`. Suite PHP/JS, Vite, `docker compose config`, serta health check VPS/produksi belum dijalankan pada pembaruan dokumentasi ini.
- Branch lokal `codex/release-ready-2026-12-14` (`2c6fa4f7`, remote berstatus `gone`) masih menyimpan perubahan kode/migrasi (`AppendOnlyAuditLogBuilder`, audit `SupportDesk`, `work.context`, dan 4 migrasi `Modules/Akademik/database/migrations/2026_12_16_*`) yang belum digabung ke `main` dan belum diuji dengan `php -l` atau PHPUnit.
- Duplikat lama di `docs/platform pesantren online/Second Brain/Resources/Documentation/` (38 berkas: 23 identik dan 15 versi lama termasuk PRD v0.3 serta tautan pensiun `apps/platform-v2`/`pesantren-v2-proxy`) telah dihapus; tidak ada berkas unik yang hilang. Seluruh indeks vault (`Peta dokumentasi.md`, `README.md`, `Selamat datang.md`, dan `Second Brain/README.md`) kini menautkan langsung ke dokumen kanonis di `docs/`.

## Inventaris source UI pusat — 19 Desember 2026 — ISO-01/TEN-01/SUP-02

- Ada 31 halaman Vue di `resources/js/Pages/Platform`. Primitive `PlatformState` menyediakan varian `loading`, `empty`, `no-results`, `error`, `unauthorized`, dan `stale`. Pencarian source menemukan varian loading pada 13 halaman, empty 7, no-results 16, error 17, unauthorized 2, dan stale 15; halaman editor/pengaturan/detail memakai validasi atau feedback khusus sesuai alurnya.
- Dua belas halaman yang merender tabel utama (`AI`, `AiProviderConfigs`, `Audit`, `ChatResponseStatistics`, `Dashboard`, `DomainWebsite`, `Knowledge`, `Leads`, `Roles`, `Server`, `Tenants`, dan `Users`) memiliki label sel `data-label` serta aturan CSS kartu pada breakpoint ponsel. Pencarian/filter daftar yang ditinjau memakai navigasi Inertia; kecocokan query di seluruh filter belum dibuktikan secara interaktif.
- Ini hanya inventaris source dan selector CSS. Tidak membuktikan tampilan tepat pada 390px, perilaku state saat HTTP/runtime gagal, atau aksesibilitas lewat browser/assistive technology. Pemeriksaan tersebut dilewati sesuai instruksi pemilik.

## Platform form validation accessibility — 19 Desember 2026

- Tindak lanjut source-only `ISO-01` pada `PRD-DASHBOARD-PLATFORM.md`: pesan error server kini terhubung ke kontrol terkait melalui `aria-invalid` dan `aria-describedby` pada Blog, Knowledge Resmi, kuota media pusat, katalog modul per kartu, dan Instalasi Tenant. Form Knowledge memakai konteks aksi, sedangkan katalog menyimpan error sesuai ID modul agar validasi satu kartu tidak menandai kartu lain.
- Pemeriksaan source Inertia menunjukkan error default dibagikan sebagai string pesan pertama; helper Instalasi Tenant disesuaikan agar menangani string dan array tanpa memotong pesan menjadi karakter pertama.
- Tidak ada tes, build, browser, atau pemeriksaan runtime yang dijalankan sesuai instruksi pemilik. Perilaku visual dan assistive technology belum diverifikasi.

## Keputusan kebijakan akses dukungan JIT — 19 Desember 2026

- Pemilik produk menyetujui aktivasi mandiri oleh superadmin, tiket dan alasan wajib, serta durasi maksimum 30 menit untuk akses dukungan JIT (`SUP-02`, `SUP-03`, `ISO-01`).
- Baseline industri tidak menetapkan satu schema JIT universal. Kebijakan produk mengadopsi least privilege NIST AC-6, justifikasi/akses sementara/audit Google Cloud PAM, kontrol persetujuan konten Google Access Approval dan Microsoft Customer Lockbox, serta pembatasan akses konten support AWS ([NIST](https://nvlpubs.nist.gov/nistpubs/SpecialPublications/NIST.SP.800-53r5.pdf), [Google PAM](https://docs.cloud.google.com/docs/security/privileged-access-management), [Google Access Approval](https://docs.cloud.google.com/assured-workloads/access-approval/docs/overview), [Microsoft](https://learn.microsoft.com/en-us/compliance/assurance/assurance-microsoft-365-service-engineer-access-control), [AWS](https://aws.amazon.com/trust-center/operator-access/)). Pilihan scope dasar tetap diagnostik teknis baca-saja untuk satu tenant: identitas/status tenant, sinyal DNS/TLS, agregat kuota/penyimpanan, jumlah delivery per kanal/status, jumlah tiket per status, insiden aktif, dan nama modul aktif. Antrean per tenant tetap “belum ada data” karena sumber ukurannya belum tersedia.
- Konten santri/pegawai/wali, PII/sensitif lain, isi tiket dan balasan, penerima dan isi notifikasi, file, log/payload mentah, konten AI tenant, kredensial, dan ekspor dilarang oleh scope diagnostik. Pemilik meminta kebijakan isi tiket support fleksibel dan selaras dengan PRD; pertanyaan terbuka PRD nomor 10 tetap memerlukan keputusan tentang akses tanpa izin tenant dan pengecualian darurat. Karena itu, akses konten tetap terpisah dari grant diagnostik; persetujuan tenant eksplisit adalah rekomendasi desain, sedangkan pengecualian darurat belum boleh diaktifkan tanpa SOP/otorisasi. Hak route `/platform/support-desk` yang ada tidak diubah pada irisan ini. Aktivasi diagnostik mensyaratkan tiket tenant yang masih terbuka/menunggu dan alasan 20–500 karakter; alasan disimpan terenkripsi. Grant satu per operator, kedaluwarsa otomatis paling lama 30 menit, berakhir lebih cepat jika tiket ditutup, dapat dihentikan manual, dan mencatat aktivasi, pembukaan diagnostik, penghentian, serta kedaluwarsa tanpa menyimpan alasan ke audit metadata. Kode scope `diagnostics_read_only` kini ikut tercatat dalam event audit.
- Implementasi ini membatasi permukaan diagnostik baru saja. Hak superadmin yang sudah ada pada master panel tidak diubah atau dikunci oleh grant; isolasi akses lintas seluruh fitur tenant memerlukan perubahan model peran terpisah. Aktivasi grant kini juga melewati step-up kata sandi + TOTP yang disetujui pemilik dengan bukti lima menit; kewajiban MFA sesi tetap berjalan.
- Tidak ada tes, build, browser, atau pemeriksaan runtime yang dijalankan sesuai instruksi pemilik. Perilaku visual, isolasi runtime lintas route, dan integrasi skema belum diverifikasi.
- Allowlist, denylist, dan prasyarat alur konten dicatat pada `docs/architecture/PLATFORM-SUPPORT-ACCESS-CONTRACT.md`; hak superadmin pada master panel tetap tidak dibatasi oleh grant diagnostik. Implementasi kode hanya memberi grant untuk halaman metrik dan tidak menambah akses tenant-content.

## Audit source Global Search dan Command Palette — 19 Desember 2026 — ISO-01/TEN-01/SUP-02/CHAT-01

- `POST /platform/search` berada di grup `auth.session`, memakai `auth` dan throttle 30 request/menit. Middleware web menambahkan `EnsureCentralPlatformMfa`, sehingga pencarian tunduk pada MFA serta timeout/revoke sesi `/platform`; middleware CSRF web tetap aktif. Respons JSON memakai `Cache-Control: private, no-store`.
- Otorisasi kategori mengikuti halaman sumber: registry tenant memakai `TenantResource::canRecovery`, pendaftaran/tiket/domain hanya superadmin platform, percakapan memakai `CentralChatAccess`, dan artikel memakai `CentralBlogAccess` WRITE/PREVIEW/PUBLISH yang sama dengan izin listing `PlatformBlogController`. Hasil memilih kolom ringkas; tidak mengembalikan kontak pendaftaran, isi tiket/balasan, pesan chat, atau isi artikel.
- Term pencarian dibatasi 2–100 karakter dan wildcard LIKE `%`, `_`, `!` di-escape. Command Palette memakai POST same-origin dengan CSRF, `cache: no-store`, debounce, abort request lama, dan membuang respons yang urutannya sudah stale.
- Tidak ditemukan mismatch izin kategori pada source yang diperiksa. Ini hanya audit source, bukan bukti HTTP atau interaksi browser; tidak ada tes, build, atau runtime check dijalankan sesuai instruksi pemilik.

## Audit source Audit Log dan ekspor — 19 Desember 2026 — ISO-01/SUP-02

- `AuditLogger` meredaksi metadata secara rekursif berdasarkan nama field sensitif dan pola secret berlabel. Ditambahkan pertahanan untuk JWT berbentuk compact yang tidak berlabel dan blok private key PEM agar keduanya tidak bergantung pada nama field. Penggunaan key numerik untuk metrik token AI tetap dikecualikan dari redaksi.
- `AuditLog` menolak event instance update/delete, override persist/delete model agar `saveQuietly()`/`deleteQuietly()` juga ditolak, dan custom Eloquent builder menolak update, delete, upsert, touch, increment/decrement, truncate, serta update-or-insert massal. Pemindaian penggunaan `audit_logs` tidak menemukan mutasi langsung di kode aplikasi. Query log pusat dan ekspor membatasi tenant ke `tenant_id IS NULL`; ekspor memakai allowlist waktu/aksi/tipe-ID objek/operator, batas 5.000 baris, `fputcsv`, mitigasi formula CSV, dan `Cache-Control: private, no-store`. Metadata, IP, dan user-agent tidak diekspor. Riwayat pada detail tenant memakai allowlist aksi dan subjek tenant/domain saat ini.
- Ekspor kini menulis event `platform.audit.exported` sebelum stream dimulai, mencatat filter terstruktur tanpa free-text query atau isi log, lalu mengecualikan event ekspor saat ini dari CSV. Kegagalan pencatatan mencegah stream dimulai.
- Batas yang masih terbuka: pemanggilan query builder dasar melalui `toBase()` dan SQL langsung masih dapat melewati proteksi model; foreign key `user_id` menggunakan `nullOnDelete` sehingga penghapusan user dapat menghilangkan atribusi nama operator; retensi belum diputuskan. Tidak ada migrasi atau kebijakan yang ditambahkan untuk keputusan tersebut.
- Source-only. Tidak ada tes, build, browser, atau runtime check yang dijalankan; pola redaksi baru belum diuji terhadap runtime PHP.

## Recheck autentikasi ulang untuk aksi operator — 19 Desember 2026 — ISO-01/TEN-04/SUP-03

- `EnsureCentralPlatformMfa` memeriksa bahwa akun telah memiliki provider MFA aktif, tetapi tidak memvalidasi waktu challenge MFA terakhir sebagai step-up per aksi. Dari endpoint yang ditinjau, konfirmasi kata sandi saat ini hanya ada pada aktivasi JIT; aktivasi tetap tidak meminta MFA segar.
- `PlatformAccessController` mengotorisasi perubahan user/role pusat dan menulis audit dalam transaksi, namun create/update/delete tidak meminta `current_password` atau challenge MFA baru. Update profil/status tenant dan aktivasi modul juga memakai guard + audit, bukan autentikasi ulang. Rotasi token domain memiliki konfirmasi teks `PUTAR`, yang mengonfirmasi niat tetapi bukan bukti autentikasi segar.
- Inventaris pada audit awal di atas kini ditindaklanjuti setelah keputusan pemilik: password + TOTP aplikasi untuk aksi sensitif, masa bukti lima menit. Rute mutasi Theme 1 `/platform` yang dipilih memakai middleware server `platform.step-up`; dialog bersama tidak mengulang mutasi secara otomatis dan operator harus mengirim ulang setelah berhasil. Recheck provider dan page registration menemukan bahwa `AdminPanelProvider` tidak mendaftarkan resource/page bisnis Filament; hanya login, reset kata sandi, profil, dan MFA yang aktif. Pengelolaan profil/MFA belum memakai bukti step-up bersama dan perlu irisan khusus. Lihat kontrak autentikasi platform untuk cakupan rinci.
- Validator password pada endpoint step-up kini mengikuti `auth.defaults.guard`, sama dengan guard yang dipakai panel pusat. Ini menutup mismatch source-level bila guard default dikonfigurasi berbeda dari `web` (`ISO-01`, `TEN-04`). Tidak ada lint atau tes yang dijalankan.
- Bukti sesi step-up kini menyimpan sidik jari HMAC dari hash password akun dan secret TOTP yang diverifikasi. Middleware membatalkan bukti lima menit bila salah satu berubah atau TOTP dinonaktifkan; nilai password/secret mentah tidak masuk session proof (`ISO-01`, `TEN-04`). Source-only; tidak ada tes, lint, atau runtime check.
- `AdminPanelProvider` memakai `PlatformEditProfile`, `PlatformAppAuthentication`, dan `PlatformEmailAuthentication`. Perubahan email/kata sandi operator meminta password saat ini + TOTP anti-replay dan rate limit akun+IP; validator hanya aktif untuk perubahan email/kata sandi, nama tetap memakai alur biasa, dan email baru tetap diverifikasi. Permintaan perubahan kredensial dicatat dalam transaksi tanpa nilai email/password dan limiter baru dibersihkan setelah audit berhasil. Provider TOTP memakai jendela satu langkah dan menghasilkan secret Base32 32 karakter untuk enrollment baru; credential 16 karakter lama tetap dapat digunakan. Source review juga menemukan verifier Filament memisahkan cek replay dari write cache; wrapper mengunci per operator/secret/kode sebelum verifikasi agar dua request paralel tidak sama-sama menerima OTP. `PlatformEmailAuthentication` mengganti kode email di session dengan hash berumur pendek pada cache per session dan pengambilan atomik di bawah lock, serta menerapkan rate limit gagal per operator+IP. `config/cache.php` bersumber default Redis, namun konfigurasi deployment aktual tidak dibaca. Regenerasi recovery code dan disable TOTP meminta password + TOTP anti-replay, mencatat audit dalam transaksi, dan menolak disable bila faktor email tidak aktif. Enrollment TOTP kini mengikat setup secret terenkripsi ke operator, kedaluwarsa 10 menit, meminta password serta email OTP bila faktor email telah aktif, memverifikasi TOTP baru anti-replay, lalu menyimpan secret/recovery code dan audit dalam transaksi. Setup email OTP meminta password + email OTP; bila TOTP aktif, ia juga meminta TOTP segar. Disable email meminta password + TOTP dan hanya tersedia jika TOTP tetap aktif. Flag email MFA dikeluarkan dari mass assignment `User`; provider tenant tetap dapat mengubahnya melalui metode eksplisit model. Pengelolaan faktor tenant tidak memakai provider pusat ini. Pemulihan ketika seluruh faktor hilang masih belum memiliki prosedur independen. Tidak ada tes, lint, atau runtime check.

## Lindungi kredensial awal pada flash session — 19 Desember 2026 — TEN-01/ISO-01

- `PlatformTenantController` mengirim password admin awal melalui flash session agar hanya tampil sekali pada detail tenant. `config/session.php` memakai `SESSION_ENCRYPT` dengan default `false`, dan `DatabaseSessionHandler` menyimpan payload session ter-encode Base64 bila `EncryptedStore` tidak aktif; nilai konfigurasi runtime tidak diperiksa dan `.env` tidak dibaca.
- Payload kredensial tenant baru, challenge TXT domain, hasil instalasi yang dapat memuat password admin awal, serta draf instalasi yang berisi email/kontak kini dienkripsi dengan Laravel `Crypt` sebelum disimpan pada session. Data didekripsi di controller saat diperlukan dan bentuk props UI tetap sama. Flash lama dikonsumsi sekali, dan draf lama dienkripsi kembali saat pertama dibaca.
- `ProtectPlatformOldInput` juga membungkus `_old_input` pada request `/platform`: flash input dienkripsi setelah response dibuat dan dipulihkan hanya untuk render berikutnya, kemudian dihapus. Flash plaintext lama dipakai untuk render saat ini lalu dibuang saat session disimpan. Middleware web menjalankan proteksi ini setelah `StartSession` dan pipeline route menangani exception menjadi response sebelum middleware kembali.
- Perlindungan ini terbatas pada `/platform` dan nilai-nilai yang diketahui; enkripsi global session runtime tetap tidak diketahui. Tidak ada `.env` yang dibaca dan tidak ada perubahan konfigurasi enkripsi global yang berpotensi menginvalidasi sesi aktif.
- Source-only; tidak ada tes/build/browser/runtime check. Rotasi session lama dan nilai konfigurasi runtime tidak diverifikasi.

## Batas sesi operator pusat — 19 Desember 2026

- Login pusat kini menetapkan awal sesi absolut setelah autentikasi berhasil; middleware `/platform/*` mempertahankan fallback cap waktu untuk sesi lama, lalu mengakhiri sesi setelah 30 menit tanpa request atau 8 jam total, mencatat alasan timeout tanpa menyimpan kredensial, menghapus sesi, dan mengarahkan ke login agar MFA dijalankan ulang. Pilihan ini lebih ketat dari rekomendasi [NIST SP 800-63B-4 §5.2.1](https://pages.nist.gov/800-63-4/sp800-63b.html#reauthentication) untuk AAL2 (inactivity SHOULD ≤ 1 jam; overall SHOULD ≤ 24 jam); timeout ini berbasis aktivitas request server, sehingga request latar belakang dapat dihitung sebagai aktivitas.
- `config/session.php` source defaults: Secure true saat `APP_ENV=production` kecuali `SESSION_SECURE_COOKIE` mengoverride; HttpOnly true; SameSite `lax`; `SESSION_DOMAIN` kosong/host-only kecuali diatur. Enkripsi payload sesi global default `false`. `.env` tidak dibaca, sehingga nilai aktual dan cakupan cookie deployment belum dibuktikan.
- Daftar sesi operator pusat memakai hash HMAC ID sesi, menyimpan user-agent tanpa alamat IP atau cookie mentah, menampilkan awal sesi dari waktu autentikasi, memberi operator pusat akses untuk mencabut perangkat lain, dan middleware menolak sesi tersebut pada request berikutnya. Baris registri sesi lama dihapus setelah 30 hari; audit log pencabutan tetap tersimpan. Shell `/platform` sudah memakai `auth.session` bersama panel Filament.
- Tidak ada tes/build/browser/runtime check dijalankan sesuai instruksi pemilik. Pencabutan lintas instance, perilaku registri dengan driver sesi deployment, dan pengalaman login ulang belum diverifikasi; perubahan penetapan waktu login ini belum diverifikasi runtime.
- Inventaris awal untuk desain autentikasi ulang (`ISO-01`, `TEN-04`, `SUP-03–04`): perubahan pengguna/peran pusat (`PlatformAccessController`), perubahan status tenant, rotasi token domain, aktivasi modul, backup/restore/reset data (`TenantResource`), publikasi/perubahan pemeliharaan, dan konfigurasi provider AI. Otorisasi dan beberapa konfirmasi/ketik-ID sudah tersedia, tetapi tinjauan sumber tidak menemukan autentikasi ulang baru sebelum aksi tersebut.
- Sisa audit yang memerlukan kebijakan atau desain tersendiri: pemulihan MFA tanpa akses email, tingkat autentikasi ulang untuk aksi sensitif selain aktivasi JIT, retensi audit log serta grant/alasan JIT, dan checkpoint repair tenant. Retry provisioning otomatis tetap tertahan karena database/migrasi/seeder belum memiliki checkpoint resume yang aman.

## Audit source login pusat — 19 Desember 2026 — ISO-01/TEN-04

- Tinjauan ulang `AdminPanelProvider` dan `PlatformLogin` mengonfirmasi panel pusat memakai `auth.defaults.guard` yang sama dengan shell `/platform`, remember-me dipaksa nonaktif, percobaan login dibatasi per akun dan tetap mewarisi pembatas per IP dari Filament, serta tampilan memakai placeholder `nama@pesantren.online` dan `route('legal.privacy')`.
- `AdminPanelProvider` sebelumnya hanya mengaktifkan email OTP. Menurut [NIST SP 800-63B-4 §3.1.3](https://pages.nist.gov/800-63-4/sp800-63b.html), email tidak boleh dipakai sebagai autentikator out-of-band, dan AAL2 mengharuskan verifier menawarkan opsi tahan phishing. Ini adalah gap terhadap benchmark assurance, bukan klaim bahwa aplikasi saat ini tersertifikasi AAL2.
- Provider Filament `v5.6.6` untuk TOTP sekarang diaktifkan bersama email dengan recovery code sekali pakai; `pragmarx/google2fa v9.0.0` dan generator QR sudah tersedia di `composer.lock`. TOTP menjadi pilihan tantangan pertama agar kode email tidak dikirim otomatis untuk operator yang sudah memilih TOTP; email tetap fallback migrasi dan akun lama tidak dipaksa mengganti faktor. Secret dan recovery code memakai encrypted cast Filament dan dua kolom nullable baru pada migrasi pusat. Shell menyediakan tautan ke profil Filament untuk mengelola faktor. Middleware shell menerima provider MFA Filament mana pun yang aktif, sehingga operator yang mematikan email setelah menyiapkan TOTP tidak dikunci pada halaman setup.
- Tidak ditemukan provider/dependensi WebAuthn/passkey pada versi composer/provider MFA saat ini. TOTP membantu migrasi dari email tetapi tidak tahan phishing; opsi passkey tetap diperlukan sebelum mengklaim dukungan autentikasi tahan phishing. Migrasi belum dijalankan dan belum ada tes/build/browser/runtime check sesuai arahan pemilik.
- Kontrak provider WebAuthn/passkey, validasi origin/RP ID, challenge satu kali, penyimpanan credential pusat, step-up, pemulihan, dan gerbang sebelum diwajibkan dicatat di `docs/architecture/PLATFORM-AUTHENTICATION-CONTRACT.md`. Belum ada library atau origin khusus yang dipilih.
- Pemeriksaan source saja. Tidak menjalankan test, build, browser, atau runtime check sesuai arahan pemilik.

## Audit header keamanan operator — 19 Desember 2026 — ISO-01

- `SecurityHeaders` menetapkan `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, dan HSTS pada koneksi HTTPS. Khusus `/platform`, header juga menolak framing melalui `X-Frame-Options: DENY` dan CSP `frame-ancestors 'none'`.
- Pemeriksaan shell Inertia pada `resources/views/app.blade.php` menemukan script inline dark-mode sebelum mount, style inline token tema, dan skrip inline lain pada layout umum. Pemeriksaan auth Filament hanya menemukan pemuatan CSS lokal dari view login; aset runtime Filament/Livewire tetap dihasilkan panel. Belum ditemukan integrasi nonce/CSP atau CSP report collector di middleware/provider.
- Strict CSP belum aman untuk diterapkan hanya dari source review: kebijakan `script-src`/`style-src` tanpa nonce/hash berisiko mematahkan shell, theme bootstrap, dan runtime Filament/Livewire; menambahkan `'unsafe-inline'` akan mengurangi manfaat kontrol. Rencana aman adalah inventaris per-render seluruh inline script/style, dukungan nonce pada Blade/Vite/Filament/Livewire, lalu uji `Content-Security-Policy-Report-Only` pada environment verifikasi sebelum enforce. Embed publik tetap perlu kebijakan frame yang spesifik per rute.
- Tidak ada tes, build, browser, atau request runtime yang dijalankan. CSP report nyata, kompatibilitas nonce, dan header produksi belum diverifikasi.
- CSP saat ini belum membatasi `default-src`, script, style, koneksi, atau gambar. Komentar middleware menunda CSP ketat karena kebutuhan inline Filament/Livewire/Alpine dan mempertahankan embed publik tenant. Perlu inventaris sumber aktual dan rancangan nonce/CSP sebelum menegakkan policy script; CSP global berisiko mematahkan embed yang sah.
- Pemeriksaan source saja; belum ada pemeriksaan header HTTP atau browser karena arahan pemilik melarang verifikasi lokal.

## Release verification follow-up — 15 Desember 2026 (terbaru)

- Bug Live Chat pusat sudah diperbaiki sampai bundle runtime: guard `Escape` pada `/chat` tidak lagi menyembunyikan percakapan full-page. Penyebab smoke sebelumnya adalah `public/build` masih menyajikan bundle lama; setelah `npm run build`, browser smoke lulus **33 route publik/modul × 2 viewport = 66 pemeriksaan**, termasuk `/chat` desktop/mobile, tombol tutup, `Escape`, maskot menutupi tombol, `/v3` tanpa widget, dan `console_errors=[]`.
- Regresi Live Chat pusat dan backend/API lulus **60 test / 574 assertion** pada batch gabungan widget, consent, handoff, rate limit, knowledge resmi, timeout, operator takeover, retensi, statistik, runtime check, dan komponen UI.
- Regresi silang setelah fixture konfigurasi AI dipersempit ke test AI lulus **54 test / 420 assertion**, mencakup gateway provider, Live Chat pusat, dan panel platform terautentikasi. Unit suite juga lulus **161 test / 463 assertion**.
- Dua batch lanjutan permukaan platform lulus tanpa gagal: batch pertama **63 test / 465 assertion** dan batch kedua **104 test / 690 assertion**. Cakupan meliputi akses/role, provider AI, broadcast, Customer Service, pendaftaran/demo, domain dan insiden, knowledge approval, pemeliharaan/delivery, media, metrik server, notifikasi, operational console, instalasi/aktivasi tenant, registry mitra, dan pendampingan.
- Regresi auth/tenancy yang sempat gagal pada batch gabungan sudah diisolasi dan diperbaiki pada fixture/kontrak test: App Santri **3 test / 11 assertion**, Peserta SPMB **6 test / 32 assertion**, reset password panel tenant **2 test / 2 assertion**, dan permission resource **1 test / 2 assertion** seluruhnya lulus. CSRF produksi tetap aktif; test sekarang mengirim token seperti form browser. Test provisioning database fisik dijalankan satu proses pada satu waktu agar tidak saling mengunci transaksi PostgreSQL.
- Kontrak domain dan website pusat/tenant lulus setelah `DomainMappingTest` diisolasi dari event provisioning: batch awal **44 test lulus / 208 assertion** dan **4 kasus provisioning** kemudian terverifikasi ulang bersama `DomainMappingTest` **6/6 lulus / 7 assertion**. Cakupan mencakup canonical domain, mapping/suspension, verifikasi domain, host resolution, public directory/landing, tenant landing, login boundary, tautan resmi, preview, dan URL safety.
- Regresi panel dan website smoke tambahan lulus **23 test / 344 assertion**, termasuk login panel, Theme 1, toggle sidebar, dashboard tenant, landing publik, dan landing tenant.
- Regresi CMS Blog/Media/Knowledge lulus **42 test / 262 assertion**, mencakup editor blank, draf/revisi, pratinjau desktop/ponsel, jadwal/tarik publikasi, pustaka media, default persona/knowledge, RBAC, dan isolasi host tenant.
- Regresi AI tenant/pusat yang sebelumnya sensitif terhadap konfigurasi lokal sudah direvalidasi per batch: inbound WA **13 test**, intent wali **25 test**, handoff inbox **10 test**, metering **25 test / 133 assertion**, runtime separation + model router **15 test / 61 assertion**, aktivasi/persetujuan **10 test**, pengaturan tenant **12 test**, wizard **12 test / 149 assertion**, FAQ mining **11 test**, ingestion RAG **10 test**, tools data **10 test / 158 assertion**, telemetry **8 test / 52 assertion**, dan batch gateway/policy/generator/citation/eval/injection seluruhnya lulus.
- Bug produksi yang ditemukan pada gateway diperbaiki: `runtime_scope` kini dipasang pada hasil provider sebelum metering dan audit, sehingga penggunaan AI tenant-central tidak lagi tercatat sebagai `central` secara keliru. Akses halaman `Suara Pasar` juga mengikuti definisi kanonik `isPlatformSuperAdmin()`.
- `npm run build` lulus (**862 module transformed**), `git diff --check` lulus, `docker compose config --quiet` lulus, dan seluruh service Compose development berstatus sehat. Ini bukti lokal; tidak mengubah VPS atau tenant Asy-Syifaa.
- Branch saat ini `codex/release-ready-2026-12-14` berada **19 commit di depan `origin/main`**. Perubahan fixture test terakhir masih perlu dicommit dan dipush setelah pemeriksaan akhir; belum merge ke `main` atau deploy.
- Gate yang masih terbuka: full PHPUnit stabil tanpa signal 9/OOM/timeout, acceptance staging/production dengan secret/runtime resmi, provider dan delivery eksternal, pilot Asy-Syifaa tanpa menyentuh tenant aktif, serta approval pemilik produk/aset visual. Karena itu status saat ini adalah **siap review dan testing lokal**, belum **siap klaim release production**.

## Release verification follow-up — 15 Desember 2026

- Perbaikan bug Live Chat sudah diverifikasi ulang pada **33 route publik/modul × 2 viewport = 66 pemeriksaan browser**. Widget dapat dibuka, ditutup melalui tombol dan `Escape`, tetap dapat ditutup saat maskot menutupi tombol, `/chat` tetap full-page, `/v3` tetap tanpa widget, dan tidak ditemukan console error.
- Regresi Live Chat terfokus lulus **21 test / 167 assertion**, mencakup widget, RBAC operator, statistik, retensi, SLA/escalation, dan transcript.
- Regresi alur API dan isolasi tenant lulus **37 test / 340 assertion**, mencakup session guest, consent, handoff lintas-origin, rate limit, knowledge resmi, takeover/timeout, host tenant, dan isolasi tenant A/B.
- Regresi panel lulus **22 test / 120 assertion**, mencakup login/redirect, shell Theme 1, sidebar/toggle, resource legacy, Customer Service, Pendaftaran, dan guard tenant.
- `npm run build` lulus (**862 module transformed**), `docker compose config --quiet`, `docker compose -f docker-compose.production.yml config --quiet` dengan placeholder proses untuk variable wajib, `git diff --check`, dan `py_compile` smoke runner lulus. Konfigurasi production masih memerlukan secret runtime resmi sebelum health check production.
- Snapshot Docker terbaru menunjukkan seluruh service lokal sehat: app, PostgreSQL, Redis, scheduler, worker, worker AI, worker broadcast, dan ClamAV updater. Ini bukti runtime development lokal, bukan bukti production.
- Branch `codex/release-ready-2026-12-14` bersih dan sudah **17 commit di depan `origin/main`**. Tidak ada perubahan pada `main`, deployment, VPS, atau tenant Asy-Syifaa.
- Full PHPUnit suite belum dinyatakan lulus karena runner sebelumnya dihentikan signal 9 setelah test tema panel yang sangat lambat. Targeted regression di atas lulus; full-suite/resource gate, provider nyata, acceptance staging/production, pilot, dan approval pemilik produk masih terbuka.

## Release verification follow-up — 15 Desember 2026 (batch tenant/platform)

- Seluruh batch test platform yang sebelumnya berhenti pada 419 CSRF atau kontrak resource legacy sudah diperbaiki pada fixture/kontrak test tanpa menonaktifkan proteksi request forgery. Provider AI tenant dan logout lulus **10 test / 76 assertion**; kuota, media, notifikasi, support, dan pendampingan lulus **16 test / 155 assertion**; registry mitra lulus **6 test / 87 assertion**.
- Batch pusat yang mencakup CMS Blog, embed, media, Live Chat, provider kompatibel, RBAC, statistik, retensi, dan transcript tetap lulus **126 test / 799 assertion**.
- Sweep website/tenant yang relevan lulus ulang: pendaftaran publik **4 test / 18 assertion**, profil panel tenant **5 test / 81 assertion**, widget theme-aware **4 test**, dan panel tenant terautentikasi **1 test / 220 assertion**. Panel tenant tersebut merender dashboard serta resource inti dan tidak menemukan HTTP 500 setelah `PusatModul` diperbaiki.
- Bug runtime baru yang ditemukan dan diperbaiki: `app/Filament/Pages/PusatModul.php` memakai type-hint `App\\Filament\\Pages\\Tenant` yang salah; sekarang menggunakan `App\\Models\\Tenant`. Kontrak warna widget diperbarui mengikuti Tema 1 saat ini (`#075d47` dan token surface), bukan menghidupkan kembali warna legacy.
- Hasil ini meningkatkan bukti lokal, tetapi belum menutup full-suite 418 file. Suite penuh tetap perlu dijalankan dengan strategi batch/CI yang stabil; provider AI nyata, delivery eksternal, staging/production, pilot, dan approval pemilik produk juga tetap terbuka.

## Authenticated performance trace — 14 Desember 2026

- Network trace browser context baru dijalankan pada **30 route panel** dengan viewport desktop `1440×900`, tanpa page/console error. Trace kandidat sebelumnya mencatat median navigasi **2.897 ms**, p95 **4.698 ms**, rata-rata **13,6 resource** dan **459,6 ms** durasi resource.
- Trace sesudah pass mobile terakhir pada preview PHP lokal mencatat median **2.533 ms**, p95 **4.379 ms**, rata-rata **13,8 resource** dan **467,2 ms** durasi resource. Perbandingan ini berguna sebagai regresi development, bukan klaim peningkatan performa karena cold start, cache, dan beban Docker/Windows dapat berubah.
- Profil Docker development yang sedang berjalan juga diuji pada 30 route: median **1.033 ms**, p95 **1.841 ms**, rata-rata **14,1 resource** dan **24,9 ms** durasi resource. Angka ini menunjukkan perbedaan runtime PHP preview versus FrankenPHP/Caddy Docker, bukan perbandingan production.
- Bukti trace tersimpan sebagai artefak lokal `storage/framework/testing/platform-dashboard-trace-after.json` dan `platform-dashboard-trace-docker-after.json`; kredensial tidak ditulis ke file. Gate before/after pada environment acceptance/staging yang sama, production, dan SLA perangkat nyata tetap terbuka.
- Checklist terkini `task_plan.md` adalah **113 selesai / 6 terbuka dari 119 (95,0%)**. Dua item terbuka bergantung pada keputusan vertical slice dan pasangan trace acceptance; empat lainnya adalah gate pilot/staging/production/provider-delivery/approval eksternal.

## Mobile table/card hardening — 14 Desember 2026

- Tabel AI Platform, storage Server, dan Knowledge Resmi kini memiliki `data-label` per kolom dan berubah menjadi kartu/list pada viewport kecil; desktop tetap memakai tabel dengan header aksesibel.
- `tools/browser_platform_dashboard_smoke.py` sekarang memeriksa viewport mobile secara eksplisit: lebar dokumen/body tidak boleh melebihi viewport dan tabel berisi wajib memiliki label kartu.
- Acceptance browser pada `390×844` lulus untuk lima route: `/platform/ai-platform`, `/platform/server`, `/platform/knowledge-resmi`, `/platform/platform-ai-provider-configs`, dan `/platform/platform-institution-leads`. Semua route HTTP 200, shell hydrate, tidak ada overflow horizontal, dan tidak ada page/console error.
- Audit diperluas ke seluruh **30 route panel**. Ditemukan cascade `.platform-table { min-width: 720px }` yang mengalahkan kartu mobile Dashboard; override final ditambahkan, lalu Dashboard, Registry Mitra, dan Pendaftaran diberi `data-label`. Sweep ulang **30 route × 2 viewport** lulus tanpa overflow horizontal atau page/console error.
- Bukti tambahan: `npm run build` lulus **862 module transformed**; regresi panel/Pendaftaran/Customer Service lulus **22 test / 120 assertion**; smoke runner lolos `py_compile` dan `git diff --check` lulus.
- Ini adalah verifikasi lokal pada database uji disposable. Production, staging, provider/delivery eksternal, pilot Asy-Syifaa, dan merge ke `main` tetap belum dilakukan.

## Release candidate — panel ringan dan empty state — 2026-12-14

- Panel `/platform` sekarang tidak lagi memuat `app.css` website yang berisi token/utilitas portal dan landing page. `app.js` dipisahkan dari impor CSS global; `app.blade.php` memilih `platform-base.css` untuk panel dan `app.css` untuk surface non-panel. Dengan demikian website dan dashboard tetap terisolasi secara visual dan beban first paint panel berkurang.
- Build terbaru lulus **862 module transformed**. Asset panel awal kini memakai fondasi sekitar **8,5 KiB** gzip **1,2 KiB**, dibanding `app.css` sekitar **188,1 KiB** gzip **30,7 KiB** yang sebelumnya ikut masuk ke panel. Angka ini adalah ukuran asset, bukan janji waktu buka karena Docker Desktop/bind-mount Windows tetap berpengaruh.
- Empty state Pendaftaran diperhalus: ikon, copy, spacing, dan tombol filter berada dalam blok terpusat yang aksesibel (`role=status`, `aria-live`). Pesan tanpa data dan hasil filter kosong tetap dibedakan.
- State Theme 1 sekarang memakai helper bersama untuk Pendaftaran, Blog Pusat, dan Live Chat Pusat. State error pada Pendaftaran memiliki aksi `Coba lagi`; state kosong tidak lagi bergantung pada markup dan selector khusus yang mudah terpotong.
- Auth panel kini memakai Plus Jakarta Sans dari bundle lokal; provider Filament tidak lagi menyisipkan stylesheet Bunny Fonts. Browser lokal mengonfirmasi `/platform/login` memuat `auth-login` lokal dan tidak memiliki link `fonts.bunny.net`.
- Smoke panel setelah perubahan font lulus **16 test / 63 assertion**; `npm run build` lulus **862 module transformed**.
- Setelah helper state, smoke browser terautentikasi lulus untuk `/platform/platform-institution-leads`, `/platform/central-articles`, dan `/platform/central-chat-conversations`; semua HTTP 200, shell terpasang, dan tidak ada page/console error. Trace preview PHP built-in pada tiga halaman berada di sekitar **3,2–4,4 detik** setelah login; ini baseline development Windows, bukan SLA production.
- Preview akun uji lokal di `18088` berhasil login. Sweep runtime terautentikasi mencakup **16 route inti + 13 route sekunder**; seluruhnya memiliki shell Theme 1, heading sesuai, dan tanpa marker error. Toggle navigasi mobile membuka 17 link, Escape menutupnya, dan fokus kembali ke tombol pembuka.
- Smoke runner sekarang menunggu `.platform-app` selesai hydrate dan mendukung trace opt-in tanpa kredensial. Trace fresh browser context pada preview `18088` lulus untuk **29 route**; baseline full reload berada pada kisaran **2,0–8,0 detik** (median sekitar **2,9 detik**). Angka ini baseline PHP built-in + database uji Windows, bukan SLA production.
- Assertion smoke yang tertinggal dari layout lama diselaraskan dengan kontrak Theme 1: Dashboard memeriksa `Peta mitra`/`Kondisi layanan`, Server memeriksa metrik `Kunjungan situs pusat`/`Kunjungan seluruh situs mitra`, dan Provider AI memeriksa tombol `Buat provider`.
- Release candidate saat ini berada di branch `codex/release-ready-2026-12-14`; `origin/main` tetap tidak berubah.
- Pemeriksaan lokal sebelum merge sudah mencakup authenticated trace fresh context dan sweep route panel. Gate yang tersisa: acceptance staging/provider/delivery, pilot terisolasi, secret production nyata, serta approval pemilik produk. Tenant Asy-Syifaa aktif tidak disentuh.

## Audit PRD dan optimasi navigasi Theme 1 — 2026-12-14

- Audit tiga sisi (orchestrasi, frontend, dan UI) mengonfirmasi `/platform` sudah memakai custom Theme 1 Inertia/Vue; Filament tidak lagi menjadi surface operasional pusat. Evidence fase itu tercatat sebagai snapshot historis `77 selesai / 4 gate terbuka dari 81`; status branch terbaru tercatat di bagian release candidate.
- Tautan internal utama Dashboard, Mitra, dan Pendaftaran sekarang memakai `Link` Inertia dengan `prefetch="hover"`, termasuk detail dan pagination, sehingga perpindahan tidak selalu memuat ulang dokumen penuh.
- CSS halaman khusus Theme 1 diimpor oleh komponen Inertia terkait (Blog, Media, Mitra, Pendaftaran, Server, Notifikasi, Chat, dan modul lain), sehingga style tidak hilang saat berpindah halaman tanpa full reload. Build Vite lulus **859 module**.
- Ikon Customer Service pada topbar kini hanya tampil bila item navigasi Chat diberikan server-side; ini menyelaraskan UI dengan `CentralChatAccess` dan `ISO-01`.
- Gap PRD yang masih terbuka dan tidak ditutup secara spekulatif: konteks keanggotaan/unit/periode (`WFL-03`, `TEN-07`), resume/repair wizard (`TEN-04`), vertical slice pilot (`OPS-01`, `PIL-01`, `PIL-02`), backup/restore release gate (`OPS-02`, `WFL-06`), delivery eksternal (`COM-03/04`), dan keputusan kontribusi platform (`DON-01..06`).
- Sampel lokal setelah build pada tiga request berurutan: `/up` sekitar **731–877 ms** dan `/platform/login` sekitar **655–681 ms**. Ini hanya request tanpa autentikasi di Docker Desktop development, bukan SLA atau ukuran halaman panel terautentikasi.
- Optimasi render lokal: `app.css` tidak lagi mengimpor Google Fonts dari jaringan eksternal; Plus Jakarta Sans memakai paket lokal dengan `font-display: swap`. Setelah cache development hangat, `/up` terukur sekitar **0,79–1,42 detik** melalui `curl` dan `/platform/login` sebelumnya sekitar **0,73–0,79 detik**; angka ini tetap baseline Docker Desktop, bukan SLA produksi.
- Pendaftaran mendapat pass visual lanjutan: tabel desktop diberi hierarchy, status, monogram, kontak, dan action yang konsisten; pada viewport kecil tabel berubah menjadi kartu berlabel per baris sehingga tidak memaksa horizontal scroll (`DASH-01`, `REG-01`). Build ulang tetap lulus **859 module**.
- Tabel utama Dashboard dan Registry Mitra juga diberi mode kartu mobile berlabel, sementara tampilan desktop tetap tabel. Empty row Dashboard diberi pengecualian agar tidak menerima label kartu yang keliru (`DASH-01`, `TEN-01`).
- Provider AI Tenant serta Pengguna/Peran & Izin kini mengikuti pola yang sama: pada viewport kecil tabel berubah menjadi kartu berlabel, endpoint panjang dapat membungkus, dan aksi tetap mudah dijangkau tanpa horizontal scroll (`DASH-01`, `ISO-01`). Desktop tetap mempertahankan tabel dengan header aksesibel.
- Domain & Website serta Statistik Respons CS juga sudah diberi kartu mobile berlabel. Statistik sekaligus memperbaiki selector CSS yang sebelumnya tidak pernah cocok dengan class tabel pada template; link internal statistik memakai Inertia, sedangkan ekspor CSV/PDF tetap menjadi download biasa (`DASH-01`, `VIS-01`).
- Revalidasi server-side setelah pass responsive: `PlatformLeadsTest` lulus **3 test / 33 assertion** dalam 28,09 detik.

## Empty state dan runtime localhost — 2026-12-14

- Empty state Pendaftaran diperbaiki dari selector CSS yang keliru: ikon, judul, deskripsi, alignment, spacing, dan tombol filter kini berada di tengah panel dan mengikuti tema Theme 1.
- Runtime pusat mengurangi pengecekan keberadaan tabel Chat pada setiap request dengan cache satu menit; hitungan handoff tetap memakai cache lima detik.
- Docker development memperbarui OPcache dari `revalidate_freq=0` menjadi `1`, sehingga bind-mount Windows tidak melakukan pemeriksaan timestamp berulang untuk setiap request. Container `app` berhasil dibangun ulang dan kembali sehat; `validate_timestamps=1` tetap dipertahankan agar perubahan kode tetap terdeteksi.
- Browser localhost mengonfirmasi empty state `Belum ada pengajuan` tampil utuh dan terpusat. `PlatformLeadsTest` lulus **3/33**, `npm run build` lulus **859 module**, dan endpoint health lokal kembali aktif.

## Optimasi Pendaftaran dan navigasi lokal — 2026-12-14

- Halaman `/platform/platform-institution-leads` kini membedakan kondisi benar-benar kosong (`Belum ada pengajuan`) dari hasil filter kosong (`Pengajuan tidak ditemukan`). Tombol `Hapus filter` hanya muncul ketika filter aktif.
- Query Pendaftaran diperingan: daftar hanya mengambil kolom yang digunakan, relasi petugas memakai proyeksi kolom minimum, ringkasan status memakai satu query agregat, dan indeks `status, created_at` ditambahkan untuk antrean.
- Navigasi sidebar, tautan Customer Service, dan tautan detail Pendaftaran memakai prefetch Inertia saat hover. Badge handoff pusat diberi cache singkat 5 detik agar tidak menghitung ulang pada setiap perpindahan halaman.
- Bukti lokal: `PlatformLeadsTest` **3 test / 33 assertion**, `PlatformPanelAuthedSmokeTest` **7 test / 43 assertion**, lint PHP, `git diff --check`, migrasi lokal, serta `npm run build` (**859 module**) lulus. Browser localhost mengonfirmasi empty state baru.
- Waktu buka lokal belum boleh dianggap sebagai angka performa produksi. Docker Desktop dengan bind-mount Windows, `APP_DEBUG`, dan mode development menambah overhead; verifikasi authenticated network trace sebelum/sesudah dan profil production tetap menjadi langkah berikutnya.

## Snapshot status terkini — 2026-12-14

- **Kontrak interaksi Theme 1 diperketat:** toggle sidebar desktop/mobile kini memiliki kontrak uji untuk collapse/expand, persistensi `localStorage` yang fail-safe, ARIA, focus skip-link, dan drawer; maskot Live Chat memiliki kontrak uji untuk Lottie frame, drag pointer, perpindahan bebas, respons saat mengetik, reduced-motion, dan bubble yang menepi. `CentralChatWidgetTest` + `PlatformPanelAuthedSmokeTest` + `PlatformCustomerServiceUiTest` lulus **14 test / 127 assertion**. `npm run build` lulus **859 module**. Browser localhost juga membuktikan collapse, perubahan label menjadi `Lebarkan sidebar`, dan persistensi state setelah reload. Ini tetap verifikasi lokal; acceptance lintas browser/staging belum diklaim.
- **Validasi konsistensi akses dan shell terbaru:** `CentralBlogRbacTest` + `PlatformPanelAuthedSmokeTest` lulus **11 test / 78 assertion**. `/platform/roles` diverifikasi sebagai halaman custom `PlatformAccessController` + Inertia/Vue, sementara toggle sidebar desktop, persistensi, ARIA, dan pelepasan UI Filament operasional pusat tetap lulus. Pernyataan lama tentang `RoleResource` pada catatan 12 Desember dipertahankan sebagai riwayat migrasi, bukan status runtime.
- **Dokumentasi sumber kebenaran diselaraskan:** PRD Redesign, PRD Dashboard, Project MVP, `TEAM-CONTEXT.md`, dan panduan development kini menyatakan `/platform` memakai shell Theme 1 custom Inertia/Vue; Filament dibatasi pada auth/profile/password reset yang belum dimigrasikan dan panel tenant. Ini mencegah tim baru mengikuti instruksi dashboard Filament yang sudah tidak berlaku.
- **Dokumen keputusan UI diselaraskan:** `THEME-01-RUANG-KENDALI.md` dan `RESEARCH-PANEL-ADMIN-SAAS.md` kini menandai rekomendasi Filament sebagai riwayat riset, serta menjadikan keputusan aktif A (Inertia + Vue untuk panel pusat, Filament hanya tenant/bridge auth) sebagai acuan implementasi.
- **Referensi PRD diperbarui:** PRD Dashboard kini menunjuk controller/page Theme 1 untuk Dashboard dan Tiket, menandai form Blog Filament sebagai baseline historis, serta menetapkan otorisasi Laravel + Theme 1 dengan Filament hanya sebagai bridge terisolasi.
- **Revalidasi pilot sintetis lokal:** `CentralChatTest` + `TenantAiChatIsolationTest` + `CentralChatWidgetTest` lulus **41 test / 400 assertion** dalam Compose PostgreSQL. Bukti mencakup consent, HMAC/PII, handoff lintas-origin, knowledge approved/citation, limiter/timeout, operator takeover, tenant A→B denial, widget OFF/ON, halaman penuh tanpa duplikasi, Lottie, drag, roaming, dan reduced-motion. Ini bukti lokal disposable saja; bukan acceptance staging/production.
- **Release check lokal terbaru:** `npm run build` lulus dengan **859 module transformed** dalam 1m11s dan `docker compose config --quiet` lulus. Hasil ini hanya menguatkan kesiapan review lokal; tidak mengubah gate staging/production.
- **Audit worktree historis:** `git diff --check` tidak menemukan whitespace error; catatan lama 77/81 dipertahankan sebagai snapshot fase sebelumnya. Status terkini sudah dicatat di bagian release candidate: **113 selesai / 6 terbuka dari 119**.
- **Audit aset maskot aktif:** manifest `khadim-actions-frames.json` tervalidasi memiliki canvas 312×312, 60 fps, 348 frame, 41 asset path tanpa missing/duplikasi. `python tools/validate_khadim_assets.py` lulus: **40 frame aktif + atlas actions tervalidasi, semua transparan dan tidak terpotong**. Contact sheet legacy dengan halo merah tetap tidak direferensikan runtime; approval visual final masih menunggu pemilik produk.
- **Preflight deployment dipisahkan dari runtime production:** `docker compose -f docker-compose.production.yml config --quiet` gagal secara jujur tanpa `DB_PASSWORD` dan `MINIO_ROOT_PASSWORD` pada environment lokal; setelah diberi placeholder proses sementara (tanpa menulis `.env` atau menyentuh VPS), konfigurasi lulus. Ini membuktikan struktur compose, bukan health atau kesiapan production.
- **Runtime development aktif dan sehat:** seluruh delapan service Compose lokal berstatus `healthy`; endpoint `/up`, `/`, `/chat`, dan `/platform/login` mengembalikan HTTP 200. Bukti ini hanya untuk localhost.
- **Media runtime diverifikasi secara eksplisit:** mode default lokal tetap `disabled` dan `platform:media-runtime-check --strict` fail-closed sesuai kebijakan; override proses sementara `CENTRAL_MEDIA_SCANNER=clamav` + `CENTRAL_MEDIA_METADATA_DRIVER=ffprobe` lulus dengan keduanya `ready`. Binary dan database definisi tersedia di image development; `.env` tidak diubah. Environment acceptance tetap wajib mengaktifkan dan membuktikan konfigurasi ini.
- **Audit route pusat:** route list memuat 104 route `/platform`; hanya login, logout, reset password, dan profile yang masih memakai action Filament. Semua surface operasional pusat memakai controller `Platform\*` + Theme 1, sedangkan panel tenant tetap terisolasi.
- **Registrasi UI legacy panel pusat ditutup:** `AdminPanelProvider` dan registrasi halaman modul AI sekarang tidak lagi mendaftarkan resource, widget, atau page operasional pusat lama. Route `/platform/*` tetap memakai controller + Inertia/Vue Theme 1; fungsi telemetry `SuaraPasar` dipertahankan sebagai class bridge non-user-facing. Kontrak smoke memverifikasi tidak ada UI legacy pusat: `PlatformPanelAuthedSmokeTest` lulus **6 test / 37 assertion**. Regresi lintas dashboard, akses, Blog, media upload, instalasi, dan aktivasi lulus **31 test / 200 assertion**; gabungan telemetry AI + smoke panel lulus **14 test / 90 assertion**. Perubahan ini hanya lokal; tidak ada commit, push, deploy, VPS, atau tenant aktif yang disentuh.
- **CMS Blog Pusat — upload dan lifecycle publikasi dilengkapi di Theme 1:** editor visual dan Pustaka Media kini memakai uploader bersama berbasis progress event dengan persentase upload, pesan kegagalan, dan tombol `Coba lagi`. Riwayat kegagalan yang sebelumnya hanya punya route Filament kini tersedia di `/platform/central-media-upload-attempts` dengan filter, retry server-side, status kedaluwarsa/batas percobaan, dan guard pusat/tenant (`BLOG-02`, `BLOG-03`, `BLOG-04`, `CMS-02`, `ISO-01`). Editor juga memiliki `Batalkan jadwal` dan `Tarik publikasi`; versi publik dilepas dari referensi publik dan dicatat sebagai revisi. `PlatformMediaUploadAttemptsTest` lulus **3 test / 20 assertion**, `PlatformBlogTest` lulus **7 test / 79 assertion**, build Vite lulus **859 module**, dan smoke panel setelah memperbarui ekspektasi sidebar custom lulus **6 test / 51 assertion**. `CentralMediaUploadAttemptResource` dan `KelolaKuotaPenyimpanan` tidak lagi didaftarkan sebagai surface user-facing; class bridge tetap disimpan untuk kompatibilitas.
- **Theme 1 — Manajemen akses pusat selesai untuk review lokal:** `/platform/users` dan `/platform/roles` sekarang memakai controller + Inertia/Vue dari blank, dengan daftar, pencarian, filter role, editor akun/role, pemetaan permission, serta aksi hapus yang dijaga server-side. Menu `Akses` menampilkan `Pengguna Pusat` dan `Peran & Izin`; akses dibatasi pada user pusat dan capability `manage_users`/`manage_roles`, sementara role tenant dan role sistem tersembunyi dari editor pusat. Surface Filament `UserResource` dan `RoleResource` tidak lagi didaftarkan sebagai route user-facing pusat; class lama tetap menjadi bridge kompatibilitas. `PlatformAccessUiTest` lulus **3 test / 54 assertion**, build Vite lulus **856 module**, route list lulus, dan browser lokal mengonfirmasi tampilan halaman Peran & Izin serta toggle sidebar. Akun uji disposable sudah dihapus; tidak ada commit, push, deploy, perubahan VPS, atau sentuhan pada Asy-Syifaa/tenant lama.
- **Theme 1 — Wizard Instalasi Tenant selesai untuk review lokal:** `/platform/instalasi-tenant` kini memakai controller + service + Inertia/Vue dari blank untuk alur empat langkah identitas, domain, profil awal, dan konfirmasi. Provisioning tetap memakai `TenantProvisioner`/`TenantHealthCheck`; validasi slug/domain, guard superadmin pusat, audit, kredensial satu kali, dan hasil health check ditegakkan server-side (`REG-01`, `TEN-01`, `TEN-03`, `WFL-01/03`, `ISO-01`). Page `InstalasiTenant` lama sudah dikeluarkan dari registrasi user-facing Filament, class bridge tetap disimpan untuk kompatibilitas. `PlatformTenantInstallationUiTest` + `InstalasiTenantPageTest` lulus **4 test / 20 assertion**, route list lulus, build Vite lulus **851 module**, dan browser lokal mengonfirmasi wizard serta drawer toggle; akun uji sudah dihapus. Instalasi submit nyata belum dijalankan agar tidak membuat tenant/database baru tanpa persetujuan pemilik produk.
- **Hardening shell, Server, dan boundary dashboard selesai lokal:** drawer sidebar mobile kini memiliki focus trap, fokus awal ke tombol tutup, fokus kembali ke tombol pembuka, penguncian scroll body, penutupan melalui Escape/overlay/link, dan state tertutup yang tidak dapat menerima pointer/fokus. Halaman Server menandai snapshot yang benar-benar kosong sebagai `Belum ada data`, bukan sehat; tautan detail mitra pada widget legacy diarahkan langsung ke route Theme 1 agar tidak lagi bergantung pada helper URL Filament. Route dashboard Inertia dan menu Beranda kini hanya tersedia untuk `super_admin` pusat; navigasi Chat, Knowledge, Blog, Broadcast, serta tautan legacy footer difilter berdasarkan capability/server-side role. Regresi terarah lulus **3 test / 21 assertion**, build Vite lulus **849 module**, dan acceptance browser mengonfirmasi toggle desktop collapse/expand. Akun browser uji sementara sudah dihapus; tidak ada commit, push, deploy, perubahan VPS, atau sentuhan pada Asy-Syifaa/tenant lama.
- **Theme 1 — Pengaturan Kuota Pustaka Media Pusat selesai lokal:** `/platform/central-media-settings` kini memakai controller + Inertia/Vue dari blank. Halaman menampilkan kuota aktif, pemakaian terukur, sisa kapasitas, progress bar, batas file, retensi orphan, status gagal baca storage, serta catatan bahwa upgrade tier server tetap melalui SOP kantor. Hanya `super_admin` pusat yang dapat menyimpan; route lama `PlatformMediaStorageSettings` sudah dikeluarkan dari registrasi user-facing Filament, tetapi class bridge tetap tersedia untuk kompatibilitas. Tautan `Atur kuota` hanya muncul di Pustaka Media untuk superadmin. Regresi `PlatformMediaSettingsUiTest` lulus **3 test / 23 assertion**; `npm run build` lulus **849 module**; browser lokal desktop/mobile lulus tanpa console error. Entry CSS baru sudah masuk `vite.config.js` sehingga manifest Docker/local konsisten. Tidak ada commit, push, deploy, perubahan VPS, atau sentuhan pada Asy-Syifaa/tenant lama.
- **Theme 1 — Aktivasi Modul Tenant dan shell sidebar:** halaman `/platform/aktivasi-modul-tenant` dan `/platform/tenants/{tenant}/modules` kini dirender dari blank melalui controller + service + Inertia/Vue. Katalog memisahkan modul core, released, dan development; perubahan hanya modul released yang dapat diaktifkan/nonaktifkan dan guard server-side menolak perubahan tenant/non-core yang tidak berwenang. `installed_at` tetap tercatat saat modul dinonaktifkan. Sidebar Theme 1 kini memiliki toggle desktop collapse/expand (264px ↔ 82px), label/ARIA yang berubah, preferensi tersimpan di browser, serta drawer mobile tetap digunakan pada viewport kecil. Regresi modul lulus **4 test / 36 assertion**; `npm run build` lulus **847 module**; browser lokal mengonfirmasi route tanpa selector Filament lama, toggle desktop, persistensi setelah reload, dan fallback mobile. Route Filament user-facing aktivasi sudah digantikan controller; class lama tetap menjadi bridge kompatibilitas. Tidak ada commit, push, deploy, perubahan VPS, atau sentuhan pada Asy-Syifaa/tenant lama.
- **Theme 1 — Editor Mitra selesai untuk irisan create/edit:** `/platform/tenants/create` dan `/platform/tenants/{tenant}/edit` kini dirender dari blank melalui controller + Inertia/Vue, bukan route form Filament lama. Form mencakup identitas lembaga, kontak, alamat/koordinat, tiga pemetaan domain, status lifecycle, validasi server-side, provisioning, sinkronisasi domain tanpa orphan, audit perubahan, dan kredensial satu kali setelah create (`TEN-01`, `TEN-05`, `SUP-01`). Detail Mitra memiliki tautan `Edit profil` dan banner kredensial satu kali. Regresi penuh `PlatformTenantsTest` lulus **6 test / 87 assertion**; `npm run build` lulus **845 module**; lint target dan `git diff --check` lulus. Browser lokal pada route create/edit merender `.platform-app`, tanpa selector Filament lama dan tanpa console error. Resource/classes Filament lama masih disimpan sebagai bridge kompatibilitas, tetapi route user-facing create/edit sudah dicabut dari `TenantResource`. Tidak ada commit, push, deploy, perubahan VPS, atau sentuhan pada Asy-Syifaa/tenant lama.
- **Migrasi Theme 1 berlanjut satu per satu:** Registry **Mitra**, **Pendaftaran**, **Pusat Notifikasi**, **Tiket Sistem**, **Pendampingan**, **Log Gangguan**, **Customer Service / Live Chat Pusat**, **Statistik Respons CS**, dan **Provider AI Tenant** kini memakai shell Inertia/Vue dari blank dengan pencarian, filter, status, detail/thread/editor/laporan, state kosong, responsif, dan guard server-side. Editor notifikasi mendukung draf broadcast/pemeliharaan; Provider AI Tenant mendukung registry, editor endpoint/model per tier, health check, status API key tersimpan, dan preservasi key saat edit tanpa mengirim secret ke browser; Statistik Respons CS mendukung filter bulan, grafik tren harian, perbandingan Admin CS, tabel aksesibel, dan ekspor CSV/PDF. Verifikasi: `PlatformTenantsTest` **3/38**, `PlatformLeadsTest` **3/33**, `PlatformNotificationsUiTest` **4/70**, `PlatformSupportUiTest` **3/21**, `PlatformVisitsUiTest` **3/20**, `PlatformIncidentsUiTest` **2/15**, `PlatformCustomerServiceUiTest` **3/24**, `PlatformAiProviderConfigTest` **8/63**, `CentralChatResponseStatisticsTest` **6/51**; build Vite **843 module** lulus. Filament masih dipertahankan sebagai bridge kompatibilitas lama; tidak ada commit, push, deploy, atau perubahan VPS.
- **Audit browser Theme 1 dan login:** route user-facing pusat yang diuji (`/platform`, Server, AI, Provider AI, Statistik CS, Live Chat, Blog/Media, Domain, Knowledge, Gangguan, Broadcast, Pemeliharaan, Pendampingan, Pendaftaran, dan Mitra) merender shell `.platform-app` tanpa selector layout Filament lama, tanpa console error, pada desktop dan viewport mobile. Form login diperbaiki dengan satu root Livewire sehingga submit tidak lagi jatuh ke `POST /platform/login` yang menghasilkan 405. Akun audit lokal disposable sudah dihapus setelah pemeriksaan. `PanelSmokeTest` **9/19**, `PlatformAiProviderConfigTest` **8/63**, dan `CentralChatResponseStatisticsTest` **6/51** lulus.
- **Handoff testing pemilik produk:** `docs/operations/LOCAL-TESTING.md` kini memiliki checklist manual localhost untuk Ruang Kendali, Live Chat AI, Blog Pusat, Pustaka Media, viewport mobile, dan format laporan temuan. Checklist secara eksplisit tidak mengklaim acceptance staging/production.
- **Regresi queue telemetry diperluas:** `PlatformMetricsTest` lulus **15 test / 73 assertion**, termasuk test baru yang memastikan pending job pada queue `default`, `broadcast`, dan `ai` diukur terpisah lalu dijumlahkan tanpa kehilangan rincian per queue.
- **Rekonsiliasi audit:** audit lama yang masih menyebut widget non-superadmin, queue default-only, lookup agen tanpa koneksi pusat, `waiting_contact` hilang, atau cover Blog belum dirender telah diperiksa ulang terhadap source saat ini dan sudah tertutup oleh hardening/regresi terbaru.
- **Smoke runtime pasca-verifikasi visual:** seluruh container `pesantren-platform` (`app`, PostgreSQL, Redis, scheduler, worker umum, worker AI, worker broadcast, dan `clamav-updater`) berstatus `running/healthy`. Endpoint `/up`, `/`, `/chat`, dan `/platform/login` mengembalikan HTTP 200; `docker compose config --quiet` lulus. Tidak ada restart, deployment, atau perubahan VPS.
- **Audit TODO AI:** persistence peta de-redaksi PII untuk job async, korpus kitab shared, dan balasan WhatsApp resmi tetap ditahan sebagai backlog terpisah karena memerlukan keputusan arsitektur, lisensi/governance, atau adapter kanal; batas ini sudah ditulis di `TEAM-CONTEXT.md`.
- **Handoff dokumentasi diperjelas:** README root, `docs/README.md`, `docs/product/README.md`, dan `docs/development/README.md` kini memiliki urutan baca lintas tim yang menunjuk ke `TEAM-CONTEXT`, PRD redesign, PRD Dashboard, module plan, keputusan owner, blueprint, dan local testing. Ini hanya memperbaiki discoverability dokumentasi; tidak mengubah scope produk atau status gate.
- **Hardening tambahan:** guard /platform dipasang sebelum inisialisasi tenancy dan tetap aktif pada middleware Filament sebagai defense-in-depth. Statistik respons Chat memakai batch 250 conversation; regresi statistik lulus **5 test / 35 assertion**.
- **VIS-01 projection diperbaiki:** request Pendampingan berstatus Menunggu Dihubungi kini tampil sebagai kendala aktif di tabel mitra, tetapi request tanpa tanggal tidak menjadi kunjungan terdekat. Regresi lulus **1 test / 5 assertion**.
- **CMS-02 listing diperbaiki:** daftar publik Blog Pusat kini menampilkan sampul artikel terbit dan alt text dari media; blok video tenant tidak lagi terdaftar pada model artikel pusat. Regresi lulus **2 test / 10 assertion**.

- **Hardening vertical slice terbaru selesai lokal.** Dashboard ringkasan `/platform` kini hanya dapat dilihat `super_admin` platform; Customer Service tetap dapat masuk capability-nya tanpa menerima data lintas-tenant. Broadcast menegakkan konfirmasi penerima/isi pada service-side, bukan hanya UI. Embed Blog Pusat dibatasi ke YouTube dan Google Maps; Vimeo tidak lagi dirender sebagai iframe.
- **VIS-01 kini memiliki surface tenant.** `TenantVisits` memungkinkan Admin Mitra mengirim jenis + uraian kebutuhan tanpa tanggal, melihat jadwal/laporan baca-saja, dan membatalkan hanya pada `Menunggu Dihubungi`. Model jadwal mengizinkan `scheduled_at = null` untuk request awal dan snapshot dashboard tidak menganggapnya sebagai kunjungan terdekat.
- **VIS-01 tenant actor diperbaiki:** request/pembatalan tenant tidak lagi memakai FK user pusat. Actor tenant disimpan sebagai ID lokal + snapshot, actor pusat tetap memakai FK pusat. Kalender tenant memiliki tampilan Minggu/Bulan; regresi Pendampingan terbaru `PlatformVisitTest` + `TenantVisitsTest` lulus **7 test / 60 assertion**, termasuk request tanpa tanggal, kontak Superadmin, kalender, pembatalan tenant, laporan, dan riwayat.
- **VIS-01 detail pusat ditambahkan:** resource Pendampingan sekarang memiliki modal baca-saja `Detail & riwayat` untuk kebutuhan, lokasi, kontak, laporan, actor, alasan, waktu, dan detail perubahan. Render terarah lulus **1 test / 4 assertion**.
- **REG-01 activation diperbaiki untuk PostgreSQL.** Provisioning database tenant dipindahkan keluar transaction block pusat dengan application lock dan finalisasi status dalam transaksi singkat. Integration test nyata memverifikasi tenant DB, akun `super_admin`, role, dan password; suite pendaftaran **10 test** lulus.
- **OPS-01/DASH-01 telemetry antrean diperluas.** Dashboard memeriksa queue `default`, `broadcast`, dan `ai` terpisah, serta scheduler test kini mengunci `platform:domain-health-check` setiap 5 menit. Regresi perubahan terbaru **45 test / 262 assertion** lulus.
- **CHAT-01 statistik diperkeras untuk volume besar.** `CentralChatResponseStatistics` kini mengambil conversation dalam batch 250 record dan hanya memilih kolom pesan yang diperlukan sebelum membuat laporan bulanan; regresi statistik lulus **5 test / 35 assertion**.
- **Dashboard `/platform` — irisan UX dan hardening terbaru selesai secara lokal.** Fokus harian, label ramah pengguna, domain utama, kolom pemeriksaan terakhir, status error/data belum tersedia, detail cakupan insiden, split token AI pusat/mandiri, model koneksi pusat, akses operator pusat, detail modul + tanggal aktivasi, focus trap drawer, dan kartu mitra mobile sudah diterapkan. Test terarah dashboard/insiden/telemetry lulus; browser smoke authenticated lulus desktop dan 390px tanpa console/page error.
- Observasi browser read-only pada sesi Superadmin lokal mengonfirmasi halaman `Ruang Kendali` merender fokus harian, 8 pintasan, ringkasan pendaftaran/pendampingan, agenda Pekan/Bulan, telemetri, kondisi teknis, AI, antrean Live Chat, dan tindakan cepat. Tidak ada klaim baru untuk staging/production atau Chat visual aktif.
- **Boundary pusat dan kontrak tabel diperketat.** Middleware `EnsureCentralPlatformHost` menolak akses panel dari host tenant dengan 404; kolom kendala kini dikelompokkan sebagai Domain & Website, Tiket Sistem, dan Pendampingan. Regresi console penuh terbaru lulus **24 test / 159 assertion**.
- **Catatan pemeriksaan terbaru:** `npm run build` lulus (**802 module transformed**); `docker compose -f docker-compose.production.yml config --quiet` belum dapat lulus di mesin lokal karena environment deployment tidak lengkap; tidak ada deploy, commit, push, atau perubahan VPS.
- Handoff lintas tim sekarang dikonsolidasikan pada [`docs/development/TEAM-CONTEXT.md`](../TEAM-CONTEXT.md), yang ditautkan dari PRD Dashboard dan Second Brain. Dokumen ini menjelaskan konteks ekosistem, kontrak tenancy, pembagian tim, status implementasi, dan gate yang masih terbuka.

- **Status development lokal: siap untuk review sebelum commit.** Smoke publik terbaru lulus **14 route × 2 viewport = 28 pemeriksaan** tanpa console error; seluruh container lokal sehat, strict media ClamAV/ffprobe `ready` dengan override proses sesuai `LOCAL-TESTING.md`, provider compatible Chat memiliki 222 model, queue broadcast `0 OK`, dan suite Chat/Blog/Media/Dashboard/Registrasi/Notifikasi telah direvalidasi. Commit, push, deploy, staging, dan production belum dilakukan.
- **Batas pilot:** Asy-Syifaa yang masih aktif di VPS dan seluruh tenant lama tidak disentuh. Acceptance pilot berikutnya wajib memakai tenant disposable/sintetis atau staging terisolasi dengan persetujuan eksplisit.
- Recheck lokal final lulus pada `docker compose config --quiet`, validator aset **40 frame + atlas**, dan smoke publik **28 pemeriksaan** dengan `console_errors=[]` pada desktop/mobile.
- Revalidasi Provider AI lokal terbaru lulus **8 test / 63 assertion** untuk registry/RBAC provider, allowlist endpoint, API key terenkripsi dan tetap tersimpan saat edit, workspace Theme 1, boundary tenant, provider compatible, serta runtime check strict tanpa inferensi.
- Loop audit tenancy/CSRF/PPDB terbaru menutup regresi fixture PostgreSQL dan HTTP test: token CSRF kini dikirim pada route Web Push/Jemaah/Chat, fixture Chat memakai database tenant disposable, `TenantIsolationTest` tidak lagi menjalankan `CREATE DATABASE` di dalam transaksi, dan fixture PPDB memakai tenant ID acak + cleanup. Revalidasi tambahan lulus **43 test / 132 assertion**; lint target **8/8** dan build Vite **802 modul** lulus.

- Pemeriksaan visual lanjutan menemukan atlas lama `khadim-actions.png` memiliki background/artefak dan frame aktif memiliki halo transparan. Seluruh frame aktif kini memiliki varian `*-clean.png`, atlas transparan `khadim-actions-clean.png` dipakai manifest, RGB pada piksel alpha 0 dinormalkan agar tidak bocor saat interpolasi, dan cache-busting dinaikkan ke `clean-atlas-v3`. Validator lulus **40 frame aktif + atlas actions**; audit visual ulang menunjukkan karakter tidak terpotong dan tidak ada halo yang terlihat. Aset legacy tetap tersimpan tetapi tidak menjadi dependency runtime; review visual final maskot tetap terbuka.
- Regresi `CentralChatWidgetTest` setelah penggantian manifest lulus **3 test / 44 assertion**, termasuk widget global, tanpa duplikasi pada `/chat`, animasi maskot, dan reduced-motion.
- Regresi vertical slice gabungan menemukan tiga kegagalan lama pada acceptance Chat demo karena fixture membuat row tenant tanpa database fisik. Fixture kini memakai `createProvisionedTenant()` dan selalu membersihkan database disposable setelah uji; targeted demo/handoff lulus **3 test / 25 assertion**, full `CentralChatTest` lulus **33 test / 334 assertion**, dan gabungan `CentralChatTest` + `CentralChatWidgetTest` terbaru lulus **36 test / 378 assertion**.
- Provider AI pusat untuk Live Chat kini mendukung endpoint OpenAI-compatible secara eksplisit melalui konfigurasi `AI_CENTRAL_*`; jalur ini dipisahkan dari konfigurasi AI mandiri tenant dan tetap melewati `AiGateway`.
- Preview lokal aktif di `http://127.0.0.1:18088` dengan Live Chat pusat aktif, model `hamdan-lite`, dan API key hanya berada di memori proses preview—tidak ditulis ke repository, `.env`, atau log.
- Acceptance browser dengan provider nyata lulus pada preview `18088`: `/`, `/daftar`, dan `/chat` HTTP 200, widget tunggal, consent, `POST /chat/central/message`, tanpa console/page error. Pesan terbaru tersimpan dengan `provider=compatible`, `model=hamdan-lite`, `degraded=false`.
- Pemeriksaan awal tanpa API key sengaja menghasilkan HTTP 401 dan mode degradasi; setelah key dimasukkan secara tersembunyi ke proses preview, completion Live Chat berhasil. Ini menutup bukti provider nyata lokal, tetapi belum menutup gate konfigurasi permanen, Docker runtime provider, staging, atau production.
- Hardening Compose menemukan healthcheck `clamav-updater` hanya mencari `daily.cvd`, sementara `freshclam` yang sukses memperbarui signature menggunakan `daily.cld`. Healthcheck development dan production kini menerima keduanya; directive `NotifyClamd` yang tidak relevan juga dihapus saat updater mulai. Setelah service direcreate, `clamav-updater` kembali **healthy** dan strict media check tetap menunjukkan ClamAV/ffprobe **ready**.
- Regresi Blog/Media terbaru menemukan dan menutup empat gap lokal: validasi artikel Terbit/Terjadwal, validasi isi RichEditor kosong, autosave state path Filament, dan 404 Blog Pusat pada host tenant tanpa database. `CentralBlogPublicTest` kini lulus **22 test / 101 assertion** dan `CentralMediaLibraryTest` lulus **32 test / 114 assertion**.
- Revalidasi Compose terbaru untuk editor dan media pusat lulus **54 test / 215 assertion**, termasuk cover publik, autosave, upload partial failure, retry per file, quota, scanning/durasi, embed allowlist, galeri, dan isolasi host/tenant.
- Snapshot checklist fase sebelumnya adalah 77/81. Status terkini `task_plan.md` adalah **113/119 checkbox selesai (95,0%)**; angka ini mengukur checklist pengembangan, bukan kesiapan production. Enam item tersisa terdiri dari keputusan vertical slice, pasangan trace acceptance, pilot/staging/production, provider-worker-delivery, dan approval release/aset visual.
- Audit completion PRD terbaru tidak menutup enam item itu secara spekulatif: dua memerlukan keputusan/baseline acceptance pemilik produk, sedangkan empat memerlukan environment atau otorisasi eksternal.
- Pemeriksaan runtime serial setelah regresi tenant demo lulus: seluruh container `pesantren-platform` berjalan sehat, `platform:media-runtime-check --strict` menunjukkan ClamAV/ffprobe `ready`, `platform:chat-runtime-check` menemukan provider compatible dengan 222 model, dan queue `broadcast` berstatus **0 OK**. Provider Ollama yang tidak terjangkau tetap tidak diperlukan karena provider compatible aktif.
- Revalidasi terarah terbaru di Compose lulus **53 test / 225 assertion**: Chat runtime, statistik respons dengan dua grafik, eskalasi SLA dan consent WhatsApp, scheduler, delivery maintenance, serta media library. Tidak ada provider AI atau kanal notifikasi eksternal yang diaktifkan selama test.
- Vertical slice `MSG-01` bertambah dengan `Pesan Broadcast` pusat: resource Filament, permission `central_notifications.broadcast`, target semua/satu tenant, kanal inbox/WhatsApp/push, pratinjau dan konfirmasi, ledger idempotensi, outcome per kanal, nomor WhatsApp manual sekali pakai tanpa penyimpanan, penarikan terbitan, serta retensi satu tahun. `PlatformBroadcastTest` lulus **7 test / 36 assertion**; resource terdaftar pada `/platform/platform-broadcasts` dan pruning terjadwal pukul 03.20.
- Acceptance browser `MSG-01` end-to-end lulus pada fixture lokal disposable: draft dibuat melalui UI dengan target satu pesantren, pratinjau tampil, broadcast masuk queue `broadcast`, worker membuat delivery inbox berstatus `sent`, dan modal `Hasil pengiriman` menampilkan recipient key tenant tanpa nomor WhatsApp. Akun, tenant, broadcast, announcement, dan delivery fixture dibersihkan setelah uji. Perbaikan eager-load relasi tenant menutup `LazyLoadingViolationException` pada list broadcast.
- Konfigurasi Compose lokal kini menyuntikkan `DB_HOST=postgres` dan `REDIS_HOST=redis` secara eksplisit ke app, scheduler, worker, worker-ai, dan worker-broadcast; `queue:monitor broadcast --max=1` menunjukkan **0 OK** tanpa failed job.
- Hardening lazy loading menutup pola 500 pada tabel pusat yang menampilkan relasi tenant: Provider AI Tenant, Pendampingan, Pengumuman Platform, dan Jadwal Pemeliharaan kini eager-load relasi yang dipakai. `PlatformDomainHealth` dikunci ke koneksi pusat agar fallback domain tidak membaca tabel health dari database tenant; regresi lampiran lintas tenant lulus setelah perbaikan.
- Revalidasi penuh `PlatformOperationsConsoleTest` setelah hardening lulus **21 test / 142 assertion**, termasuk dashboard, agenda, antrean Chat, shortcut, heartbeat, support assignment, dan isolasi lampiran lintas tenant.
- Acceptance browser lokal dengan akun pusat disposable berizin berhasil membuka `/platform/platform-broadcasts` pada desktop: sidebar `Pusat Notifikasi`, tombol `Buat broadcast`, tabel, dan empty state tampil tanpa page/console error. Akun fixture sudah dihapus setelah uji. Harness dashboard lama memiliki assertion metrik yang hanya cocok untuk akun dengan dashboard penuh; itu dipisahkan dari bukti resource broadcast.
- Keputusan RBAC Blog kini benar-benar memiliki permukaan konfigurasi di panel pusat: setelah migrasi Theme 1, Admin platform mengatur role/permission `central_blog.write`, `central_blog.preview`, dan `central_blog.publish` melalui controller + Inertia/Vue `/platform/roles`; `RoleResource` Filament tidak lagi didaftarkan sebagai surface user-facing. `CentralBlogRbacTest` lulus **4 test / 35 assertion**, termasuk route custom, role editor, pembatasan publisher, dan guard tenant.
- Browser acceptance lokal dengan akun pusat disposable juga membuka `/platform/roles` dan merender tabel role/permission serta tombol `Buat peran` tanpa page/console error; fixture dihapus setelah uji.
- Regresi gabungan terbaru `CentralMediaLibraryTest` + `CentralBlogRbacTest` lulus **36 test / 141 assertion**; regression maintenance + Blog RBAC + seeder lulus **11 test / 64 assertion**.
- Smoke panel Theme 1 terbaru memverifikasi route operasional pusat memakai controller; Filament pusat hanya tersisa untuk auth/profile/password-reset, sedangkan panel tenant tetap terisolasi.
- Gate platform:chat-runtime-check --strict kini fail-closed bila Ollama dapat dijangkau tetapi belum memiliki model; provider health tidak lagi dilaporkan siap hanya karena endpoint /api/tags merespons. CentralChatRuntimeCheckTest lulus **5 test / 15 assertion** termasuk kasus tanpa model.
- Maskot Live Chat kini memiliki animasi ringan pada bubble dan header, dengan fallback tanpa animasi untuk pengguna yang mengaktifkan prefers-reduced-motion. CentralChatWidgetTest lulus **3 test / 44 assertion**; review aset visual final tetap terbuka.
- Pemeriksaan visual read-only melalui Computer mengonfirmasi Docker Desktop aktif, hanya project lokal `pesantren-platform` yang teridentifikasi, dan tidak ada target `pesantren-platform-stage` yang terlihat. `http://localhost/` memuat landing lokal dan `http://localhost/platform` mengarah ke login platform; tidak ada deploy atau perubahan production.
- Image `app` aktif menyediakan `/usr/bin/clamscan` dan `/usr/bin/ffprobe`; strict media check dengan driver eksplisit kembali menunjukkan **ClamAV ready** dan **ffprobe ready**. Container `app`, `postgres`, dan `redis` tetap `healthy`. Profile `scheduler` sempat dijalankan ulang, bertahan melewati satu siklus heartbeat/Chat SLA dengan `oom=false`, lalu dihentikan sengaja setelah pemeriksaan; delivery eksternal tetap fail-closed.
- Bukti lokal terbaru mencakup Chat pusat dengan consent/HMAC/PII redaction, handoff opaque + expiry + cleanup terjadwal, knowledge approved, inbox Customer Service, CMS Blog/media/embed, isolasi tenant, dashboard adapter, browser smoke publik, acceptance handoff dua-origin pusat → demo pada fixture tenant sementara, serta browser acceptance terautentikasi untuk dashboard/editor Blog Pusat, autosave mobile, transfer dan registrasi record media dua berkas pada viewport mobile, dan recovery upload transient.
- Smoke browser publik fresh lulus **14 route × 2 viewport = 28 pemeriksaan** pada `http://127.0.0.1`, termasuk `/platform` yang menampilkan login, `/chat` dalam mode AI disabled, katalog modul, fokus skip link, satu `<main tabindex="-1">`, dan tanpa console error.
- Gate yang masih terbuka: provider AI nyata pada Docker/staging/production, konfigurasi/refresh runtime scanner production, delivery WhatsApp/SMTP nyata, tenant pilot nyata, staging, production, dan approval aset maskot animasi. Keputusan scope `site_visits` sudah ditetapkan sebagai dua seri terpisah.
- CHAT-01 terbaru memisahkan runtime AI pusat, tenant yang memakai AI pusat, dan AI mandiri tenant. Registry provider mandiri memakai koneksi pusat dengan API key terenkripsi; sumber AI tenant dapat dipilih dari pengaturan dan perubahan sensitif tetap menunggu approval.
- Mode AI mandiri tidak fallback diam-diam ke AI pusat. Circuit-breaker provider mandiri sekarang terisolasi per tenant. `AiRuntimeSeparationTest` lulus **6 test / 33 assertion** dan `AiTenantSettingTest` lulus **12 test / 54 assertion**.
- Regresi `AiWizardPengaturanTest` diperbaiki pada level test: pengisian field dalam Filament Wizard memakai state path Livewire eksplisit agar tidak di-reset helper `fillForm()` saat refresh. Suite sekarang lulus **12 test / 61 assertion**, mencakup autosave draf, resume, approval, dan ringkasan kebijakan.
- Guard resource registry provider juga diuji: `PlatformAiProviderConfigTest` lulus **2 test / 7 assertion**; hanya platform superadmin yang dapat membuka/membuat konfigurasi, akun pusat biasa dan akun tenant ditolak server-side.
- Metadata `runtimeScope`/`recommendCentral` kini ikut dibawa pada hasil policy-blocked, prompt-disabled, selection-missing, dan provider-degraded agar status sumber AI tidak berubah menjadi pusat secara keliru.
- Pemeriksaan baru belum mengaktifkan provider eksternal atau secret. Gate provider kompatibel nyata, allowlist endpoint, browser acceptance pengaturan AI, worker, pilot, staging, dan production masih terbuka.
- REG-01 kini mencakup alamat lengkap, koordinat manual/GPS satu kali, validasi batas koordinat, transfer alamat/titik saat aktivasi, riwayat lokasi terpusat, update lokasi Admin Mitra, pin/Google Maps pada Detail Mitra, akun demo per pendaftar, submit endpoint publik `/daftar`, tautan masuk demo, status pengajuan, label pengajuan ulang, snapshot versi lama yang aman, perbandingan hanya untuk field pengajuan ulang yang berubah, isolasi tenant, serta idempotensi request. `PlatformInstitutionLeadTest` + `PlatformDemoApplicantTest` lulus **12 test / 95 assertion**; `TenantResourceTest` **5/23** dan `SetupPesantrenTest` **11/29** juga lulus. Catatan internal tim pusat tidak dikirim ke tenant. Provider email, provisioning/login tenant pilot, SOP penerimaan, dan pilot Asy-Syifaa tetap terbuka.
- Perbaikan DASH-01: `PlatformTenantTelemetryCollector` kini melakukan preflight `databaseExists()` sebelum `tenancy()->initialize()`, sehingga tenant yang baru terdaftar tetapi database fisiknya belum tersedia dilaporkan unavailable tanpa meninggalkan konteks tenancy setengah jadi. `PlatformMetricsTest` lulus **11/48** dan regresi `PlatformOperationsConsoleTest` lulus **20/139** di Compose dengan `DB_HOST=postgres`.
- Hardening yang sama diterapkan pada `PlatformOnlineAccountsCollector`; regresi tenant tanpa database menutup potensi cleanup tenancy parsial pada collector akun online. Suite `PlatformMetricsTest` kini lulus **11 test / 48 assertion**.
- `PlatformMaintenanceDeliveryService` juga melakukan preflight database tenant sebelum lookup kontak WhatsApp atau perangkat push; consent environment kini harus opt-in melalui flag WhatsApp/push yang default mati, sehingga kanal tanpa consent dicatat `not_configured` tanpa request/fallback. Command `platform:maintenance-prune` membersihkan outcome delivery lebih tua dari satu tahun dan dijadwalkan pukul 03.15. `PlatformMaintenanceDeliveryTest` lulus **8 test / 32 assertion** tanpa request eksternal dan tanpa konteks tenant tertinggal; `PlatformSchedulerTest` memverifikasi cadence pruning.
- Keputusan owner untuk `site_visits` sudah ditetapkan sebagai opsi C: dashboard dan halaman Server menampilkan **Kunjungan situs pusat** (`site_visits_central`) serta **Kunjungan seluruh situs tenant** (`site_visits_tenants`) sebagai dua seri terpisah; keduanya tidak dijumlahkan.
- Implementasi opsi C menambah migration pemindahan histori `site_visits` lama ke `site_visits_central`, marker website publik tenant, collector tenant publik terpisah, dan guard agar domain sistem/halaman aplikasi tenant tidak dihitung sebagai kunjungan website. `PlatformTrafficMetricsTest` lulus **2 test / 14 assertion** dan `PlatformMetricsTest` lulus **11 test / 48 assertion**. PostgreSQL sempat recovery fsync setelah restart Docker Desktop, lalu kembali healthy; tidak ada reset volume atau penghapusan data.
- Regresi `PlatformOperationsConsoleTest` setelah perubahan snapshot/grafik lulus **20 test / 139 assertion dalam 165,52 detik**; dashboard, shortcut Server/AI, agenda, antrean Chat, dan isolasi tenant tetap lulus.
- Harness `tools/browser_platform_dashboard_smoke.py` kini memeriksa label `Kunjungan situs pusat` dan `Kunjungan seluruh situs tenant` pada `/platform` serta `/platform/server`. Smoke browser tanpa kredensial lulus untuk login dan auth guard; acceptance authenticated untuk assertion label menunggu kredensial disposable.
- Kontrak render Livewire Server/AI kini memeriksa kedua label traffic; targeted `PlatformOperationsConsoleTest --filter=shortcut_server_dan_ai` lulus **1 test / 12 assertion** setelah PostgreSQL recovery selesai.
- Audit CHAT-01 mengonfirmasi UI operator `Knowledge Resmi` bukan lagi gap lokal: halaman menyediakan draf, pengajuan, persetujuan, penolakan dengan alasan, pencabutan, dan audit lifecycle baca-saja; permission `central_chat.knowledge` tetap terpisah dari `central_chat.operator`. `PlatformKnowledgeRbacTest` lulus **4 test / 8 assertion** dengan `TEST_DB_HOST=postgres`. Yang tersisa adalah review kebijakan operasional, provider/runtime, staging/production, dan approval aset maskot animasi; grafik statistik respons sudah tersedia secara lokal dalam dua bentuk sesuai keputusan owner.
- Statistik respons Chat kini menyediakan seri harian lengkap untuk satu bulan, grafik garis tren harian, grafik batang per Admin CS, tabel aksesibel, kondisi kosong, serta ekspor CSV/PDF/HTML. Keputusan owner memilih kedua grafik. `CentralChatResponseStatisticsTest` lulus **5 test / 35 assertion** dengan `DB_HOST=postgres`.
- Revalidasi runtime media lokal: konfigurasi default tetap `disabled` agar development tidak menunggu scanner, sedangkan strict check dengan env sementara `CENTRAL_MEDIA_SCANNER=clamav` dan `CENTRAL_MEDIA_METADATA_DRIVER=ffprobe` menunjukkan **ClamAV ready** dan **ffprobe ready**. `schedule:list` juga memuat metrics, Chat, maintenance delivery/prune, dan retention scheduler; production persistence/configuration tetap belum diverifikasi.
- Runbook pilot diperjelas untuk eksekusi dari service Compose: test memakai `DB_HOST=postgres`, dan strict media memakai driver sementara tanpa mengubah `.env` development. Ini mencegah false failure akibat `127.0.0.1` di dalam container.
- Eskalasi SLA Live Chat kini memiliki opt-in environment terpisah `CENTRAL_CHAT_WA_ENABLED=false` secara default. Webhook dan target yang terisi tanpa consent dicatat `not_configured` tanpa request; log notifikasi lebih tua dari satu tahun dibersihkan oleh command terjadwal. `CentralChatSlaEscalationTest` lulus **5 test / 24 assertion**.
- Regresi lintas runtime terbaru `CentralChatRuntimeCheckTest` + `PlatformSchedulerTest` + `PlatformOperationalCommandsTest` + `PlatformMaintenanceDeliveryTest` lulus **13 test / 56 assertion**. Semua jalur provider/maintenance tetap memakai fake/no-op dan tidak mengirim notifikasi eksternal.
- Harness `tools/browser_platform_dashboard_smoke.py` dengan `PLATFORM_BROWSER_RECOVERY_MEDIA_FILE` dan `PLATFORM_BROWSER_PARTIAL_FAILURE_MEDIA_FILES` lulus pada fixture editor disposable: recovery `503` pulih sampai `Upload complete`, sedangkan batch partial failure menunjukkan satu item `Upload complete` dan satu item dengan retry aktif, tanpa error browser tak terduga.
- `docker-compose.production.yml` kini menyiapkan volume `clamav_data` bersama untuk app/worker dan service `clamav-updater` berbasis `freshclam`; konfigurasi `.env`, persistence volume, dan strict check pada production tetap belum diverifikasi.
- Audit konsistensi PRD menyelaraskan `docs/product/PRD-DASHBOARD-PLATFORM.md` dengan putusan owner: role penulis/editor/publisher yang diatur Admin platform melalui permission Blog, batas media 20/50/100/1024 MB, durasi audio/video 60/120 menit, kuota 100 GB dan cleanup orphan 30 hari, provider embed YouTube/Google Maps, serta retensi Chat 30 hari dan audit satu tahun. Scope grafik `site_visits` kini ditetapkan sebagai dua seri eksplisit pusat/tenant.
- Validasi Compose production tanpa rahasia menemukan `.env` lokal belum memiliki `MINIO_ROOT_PASSWORD`, sehingga config fail-closed seperti yang diwajibkan. `docker compose -f docker-compose.production.yml config --quiet` lulus dengan `MINIO_ROOT_PASSWORD` dan `DB_PASSWORD` dummy yang hanya berlaku di proses pemeriksaan; warning kredensial WAHA/n8n tetap menunjukkan konfigurasi delivery production belum siap.
- Regresi fresh pada PostgreSQL disposable mengulang `CentralMediaLibraryTest` + `CentralBlogRbacTest`: **35 test / 133 assertion lulus dalam 109,51 detik**, termasuk notifikasi form partial failure, quota, scanning/duration guard, isolasi tenant, dan matriks permission Blog Pusat.
- Smoke publik fresh pada `tools/browser_mvp_smoke.py` lulus untuk **14 rute × 2 viewport = 28 pemeriksaan** (`1440×900` dan `390×844`) dengan HTTP 200, satu skip link, satu target `<main tabindex="-1">`, fokus keyboard yang benar, dan tanpa console error. Harness kini benar-benar mengulang seluruh rute pada desktop dan ponsel, serta menghitung form lead berdasarkan `input[name="organization"]` karena `/daftar` secara sah juga memuat form Chat AI.
- Strict runtime check fresh dari container `app` lulus dengan driver eksplisit: antivirus ClamAV `ready` dan extractor durasi `ffprobe` `ready`. Bukti ini hanya berlaku untuk runtime development lokal; database signature, volume, konfigurasi worker, dan strict check production tetap terbuka.
- Strict Chat runtime dengan `CENTRAL_CHAT_ENABLED=true` dan `CENTRAL_CHAT_AI_ENABLED=true` gagal secara fail-closed karena provider Ollama tidak terjangkau (`cURL error 6`, host `ollama` tidak ter-resolve); `docker compose config --services` development hanya memuat `app`, `postgres`, dan `redis`. Tidak ada provider AI pusat yang sehat; Ollama/model tidak dinyalakan atau diunduh dalam scope ini.
- Full suite fresh `PlatformOperationsConsoleTest` setelah cleanup database fisik diperbaiki lulus **20 test / 139 assertion dalam 288,53 detik**, termasuk guard lampiran lintas tenant, snapshot dashboard, agenda, antrean Chat, shortcut, fokus panel, dan state loading/empty/failure.
- Verifikasi ulang REG-01 setelah ruang disk dipulihkan dan Docker Desktop aktif menghasilkan **13 test / 63 assertion lulus**: `PlatformInstitutionLeadTest` **8/44** dan `ProvisioningRegressionTest` **5/19**. Patch fixture CSRF pada submit idempoten terbukti benar; lifecycle token, resend, email failure, benturan email, provisioning default/rollback, branding, roles/admin, dan idempotensi aktivasi lulus. PostgreSQL sempat membutuhkan sekitar tujuh menit untuk `chown` volume 8,5 GB sebelum kembali `healthy`; tidak ada reset volume atau penghapusan data.
- Audit cache menemukan cache Laravel hanya sekitar 3 MB (views) dan tidak menjelaskan disk penuh. Ruang drive `C:` kini sekitar **186 GB kosong**; Docker daemon aktif kembali dan container `app`, `postgres`, serta `redis` sehat.
- Regresi fresh pada PostgreSQL project setelah recovery lulus **35 test / 133 assertion dalam 365,72 detik** untuk `CentralMediaLibraryTest` + `CentralBlogRbacTest`, termasuk partial failure service/form, retry state, quota, scanning/duration guard, isolasi tenant, cover/gallery, embed-related media references, dan matriks permission Blog Pusat.
- Pemeriksaan yang tidak bergantung pada database tetap lulus: PHP lint untuk `PlatformInstitutionLeadTest.php` dan `PlatformOperationsConsoleTest.php`, serta `git diff --check` (hanya warning normal CRLF pada beberapa file).
- `docs/operations/RUNBOOK-PILOT-PESANTREN-PLATFORM.md` diperbarui: keputusan produk yang sudah ada dipisahkan dari gate runtime, dan preflight Compose production kini mewajibkan `.env` nyata tanpa placeholder serta menghentikan release bila secret wajib belum tersedia.
- Tidak ada commit, push, perubahan GitHub, perintah VPS, atau deploy yang dilakukan dalam rangkaian pekerjaan ini.

## 2026-12-07

- Membaca PRD Redesign, Blueprint Arsitektur, Local Testing, dan pola Laravel/Filament/CMS/tenant/PPDB yang relevan.
- Menambahkan dokumentasi sasaran dan batas Project MVP pada `docs/PRD-REDESIGN-PESANTREN-ONLINE.md`; kontribusi/donasi tetap terpisah dari tagihan dan belum diaktifkan.
- Menyelesaikan vertical slice CMS blog pusat: model, migrasi, resource Filament, halaman publik, filter status/tanggal, preview superadmin, sitemap, dan navigasi.
- Menyelesaikan CMS-03 snapshot/restore draft Website Builder, API CMS publik ber-allowlist, serta registri tema bawaan/AlbaKids.
- Memperketat batas domain publik tenant untuk landing, artikel, komentar, sitemap, widget, CMS API, donasi, dan PPDB; host pusat/unknown/tenant lain ditolak.
- Memisahkan POST `/daftar` pusat ke lead platform dan tenant ke alur registrasi tenant; menambahkan idempotensi, konfirmasi kontak, dan batas host GET `/daftar`.
- Menambahkan guard domain pada PPDB Inertia dan headless API sebelum payload/insert/notify.
- Menambahkan katalog modul, pengguna utama, setup/data awal, serta guard dependensi dan otorisasi aktivasi MOD-01/MOD-02.
- Menambahkan operasi pengumuman platform: preview, publish, withdraw, status terkelola server, target/audience yang jelas, dan notifikasi.
- Memperbaiki inbox platform: pesan mendesak selalu tampil di inbox, tidak dapat diarsipkan, dan tetap terscope ke tenant.
- Menambahkan SUP-01 lampiran tiket privat: metadata, disk privat, akses download terscope tenant/platform, MIME/ukuran, dan `nosniff`.
- Menambahkan SUP-02 kategori kasus pada SupportDesk dengan validasi server dan pembaruan status/priority/category yang tersimpan.
- Menambahkan SUP-02 assignment penanggung jawab: tiket dapat ditugaskan hanya kepada superadmin platform, divalidasi server-side, ditampilkan pada daftar/detail, dan tidak mengubah kepemilikan tenant.
- Menambahkan regresi negatif SUP-02 yang menolak superadmin tenant sebagai penanggung jawab platform dan memastikan `tenant_id` tiket tidak berubah.
- Menambahkan CMS-04 reset template: aksi terkonfirmasi mengembalikan draf Website Builder ke tujuh section awal, mempertahankan tema tenant, dan tidak menyentuh versi publik/riwayat.
- Menambahkan TEN-01 pada create/edit tenant: konfirmasi sebelum mutasi dan audit `tenant.created`/`tenant.updated` dengan snapshot terbatas identitas, kontak, status, dan domain tanpa kredensial atau token verifikasi.
- Menyelaraskan TEN-02 ke key `contact_address` yang dipakai data tenant, dengan fallback legacy `address` pada create/edit dan pemisahan tetap dari alamat publik CMS.
- Menambahkan TEN-03 rotasi challenge domain, audit pemeriksaan/kanonisitas tanpa token, serta audit transisi suspend/activate tenant.
- Menyelaraskan fixture akses `TenantResourceTest` dengan batas superadmin platform (`tenant_id = null`) dan mempertahankan regresi staf tenant.
- Membatasi `WebsiteIdentity` legacy ke tenant `website_mode=custom` agar tenant builder tidak melewati jalur draf/preview/publikasi `WebsiteBuilder`.
- Menambahkan skip link keyboard dan target fokus pada landing utama untuk WEB-04, dengan regresi kontrak statis.
- Menambahkan TEN-04 penanggung jawab onboarding: wizard hanya menawarkan staf tenant, persist memvalidasi ulang scope/role, setting disimpan tenant-scoped, dan Pusat Setup menampilkan nama pemilik tindak lanjut.
- Menambahkan enforcement TEN-03 pada login staf, launcher domain sistem, dan panel tenant: domain custom belum terverifikasi atau tenant nonaktif ditolak sebelum auth/panel.
- Menambahkan hardening CMS-03/WEB-04 pada landing tenant tema standar dan AlbaKids: skip link, target main fokus, dan label navigasi utama.
- Menambahkan enforcement CMS-02 pada preview draf: signed URL tetap wajib, ditambah sesi, tenant ownership, staf tenant, dan `manage_tenant_settings`.

## 2026-12-12 — Acceptance browser dashboard dan editorial terautentikasi — DASH-01/BLOG-01–04

- `tools/browser_platform_dashboard_smoke.py` kini mendukung `PLATFORM_BROWSER_PATHS` dan mode opt-in `PLATFORM_BROWSER_EDITOR`; default smoke superadmin tetap dipertahankan.
- Dengan akun editor pusat disposable pada database test, browser acceptance lulus: login `/platform`, dashboard `/platform`, daftar Blog Pusat `/platform/central-articles`, editor `/platform/central-articles/create`, dan Pustaka Media `/platform/central-media-files`.
- Tidak ada page error atau console error. Bukti ini menutup gate halaman dashboard/editor terautentikasi lokal, tetapi belum membuktikan partial failure multi-file, runtime provider/scanner/ffprobe, staging, atau production.
- Cold render server PHP lokal cukup lambat (dashboard sekitar 100 detik dan daftar Blog sekitar 34 detik pada sesi pertama); acceptance menunggu DOM siap dengan batas 120 detik, bukan menutupi error runtime.

## 2026-12-12 — Acceptance interaksi editor dan perbaikan brandLogo — BLOG-01/02

- `tools/browser_platform_dashboard_smoke.py` kini memiliki mode `PLATFORM_BROWSER_EDITOR_INTERACTIONS=1` untuk mengubah ringkasan artikel fixture dan menunggu status autosave Alpine. Acceptance lulus pada fixture artikel disposable tanpa console/page error.
- Acceptance menemukan bahwa `resources/views/filament/brand.blade.php` merender katalog asset/maskot penuh di slot `brandLogo`. Katalog tersebut menutupi editor dan membuat tombol `Create` tidak bisa diklik normal; view dikembalikan menjadi partial logo ringkas.
- Setelah perbaikan, acceptance halaman dashboard/editor/media + autosave lulus. Fixture dua artikel, akun editor, dan media terkait dibersihkan dari database development setelah uji.
- Acceptance tambahan dengan `PLATFORM_BROWSER_MEDIA_FILE` lulus sampai status FilePond `Upload complete`, menekan tombol `Create` yang tepat, lalu menemukan nama file di Pustaka Media. Ini membuktikan transfer dan registrasi satu berkas pada browser tanpa console/page/HTTP error. Preview langsung dari disk private dimatikan pada form agar tidak memanggil URL `/storage` yang 403; preview terautentikasi tetap tersedia pada Pustaka Media. Partial failure multi-file dan provider scanner production tetap belum menjadi bukti selesai; acceptance retry, state gagal permanen, dan recovery koneksi sudah dicatat pada entri berikutnya.

## 2026-12-12 — Registrasi media browser dan migration lokal — BLOG-03/04

- Tiga migration yang tertinggal di database development diterapkan: `central_media_upload_attempts`, `duration_seconds`, dan `central_media_settings`, bersama migration pending lain sampai handoff Chat terbaru. Sebelumnya, verifikasi submit media belum valid karena tabel ledger attempt belum ada.
- Acceptance browser diperbaiki agar memilih tombol `Create` exact, bukan `Create & create another`. Setelah upload FilePond selesai, record `central_media_files` berhasil dibuat dengan status `ready` dan ledger attempt berstatus `registered`; Pustaka Media menampilkan nama file.
- Perubahan UI `app/Filament/Resources/CentralMediaFiles/CentralMediaFileResource.php` memakai `previewable(false)` untuk upload disk private. Ini mencegah preview FilePond memanggil `/storage/...` yang 403, tanpa membuka media draf ke publik; preview tetap memakai `CentralBlogMediaController` dengan guard autentikasi.
- Fixture browser editor, tiga media uji, attempt retry, dan file lokal dibersihkan setelah acceptance. Tidak ada commit, push, deploy, atau perubahan produksi.
- Regresi PHPUnit `CentralMediaLibraryTest` + `CentralBlogRbacTest` sempat dijalankan dengan `TEST_DB_HOST=postgres`: 10 test lulus (47 assertion), lalu 22 test berhenti ketika PostgreSQL lokal masuk recovery/fail-safe fsync. Percobaan awal tanpa override host berhenti dengan `Connection refused`; ini adalah masalah runtime test database, bukan assertion perubahan media. Container PostgreSQL masih `unhealthy` dan tidak boleh dianggap sebagai bukti regresi source sampai pulih.
- Smoke test editorial kini menerima `PLATFORM_BROWSER_VIEWPORT=390x844` untuk acceptance mobile dan `PLATFORM_BROWSER_MEDIA_FILES` berbasis `os.pathsep` untuk beberapa file sekaligus. Mode mobile dua-file sudah dijalankan setelah PostgreSQL pulih; gate partial failure tetap terbuka.
- PostgreSQL kemudian pulih dan acceptance aktual dijalankan pada viewport `390x844`: halaman platform/editor/media terbuka, FilePond menyelesaikan transfer dua file, tombol `Create` mendaftarkan dua record, Pustaka Media menampilkan kedua nama file, tanpa page/console/HTTP error. Ini menutup bukti browser mobile untuk upload dan registrasi multi-file dasar, bukan partial failure.
- Acceptance retry operator juga lulus pada fixture lokal: halaman `Upload Media Gagal` menampilkan attempt `failed`, aksi `Coba lagi` meminta konfirmasi, attempt berhasil didaftarkan lalu hilang dari antrean, dan media hasil retry muncul di Pustaka Media tanpa page/console/HTTP error. Partial failure UI masih terbuka.
- Regresi `CentralMediaLibraryTest` + `CentralBlogRbacTest` pada PostgreSQL disposable lulus **35 test / 133 assertion**, mencakup runtime check, multi-path registration, partial failure service, notifikasi form partial failure dan tautan langsung ke antrean upload gagal, status `rejected`/`exhausted`, retry token, quota/cleanup, scanner/duration, host/tenant isolation, soft-delete, cover/reference, gallery metadata, dan RBAC Blog Pusat. Database PostgreSQL project tetap tidak disentuh setelah panic fsync.

## 2026-12-12 — Acceptance editor mobile dan autosave — BLOG-01/02

- Dengan fixture artikel draf dan akun editor pusat disposable, `tools/browser_platform_dashboard_smoke.py` dijalankan pada viewport `390x844` dengan `PLATFORM_BROWSER_EDITOR_INTERACTIONS=1` dan `PLATFORM_BROWSER_ARTICLE_ID`.
- Autosave ringkasan artikel berhasil menampilkan status `Draf tersimpan pukul …`; halaman dashboard, daftar Blog Pusat, editor, dan Pustaka Media tidak menghasilkan page error maupun console error.
- Fixture akun dan artikel dibersihkan setelah uji. Bukti ini menutup acceptance mobile editor/autosave lokal; partial failure UI, provider eksternal, staging, dan production tetap terbuka.

## 2026-12-12 — Status gagal permanen upload media — BLOG-03/04

- State registrasi media kini membedakan `failed` (masih dapat dicoba lagi), `rejected` (gagal permanen dan harus unggah ulang), `exhausted` (batas retry tercapai), `expired`, dan `registered`.
- Halaman `Upload media gagal` menampilkan status gagal permanen/batas retry dan tidak menampilkan tombol `Coba lagi` untuk state tersebut. Retry juga menolak loop untuk token yang sudah ditolak atau exhausted.
- PHP lint dan pemeriksaan statis skrip browser lulus. Regresi runtime sudah lulus pada PostgreSQL disposable; acceptance browser status gagal permanen juga lulus pada mobile `390x844` tanpa page/console error. Partial failure UI masih tertunda.

## 2026-12-12 — Acceptance state gagal permanen browser — BLOG-03/04

- Fixture attempt `rejected` dibuka pada halaman `Upload Media Gagal` melalui akun editor pusat disposable dan viewport `390x844`.
- Status `Gagal permanen, unggah ulang` terlihat dan tombol `Coba lagi` tidak tersedia; dashboard/editor/media tetap tanpa page/console error.
- Fixture akun dan attempt dibersihkan setelah uji. Partial failure pada form masih menjadi gate browser.

## 2026-12-12 — Acceptance pemulihan upload transient — BLOG-03/04

- Dengan akun editor pusat dan file fixture disposable, smoke browser membuka dashboard/editor/media pada desktop dan memasang route simulasi `503` satu kali pada endpoint upload Livewire dinamis.
- FilePond menampilkan aksi retry setelah kegagalan koneksi, lalu upload berhasil dipulihkan setelah retry sampai status `Upload complete`. Warning `503` yang disengaja difilter hanya pada mode recovery; page error, console error, dan HTTP failure lain tetap diperiksa.
- Ditemukan dan diperbaiki bug nyata pada `resources/views/filament/widgets/platform-overview.blade.php`: ekspresi kontak WhatsApp/email membaca `visitDetail.contact` tanpa guard saat detail kosong. Fixture user dan file dibersihkan setelah acceptance.
- Bukti ini menutup pemulihan koneksi browser lokal. Partial failure multi-file tetap terbuka karena belum ada acceptance yang memaksa satu item batch gagal sementara item lain berhasil.

## 2026-12-12 — Batas acceptance partial failure browser — BLOG-03/04

- Upaya acceptance browser untuk partial registration menunjukkan FilePond/Livewire memvalidasi temporary upload sebelum form `Create`; path invalid dan file oversized berhenti di sisi upload sehingga tidak mencapai `CentralMediaLibrary::registerStoredPaths()`.
- Probe snapshot Livewire pada dua upload normal juga menunjukkan form mengirim objek `livewire-file` temporary dan baru memetakan path saat submit; mengubah atau menghapus token sebelum submit hanya menguji validasi/hydration Livewire, bukan boundary registrasi service. Probe tersebut tidak dijadikan acceptance dan tidak mengubah harness produksi.
- Partial failure service-side tetap memiliki bukti pada suite PostgreSQL disposable **35 test / 133 assertion**, termasuk satu path berhasil dan satu path gagal serta regresi notifikasi form dan tautan antrean upload gagal. Browser partial failure belum diklaim lulus karena perlu fixture/injection yang sah pada boundary registrasi, bukan manipulasi state Livewire yang dapat menghasilkan HTTP 500.
- Eksperimen harness, fixture user, attempt, media, dan file sementara dibersihkan. Mode browser yang tervalidasi sebelumnya—transfer multi-file normal, retry operator, state gagal permanen, autosave, dan recovery transient—tetap dipertahankan.

## 2026-12-12 — Probe ClamAV lokal diperbaiki — BLOG-03/04

- `platform:media-runtime-check --strict` sebelumnya memberi false negative: probe memakai file kosong, sedangkan `clamscan` mengembalikan exit code gagal untuk file kosong, dan timeout probe 10 detik lebih pendek daripada waktu pemuatan database signature.
- Probe kini memakai payload teks bersih deterministik dan timeout scan mengikuti `central_media.scanner.timeout_seconds`. Setelah `freshclam --stdout` dijalankan di container development, strict check dengan `CENTRAL_MEDIA_SCANNER=clamav` dan `CENTRAL_MEDIA_METADATA_DRIVER=ffprobe` lulus: Antivirus `ready`, Extractor durasi `ready`.
- Bukti ini berlaku untuk container development yang sedang berjalan. Refresh database, persistensi database signature, konfigurasi driver, worker, dan strict check pada staging/production tetap menjadi gate release.

## 2026-12-12 — Rebuild runtime media dan profile worker lokal — BLOG-03/04 / MSG-01

- `docker compose build --progress plain app` selesai dan container `app` direcreate dalam project `pesantren-platform`; PostgreSQL, Redis, dan app kembali sehat setelah recovery fsync selesai. Volume tidak dihapus atau di-reset.
- Image baru memuat `/usr/bin/clamscan` (ClamAV 1.4.6) dan `/usr/bin/ffprobe` (FFmpeg 5.1.9). `platform:media-runtime-check --strict` dengan driver eksplisit memberi `ffprobe=ready`, sedangkan ClamAV `unavailable` karena database definisi virus belum tersedia. Default local tetap `disabled` dan tidak mengaktifkan scanning tanpa konfigurasi.
- Profile worker lokal (`scheduler`, `worker`, `worker-broadcast`, `worker-ai`) berhasil start tanpa backlog queue yang terdeteksi; log scheduler menampilkan `Running scheduled tasks`. Semua service kemudian dihentikan setelah smoke agar tidak memproses delivery/notifikasi tanpa environment acceptance.
- `docker compose config --quiet` lulus. Bukti ini menutup rebuild/image dan wiring worker lokal, bukan kesiapan database ClamAV, provider AI, delivery eksternal, staging, atau production.

## Pemeriksaan awal — 2026-12-07

- PHP lint untuk file PHP yang disentuh pada sprint berjalan: lulus.
- Pemeriksaan statis untuk domain, modul, pengumuman, inbox, lampiran, kategori, dan assignment: lulus.
- `git diff --check`: tidak menemukan whitespace error pada perubahan sprint; worktree tetap berisi perubahan pengguna yang sudah ada.
- Tidak menjalankan Docker, build penuh, test suite penuh, commit, push, atau deploy. Sebagian test database runtime dijalankan terarah melalui runner PostgreSQL lokal dan dibersihkan setelahnya.

## Batas yang masih terbuka

- Migrasi assignment/lampiran belum dijalankan pada database runtime.
- Test integrasi penuh, upload/download runtime, scanning antivirus, dan verifikasi browser belum dijalankan.
- Runtime onboarding Livewire/database dan verifikasi browser untuk penanggung jawab setup belum dijalankan.
- Runtime boundary login/panel TEN-03 lulus 3 test/9 assertion untuk domain custom belum terverifikasi, tenant nonaktif, dan domain aktif-terverifikasi; DNS nyata, Filament UI, dan verifikasi browser masih terbuka.
- Browser, screen reader, reflow mobile, dan pointer-target audit pada landing tenant belum dijalankan.
- Runtime auth/tenant, expiry signed URL, dan browser untuk preview draf belum dijalankan.
- Runtime Website Builder/database dan browser untuk tautan lokasi publik CMS-01 belum dijalankan.
- Runtime Website Builder/database dan browser untuk validasi URL CTA CMS-03 belum dijalankan.
- Rotasi penanggung jawab, SLA/escalation, audit event assignment, serta verifikasi produksi belum termasuk irisan MVP yang dikerjakan.

## Langkah berikutnya

- Lanjutkan irisan MVP berikutnya setelah pemeriksaan lokal; lakukan verifikasi runtime hanya jika diminta.
- Sebelum rilis, jalankan pemeriksaan lokal sesuai `docs/LOCAL-TESTING.md`, lalu verifikasi compose/health production sesuai AGENTS.md.

## Sprint terbaru

- CMS-01: `maps_url` kini diteruskan secara aman ke landing tenant dan ditampilkan sebagai tautan lokasi eksternal.
- Kontrak statis/lint untuk slice ini menjadi bukti lokal; tidak ada commit, push, deploy, Docker, atau test suite penuh.
- CMS-03 juga menormalisasi target CTA editor-controlled sebelum render publik dan menolak scheme berbahaya.
- MOD-02 kini menampilkan dampak aktivasi, status dependency, dan sisa setup sebelum pemasangan modul tenant.
- CMS-02 kini menampilkan ringkasan perubahan section/tema/kontak/SEO sebelum publikasi draf.
- MOD-01 kini menampilkan modul terkunci sebagai “Belum didukung” secara read-only dan modul yang dapat diaktifkan sebagai “Tersedia untuk dipasang”.
- CMS-01 kini menyediakan tautan resmi tenant kosong-by-default, memvalidasi HTTP(S) di service, dan merendernya pada tema standar serta AlbaKids.
- WEB-04 kini mencakup skip link dan target fokus pada halaman `/daftar` pusat, bukan hanya landing utama.
- Pemeriksaan ringan terakhir melintasi 101 berkas PHP yang berubah; seluruhnya lulus `php -l`, dan `git diff --check` hanya mengeluarkan peringatan CRLF yang sudah ada pada tiga aset landing.
- WEB-01: homepage pusat kini menampilkan empat modul bernama beserta fungsi singkat dan CTA ke katalog ruang kerja lengkap; kontrak statis diperluas.
- WEB-04: tujuh permukaan pusat kini memakai `skip-link` global dan target `main#main` yang dapat difokuskan, termasuk layout legal; regresi statis diperluas.
- WEB-04: tautan navigasi header/footer pusat non-ikon kini memiliki `min-height: 24px`; kontrak CSS target diperluas.
- CMS-03/WEB-04: tautan menu desktop/footer tema bawaan serta kontak/footer Alba Kids kini memiliki target minimum 24 CSS px; kontrak aksesibilitas tenant diperluas.
- Verifikasi PHPUnit contract suite lulus setelah cache dibersihkan: 12 test dan 115 assertion dari 10 file `*ContractTest.php`; bootstrap kernel membutuhkan sekitar 40 detik, sedangkan database runtime, browser, dan screen reader tetap belum dilakukan.
- Runner PostgreSQL lokal dipulihkan: helper PDO yang hilang ditambahkan, koneksi root diselaraskan ke `pgsql`, database uji disposable di-reset per sesi, dan cleanup database/role dibuat aman. Probe PDO berhasil.
- Runtime WEB-02 menemukan collision dua route `POST /daftar` dan parse error Blade pada halaman register; dispatcher route disatukan, form AlbaKids diarahkan ke dispatcher, dan conditional Blade dirapikan. `PublicPlatformLeadTest` kini lulus 4 test/18 assertion.
- Fixture CMS tenant kemudian diselaraskan dengan database-per-tenant: database fisik diprovision melalui event tenant, baris tenant ditanam di database tenant, dan resolver subdomain diberi domain logis serta host publik. Slice CTA PPDB CMS lulus 1 test/11 assertion; seluruh suite CMS, browser, staging, dan produksi belum dijalankan.
- Verifikasi diperluas: seluruh `CmsLandingPageTest` lulus 13 test/99 assertion, lalu seluruh `PpdbPublicFormTest` lulus 4 test/28 assertion pada runner PostgreSQL database-per-tenant. Runner dihentikan bersih; browser, staging, produksi, dan Site Kanban tetap belum menjadi bukti rilis.
- Smoke browser lokal kemudian lulus untuk `/` dan `/daftar`: HTTP 200, skip link keyboard memindahkan fokus ke `#konten`, modul homepage dan form lead terdeteksi, serta console error kosong. Server PHP development sempat menyisipkan notice `php://stdout` yang dicatat sebagai artefak runner; server dan PostgreSQL sudah dihentikan.
- Pemeriksaan compose produksi bersifat read-only tetapi belum bisa dijalankan karena executable `docker` tidak tersedia; tidak ada Docker/container/deploy yang dijalankan.
- Guard domain PPDB runtime juga lulus 4 test/4 assertion untuk form dan API pada domain custom belum terverifikasi serta domain sistem; PostgreSQL dihentikan bersih setelah suite.
- Browser smoke diperluas ke 15 route publik pusat dan seluruhnya lulus HTTP 200, skip-link focus keyboard, `main` focusable, tanpa console error; homepage, blog kosong, dan form central juga terverifikasi. Server/DB lokal dihentikan bersih.
- Runner PostgreSQL diperkuat terhadap race cleanup: database disposable invalid dipaksa dihapus dan ditunggu sampai benar-benar hilang sebelum recreate/role cleanup. Satu test resmi lulus 1/5 assertion; database tidak tersisa dan PostgreSQL dihentikan.
- Runtime TEN-03 diverifikasi dengan `TenantLoginDomainRuntimeTest`: 3 test/9 assertion lulus, mencakup login controller dan middleware panel pada domain website/sistem belum terverifikasi, tenant nonaktif, serta domain aktif-terverifikasi.
- Runtime CMS-02 diverifikasi dengan `CmsWebsiteBuilderRuntimeTest`: 1 test/15 assertion lulus untuk draf, signed preview, isolasi tenant, publish, history, restore, dan publish ulang. Restore snapshot kini menormalisasi tujuh section template agar dapat diterbitkan kembali.
- Jalur coba lokal diperbaiki: `start-local.ps1` kini membuat `pesantren_test_asrama_solo` bila database disposable belum ada, lalu migrasi dan menjalankan server pada port pilihan. Server lokal `127.0.0.1:8088` aktif; tiga endpoint dasar dan smoke Playwright 15 route lulus tanpa console error.
- Audit read-only GitHub mengonfirmasi `brontolano/pesantren-platform` pada `main` dengan HEAD remote `49b694966f6b9bd002913f050a5146e6dbff2067`; perubahan MVP tetap lokal/uncommitted. Kanban Site masih version 0 tanpa source binding, sehingga gate versi tersimpan belum dapat ditutup tanpa keputusan eksternal.

## 2026-12-10 — Implementasi terarah

- **DASH-01:** status Mitra lengkap, jadwal kunjungan, snapshot ringkasan, 8 pintasan, tabel mitra, gangguan kritis, ringkasan Server/AI, dan link Pendaftaran/Pendampingan ditambahkan.
- **REG-01:** resource Pendaftaran pusat dibuat. Status Baru/Diproses/Diterima/Ditolak, alasan penolakan, petugas pemroses, waktu pemeriksaan/penerimaan/penolakan, serta audit lifecycle tersedia.
- **BLOG-01/02:** kolom revisi draf terpisah dari versi publik, pratinjau draf, penanda “Ada perubahan draf”, aksi terbitkan perubahan, RichEditor, dan upload sampul 10 MB ditambahkan. Slug publik lama dipertahankan saat draft masih dibahas.
- **OPS-01-UJI:** entitas insiden pusat, deduplikasi pemeriksaan berulang, satu tiket per insiden, status recovering/recovered, pembukaan ulang insiden lama, Log Gangguan read-only, dan ringkasan insiden dashboard ditambahkan.
- **VIS-01:** lifecycle kunjungan, kapasitas satu kunjungan per hari, jadwal lama tetap terisi saat koordinasi ulang, konfirmasi pengganti, pembatalan, laporan, dan tiket tindak lanjut tersedia. Resource Filament Pendampingan hanya untuk superadmin platform.
- Fixture role/pivot untuk preview Blog Pusat sudah diperkuat sehingga akun pusat biasa ditolak dan superadmin diterima.
- Docker Desktop digunakan sebagai lingkungan PostgreSQL uji. Migrasi uji `2026_12_10_000000` sampai `000005` berhasil dijalankan pada database disposable.
- Bukti lintas terkini: DASH-01/REG-01/BLOG-02 lulus 22 test/109 assertion; lintas VIS-01/OPS-01/DASH-01 lulus 15 test/96 assertion.
- Migrasi belum diterapkan ke database pusat produksi atau staging; tidak ada commit, push, atau deployment dilakukan.
- Branch/worktree tetap pada `main` dengan perubahan lokal uncommitted. Perubahan lama milik user dipertahankan.

## Konteks selanjutnya

- Prioritas berikutnya adalah `MSG-01` untuk jadwal pemeliharaan dan broadcast, lalu `CHAT-01` untuk Live Chat AI dan serah terima petugas.
- `BLOG-03/04` kini memiliki pustaka media pusat, galeri dasar, lampiran, embed allowlist, privatitas media baru, dan referensi pemakaian; retry upload, cover legacy, serta penyempurnaan editor masih terbuka.
- Server, CPU/RAM, bandwidth, storage per tenant, dan AI perlu adapter sumber terukur; dashboard saat ini memakai “Belum ada data” bila sumber belum tersedia.
- Verifikasi browser, auth panel, isolasi dua tenant, staging, dan production masih perlu dijalankan setelah migration diterapkan pada environment yang sesuai.
- Blocker eksternal tetap: compose production, staging/Hostinger, DNS/TLS nyata, Live Chat lintas host, dan source/commit untuk Kanban Site.

## Status

MVP aktif dikerjakan pada branch/worktree `main`. Belum ada commit, push, atau deploy.

## 2026-12-10 — Audit PRD Dashboard dan kesiapan implementasi

- Membaca `docs/product/PRD-DASHBOARD-PLATFORM.md` secara penuh dan mencocokkannya dengan `PRD-REDESIGN-PESANTREN-ONLINE.md`, `PROJECT-MVP-PESANTREN-ONLINE.md`, `PLAN-CMS-PESANTREN-ONLINE.md`, `plan.md`, `findings.md`, `task_plan.md`, serta kode lokal.
- **DASH-01** sudah tersedia sebagai vertical slice lokal: `/platform`, 8 pintasan visual, ringkasan Pendaftaran/Pendampingan, tabel kondisi mitra, gangguan aktif, agenda kunjungan, ringkasan server/AI, dan Log Gangguan. Namun beberapa pintasan masih menuju halaman sementara dan adapter CPU/RAM/storage/online account/bandwidth/token/health provider belum memiliki sumber ukur nyata.
- **REG-01**, **OPS-01-UJI**, dan **VIS-01** sudah memiliki resource/service/model/migrasi serta bukti test terarah lokal. Alur penerimaan sampai aktivasi tenant dan pengiriman notifikasi eksternal belum dibuktikan end-to-end.
- **BLOG-01/02** sudah memiliki daftar artikel, draf terpisah dari versi publik, pratinjau berizin, RichEditor, publikasi perubahan, dan batas host pusat. **BLOG-03/04** sudah memiliki media inline, pustaka pusat, galeri dasar, PDF/audio/video, embed allowlist, cover baru privat, referensi pemakaian, serta jadwal/tarik publikasi; retry upload, cover legacy, konflik editor, dan role editorial masih terbuka.
- **CHAT-01** sudah memiliki fondasi backend guest chat pusat dan widget publik yang default OFF: session token hanya disimpan sebagai HMAC, isi guest diredaksi PII sebelum disimpan, handoff ke antrean, timeout satu jam, relinking setelah login, dan tiga route host pusat. Knowledge scope publik, AI provider aktif, inbox operator, unread/agent reply, retensi, dan browser flow masih terbuka.
- Katalog modul sudah memiliki registry dan status siklus hidup untuk modul yang terdaftar; landing marketing juga menampilkan katalog yang lebih luas. “Seluruh modul” belum berarti seluruh modul telah memiliki alur pusat/tenant dan penerimaan end-to-end.
- Preflight Loop Engineering menemukan `loop-constraints.md`, `STATE.md`, `.codex/skills/loop-constraints/SKILL.md`, dan `.codex/skills/loop-triage/SKILL.md` tidak tersedia pada repository; tidak ada bukti marker `loop-pause-all` pada lokasi yang diperiksa. Graphify terpasang tetapi `graphify-out/graph.json` belum tersedia, sehingga audit memakai sumber kode langsung tanpa rebuild graph.
- Tidak ada kode, database, Docker, staging, production, commit, push, atau deploy yang dijalankan pada audit ini. Worktree tetap berisi perubahan lokal pengguna.

### Keputusan yang diminta sebelum development berikutnya

- Tetapkan penulis/penerbit Blog Pusat dan apakah izin editor/publisher dipisah pada tahap pertama.
- Tetapkan batas media Blog Pusat: tipe dan ukuran file, kuota, disk, antivirus, retensi, aturan hapus, serta apakah audio/video/PDF wajib masuk irisan pertama.
- Setujui daftar provider embed awal (usulan PRD: YouTube dan Google Maps) serta perilaku fallback ketika provider tidak tersedia.
- Tetapkan sumber pengetahuan publik AI, retensi chat tamu, jam layanan Customer Service, pemilik antrean, dan apakah kanal pertama hanya web atau juga WhatsApp.
- Tetapkan sumber/interval metrik dashboard dan apakah 8 pintasan harus sudah memiliki halaman khusus sebelum dashboard dianggap selesai.
- Tetapkan tenant pilot, pemilik proses, serta apakah katalog “seluruh modul” berarti registry/read-only atau implementasi operasional setiap modul.

## 2026-12-10 — Perbaikan deterministik DASH-01

- Memperbaiki shortcut **Log Gangguan** pada `PlatformOverview`: sebelumnya menuju `SupportDesk`, sekarang menuju halaman `LogGangguan` yang memang menampilkan insiden aktif dan riwayat pulih.
- Menambahkan regresi `test_shortcut_log_gangguan_mengarah_ke_halaman_log_gangguan`.
- Pemeriksaan: `php -l` untuk widget dan test lulus; test terarah lulus **1 test / 2 assertion**; `git diff --check` tidak menemukan whitespace error selain warning CRLF yang sudah ada pada view dashboard.
- DASH-01 tetap berstatus partial karena shortcut Server/AI dan adapter telemetri belum selesai.

## 2026-12-10 — Ringkasan dashboard menjadi tautan terfilter

- Kartu ringkasan **Pendaftaran** dan **Pendampingan** kini menjadi tautan ke resource Filament dengan `tableFilters.status` yang sesuai: tujuh status (`new`, `processing`, `accepted`, `rejected`, `waiting_contact`, `coordinating`, `scheduled`).
- Menambahkan styling hover/focus-visible agar kartu tetap terbaca sebagai kontrol keyboard dan tidak memakai underline tautan default.
- Pemeriksaan: PHP lint lulus; test terarah lulus **2 test / 4 assertion** untuk shortcut Log Gangguan dan URL ringkasan terfilter.
- `docs/development/DASH-01-IMPLEMENTATION-PLAN.md` diselaraskan menjadi status implementasi lokal parsial dan mencatat gerbang sumber metrik Server/AI.

## 2026-12-10 — Rencana vertical slice per modul

- Menambahkan `docs/development/PRD-DASHBOARD-MODULE-PLAN.md` sebagai rencana implementasi per modul yang memetakan requirement ID, halaman/resource, model/service, permission, batas media/tenant, acceptance test, serta gerbang runtime.
- Urutan kerja yang disepakati untuk review: `DASH-01`, `REG-01`, `MSG-01`, `BLOG-01/02`, `BLOG-03/04`, `CHAT-01`, lalu `ISO-01` dan pilot tenant.
- Rencana menegaskan bahwa Blog Pusat membutuhkan media pusat terpisah dari `MediaFile` tenant, sedangkan Live Chat AI pusat membutuhkan guest session, scope knowledge publik, antrean Customer Service, dan relinking akun.
- Development lokal sudah dimulai pada irisan DASH-01: shortcut Log Gangguan dan tujuh kartu ringkasan status telah diperbaiki serta diuji. Keputusan owner untuk media, embed, AI/CS, metrik, pilot, dan definisi “seluruh modul” masih menjadi gerbang fase berikutnya.

## 2026-12-10 — Fondasi CMS Blog Pusat BLOG-03/04

- Menambahkan konfigurasi dan disk `central_media`, tabel `central_media_files` serta `central_article_media`, model pusat, dan `CentralMediaLibrary`. Media Blog Pusat tidak memakai `MediaFile` tenant.
- RichEditor Blog Pusat sekarang memakai provider attachment pusat: upload disimpan privat, memiliki key terkontrol, URL dilayani controller host pusat, dan referensi draf/terbit dicatat.
- Menambahkan resource **Pustaka media pusat** di `/platform`, aturan hapus menolak media yang masih direferensikan, serta blok media untuk gambar, audio, video, dan PDF/lampiran.
- Menambahkan blok embed aman yang memakai pola `VideoEmbed` yang sudah ada (YouTube/Vimeo); iframe/HTML mentah tidak diterima oleh renderer pusat.
- Menambahkan status artikel `scheduled`, pembatalan jadwal, tarik publikasi, dan perlindungan media agar media artikel yang ditarik kembali menjadi privat.
- Pemeriksaan awal: `CentralMediaLibraryTest` + `CentralArticleContentRendererTest` lulus 11 test/30 assertion; setelah private cover ditambahkan, `CentralMediaLibraryTest` + `CentralBlogPublicTest` lulus **14 test/51 assertion**. PHP lint file baru/perubahan lulus.
- BLOG-03/04 belum selesai penuh: galeri sudah tersedia sebagai blok multi-gambar dasar, cover baru sudah privat, overwrite stale sudah ditolak, dan dimensi gambar tercatat; alt/caption per gambar, cover legacy, autosave/retry upload, durasi media, role editor/publisher, dan provider Google Maps masih terbuka.

## 2026-12-10 — Fondasi Live Chat AI CHAT-01

- Menambahkan tabel dan model pusat `central_chat_conversations` serta `central_chat_messages`; data chat tidak masuk konteks tenant.
- Menambahkan `CentralChatService` dan tiga route host pusat: `public.chat.central.session`, `public.chat.central.message`, dan `public.chat.central.handoff`. Host tenant ditolak; konfigurasi `CENTRAL_CHAT_ENABLED` dan `CENTRAL_CHAT_AI_ENABLED` default `false`.
- Session guest memakai token acak yang hanya disimpan sebagai HMAC; pesan guest disimpan setelah `PiiRedactor` menghapus pola PII. Ketika AI belum diaktifkan, balasan fail-closed berupa pesan persiapan dan tidak ada provider eksternal yang dipanggil.
- Handoff membuat status antrean, menghentikan balasan AI, dan otomatis kembali ke status AI setelah timeout default 60 menit bila belum diambil petugas. Session yang sama dapat ditautkan ke `User` setelah login.
- Menambahkan widget accessible di header publik dengan kesinambungan token melalui `localStorage`; widget tetap tersembunyi sampai owner menyetujui pengaktifan konfigurasi pusat.
- Pemeriksaan: `CentralChatTest` lulus **6 test / 23 assertion**; PHP lint file PHP baru/perubahan lulus; route list menemukan 3 route pusat; `git diff --check` tidak menemukan whitespace error selain warning CRLF yang sudah ada.
- CHAT-01 belum selesai penuh: belum ada knowledge base publik yang disetujui, integrasi provider AI aktif, inbox/assignment operator, balasan agent/unread, consent/retensi formal, monitoring, atau verifikasi browser/mobile.

## 2026-12-10 — Inbox petugas CHAT-01 dan hardening privasi

- Menambahkan assignment `assigned_to_user_id` pada conversation pusat serta resource Filament **Live Chat Pusat** di `/platform` yang hanya dapat diakses superadmin platform.
- Inbox menyediakan thread terredaksi, hitung pesan guest belum dibaca, ambil antrean, balasan petugas, tandai dibaca, tutup, dan buka kembali percakapan.
- Balasan petugas memakai `PiiRedactor` sebelum disimpan. Balasan guest ke browser juga sekarang memakai teks terredaksi; ketika AI diaktifkan, prompt ke gateway memakai teks terredaksi, bukan input mentah.
- Pemeriksaan: `CentralChatTest` lulus **8 test / 32 assertion**; PHP lint lulus; route Filament `filament.admin.resources.central-chat-conversations.index` terdaftar; `git diff --check` hanya memberi warning CRLF yang sudah ada.
- CHAT-01 masih belum lengkap untuk knowledge base publik, provider AI aktif, kebijakan consent/retensi, monitoring, dan uji browser/mobile.
- Regresi gabungan terbaru `CentralChatTest`, `CentralBlogPublicTest`, `CentralMediaLibraryTest`, dan `CentralArticleContentRendererTest` lulus **28 test / 95 assertion** setelah migration cover privat, guard konflik editor, dan metadata dimensi media.

## 2026-12-10 — Blok galeri Blog Pusat BLOG-03/04

- Menambahkan `CentralGalleryBlock` pada editor visual Blog Pusat. Editor dapat memilih beberapa gambar dari pustaka pusat dalam satu posisi tulisan; urutan pilihan dipertahankan dan dibatasi 2–12 gambar.
- Renderer publik dan pratinjau menggunakan blok galeri responsif yang sama. Setiap gambar tetap dilayani melalui URL media pusat sehingga aturan akses draf/terbit tidak berubah.
- `CentralMediaLibrary` kini mengindeks `media_keys` galeri, sehingga media yang dipakai blok galeri tidak dapat dihapus sebelum semua referensi dilepas.
- Pemeriksaan tambahan masuk dalam test media/renderer; lint tetap lulus. Gap PRD yang tersisa pada galeri adalah edit alt/caption per gambar dan penggantian satu gambar tanpa menghapus blok.
- Pustaka media pusat sekarang memiliki filter tipe/status dan modal **Pemakaian** yang menampilkan artikel serta versi draf/terbit yang merujuk file.

## 2026-12-10 — Guard konflik editor Blog Pusat BLOG-02/03

- Menambahkan `editor_revision` pada artikel pusat dan `CentralArticleConcurrencyGuard`.
- Form edit membawa token revisi saat dibuka. Jika artikel sudah disimpan petugas lain, penyimpanan ditolak dengan validation error yang mempertahankan isi form; revisi tetap naik walaupun dua penyimpanan terjadi pada timestamp yang sama.
- Setelah penyimpanan berhasil, token form diperbarui agar penulis dapat melanjutkan pekerjaan tanpa false conflict.
- Pemeriksaan: dua test guard stale/terbaru lulus; lint migration, service, page, dan test lulus.
- `CentralBlogPublicTest` lengkap lulus **7 test / 27 assertion**; regresi pusat lengkap terakhir lulus **28 test / 95 assertion**.

## 2026-12-10 — Metadata dimensi media Blog Pusat BLOG-03/04

- Menambahkan `width` dan `height` pada `central_media_files`.
- Upload gambar membaca dimensi aktual dari bytes file dengan `getimagesizefromstring()`; audio/video tidak diberi durasi palsu karena extractor durasi belum tersedia di dependency saat ini.
- Pustaka media menampilkan dimensi gambar dan tetap menampilkan `—` bila metadata tidak tersedia.
- Pemeriksaan: `CentralMediaLibraryTest` lulus **10 test / 28 assertion**; regresi pusat lengkap lulus **28 test / 95 assertion**.

## 2026-12-10 — Ketahanan multi-upload Media Pusat BLOG-03/04

- Form **Pustaka media pusat** sekarang menerima beberapa berkas sekaligus dan mendaftarkan setiap path melalui `CentralMediaLibrary` dengan validasi MIME aktual, ukuran, metadata dimensi, disk privat, dan user platform.
- Registrasi multi-file bersifat per-berkas: berkas valid tetap tersimpan jika berkas lain gagal; berkas gagal dibersihkan dan alasan ringkas ditampilkan sebagai warning. Jika semua berkas gagal, form tetap gagal.
- Pemeriksaan: `CentralMediaLibraryTest` lulus **12 test / 39 assertion**; lint PHP file terkait lulus.
- Gap PRD yang belum tertutup: progress/retry UI yang terlihat per berkas, antivirus/scanning, kuota/retensi, durasi audio/video, cover legacy, dan verifikasi browser/mobile.
- Regresi pusat terbaru setelah perubahan multi-upload (`CentralChatTest`, `CentralBlogPublicTest`, `CentralMediaLibraryTest`, `CentralArticleContentRendererTest`) lulus **30 test / 106 assertion**.

## 2026-12-10 — Metadata dan penggantian item galeri BLOG-03/04

- `CentralGalleryBlock` sekarang menyimpan konfigurasi `items` per gambar: `media_key`, teks alternatif, dan keterangan. Format lama `media_keys` tetap dirender untuk kompatibilitas terhadap artikel yang sudah tersimpan.
- Editor galeri memakai repeater dengan tambah/hapus, urutan drag/tombol, dan penggantian satu gambar tanpa menghapus blok. Preview dan halaman publik memakai renderer yang sama.
- `CentralMediaLibrary::extractKeys()` mengenali format baru sehingga referensi draf/terbit dan perlindungan penghapusan tetap berlaku.
- Pemeriksaan: `CentralMediaLibraryTest` lulus **13 test / 45 assertion**; lint PHP file terkait lulus. Verifikasi browser/touch untuk modal repeater masih terbuka.
- Regresi pusat terbaru setelah perubahan galeri (`CentralChatTest`, `CentralBlogPublicTest`, `CentralMediaLibraryTest`, `CentralArticleContentRendererTest`) lulus **31 test / 112 assertion**.

## 2026-12-10 — Preview dan edit metadata Pustaka Media BLOG-03/04

- Pustaka Media Pusat kini menampilkan thumbnail gambar langsung melalui route media pusat dan mengganti label aksi `Buka` menjadi `Pratinjau`.
- Superadmin platform dapat membuka **Edit metadata** untuk memperbarui teks alternatif tanpa mengubah path, MIME, ukuran, atau referensi artikel. Form upload tetap hanya tampil pada operasi create.
- Pemeriksaan: `CentralMediaLibraryTest` lulus **14 test / 47 assertion**; regresi pusat terbaru lulus **32 test / 114 assertion**. Lint PHP file terkait lulus.
- Preview browser, keyboard/touch modal, dan edit metadata melalui UI Filament masih belum diverifikasi.

## 2026-12-10 — Fallback tautan embed BLOG-03/04

- Blok `Video Kajian` kini memiliki opsi **Tampilkan sebagai tautan**. URL HTTP(S) yang tidak cocok provider embed tetap dapat dibaca sebagai tautan eksternal tanpa iframe.
- Renderer menolak `javascript:`, `data:`, URL rusak, dan HTML bebas. Iframe tetap hanya dibangun dari host YouTube/Vimeo yang diizinkan.
- Pemeriksaan embed, renderer tenant, dan helper `VideoEmbed`: **36 test / 91 assertion** lulus; lint PHP terkait lulus.
- Google Maps belum diaktifkan karena provider embed masih menunggu keputusan owner.
- Regresi pusat terbaru setelah fallback embed lulus **34 test / 120 assertion**.

## 2026-12-10 — Soft-delete Media Pusat BLOG-03/04

- `CentralMediaFile` kini memakai soft-delete. Pustaka memiliki filter trash, restore, dan force-delete; force-delete tetap menolak media yang masih direferensikan.
- File fisik dipertahankan saat masuk trash dan baru dihapus oleh force-delete. Ini menjaga pemulihan aman sambil menunggu kebijakan retensi/orphan final.
- Migration `2026_12_10_000010_add_deleted_at_to_central_media_files.php` menambahkan `deleted_at` tanpa mengubah scope tenant.
- Pemeriksaan: regresi pusat terbaru lulus **35 test / 128 assertion**, termasuk trash/restore/force-delete dan proteksi referensi.

## Consent eksplisit dan anti-orphan CHAT-01

- Session guest baru pada `CentralChatService::resolve()` sekarang wajib menerima `consent=true`; session lama yang sudah memiliki `consented_at` tetap dapat dilanjutkan tanpa mengulang consent.
- Widget publik menampilkan gate consent sebelum memulai chat, menyimpan persetujuan lokal untuk UX resume, dan tetap mengirim consent ke server saat session pertama dibuat. Persetujuan server-side tetap menjadi sumber kebenaran.
- Endpoint `message` dan `handoff` memakai mode resolve non-create: token yang tidak dikenal menghasilkan 404 dan tidak membuat `central_chat_conversations` yatim.
- Route anti-spam yang sudah ada dipertahankan: session/message **30 per menit**, handoff **10 per menit**. Tidak ada provider AI eksternal yang diaktifkan.
- Regresi dengan middleware aktif membuktikan session request ke-31, message ke-31, dan handoff ke-11 ditolak `429`. Middleware default memakai bucket signature berbasis IP; test memakai IP berbeda setelah membuat session agar limit endpoint dapat diuji terisolasi.
- Controller chat mengembalikan JSON 422 untuk validation consent karena route `/chat/*` berada di luar aturan global JSON `/api/*`.
- Pemeriksaan: `CentralChatTest` lulus **14 test / 115 assertion**; gabungan Chat + Blog publik + Media Library + renderer lulus **43 test / 213 assertion** setelah regresi boundary tenant. PHP lint dan `node --check resources/js/central-chat.js` lulus.
- CHAT-01 tetap `in_progress`: knowledge scope/provider AI, retensi, monitoring, jam layanan/pemilik antrean, kanal non-web, dan verifikasi browser/mobile masih menunggu keputusan/lingkungan.

## Sinkronisasi rencana dan boundary ISO-01

- `docs/development/PRD-DASHBOARD-MODULE-PLAN.md` diselaraskan dengan status kode terbaru: BLOG-03/04 dan CHAT-01 tidak lagi dicatat sebagai “belum ada”, sementara gap owner/runtime tetap dipertahankan.
- Regresi baru memastikan akun tenant yang terautentikasi tidak dapat membuka media draf pusat melalui URL central; akses superadmin tetap berjalan dan media terbit tetap publik sesuai policy.
- `CentralMediaLibraryTest` lengkap lulus **16 test / 56 assertion**; `CentralBlogPublicTest` lulus **8 test / 28 assertion**; `CentralChatTest` lengkap lulus **14 test / 115 assertion**; regresi gabungan terbaru lulus **43 test / 213 assertion**. Boundary tenant untuk preview Blog Pusat, media pusat, dan inbox Chat pusat kini memiliki bukti terarah; uji dua tenant lintas attachment/knowledge/report/chat/export, browser, staging, dan production masih terbuka.

## Fondasi MSG-01 — Jadwal Pemeliharaan Pusat

- Menambahkan `PlatformMaintenanceWindow` dan migration `2026_12_11_000011_create_platform_maintenance_windows_table.php` untuk layanan terdampak, scope semua/satu pesantren, judul/uraian, waktu mulai/selesai, catatan perubahan, status, pembatalan, dan pemulihan.
- Menambahkan `PlatformMaintenanceService` dengan validasi scope server-side serta operasi idempoten `schedule`, `start`, `cancel`, `recover`, dan `preview`. Belum ada pengiriman email/WhatsApp/push atau scheduler otomatis.
- Menambahkan resource Filament **Pemeliharaan platform** di `/platform` dengan form draft, preview, umumkan jadwal, mulai, tandai pulih, dan batalkan. Akses dibatasi superadmin platform.
- Test `PlatformMaintenanceWindowTest` mencakup lifecycle, idempotensi, scope, invalid transition, preview reminder, dan resource access. Setelah PostgreSQL lokal tersedia, suite terbaru lulus **8 test / 21 assertion**.
- Boot Laravel dan `php artisan route:list --path=platform --name=filament.admin.resources.platform-maintenance` berhasil; tiga route Filament (`index`, `create`, `edit`) terdaftar.
- MSG-01 tetap `in_progress`: keputusan kanal/consent/fallback/pemilik pengiriman dan runtime scheduler masih terbuka.

## 2026-12-11 — Integrasi MSG-01 ke dashboard DASH-01

- `PlatformOperationsSnapshot` kini membaca maksimal 10 jadwal pemeliharaan pusat berstatus `scheduled` atau `active`, dengan guard jika migration belum tersedia dan relasi audiens tenant yang tetap berada di koneksi pusat.
- `PlatformOverview` menampilkan **Pengingat pemeliharaan** secara read-only, mencantumkan layanan, penerima, waktu mulai, status, dan tautan ke resource Jadwal Pemeliharaan. Tidak ada pengiriman kanal yang diaktifkan.
- `PlatformOperationsConsoleTest` ditambah regresi untuk jadwal tenant-specific yang sudah diumumkan dan memastikan data audiens tampil pada snapshot serta widget.
- PHP lint file terkait dan route check resource pemeliharaan lulus. Regresi gabungan terbaru `PlatformMaintenanceWindowTest` + `PlatformOperationsConsoleTest` lulus **27 test / 146 assertion**; Docker tidak dinyalakan.
- Satu failure awal ditemukan pada `recover()` yang memutasi object lifecycle sebelumnya; service diperbaiki agar setiap transisi bekerja pada model fresh, lalu test MSG-01 terarah lulus **7 test / 18 assertion**.
- Fase 50 tetap `in_progress`: kalender Bulan, adapter metrik eksternal, Detail Mitra, browser, dan runtime database masih terbuka.

## 2026-12-11 — Panel Detail Mitra baca-saja DASH-01

- Issue badge pada tabel kondisi mitra kini dapat dibuka dengan keyboard atau pointer untuk menampilkan panel samping baca-saja berbasis Alpine.
- Panel merangkum status mitra, kendala aktif, dampak, kunjungan terdekat, pemeriksaan terakhir, dan tautan ke Detail Mitra; perubahan status tetap dilakukan di halaman modul, bukan dari dashboard.
- CSS menambahkan overlay/panel responsif, fokus terlihat, tombol tutup, dan target sentuh minimum tanpa mengubah status tenant.
- Pemeriksaan: `PlatformOperationsConsoleTest` lulus **12 test / 72 assertion**; regresi gabungan MSG-01 + DASH-01 tetap lulus **19 test / 87 assertion**.
- Fase 50 tetap `in_progress`: kalender Bulan, adapter metrik eksternal, Detail Mitra penuh, browser, dan runtime production masih terbuka.

## 2026-12-11 — Agenda Pekan/Bulan DASH-01

- `PlatformOperationsSnapshot` kini mengirim jadwal `PlatformVisitSchedule` aktif bulan berjalan, termasuk tenant, jenis kunjungan, status, petugas, lokasi, dan penanda apakah masuk pekan ini; data tetap dibatasi koneksi pusat dan status yang belum selesai.
- Widget dashboard memiliki toggle aksesibel **Pekan**/**Bulan** berbasis Alpine. Tampilan Pekan mempertahankan agenda mingguan, sedangkan Bulan menampilkan seluruh jadwal bulan berjalan.
- Pemeriksaan: `PlatformOperationsConsoleTest` lulus **13 test / 80 assertion**; test mencakup jadwal tenant-specific dan agenda bulan berjalan.
- Sisa fase 50: navigasi antarbulan/detail kalender penuh, adapter metrik Server/AI, browser/mobile, dan runtime production.

## 2026-12-11 — Detail Mitra read-only DASH-01

- Menambahkan `ViewTenant` dan route `filament.admin.resources.tenants.view` pada `/platform/tenants/{record}`.
- `TenantResource::infolist()` kini memiliki tab **Informasi**, **Lokasi**, dan **Kendala & Kunjungan**; data modul aktif, domain, kendala, dan kunjungan dibaca dari koneksi pusat/relasi tenant tanpa action mutasi.
- Dashboard mengarahkan tombol `Buka` dan panel detail ke halaman read-only; perubahan dilakukan melalui tombol Edit yang tetap melewati `canEdit`/superadmin platform.
- Pemeriksaan: `TenantResourceTest` lulus **4 test / 19 assertion**, termasuk render Livewire tiga tab dengan domain, modul, kunjungan, serta penolakan staf tenant; route list menampilkan index/create/view/edit. Browser tab/reflow masih terbuka.

## 2026-12-11 — Detail agenda kunjungan DASH-01

- Snapshot agenda kini membawa label jadwal, lokasi, kontak `superadmin_contact`, serta tautan arah Google Maps yang dibentuk dari alamat di server; data tetap berasal dari koneksi pusat dan hanya untuk tampilan baca-saja.
- Setiap kunjungan pada dashboard sekarang dapat dibuka dengan klik, Enter, atau Space. Panel detail menampilkan jadwal, jenis/status, lokasi, petugas, kontak Superadmin Mitra, serta tautan Maps bila lokasi tersedia; Escape dan tombol Tutup menutup panel.
- Pemeriksaan: `php artisan test tests/Feature/PlatformOperationsConsoleTest.php` lulus **13 test / 85 assertion**. Test agenda mencakup kontak, lokasi, pembentukan URL Maps, dan label aksesibel detail.
- Fase 50 tetap `in_progress`: sumber metrik Server/AI, grafik terukur, navigasi antarbulan/grid kalender penuh, browser/mobile terautentikasi, dan runtime production masih terbuka.

## 2026-12-11 — Navigasi agenda dan riwayat DASH-01

- `PlatformOverview` menerima bulan agenda terpilih melalui properti Livewire dan menyediakan aksi bulan sebelumnya, berikutnya, serta kembali ke bulan ini. Snapshot menerima referensi bulan agar query dan label bulan konsisten.
- Agenda tidak lagi membuang status `cancelled` dan `completed`; jadwal yang sudah berlalu atau dibatalkan tetap tercatat dengan label status yang benar. Tidak ada aksi mutasi dari kalender.
- Pemeriksaan tambahan lulus: 3 test / 21 assertion untuk navigasi dan riwayat agenda; regresi penuh console setelah perubahan lulus **16 test / 101 assertion**.

## 2026-12-11 — Tujuan shortcut Server dan AI DASH-01

- Menambahkan halaman pusat read-only `PlatformServer` (`/platform/server`) dan `PlatformAi` (`/platform/ai-platform`) dengan guard panel `admin` + superadmin platform.
- Shortcut Server dan AI dashboard sekarang mengarah ke halaman yang sesuai. Server menampilkan adapter resource/heartbeat; AI menampilkan provider, token, dan insiden dari snapshot serta tautan ke Live Chat Pusat.
- Nilai yang belum memiliki sumber tetap `unknown`/`Belum ada data`; tidak ada provider AI, API key, atau metrik sintetis yang diaktifkan.
- Regresi shortcut dan render halaman lulus dalam `PlatformOperationsConsoleTest` **16 test / 103 assertion**, termasuk penolakan akun tenant; phase 50 tetap `in_progress` karena source telemetry, grafik 24 jam/7 hari/30 hari, grid kalender penuh, dan browser terautentikasi masih terbuka.

## 2026-12-11 — Regresi gabungan CMS, Chat, dan Dashboard

- Menjalankan `CentralArticleContentRendererTest`, `CentralBlogPublicTest`, `CentralMediaLibraryTest`, `CentralChatTest`, dan `PlatformOperationsConsoleTest` bersama-sama pada PostgreSQL lokal.
- Hasil: **59 test / 316 assertion lulus**. Cakupan mencakup editor/render blok visual dan embed, publikasi/preview Blog Pusat, media privat dan referensi, consent/handoff/inbox Live Chat, serta navigasi/detail dashboard terbaru.
- Tidak ada perubahan pada provider AI, channel notifikasi, atau telemetry eksternal; semua gate owner dan browser/staging/production tetap dicatat terbuka.

## 2026-12-11 — Regresi lintas vertical slice

- Menjalankan suite gabungan untuk `CentralArticleContentRendererTest`, `CentralBlogPublicTest`, `CentralMediaLibraryTest`, `CentralChatTest`, `PlatformIncidentTest`, `PlatformVisitTest`, `PlatformInstitutionLeadTest`, `TenantResourceTest`, `PlatformOperationsConsoleTest`, dan `PlatformMaintenanceWindowTest`.
- Hasil: **75 test / 373 assertion lulus** pada PostgreSQL lokal, mencakup Blog Pusat, Media/Embed, Live Chat, Insiden, Pendampingan, Pendaftaran, Detail Mitra, Dashboard, dan MSG-01.
- Tidak ada kegagalan regresi setelah penambahan Detail Mitra, agenda Pekan/Bulan, probe Database/Antrean, dan jadwal pemeliharaan dashboard.
- Bukti ini tetap lokal; browser/mobile, dua tenant lintas export/knowledge/attachment, staging, production, backup/restore, serta delivery channel eksternal belum terverifikasi.

## 2026-12-11 — Boundary lampiran tiket ISO-01

- Endpoint `support.attachment` kini memeriksa bahwa `tenant_id` pada lampiran sama dengan `tenant_id` tiket induk sebelum otorisasi/download; row metadata yang tidak konsisten disembunyikan dengan 404.
- Regresi dua tenant sintetis membuktikan tenant A ditolak saat membuka lampiran B, tenant B dapat membuka lampirannya sendiri, dan operator platform tidak dapat membuka row lampiran yang metadata tiketnya rusak.
- Pemeriksaan: test terarah **1 test / 5 assertion**; regresi penuh `PlatformOperationsConsoleTest` **17 test / 108 assertion**; PHP lint controller dan test lulus. Knowledge, laporan, chat, ekspor, browser, staging, dan production masih menjadi gate ISO-01.

## 2026-12-11 — Grid kalender dashboard DASH-01

- Mode Bulan pada agenda dashboard kini merender grid Senin–Minggu lengkap dengan padding hari lintas bulan, penanda hari ini, status kosong, dan tombol kunjungan per hari.
- Data grid dibentuk dari snapshot pusat yang sama dengan daftar agenda; tidak ada query tenant baru, perubahan lifecycle, atau action mutasi. Tombol grid memakai panel detail baca-saja yang sama dan tetap mendukung keyboard.
- Pemeriksaan: test agenda lulus **3 test / 28 assertion**; regresi penuh `PlatformOperationsConsoleTest` lulus **17 test / 115 assertion**; PHP lint snapshot/test lulus. Sumber grafik/metrik Server-AI dan browser terautentikasi masih terbuka.

## 2026-12-11 — Probe export ISO-01

- Pemeriksaan jalur export keuangan menemukan test existing memakai `RefreshDatabase`, sementara `tenancy()->initialize()` memprovision database tenant melalui `CREATE DATABASE`.
- PostgreSQL menolak operasi tersebut di dalam transaksi (`SQLSTATE[25001]`), sehingga matriks dua tenant export belum dapat dibuktikan dengan harness itu. Percobaan test dibatalkan dan tidak mengubah kode produksi.
- Langkah berikutnya untuk ISO-01 adalah menyediakan harness disposable/non-transaksional khusus database-per-tenant sebelum mengklaim scope CSV/print aman.

## 2026-12-11 — Harness export/report ISO-01

- Menambahkan `PlatformExportIsolationTest` dengan dua database tenant runtime disposable, baris `tenants` lokal, role `super_admin`, dan tagihan sintetis berbeda.
- Export CSV dan laporan print keuangan pada konteks tenant A kini diuji tidak memuat nama maupun keterangan tagihan tenant B.
- Pemeriksaan: **1 test / 6 assertion lulus**. Kode produksi export tidak diubah; test existing berbasis `RefreshDatabase` tetap dicatat tidak kompatibel dengan provisioning database-per-tenant.

## 2026-12-11 — Boundary knowledge Live Chat pusat — ISO-01

- Regresi baru pada `CentralChatTest` mengaktifkan jalur AI pusat dengan gateway uji dan memastikan request hanya membawa prompt guest teredaksi serta ringkasan `central guest chat`; `context` knowledge tetap kosong dan tenancy tidak aktif.
- Listener query memastikan pengiriman pesan tidak membaca `ai_chunk` maupun `ai_knowledge_source`. Isolasi RAG tenant A/B tetap dibuktikan oleh `AiRetrievalSitasiTest`; scope pusat dan scope tenant tidak dicampur.
- Pemeriksaan: **1 test / 7 assertion lulus**. Belum ada provider AI, sumber knowledge publik pusat, atau perubahan kode produksi yang diaktifkan; matriks chat/cache/queue/notification, browser, staging, dan production tetap terbuka.

## 2026-12-11 — Idempotensi dan cleanup queue WA — ISO-01

- `ProsesPesanWaJob` kini membersihkan konteks tenancy dengan `try/finally` dan berhenti bila `AiMessage` sudah memiliki balasan untuk `wa_message_id` yang sama.
- Jalur balasan langsung mode uji, opt-in, dan opt-out sekarang menyimpan `meta.balasan_untuk`, sehingga kontrak retry berlaku konsisten dengan jalur `WaChatService`.
- Pemeriksaan: `AiWaIntentWaliTest::test_retry_job_pesan_sama_tidak_membalas_dobel` lulus **1 test / 7 assertion**; lint job dan test lulus. Queue OTP, recipient notification lintas tenant, browser, staging, dan production masih terbuka.

## 2026-12-11 — Cleanup konteks queue notifikasi — ISO-01

- `BroadcastWaJob` sekarang hanya menginisialisasi tenant bila konteks belum sesuai, menjalankan lookup dan eksekusi di tenant dari payload, lalu selalu memanggil `tenancy()->end()` bila konteks dibuat oleh job.
- Regresi `NotifDispatcherTest` memastikan callback menerima broadcast tenant yang benar dan worker kembali ke kondisi central setelah job selesai. Pola ini mencegah konteks tenant bocor ke job berikutnya pada worker long-running.
- Pemeriksaan: **1 test / 8 assertion lulus**; lint job dan test lulus. Matriks cache, recipient notification lintas tenant, browser, staging, dan production masih terbuka.

## 2026-12-11 — Verifikasi prompt cache tenant — ISO-01

- Menjalankan ulang regresi `AiPromptRegistryTest::test_isolasi_flag_tenant_lain_tidak_terdampak`: override/flag prompt tenant A tidak mengubah hasil resolve tenant B.
- `PromptRegistry` memakai `CentralCache` dengan key yang memuat `tenantId` atau `_central`; tidak ada perubahan kode cache pada sesi ini.
- Pemeriksaan: **1 test / 3 assertion lulus**. Bukti ini hanya mencakup prompt cache AI; cache modul lain, queue payload, recipient notification lintas tenant, browser, staging, dan production masih terbuka.

## 2026-12-11 — Lifecycle queue OTP tenant — ISO-01

- `SendPesertaOtpJob` kini hanya memanggil `tenancy()->end()` jika job sendiri yang menginisialisasi tenant; konteks yang sudah aktif dan sesuai tidak diputus oleh job.
- Regresi menjalankan job pada konteks tenant yang sudah aktif lalu dari central, memastikan template/gateway menerima tenant yang benar dan worker kembali central pada jalur kedua.
- Pemeriksaan: **1 test / 9 assertion lulus**; lint job dan test lulus. Payload/recipient notification dua tenant, browser, staging, dan production masih terbuka.

## 2026-12-11 — Regresi gabungan queue WA dan notifikasi

- Menjalankan `AiWaInboundTest` dan `NotifDispatcherTest` setelah hardening `ProsesPesanWaJob`, `BroadcastWaJob`, dan `SendPesertaOtpJob`.
- Hasil: **23 test / 104 assertion lulus**. Cakupan mencakup opt-in/opt-out, mode uji, webhook isolation, retry idempotency, broadcast, template, webhook per tenant, cleanup context, dan OTP template/gateway.
- Tidak ada provider eksternal yang diaktifkan; HTTP tetap difake dan payload OTP tidak dicatat ke output. Matriks dua tenant recipient/payload penuh, browser, staging, dan production masih terbuka.

## 2026-12-11 — Regresi penuh intent wali setelah queue hardening

- Fixture `AiWaIntentWaliTest::aktifkanChatbotWali()` kini menetapkan `mode_uji_wa=false` secara eksplisit, karena suite ini menguji verifikasi wali, intent, tool, dan RAG; default produksi tetap `mode_uji_wa=true` sebagai pagar konservatif.
- Hasil `php artisan test tests/Feature/AiWaIntentWaliTest.php`: **11 test / 111 assertion lulus**.
- Kegagalan sebelumnya (9 test hanya menerima balasan mode uji) berasal dari fixture yang tidak mematikan mode uji, bukan dari cleanup/idempotensi job. Tidak ada perubahan perilaku default produksi.

## 2026-12-11 — Browser smoke auth platform

- Smoke Playwright terhadap server lokal `127.0.0.1:8000`: `/platform/login` merespons HTTP 200, form login tampil, console error kosong, dan tidak ada page error.
- Akses `/platform` tanpa sesi diarahkan ke `/platform/login` dengan HTTP 200. Ini membuktikan guard auth dasar, bukan acceptance UI dashboard/Detail Mitra setelah login.
- Sesi browser superadmin, interaksi tab Detail Mitra, toggle agenda, mobile/reflow, dan browser staging/production masih terbuka.

## 2026-12-11 — Probe adapter Database/Antrean DASH-01

- Adapter `getDbHealth()` sekarang melakukan probe `select 1` pada koneksi pusat dan mengembalikan `error` bila gagal; status tidak lagi hardcoded `ok`.
- Adapter `getQueueHealth()` sekarang membaca driver dan ukuran antrean melalui koneksi queue aktif, mengembalikan `error` bila probe gagal, serta menampilkan nilai pending dan unit pekerjaan bila tersedia.
- CPU, RAM, storage, akun online, provider AI, token, dan bandwidth tetap menampilkan `Belum ada data` sampai sumber terukur disepakati.
- Pemeriksaan: `PlatformOperationsConsoleTest` lulus **13 test / 80 assertion**.

## 2026-12-11 — Fondasi aktivasi REG-01

- Form `/daftar` kini meminta password konfirmasi dan hanya menyimpan `password_hash`; submit dengan `idempotency_key` yang sama tetap satu lead.
- Menambahkan token aktivasi pusat yang hanya menyimpan SHA-256 hash, berlaku 7 hari, mencabut token aktif sebelumnya saat resend, dan mencatat trigger/status delivery/error tanpa token polos.
- Menambahkan `/aktivasi`, `/aktivasi/kirim-ulang`, mailable aktivasi, status token valid/diganti/kedaluwarsa/aktif, dan aksi **Kirim ulang aktivasi** pada resource Pendaftaran.
- Klik aktivasi membuat satu tenant/subdomain bersih dan memanggil `TenantProvisioner`; `tenant_id` pada lead dan `used_at` pada token menjaga klik berulang idempoten. `TenantProvisioner` sekarang menolak email admin yang sudah terikat ke ruang kerja lain dan dapat menerima hash password hasil pendaftaran.
- Pemeriksaan: `PlatformInstitutionLeadTest` lulus **8 test / 44 assertion**; lint PHP file terkait lulus. Test provisioning memakai listener tenant dan provisioner terisolasi, sehingga provider email/DB tenant pilot belum dianggap terverifikasi.
- Preflight benturan email menghentikan aktivasi sebelum tenant dibuat; cleanup defensif menghapus tenant bila provisioning gagal agar tidak meninggalkan database tenant yatim.
- Regresi provisioning awal menemukan `TenantHealthCheck` masih menganggap tenant tanpa baris `tenant_modules` tidak memiliki modul, padahal modul core memang selalu aktif tanpa baris tersebut. Health check kini menghitung registry core; `TenantHealthCheckTest` lulus **2 test / 24 assertion** dan `ProvisioningRegressionTest` lulus **5 test / 15 assertion** pada suite gabungan.

## 2026-12-11 — Audit ulang CMS Blog Pusat BLOG-03/04

- Mencocokkan PRD dengan `CentralMediaLibrary`, `CentralMediaFileResource`, editor `CentralArticle`, renderer blok, dan suite `CentralMediaLibraryTest`.
- Acceptance yang sudah memiliki fondasi kode/regresi: upload multi-file dengan partial failure dan pembersihan file gagal, validasi MIME/ukuran server-side, metadata alt text serta dimensi gambar, pustaka dengan pencarian/filter/preview/edit metadata/pemakaian, referensi per versi artikel, galeri metadata, embed allowlist dengan fallback tautan aman, soft-delete, dan visibilitas privat sebelum publikasi.
- Tidak ada patch produksi baru pada audit ini. Gap yang tersisa bukan aman untuk ditebak: progress/retry UI per berkas, batas per jenis dan kuota, antivirus/scanning, retensi/orphan, durasi audio/video, provider embed final, cover legacy, serta role editor/publisher dan autosave.
- Keputusan lanjutan yang diminta dari pemilik produk: (1) daftar MIME dan batas per jenis, (2) kuota/disk/retensi, (3) scanning, (4) provider embed awal, (5) apakah role penulis/penerbit dipisah, dan (6) apakah autosave diaktifkan pada tahap ini. Setelah itu slice yang dipilih dapat dipecah menjadi implementasi dan browser acceptance.
- Verifikasi ulang `CentralMediaLibraryTest` + `CentralBlogPublicTest`: **24 test / 84 assertion lulus**. Cakupan galeri mengunci alt text, keterangan, urutan per item, media privat/publik, dan halaman Blog publik.

## 2026-12-11 — Tab status daftar Blog Pusat — BLOG-01

- Daftar `CentralArticle` kini memiliki tab server-side **Semua**, **Draf**, **Terjadwal**, dan **Terbit**, sesuai alur editorial PRD; filter status lama tetap tersedia sebagai penyaring tambahan.
- Regresi query tab lulus **1 test / 5 assertion**. Role editorial, autosave, empty/search state browser, dan preview mobile masih terbuka.
- Full `CentralBlogPublicTest` setelah perubahan tab lulus **9 test / 33 assertion**.

## 2026-12-11 — Empty state Blog Pusat — BLOG-01

- Empty state daftar artikel kini menawarkan tombol **Tulis artikel pertama** dengan URL create dan visibility `canCreate()` server-side.
- Test Livewire targeted lulus **1 test / 2 assertion**; full `CentralBlogPublicTest` setelah perubahan lulus **10 test / 35 assertion**.

## 2026-12-11 — Alt text sampul per versi artikel — BLOG-01/02

- Menambahkan migration `2026_12_11_000013_add_central_article_featured_alt_text.php` dengan `featured_alt_text` dan `draft_featured_alt_text`.
- Editor kini menyediakan field teks alternatif sampul. Fallback berurutan: alt text artikel, alt text media pusat, lalu judul artikel. Versi publik dan pratinjau draf memakai nilai versinya masing-masing.
- Pemeriksaan: targeted **1 test / 6 assertion**; full `CentralBlogPublicTest` lulus **11 test / 41 assertion**. Migration, model, resource, page edit, dan renderer publik sudah lint.

## 2026-12-11 — Pratinjau langsung dari editor — BLOG-02

- Halaman edit Blog Pusat kini memiliki action **Pratinjau draf** yang membuka route preview pusat berizin di tab baru; tooltip menjelaskan bahwa yang dibuka adalah versi terakhir yang tersimpan.
- Pemeriksaan action: **1 test / 6 assertion**; full `CentralBlogPublicTest` setelah perubahan lulus **12 test / 47 assertion**.

## 2026-12-11 — Tautan publik dari daftar Blog — BLOG-01/02

- Daftar artikel kini memisahkan action **Lihat artikel** dari **Pratinjau draf**. Action publik hanya terlihat bila status dan waktu tayang memenuhi `isPubliclyAvailable()`; URL memakai slug versi publik dan dibuka di tab baru.
- Pemeriksaan: targeted **1 test / 9 assertion**; full `CentralBlogPublicTest` lulus **13 test / 56 assertion**.

## 2026-12-11 — Recovery pencarian kosong Blog — BLOG-01

- Empty state daftar artikel kini menampilkan **Hapus filter** ketika pencarian aktif tetapi tidak menemukan baris; action memanggil reset search Livewire tanpa mengubah query status/tab atau data artikel.
- Pemeriksaan: targeted **1 test / 2 assertion**; full `CentralBlogPublicTest` lulus **14 test / 58 assertion**.

## 2026-12-11 — Regresi media setelah metadata sampul — BLOG-03/04

- Suite `CentralMediaLibraryTest` dijalankan ulang setelah penambahan alt text per versi artikel dan action editor.
- Hasil: **16 test / 56 assertion lulus**; media privat/publik, referensi cover/body/galeri, partial upload, soft-delete, dan host/tenant boundary tetap aman.

## 2026-12-11 — Toggle lebar pratinjau Blog — BLOG-02

- Preview pusat kini menerima `viewport=desktop|mobile`, menampilkan kontrol lebar dengan `aria-current`, dan memberi class layout ponsel yang membatasi lebar konten tanpa mengubah data atau authorization.
- Pemeriksaan: targeted **1 test / 7 assertion**; full `CentralBlogPublicTest` lulus **15 test / 65 assertion**.

## 2026-12-11 — Recipient/payload notifikasi lintas tenant — ISO-01

- Menambahkan regresi pada `NotifDispatcherTest` untuk dua tenant sintetis: webhook WA menerima `tenant_id` dan target yang sesuai konteks aktif, sedangkan `LogNotifikasi` hanya menyimpan tenant penerima yang sedang diproses.
- Pemeriksaan: **1 test / 11 assertion lulus** dengan HTTP fake; tidak ada kanal eksternal yang diaktifkan. Matriks cache non-AI, queue payload lain, browser, staging, dan production masih terbuka.

## 2026-12-11 — Bootstrap database development dan browser smoke Blog — BLOG-01/02

- Smoke awal `/blog` sempat mengembalikan HTTP 500 karena seluruh migration pada database Compose lokal masih `Pending`; log menunjukkan tabel `central_articles` belum ada. Ini masalah kesiapan environment development, bukan regresi query baru.
- Menjalankan `php artisan migrate --force` hanya pada service `app` Compose lokal. Seluruh migration, termasuk `2026_12_11_000013_add_central_article_featured_alt_text`, berhasil diterapkan dan pemeriksaan ulang menunjukkan `PENDING_COUNT=0`.
- Playwright headless menguji `/blog` pada viewport desktop `1440x900` dan mobile `390x844`: keduanya HTTP 200, title `Blog Pesantren.online`, satu `<main>`, skip link **Lewati ke isi utama**, dan tanpa console error.
- Acceptance editor Filament, preview artikel dengan data, dashboard terautentikasi, staging, production, dan provider eksternal masih belum terverifikasi.

## 2026-12-11 — Guard UX media yang masih direferensikan — BLOG-03/04

- Pustaka media pusat kini menampilkan aksi nonaktif **Hapus terkunci** dengan tooltip alasan ketika media masih dipakai artikel. Guard `canDelete()` dan `canForceDelete()` tetap menjadi enforcement server-side.
- Test penghapusan media diperketat agar memakai superadmin platform secara eksplisit. `CentralMediaLibraryTest` pada database Compose test lulus **16 test / 57 assertion**.

## 2026-12-11 — Konektivitas test container dan regresi dashboard — DASH-01/ISO-01

- Base `Tests\\TestCase` dan trait `InteractsWithPpdbTestDatabase` kini menerima `TEST_DB_HOST`, `TEST_DB_PORT`, `TEST_DB_USERNAME`, dan `TEST_DB_PASSWORD` dengan fallback kompatibel ke `DB_*`; ini memungkinkan suite yang tidak memakai trait khusus sekalipun dijalankan dari container tanpa memaksa loopback container.
- Dengan database test Compose dan `APP_ENV=testing`, `PlatformOperationsConsoleTest` lulus **17 test / 115 assertion**. Percobaan tanpa environment testing gagal hanya karena guard tenancy lokal menuntut database tenant fisik, bukan karena assertion dashboard.

## 2026-12-11 — Isolasi cache surat izin tenant — ISO-01

- `SuratIzinSantriService` kini memasukkan `tenant_id` ke cache key PDF surat izin; ID izin yang sama pada dua database tenant tidak lagi berbagi hasil cache.
- Regresi unit `SuratIzinSantriServiceTest` lulus **1 test / 3 assertion**. Suite fitur Kegiatan penuh belum dijadikan gate Compose karena fixture tenancy-nya membuat database tenant fisik di dalam transaksi `RefreshDatabase`.

## 2026-12-11 — Audit progres/retry upload media — BLOG-03/04

- Audit Filament/Livewire memastikan `FileUpload::multiple()` sudah meneruskan progres per item, validasi tipe/ukuran server-side, partial failure, cleanup path gagal, dan notification alasan kegagalan.
- Retry eksplisit belum diimplementasikan: stack saat ini tidak menyediakan hook untuk mengembalikan hasil finalisasi per berkas ke FilePond, sementara retry atas path temporary yang sudah dibersihkan berisiko stale path atau duplikasi. Gap tetap terbuka sampai state/action Livewire khusus disetujui.

## 2026-12-11 — Empty state Pustaka Media — BLOG-03/04

- Pustaka Media Pusat kini menampilkan keadaan kosong yang dapat ditindaklanjuti: tombol **Unggah media** menuju form create dan **Hapus filter** ketika pencarian aktif tidak menghasilkan baris. Polanya diselaraskan dengan daftar Blog Pusat.
- Pemeriksaan: `CentralMediaLibraryTest` lulus **16 test / 57 assertion**; PHP lint resource lulus. Verifikasi UI Filament browser dan runtime staging/production tetap terbuka.

## 2026-12-11 — Kembalikan ke AI pada inbox Chat — CHAT-01

- Petugas yang sudah mengambil alih percakapan kini dapat memakai action **Kembalikan ke AI** pada inbox Live Chat Pusat. Service memeriksa ownership petugas, menghapus assignment dan waktu handoff, mengaktifkan kembali status AI, serta mencatat pesan sistem teredaksi.
- Pemeriksaan: `CentralChatTest` lulus **18 test / 133 assertion** dan PHP lint service/resource/test lulus. Knowledge provider, retensi, SLA/monitoring, dan browser acceptance tetap terbuka.

## 2026-12-11 — Halaman penuh Live Chat Pusat — CHAT-01

- Menambahkan route pusat `/chat` yang memakai komponen chat yang sama dengan bubble, menjaga session token di `localStorage`, dan menampilkan form penuh dengan consent yang sama. Host tenant ditolak; saat flag chat OFF, halaman tetap menjelaskan status persiapan tanpa mengaktifkan endpoint.
- Mendaftarkan `resources/js/central-chat.js` sebagai entry Vite dan menambahkan link **Buka halaman penuh** dari panel bubble. Build Vite berhasil (**801 modules transformed**).
- Pemeriksaan: route pusat/tenant `CentralChatTest` targeted lulus **1 test / 4 assertion**. Smoke Playwright `/chat` desktop `1440×900` dan mobile `390×844` mengembalikan HTTP 200, satu `<main>`, satu skip link, judul halaman, dan tanpa console error. Kesinambungan browser bubble → halaman penuh saat chat aktif, unread badge, dan aset maskot final masih terbuka.

## 2026-12-11 — Badge unread dan status polling Chat — CHAT-01

- Bubble Live Chat kini menampilkan jumlah pesan `ai/agent/system` yang belum dibaca. Endpoint status terpisah hanya mengembalikan status dan jumlah unread; polling berhenti saat panel terbuka dan session tetap memakai token HMAC yang sudah ada.
- Membuka session tetap menandai pesan balasan sebagai terbaca setelah jumlah awal diambil. Pesan sistem permintaan handoff langsung ditandai terbaca karena langsung dirender sebagai respons tombol; polling tidak membaca isi percakapan dan tidak mengubah `read_at`.
- Pemeriksaan: `CentralChatTest` penuh lulus **20 test / 146 assertion**, `node --check resources/js/central-chat.js` lulus, dan build Vite berhasil **801 modules transformed**. Browser dua-tab/balasan operator real-time lokal dan aset maskot final masih terbuka.

## 2026-12-11 — Prioritas antrean CS tertua — CHAT-01

- Inbox Live Chat Pusat kini memprioritaskan percakapan berstatus `handoff` berdasarkan `handoff_at` paling lama, sebelum percakapan AI/ditutup. Kolom **Menunggu sejak** menampilkan waktu absolut dan relatif sebagai konteks operasional tanpa menetapkan SLA threshold.
- Pemeriksaan: `CentralChatTest` penuh lulus **20 test / 146 assertion**, termasuk urutan dua handoff dan satu percakapan AI. SLA numerik dan monitoring historis tetap menunggu keputusan owner.

## 2026-12-11 — Acceptance browser Chat aktif — CHAT-01

- Menjalankan server lokal terisolasi pada port `8088` dengan `CENTRAL_CHAT_ENABLED=true`, `CENTRAL_CHAT_AI_ENABLED=false`, dan database test Compose; tidak menyentuh production.
- Playwright membuka `/blog`, membuka bubble, menyetujui consent, membuat session, lalu berpindah ke `/chat`. Session token `localStorage` sama, consent tidak diminta ulang, form aktif, dan tidak ada console error.
- Bukti ini menutup continuity satu tab bubble → halaman penuh. Staging, production, dan aset maskot masih terbuka; uji dua-tab/unread operator dilanjutkan pada acceptance browser berikutnya.

## 2026-12-11 — Polling thread saat panel terbuka — CHAT-01

- Smoke Playwright dengan flag chat aktif menangkap request `/chat/central/status`: `include_messages=true` saat panel terbuka dan `include_messages=false` setelah panel ditutup. Tidak ada console error.
- Ini membuktikan pemisahan antara refresh thread terbuka dan badge unread tertutup. Balasan operator aktual kemudian disuntikkan ke database test: tampil saat panel terbuka dan menghasilkan badge `1` saat panel ditutup; tidak ada console error. Guard generasi polling mencegah respons lama menghapus badge.

## 2026-12-11 — Acceptance dua-tab dan unread operator — CHAT-01

- Playwright pada server lokal terisolasi membuat session dari `/blog`, membuka panel Chat, lalu memasukkan balasan operator ke database test. Balasan tampil pada panel terbuka; setelah panel ditutup, badge unread terlihat dengan nilai `1`.
- Payload status yang tertangkap adalah `include_messages=true` saat panel terbuka dan `include_messages=false` saat tertutup. Tidak ada console error.
- Perbaikan `pollGeneration` mencegah respons polling yang dimulai sebelum panel ditutup menimpa badge unread terbaru. Bukti ini menutup acceptance browser lokal untuk continuity, balasan operator, dan unread; staging/production serta aset maskot tetap terbuka.

## 2026-12-11 — Guard identitas tenant pada permukaan AI — ISO-01

- `KhadimChatController`, `TanyaUstadzController`, dan `RatingJawabanController` kini memeriksa bahwa `auth()->user()->tenant_id` sama dengan tenant yang di-resolve dari domain aktif sebelum service AI/telemetri membaca konteks tenant. Ini menutup jalur sesi login tenant A yang mencoba memakai permukaan AI pada domain tenant B.
- Pemeriksaan: `TenantAiChatIsolationTest` lulus **3 test / 3 assertion**. Tidak menyentuh provider AI, database produksi, staging, commit, push, atau deploy.

## 2026-12-11 — Audit retry upload Media Pusat — BLOG-03/04

- Audit terarah menemukan `FileUpload::multiple()` sudah memiliki retry bawaan FilePond untuk kegagalan transport, tetapi registrasi path temporary ke `CentralMediaFile` belum memiliki state/token retry per berkas.
- Retry tidak diimplementasikan pada irisan ini karena berisiko menggandakan row/file atau mencoba path temporary yang sudah kedaluwarsa. Kontrak yang perlu disetujui/diterapkan berikutnya: retry hanya file gagal, file sukses tidak ditulis ulang, retry sukses tepat satu row, path kedaluwarsa meminta unggah ulang, dan MIME/ukuran permanen tidak masuk retry loop.
- Pemeriksaan audit: `CentralMediaLibraryTest` terakhir lulus **16 test / 57 assertion**; tidak ada kode produksi yang diubah oleh audit media.

## 2026-12-11 — Audit cache tenant non-AI — ISO-01

- Audit static terhadap cache tenant non-AI menemukan key `EmbedWidget` memakai `embed-widget-data-{tenant_id}`, sedangkan `PublicDirectory` memakai tenant ID pada seluruh key students/staff/guardians. `SuratIzinSantriService` sudah memiliki tenant + izin ID pada key dari audit sebelumnya.
- `CentralCache` tetap global secara sengaja untuk circuit breaker/provider AI dan router pusat; key `PromptRegistry` tetap memasukkan tenant untuk prompt tenant. Nonce `PanelMasuk` bersifat acak dan bukan payload data tenant.
- Menambahkan regresi dua tenant: setelah widget tenant A dipanggil, widget tenant B tetap mengembalikan berita B dan tidak mengembalikan berita A. `EmbedWidgetTest` targeted lulus **1 test / 4 assertion**.
- Menambahkan regresi kedua untuk `PublicDirectoryApiController`: hasil `students` tenant B tetap berisi Santri B setelah endpoint tenant A dipanggil. `PublicDirectoryApiTest` targeted lulus **1 test / 4 assertion**.

## 2026-12-11 — Boundary queue broadcast antar-tenant — ISO-01

- Regresi baru membuat broadcast di tenant A, kemudian menjalankan `BroadcastWaJob` dengan `tenantId` B. Global scope `TenantScope` membuat record A tidak ditemukan; `BroadcastWaService::execute()` tidak dipanggil dan `finally` job membersihkan konteks B.
- Pemeriksaan: `NotifDispatcherTest::test_broadcast_job_tidak_dapat_mengambil_broadcast_tenant_lain` lulus **1 test / 3 assertion**. Ini melengkapi bukti cleanup context sebelumnya dengan bukti record queue tidak dapat diseberangkan antar tenant.

## 2026-12-11 — Boundary queue OTP antar-tenant — ISO-01

- `SendPesertaOtpJob` diuji dengan dua tenant yang masing-masing memiliki template `ppdb_otp`. Job payload tenant B mengambil template B, renderer/gateway berjalan dalam konteks tenant B, dan konteks dibersihkan setelah job selesai.
- Pemeriksaan: `NotifDispatcherTest::test_otp_job_mengambil_template_dari_tenant_payload_job` lulus **1 test / 11 assertion**. Provider WA tetap dimock; kode OTP tidak dicetak atau dilog.

## 2026-12-11 — Guard ekspor draf AI — ISO-01

- Endpoint cetak/unduh draf soal, RPP, dan ikhtisar kini memverifikasi bahwa user terautentikasi memiliki `tenant_id` yang sama dengan domain tenant aktif sebelum permission generator dan data draf dibaca.
- Pemeriksaan: `TenantAiChatIsolationTest` menolak ketiga endpoint pada domain tenant lain (**1 test / 3 assertion**); suite `AiGeneratorSoalTest` lulus **12 test / 104 assertion**; test ekspor RPP lulus **1 test / 12 assertion**; test handout ikhtisar lulus **1 test / 15 assertion**. Tidak ada provider AI, staging, production, commit, push, atau deploy yang disentuh.

## 2026-12-11 — Cleanup callback gagal job AI — ISO-01

- `IngestDocumentJob`, `GenerateSoalJob`, `GenerateRppJob`, dan `GenerateIkhtisarJob` kini memeriksa kesesuaian tenant saat callback `failed()` berjalan. Bila worker masih membawa tenant lain, konteks tersebut diakhiri sebelum tenant payload diinisialisasi.
- Pemeriksaan targeted `AiIngestRagTest::test_job_gagal_menandai_status_gagal_dengan_error_ringkas` mensimulasikan tenant salah yang masih aktif; status gagal tetap masuk ke tenant sumber dan konteks job kembali bersih (**1 test / 4 assertion**). Suite ingest lengkap juga lulus **10 test / 46 assertion**.

## 2026-12-11 — Smoke browser dashboard mobile — DASH-01

- Server lokal yang sudah aktif pada port `8000` dibuka dengan viewport ponsel `390×844` pada `/platform/login`.
- Halaman memuat judul `Login - Pesantren.online`, heading `Masuk ke platform`, empat input, tautan Beranda/Lupa kata sandi/Kebijakan privasi, tanpa page error maupun console error.
- Kredensial tidak digunakan dan dashboard terautentikasi belum diklaim lulus; gate sesi superadmin, interaksi `/platform`, dan verifikasi browser mobile tetap terbuka.

## 2026-12-11 — Isolasi halaman notifikasi antar-tenant — ISO-01

- Regresi baru membuat log dengan target email yang sama pada tenant A dan B, lalu membuka `/notifikasi` sebagai user tenant A pada host A. Payload tenant B tidak muncul; row tenant A tetap tampil.
- Tidak ada kode produksi yang perlu diubah karena `LogNotifikasi` sudah memakai `BelongsToTenant` dan `TenantScope`.
- Pemeriksaan: targeted **1 test / 3 assertion**; suite `AkunNotifikasiTest` lengkap **6 test / 18 assertion**.

## 2026-12-11 — Guard akun tenant — ISO-01

- `AkunController::profil()` dan `AkunController::updatePassword()` kini memastikan user yang login berasal dari tenant domain aktif sebelum membaca profil atau memproses validasi/mutasi password.
- Regresi memakai user tenant A pada host tenant B: profil menghasilkan 403, perubahan password menghasilkan 403, dan password tenant A tetap tidak berubah.
- Pemeriksaan: targeted **1 test / 3 assertion**; suite `AkunNotifikasiTest` lengkap setelah hardening **7 test / 21 assertion**.

## 2026-12-11 — Guard session Portal Wali lintas tenant — ISO-01

- `EnsureUserIsWali` dan trait `ResolvesPortalWaliContext` kini mewajibkan `tenant_id` user sama dengan tenant dari host aktif, selain role dan permission wali.
- Request host tenant B dengan session user wali tenant A ditolak `403` sebelum dashboard atau data santri/keuangan dibaca.
- Pemeriksaan: lint middleware/trait bersih; targeted **3 test / 3 assertion**; suite `PortalWaliAccessTest` **4 test / 7 assertion**.

## 2026-12-11 — Bukti recovery tenant lokal — PIL-01/02

- Suite recovery memverifikasi backup database/file tenant, restore CMS dengan penolakan dump di luar scope, pembatasan recovery gate ke superadmin platform, dan reset tenant yang memanggil backup pengaman terlebih dahulu.
- Pemeriksaan gabungan `CadanganPemulihanTest`, `CadanganWebsiteTest`, `TenantRecoveryGateTest`, dan `TenantResetTest`: **10 test / 41 assertion lulus**.
- Bukti ini masih lokal; backup/restore produksi, storage eksternal, scheduler, drill pilot, dan runbook operasional belum diverifikasi.

## 2026-12-11 — Draft runbook penerimaan pilot — PIL-01/02

- Menambahkan [RUNBOOK-PILOT-PESANTREN-PLATFORM.md](../../operations/RUNBOOK-PILOT-PESANTREN-PLATFORM.md) yang memetakan pemeriksaan konsol pusat, pendaftaran, CMS Blog/Media, Live Chat, isolasi tenant, recovery, dan kriteria berhenti.
- Runbook mencantumkan bukti lokal yang sudah ada serta memisahkan gate lokal, staging, dan produksi. Ia tidak mengaktifkan provider eksternal dan tidak menyatakan pilot siap dijalankan.
- Scope pilot, akun penguji, provider, jadwal backup, dan drill restore masih menunggu review pemilik produk.

## 2026-12-11 — Sinkronisasi PRD dan health lokal — PIL-01/02

- PRD Dashboard utama kini menunjuk runbook pilot; README operasional diperbarui ke 11 Desember 2026.
- Endpoint health lokal `http://localhost:8000/up` merespons HTTP **200** dengan status `Application up`.
- Pemeriksaan ini hanya membuktikan aplikasi lokal sedang merespons. Ia tidak membuktikan health production, routing Traefik, atau kesiapan pilot.

## 2026-12-11 — Smoke browser publik desktop dan mobile — DASH-01/CHAT-01/BLOG-01

- Playwright memuat `/`, `/blog`, `/platform/login`, dan `/chat` pada viewport desktop `1440×900` serta ponsel `390×844`.
- Delapan kombinasi route/viewport merespons HTTP 200, masing-masing memiliki satu `<main>`, dan tidak menghasilkan page error atau console error.
- Smoke ini hanya mencakup permukaan publik. Sesi dashboard terautentikasi, editor Filament, upload media, dan interaksi Chat aktif tetap terbuka.

## 2026-12-11 — Guard session Jemaah lintas tenant — ISO-01

- `EnsureUserIsJemaah` kini mewajibkan tenancy sudah aktif dan `User::tenant_id` sama dengan tenant dari host aktif sebelum role/permission Jemaah dipakai.
- Regresi launcher Jemaah memakai request host tenant yang terdaftar; ini menjaga pengujian controller langsung tetap merepresentasikan request tenant nyata dan mencegah false 404 dari `TenantLoginDomain`.
- Pemeriksaan terarah guard lintas-tenant dan launcher lulus **2 test / 2 assertion**. Suite penuh `JemaahAuthFlowTest` kemudian lulus **12 test / 58 assertion** setelah PostgreSQL lokal pulih. Tidak ada provider eksternal, staging, production, commit, push, atau deploy.

## 2026-12-11 — Audit kontrak otorisasi editorial — BLOG-01/02

- PRD membedakan kemampuan penulis dan penerbit, tetapi implementasi saat ini masih memberi akses `CentralArticleResource` dan panel platform hanya kepada `platform superadmin`.
- Menambahkan permission editorial tanpa memutuskan apakah akun pusat non-superadmin boleh masuk `AdminPanelProvider` akan menghasilkan kontrak setengah jadi. Gap ini dicatat sebagai keputusan owner, bukan ditutup dengan bypass UI.
- Belum ada perubahan autentikasi/RBAC dari audit ini; URL langsung, Livewire, dan action publikasi tetap mengikuti guard superadmin yang sudah ada.
- Regresi `CentralBlogPublicTest` diulang setelah audit dan lulus **15 test / 65 assertion**.

## 2026-12-11 — Acceptance skip link publik — WEB-04/DASH-01/CHAT-01/BLOG-01

- Browser lokal menguji `/blog`, `/platform/login`, dan `/chat` pada desktop `1440×900` serta ponsel `390×844`; seluruh kombinasi merespons HTTP 200, memiliki `<main>`, dan tanpa page/console error.
- Ditemukan skip link Blog tidak bisa diklik karena `z-index: 20` berada di bawah header sticky `z-index: 50`. `resources/css/public-home.css` diperbaiki menjadi `z-index: 100`.
- Setelah `npm run build`, pointer click skip link berhasil dan fokus berpindah ke `<main>` pada desktop serta ponsel. Tidak ada deploy atau perubahan production.

## 2026-12-11 — Regresi media dan renderer setelah build — BLOG-03/04

- Suite `CentralMediaLibraryTest` dan `CentralArticleContentRendererTest` diulang setelah perubahan CSS/build dan lulus **21 test / 71 assertion**.
- Build asset tidak mengubah hasil renderer, referensi media, visibility, atau fallback embed pada pemeriksaan feature test lokal.

## 2026-12-11 — Revalidasi regresi Dashboard — DASH-01

- Menjalankan ulang `php artisan test tests/Feature/PlatformOperationsConsoleTest.php --compact` pada database test Compose lokal setelah build asset.
- Hasil: **17 test / 115 assertion lulus** dalam sekitar 80 detik; tidak ada kegagalan regresi pada snapshot, shortcut Server/AI, Detail Mitra, agenda/grid kalender, probe database/antrean, atau guard akun tenant.
- Bukti ini tetap lokal. Acceptance browser dengan sesi superadmin, sumber telemetry eksternal, staging, dan production masih terbuka.

## 2026-12-11 — Perbaikan render awal Support Desk — DASH-01/ISO-01

- Sweep panel terautentikasi menemukan HTTP 500 pada `/platform/support-desk`: tiket pertama berasal dari daftar ringan tanpa relasi `replies`, sementara lazy loading Eloquent dinonaktifkan.
- `SupportDesk` kini memakai `loadMissing()` untuk `attachments` dan `replies` terurut sebelum render. Test khusus kasus pertama dan balasan awal ditambahkan agar alur tanpa `selectedTicketId` tetap aman.
- Verifikasi: sweep halaman `PlatformPanelAuthedSmokeTest` lulus **5 test / 48 assertion**; regresi penuh `PlatformOperationsConsoleTest` lulus **18 test / 118 assertion**; lint PHP lulus.

## 2026-12-11 — Verifikasi perpindahan konteks Broadcast WA — ISO-01/MSG-01

- Menambahkan regresi worker ketika konteks tenant lama masih aktif: `BroadcastWaJob` harus berpindah ke tenant yang ada di payload sebelum mengambil broadcast, lalu mengakhiri konteksnya setelah selesai.
- Suite `NotifDispatcherTest` lulus **14 test / 73 assertion**, termasuk payload/log recipient, broadcast tenant lain, OTP, dan pembersihan konteks worker.
- Tidak ada kanal WhatsApp eksternal yang diaktifkan; pemeriksaan menggunakan fake gateway/HTTP lokal.

## 2026-12-11 — Revalidasi komunikasi pusat dan tenant — ISO-01/MSG-01

- `PlatformCommunicationPostgresTest` lulus **2 test / 4 assertion** pada PostgreSQL lokal.
- Pengumuman hanya menampilkan scope tenant yang benar dan tiket tenant hanya memuat balasan publik miliknya; catatan internal serta tiket tenant lain tetap tersaring.

## 2026-12-11 — Revalidasi cache tenant non-AI — ISO-01

- Suite `EmbedWidgetTest`, `PublicDirectoryApiTest`, dan `SuratIzinSantriServiceTest` lulus **8 test / 40 assertion**.
- Key widget, direktori publik, dan PDF surat izin tetap membawa identitas tenant; pemeriksaan tidak mengubah cache pusat AI atau service worker browser.

## 2026-12-11 — Revalidasi inbox notifikasi akun — ISO-01/MSG-01

- `AkunNotifikasiTest` lulus **7 test / 21 assertion**.
- Target email yang sama pada tenant berbeda tetap terpisah, dan pembacaan inbox tidak mengubah status baca tenant lain.

## 2026-12-11 — Verifikasi perpindahan konteks OTP — ISO-01

- Menambahkan regresi `SendPesertaOtpJob` ketika worker masih berada pada tenant B; payload tenant A harus memilih template A, merender dalam konteks A, lalu membersihkan tenancy.
- `NotifDispatcherTest` penuh setelah penambahan ini lulus **15 test / 83 assertion**. Provider WA tetap dimock dan kode OTP tidak dicetak.

## 2026-12-11 — Verifikasi konteks job WA AI — ISO-01/CHAT-01

- Menambahkan regresi `ProsesPesanWaJob` saat worker diawali konteks tenant B; pesan payload tenant A diproses di tenant A dan konteks dibersihkan setelah job.
- Suite `AiWaIntentWaliTest` penuh lulus **12 test / 114 assertion**, mencakup intent, verifikasi wali, idempotensi retry, isolasi tenant, dan perpindahan konteks job.
- WAHA/provider tetap memakai HTTP fake lokal; tidak ada pengiriman eksternal.

## 2026-12-11 — Revalidasi REG-01 provisioning lokal

- Suite `PlatformInstitutionLeadTest` dan `ProvisioningRegressionTest` lulus **13 test / 63 assertion** pada PostgreSQL lokal.
- Cakupan meliputi hash password, token latest-only/expired/resend, konflik email, idempotensi aktivasi, akses resource, dan perhitungan modul core saat provisioning.
- Database tenant nyata, provider email/queue produksi, SOP penerimaan, dan tenant pilot tetap terbuka.

## 2026-12-11 — Regresi lintas vertical slice terbaru

- Menjalankan gabungan `CentralArticleContentRendererTest`, `CentralBlogPublicTest`, `CentralMediaLibraryTest`, `CentralChatTest`, `PlatformIncidentTest`, `PlatformVisitTest`, `PlatformInstitutionLeadTest`, `TenantResourceTest`, `PlatformOperationsConsoleTest`, dan `PlatformMaintenanceWindowTest`.
- Hasil: **99 test / 519 assertion lulus** pada PostgreSQL lokal; mencakup Blog/Media, Live Chat, Dashboard/Support Desk, Insiden, Pendampingan, REG-01, Detail Mitra, dan MSG-01.
- Hasil ini belum menutup browser authenticated, provider eksternal, staging, production, atau keputusan owner.

## 2026-12-11 — Audit prasyarat browser authenticated — DASH-01/BLOG-02/CHAT-01

- `scripts/start-local.ps1` menyediakan server test pada database `pesantren_test_asrama_solo` dan opsi `-CreateSuperAdmin`; login superadmin lokal tetap meminta MFA satu kali.
- Acceptance browser authenticated belum dijalankan karena sesi MFA tidak tersedia. Tidak ada kredensial atau kode autentikasi yang dibaca dari log, tidak ada bypass ditambahkan, dan tidak ada database production yang disentuh.

## 2026-12-11 — Draf Blog Pusat boleh disimpan parsial — BLOG-01/02

- PRD meminta editor dapat menyimpan draf meski isi belum lengkap. Form Blog Pusat sebelumnya masih mewajibkan judul, slug, dan isi untuk semua status.
- Field judul, slug, dan isi kini hanya wajib untuk status `published` atau `scheduled`; migration `2026_12_11_000014_allow_incomplete_central_drafts` membuat kolom publik dapat nullable sehingga draf tanpa judul/slug/isi bisa disimpan tanpa menjadi artikel publik.
- Regresi draf parsial, validasi artikel terbit, notifikasi waktu simpan, dan peringatan perubahan belum tersimpan lulus **3 test / 18 assertion**; `CentralBlogPublicTest` penuh lulus **18 test / 83 assertion**.
- Migration diterapkan pada database test lokal `pesantren_test_asrama_solo`; tidak ada perubahan production, commit, push, atau deploy.

## 2026-12-11 — Guard waktu jadwal Blog Pusat — BLOG-01/02

- Status `scheduled` pada editor kini mewajibkan waktu masa depan; server-side guard menolak waktu lampau atau kosong dan tidak lagi menggantinya dengan `now()`.
- Status `published` tetap boleh memakai waktu sekarang ketika `published_at` kosong. Waktu jadwal masa depan dipertahankan apa adanya.
- Regresi terarah lulus **1 test / 10 assertion**; `CentralBlogPublicTest` penuh terbaru lulus **19 test / 93 assertion**.

## 2026-12-11 — Autosave draf Blog Pusat — BLOG-01/02

- Field judul, slug, ringkasan, isi RichEditor, meta title, meta description, dan alt text pada halaman Edit memakai `live(debounce)`; perubahan memanggil `EditCentralArticle::autosave` setelah jeda dan tidak melakukan redirect.
- Status UI menampilkan `Menyimpan…`, waktu `Draf tersimpan pukul …`, atau pesan gagal dan tetap menyediakan tombol Simpan manual. Halaman Create tidak melakukan autosave agar tidak membuat banyak artikel kosong.
- Autosave memakai guard akses, validasi, concurrency token, sinkronisasi referensi media, dan tenant/central boundary yang sama dengan simpan manual.
- Regresi autosave terarah lulus **1 test / 6 assertion** dan kontrak status render lulus **1 test / 3 assertion**; `CentralBlogPublicTest` penuh terbaru lulus **21 test / 102 assertion**.

## 2026-12-11 — Fail-closed notifikasi push dan payload queue lintas-tenant — ISO-01

- `PushNotificationService` kini berhenti tanpa efek bila dipanggil tanpa konteks tenant atau dengan `User` yang berasal dari tenant berbeda; guard berlaku pada pengecekan subscription dan pengiriman.
- `WebPushTest` penuh lulus **8 test / 15 assertion**, termasuk dua skenario fail-closed tersebut.
- `NotifikasiServiceTest` diperkuat menjadi fixture tenant unik dan cleanup database tenant setelah test. Broadcast A/B kini diuji membawa pasangan `broadcastId`–`tenantId` yang benar dan queue `broadcast`; suite penuh lulus **4 test / 16 assertion**.
- Provider Web Push/WhatsApp tetap tidak dipanggil nyata dalam regresi; staging, production, dan matriks non-AI lainnya masih terbuka.

## 2026-12-11 — Named limiter Live Chat antar-operasi — CHAT-01

- Route Live Chat Pusat tidak lagi memakai throttle numerik bawaan yang berbagi signature `host + IP` antar-route. Named limiter sekarang memisahkan bucket `session`, `status`, `message`, dan `handoff` dengan batas tetap 30, 60, 30, dan 10 per menit.
- Kunci lokal memakai nama operasi + host pusat + IP. Ini menutup saling-gerus antar-operasi tanpa mengaktifkan provider AI, knowledge baru, atau kanal eksternal; kebijakan key/burst produksi dan trusted proxy masih menunggu review owner.
- Regresi baru menolak status ke-61 dan memakai IP yang sama untuk 30 session, 30 message, lalu handoff; seluruhnya lulus. `CentralChatTest` penuh lulus **22 test / 269 assertion**.
- PHP lint untuk provider, route, dan test lulus. Tidak ada Docker, provider eksternal, commit, push, atau deploy.

## 2026-12-11 — Antrean Live Chat pada dashboard pusat — DASH-01/CHAT-01

- `PlatformOperationsSnapshot` kini membaca conversation berstatus `handoff` dari koneksi pusat dan mengirim jumlah antrean serta `handoff_at` tertua sebagai metrik baca-saja. Jika tabel chat belum tersedia, snapshot tetap fail-closed sebagai data belum tersedia.
- Widget `/platform` menampilkan panel **Antrean Live Chat** dengan jumlah chat menunggu, waktu tunggu tertua, tautan ke inbox Customer Service, dan penjelasan bahwa angka tersebut belum menetapkan SLA.
- `PlatformOperationsConsoleTest` penuh lulus **19 test / 125 assertion**, termasuk urutan handoff tertua dan render widget. Tidak ada provider AI, delivery channel, atau telemetry eksternal yang diaktifkan.
- PHP lint file snapshot, widget, view, dan test lulus. Tidak ada commit, push, atau deploy.

## 2026-12-11 — Regresi gabungan Chat dan Dashboard terbaru — DASH-01/CHAT-01

- Menjalankan `CentralChatTest` dan `PlatformOperationsConsoleTest` bersama-sama pada PostgreSQL lokal setelah named limiter dan panel antrean Chat ditambahkan.
- Hasil: **41 test / 394 assertion lulus**. Cakupan meliputi consent/HMAC/PII/handoff/inbox/unread, batas limiter empat operasi, snapshot dashboard, maintenance, agenda, Detail Mitra, probe Database/Antrean, panel antrean Chat, dan boundary akun tenant.
- Provider AI, kanal notifikasi, telemetry eksternal, browser superadmin, staging, production, commit, push, dan deploy tetap tidak dijalankan.

## 2026-12-11 — Guard preview reminder pemeliharaan — MSG-01

- Menambahkan regresi yang memastikan preview jadwal menghitung slot H-24 dan H-1 dari `starts_at`.
- Preview tetap mengembalikan `delivery_enabled = false`; belum ada email, WhatsApp, push, queue, atau scheduler otomatis yang dipanggil.
- `PlatformMaintenanceWindowTest` terbaru lulus **8 test / 21 assertion**. Keputusan kanal, consent, fallback, dan runtime scheduler tetap menunggu owner.

## 2026-12-11 — Dashboard fail-closed saat migration insiden belum tersedia — DASH-01/OPS-01-UJI

- `PlatformOperationsSnapshot` kini memeriksa keberadaan tabel `platform_incidents` sebelum membaca insiden aktif/riwayat pulih dan mengembalikan daftar kosong bila migration belum tersedia atau query gagal.
- Perubahan ini menjaga `/platform` tetap dapat menampilkan metrik lain tanpa menganggap data insiden sebagai kondisi sehat.
- Regresi `PlatformIncidentTest` + `PlatformOperationsConsoleTest` lulus **22 test / 145 assertion**. Tidak ada provider eksternal, Docker, commit, push, atau deploy.

## 2026-12-11 — Matriks isolasi lintas permukaan — ISO-01

- Menjalankan gabungan `PlatformExportIsolationTest`, `TenantAiChatIsolationTest`, `AiIngestRagTest`, `NotifDispatcherTest`, `WebPushTest`, `EmbedWidgetTest`, `PublicDirectoryApiTest`, dan `SuratIzinSantriServiceTest`.
- Hasil: **46 test / 196 assertion lulus** pada PostgreSQL lokal, mencakup export/report, knowledge tenant A/B, prompt/cache publik, queue notifikasi, Web Push, direktori publik, dan boundary media/izin.
- `CentralChatTest` tetap diverifikasi terpisah dengan **22 test / 269 assertion**; provider AI/WA/Web Push tetap fake atau no-op. Browser authenticated, staging, production, dan tenant pilot masih terbuka.

## 2026-12-11 — Checklist keputusan owner terpusat — PRD planning

- Menambahkan checklist review di `docs/development/PRD-DASHBOARD-MODULE-PLAN.md` dengan ID keputusan untuk metrik dashboard, RBAC Blog, kebijakan media, provider embed, knowledge/retensi/operasional Chat, kanal Notifikasi, tenant pilot, dan release gate.
- Checklist tidak mengaktifkan default atau provider; setiap pilihan masih berstatus `owner review` dan akan dipetakan ke modul serta acceptance test setelah disetujui.

## 2026-12-11 — Preview reminder dan registrasi media idempoten — MSG-01/BLOG-03/04

- Preview Pemeliharaan Platform sekarang menampilkan waktu pengingat H-24 dan H-1 secara eksplisit; label delivery tetap menyatakan belum aktif sampai keputusan kanal disetujui.
- Registrasi path media pusat kini melakukan deduplikasi dalam batch dan idempotensi terhadap path yang sudah terdaftar, termasuk perlindungan race sederhana; file fisik yang sudah terdaftar tidak ikut terhapus. Path yang pernah di-soft-delete meminta unggah ulang agar tidak menghidupkan kembali referensi lama secara diam-diam.
- Pemeriksaan gabungan `CentralMediaLibraryTest` + `PlatformMaintenanceWindowTest` lulus **26 test / 88 assertion**. Hitungan terbaru masing-masing adalah `CentralMediaLibraryTest` **17 test / 62 assertion** dan `PlatformMaintenanceWindowTest` **9 test / 26 assertion**.
- Tidak ada provider eksternal, delivery channel, commit, push, atau deploy. Keputusan owner untuk kebijakan media dan kanal notifikasi tetap terbuka.

## 2026-12-11 — Audit retry registrasi media per berkas — BLOG-03/04

- FilePond/Filament sudah menyediakan retry pada kegagalan transport upload. Itu berbeda dari retry registrasi server setelah path temporary diterima tetapi belum menjadi `CentralMediaFile`.
- Setelah hardening idempotensi, pengiriman ulang path aktif yang sama aman dan tidak menggandakan row atau menghapus file pemilik pertama. Namun belum ada token/status retry per berkas untuk membedakan file gagal, file sukses, dan path yang sudah kedaluwarsa.
- Retry UI belum diaktifkan karena pengulangan path lama dapat membentuk row duplikat, menghapus file valid saat race, atau masuk loop untuk kegagalan MIME/ukuran. Kontrak yang masih diperlukan: retry hanya item gagal, tepat satu row saat sukses, path kedaluwarsa meminta unggah ulang, dan cleanup mengikuti kebijakan scanning/retensi.
- Tidak ada patch produksi tambahan pada audit ini; keputusan `DEC-MEDIA-POLICY` tetap menjadi prasyarat untuk retry registrasi penuh.

## 2026-12-11 — Fallback tautan embed publik — BLOG-03/04

- Embed YouTube/Vimeo yang valid kini tetap menampilkan tautan **Buka video di penyedia** di bawah iframe, sehingga pembaca memiliki jalan keluar ketika provider menghapus video atau iframe gagal dimuat.
- URL HTTP(S) yang tidak didukung menampilkan pesan keterbatasan sekaligus tautan aman tanpa membuat iframe. `javascript:`, `data:`, URL rusak, dan HTML bebas tetap tidak diteruskan.
- `CentralArticleContentRendererTest` lulus **5 test / 17 assertion**; regresi gabungan `CentralMediaLibraryTest` + renderer lulus **22 test / 79 assertion** pada PostgreSQL lokal.
- Tidak ada provider baru yang diaktifkan; daftar provider final dan Google Maps tetap menunggu `DEC-EMBED-PROVIDER`.

## 2026-12-11 — Audit timeout handoff Live Chat — CHAT-01

- `CentralChatService::refreshHandoffTimeout()` mengaktifkan kembali AI setelah `handoff_timeout_minutes` (default 60) saat session/status/pesan berikutnya diproses, melepas `handoff_at`, dan menulis pesan sistem permintaan maaf satu kali. `CentralChatTest::test_handoff_otomatis_kembali_ke_ai_setelah_satu_jam` lulus sebagai bukti request-time timeout.
- Percakapan dan pesan asli tetap tersimpan, tetapi status berubah menjadi `ai` sehingga tidak lagi muncul pada antrean handoff standar. PRD menyebut pertanyaan tetap di antrean; perlu keputusan apakah maksudnya riwayat yang dapat dibuka atau antrean follow-up terpisah.
- Tidak menambahkan migrasi atau scheduler sebelum keputusan `DEC-CHAT-OPS`; mengubah status queue tanpa definisi follow-up dapat menyembunyikan pekerjaan dari petugas atau menggandakan antrean.

## 2026-12-11 — Guard waktu mulai pemeliharaan — MSG-01

- `PlatformMaintenanceService::schedule()` sekarang menolak pengumuman jika `starts_at` sudah lewat atau tepat saat ini. `DateTimePicker` juga memberi batas minimum waktu saat ini, tetapi service tetap menjadi enforcement server-side untuk action/Livewire/URL langsung.
- Regresi baru `PlatformMaintenanceWindowTest::test_pengumuman_menolak_waktu_mulai_yang_sudah_lewat_server_side` lulus. Suite maintenance terbaru lulus **10 test / 27 assertion**.
- Tidak ada perubahan pada delivery channel, scheduler pengiriman, atau consent; reminder tetap hanya dihitung/ditampilkan sebagai preview.

## 2026-12-11 — Urutan prioritas kondisi mitra — DASH-01

- Audit menemukan chained sort pada snapshot melakukan `sortByDesc('highest_impact')` lalu `sortBy('name')`, sehingga urutan nama dapat mengalahkan prioritas dampak.
- Snapshot kini memakai comparator tunggal: dampak `critical → high → medium → low → none`, lalu nama sebagai tie-breaker. Tidak ada sumber metrik baru atau perubahan isolasi tenant.
- `PlatformOperationsConsoleTest` penuh lulus **20 test / 134 assertion**; gabungan terbaru dengan `PlatformMaintenanceWindowTest` menjadi **30 test / 161 assertion**.
- PHP lint file snapshot dan test lulus. Tidak ada Docker, provider eksternal, commit, push, atau deploy.

## 2026-12-11 — Guard timeout setelah takeover petugas — CHAT-01

- `CentralChatService::refreshHandoffTimeout()` sekarang hanya mengaktifkan AI kembali bila handoff belum memiliki `assigned_to_user_id`; percakapan yang sudah diambil petugas tetap berada pada status handoff.
- Regresi baru memastikan status, assignment, dan tidak adanya pesan sistem timeout tetap terjaga setelah melewati 60 menit. Ini langsung menutup risiko balasan AI berjalan saat petugas sedang melayani.
- `CentralChatTest` penuh lulus **23 test / 272 assertion**; lint service dan test lulus. Tidak ada provider AI, migrasi, Docker, commit, push, atau deploy.

## 2026-12-11 — Regresi gabungan Chat dan Dashboard setelah guard takeover — CHAT-01/DASH-01

- `CentralChatTest` + `PlatformOperationsConsoleTest` lulus bersama **43 test / 400 assertion** pada PostgreSQL lokal.
- Cakupan gabungan mempertahankan consent/HMAC/PII, limiter empat operasi, inbox/assignment/unread, guard timeout takeover, snapshot dashboard, maintenance, agenda, Detail Mitra, dan boundary akun tenant.
- Gap follow-up queue setelah timeout tanpa takeover, browser authenticated, provider eksternal, staging, production, commit, push, dan deploy tetap terbuka.

## 2026-12-11 — Antrean follow-up setelah timeout Live Chat — CHAT-01/DASH-01

- Timeout tanpa takeover kini menandai metadata `follow_up_pending` sambil mempertahankan status `ai`, sehingga AI tetap dapat menjawab dan pertanyaan tetap masuk antrean Customer Service.
- Inbox mengurutkan follow-up bersama handoff lama, menampilkan status `AI aktif · perlu tindak lanjut`, dan mengizinkan petugas mengambilnya; assignment/close/reopen/return-to-AI membersihkan penanda tersebut.
- Snapshot dashboard menghitung handoff dan follow-up sebagai antrean baca-saja. Metadata lama tetap dipertahankan dan tidak ada migrasi baru.
- `CentralChatTest` penuh lulus **24 test / 283 assertion**; gabungan Chat + Dashboard lulus **44 test / 411 assertion**. Provider AI tetap default OFF.

## 2026-12-11 — Hindari perhitungan kendala tenant ganda — DASH-01

- Snapshot dashboard kini memakai satu hasil `getActiveIssues()` untuk membentuk daftar kendala dan `highest_impact`; sebelumnya dua jalur itu menghitung query tiket/kunjungan yang sama secara berulang untuk setiap tenant.
- Urutan dampak tetap `critical → high → medium → low → none`, sehingga optimasi tidak mengubah output atau batas tenant.
- `PlatformOperationsConsoleTest` penuh lulus **20 test / 134 assertion**; lint snapshot lulus.

## 2026-12-11 — Fokus kembali setelah panel dashboard ditutup — DASH-01/WEB-04

- Panel Detail Mitra dan Detail Kunjungan sekarang menyimpan elemen pemicu, memfokuskan tombol Tutup saat panel terbuka, dan mengembalikan fokus ke pemicu saat ditutup atau Escape ditekan.
- Pemicu agenda yang dapat diakses keyboard (Enter/Space) memakai jalur buka yang sama dengan klik; tidak ada perubahan data atau lifecycle jadwal.
- `PlatformOperationsConsoleTest` penuh lulus **20 test / 134 assertion**; regresi render terarah untuk kontrak fokus lulus **1 test / 24 assertion**.

## 2026-12-11 — Pakai relasi kunjungan yang sudah eager-loaded — DASH-01

- `Tenant::getActiveIssues()` kini memakai relasi `visitSchedules` yang sudah dimuat snapshot saat tersedia; pemanggil lain tetap memakai query fallback normal.
- Ini menghindari query jadwal kedua per tenant ketika dashboard membentuk kendala dan dampak tertinggi.
- `PlatformOperationsConsoleTest` penuh lulus **20 test / 134 assertion**; lint `Tenant.php` lulus.

## 2026-12-11 — State memuat dan gagal pada tabel kondisi mitra — DASH-01

- Snapshot dashboard sekarang membedakan sumber data kondisi mitra yang tersedia dan gagal dibaca; kegagalan ditampilkan sebagai state fail-closed, bukan tabel kosong yang dapat disalahartikan sebagai tidak ada kendala.
- View menampilkan state memuat yang live-region, state data kosong, dan state sumber data gagal tanpa mengubah query, izin, atau batas tenant.
- `PlatformOperationsConsoleTest` penuh lulus **20 test / 135 assertion**; gabungan dengan `PlatformMaintenanceWindowTest` menjadi **30 test / 162 assertion**. Tidak ada Docker, provider eksternal, commit, push, atau deploy.

## 2026-12-11 — Audit gate keputusan sebelum irisan berikutnya — PRD Dashboard

- Snapshot dashboard, tabel kondisi mitra, antrean Chat, maintenance context, dan boundary superadmin pusat sudah diperiksa ulang setelah regresi terakhir; tidak ada sumber metrik host/AI yang boleh diisi sebelum `DEC-DASH-METRICS` menetapkan provider, satuan, timestamp, dan stale state.
- Irisan teknis yang masih dapat dikembangkan tanpa keputusan owner sudah dicatat dan diuji. Irisan berikutnya yang mengubah perilaku produk—RBAC editorial, retry/retensi/scanning media, provider embed, knowledge/retensi/SLA Chat, serta delivery notifikasi—menunggu keputusan masing-masing.
- Status checklist tetap **45/51 selesai (88,2%)**, **4 in_progress**, **1 pending owner review**, dan **1 blocked** pada Kanban Site karena source workflow belum memiliki binding repository. Gate browser authenticated, staging, production, serta tenant pilot tetap belum terverifikasi; tidak ada commit, push, atau deploy.

## 2026-12-11 — Acceptance aksesibilitas login dan katalog modul — WEB-04/DASH-01

- Halaman login platform sekarang memiliki skip link `#main` dan `<main tabindex="-1">`; `PanelSmokeTest` lulus **5 test / 11 assertion**.
- Layout katalog modul publik kini memakai skip link dan target utama yang sama. Kontrak `PublicLandingAccessibilityContractTest` lulus **1 test / 43 assertion**; dead CSS `.landing-module-card` yang tidak lagi dipakai landing page dibersihkan.
- Smoke Playwright lokal pada server `127.0.0.1:8000` memeriksa **14 route × 2 viewport = 28 pemeriksaan** (14 desktop dan 14 mobile), termasuk login platform dan katalog `core/cms/ai`; HTTP 200, fokus keyboard sesuai target, dan console error kosong. Skrip `tools/browser_mvp_smoke.py` kini mendukung `BROWSER_MVP_BASE_URL` dan route publik yang berlaku.
- Build Vite lulus **801 modules transformed**. Sesi dashboard terautentikasi, editor Filament, upload, staging, dan production tetap belum diverifikasi.

## 2026-12-11 — Durasi antrean Live Chat terukur — CHAT-01/DASH-01

- `PlatformOperationsSnapshot` kini mengirim `oldest_wait_seconds` untuk antrean handoff/follow-up aktif. Nilai dihitung dari `handoff_at`, dibatasi minimal nol, dan tetap `null` bila sumber Chat belum tersedia; tidak ada target SLA yang ditebak.
- Widget dashboard menampilkan durasi antrean terlama dalam menit/jam, sedangkan inbox Live Chat menampilkan durasi aktif per percakapan yang masih menunggu atau perlu tindak lanjut.
- Regresi terarah lulus **1 test / 11 assertion**, suite `PlatformOperationsConsoleTest` penuh lulus **20 test / 139 assertion**, dan gabungan maintenance + console lulus **30 test / 166 assertion**. Verifikasi provider eksternal, target SLA, browser dashboard terautentikasi, staging, dan production tetap terbuka.

## 2026-12-11: Keputusan RBAC Blog Pusat

- Pemilik produk memilih model akun pusat berizin. Admin platform dapat mengatur role dan izin Blog Pusat.
- Permission minimum yang akan diimplementasikan adalah `central_blog.write`, `central_blog.preview`, dan `central_blog.publish`. Superadmin platform tetap memiliki akses penuh; admin tenant tidak mendapat akses Blog Pusat.
- Implementasi panel access, policy, action, Livewire, URL, dan matriks uji penulis/pembaca preview/penerbit belum dimulai karena keputusan ini baru ditetapkan.

## 2026-12-11: Keputusan jenis media Blog Pusat

- Pemilik produk memilih gambar, PDF, audio, dan video sebagai jenis media yang boleh diunggah ke Blog Pusat.
- Batas ukuran per jenis, kuota, scanning, retensi, pembersihan orphan, dan durasi audio/video belum diputuskan. Belum ada perubahan kode sebelum batas tersebut ditetapkan.

## 2026-12-11: Sinkronisasi putusan produk sebelumnya

- Putusan produk sebelumnya dicatat sebagai acuan normatif pada `docs/development/OWNER-DECISIONS.md`.
- PRD dan rencana modul kini menandai sebagai sudah diputuskan: urutan pintasan dan prioritas tabel dashboard, rentang grafik 24 jam/7 hari/30 hari, akun aktif lima menit, scope Chat publik dari pengetahuan resmi platform, timeout Chat satu jam dengan tindak lanjut, embed YouTube dan Google Maps, kanal notifikasi kotak masuk + WhatsApp, push untuk perangkat berizin, serta aturan isolasi tenant dan akses server-side.
- Daftar keputusan tidak lagi menanyakan ulang provider embed, sumber knowledge publik, kanal bawaan notifikasi, atau perilaku timeout Chat. Detail implementasi yang tetap terbuka dipisahkan dari keputusan produk.
- Status checklist tidak berubah: **45/51 selesai (88,2%)**. Keputusan baru mempersempit gap, tetapi belum menutup implementasi RBAC Blog, batas lifecycle media, adapter metrik, retensi/operasi Chat, delivery notifikasi, pilot, atau acceptance runtime.

## 2026-12-11: Batas ukuran gambar Blog Pusat

- Pemilik produk menetapkan batas maksimum gambar Blog Pusat sebesar **20 MB per file**.
- Batas PDF, audio, video, kuota media, scanning, retensi, pembersihan orphan, dan durasi audio/video masih menunggu keputusan.

## 2026-12-11: Batas ukuran PDF Blog Pusat

- Pemilik produk menetapkan batas maksimum PDF Blog Pusat sebesar **50 MB per file**.
- Batas audio dan video, kuota media, scanning, retensi, pembersihan orphan, dan durasi audio/video masih menunggu keputusan.

## 2026-12-11: Batas ukuran audio Blog Pusat

- Pemilik produk menetapkan batas maksimum audio Blog Pusat sebesar **100 MB per file**.
- Batas video, kuota media, scanning, retensi, pembersihan orphan, dan durasi audio/video masih menunggu keputusan.

## 2026-12-11: Batas ukuran video Blog Pusat

- Pemilik produk menetapkan batas maksimum video Blog Pusat sebesar **1 GB per file**.
- Semua batas ukuran per jenis media kini sudah ditetapkan. Kuota media, scanning, retensi, pembersihan orphan, dan durasi audio/video masih menunggu keputusan.

## 2026-12-11: Kuota Pustaka Media Blog Pusat

- Pemilik produk menetapkan kuota total Pustaka Media Blog Pusat sebesar **100 GB**.
- Perilaku saat kuota mendekati atau mencapai batas, scanning, retensi, pembersihan orphan, dan durasi audio/video masih menunggu keputusan.

## 2026-12-11: Scanning media Blog Pusat

- Pemilik produk memilih scanning antivirus berjalan di latar belakang setelah upload.
- Status media selama scanning, retensi, pembersihan orphan, dan durasi audio/video masih menunggu keputusan.

## 2026-12-11: Penggunaan media selama scanning

- Media yang masih dalam proses scanning boleh dipratinjau dan disisipkan ke artikel.
- Media tersebut belum boleh diterbitkan sampai scanning selesai dengan hasil yang diizinkan.

## 2026-12-11: Retensi media orphan Blog Pusat

- Pemilik produk menetapkan media yang tidak dirujuk artikel disimpan selama **30 hari** sebelum dapat dibersihkan.
- Media yang masih dirujuk artikel tidak termasuk orphan dan tetap memerlukan kebijakan retensi terpisah.

## 2026-12-11: Durasi audio Blog Pusat

- Pemilik produk menetapkan durasi maksimum audio Blog Pusat sebesar **60 menit per file**.
- Durasi video dan retensi media yang masih dirujuk masih menunggu keputusan.

## 2026-12-11: Durasi video Blog Pusat

- Pemilik produk menetapkan durasi maksimum video Blog Pusat sebesar **120 menit per file**.
- Semua batas ukuran dan durasi media kini sudah ditetapkan. Media yang dipakai artikel publik tetap tersedia selama masih dirujuk. Perilaku saat kuota penuh masih menunggu keputusan.

## 2026-12-11: Cleanup saat kuota media penuh

- Pemilik produk memilih sistem otomatis membersihkan media orphan yang sudah melewati masa simpan 30 hari saat kuota Pustaka Media 100 GB tercapai.
- Jika kapasitas tetap penuh setelah cleanup, sistem menampilkan notifikasi untuk meng-upgrade tier server.
- Superadmin Platform menyetujui dan mengajukan upgrade melalui SOP ke pihak kantor. Upgrade dilakukan di luar aplikasi; setelah tier naik, Superadmin dapat mengatur penambahan kuota di platform.

## 2026-12-11: Retensi chat guest

- Pemilik produk menetapkan chat guest disimpan selama **30 hari**.
- Setelah 30 hari, chat guest dianonimkan dan statistik agregat tetap disimpan.
- Transcript handoff disamakan: disimpan **30 hari**, lalu dianonimkan dengan statistik agregat tetap disimpan.
- Data audit Chat disimpan selama **1 tahun**.

## 2026-12-11: Jam layanan Customer Service

- Jam layanan petugas Customer Service ditetapkan Senin–Jumat, **08.00–17.00 WIB**.
- AI Live Chat tetap tersedia **24 jam setiap hari**.
- SLA respons pertama petugas ditetapkan maksimal **15 menit** selama jam layanan.
- Pemilik utama antrean ditetapkan **Admin khusus Customer Service**.

## 2026-12-11: Statistik respons Customer Service

- Untuk tahap awal, statistik respons digunakan sebagai bahan evaluasi dan eskalasi otomatis WhatsApp + tiket internal berjalan saat SLA terlewati.
- Statistik mencakup chat masuk, chat yang mendapat respons, waktu respons pertama, kepatuhan SLA 15 menit, chat belum terjawab, dan perbandingan per Admin Customer Service.
- Laporan statistik respons dibuat secara **bulanan**.
- Bentuk visualisasi statistik masih menunggu keputusan.

## 2026-12-11: Putusan batch operasional dan acceptance

- Kanal eskalasi setelah SLA 15 menit: WhatsApp dan tiket internal otomatis.
- Laporan statistik bulanan: tabel, grafik, ringkasan angka, serta ekspor PDF dan Excel.
- Provider AI pusat: endpoint kompatibel yang dapat dikonfigurasi.
- Metrik CPU/RAM/storage host: sumber host/Docker, refresh satu menit.
- Maskot Live Chat: maskot animasi khusus.
- Kegagalan WhatsApp: hanya dicatat, tanpa retry atau fallback otomatis.
- Log pengiriman notifikasi: retensi satu tahun. Pengirim broadcast pusat: Admin platform dan Superadmin.
- Pilot: Asy-Syifaa. Provider email aktivasi: SMTP Hostinger.
- Acceptance: local Docker, staging, lalu production setelah persetujuan eksplisit.
- Review owner kini ditutup. Status checklist menjadi **46/51 task, 90,2%**. Lima task tersisa tetap berupa implementasi modul, adapter, scheduler, policy, browser acceptance, staging, dan production.
- Sisa CHAT-01: approval/audit knowledge, provider runtime, aset maskot animasi, monitoring host/Docker, acceptance browser, dan verifikasi staging/production. Scheduler anonymization 30 hari sudah diimplementasikan dan diuji. Sisa WhatsApp runtime adalah konfigurasi target/webhook platform per lingkungan.

## 2026-12-11 — Retensi dan anonymization Live Chat — CHAT-01/ISO-01

- `CentralChatRetentionService` menganonimkan percakapan pusat dan seluruh pesan yang lebih tua dari 30 hari, tanpa menghapus statistik agregat.
- Anonymization bersifat idempoten, menghapus identitas sesi/user/assignment, mempertahankan metadata eskalasi yang aman, menutup percakapan, dan tidak menyalin isi chat ke log baru.
- Command `platform:chat-anonymize` dijadwalkan harian pukul 02.45; command gagal secara eksplisit bila proses database bermasalah.
- Pemeriksaan yang dijalankan: `CentralChatRetentionTest` **2 test / 16 assertion** lulus, termasuk statistik agregat tetap tersedia, chat baru tidak tersentuh, dan eksekusi ulang tidak menggandakan perubahan.
- Sisa CHAT-01: UI/policy operator knowledge, provider runtime, aset maskot animasi, monitoring host/Docker, acceptance browser, dan verifikasi staging/production.

## 2026-12-11 — Korpus knowledge resmi platform — CHAT-01/ISO-01

- Korpus pusat dipisahkan dari `AiKnowledgeSource` tenant melalui `platform_knowledge_sources` dan `platform_knowledge_audits` pada koneksi central.
- `PlatformKnowledgeApprovalService` menyediakan draft, submit, approval dengan separation of duties, reject wajib alasan, revisi berversi, dan revoke.
- `PlatformKnowledgeRetriever` hanya mengambil status `approved`, membatasi context, serta mengembalikan ID dan versi sumber untuk metadata/audit chat. Draft, pending, rejected, dan revoked tidak masuk ke Chat publik.
- Pemeriksaan yang dijalankan: `PlatformKnowledgeApprovalTest` **3 test / 15 assertion**, `CentralChatTest` **24 test / 283 assertion**, dan `CentralChatRetentionTest` **2 test / 16 assertion** lulus.
- Sisa irisan: UI operator/policy permission, provider runtime/endpoint produksi, browser acceptance penuh, monitoring Docker, staging, dan production.

## 2026-12-11 — Statistik respons dan eskalasi SLA Live Chat — CHAT-01/DASH-01

- Halaman pusat `PlatformChatResponseStatistics` tersedia di `/platform` sebagai **Statistik Respons CS**, dengan filter bulan dalam WIB.
- Statistik membaca percakapan pusat yang dibuat pada periode terpilih dan menampilkan chat masuk, mendapat respons, belum terjawab, respons pertama, kepatuhan SLA, rata-rata waktu respons, serta perbandingan per Admin Customer Service.
- SLA dihitung 15 menit layanan, Senin–Jumat 08.00–17.00 WIB; batas bulan dikonversi ke timezone database agar tidak bergeser saat penyimpanan UTC.
- Laporan menyediakan ekspor Excel-compatible CSV dan PDF bila DomPDF tersedia; bila library PDF belum tersedia, unduhan HTML siap cetak menjadi fallback yang jujur.
- Scheduler `platform:chat-sla-escalate` berjalan tiap menit dan membuat satu tiket internal idempoten untuk percakapan yang melewati SLA. Tiket guest pusat tidak dipaksa memiliki tenant dan tampil sebagai `Pusat / Live Chat Tamu` di Support Desk.
- Adapter WhatsApp platform mencatat `sent`, `failed`, atau `not_configured` tanpa retry/fallback otomatis. Target dan webhook harus dikonfigurasi eksplisit; isi chat tidak disimpan di log. Scheduler `platform:chat-notification-prune` menghapus log lebih tua dari satu tahun.
- Pemeriksaan yang dijalankan: `CentralChatResponseStatisticsTest` **2 test / 16 assertion** dan `CentralChatSlaEscalationTest` **3 test / 18 assertion** lulus; lint PHP untuk service, page, command, model, dan migration lulus.
- Sisa CHAT-01: penetapan role operator knowledge, provider runtime, aset maskot animasi, monitoring host/Docker, acceptance browser, dan verifikasi staging/production. Scheduler anonymization, lifecycle approval/audit knowledge, permission pusat, citation UI, dan audit append-only PostgreSQL sudah memiliki implementasi dan test lokal. Sisa WhatsApp runtime adalah konfigurasi target/webhook platform per lingkungan.

## 2026-12-11 — Delivery Pusat Notifikasi pemeliharaan — MSG-01

- Jadwal pemeliharaan kini menyimpan pilihan kanal `inbox`, `whatsapp`, dan `push` opt-in per jadwal.
- `PlatformMaintenanceDeliveryService` membuat pengumuman inbox pusat, mengirim WhatsApp ke Superadmin Mitra melalui konteks database tenant, dan mengirim push hanya ke perangkat yang memiliki subscription.
- Command `platform:maintenance-deliver` berjalan setiap menit dan memproses pengumuman, reminder H-24/H-1, dengan idempotency per jadwal/event/channel/penerima.
- Event pembatalan dan pemulihan dipicu dari resource Filament. Outcome `sent`, `failed`, `skipped`, dan `not_configured` disimpan tanpa nomor WhatsApp di log pusat serta tanpa retry/fallback otomatis.
- Pemeriksaan: `PlatformMaintenanceWindowTest` **12 test / 31 assertion**, `PlatformMaintenanceDeliveryTest` **4 test / 17 assertion**, gabungan maintenance **16 test / 48 assertion**, `PlatformOperationsConsoleTest` **20 test / 139 assertion**, scheduler command terdaftar, dan `schedule:list` menampilkan task delivery tiap menit.

## 2026-12-11 — Guard edit jadwal pemeliharaan — MSG-01

- Edit jadwal berstatus Terjadwal kini memakai `prepareScheduledAttributes()` di service. Waktu mulai dan selesai wajib tetap ada, urutan waktu tervalidasi, dan waktu mulai tidak boleh lampau.
- Regresi `PlatformMaintenanceWindowTest` lulus **12 test / 31 assertion**. Guard waktu mulai masa depan dan kewajiban waktu selesai tercakup; revision delivery dan dispatch event perubahan yang sudah ada tetap dipakai setelah penyimpanan valid.
- Regresi gabungan `PlatformMaintenanceWindowTest` + `PlatformMaintenanceDeliveryTest` lulus **16 test / 48 assertion**.

## 2026-12-11 — Guard cakupan traffic pusat — DASH-01

- Regresi `PlatformTrafficMetricsTest` kini memastikan HTML tenant tidak dihitung sebagai `site_visits` pusat; hasil tetap **2 test / 9 assertion**.
- Keputusan apakah grafik diperluas ke seluruh tenant atau dipisah menjadi seri pusat/tenant masih menunggu owner.
- Perubahan jadwal terjadwal menaikkan `delivery_revision`; reminder baru tidak tertahan oleh ledger reminder versi lama dan event perubahan tercatat terpisah.
- Sisa MSG-01: consent operasional per lingkungan, verifikasi database tenant nyata dan webhook WhatsApp, browser, Docker runtime, staging, dan production.

## 2026-12-11 — RBAC Blog Pusat — BLOG-01/02, CMS-02

- Keputusan owner opsi B diterapkan: akun pusat dapat diberi izin editorial terpisah melalui role/permission platform. `central_blog.write` mengatur create/edit/upload/media, `central_blog.preview` mengatur pratinjau draf serta media privat, dan `central_blog.publish` mengatur schedule/publish/withdraw.
- Gerbang server-side diterapkan pada `User::canAccessPanel()`, dashboard platform, `CentralArticleResource`, `CentralMediaFileResource`, action Filament, halaman Create/Edit Livewire, provider lampiran RichEditor, URL preview, dan endpoint media privat.
- `super_admin` pusat tetap memiliki akses penuh. Akun tenant, termasuk `super_admin` tenant, ditolak oleh pemeriksaan `tenant_id === null`; role/permission tenant tidak dapat membuka Blog Pusat.
- Permission pusat disiapkan melalui migration `2026_12_11_000018_seed_central_blog_permissions.php` dan tetap dicantumkan di `RolesAndPermissionsSeeder` untuk konsistensi katalog izin. Admin platform yang memiliki `manage_roles`/`manage_users` dapat mengatur role dan akun melalui resource yang sudah ada.
- Pemeriksaan: `CentralBlogRbacTest` **3 test / 15 assertion** dan `RolesAndPermissionsSeederTest` **1 test / 7 assertion** lulus; regresi sebelumnya `CentralBlogPublicTest` + `CentralMediaLibraryTest` lulus **40 test / 173 assertion**. Tidak ada commit, push, atau deploy.
- Sisa BLOG/CMS: retry registrasi media per-file dengan state/token, cover legacy, audit UI editorial, browser acceptance, serta verifikasi Docker/staging/production.

## 2026-12-11 — Riwayat revisi Blog Pusat — BLOG-02/CMS-02

- `central_article_revisions` menyimpan snapshot terpisah pada koneksi pusat dengan nomor revisi, versi (`draft`/status publikasi), event, actor, dan waktu.
- Snapshot dibuat saat artikel dibuat, disimpan manual, draft perubahan diterbitkan, jadwal dibatalkan, atau publikasi ditarik. Autosave tidak membuat baris histori baru agar riwayat tetap bermakna.
- Resource Blog Pusat menyediakan action baca-saja `Riwayat revisi` dengan judul, status, actor, waktu, dan ringkasan isi snapshot. Histori ikut terisolasi di data pusat dan terhapus bersama artikel.
- Pemeriksaan: `CentralArticleRevisionTest` **2 test / 8 assertion** dan regresi `CentralBlogPublicTest` **21 test** lulus; lint model/service/migration/page/resource lulus.
- Sisa BLOG/CMS: retry registrasi media per-file dengan state/token, cover legacy, browser acceptance, runtime media, staging, dan production.

## 2026-12-11 — Konsistensi test Mode UI

- `UiMode` dan dokumentasi roadmap menetapkan akun baru memakai Mode Sederhana; `SuperAdminAccessTest` masih mengharapkan Mode Lengkap sebagai kontrak lama.
- Ekspektasi test diselaraskan ke kontrak kode saat ini tanpa mengubah perilaku UI.
- Pemeriksaan: `SuperAdminAccessTest` **5 test / 32 assertion** lulus.

## 2026-12-11 — Adapter telemetry Dashboard pusat — DASH-01/SUP-03

- `PlatformMetricsAdapter` menambahkan sumber `host`, `docker`, `auto`, dan `disabled`. Sumber host membaca procfs untuk CPU/RAM serta filesystem untuk storage; sumber Docker memakai `docker stats` hanya bila binary dan socket memang tersedia.
- `platform_metric_samples` menyimpan sample pusat yang terukur, unit, source, metadata, dan waktu pengukuran. `PlatformMetricSampleStore` mengubah sample yang melewati ambang menjadi `stale` dan tidak menganggapnya sehat.
- Command `platform:metrics-sample` dijadwalkan setiap menit. Dashboard `/platform` melakukan polling satu menit, sedangkan halaman Server menampilkan waktu sample, source, status basi, dan alasan ketika data belum tersedia.
- Storage per tenant, akun online lintas database tenant, bandwidth, token per tenant, health provider AI yang benar-benar diprobe, grafik 24 jam/7 hari/30 hari, dan acceptance browser belum diklaim selesai.
- Pemeriksaan: `PlatformMetricsTest` **4 test / 18 assertion** dan shortcut Server/AI **1 test / 10 assertion** lulus. Satu percobaan regresi awal menemukan asumsi string lama pada render halaman Server; tampilan kemudian dipertahankan dengan label publik `Belum ada data` dan detail teknis terpisah.
- `PlatformOnlineAccountsCollector` menghitung sesi terautentikasi unik pusat dan tenant aktif dalam window lima menit, mengakhiri konteks tenancy setiap scan, serta memberi warning bila sebagian tenant tidak dapat dipindai.
- Status provider AI pada snapshot kini membaca registry provider dan circuit-breaker global tanpa melakukan inferensi/network probe dari request dashboard. Probe endpoint dan token per tenant tetap terbuka.

## 2026-12-11 — Ledger retry media dan preservasi cover legacy — BLOG-03/04

- Menambahkan `central_media_upload_attempts` dan model `CentralMediaUploadAttempt` pada koneksi pusat. Setiap path batch memiliki token retry, status (`pending`, `failed`, `registered`, `expired`), masa berlaku 24 jam, jumlah percobaan, alasan gagal, pemilik upload, dan relasi media hasil.
- `CentralMediaLibrary::registerStoredPaths()` sekarang mengembalikan `retry_tokens` per file untuk kegagalan transient. Retry tidak mengulang file yang sudah sukses; registrasi sukses tetap idempoten terhadap path yang sama. MIME/ukuran tidak valid dan path temporary yang hilang tidak diberi loop retry; path kedaluwarsa meminta unggah ulang.
- Batas retry default adalah tiga percobaan. File yang gagal transient dipertahankan agar token dapat dipakai; file yang ditolak permanen tetap dibersihkan. UI action retry operator dan integrasi lifecycle scanning masih belum ditambahkan.
- Editor Blog Pusat kini memiliki field `featured_image_url` untuk mempertahankan sampul legacy URL/path lama. Saat artikel terbit diedit, fallback lama dipertahankan bila field tidak dikirim; cover media pusat tetap diprioritaskan oleh renderer.
- Pemeriksaan awal: `CentralMediaLibraryTest` lulus **19 test / 74 assertion**; lint migration, model, service, resource, page, dan test lulus. Setelah quota/batas MIME dilanjutkan, suite media menjadi **22 test / 85 assertion**.
- Tidak ada commit, push, deploy, atau perubahan produksi.

## 2026-12-11 — Batas media per jenis — BLOG-03/04

- Validasi `CentralMediaLibrary` kini memilih batas berdasarkan MIME aktual: gambar 20 MB, PDF 50 MB, audio 100 MB, dan video 1 GB. MIME yang tidak memiliki aturan khusus memakai fallback konfigurasi lama.
- `CentralMediaFileResource` dan `CentralArticleResource` memakai 1 GB sebagai batas transport maksimum agar validasi client tidak memotong audio/video; service tetap menjadi gerbang keamanan server-side.
- Konfigurasi tambahan tersedia pada `.env.example`: `CENTRAL_MEDIA_MAX_UPLOAD_MB`, `CENTRAL_MEDIA_IMAGE_MAX_MB`, `CENTRAL_MEDIA_PDF_MAX_MB`, `CENTRAL_MEDIA_AUDIO_MAX_MB`, dan `CENTRAL_MEDIA_VIDEO_MAX_MB`.
- Pemeriksaan: `CentralMediaLibraryTest` lulus **20 test / 76 assertion**, termasuk penolakan file gambar yang melampaui batas yang dikonfigurasi. Kuota total, scanning background, durasi audio/video, orphan cleanup, dan upgrade tier masih terbuka.

## 2026-12-11 — Kuota dan cleanup orphan Media Pusat — BLOG-03/04

- `CentralMediaQuotaService` mengukur seluruh file pada disk/direktori media pusat sebagai pemakaian kuota 100 GB. Jika kapasitas tidak cukup, service sekali mencoba cleanup media tanpa referensi yang lebih tua dari 30 hari serta attempt upload yang sudah kedaluwarsa.
- Media yang masih memiliki referensi `central_article_media`, termasuk referensi artikel publik, tidak disentuh oleh cleanup. Soft-deleted media tanpa referensi dapat dihapus fisik melalui lifecycle cleanup.
- Setelah cleanup tetap penuh, validasi server mengembalikan pesan bahwa Superadmin harus mengajukan upgrade tier melalui SOP kantor. Form Pustaka Media menampilkan notifikasi persisten; pengaturan kuota setelah tier benar-benar naik belum dibuat.
- Pemeriksaan: `CentralMediaLibraryTest` lulus **22 test / 85 assertion**, termasuk ukuran disk dan cleanup orphan lama versus media lama yang masih direferensikan.
- Regresi editor/renderer setelah perubahan field legacy dan quota lulus **26 test / 119 assertion** (`CentralArticleContentRendererTest` + `CentralBlogPublicTest`).

## 2026-12-11 — Scanning background dan metadata durasi media — BLOG-03/04

- Menambahkan `CentralMediaScanner` dan job `ScanCentralMediaFile`. Bila `CENTRAL_MEDIA_SCANNER=clamav`, media baru berstatus `scanning` dan dipindai di queue; hasil bersih menjadi `ready`, terinfeksi menjadi `rejected`, dan scanner gagal tetap retry melalui queue tanpa diklaim bersih.
- Media berstatus `scanning` tetap dapat dipreview dan disisipkan oleh editor pusat, tetapi route publik hanya melayani status `ready`. `assertPublishableContent()` menolak publikasi artikel yang masih merujuk media scanning/rejected.
- Menambahkan `CentralMediaMetadataExtractor` berbasis `ffprobe` untuk audio/video. Batas 3.600 detik audio dan 7.200 detik video; durasi terlalu panjang menjadi `rejected`. Jika extractor disabled di local, durasi tetap null dan tidak dibuat-buat; production dapat mewajibkan konfigurasi extractor.
- Menambahkan `duration_seconds` pada `central_media_files` dan menampilkannya di Pustaka Media. Konfigurasi scanner/ffprobe dan mode fail-closed production ditambahkan ke `.env.example`.
- Pemeriksaan: `CentralMediaLibraryTest` lulus **26 test / 94 assertion**; `CentralArticleContentRendererTest` + `CentralBlogPublicTest` lulus **26 test / 119 assertion**. Host saat ini tidak memiliki `clamscan` atau `ffprobe`, sehingga eksekusi scanner nyata dan worker production belum diverifikasi.

## 2026-12-11 — UI retry per file Pustaka Media — BLOG-03/04

- Menambahkan resource pusat `CentralMediaUploadAttemptResource` pada grup Komunikasi & Dukungan dengan halaman **Upload media gagal**.
- Operator berizin `central_blog.write` dapat melihat nama file, status gagal/kedaluwarsa, alasan, jumlah percobaan, expiry, dan menekan **Coba lagi**. Action memanggil token server-side, bukan mengulang semua path upload.
- Attempt yang berhasil tidak lagi muncul pada daftar retry; path kedaluwarsa hanya memberi pesan unggah ulang. Akses resource dan action tetap dijaga server-side oleh `CentralBlogAccess`.
- Pemeriksaan RBAC Blog Pusat tetap lulus **3 test / 15 assertion** dan suite media tetap lulus **26 test / 94 assertion**. Acceptance klik Filament/browser mobile masih terbuka.

## 2026-12-11 — Pengaturan quota Media Pusat pasca-upgrade — BLOG-03/04

- Menambahkan tabel pusat `central_media_settings`, model `CentralMediaSetting`, dan `CentralMediaQuotaService::setQuotaGb()` untuk menyimpan quota aktif secara persisten; fallback tetap 100 GB bila row belum ada.
- Halaman `Kuota Media Pusat` hanya dapat dibuka Superadmin Platform. Halaman menampilkan pemakaian disk, quota aktif, input quota GB, dan catatan bahwa perubahan dilakukan setelah tier server resmi naik melalui SOP kantor.
- Tidak ada otomatisasi pembayaran, upgrade server, atau kenaikan tier dari aplikasi. Sistem hanya mengatur quota setelah operator menyelesaikan proses eksternal.
- Pemeriksaan: `CentralMediaLibraryTest` lulus **27 test / 96 assertion**, termasuk penyimpanan quota 250 GB dan pembacaan ulang setting pusat.
- Regression RBAC setelah halaman setting dan resource retry ditambahkan lulus **3 test / 19 assertion**, termasuk writer media/retry, publisher tanpa write, Superadmin pusat, dan penolakan Superadmin tenant.

## 2026-12-11 — Telemetry storage dan token AI per tenant — DASH-01

- Menambahkan `PlatformTenantTelemetryCollector` yang diaktifkan oleh scheduler `platform:metrics-sample`, menginisialisasi satu tenant pada satu waktu, mengukur footprint storage dari `StorageQuotaService`, lalu selalu mengakhiri konteks tenancy pada `finally`.
- Sample `storage_per_tenant` menyimpan rincian nama/status mitra, media, disk, database, footprint, kuota, persentase pemakaian, dan status koneksi. Sample `tokens_per_tenant` membaca `ai_usage_event` pada bulan berjalan dan menyimpan token masuk, token keluar, total token, serta jumlah request per mitra.
- Halaman `/platform/server` dan `/platform/ai-platform` kini menampilkan tabel rincian per mitra. Data yang belum dapat diukur tampil sebagai `Belum Ada Data`; request dashboard tidak melakukan scan tenant secara langsung.
- Tambahan konfigurasi `.env.example`: `PLATFORM_TENANT_TELEMETRY_ENABLED=true`. Menonaktifkannya menghasilkan status unknown tanpa angka rekaan.
- Pemeriksaan: lint PHP lulus; `PlatformMetricsTest` lulus **6 test / 28 assertion**. Bandwidth, probe endpoint provider AI, grafik historis 24 jam/7 hari/30 hari, browser terautentikasi, staging, dan production masih terbuka.

## 2026-12-11 — Rentang histori grafik DASH-01

- `PlatformMetricSampleStore::history()` kini menyediakan rentang `24h`, `7d`, dan `30d` tanpa mengisi titik yang tidak ada. Data historis mencantumkan unit, sumber, jumlah sample, puncak, dan polyline yang dipakai view.
- Dashboard `/platform` dan halaman `/platform/server` memiliki pilihan rentang serta tiga kartu grafik untuk kunjungan situs publik, permintaan aplikasi, dan bandwidth. Ketiganya tetap `Belum Ada Data` sampai adapter traffic yang terukur tersedia; UI tidak mengarang angka.
- `PlatformOverview` dan `PlatformServer` menjaga pilihan rentang melalui Livewire, sedangkan snapshot tetap membaca sample pusat. Pemeriksaan render menemukan dan memperbaiki sintaks Blade pada iterasi pertama sebelum regresi diulang.
- Pemeriksaan akhir slice: `PlatformMetricsTest` lulus **7 test / 33 assertion** dan `PlatformOperationsConsoleTest` lulus **20 test / 139 assertion**. Adapter bandwidth/traffic, probe endpoint AI, browser terautentikasi, staging, dan production masih terbuka.

## 2026-12-11 — Probe kesehatan provider AI — DASH-01

- Menambahkan `PlatformAiProviderHealthCollector`. Scheduler memanggil `AiGateway::providerHealth()` dan `circuitStates()` tanpa prompt/inferensi, lalu menyimpan status provider, latency, jumlah model, dan circuit state ke sample `ai_provider_health`.
- Snapshot dashboard membaca sample terjadwal; jika probe dinonaktifkan atau gagal, status tetap `Belum Ada Data`/unknown. `PLATFORM_AI_PROVIDER_PROBE_ENABLED=true` tersedia di `.env.example`.
- Pemeriksaan: lint PHP lulus; `PlatformMetricsTest` lulus **8 test / 36 assertion**. Probe runtime Docker/provider, bandwidth/traffic, browser terautentikasi, staging, dan production belum diverifikasi.

## 2026-12-11 — Bandwidth delta Docker — DASH-01

- `PlatformMetricsAdapter` kini membaca `NetIO` dari `docker stats` ketika sumber `docker`/`auto` berhasil, lalu menghitung delta RX + TX per interval sample dalam `MB/s`.
- Sample pertama disimpan sebagai baseline dan dikecualikan dari histori grafik. Counter yang turun/reset tidak dihitung sebagai rate valid; host mode tanpa sumber NetIO tetap `Belum Ada Data`.
- Pemeriksaan unit menggunakan dua sample NetIO sintetis dan lulus; `PlatformMetricsTest` terbaru menjadi **9 test / 40 assertion**. Seri kunjungan publik, permintaan aplikasi, browser terautentikasi, staging, dan production masih terbuka.

## 2026-12-11 — Counter kunjungan publik dan request aplikasi — DASH-01

- Menambahkan `RecordPlatformTraffic` pada middleware web/API dan `PlatformTrafficMetrics`. Counter disimpan pada `CentralCache`, bukan cache bertag tenant, dengan window menit dan TTL dua jam.
- Kunjungan publik didefinisikan sebagai route `home`/`public.*` yang menghasilkan HTML pada host pusat melalui GET/HEAD. Permintaan aplikasi didefinisikan sebagai route dinamis non-publik; asset statis, health check, debugbar, dan Livewire tidak dihitung.
- Scheduler membaca counter window sebelumnya dan menyimpan `site_visits` serta `application_requests` ke `platform_metric_samples`. Tidak ada IP, user ID, URL query, atau isi data bisnis yang disimpan.
- Pemeriksaan: `PlatformTrafficMetricsTest` lulus **2 test / 9 assertion**. Regresi metrik gabungan dan browser terautentikasi masih menjadi verifikasi berikutnya.

## 2026-12-11 — Retensi histori telemetry — DASH-01

- Menambahkan command `platform:metrics-prune` dan scheduler harian pukul 03.30. Retensi minimum dipaksa 31 hari agar grafik 30 hari memiliki batas historis yang aman.
- Sample lebih tua dihapus dari tabel pusat; cleanup tidak menyentuh data tenant atau tabel bisnis lain.
- Pemeriksaan: test cleanup lulus **1 test / 3 assertion**; `PlatformMetricsTest` menjadi **10 test / 43 assertion**.

## 2026-12-11 — Smoke browser Dashboard pusat — DASH-01

- Menambahkan `tools/browser_platform_dashboard_smoke.py` dengan kredensial opt-in melalui environment, tanpa menyimpan atau mencetak rahasia.
- Docker lokal merespons `/platform/login` dengan form email/password dan `/platform` tanpa sesi mengarah kembali ke login. Tidak ada error console/page pada smoke anonim.
- Pemeriksaan dashboard terautentikasi belum dijalankan karena kredensial belum diberikan; script siap dipakai setelah akun penguji disediakan.

## 2026-12-11 — Runtime binary media pada image — BLOG-03/04

- `Dockerfile` production dan `Dockerfile.dev` kini memasang `clamav` serta `ffmpeg` (menyediakan `ffprobe`) agar jalur scanner antivirus dan pembacaan durasi audio/video memiliki dependency runtime yang konsisten.
- Aktivasi tetap eksplisit melalui `CENTRAL_MEDIA_SCANNER=clamav` dan `CENTRAL_MEDIA_METADATA_DRIVER=ffprobe`; konfigurasi `disabled` tetap sah untuk local agar upload tidak menunggu worker.
- Belum menjalankan build image penuh atau worker scanner. Verifikasi berikutnya: rebuild lokal, cek binary di container baru, jalankan job scan/probe, lalu uji konfigurasi production sebelum acceptance browser media.
- Batas transport PHP pada kedua image diselaraskan ke 1 GB agar upload video tidak terpotong sebelum validasi MIME per jenis file; batas produk tetap 20/50/100/1024 MB.
- Paket `clamav` hanya menyediakan binary pada image; database definisi virus dan kebijakan refresh `freshclam` masih harus ditetapkan pada environment sebelum scanner dinyatakan siap produksi.

## 2026-12-11 — Hardening ekspor Statistik Respons CS — CHAT-01

- Method Livewire `exportCsv()` dan `exportPdf()` pada `PlatformChatResponseStatistics` kini memeriksa akses Superadmin Platform di server sebelum membaca atau mengunduh laporan.
- Regresi baru mencakup akses akun pusat, nama file CSV periode, serta penolakan ekspor oleh akun tenant. `CentralChatResponseStatisticsTest` lulus **3 test / 20 assertion**.

## 2026-12-11 — Citation knowledge resmi pada Live Chat — CHAT-01/ISO-01

- `PlatformKnowledgeRetriever` kini mengembalikan judul dan versi sumber `approved` sebagai citation publik, terpisah dari context yang dikirim ke provider AI.
- Metadata pesan AI pusat menyimpan citation terstruktur; endpoint session/status/message dan UI Chat menampilkan `Sumber resmi: ...` dengan DOM text-only sehingga judul knowledge tidak dapat menyuntikkan HTML/script.
- Citation tidak pernah membaca atau menampilkan knowledge tenant. Perbaikan audit submit memastikan transisi `draft` → `pending_approval` dicatat benar; trigger PostgreSQL melindungi audit append-only; UI memuat riwayat actor/status baca-saja; regresi `PlatformKnowledgeApprovalTest` + `CentralChatTest` lulus **28 test / 306 assertion**; lint PHP dan `node --check resources/js/central-chat.js` lulus.

## 2026-12-11 — Audit Knowledge append-only — CHAT-01

- Migration central `2026_12_11_100100_protect_platform_knowledge_audits` menambahkan trigger PostgreSQL yang menolak `UPDATE` dan `DELETE` pada `platform_knowledge_audits`.
- `PlatformKnowledgeApprovalTest` lulus **4 test / 23 assertion**; gabungan dengan `CentralChatTest` lulus **28 test / 306 assertion**. Migration trigger diterapkan pada database uji lokal.

## 2026-12-11 — Runtime check Live Chat AI — CHAT-01

- Menambahkan command non-mutating `platform:chat-runtime-check` dan mode `--strict`. Command memeriksa flag Chat/AI dan health endpoint provider tanpa mengirim prompt atau menjalankan inferensi.
- Local default yang masih disabled menghasilkan exit 0; mode strict menolak flag AI disabled, provider sehat lulus, provider 503 menghasilkan failure. `CentralChatRuntimeCheckTest` lulus **4 test / 10 assertion**.

## 2026-12-11 — RBAC Knowledge Resmi — CHAT-01

- Permission pusat `central_chat.knowledge` ditambahkan dengan gerbang tenant-null; superadmin platform tetap bypass, akun tenant termasuk superadmin tenant tetap ditolak.
- `PlatformKnowledge` dan akses panel pusat memakai permission server-side; role default tenant tidak menerima permission tersebut, sementara admin platform dapat mengaturnya melalui role.
- `PlatformKnowledgeRbacTest` lulus **4 test / 8 assertion**; `RolesAndPermissionsSeederTest` lulus **1 test / 9 assertion**.

## 2026-12-11 — Pemeriksaan runtime media — BLOG-03/04

- Menambahkan command non-mutating `platform:media-runtime-check` dengan mode `--strict`. Command memeriksa driver, binary `clamscan`, database definisi virus melalui scan file kosong sementara, dan binary `ffprobe` tanpa mengubah konfigurasi atau media.
- Local default yang masih `disabled` dilaporkan jelas sebagai disabled dan exit 0; mode strict exit gagal sampai driver siap. Dua test runtime lulus **2 test / 4 assertion**.
- Runbook pilot sekarang mencantumkan pemeriksaan ini sebelum acceptance media. Container aktif belum direbuild sehingga hasil runtime binary pada image lama tetap belum menjadi bukti production.

## 2026-12-11 — Smoke publik pada stack Docker aktif — WEB-04/DASH-01/CHAT-01

- `docker compose ps` menunjukkan service `app`, PostgreSQL, dan Redis sehat; endpoint `http://localhost:8000/up` mengembalikan HTTP 200.
- `BROWSER_MVP_BASE_URL=http://127.0.0.1:8000 python tools/browser_mvp_smoke.py` lulus untuk 14 route publik/panel guard, termasuk `/`, `/daftar`, `/blog`, `/chat`, katalog `/core`, `/cms`, `/ai`, dan `/platform` yang diarahkan ke login. Setiap halaman memiliki satu skip link dan satu target `main[tabindex="-1"]`; tidak ada console error.
- `python tools/browser_platform_dashboard_smoke.py` lulus untuk halaman login dan redirect guard `/platform`; pemeriksaan sesi terautentikasi tetap dilewati karena kredensial uji tidak disediakan.
- `platform:chat-runtime-check` dan `platform:media-runtime-check` lokal menghasilkan exit 0 pada mode default disabled. Gate provider AI, scanner/ffprobe, browser terautentikasi, staging, dan production masih terbuka.

## 2026-12-11 — Gate konfigurasi production — RELEASE-GATE

- `docker compose -f docker-compose.production.yml config --quiet` dijalankan dengan Docker Desktop aktif, tetapi gagal sebelum validasi konfigurasi karena `MINIO_ROOT_PASSWORD` wajib belum tersedia di environment lokal. Compose juga melaporkan beberapa variabel integrasi N8N/WAHA belum diisi.
- Tidak ada nilai rahasia yang dibaca, ditebak, atau ditulis. Gate production memerlukan environment release yang telah dikonfigurasi secara aman; ini bukan perubahan pada compose atau jalur deployment.
- Validasi sintaks/interpolasi Compose terpisah lulus ketika hanya `MINIO_ROOT_PASSWORD` diberi placeholder proses sementara; warning N8N/WAHA tetap muncul. Hasil ini hanya membuktikan struktur Compose, bukan kesiapan secret atau production.
- `.env.example` kini mendokumentasikan nama secret `MINIO_ROOT_PASSWORD`, `N8N_ENCRYPTION_KEY`, `WAHA_API_KEY`, `WAHA_DASHBOARD_USERNAME`, dan `WAHA_DASHBOARD_PASSWORD` dalam keadaan kosong; tidak ada nilai kredensial yang ditambahkan.
- Dari service Docker aktif, `docker compose exec -T app php artisan platform:chat-runtime-check` dan `platform:media-runtime-check` sama-sama exit 0. Keduanya melaporkan driver disabled sesuai konfigurasi lokal; belum menjadi bukti provider/scanner production aktif.
- Regresi terarah `PlatformTrafficMetricsTest` + `CentralChatRuntimeCheckTest` + `CentralMediaLibraryTest` lulus **35 test / 119 assertion**. Suite mencakup isolasi traffic tenant, flag/provider health tanpa inferensi, quota/media upload, scanning, metadata, dan runtime guard.
- `docker compose exec -T app php artisan schedule:list` mengonfirmasi `platform:maintenance-deliver` dan `platform:chat-sla-escalate` berjalan setiap menit, `platform:chat-anonymize` pukul 02.45, `platform:chat-notification-prune` pukul 03.10, serta sample/prune metrics. Command delivery tidak dipanggil agar tidak mengirim notifikasi nyata.
- Regression `PlatformSchedulerTest` memeriksa enam command pusat dan frekuensi scheduler melalui `schedule:list --json`; lulus **1 test / 12 assertion**. Idempotensi delivery tetap diverifikasi oleh suite delivery yang terpisah.
- Compose production tervalidasi dengan placeholder proses menunjukkan service `scheduler` menjalankan `php artisan schedule:work`, sedangkan worker `notifikasi`, `broadcast`, dan `ai` tetap memakai queue terpisah. Service tidak dinyalakan dan warning secret N8N/WAHA tetap dicatat sebagai konfigurasi environment.
- `.env.example` kini mencantumkan flag dan parameter Live Chat AI pusat dengan default aman (`CENTRAL_CHAT_ENABLED=false`, `CENTRAL_CHAT_AI_ENABLED=false`); runtime check tetap tidak mengaktifkan provider secara otomatis.
- `docker compose ps --services --status running` setelah perubahan tetap hanya menampilkan `app`, `postgres`, dan `redis`; profile `workers` tidak aktif otomatis.
- `CentralChatWidgetTest` lulus **2 test / 14 assertion**: widget global hanya muncul saat flag aktif, halaman `/chat` tidak menggandakan bubble, dan state disabled tetap menampilkan pesan persiapan tanpa endpoint widget.

## 2026-12-12 — Profile worker development — MSG-01/CHAT-01/BLOG-03/04

- `docker-compose.yml` kini menyediakan profile opsional `workers` berisi `scheduler`, worker `notifikasi/default`, worker `broadcast`, dan worker `ai`. Stack development default tetap hanya app, PostgreSQL, dan Redis.
- `docker compose config --quiet` dan `docker compose --profile workers config --quiet` sama-sama lulus. Worker belum dijalankan atau dibuild ulang; acceptance memakai `docker compose --profile workers up -d --build ...` sesuai runbook.

## 2026-12-12 — Revalidasi scheduler dan widget Chat — DASH-01/CHAT-01

- Test terarah di container Docker aktif lulus **3 test / 26 assertion**: `PlatformSchedulerTest` memeriksa enam command pusat dan frekuensinya, sedangkan `CentralChatWidgetTest` memeriksa state disabled, widget global saat aktif, endpoint session, dan tidak adanya duplikasi bubble pada halaman penuh `/chat`.
- `git diff --check` tetap lulus. Peringatan yang muncul hanya normalisasi CRLF pada dua berkas lama dan tidak merupakan whitespace error.

## 2026-12-12 — RBAC operator Customer Service — CHAT-01

- Menambahkan permission pusat `central_chat.operator` dan role siap pakai `customer_service` dengan akses dashboard serta Live Chat pusat.
- Resource inbox Live Chat dan halaman Statistik Respons CS kini dapat dibuka oleh operator pusat berpermission tersebut; akun tenant tetap ditolak melalui guard `tenant_id === null`.
- Permission `central_chat.knowledge` tetap terpisah. Operator Customer Service tidak otomatis dapat membuat atau mengubah korpus knowledge resmi.
- Pemeriksaan lint PHP lulus. `CentralChatOperatorRbacTest` + `RolesAndPermissionsSeederTest` lulus **4 test / 19 assertion**; regresi `PlatformKnowledgeRbacTest` + `CentralChatTest` + `CentralChatResponseStatisticsTest` lulus **31 test / 311 assertion**.

## 2026-12-12 — Sidebar Customer Service — CHAT-01

- Menambahkan grup navigasi Filament `Customer Service` pada panel pusat. Inbox `Live Chat Pusat` dan `Statistik Respons CS` kini tampil di grup tersebut sesuai PRD; `Knowledge Resmi` tetap berada di grup AI dan memakai permission terpisah.
- Assertion navigasi ditambahkan ke `CentralChatOperatorRbacTest`; test terbaru lulus **3 test / 10 assertion**.

## 2026-12-12 — Exit status scheduler Chat — CHAT-01

- `platform:chat-sla-escalate` dan `platform:chat-anonymize` kini mengembalikan exit code failure ketika service gagal, sehingga worker/scheduler dapat menandai kegagalan dengan benar.
- Test non-mutating `PlatformOperationalCommandsTest` lulus **2 test / 4 assertion** menggunakan service mock; tidak ada pengiriman WhatsApp atau perubahan data Chat nyata.
## 2026-12-12 — Maskot Live Chat pada widget — CHAT-01

- Widget bubble dan header halaman penuh Live Chat kini memakai `public/assets/brand/mascot-ai.png` sebagai maskot statis dengan alt text/ukuran eksplisit.
- `CentralChatWidgetTest` diperluas untuk memastikan aset maskot dan markup header tetap hadir saat Chat aktif.
- Maskot animasi/final motion masih menunggu review visual; tidak ada aset baru atau kredensial eksternal yang dibuat.

## 2026-12-12 — CTA utama Live Chat — CHAT-01

- Widget dan halaman penuh kini menyediakan `Daftar lembaga`, `Hubungi petugas`, dan `Lanjut bersama AI`.
- CTA pendaftaran tetap memakai route pusat `/daftar`; `Lanjut bersama AI` hanya memindahkan fokus ke input atau meminta consent, tanpa menaruh token chat di URL.

## 2026-12-12 — Embed YouTube dan Google Maps — BLOG-03/04

- Menambahkan blok editor pusat `Embed` dengan pilihan YouTube dan Google Maps.
- URL YouTube dinormalisasi ke host `youtube-nocookie.com`; Google Maps hanya menerima HTTPS pada `/maps/embed` atau URL legacy `maps.google.com/maps?...&output=embed`.
- URL/path/provider lain tidak menghasilkan iframe; URL HTTP(S) yang valid tetap dapat ditampilkan sebagai tautan aman. Bukti: `CentralEmbedTest` **4 test / 14 assertion** dan `CentralArticleContentRendererTest` **6 test / 19 assertion**.
- `CentralBlogPublicTest` dari host lulus **21 test / 102 assertion**. Pemanggilan suite yang sama dari container tidak dipakai sebagai bukti karena konfigurasi PHPUnit menunjuk `DB_HOST=127.0.0.1` dan loopback container menolak koneksi; tidak ada perubahan konfigurasi runtime yang dilakukan.

## 2026-12-12 — Sapaan Chat sekali per perangkat — CHAT-01

- Sapaan Live Chat kini dikonfigurasi melalui `ai.central_chat.greeting`, ditampilkan setelah consent/session berhasil, dan ditandai pada `localStorage` key versi `pesantren.central_chat.greeting.v1`.
- Sapaan hanya bersifat UI lokal: tidak membuat row `central_chat_messages`, tidak dikirim ke provider AI, dan tidak muncul ulang pada render berikutnya di perangkat yang sama.

## 2026-12-12 — Permukaan Live Chat pada ruang demo — CHAT-01/ISO-01

- Widget Live Chat dan halaman penuh `/chat` kini tersedia pada pemilih demo serta landing tenant demo ketika `demo.autologin_enabled` aktif.
- Guard publik baru membatasi Chat pada host pusat atau tenant demo yang dikonfigurasi; user tenant tidak pernah diteruskan sebagai identitas ke conversation pusat.
- `CentralChatTest` + `CentralChatWidgetTest` lulus **29 test / 339 assertion** dari host lokal. Regression baru membuktikan landing resmi `/`, formulir `/daftar`, `/coba`, landing demo, halaman penuh Chat, handoff opaque sekali pakai, dan session pusat dengan `user_id` kosong.
- Pemeriksaan dari container tetap gagal karena konfigurasi PHPUnit memakai `DB_HOST=127.0.0.1` sehingga loopback container tidak mencapai PostgreSQL; tidak ada perubahan konfigurasi runtime untuk menyamarkan masalah ini.
- Penyambungan otomatis session saat berpindah origin pusat ke demo belum selesai. Token di `localStorage` bersifat per-origin; handoff lintas origin memerlukan desain token sekali pakai/cookie aman dan belum diimplementasikan.

## 2026-12-12 — Widget Chat pada landing dan formulir pusat — CHAT-01

- Menambahkan partial Live Chat ke landing resmi `/` dan formulir konsultasi `/daftar`, sehingga percakapan tetap dapat dibuka saat pengguna berpindah halaman pada origin pusat yang sama.
- `CentralChatWidgetTest` sekarang memeriksa state disabled/aktif pada landing resmi, formulir, halaman eksplorasi, dan halaman penuh; suite lulus **2 test / 30 assertion**.
- Handoff lintas origin pusat ↔ demo kini memiliki bridge server-side opaque; acceptance browser lokal dua-origin sudah lulus pada fixture test sementara. Origin production, staging, dan production masih terbuka. Implementasi tidak menaruh session token mentah di URL.

## 2026-12-12 — Handoff Chat lintas-origin — CHAT-01/ISO-01

- Menambahkan tabel pusat `central_chat_handoffs`, model, service, dan endpoint issue/accept untuk bridge Chat pusat ke origin demo yang diizinkan.
- Kode handoff dibuat opaque, berlaku lima menit, hanya dapat ditukar sekali, dikirim melalui URL fragment, dan menyimpan session token asal dalam bentuk terenkripsi sementara; ciphertext dihapus setelah berhasil ditukar.
- Controller tidak mengubah `session_hash` conversation, sehingga session pusat tetap valid dan conversation tidak terduplikasi pada demo.
- Bukti lokal: regresi `CentralChatTest` + `CentralChatWidgetTest` lulus **29 test / 339 assertion**, termasuk tujuan asing ditolak dan penukaran kedua menghasilkan 404.
- Browser end-to-end lokal kemudian lulus pada fixture test sementara; origin demo production, staging, dan deployment migration masih terbuka.

## 2026-12-12 — Acceptance browser Chat aktif lokal — CHAT-01

- Menambahkan `tools/browser_central_chat_acceptance.py` untuk memeriksa tiga permukaan pusat dengan Playwright: landing `/`, formulir `/daftar`, dan halaman penuh `/chat`.
- Dengan server Laravel sementara, database PostgreSQL lokal, `CENTRAL_CHAT_ENABLED=true`, dan AI provider tetap disabled, seluruh route merespons HTTP 200; widget tunggal hadir; consent berhasil; endpoint `POST /chat/central/message` menerima pesan; dan tidak ada console error atau page error.
- Perintah acceptance memakai runner server lokal `with_server.py`; hasil terakhir exit 0. Ini menutup smoke browser Chat aktif lokal, bukan bukti AI provider, tenant pilot nyata, staging, atau production.
- Pemeriksaan read-only awal pada database Compose lokal menunjukkan tenant `demo` belum tersedia (`demo-missing`); acceptance dua-origin dijalankan memakai fixture lengkap pada database test terpisah dan fixture tersebut dibersihkan setelah uji.

## 2026-12-12 — Hardening expiry handoff Chat — CHAT-01/ISO-01

- Menambahkan regresi untuk kode handoff yang sudah kedaluwarsa. `CentralChatTest --filter=handoff_yang_kadaluarsa` lulus **1 test / 5 assertion**.
- Handoff kedaluwarsa menghasilkan 404, tidak mengisi `used_at`, dan tetap mempertahankan ciphertext session sementara; penukaran tidak dapat memulihkan session setelah expiry.

## 2026-12-12 — Cleanup handoff Chat terjadwal — CHAT-01/ISO-01

- Menambahkan command `platform:chat-handoff-prune` untuk menghapus row handoff pusat yang sudah melewati `expires_at`, sehingga kode dan ciphertext handoff yang tidak pernah ditukar tidak tertinggal tanpa batas.
- Scheduler menjalankan cleanup setiap 10 menit dengan `withoutOverlapping`.
- Bukti: regresi expiry + prune `CentralChatTest` lulus **2 test / 9 assertion**; `PlatformSchedulerTest` lulus **1 test / 14 assertion**. Runtime worker/scheduler Docker, staging, dan production belum dijalankan.
- `docker compose exec -T app php artisan schedule:list --json` juga menampilkan `platform:chat-handoff-prune` dengan expression `*/10 * * * *`; ini memverifikasi wiring command pada container aktif tanpa menjalankan command cleanup atau worker.

## 2026-12-12 — Acceptance browser handoff dua-origin Chat — CHAT-01/ISO-01

- Tenant `demo` dibuat sementara hanya pada database test `pesantren_test_asrama_solo`, diprovisikan lengkap agar middleware database-per-tenant dapat berjalan, lalu database tenant dan seluruh row fixture demo dibersihkan setelah uji.
- `tools/browser_central_chat_handoff_acceptance.py` lulus dengan server Laravel sementara pada port terpisah, `DEMO_PUBLIC_URL` ber-port, `CENTRAL_CHAT_ENABLED=true`, dan AI provider disabled: bridge diterbitkan dari host pusat, token ditukar pada host demo, fragment dibersihkan, session `localStorage` tetap sama, dan tidak ada console/page error.
- Ditemukan gap UX lintas-origin: consent tersimpan per-origin dan halaman demo sebelumnya menampilkan consent gate sebelum menerima handoff. `resources/js/central-chat.js` kini memproses `handoffToken` lebih dulu; Vite build berhasil **801 modules transformed**, lalu acceptance ulang exit 0.
- Ini menutup acceptance browser lokal dua-origin, bukan bukti tenant pilot nyata, provider AI aktif, worker/monitoring, staging, production, atau origin demo production.

## 2026-12-13 — Runtime AI pusat dan AI mandiri tenant — CHAT-01/ISO-01

- Menambahkan profil runtime `central`, `tenant_central`, dan `tenant_independent` melalui `AiRuntimeResolver`; seluruh generate/embed/health tetap melewati `AiGateway`.
- Registry `ai_tenant_provider_config` berada di koneksi pusat, terisolasi dengan `tenant_id` unik, dan API key tersimpan terenkripsi. Admin platform dapat mengatur endpoint kompatibel, model per tier, opsi inferensi, dan status aktif dari resource provider AI tenant.
- Pengaturan tenant menampilkan sumber AI pusat/mandiri. Perubahan `sumber_ai` termasuk field sensitif dan tetap mengikuti approval Kyai/Mudir; payload tenant lama otomatis memakai default AI pusat.
- Mode mandiri tidak fallback diam-diam ke AI pusat. Provider belum siap atau gagal menghasilkan respons degradasi dengan rekomendasi eksplisit ke AI pusat. Circuit-breaker provider pusat tetap global; provider mandiri memakai kunci per tenant.
- Bukti lokal: `AiRuntimeSeparationTest` lulus **6 test / 33 assertion**; `AiTenantSettingTest` lulus **12 test / 54 assertion**; lint PHP file terkait dan `docker compose config --quiet` lulus; migration provider diterapkan pada database lokal.
- Audit UI menemukan wiring status runtime pada halaman `Pengaturan AI` tenant sempat hilang saat diagnosis regresi Wizard; wiring `AiRuntimeResolver` sudah dikembalikan, label provider dibuat generik, dan smoke Livewire terbaru lulus **1 test / 5 assertion**. Suite penuh `AiWizardPengaturanTest` kini lulus **12 test / 62 assertion**.
- Allowlist endpoint provider tenant kini diterapkan melalui `AI_TENANT_PROVIDER_ALLOWED_HOSTS`; HTTP hanya opt-in, IP privat/reserved literal dan redirect ditolak. `AiProviderEndpointPolicyTest` lulus **2 test / 9 assertion**, sedangkan regresi runtime menjadi **8 test / 44 assertion**.
- Belum diverifikasi: endpoint/provider kompatibel nyata, DNS rebinding/egress firewall pada environment, browser acceptance halaman pengaturan tenant/provider platform, worker AI, tenant pilot Asy-Syifaa, staging, dan production. Jangan mengaktifkan kredensial/provider eksternal hanya untuk test lokal.

## 2026-12-13 — Revalidasi status runtime AI pada UI tenant — CHAT-01/ISO-01

- Halaman `Pengaturan AI` tenant kini kembali mengambil status dari `AiRuntimeResolver`, sehingga sumber `central`, `tenant_central`, atau `tenant_independent` tidak lagi jatuh ke placeholder `Belum ada data` karena wiring UI yang hilang.
- Judul provider tidak lagi mengunci nama `Ollama`; konfigurasi kompatibel/mandiri ditampilkan dengan label `Provider AI`.
- Bukti: smoke halaman `PengaturanAi` lulus **1 test / 5 assertion** dan suite penuh `AiWizardPengaturanTest` lulus **12 test / 62 assertion**.

## 2026-12-13 — Hardening endpoint provider tenant — CHAT-01/ISO-01

- Host provider mandiri wajib masuk allowlist `AI_TENANT_PROVIDER_ALLOWED_HOSTS`; default HTTP ditolak, IP privat/reserved literal, userinfo, query, dan fragment ditolak.
- Resource platform memakai validasi server-side yang sama dan request kompatibel tidak mengikuti redirect.
- Bukti lokal: `AiProviderEndpointPolicyTest` **2/9** dan `AiRuntimeSeparationTest` **8/44** lulus; endpoint terlarang fail-closed tanpa request dan health tenant tersimpan di registry.

## 2026-12-13 — Probe health provider AI tenant — CHAT-01/DASH-01

- `PlatformTenantAiProviderHealthService` memeriksa provider mandiri melalui `AiGateway::providerHealth()` dalam konteks tenant yang benar, tanpa inferensi, lalu menyimpan status, model, latensi, scope, dan waktu pemeriksaan pada registry pusat.
- `platform:ai-tenant-health` dijadwalkan setiap lima menit; tenant tanpa database diberi status `unknown`, tenant yang masih memakai AI pusat dilewati, dan konteks tenant selalu dibersihkan.
- Bukti: `AiRuntimeSeparationTest` **8/44** dan `PlatformSchedulerTest` **1/18** lulus.
- Resource `Provider AI Tenant` kini menampilkan badge/status/detail health terakhir dan action `Periksa sekarang` yang memakai service probe tenant yang sama; endpoint HTTP tetap hanya dipanggil melalui `AiGateway`.

## 2026-12-13 — Dashboard menampilkan snapshot health AI mandiri — DASH-01/CHAT-01

- Collector `PlatformAiProviderHealthCollector` kini membawa snapshot `last_health` provider mandiri tenant ke metadata AI platform; dashboard hanya membaca hasil pemeriksaan terakhir dan tidak mengirim request provider saat halaman dibuka.
- Halaman `AI Platform` menampilkan tabel `Health AI mandiri per mitra` dengan tenant, provider, status, jumlah model, waktu pemeriksaan, dan detail; status yang belum pernah diperiksa tetap ditampilkan sebagai `Belum ada data`.
- Jika probe pusat dinonaktifkan atau gagal, snapshot tenant tetap tersedia secara read-only, sementara status pusat tetap `unknown` dan tidak mengarang nilai.
- Bukti lokal: `PlatformMetricsTest` lulus **12 test / 52 assertion** dan `PlatformOperationsConsoleTest` lulus **20 test / 141 assertion** dengan `TEST_DB_HOST=postgres`; lint service dan render Livewire lulus. `docker compose ps` menunjukkan `app`, `postgres`, dan `redis` sehat.
- Gate tetap terbuka: provider kompatibel nyata, DNS/egress staging/production, worker scheduler production, browser acceptance dengan akun operasional, tenant pilot Asy-Syifaa, staging, dan production.

## 2026-12-13 — Hardening resource konfigurasi provider AI — CHAT-01/ISO-01

- Resource `Provider AI Tenant` kini mendaftarkan halaman list/create/edit lengkap, sehingga submit konfigurasi tidak gagal saat kembali ke daftar.
- Validasi endpoint memakai `->rule()` yang kompatibel dengan evaluator Filament dan tetap menggunakan `AiProviderEndpointPolicy`; endpoint di luar allowlist ditolak sebelum row dibuat.
- Bukti lokal: `PlatformAiProviderConfigTest` lulus **4 test / 20 assertion**, termasuk guard superadmin/tenant, route list resource, tombol `Buat provider AI tenant`, endpoint terlarang, endpoint diizinkan, dan dekripsi API key melalui model tanpa mengekspos ciphertext.
- Regresi gabungan setelah perbaikan resource lulus **32 test / 164 assertion**: `AiRuntimeSeparationTest` 8/44, `AiProviderEndpointPolicyTest` 2/9, `AiWizardPengaturanTest` 12/62, `PlatformSchedulerTest` 1/18, `PlatformAiProviderConfigTest` 4/20, dan `PanelSmokeTest` 5/11.
- `tools/browser_platform_dashboard_smoke.py` kini memasukkan `/platform/platform-ai-provider-configs` pada daftar halaman auth default dan memeriksa heading list provider; smoke publik/guard lokal serta acceptance auth dengan akun disposable lulus.
- Test resource terisolasi tetap lulus **4 test / 20 assertion** dengan environment Compose yang benar. Percobaan regresi gabungan pertama berhenti pada **15 lulus / 17 gagal** setelah PostgreSQL test crash karena `/dev/shm` 64 MB; kegagalan tersebut adalah gangguan database, bukan assertion fungsional.
- Sesi preview `http://127.0.0.1:18088` sempat tertahan saat database recovery. Tidak ada reset atau penghapusan container/data yang dilakukan.

## 2026-12-13 — Pemulihan test database dan regresi AI final — CHAT-01/DASH-01/ISO-01

- `docker-compose.yml` lokal kini menetapkan `shm_size: 512m` pada service PostgreSQL; `docker-compose.production.yml` tidak diubah.
- PostgreSQL pulih dan container kembali `healthy` setelah restart/recreate tanpa menghapus volume. `docker compose config --quiet` lulus.
- Regresi gabungan setelah pemulihan lulus **32 test / 164 assertion**: runtime separation 8/44, endpoint policy 2/9, Wizard 12/62, scheduler 1/18, registry provider 4/20, dan PanelSmoke 5/11.
- Revalidasi dashboard pusat setelah pemulihan juga lulus **32 test / 193 assertion**: `PlatformMetricsTest` 12/52 dan `PlatformOperationsConsoleTest` 20/141, mencakup sample/stale telemetry, akun online tenant, urutan dampak mitra, agenda, pemeliharaan, antrean Chat, shortcut, dan guard lampiran tenant.
- Preview merespons `GET /platform/login` HTTP 200. Smoke browser publik, auth guard, dan acceptance authenticated disposable lulus; halaman Provider AI Tenant menampilkan heading, tombol `Buat provider AI tenant`, tabel health, serta tidak ada error browser. Akun disposable dihapus otomatis dan akun preview pengguna tidak disentuh.
- `platform:media-runtime-check --strict` dengan driver lokal eksplisit `clamav` dan `ffprobe` lulus; keduanya berstatus `ready`. `schedule:list` juga mengonfirmasi wiring heartbeat, metrics, AI tenant health, Chat SLA/retensi, maintenance delivery, dan broadcast prune. Driver production belum diaktifkan lewat perubahan ini.
- Revalidasi CMS Blog Pusat lulus **53 test / 216 assertion** (`CentralBlogPublicTest` + `CentralMediaLibraryTest`), mencakup draf/editor/autosave/pratinjau, media privat dan tenant isolation, quota/cleanup, retry upload, scanner state, durasi, embed, cover, dan galeri.

## 2026-12-13 — Acceptance browser Provider AI Tenant — CHAT-01/DASH-01

- Server preview sementara dijalankan pada `http://127.0.0.1:18088` dengan database test `pesantren_test_asrama_solo` dan akun superadmin disposable.
- `tools/browser_platform_dashboard_smoke.py` lulus untuk `/platform/platform-ai-provider-configs`: login, route auth, render halaman list, heading `Provider AI tenant`, dan pemeriksaan browser tidak menghasilkan error page/console yang tidak diharapkan.
- Server preview dihentikan setelah acceptance dan akun `superadmin@pesantren.test` dihapus dari database test; tidak ada kredensial yang disimpan di repo atau catatan.
- `docs/operations/LOCAL-TESTING.md` kini memiliki langkah reproducible untuk mengulang acceptance ini dengan akun/database disposable dan environment proses sementara.

## 2026-12-13 — Knowledge default, persona Khadim, dan maskot Live Chat — CHAT-01

- Menambahkan agen pusat `platform_chat` dengan persona Khadim: ramah, ringkas, hanya memakai knowledge resmi, tidak mengarang harga/status/jadwal, tidak meminta rahasia, dan menawarkan eskalasi petugas bila konteks tidak cukup.
- Menambahkan `PlatformKnowledgeSeeder` idempotent untuk knowledge resmi Pesantren.online yang sudah berstatus `approved`, mencakup identitas platform, manfaat, katalog modul, AI, Live Chat, demo/pendaftaran, CMS, privasi, batas jawaban, dan kanal tindak lanjut. Audit seed `created → seed_approved` tercatat.
- Seeder persona dan knowledge dipanggil dari `DatabaseSeeder`; knowledge pusat tetap berada di koneksi central dan tidak membaca korpus tenant.
- Maskot Live Chat kini memiliki state visual `siap membantu`, `sedang menyiapkan jawaban`, `ada balasan baru`, `menunggu petugas`, dan `perlu dicoba lagi`, dengan typing dots, status dot, animasi responsif, keyboard focus, dan fallback `prefers-reduced-motion`.
- Bukti: `PlatformDefaultKnowledgeTest` + `CentralChatWidgetTest` lulus **5 test / 59 assertion**; `node --check`, PHP lint, `git diff --check`, `npm run build` (**801 modules transformed**), dan acceptance browser Live Chat pada `http://127.0.0.1:18090` lulus HTTP 200, widget, consent, submit, balasan AI, dan tanpa error browser.
- Database lokal berisi `platform_chat` aktif versi prompt 1 dan satu knowledge resmi `approved`. Preview `18090` masih mewarisi flag knowledge lama `false`, sehingga restart berikutnya perlu memakai `CENTRAL_CHAT_OFFICIAL_KNOWLEDGE_ENABLED=true` agar source default ikut dikirim sebagai context; tidak ada secret yang disimpan di repo.

## 2026-12-13 — Revalidasi PRD dashboard pada Docker lokal — DASH-01/CHAT-01/BLOG-03/04/ISO-01

- `docker compose config --quiet` lulus; container `app`, PostgreSQL, dan Redis aktif serta sehat. Endpoint `http://localhost:8000/up` mengembalikan HTTP 200.
- Smoke publik fresh pada `http://127.0.0.1` lulus **14 route × 2 viewport = 28 pemeriksaan**; seluruh route HTTP 200, masing-masing memiliki satu skip link dan target `<main tabindex="-1">`, fokus skip link tepat, serta `console_errors=[]`.
- `schedule:list --json` dari container aktif lulus dan mengonfirmasi wiring heartbeat, sampling metrics, health provider tenant, Chat SLA/retensi/prune, maintenance delivery/prune, dan broadcast prune. Worker profile tidak diaktifkan dalam pemeriksaan ini agar tidak menjalankan pekerjaan antrean tanpa pengawasan.
- Runtime Chat default tetap fail-closed (`disabled`) karena environment Compose tidak mengaktifkan provider; tidak ada request provider atau inferensi yang dilakukan.
- Strict media runtime dengan override environment proses sementara (`CENTRAL_MEDIA_SCANNER=clamav`, `CENTRAL_MEDIA_METADATA_DRIVER=ffprobe`) lulus; `clamscan` dan `ffprobe` tersedia dan siap. Override tidak mengubah `.env` atau konfigurasi produksi.
- Test terarah container lulus **13 test / 103 assertion**: `AiRuntimeSeparationTest`, `PlatformDefaultKnowledgeTest`, dan `CentralChatWidgetTest`. Bukti mencakup circuit-breaker provider mandiri per tenant, persona/knowledge default, animasi state-driven maskot, typing indicator, dan reduced-motion.
- Regresi Chat pusat terbaru lulus **29 test / 315 assertion** melalui `CentralChatTest`, termasuk handoff dua-origin/expiry, consent, redaksi PII, isolasi knowledge tenant, limiter per operasi, assignment, balasan petugas, timeout/follow-up, dan guard akses operator.
- Regresi Chat pusat diperluas menjadi **30 test / 325 assertion**; jalur end-to-end knowledge approved kini terbukti masuk ke context `AiGateway`, ringkasan audit, metadata message, dan citation publik.
- Menutup gap DASH-01 pada health AI tenant: `PlatformAiProviderHealthCollector` kini menghitung usia `last_health_at` terhadap ambang stale 180 detik dan view menampilkan `Kedaluwarsa` untuk status efektif `stale`; halaman dashboard tetap hanya membaca snapshot tanpa probe baru.
- Bukti: `PlatformMetricsTest` lulus **13 test / 54 assertion**, termasuk probe baru tetap `ok` dan probe berusia 181 detik menjadi `stale`; lint collector dan test lulus.
- Revalidasi CMS Blog Pusat dan Media Library pada PostgreSQL Compose lulus **53 test / 216 assertion**; mencakup editor/autosave/pratinjau, media privat dan isolasi tenant, quota/cleanup, retry, scanner/durasi, embed, cover, dan galeri.
- Revalidasi dashboard pusat lulus **20 test / 141 assertion** melalui `PlatformOperationsConsoleTest`; mencakup ringkasan/urutan tenant, maintenance, antrean Chat, agenda pekan/bulan, shortcut Server/AI/Log Gangguan, heartbeat worker, assignment support, dan isolasi lampiran.
- Gate yang tetap terbuka: provider eksternal nyata, konfigurasi secret permanen, worker aktif, delivery WhatsApp/SMTP/push, tenant pilot Asy-Syifaa, staging, production, dan approval final aset visual maskot.

## 2026-12-13 — Perbaikan persistensi Provider AI Tenant — CHAT-01

- Ditemukan bug pada field status provider: `Select` dengan opsi boolean mengirim nilai nonaktif sebagai string kosong saat edit, sehingga update PostgreSQL gagal dan konfigurasi terlihat kembali ke nilai lama.
- Field `is_enabled` diganti menjadi `Toggle`; edit endpoint, model, dan status sekarang tersimpan, sementara API key dikosongkan saat edit tetap mempertahankan secret terenkripsi sebelumnya.
- Regresi `PlatformAiProviderConfigTest` lulus **5 test / 29 assertion** dengan `TEST_DB_HOST=postgres`, termasuk akses platform-only, allowlist endpoint, enkripsi API key, create, dan edit persistence. Tidak ada secret yang ditambahkan ke repository.

## 2026-12-13 — Validasi provider kompatibel lokal pada Live Chat — CHAT-01

- Provider lokal di port `20128` merespons `/v1/models` dengan HTTP 200 dan menyediakan model `hamdan-lite`; request tanpa autentikasi ditolak HTTP 401, lalu request terautentikasi berhasil HTTP 200 dengan balasan non-kosong.
- Seeder `PlatformKnowledgeSeeder` dijalankan pada database lokal yang aktif. Sebelumnya tabel knowledge resmi kosong meskipun kode seeder sudah tersedia; seeder idempotent kini membuat sumber resmi `approved`.
- Jalur aplikasi `CentralChatService` diuji dengan konfigurasi runtime sementara: provider `compatible`, model `hamdan-lite`, knowledge resmi aktif. Bukti: balasan non-kosong, **1 knowledge source**, dan **1 citation publik** tercatat pada metadata pesan.
- Smoke HTTP bergaya browser (GET `/chat` untuk cookie/token CSRF, lalu POST session dan message) lulus dengan status `ai`, balasan AI non-kosong, dan **1 citation**; kegagalan 419 pada POST tanpa cookie dinyatakan sebagai perlindungan CSRF yang benar, bukan bug widget.
- Konfigurasi provider lokal kini tersimpan pada `.env` lokal yang tidak dilacak Git agar browser dapat menguji runtime persisten; API key tidak dicetak atau dimasukkan ke repository. Gate worker, delivery, staging, dan production tetap terbuka.
- Acceptance Playwright Docker aktif lulus pada `/`, `/daftar`, dan `/chat`: widget tunggal, consent, submit message, balasan AI dari provider kompatibel, dan tanpa console/page error (`errors=[]`).
- Smoke publik fresh setelah provider/worker aktif tetap lulus **14 route × 2 viewport = 28 pemeriksaan** desktop/mobile, dengan HTTP 200, skip-link/fokus main benar, dan tanpa console error.

## 2026-12-13 — Worker dan scheduler lokal — DASH-01/MSG-01/CHAT-01

- Profile `workers` Compose diaktifkan secara lokal: scheduler, worker `notifikasi,default`, worker `broadcast`, dan worker `ai` semuanya berstatus **healthy**.
- Healthcheck service worker/scheduler diperbaiki di `docker-compose.yml` agar memeriksa command PID 1 masing-masing; healthcheck base image yang memeriksa port FrankenPHP `2019` tidak lagi menyebabkan worker selalu `starting`.
- `schedule:list --json` tetap lulus dengan heartbeat, metrics, AI tenant health, Chat SLA/anonymization/handoff prune, maintenance delivery/prune, dan broadcast prune.
- Tidak ada worker production atau delivery eksternal yang dijalankan; gate staging/production tetap terbuka.
- Log scheduler membuktikan tick aktual `platform:heartbeat`, `platform:metrics-sample`, dan `platform:chat-sla-escalate` selesai tanpa error pada menit berjalan; sample metric terbaru tersimpan pada database pusat.

## 2026-12-13 — Production compose preflight — DEC-RELEASE-GATE

- `docker compose -f docker-compose.production.yml config --quiet` lulus dengan placeholder proses untuk variable wajib `MINIO_ROOT_PASSWORD`; secret production tidak dibaca atau ditulis.
- Pemeriksaan file compose production tidak menemukan referensi project retired `pesantren-v2-live`/`pesantren-v2-stage`; hasil di `.github/copilot-instructions.md` hanya teks aturan, bukan deployment.
- Ini belum menjadi bukti runtime Hostinger, Traefik, health/HTTP production, worker production, atau routing tenant.

## 2026-12-13 — Penyelarasan permukaan dashboard dengan PRD baru — DASH-01/BLOG-01/02/03/04/MSG-01

- Registrasi panel pusat `/platform` dibersihkan dari menu legacy yang tidak ada di PRD baru: billing/langganan, invoice, katalog modul lama, pengumuman lama, dan Manajemen Proyek.
- Beranda tidak lagi membuat tautan ke resource legacy; tindakan cepat diarahkan ke Pesan Broadcast dan Blog Pusat. Registrasi resource Blog, Media, AI, Live Chat, Pusat Notifikasi, Mitra, Pendaftaran, Pendampingan, Server, Tiket Sistem, dan Log Gangguan tetap dipertahankan.
- Label dan grup navigasi diselaraskan: `Mitra`, `Tiket Sistem`, `Operasional`, `Pusat Notifikasi`, `Customer Service`, `AI Khadim Digital`, dan `Blog Pusat`.
- Halaman internal instalasi, aktivasi modul, dan pengaturan kuota tetap terdaftar untuk deep-link/alur detail, tetapi tidak tampil sebagai item sidebar terpisah.
- `route:list --path=platform` mengonfirmasi route PRD baru tetap tersedia dan route billing/proyek/pengumuman legacy tidak lagi terdaftar.
- Test panel autentik belum dapat menjalankan assertion karena PostgreSQL environment testing pada `127.0.0.1:5432` menolak koneksi; tidak ada reset database atau penghapusan volume.
- Percobaan ulang dengan `TEST_DB_HOST=postgres` tidak menghasilkan output setelah sekitar dua menit dan dihentikan; `pg_isready` sesudahnya tetap menunjukkan PostgreSQL menerima koneksi. Hasil suite belum dianggap lulus.

## 2026-12-13 — Monitoring Domain & Website sesuai PRD — DASH-01/ISO-01

- Menambahkan pemeriksaan terjadwal `platform:domain-health-check` setiap 5 menit untuk domain publik utama setiap mitra.
- Probe memeriksa DNS, sertifikat HTTPS, keterjangkauan situs publik, status HTTP, dan waktu respons; konfigurasi timeout serta IP tujuan dapat diatur melalui `config/platform.php`/environment.
- Status operasional mengikuti ambang PRD: akses gagal menjadi `Dalam Pemantauan` terlebih dahulu dan baru menjadi gangguan setelah 24 jam; respons di atas 3 detik menjadi lambat setelah tiga pemeriksaan; pemulihan memerlukan dua pemeriksaan sehat berturut-turut.
- Gangguan DNS/HTTPS langsung membuka insiden; insiden yang sama direkonsiliasi, membuat satu tiket sistem otomatis tanpa actor manusia, dibuka kembali bila kambuh, dan menutup tiket setelah pulih.
- Health check diproyeksikan ke kendala aktif dashboard per mitra dengan dampak dan label yang sesuai. Bukti database lokal: migrasi `platform_domain_health_checks` dan nullable automated ticket creator berhasil diterapkan.
- Verifikasi: `PlatformDomainMonitoringTest` lulus **3 test / 13 assertion**, `schedule:list` menampilkan cadence 5 menit, PHP lint, dan `git diff --check` lulus.
- Batas yang belum diaktifkan: fallback pengalihan ke subdomain sehat, notifikasi eksternal, pemeriksaan seluruh domain non-primary, staging/production, dan verifikasi DNS/IP nyata. Tidak ada deploy atau perubahan production.

## 2026-12-13 — Verifikasi panel pusat setelah penghapusan permukaan legacy — DASH-01

- `PlatformPanelAuthedSmokeTest` dengan `TEST_DB_HOST=postgres` lulus **6 test / 58 assertion**.
- Panel `/platform` inti, widget dashboard, sweep resource/page, grup sidebar, dan klasifikasi modul tidak menghasilkan 500.
- Assertion khusus memastikan resource billing/langganan, invoice, katalog modul lama, pengumuman lama, dan Manajemen Proyek tidak lagi diregistrasikan pada panel pusat.
- Regresi lifecycle insiden lama tetap lulus melalui `PlatformIncidentTest`: **3 test / 20 assertion**.

## 2026-12-13 — Modul sidebar Domain & Website — DASH-01

- Menambahkan halaman `/platform/domain-website` pada grup Operasional sesuai struktur PRD baru.
- Halaman menampilkan status ledger scheduler per mitra/domain, filter status dan jenis, HTTP, response time, waktu pemeriksaan, serta kendala aktif.
- Halaman bersifat baca-saja dan tidak memicu probe jaringan saat dibuka; probe tetap hanya dijalankan oleh scheduler/command.
- Akses server-side hanya untuk superadmin platform. `PlatformDomainWebsiteTest` lulus **2 test / 7 assertion** dan panel smoke tetap lulus.

## 2026-12-13 — Pengingat masa berlaku HTTPS — DASH-01/MSG-01

- Pemeriksaan domain kini membuat pengumuman inbox tenant pada H-30, H-7, dan H-1 secara idempoten.
- Stage pengingat disimpan pada ledger health; sertifikat yang diperbarui mengatur ulang stage sehingga siklus peringatan berikutnya dapat berjalan.
- Kanal WhatsApp/push tidak dipanggil otomatis dan tetap tunduk pada consent environment.
- `PlatformDomainMonitoringTest` lulus **4 test / 18 assertion**, termasuk H-30, H-7, H-1, deduplikasi, dan skenario insiden/pemulihan.

## 2026-12-13 — Runtime Live Chat dengan knowledge resmi — CHAT-01

- `platform:chat-runtime-check --strict` lulus dengan Chat/AI aktif; provider kompatibel sehat dan menyediakan 222 model. Provider Ollama yang tidak tersedia tetap dicatat gagal tanpa menggagalkan provider kompatibel yang sehat.
- Acceptance browser pada `http://127.0.0.1` lulus untuk `/`, `/daftar`, dan `/chat`: widget tunggal, consent, kirim pesan, balasan AI, dan `errors=[]`.
- Verifikasi database pesan AI terbaru menunjukkan **1 source knowledge approved** dan **1 citation publik**. Tidak ada API key atau secret dicetak.

## 2026-12-13 — Fallback otomatis Domain & Website — DASH-01/ISO-01

- Sesuai perilaku PRD, domain custom yang berstatus gangguan aktif setelah 24 jam dapat dialihkan otomatis ke subdomain tenant yang sudah berstatus `normal` dan diperiksa maksimal 10 menit sebelumnya.
- Redirect memakai 302 ke HTTPS, mempertahankan path/query, hanya berlaku GET/HEAD, dan mengecualikan admin, API, Livewire, embed, storage, health check, serta signed URL.
- Redirect berhenti setelah domain utama pulih melalui dua probe sehat berturut-turut. Guard tambahan mencegah middleware kanonisasi memantulkan fallback kembali ke domain custom.
- Halaman Domain & Website menampilkan tautan sementara yang sedang aktif.
- Skenario fallback lulus **7 assertion**, termasuk aktivasi setelah 24 jam, redirect, anti-loop, dan pemulihan.

## 2026-12-13 — Pintasan dashboard ke Domain & Website — DASH-01

- Pintasan ketiga dashboard kini menuju langsung ke `PlatformDomainWebsite::getUrl()`; anchor lama `Mitra#domains` dihapus.
- `PlatformOperationsConsoleTest --filter=test_shortcut_domain_mengarah_ke_modul_domain_website` lulus **1 test / 1 assertion**.
- Regresi penuh `PlatformOperationsConsoleTest` lulus **21 test / 142 assertion**, termasuk shortcut Domain & Website, dashboard, agenda, maintenance, Chat queue, heartbeat, support assignment, dan isolasi lampiran.

## 2026-12-13 — Audit penutup panel dan environment lokal — DASH-01/CHAT-01/BLOG-03/04

- Regresi panel pusat terbaru lulus **6 test / 59 assertion** dengan `TEST_DB_HOST=postgres`, mencakup render `/platform`, widget, seluruh resource/page, grup sidebar, pengeluaran resource legacy dari panel, dan klasifikasi modul.
- `docker compose config --quiet` lulus; app, PostgreSQL, Redis, scheduler, worker default/notifikasi, worker AI, dan worker broadcast seluruhnya berstatus **healthy**.
- `git diff --check` lulus. Peringatan CRLF dari Git hanya normalisasi line ending, bukan error validasi.
- Checklist implementasi saat ini **61/65 = 93,8%**. Sisa empat item adalah gate eksternal: domain nyata/staging, provider-worker-delivery pada acceptance environment, pilot Asy-Syifaa, dan approval aset visual final.

## 2026-12-13 — Recheck target staging

- `docker compose ls` hanya menemukan project lokal `pesantren-platform` dengan 7 service sehat; tidak ada project `pesantren-platform-stage` pada Docker Desktop lokal.
- Pencarian konfigurasi non-secret juga tidak menemukan URL/host staging yang dapat dipakai. Tidak ada deployment, pemilihan project retired, atau perubahan production dilakukan.

## 2026-12-13 — Strict media runtime lokal — BLOG-03/04

- Ditemukan gap reproducibility: image development memiliki binary ClamAV tetapi Compose belum menyediakan database signature bersama.
- `docker-compose.yml` kini memiliki volume `clamav_data` untuk app dan worker serta service `clamav-updater` pada profile `workers`, mengikuti pola production tanpa mengubah compose production.
- Setelah signature ClamAV diunduh dan app/worker direcreate, `platform:media-runtime-check --strict` lulus: antivirus `ready` dan extractor ffprobe `ready`.
- Seluruh service lokal setelah recreate tetap `healthy`; `docker compose config --quiet` dan `git diff --check` lulus.
- Regresi `CentralMediaLibraryTest` setelah perubahan Compose lulus **32 test / 114 assertion**; upload, retry, quota, scanning, durasi, media privat/publik, referensi, galeri, cover, dan isolasi host/tenant tetap aman.

## 2026-12-13 — Isolasi test runtime provider — CHAT-01/MSG-01

- Setelah provider kompatibel lokal diaktifkan persisten, `CentralChatRuntimeCheckTest` sempat membaca provider environment tambahan di luar fixture Ollama dan gagal pada jumlah request/exit code.
- Test diperbaiki dengan mengosongkan `ai.router.defaults` pada `setUp`, sehingga fixture hanya menguji provider yang sengaja dipilih pada chain; konfigurasi runtime aplikasi tidak diubah.
- Regresi gabungan setelah perbaikan lulus **12 test / 59 assertion** untuk runtime Chat, cadence scheduler, reminder maintenance, consent delivery, revision, dan pruning.
- Smoke HTTP setelah recreate app/worker mengembalikan HTTP 200 pada `/up`, `/`, `/chat`, dan `/platform/login`.

### 13 Desember 2026 — Live Chat AI, maskot Khadim

- Lottie memakai 24 pose jalan dari sprite sheet 6×4 yang valid. Lambaian memakai 16 pose transparan yang sudah dipisah menjadi frame individual agar tidak terjadi crop silang antar sel. Siklus jalan memakai durasi 1,2 detik per 150 px dan perpindahan linear agar langkah kaki tidak tampak meluncur.
- Pemeriksaan render menemukan lembar lambaian 24 pose sebelumnya berukuran non-persegi dan menyebabkan potongan silang. Runtime kini memakai `khadim-actions-frames.json` dengan PNG individual 312×312 untuk setiap frame lambaian dan jalan.
- Bubble sapaan tampil pada widget halaman biasa, bergerak bersama Khadim, berpindah sisi saat mendekati tepi, membuka panel saat diklik, dan disembunyikan ketika panel terbuka. Halaman /chat tidak merender bubble.
- Build lokal berhasil. Chromium memuat semua frame individual yang diuji tanpa potongan, bubble dapat dibuka dan ditutup, drag ke sudut berhasil tanpa perubahan ukuran pada / 1280×844 dan /chat 390×844. Sentuhan perangkat fisik belum diuji.

### 13 Desember 2026 — Hardening PRD module plan

- Aktivasi pendaftaran sekarang mendaftarkan domain subdomain kanonis `[slug].pesantren.online` melalui `PlatformTenantDomain`; instalasi manual memakai builder yang sama.
- Penolakan pendaftaran mengirim alasan ke email pendaftar melalui `PlatformInstitutionRejectionMail`. Halaman aktivasi aktif menyediakan tombol `Masuk ke ruang kerja`.
- Chat tertutup menolak pesan baru dengan HTTP 409 tanpa memanggil AI. Chat AI fail-closed saat knowledge resmi kosong/gagal dibaca dan mengarahkan pengunjung ke petugas.
- Timeout handoff satu jam sekarang diproses otomatis oleh command `platform:chat-handoff-timeout` setiap menit. Statistik dan eskalasi memakai `handoff_at` sebagai awal SLA bila tersedia.
- Delivery maintenance menambahkan tenant pada recipient key WhatsApp. WhatsApp hanya dicatat sukses jika payload mengembalikan `sent=true`; hasil push kini diteruskan ke ledger. Broadcast menolak audience invalid di service boundary.
- Bukti verifikasi: `PlatformInstitutionLeadTest` **8/50**, Chat hardening **3/9**, maintenance + broadcast + scheduler **13/128**, lint PHP dan `git diff --check` lulus. Compose lokal tetap memakai project `pesantren-platform`.
- Regresi tiga fixture demo yang sebelumnya gagal karena `APP_ENV=local` meminta database tenant `tenantdemo` diulang dengan `APP_ENV=testing` dan lulus **3/25**. Provider eksternal, pilot, staging, production, dan approval aset maskot belum diverifikasi.

### 13 Desember 2026 — Operasional delivery, knowledge, dan aktivasi

- Action `Ganti email aktivasi` tersedia untuk pendaftaran accepted yang belum aktif. Sistem memvalidasi email, mencegah konflik akun, mencatat email lama/baru, lalu petugas dapat mengirim ulang token terbaru.
- Knowledge Resmi menampilkan owner, asal sumber, audience, dan menyediakan pembuatan revisi dari versi approved sebagai draf versi berikutnya. Metadata dipertahankan sampai approval.
- Hasil pengiriman tersedia pada modal read-only maintenance dan broadcast dengan status per kanal, alasan gagal, waktu, dan recipient key tanpa nomor WhatsApp.
- Publish broadcast dan scheduler maintenance kini menggunakan job queue `broadcast` dengan `tries=1`; delivery tetap idempoten dan outcome dicatat ledger.
- Label konfirmasi broadcast diperjelas untuk memastikan penerima adalah pengguna mitra yang dituju dan bersedia menerima pesan.
- Inbox operator mengambil 100 pesan terbaru, bukan 100 pesan pertama. UI memberi penanda saat transcript lebih panjang dari pratinjau.
- Transcript operator kini memakai komponen Livewire dengan 50 pesan per batch dan tombol `Muat pesan sebelumnya`; akses operator tetap diperiksa server-side. `CentralChatTranscriptTest` lulus **1/4**.
- Bukti pada snapshot historis ini: pendaftaran + knowledge + panel **19/134**, maintenance + broadcast **14/66**, transcript **1/4**, `view:cache`, lint PHP, dan `git diff --check` lulus. Acceptance browser MSG-01 kemudian ditutup pada fixture disposable; provider nyata, pilot, staging, dan production tetap menjadi gate terpisah.
# 2026-12-15 — Hardening close Live Chat dan verifikasi lintas halaman

- Ditemukan bug nyata pada widget Live Chat: saat maskot Khadim diseret tepat menutupi tombol `×`, `.khadim-path` dengan `z-index: 10001` menangkap pointer event sehingga panel tidak dapat ditutup.
- Perbaikan diterapkan pada `resources/css/public-home.css`: root `.central-chat` sekarang berada pada `z-index: 10002`, di atas layer maskot. Backend, endpoint chat, consent, handoff, dan API tidak diubah.
- Smoke browser Playwright menguji halaman publik resmi dan katalog `/modul/*` pada desktop 1440×900 serta mobile 390×844. Setiap widget diuji buka, tutup tombol, tutup `Escape`, dan maskot diposisikan sengaja di atas tombol tutup. `/chat` diuji sebagai halaman penuh; `/v3` diuji tanpa widget. Rute resmi yang valid lulus tanpa console error.
- `CentralChatWidgetTest` lulus **4 test / 62 assertion**; `npm run build` lulus dengan **862 modules transformed**; `git diff --check` dan `py_compile` smoke runner lulus.
- `PanelSmokeTest` lulus dalam suite penuh. Suite PHPUnit penuh belum menjadi PASS: proses dihentikan signal 9 setelah `PanelThemeTest` lulus, sehingga hasil penuh harus dianggap belum selesai.
- Snapshot Docker terakhir: `app`, PostgreSQL, Redis, scheduler, worker AI sehat; worker default sedang restart dan worker broadcast unhealthy. Ini blocker verifikasi backend/queue lokal, bukan akibat perubahan z-index yang hanya menyentuh widget.
- `docker-compose.production.yml config --quiet` lulus dengan placeholder proses untuk variable wajib; secret runtime asli tidak tersedia di mesin lokal sehingga deployment/health production belum diverifikasi. Perubahan tetap berada di branch fitur; tidak ada push ke `main`, deploy, atau perubahan VPS/Asy-Syifaa.

# 2026-12-15 — Revalidasi modul Akademik dan Akuntan

- Fixture `AkademikServiceTest` disesuaikan dengan arsitektur panel aktual: tenant test central tidak lagi mencoba membuat database fisik, modul Akademik diaktifkan pada fixture, dan assertion memakai nama route panel tenant yang benar. Batch lulus **4 test / 16 assertion**.
- Ditemukan `419 CSRF` pada test alur pembalikan jurnal Akuntan karena request test belum mengirim token seperti browser. Test diperbaiki memakai helper CSRF yang sudah tersedia; proteksi production tetap aktif. Batch `AkuntanModulTest` lulus **5 test / 33 assertion**.
- Saat revalidasi terakhir, semua service Docker lokal (`app`, PostgreSQL, Redis, scheduler, worker, worker AI, worker broadcast, dan ClamAV updater) berstatus **healthy**.
- Perubahan belum di-commit/push pada snapshot ini. Gate yang masih terbuka: full PHPUnit tanpa penghentian resource, acceptance eksternal/provider nyata, staging/production, pilot Asy-Syifaa, dan approval aset visual final.

# 2026-12-15 — Hardening API tenant dan resource test lokal

- Menambahkan `InitializeTenancyForApiRequests` untuk route `/api/tenant/*`: host tenant di-resolve sebelum `auth:sanctum`, konteks tenant dibersihkan pada `finally`, dan guard auth di-reset untuk mencegah konteks/user token terbawa antar-request pada worker long-lived.
- Menambahkan middleware tersebut ke prioritas sebelum `AuthenticatesRequests`; menghapus middleware `auth:sanctum` duplikat dari `ThemeApiController` agar tidak mendahului resolver tenant.
- `ThemeApiTest` lulus **1 test / 18 assertion**: tenant A berhasil membaca/menyimpan tema, host pusat ditolak 404, token A ditolak pada tenant B, dan koneksi database tenant tetap terisolasi.
- PostgreSQL lokal sempat kehabisan `/dev/shm` akibat 37 database tenant disposable dari percobaan test; hanya database berpola `tenanttheme-api-*` dan row central `theme-api-*` yang dibuat oleh test ini dibersihkan. Setelah restart service, PostgreSQL kembali healthy dan `/dev/shm` terpakai 1%.
- Gate lokal yang masih terbuka: full PHPUnit stabil, smoke ulang setelah perubahan API, commit/push branch fitur, serta staging/production/provider eksternal/pilot Asy-Syifaa dan approval aset visual.

# 2026-12-15 — Regresi akhir setelah hardening API

- `ThemeApiTest` tetap lulus **1 test / 18 assertion** setelah teardown test diperkuat untuk menghapus database dan row tenant disposable.
- `PanelSmokeTest` lulus **9 test / 20 assertion**; `CentralChatWidgetTest` lulus **4 test / 63 assertion**.
- PostgreSQL, app, Redis, scheduler, worker default, worker AI, worker broadcast, dan ClamAV updater seluruhnya healthy. Database disposable `tenanttheme-api-*`, row `theme-api-*`, dan penggunaan `/dev/shm` setelah test kembali bersih/1%.
- Lint PHP, `git diff --check`, dan `docker compose config --quiet` lulus pada snapshot ini. Branch masih belum di-commit/push; gate eksternal dan full PHPUnit tetap terbuka.

# 2026-12-15 — Koreksi akhir API tenant dan regresi publik

- Resolver tenant API diperluas ke middleware group `api`, tetapi hanya membuka konteks tenant untuk route yang benar-benar memakai `auth:sanctum`. Endpoint publik tetap berjalan tanpa tenant; `/api/wilayah/provinces` merespons **HTTP 200**.
- `ThemeApiTest` lulus **1 test / 19 assertion** setelah verifikasi tambahan bahwa middleware resolver masuk ke group `api` dan berada sebelum prioritas autentikasi.
- `PanelSmokeTest` lulus **9 test / 20 assertion** dan `CentralChatWidgetTest` lulus **4 test / 63 assertion** setelah perubahan global API; seluruh service Docker lokal tetap healthy.
- PHP lint, `git diff --check`, pemeriksaan prioritas middleware, dan `docker compose config --quiet` lulus. Tidak ada database/row disposable test yang tersisa dan PostgreSQL `/dev/shm` kembali 1%.
- Estimasi menuju commit/push branch fitur: pemeriksaan final dan staging lokal sekitar **30–60 menit**. Full PHPUnit stabil, provider/delivery eksternal, staging/production, pilot Asy-Syifaa, dan approval aset visual tetap merupakan gate terpisah sehingga belum dapat diberi estimasi selesai tanpa bukti environment/keputusan terkait.

# 2026-12-15 — Regresi lokal release setelah runner diperbaiki

- `scripts/test-local.ps1` sekarang memilih runtime PHP yang memuat `pdo_sqlite` dan menerima `TEST_POSTGRES_ADMIN_PASSWORD`; ini memperbaiki kegagalan tooling sebelum PHPUnit dimulai.
- Regresi lokal lulus: Unit **161/463**, CMS/Media/Blog **77/396**, Live Chat/Embed **57/521**, autentikasi **36/166**, domain/isolasi tenant **45/133**, dan platform/operasional **138/917**.
- Total bukti batch saat ini: **514 test / 2.596 assertion** lulus. Batch ini bukan pengganti full Feature suite; AI dan modul tenant lain masih perlu dijalankan.
- Seluruh service Docker development (`app`, PostgreSQL, Redis, scheduler, worker, worker AI, worker broadcast, ClamAV updater) tetap healthy. Branch fitur sudah dipush dan belum masuk `main`/production.

# 2026-12-15 — Deploy live dan verifikasi edge production

- `f4d2b221` sudah dipush ke `origin/main`; cron pull-based VPS mengambil perubahan dan rollout sempat menampilkan 404 edge singkat saat restart.
- Verifikasi stabil setelah rollout: `https://pesantren.online/` **HTTP 200**, `/up` **HTTP 200**, `/platform/login` **HTTP 200**, dan `/api/wilayah/provinces` **HTTP 200**.
- Behavioral probe `GET /api/tenant/themes` pada host pusat berubah menjadi **HTTP 404 JSON**, sesuai middleware tenant API baru; sebelumnya masih 401 sebelum deploy.
- Tidak ada akses SSH langsung dari laptop untuk membaca `git rev-parse`/status container VPS, sehingga identitas commit di server tidak diverifikasi lewat SSH. Bukti live berasal dari edge HTTP dan commit `origin/main`.
- Batch AI tenant yang sedang berjalan dihentikan ketika pemilik produk memprioritaskan deploy; batch tersebut belum memiliki exit summary dan tidak boleh dianggap lulus. Tenant Asy-Syifaa tidak disentuh.


## 2026-12-19 — Aksesibilitas shell dan editor pusat — ISO-01/TEN-01/COM-01

- Navigasi panah command palette tidak lagi mengambil alih caret saat kolom pencarian fokus. Landmark `main` bertingkat di shell dan editor diganti dengan elemen konten biasa; error validasi pada editor Mitra, Akses, Notifikasi, dan Provider AI kini terhubung ke kontrol melalui `aria-invalid`/`aria-describedby`.
- Pemeriksaan hanya berupa tinjauan source dan diff. Tes, build, browser, scan otomatis, dan assistive technology dilewati sesuai instruksi pemilik; konformansi WCAG belum ditentukan.
- ISO-01: konfigurasi cookie sesi kini mengaktifkan flag `Secure` secara default saat `APP_ENV=production`; nilai `SESSION_SECURE_COOKIE` eksplisit tetap dihormati. Perilaku runtime tidak diperiksa sesuai instruksi pemilik.

## 2026-12-19 — Koreksi alur MFA pusat — ISO-01

- Tinjauan source Filament menemukan bahwa challenge TOTP login berlangsung sebelum guard berisi pengguna terautentikasi. `PlatformAppAuthentication` kini menerima secret operator pending yang diberikan oleh closure challenge login dan mengunci pemakaian ulang berdasarkan scope secret sampai guard memiliki ID operator; jalur konfigurasi setelah login tetap dibatasi ke operator pusat.
- Enrollment TOTP kini memakai `PlatformEmailAuthentication` juga untuk pengiriman dan konsumsi OTP email, menjaga pengikatan sesi, hash cache, lock konsumsi satu kali, dan pembatasan kegagalan yang sama dengan provider pusat.
- Pemeriksaan hanya membaca source dan dokumentasi. Tidak ada test, build, lint, browser, Docker, atau runtime check sesuai instruksi pemilik. Ketersediaan lock cache lintas instance dan keberhasilan challenge login belum diverifikasi di runtime.

## 2026-12-19 — Batas isi tiket dukungan — SUP-01/SUP-02, PRD Q10

- PRD Redesign `SUP-01/SUP-02` dan PRD Dashboard §6 mengatur alur tiket serta izin server, tetapi akses isi dukungan tanpa persetujuan tenant dan prosedur darurat masih menjadi pertanyaan Q10.
- Source memperlihatkan `/platform/support-desk` mengirim isi tiket kepada semua superadmin pusat; route lampiran juga mengizinkan superadmin pusat, sementara staf tenant dibatasi ke tenant aktif yang cocok. Hak ini tidak tunduk pada grant JIT diagnostik, yang hanya membaca diagnostik dan hitungan kasus.
- Kontrak autentikasi kini mencatat model pilihan akses menurut kelas data: diagnostik, isi kasus/lampiran, data tenant di luar kasus, dan pengecualian darurat. Rekomendasi benchmark AWS, Google Cloud, dan Microsoft mendukung pemisahan metadata dari konten, akses berbasis alasan/tiket, persetujuan yang dapat dipilih, pembatasan waktu/cakupan, dan jejak audit. Ini rancangan yang fleksibel, bukan keputusan untuk mengubah akses saat ini; Q10 tetap menunggu pemilik produk.
- Tidak ada perubahan route/policy akses tiket pada irisan ini. Tidak ada test, build, browser, atau runtime check yang dijalankan.

## 2026-12-19 — Audit jejak baca tiket dan lampiran — SUP-01/SUP-02, PRD Q10

- Source `PlatformSupportController` mengirim isi tiket/balasan kepada seluruh superadmin pusat; `PlatformSupportAttachmentController` mengizinkan unduhan superadmin serta staf tenant pada tenant yang cocok. Kedua controller tidak menulis event audit untuk akses baca/unduh.
- `PLATFORM-SUPPORT-ACCESS-CONTRACT.md` kini merinci policy yang dapat dipilih per tenant/kontrak: petugas kasus dengan audit, persetujuan tenant sebagai default yang direkomendasikan, dan emergency break-glass yang tetap nonaktif; perilaku superadmin saat ini dicatat sebagai mode transisi saja. Ini belum menjadi keputusan policy atau perubahan route karena Q10 masih terbuka.
- Tidak ada test, build, lint, browser, Docker, atau runtime check yang dijalankan.

## 2026-12-19 — Pencatatan akses isi tiket dan unduhan lampiran — SUP-01/SUP-02, PRD Q10

- Render daftar kasus pada `/platform/support-desk` mencatat `support.ticket.queue.viewed` dengan ID tiket/tenant yang dikembalikan; setiap render detail mencatat event `support.ticket.content.viewed`; unduhan lampiran yang lolos otorisasi mencatat `support.attachment.downloaded` sebelum file dikirim.
- Metadata audit hanya memuat ID tenant/tiket/lampiran, jumlah hasil, dan kanal akses; subjek, konten, balasan, nama/path lampiran, serta alasan tidak disalin. Kegagalan audit menggagalkan render queue/detail atau unduhan.
- Perubahan ini meningkatkan atribusi akses sambil mempertahankan izin yang ada; tidak memilih mode konten, persetujuan tenant, atau prosedur darurat Q10.
- Tidak ada test, build, lint, browser, Docker, atau runtime check yang dijalankan sesuai instruksi pemilik.

## 2026-12-19 — Tutup bypass step-up publikasi artikel — CMS-02/ISO-01

- Tinjauan silang route dan controller menemukan bahwa `PATCH /platform/central-articles/{article}` menerima status `scheduled`/`published` tanpa middleware step-up, sehingga perubahan publikasi bisa melewati endpoint publish yang sudah diamankan.
- Middleware `EnsurePlatformArticlePublicationStepUp` kini menerapkan bukti step-up kondisional pada route simpan: draf biasa dan revisi draf artikel terbit tidak tertahan; penjadwalan/publikasi draf serta perubahan atau pembatalan artikel terjadwal memerlukan step-up password + TOTP yang sama. Aksi publish/cancel/withdraw tersendiri tetap memakai middleware step-up langsung.
- Pemeriksaan dilakukan melalui pembacaan route, controller, dan editor Vue saja. Tidak ada test, build, lint, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-19 — Audit cakupan step-up aksi pusat — ISO-01/SUP-03/TEN-04/CMS-02

- Pemeriksaan source route untuk pengguna/peran, tenant/domain, aktivasi modul, konfigurasi provider AI, publikasi artikel, ekspor audit, pengelolaan sesi, dan operasi maintenance/broadcast menunjukkan middleware step-up ada pada aksi sensitif yang tercakup. Perubahan artikel melalui PATCH memakai middleware kondisional yang dibahas pada catatan CMS-02.
- Pada saat audit route, draft instalasi tenant masih disimpan terenkripsi di sesi operator; perubahan berikutnya memindahkannya ke central DB pada irisan TEN-04. Provisioning tenant persisten tetap memakai step-up. Pengakhiran grant support tidak meminta step-up agar akses dapat dicabut segera; pengelolaan sesi tetap dilindungi step-up.
- Audit ini hanya mencakup route yang terdaftar dan controller terkait; aksi Livewire/Filament di luar route tersebut serta bukti middleware di runtime belum diverifikasi. Tidak ada test, build, lint, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-19 — Terapkan timeout sesi operator pada Livewire — ISO-01

- Pemeriksaan source Livewire menunjukkan route update memakai middleware group `web`, tetapi path-nya `/livewire/update`; `EnsureCentralPlatformMfa` sebelumnya hanya memeriksa `/platform/*`, sehingga aksi Filament seperti pengelolaan MFA tidak mengulang timeout/revocation/session-registry check.
- Middleware kini menerapkan kontrak sesi pada route `/platform/*` serta endpoint Livewire update/upload di host pusat untuk akun pusat. Route publik lain dan host tenant tetap dilewati.
- Source dan urutan middleware diperiksa; tidak ada test, build, lint, browser, Docker, atau runtime check sesuai instruksi pemilik. Perilaku request Livewire dan cakupan upload Livewire belum diverifikasi di runtime.

## 2026-12-19 — Persistensi draft onboarding tenant — TEN-04

- Draft instalasi kini disimpan per operator di central DB dalam bentuk ciphertext Laravel; draft session dari versi sebelumnya dimigrasikan saat dibaca. Draft dapat dihapus dari UI, terhapus bersama akun operator, dan baru dibersihkan otomatis setelah seluruh pemeriksaan readiness lulus.
- Saat readiness belum lulus atau provisioning melempar error, draft tetap dipertahankan. Tombol instalasi dinonaktifkan setelah hasil gagal agar operator tidak mengulang ID tenant yang sudah tercatat. Tenant gagal tetap nonaktif dan pemulihan provisioning tetap memerlukan irisan repair terpisah.
- Ketersediaan tabel diperiksa sebelum dipakai agar sesi lama tetap menjadi fallback selama migration rollout. Retensi otomatis draft belum ditetapkan; draft yang ditinggalkan tetap perlu dihapus operator.
- Tidak ada test, build, lint, browser, Docker, atau runtime check sesuai instruksi pemilik. Migration dan alur lanjut lintas login belum dijalankan.

## 2026-12-19 — Audit pembacaan tiket pada Theme 1 — SUP-02/SUP-03/SUP-04/ISO-01

- `PlatformSupportController` kini mencatat pembacaan antrean dan detail melalui `AuditLogger`; metadata hanya berisi ID tiket/tenant, jumlah hasil, dan kanal akses, tanpa subjek, uraian, balasan, atau metadata lampiran.
- Kontrak akses dukungan mencakup route Theme 1 dan bridge Filament. Policy konten tetap configurable per tenant/kontrak; rekomendasi `tenant_approval_required` dan break-glass nonaktif dicatat sebagai baseline desain, sedangkan Q10 dan implementasi alur persetujuan tenant tetap terbuka karena berada di luar scope panel pusat.
- Gagal mencatat audit menghentikan response yang memuat konten. Izin baca yang ada belum berubah; pembatasan policy belum diterapkan.
- Pemeriksaan hanya melalui pembacaan source dan dokumen. Tidak ada test, build, lint, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-19 — Audit mutasi tiket support — SUP-04/ISO-01

- Route Theme 1 dan bridge Filament kini mencatat perubahan assignment/kategori/prioritas/status serta pembuatan balasan/catatan internal ke audit log. Balasan tidak disalin ke metadata; perubahan terstruktur hanya menyimpan field yang berubah dan nilai ID/enum sebelum-sesudah.
- Mutasi tiket, balasan, riwayat status, dan audit dijalankan di transaksi koneksi pusat yang sama, sehingga kegagalan menulis audit membatalkan perubahan tiket.
- Tidak ada perubahan policy baca atau isolasi tenant. Pemeriksaan source-only; tidak ada test, build, lint, browser, Docker, atau runtime check.

## 2026-12-19 — State unauthorized Command Palette — WEB-04/DASH-01

- Pencarian global kini membedakan respons HTTP 401/403 dari kegagalan jaringan/server, menghapus hasil yang mungkin tersimpan, dan menampilkan pesan akses ditolak yang eksplisit. Error selain unauthorized tetap menyediakan retry.
- Endpoint dan otorisasi server-side tidak berubah. Pemeriksaan hanya melalui source/diff; tidak ada test, build, lint, browser, Docker, atau runtime check.

## 2026-12-19 — State unauthorized Provider AI — DASH-01/ISO-01

- Pencarian, health check, dan penyimpanan konfigurasi Provider AI kini menangani respons 401/403 terpisah dari error jaringan/server. State unauthorized menyembunyikan list/editor dan mengosongkan API key yang sedang diketik; stale state hanya dipertahankan untuk kegagalan non-otorisasi.
- Server tetap mengirim penanda `has_api_key`, bukan nilai key; model mengenkripsi dan menyembunyikan kolom API key. Usage AI tenant tetap diagregasi menurut `runtime_scope`.
- Pemeriksaan hanya melalui source dan diff. Tidak ada test, build, lint, browser, Docker, atau runtime check.

## 2026-12-19 — Keputusan baseline akses konten dukungan — SUP-01/SUP-02/ISO-01, PRD Q10

- Pemilik memilih policy fleksibel per kelas data dan kontrak tenant: konten yang tenant kirim di tiket mengikuti `case_assigned_audited` (petugas ditugaskan, tiket terkait, alasan, baca-saja, grant konten terpisah maksimal 30 menit, MFA ulang, audit); kontrak tenant dapat mewajibkan persetujuan tenant per kasus/lampiran.
- Data operasional di luar tiket default-deny dan perlu persetujuan admin tenant untuk cakupan objek tertentu. Emergency break-glass tetap nonaktif sampai SOP dan pemisahan persetujuan disetujui.
- PRD Q10 dan kontrak support/authentication kini mencatat keputusan arah serta benchmark AWS, Google Cloud, dan Microsoft. Codebase belum memiliki enforcement assignment/content-grant, policy tenant/kontrak, atau approval tenant; akses superadmin berdiri masih menjadi gap sampai alur tersebut diimplementasikan.
- Tidak ada test, build, lint, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-19 — Grant konten tiket terikat sesi — SUP-01/SUP-02/ISO-01

- Panel pusat kini mengirim metadata antrean tanpa subjek; detail tiket, balasan, catatan, dan lampiran hanya dikirim kepada petugas yang ditugaskan setelah grant `ticket_content_read_only` aktif untuk tiket yang sama. Aktivasi meminta alasan, password + TOTP step-up, dan grant maksimal 30 menit.
- Grant diagnostik maupun konten terikat ke sesi browser melalui HMAC ID sesi; ID sesi mentah tidak disimpan. Grant berakhir pada timeout, sesi berubah, tiket ditutup, atau assignment berubah. Reply dan download memeriksa ulang grant; event audit hanya mencatat ID/tindakan, tanpa konten.
- Ringkasan Dashboard, alert, dan TenantDetail berhenti mengirim subjek/objek tiket. Kasus pusat/tamu tanpa `tenant_id` tetap metadata-only. Policy kontrak yang mewajibkan persetujuan admin tenant, consent workflow, dan akses data di luar tiket belum tersedia dan harus fail-closed sebelum dipakai.
- Pemeriksaan hanya melalui source/documentation. Tidak ada test, build, lint, browser, Docker, atau runtime check.

## 2026-12-19 — Rekonsiliasi kontrak akses tiket — SUP-01/SUP-02/ISO-01

- Pemeriksaan source lanjutan mengonfirmasi grant `ticket_content_read_only` membatasi pembacaan konten tenant; aksi reply hanya menulis ke percakapan dukungan pusat pada tiket yang sama dan memiliki event audit tersendiri tanpa payload. Kontrak kini membedakan kedua tindakan tersebut.
- Dokumen kontrak sebelumnya masih menyebut service hanya mendukung scope diagnostik dan mencatat kondisi awal sebagai keadaan saat ini. Status implementasi diperbarui; temuan pra-hardening dipertahankan sebagai histori bertanggal.
- `AdminPanelProvider` tidak mendaftarkan page bisnis pusat. `TenantPanelProvider` menemukan page Filament legacy `SupportDesk`, tetapi `canAccess()` mewajibkan panel `admin`, sehingga tenant ditolak. Jika page itu kelak diregistrasikan pusat, ia tetap perlu guard grant konten karena implementasi legacy belum memakai guard tersebut.
- Kebijakan persetujuan tenant per kontrak belum dapat dikonfigurasi atau ditegakkan karena belum ada sumber policy maupun consent flow. Alasan disimpan terenkripsi pada grant, bukan plaintext di metadata audit. Grant pusat/tamu `tenant_id = null` juga tetap belum didukung.
- Pemeriksaan source dan dokumen saja; tidak ada test, build, lint, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-19 — Isolasi siklus hidup grant antar-sesi — SUP-01/SUP-02/ISO-01

- Tinjauan JIT menemukan bahwa render support desk dari sesi browser kedua mengakhiri grant sesi pertama karena perbedaan HMAC sesi. `activeFor()` kini mengabaikan grant lain yang masih berlaku, sambil tetap mengakhirinya jika kedaluwarsa atau tiket ditutup/dialihkan. Sesi kedua tidak memperoleh isi tiket; permintaan aktivasi baru tetap melewati step-up dan alur start yang sudah ada.
- Kontrak support/autentikasi menjelaskan perilaku lintas-sesi tersebut. Grant lama dapat diganti lewat aktivasi baru setelah step-up; render GET tidak lagi melakukan pencabutan implisit.
- Pemeriksaan dilakukan dengan membaca alur service dan dokumentasi. Tidak ada tes, build, lint, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-19 — Validasi target sebelum mengganti grant JIT — SUP-01/SUP-02/ISO-01

- Aktivasi grant baru kini mengunci dan memvalidasi tenant, status, serta assignment tiket target sebelum mengakhiri grant aktif dari sesi browser lain. Request dengan target tiket yang tidak valid tidak lagi mencabut grant lama.
- Kontrak support diperbarui agar perilaku penggantian lintas-sesi dan urutan validasinya eksplisit.
- Pemeriksaan hanya melalui source dan dokumentasi. Tidak ada tes, build, lint, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-19 — Pemulihan sintaks editor notifikasi — COM-03/COM-04

- Audit source menemukan fallback string kosong pada `NotificationEditor.vue` kehilangan tanda kutip penutup dan membuat deklarasi form serta `errorFor()` tidak valid secara sintaks. Nilai default dipulihkan ke `''`, mengikuti bentuk sebelumnya di diff lokal.
- Pencarian pola serupa pada halaman dan komponen Vue `/platform` tidak menemukan kecocokan tambahan.
- Tidak ada build, lint, test, browser, Docker, atau runtime check sesuai instruksi pemilik; kompilasi tetap belum diverifikasi.

## 2026-12-19 — Rekap audit source Theme 1 dan batas verifikasi — ISO-01/SUP-01/SUP-02/SUP-03/SUP-04/COM-03/COM-04

- Audit statis mengonfirmasi 33 halaman Vue `/platform` memakai `PlatformAppLayout`; 26 mengimpor `PlatformState`. Tujuh halaman lain adalah editor/diagnostik dengan props server dan status formulir atau metrik khusus. Setiap file halaman yang memuat `<table>` juga memuat `data-label`; ini hanya bukti pola source, bukan bukti tampilan responsif.
- Login memakai guard default `web`; panel mendaftarkan TOTP lebih dahulu dengan email OTP sebagai fallback kompatibilitas. `PlatformLogin` menambah limiter per akun yang di-hash dan memakai limiter IP bawaan Filament. Middleware pusat menetapkan idle 30 menit dan absolut 8 jam pada route `/platform` serta Livewire host pusat. Runtime challenge/setup masih belum dibuktikan.
- Gap yang tetap terbuka: CSP report-only belum dipasang; policy persetujuan tenant per kontrak dan consent flow belum tersedia; email OTP masih dapat menjadi faktor login untuk kompatibilitas; telemetry queue per tenant belum tersedia sehingga nilainya harus tetap “Belum ada data”.
- Tidak ada test, build, lint, `git diff --check`, browser, Docker, atau runtime check. Gerbang tersebut sengaja dilewati sesuai instruksi pemilik; audit dan implementasi belum dapat dinyatakan selesai atau siap produksi.

## 2026-12-19 — Petunjuk privasi alasan grant konten — SUP-01/SUP-02/ISO-01

- Form permintaan grant baca isi tiket kini menjelaskan agar operator tidak menyalin nama santri, kontak pribadi, kata sandi, token/API key, kode MFA, atau isi tiket ke alasan. Form menyebut alasan terenkripsi dan audit hanya menyimpan ID/tindakan.
- Perubahan ini mengarahkan penggunaan alasan ke uraian tindakan teknis; tidak menambah klaim pemindaian otomatis atas teks bebas.
- Tidak ada tes, build, lint, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-19 — Redaksi User-Agent pada ledger audit — ISO-01/SUP-04

- Audit source menemukan metadata sudah melewati `redactMetadata()`, sedangkan header `User-Agent` direkam langsung. `AuditLogger` kini menerapkan `redactText()` yang sama sebelum menyimpan header agar bearer token, JWT, atau pola kredensial key/value ikut disensor.
- Nilai User-Agent normal tetap dipertahankan untuk konteks audit; nilai yang tidak tersedia tetap `null`.
- Tidak ada tes, build, lint, `git diff --check`, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-19 — Redaksi User-Agent registry sesi — ISO-01

- Audit lanjutan menemukan registry sesi operator menyimpan User-Agent mentah dan mengirimkannya ke UI keamanan sesi. Teks baru kini disensor sebelum disimpan, dan nilai lama juga disensor saat dibaca/dikirim ke UI.
- Redaksi memakai pola yang sama dengan audit log; teks browser normal tetap terbaca dan secret yang cocok pola tidak dipaparkan.
- Tidak ada tes, build, lint, `git diff --check`, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-19 — Pelepasan API key dari state editor — ISO-01

- Audit source memastikan API key provider AI disembunyikan dari serialisasi model, dipetakan ke halaman hanya sebagai boolean `has_api_key`, serta disimpan terenkripsi.
- Editor `/platform` kini mengosongkan input API key setelah request simpan selesai, termasuk ketika respons gagal atau jaringan terputus, agar nilai yang baru diketik tidak menetap dalam state komponen.
- Kebijakan tiket mengikuti PRD Q10 dan `PLATFORM-SUPPORT-ACCESS-CONTRACT.md`: baseline grant konten untuk petugas yang ditugaskan tetap dipakai; mode approval kontrak belum diklaim aktif karena consent flow belum tersedia. Tidak ada tes, build, lint, `git diff --check`, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-19 — Policy akses isi tiket per tenant — SUP-01/SUP-02/ISO-01, PRD Q10

- Menindaklanjuti Q10, editor mitra pusat kini menyimpan `support_access_policy` pada metadata tenant dan memasukkan perubahan ke konfirmasi serta audit snapshot. Tenant lama dan baru memakai `case_assigned_audited` sebagai default.
- Policy `tenant_approval_required` dan nilai policy tak dikenal gagal-closed: grant konten baru ditolak dan konten tidak dikirim ke UI selama consent flow tenant belum tersedia. Mengubah policy mengakhiri grant konten aktif tenant itu dan mencatat pencabutan; route edit tenant memakai step-up.
- Endpoint detail tiket kini memvalidasi grant sebelum mengambil konten penuh dan memvalidasi ulang sesudah query; perubahan policy bersamaan tidak mengirim isi tiket ke response.
- `PLATFORM-SUPPORT-ACCESS-CONTRACT.md` dan PRD Q10 diperbarui agar membedakan policy yang dapat dikonfigurasi dari approval per kasus/lampiran yang belum tersedia. Tidak ada test, build, lint, `git diff --check`, browser, Docker, atau runtime check sesuai instruksi pemilik; perilaku masih perlu dibuktikan setelah pengguna meminta verifikasi.

## 2026-12-19 — CSP report-only awal pada panel pusat — ISO-01

- `SecurityHeaders` kini menambahkan `Content-Security-Policy-Report-Only` hanya pada `/platform`, memakai `Reporting-Endpoints` + `report-to` dan `report-uri` sebagai fallback browser; header tidak memblokir request dan tidak mengubah CSP frame-ancestors yang sudah diterapkan untuk panel pusat.
- `/api/security/csp-report` menerima laporan JSON hanya pada host pusat, maksimal 64 KiB dan 20 laporan per batch, dibatasi 60 request/menit, lalu mencatat jumlah per directive dari daftar tetap. URL dokumen, blocked URI, sampel skrip, IP, dan payload penuh tidak dicatat; tidak ada pengecualian CSRF baru.
- CSP report-only belum ditinjau dari telemetry browser dan policy belum boleh dipromosikan menjadi pemblokir. Tidak ada tes, build, lint, `git diff --check`, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-19 — Minimasi PII pada audit profil tenant — ISO-01/SUP-04

- Audit source menemukan snapshot `tenant.updated` menyimpan nama narahubung, email, telepon, alamat, dan koordinat mentah pada metadata `before`/`after`.
- Snapshot kini menghilangkan nilai kontak dan koordinat. Event perubahan tetap mencatat nama field sensitif yang berubah, tanpa menyimpan nilainya; status tenant, policy akses dukungan, nama institusi, dan domain tetap tersedia untuk jejak operasional.
- Tidak ada data audit lama yang dibaca atau diubah. Tidak ada tes, build, lint, `git diff --check`, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-19 — Heartbeat worker sesuai driver antrean — COM-03/ISO-01

- Audit source menemukan dashboard hanya menampilkan worker broadcast/AI jika driver antrean default aktif, sementara command heartbeat menentukan worker berdasarkan koneksi masing-masing.
- Snapshot kini menilai `default`, `redis`, dan `redis-ai` secara terpisah. Worker aktif pada driver khusus tetap ditampilkan ketika antrean default menggunakan `sync`/`null`.
- Tidak ada tes, build, lint, `git diff --check`, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-19 — Penutupan gap audit dan interaksi control plane — TEN-03/TEN-04/MOD-03/SUP-04/COM-03/ISO-01

- Pemeriksaan source memperjelas bahwa `auth.session` sudah membungkus seluruh rute `/platform`; perubahan/reset kata sandi akan dibandingkan dengan hash yang disimpan di sesi. Kandidat temuan P1 sebelumnya tidak terbukti, sehingga tidak ditambahkan middleware duplikat.
- Aktivasi modul kini menjaga dependensi saat penonaktifan maupun kombinasi perubahan, menyerialkan perubahan per tenant, mempertahankan modul yang tidak dikirim, dan mencatat blokir prasyarat dalam transaksi yang sama dengan mutasi.
- Perubahan status tenant dan event audit kini berada pada transaksi pusat yang sama. Audit hanya mencatat keberadaan alasan; teks alasan tetap berada pada rekam tenant dan tidak disalin ke metadata audit.
- Login menjelaskan timeout idle 30 menit dan absolut 8 jam. Dialog Pendampingan memiliki nama aksesibel, mempertahankan isian saat request gagal, dan mengumumkan error validasi/koneksi.
- Audit source tambahan masih menemukan gap yang belum diubah: failure auth/MFA belum seluruhnya tercatat; email OTP masih merupakan faktor alternatif TOTP pada login; izin step-up untuk mutasi operasional lain perlu klasifikasi dampak; telemetry host/container dan SLO pusat belum terukur; telemetry storage tenant dapat memindai semua objek per menit; bukti insiden tidak dibatasi; CSP body cap sebelum parser/edge belum terbukti; alur persetujuan per kasus/lampiran dan akses data tenant di luar tiket belum tersedia.
- Review aksesibilitas bersifat statis. Kontras warna belum diukur dan interaksi screen reader/keyboard/browser/zoom/forced-colors tidak diperiksa. Tidak ada tes, build, lint, `git diff --check`, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-19 — Perbaikan statis dialog dan kontras teks pusat — ISO-01/COM-03

- Dialog Pendampingan kini menghubungkan nama aksesibel ke tujuan dan tenant. Validasi lokal dan kegagalan HTTP/jaringan ditampilkan sebagai peringatan; form tetap terbuka dan mempertahankan isian sampai berhasil atau dibatalkan.
- Warna teks sekunder pada header tabel, label mobile tabel, dan petunjuk form tenant digelapkan pada selector yang ditinjau. Ini perbaikan source berdasarkan inspeksi; rasio kontras belum diukur di browser atau alat kontras.
- Form login kini menyebut sesi berakhir setelah 30 menit tanpa aktivitas atau 8 jam sejak masuk.
- Tidak ada tes, build, lint, `git diff --check`, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-19 — Audit source tambahan pola interaksi panel pusat — MOD-02/COM-04/SUP-01

- Sweep statis menemukan 33 halaman `/platform` menggunakan `PlatformAppLayout`; komponen `PlatformState` menyediakan state loading, empty, no-results, error, unauthorized, dan stale. Palette pencarian memiliki penanganan fokus, Escape, debounce, pembatalan request, dan response akses ditolak. Sel tabel data yang ditinjau memakai label mobile; tampilan visual nyata belum diperiksa.
- Untuk state stale yang hanya dipicu request GET, `DomainWebsite`, `Visits`, dan `ChatResponseStatistics` kini menampilkan tombol `Muat ulang` melalui handler pembacaan yang sudah ada. State error kosong tetap memakai aksi `Coba lagi`. Tombol tidak ditambahkan pada halaman yang berbagi flag error dengan mutasi, agar retry tidak mengaburkan hasil aksi yang belum pasti.
- Temuan P2 tersisa untuk tahap berikutnya: beberapa halaman lain memiliki state stale tanpa refresh yang aman; input filter pada sejumlah daftar diinisialisasi satu kali dari props URL dengan `preserveState` sehingga potensi ketidaksinkronan saat navigasi same-page belum dapat dipastikan tanpa runtime; tabel umum memakai lebar minimum 720px dan scroll horizontal sehingga perlu penyesuaian per halaman terhadap prinsip kartu/detail pada §8 PRD; grup navigasi Operasional berisi 11 tautan sementara grup lain 1–3; dan batch aktivasi modul belum menampilkan ringkasan akhir perubahan. Aktivasi tetap menampilkan dampak/prasyarat per modul dan backend menjaga dependensi serta audit sesuai `MOD-02`/`MOD-04`.
- Global search tiket menampilkan metadata nomor kasus, nama tenant, dan status kepada superadmin, tanpa mengembalikan isi tiket. Pembacaan deskripsi/balasan/lampiran tetap diatur oleh grant JIT terpisah. Klasifikasi metadata tersebut belum diubah karena kontrak saat ini membedakan metadata antrean dari isi tiket.
- Review ini berbasis source; tidak ada browser, keyboard/screen reader, ukuran layar, kontras, tes, build, lint, `git diff --check`, Docker, atau runtime check yang dijalankan sesuai instruksi pemilik.

## 2026-12-19 — IA navigasi dan sinkronisasi filter URL — DASH-01/TEN-01–TEN-05/SUP-01/COM-04/CMS-02/ISO-01

- Grup navigasi panel pusat sekarang mengikuti pekerjaan: Lembaga & onboarding, Dukungan & layanan, Konten & komunikasi, AI Khadim Digital, Keandalan platform, serta Pengaturan & audit. Heading grup tanpa tautan yang diizinkan tidak dirender; link dan aturan izin server tidak diubah.
- Ditambahkan `usePlatformUrlFilterSync` untuk menyelaraskan draft input lokal dengan filter server setelah URL Inertia berubah. Diterapkan pada Mitra, Pendaftaran, Domain & Website, Tiket, Pendampingan, Insiden, Audit, Pengguna/Peran, Customer Service, Blog, Media, Provider AI, Upload Attempts, dan Notifikasi. Perubahan URL yang sukses mengganti nilai draft agar kembali konsisten dengan query yang dapat disimpan/dibagikan; mutasi yang tidak mengubah URL tidak memicu sinkronisasi.
- Perubahan mengikuti IA `RESEARCH-PANEL-ADMIN-SAAS.md` §6, kontrak filter URL §9, serta prinsip produk PRD §5. Tidak ada tes, build, lint, diff-check, browser, Docker, atau runtime check yang dijalankan sesuai instruksi pemilik.
- Aktivasi modul tenant kini menghitung perubahan aktual dibanding katalog server dan hanya membuka konfirmasi bila ada perubahan. Konfirmasi menyebut tenant, modul yang akan diaktifkan/dinonaktifkan, dampak katalog, serta pemeriksaan prasyarat server; state “belum disimpan” juga hilang bila pengguna mengembalikan semua pilihan ke kondisi awal. Route mutasi tetap memakai `platform.step-up` dan validasi dependensi server-side (`MOD-02/MOD-04`, PRD Dashboard §9).
- Perubahan konfirmasi aktivasi baru ditinjau melalui source; tidak ada tes, build, lint, diff-check, browser, Docker, atau runtime check yang dijalankan.

## 2026-12-19 — Ringkasan konfirmasi aktivasi modul — MOD-02/MOD-04/COM-04

- Mengganti dialog native dengan modal yang dapat digulir dan memiliki nama/deskripsi aksesibel, perangkap fokus keyboard, tombol kembali, dan konfirmasi terpisah. Setiap modul yang berubah kini menampilkan aksi, dampak katalog, prasyarat, serta setup wajib yang tersedia.
- Jika request simpan gagal atau hasilnya belum pasti, modal mencegah pengiriman ulang dan menawarkan pembacaan ulang dari server; state lokal diselaraskan dengan hasil GET setelah berhasil. Validasi dependensi serta otorisasi server tidak diubah.
- Pekerjaan mengikuti rekomendasi review UI dan data katalog `PlatformTenantModuleActivationService`; alur approval, kondisi layout, dan aksesibilitas belum diverifikasi di browser. Tidak ada tes, build, lint, diff-check, browser, Docker, atau runtime check sesuai instruksi pemilik.

## 2026-12-20 — Handoff pusat dan irisan MVP SIS lokal — WEB-01–WEB-05/TEN-01–TEN-05/MOD-01–MOD-04/SIS-01–SIS-05/ISO-01

- Website pusat, login, dan ruang `/platform` didokumentasikan di `docs/development/WEBSITE-CENTRAL-ADMIN-HANDOFF.md`. Katalog yang diperiksa berisi 22 entri: 5 inti, 16 pilihan berstatus released, dan 1 berstatus development; komentar hitungan pilihan non-AI di `ModuleRegistrySeeder` dikoreksi dari 13 menjadi 15.
- Panel login pusat memakai email + kata sandi dan alur reset email. Preferensi menu pusat disimpan per operator pada browser, sementara akses halaman tetap diperiksa di server. Audit profil mencatat permintaan perubahan email sebelum Filament menahan email lama untuk verifikasi.
- Irisan SIS mengamankan transaksi pembuatan/status awal, perubahan status + riwayat, serta kelulusan + alumni. Form umum tidak mengubah status; aksi aktif↔cuti mencatat alasan/pelaku/durasi. Import tidak menerjemahkan `pengabdian` menjadi `lulus`.
- Riset dan batas MVP dicatat pada `docs/product/SIS-MVP-SANTRI.md`, termasuk KMA 83/2022, UU PDP 27/2022, dan pola Frappe Education. Belum ada keputusan tentang model penugasan pengabdian santri; tidak ada deploy, DNS, pembukaan demo, atau data nyata.
- Tes lulus: `PlatformAccessUiTest` (12 tes/181 assertion); `SantriLifecycleMvpTest` (1/10); `SantriImportStatusTest` (1/2); dan batch terpilih Kesantrian/PPDB/MFA (4/18). Batch terakhir mencakup kelulusan legacy, idempotensi handoff PPDB, aturan login pusat tanpa MFA, dan step-up kata sandi. Dua masalah awal pada fixture tenant PPDB dan nama route step-up diperbaiki sebelum rerun yang lulus.
- Pemeriksaan final `php -l` lulus untuk 40 path PHP yang berubah dan `git diff --check` bersih. Suite luas sebelumnya dihentikan setelah 30 menit tanpa ringkasan PHPUnit dan tidak dinyatakan lulus. Build penuh, browser, Docker, DNS, email aktual, staging, dan production tidak diuji.

## 2026-12-20 — Verifikasi tambahan alur SIS lintas tenant — SIS-01/SIS-02/SIS-03/SIS-04/SIS-05/ISO-01

- `KesantrianTest` penuh lulus **10 tes / 27 assertion**, termasuk query Santri dan Kelas tenant A yang tidak terlihat dari tenant B.
- `SantriLifecycleMvpTest` diperluas dan lulus **3 tes / 16 assertion**. Tes membuktikan rollback rekam santri saat status awal gagal, rollback status saat pencatatan riwayat gagal, serta rollback/idempotensi kelulusan dan alumni.
- Handoff registrasi ulang lintas tenant pada `PpdbReregistrationServiceTest` lulus **1 tes / 1 assertion**. Ekspor CSV dan cetak tagihan pada `PlatformExportIsolationTest` lulus **1 tes / 6 assertion**, dan tidak menyertakan data santri/tagihan tenant lain.
- `php -l tests/Feature/SantriLifecycleMvpTest.php` dan `git diff --check` lulus. Tes terpilih ini belum membuktikan semua akses langsung ke resource SIS atau isolasi lampiran; persetujuan alur dan keputusan model pengabdian juga tetap terbuka.

## 2026-12-20 — Proteksi URL foto dan lampiran SIS — SIS-02/SIS-04/TEN-07/ISO-01

- Tes akses langsung menemukan `Santri::urlFotoAman()` dipanggil oleh dua layar gerbang tetapi belum tersedia pada model, sehingga request layar tersebut menghasilkan 500. Model sekarang menyediakan URL tenant untuk foto yang boleh dilihat dan avatar inisial untuk foto putri yang dibatasi.
- Route `/_tenant-storage/{path}` kini mengamankan path foto yang tertaut ke `photo_url`, foto enrollment, sampel tulisan, dan dokumen santri. Foto putri mengikuti peran yang diizinkan; staf menerima akses sesuai permission yang digunakan layar gerbang; wali hanya dapat membuka foto santri yang tertaut ke akun mereka sendiri.
- Fixture memakai subdomain platform khusus uji karena middleware login tenant menolak host `.localhost` yang belum terverifikasi. Fixture melakukan cleanup file pada disk tenant sebelum database uji dihapus.
- `PrivasiFotoPutriPortalTest` penuh lulus: **8 tes / 25 assertion**. Cakupan menguji gerbang, wali, role foto putri, penolakan publik, dan direct file route. Ini belum menjadi audit menyeluruh semua resource SIS, format lampiran, atau matriks tenant/peran.
- Belum ada demo publik, data santri nyata, perubahan DNS/production, atau deploy. Keputusan workflow pemilik proses, model pengabdian, dan gate pilot tetap terbuka.

## 2026-12-20 — Hardening rute file tenant untuk SIS — SIS-02/SIS-04/TEN-07/ISO-01

- `/_tenant-storage/{path}` kini menolak direct path PPDB yang semestinya lewat controller berizin; menolak file santri tanpa relasi rekam; memerlukan metadata `Document` untuk arsip/transkrip; dan memastikan mutasi, handwriting, serta bukti disiplin terhubung ke record yang benar.
- Path foto bersama hanya terbuka bila izin berlaku untuk seluruh santri yang menggunakan path tersebut. Akses dokumen Santri memerlukan izin SIS, sedangkan dokumen umum memerlukan `kelola_dokumen`. Kontrol ini tetap dijalankan setelah tenancy dan otorisasi pengguna aktif.
- `PrivasiFotoPutriPortalTest` lulus **12 tes / 47 assertion**, mencakup file orphan, metadata dokumen, bukti disiplin, shared photo, dan file dengan path sama di dua tenant. Regresi `PpdbFileSecurityTest`, `DocumentRepositoryTest`, `SertifikasiPegawaiTest`, dan `KelulusanTest` lulus **18 tes / 66 assertion**.
- Empat 404 pada run regresi pertama berasal dari fixture PPDB/sertifikasi yang memakai tenant host `.localhost`; fixture diperbarui ke domain uji `*.pesantren.online`, lalu seluruh batch lulus. Ini memperbaiki validitas tes tanpa mengubah aturan domain produksi.
- `php -l` pada route dan tiga file test terkait serta `git diff --check` lulus. Akses ke semua halaman/resource SIS dan seluruh matriks peran/tenant belum diaudit menyeluruh. Tidak ada deploy, perubahan DNS, demo publik, atau penggunaan data santri nyata.

## 2026-12-20 — Otorisasi aksi sensitif dan guard kelulusan SIS — SIS-02/SIS-03/ISO-01

- `SantriService::ubahStatus()` kini menolak status `lulus`; kelulusan diarahkan ke `luluskan()` agar status, riwayat, dan record alumni disimpan atomik.
- Ekspor penuh Santri dan aksi kredensial/status/mutasi memerlukan otorisasi aksi server `manage_santri`. Aksi kelulusan dan penerbitan syahadah memerlukan `manage_alumni`.
- `SantriLifecycleMvpTest` lulus **4 tes / 20 assertion**. `SantriImportUiTest` dan `AlumniResourceAccessTest` lulus **6 tes / 39 assertion** bersama, dengan pemeriksaan role baca dan pengelola.
- `php -l` pada delapan berkas PHP yang berubah dan `git diff --check` lulus. Akses langsung seluruh halaman/resource SIS, isolasi semua jenis lampiran, serta seluruh matriks tenant/peran belum diverifikasi menyeluruh.
- Validasi workflow oleh pemilik proses/pilot dan keputusan model pengabdian tetap terbuka. Tidak ada deploy, perubahan DNS, demo publik, atau data santri nyata.

## 2026-12-20 — Sinkronisasi izin route cetak Alumni — SIS-02/SIS-04/ISO-01

- Audit menemukan route cetak syahadah/ijazah memakai `view_santri`, sedangkan `AlumniResource` memakai `view_alumni`/`manage_alumni`. `AkademikExportController` kini menerapkan permission Alumni yang sama.
- `AlumniResourceAccessTest` lulus **4 tes / 22 assertion**. Tes route HTTP tenant memastikan `view_alumni` dapat mencetak kedua dokumen dan `view_santri` saja ditolak; aplikasi menangani penolakan halaman `/admin/*` dengan redirect dasbor.
- `php -l` pada controller, halaman/resource terkait, dan tes serta `git diff --check` lulus. Audit menyeluruh seluruh resource SIS/lampiran/matriks tenant-peran belum selesai.
- Validasi workflow/pilot dan keputusan model pengabdian tetap terbuka. Tidak ada deploy, perubahan DNS, demo publik, atau data santri nyata.

## 2026-12-20 — Otorisasi ekspor EMIS Santri dan isolasi ekspor kelas — SIS-02/TEN-01

- Audit menemukan ekspor EMIS kategori Santri menyatukan NIK/KK dengan tunggakan, tetapi sebelumnya mengizinkan `view_santri` atau hak Keuangan secara terpisah. Route kini membutuhkan `manage_santri` dan `view_keuangan`/`manage_keuangan` bersama-sama.
- Test ekspor kelas memakai ID kelas tenant B yang tidak ada di tenant A, sehingga permintaan lintas tenant ditolak. Role tanpa `view_santri` juga ditolak.
- `SantriExportAccessTest` lulus **2 tes / 17 assertion**: role baca Santri saja dan Keuangan saja tidak dapat menjalankan ekspor EMIS; role dengan kedua izin berhasil; CSV kelas tidak mencampur data tenant.
- `php -l` untuk `EmisExportController.php` dan `SantriExportAccessTest.php` serta `git diff --check` lulus. Audit semua resource SIS/lampiran dan seluruh kombinasi tenant/peran masih terbuka.
- Validasi workflow/pilot dan keputusan model pengabdian tetap memerlukan pemilik proses. Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-20 — Izin baca berkas PPDB mengikuti batas modul — SIS-01/SIS-02/TEN-07/ISO-01

- Audit route menemukan resource dokumen PPDB menggunakan `view_ppdb`/`manage_ppdb`, tetapi `PpdbFileController` hanya menerima `manage_santri` untuk staf. Panitia PPDB yang sah melihat action pratinjau tetapi mendapat 403 saat meminta berkas.
- Controller diselaraskan dengan permission resource PPDB. Pemilik pendaftaran tetap dapat membaca berkasnya sendiri; izin `manage_santri` saja tidak membuka dokumen PPDB.
- `PpdbFileSecurityTest` lulus **5 tes / 9 assertion**, termasuk role viewer/pengelola PPDB, role Santri saja, penolakan penyusup, URL bertanda tangan tidak sah, orphan tanpa pemilik, dan akses berkas lintas tenant yang mengembalikan 404.
- `php -l` dan `git diff --check` lulus. Audit seluruh resource SIS serta seluruh matriks lampiran/tenant/peran belum selesai. Validasi workflow/pilot dan model pengabdian masih terbuka.
- Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-20 — Otorisasi aksi dan pendaftaran route Tagihan PPDB — SIS-01/SIS-02/ISO-01

- Aksi mutasi calon, dokumen, tagihan, notifikasi PPDB, dan penilaian esai diberi otorisasi server `manage_ppdb` agar aturan akses tetap berlaku saat request aksi dikirim langsung.
- `TagihanPpdbResource` ternyata belum masuk daftar resource panel tenant umum. Resource didaftarkan agar route indeks tagihan dapat dibentuk di panel tersebut.
- `PpdbMutationActionsAccessTest` lulus **1 tes / 6 assertion**: role `view_ppdb` tidak dapat memasang aksi luluskan, verifikasi dokumen, atau konfirmasi lunas; status ketiga record tetap sama.
- `PpdbFileSecurityTest` sebelumnya lulus **5 tes / 9 assertion** untuk pemilik, panitia PPDB, penolakan akses tanpa izin, URL bertanda tangan, record orphan, dan isolasi lintas tenant.
- `php -l` untuk seluruh berkas PHP yang berubah dan `git diff --check` lulus. Aksi PPDB lain, semua resource SIS, seluruh matriks tenant/peran, dan semua jenis lampiran belum diaudit menyeluruh. Persetujuan alur/pilot serta keputusan model pengabdian masih terbuka.
- Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-20 — Hardening aksi resource Kelas — SIS-02/TEN-01/ISO-01

- `KelasResource` kini membatasi `canDelete()` ke `manage_akademik` atau `manage_santri`. Sebelumnya resource mengizinkan role baca membuka daftar tetapi tidak memiliki aturan delete eksplisit.
- Aksi massal `terapkanTemplateKesetaraan` sekarang memiliki otorisasi server melalui `KelasResource::canCreate()`; pemeriksaan `visible()` tetap mengatur tampilan.
- `KelasResourceAccessTest` lulus **2 tes / 9 assertion**: viewer `view_akademik` ditolak untuk create/edit/delete dan tidak dapat memasang aksi template; pengelola akademik diizinkan.
- `php -l` pada `KelasResource`, `ListKelas`, dan test serta `git diff --check` lulus. Ini menutup satu celah resource yang ditemukan, bukan audit seluruh halaman/resource/lampiran SIS atau matriks lintas tenant/peran.
- Validasi workflow/pilot dan keputusan model pengabdian tetap terbuka. Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-20 — Tes direct request untuk aksi sensitif Santri — SIS-02/ISO-01

- `SantriImportUiTest` diperluas untuk memanggil method mount Livewire langsung, tanpa melewati pemeriksaan visibility UI, pada `exportSantri`, `kirim_kredensial`, `ubah_status_aktif_cuti`, dan `mutasi_keluar`.
- Role `view_santri` tidak dapat memasang keempat aksi; pengelola tetap melihat aksi sesuai izin. `SantriImportUiTest` lulus **4 tes / 27 assertion**.
- `php -l tests/Feature/SantriImportUiTest.php` dan `git diff --check` lulus. Hasil ini menguji empat aksi sensitif, belum mencakup semua direct route/action atau matriks tenant/peran.
- Tidak ada deploy, DNS, demo publik, atau data santri nyata. Validasi proses/pilot dan keputusan model pengabdian masih terbuka.

## 2026-12-20 — Tes direct action Alumni — SIS-03/SIS-04/ISO-01

- `AlumniResourceAccessTest` kini mengirim request server langsung untuk `proses_kelulusan` dan `terbitkan_syahadah` sebagai role `view_alumni`; kedua action tidak terpasang tanpa `manage_alumni`.
- Suite `AlumniResourceAccessTest` lulus **4 tes / 24 assertion**, termasuk akses route cetak syahadah/ijazah dengan role Alumni dan penolakan role Santri saja.
- Perubahan test terverifikasi lewat PHPUnit. Audit seluruh route/resource SIS dan seluruh matriks tenant/peran belum selesai; keputusan workflow/pilot dan model pengabdian tetap terbuka.
- Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-20 — Akses langsung route Penempatan Kelas — SIS-02/TEN-01/ISO-01

- Route indeks Penempatan Kelas diuji pada host tenant. Role `view_santri` ditolak dan dialihkan ke `/admin`; role `manage_santri` memperoleh HTTP 200.
- `PenempatanKelasResourceAccessTest` lulus **2 tes / 7 assertion**, termasuk pengecekan `PenempatanKelasResource::canAccess()`.
- Pemeriksaan ini mencakup batas route berdasarkan role, bukan direct record lintas tenant atau seluruh matriks akses. Validasi workflow/pilot dan keputusan model pengabdian masih terbuka.
- Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-20 — Isolasi query Penempatan Kelas — SIS-02/TEN-01/ISO-01

- `KesantrianTest` kini membuat penempatan, santri, dan kelas untuk tenant A dan B, lalu memverifikasi query beserta relasinya tetap terpisah.
- Tes terarah `test_penempatan_tenant_a_tidak_terlihat_di_tenant_b` lulus **1 tes / 6 assertion** pada database tenant uji.
- Bukti ini mencakup query dan eager-loaded relations Penempatan Kelas; tidak membuktikan isolasi seluruh resource, route, lampiran, dan kombinasi peran/tenant SIS.
- `php -l tests/Feature/KesantrianTest.php` dan `git diff --check` dijalankan sebelum commit. Keputusan model pengabdian dan validasi proses/pilot tetap terbuka. Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-20 — Akses halaman Santri dan perbaikan 500 infolist — SIS-02/ISO-01

- Tes HTTP tenant yang membuka halaman detail Santri menemukan 500 akibat referensi `Filament\Infolists\Components\Section`; dependensi project menggunakan Filament 5.6.6 dan API schema memakai `Filament\Schemas\Components\Section`.
- `SantriResource` kini memakai kelas Section yang benar. `SantriResourceAccessTest` memastikan role `view_santri` dapat membaca daftar/detail tetapi ditolak dari halaman create/edit; role `manage_santri` dapat membuka halaman create/edit.
- Tes lokal `SantriResourceAccessTest` lulus **2 tes / 20 assertion**. `php -l` pada resource dan test lulus; `git diff --check` bersih; pencarian referensi namespace lama tidak menemukan pemakaian lain.
- Cakupan ini membuktikan rute Santri yang diuji, bukan seluruh resource/lampiran/matriks tenant-peran. Validasi workflow/pilot dan keputusan model pengabdian tetap terbuka. Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-20 — Akses langsung route Kelas dan Alumni — SIS-02/SIS-03/ISO-01

- `KelasResourceAccessTest` kini meminta route indeks, create, dan edit pada host tenant. Role baca `view_akademik` memperoleh daftar tetapi dialihkan dari create/edit; pengelola akademik mendapat HTTP 200 pada create/edit. Suite lulus **2 tes / 21 assertion**.
- `AlumniResourceAccessTest` kini menguji route daftar dan edit di luar pemeriksaan `canAccess` serta aksi Livewire. Role `view_alumni` dapat membaca daftar tetapi dialihkan dari edit; pengelola Alumni memperoleh HTTP 200. Suite lulus **4 tes / 31 assertion**, termasuk aksi dan cetak dokumen yang telah ada.
- Pemeriksaan ini mencakup route Kelas dan Alumni yang disebut, bukan semua resource/lampiran atau seluruh matriks tenant/peran SIS. Validasi workflow/pilot dan keputusan pengabdian masih terbuka.
- Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-20 — Akses route daftar inti PPDB — SIS-01/ISO-01

- `PpdbMutationActionsAccessTest` kini meminta route daftar Calon Santri, Dokumen Calon Santri, dan Tagihan PPDB langsung lewat host tenant dengan role `view_ppdb`.
- Ketiga resource merespons HTTP 200. Suite lulus **1 tes / 12 assertion** dan tetap membuktikan role baca tidak dapat memasang aksi keputusan calon, verifikasi dokumen, atau konfirmasi tagihan.
- Ini memverifikasi route indeks tiga resource yang terkait handoff PPDB; seluruh halaman dan aksi lain tetap memerlukan audit lanjutan. Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-20 — Akses route create Penempatan Kelas — SIS-02/ISO-01

- `PenempatanKelasResourceAccessTest` memeriksa route indeks dan create pada host tenant. Role `view_santri` ditolak dari keduanya; role `manage_santri` memperoleh HTTP 200.
- Suite lulus **2 tes / 14 assertion**, termasuk render form create dengan database tenant uji.
- `php -l` dan `git diff --check` lulus. Cakupan ini hanya route Penempatan Kelas yang diuji, bukan audit menyeluruh semua resource/lampiran/peran. Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-20 — Penolakan aksi hapus Kelas untuk role baca — SIS-02/ISO-01

- `KelasResourceAccessTest` kini mencoba memasang langsung aksi tabel `delete` sebagai `view_akademik`; server menolak pemasangan. Aksi `terapkanTemplateKesetaraan` juga tetap ditolak.
- Suite lulus **2 tes / 22 assertion**, termasuk route list/create/edit dan otorisasi pengelola. `php -l` dan `git diff --check` lulus.
- Cakupan ini tidak membuktikan semua aksi/resource Akademik atau seluruh matriks tenant/peran. Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-20 — Otorisasi aksi standar Edit/Delete — SIS-01/SIS-02/ISO-01

- Request langsung menemukan celah: role `view_ppdb` dapat menjalankan aksi hapus bawaan Filament pada calon PPDB. Aksi bawaan tidak otomatis memakai izin `canDelete()` resource.
- Aksi Edit/Delete pada Santri, Kelas, Alumni, dan Jenis Pelanggaran kini memeriksa izin pengelola di sisi server. Aksi Edit/Delete pada resource PPDB kini meminta `manage_ppdb`, termasuk header delete pada halaman edit.
- `PpdbMutationActionsAccessTest`, `KelasResourceAccessTest`, dan `SantriImportUiTest` lulus bersama **7 tes / 72 assertion**. `AlumniResourceAccessTest` dan `JenisPelanggaranResourceAccessTest` lulus bersama **5 tes / 39 assertion**. Tes langsung role baca mencakup Santri, Kelas, Alumni, Jenis Pelanggaran, calon PPDB, dan dokumen calon; rekam yang diuji tetap ada.
- `php -l` lulus pada seluruh berkas PHP yang berubah dan `git diff --check` bersih. Tidak semua resource PPDB diuji dengan request langsung; audit menyeluruh resource SIS, semua lampiran, dan seluruh matriks tenant/peran masih terbuka.
- Validasi alur dengan pemilik proses/pilot dan keputusan model pengabdian tetap terbuka. Tidak ada deploy, DNS, demo publik, atau penggunaan data santri nyata.

## 2026-12-20 — Otorisasi aksi Catatan Kedisiplinan — SIS-02

- Audit menemukan empat action `PelanggaranSantriResource` memakai `visible()` untuk izin, sedangkan service domain tidak memeriksa izin role. Penambahan `authorize('manage_kedisiplinan')` menjaga batas server untuk verifikasi, pencatatan sanksi, penyelesaian, dan pembatalan.
- `PelanggaranSantriResourceAccessTest` lulus **1 tes / 9 assertion**. Role `view_kedisiplinan` gagal memasang empat action secara langsung; status catatan tidak berubah dan tidak ada sanksi tercipta.
- `php -l` pada resource dan test serta `git diff --check` lulus. Audit seluruh resource/lampiran dan matriks tenant/peran masih terbuka; keputusan workflow pengabdian dan validasi pilot tetap menunggu pemilik proses.
- Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-21 — Riset SIS dan akses route kedisiplinan — SIS-01/SIS-02/ISO-01

- Memperbarui `docs/product/SIS-MVP-SANTRI.md` dengan riset KMA/EMIS, UU PDP, Frappe Education, dan OpenEMIS beserta implikasi pada batas PPDB, Kesantrian, Akademik, dan data anak. Riset tidak dianggap sebagai bukti integrasi EMIS, kepatuhan hukum, atau persetujuan pilot.
- Menambah pemeriksaan HTTP route untuk `JenisPelanggaranResource` dan `PelanggaranSantriResource`: role baca hanya dapat membuka route baca yang diizinkan dan ditolak dari route mutasi yang diuji; role pengelola dapat membuka form yang menjadi tanggung jawabnya.
- `.\scripts\test-local.ps1 tests/Feature/JenisPelanggaranResourceAccessTest.php tests/Feature/PelanggaranSantriResourceAccessTest.php` lulus **6 tes / 40 assertion**. Wrapper selesai dengan exit code 0 dan menghapus database uji.
- Audit seluruh resource/lampiran serta matriks tenant/peran SIS, validasi pilot, dan keputusan model pengabdian tetap terbuka. Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-21 — Riset Satu Data dan route PPDB — SIS-01/SIS-02/ISO-01

- Dokumentasi SIS menambahkan PMA Nomor 7 Tahun 2026 tentang Satu Data Kementerian Agama dari JDIH BPK beserta implikasi terbatas pada ID stabil, definisi field/metadata, data referensi, dan format ekspor. Tidak diklaim integrasi EMIS otomatis atau kepatuhan menyeluruh.
- `CalonSantriPolicy` menerima permission `view_ppdb`/`manage_ppdb` untuk staf PPDB sambil mempertahankan izin lama `view_santri`/`manage_santri`. Role `view_ppdb` ditolak dari route create/edit Calon Santri dan Dokumen Calon pada host tenant.
- Route daftar Calon Santri, Dokumen PPDB, dan Tagihan PPDB serta route create/edit Calon/Dokumen merespons HTTP 200 untuk panitia PPDB dalam sesi uji terpisah.
- `PpdbMutationActionsAccessTest` lulus **4 tes / 66 assertion** melalui `scripts/test-local.ps1`; wrapper selesai dengan exit code 0 dan membersihkan database khusus pengujian. PHP lint dan `git diff --check` lulus.
- Cakupan route/izin ini tidak menutup audit seluruh resource/lampiran atau matriks tenant-peran. Validasi workflow/pilot dan keputusan model pengabdian tetap terbuka. Tidak ada deploy, perubahan DNS, demo publik, atau data santri nyata.

## 2026-12-21 — Audit route SIS aktif dan isolasi lampiran — SIS-01–SIS-04/TEN-01

- Memperluas tes HTTP langsung ke resource PPDB yang aktif namun belum tercakup sebelumnya (Gelombang, Hasil Ujian, Paket Soal, Attempt, dan Laporan PPDB). Role `view_ppdb` hanya dapat membuka halaman baca yang diizinkan; role panitia dapat membuka route daftar/form yang tersedia. Jadwal PPDB tetap dilayani halaman khusus `/ppdb-panitia/jadwal-ujian`; `SoalUjianResource` lama tidak terdaftar pada panel aktif.
- `PpdbMutationActionsAccessTest` penuh lulus **6 tes / 112 assertion**. `PpdbFileSecurityTest` penuh lulus **6 tes / 10 assertion**, termasuk akses bukti tagihan tenant A dari tenant B yang ditolak meski file uji tersedia. `PrivasiFotoPutriPortalTest` penuh lulus **13 tes / 52 assertion** dalam sekitar 24m 52s dan exit code 0; ini termasuk path lampiran SIS/disiplin yang sama dengan file uji di disk tenant B tetapi tanpa record terkait tenant B.
- Pemeriksaan sintaks PHP pada tes yang berubah dan `git diff --check` lulus. Tidak memakai data santri nyata dan tidak melakukan deploy/DNS/demo publik.
- Validasi seluruh transisi, role persetujuan, koreksi, pengecualian oleh pemilik proses/pilot serta keputusan model pengabdian tetap terbuka. Seluruh kombinasi role belum diverifikasi.

## 2026-12-21 — Replay URL signed PPDB lintas tenant — SIS-03/TEN-01

- Menambahkan tes URL signed PPDB yang benar-benar valid pada tenant A: unduhan berhasil di host A dan berubah menjadi HTTP 403 setelah host diganti ke tenant B.
- Tes terarah `PpdbFileSecurityTest::test_signed_doc_valid_tenant_a_tidak_dapat_dipakai_di_tenant_b` lulus **1 tes / 2 assertion** melalui `scripts/test-local.ps1`; wrapper selesai dengan exit code 0 dan menghapus database uji. PHP lint serta `git diff --check` lulus.
- Bukti ini menutup pemeriksaan replay signed URL yang sebelumnya terbuka. Audit seluruh kombinasi role × tenant, validasi workflow/pilot, dan keputusan model pengabdian tetap terbuka. Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-21 — Integritas status awal dan import Alumni — SIS-04

- `SantriService::create()` kini menolak `status=lulus` agar pembuatan rekam generik tidak melewati alur yang membentuk Alumni. Status awal yang diterima: `aktif`, `cuti`, `keluar`, dan `dikeluarkan`.
- Import menolak `lulus` termasuk nilai legacy `Alumni`; baris tersebut dilaporkan gagal validasi dan tidak menghasilkan Santri tanpa catatan Alumni. `pengabdian` tetap tidak dipetakan menjadi `lulus`.
- Tes regresi lifecycle/import lulus **2 tes / 10 assertion**, wrapper `scripts/test-local.ps1` exit code 0. Fixture `SantriImportCommandTest` dipindah ke database uji tenant bersama karena fixture `RefreshDatabase` sebelumnya bentrok dengan `CREATE DATABASE` PostgreSQL.
- `php -l` dan `git diff --check` lulus. Seluruh kombinasi role × tenant, validasi transisi/persetujuan oleh pemilik proses/pilot, dan keputusan model pengabdian masih terbuka. Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-21 — Riset Frappe/OpenEMIS dan cakupan non-mukim — SIS-01/WFL-01

- Exa memeriksa dokumentasi resmi Frappe Education untuk Student Applicant, Student, dan Program Enrollment serta panduan OpenEMIS Core/transfer siswa. Temuan: aplikasi calon dapat disetujui/ditolak terpisah dari pembuatan master Student; enrollment program/periode adalah record terpisah; contoh OpenEMIS menggunakan pencarian duplikasi, relasi wali, dan persetujuan transfer/withdrawal.
- Pencocokan lokal: PPDB → registrasi ulang → Santri → enrollment Akademik sudah merupakan batas layanan berbeda. Untuk sistem multi-tenant, alur transfer perlu kontrak penerima/otorisasi khusus; contoh antar-sekolah OpenEMIS tidak dapat disalin sebagai akses lintas tenant langsung. Sumber eksternal adalah pola pembanding, bukan spesifikasi produk.
- Artikel Kemenag Kota Malang tanggal 6 Februari 2026 memberi konteks bahwa santri non-mukim juga perlu terdata dalam program Pesantren Ramah Anak. Ditambahkan pertanyaan keputusan apakah SIS mencakup non-mukim dan bagaimana memisahkan status keanggotaan dari okupansi Asrama.
- Temuan dan batas klaim ditambahkan pada `docs/product/SIS-MVP-SANTRI.md` dan draft/publikasi Confluence SIS. Keputusan model pengabdian, cakupan non-mukim, dan persetujuan workflow masih menunggu pemilik proses/pilot; tidak mengubah scope implementasi otomatis.

## 2026-12-21 — Dokumentasi Website Pusat dan Admin Platform — WEB-01–WEB-04/CMS-02/TEN-01–TEN-05/SUP-01–SUP-04

- Audit ulang dokumentasi lokal menemukan inventaris rute publik dan Panel Admin Pusat di `docs/product/INVENTARIS-HALAMAN-PESANTREN-ONLINE.md`, rencana implementasi dashboard/CMS dan bukti verifikasi lokal di `docs/development/PRD-DASHBOARD-MODULE-PLAN.md`, serta batas login pusat `/platform/login` dan `/platform` di `docs/architecture/PLATFORM-AUTHENTICATION-CONTRACT.md`.
- Halaman Confluence [Website Pusat dan Admin Platform — Implementasi](https://pesantren.atlassian.net/wiki/spaces/ONLINE/pages/328076/Website+Pusat+dan+Admin+Platform+Implementasi) sudah berstatus current/published. Isi yang diverifikasi mencakup website pusat, login, panel `/platform`, navigasi/katalog modul, keamanan, batas verifikasi, dan handoff ke SIS.
- Dokumentasi merangkum keadaan dan bukti lokal; ini bukan acceptance produksi atau klaim kesiapan demo publik. Tidak ada deploy, DNS, atau penggunaan data santri nyata.

## 2026-12-21 — Route record SIS lintas tenant — SIS-03/TEN-01

- Menambahkan pemeriksaan HTTP route record Santri, Kelas, dan Alumni. Pengelola tenant A dengan izin yang sesuai mencoba membuka ID sintetis tenant B pada route detail/edit; ketiga request ditolak HTTP 404.
- Suite penuh `SantriExportAccessTest` lulus **3 tes / 23 assertion** via `scripts/test-local.ps1`, exit code 0; mencakup route record lintas tenant, ekspor kelas tenant-scoped, serta role gabungan untuk ekspor EMIS.
- `php -l tests/Feature/SantriExportAccessTest.php` dan `git diff --check` lulus. Bukti ini memperluas pemeriksaan route record, tetapi audit seluruh resource/lampiran dan matriks role × tenant belum lengkap. Validasi workflow/pilot dan keputusan model pengabdian tetap menunggu pemilik proses. Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-21 — Keputusan produk SIS dan inspeksi model lokal — SIS-01/SIS-03/WFL-01

- Pemilik produk mengonfirmasi santri non-mukim tetap berada di master SIS. Pencocokan kode menemukan `santri.is_mukim` dan histori penempatan terpisah melalui `PenempatanAsrama`; hasil ini mendukung pemisahan keanggotaan santri dari okupansi Asrama.
- Pengabdian dimaknai sebagai masa tugas layanan di pondok yang biasanya satu tahun, tanpa pembelajaran akademik, misalnya mengajar, menjadi pengurus, atau pengasuh. Model `Santri` dan enum status saat ini belum mencakup masa penugasan tersebut; durasi/renewal, periode tugas, akhir masa tugas, dan transisi status setelahnya masih harus dirinci sebelum migrasi atau kode dibuat.
- Pemilik produk menetapkan bahwa superadmin tiap lembaga mengatur siapa berwenang menyetujui perubahan status, koreksi, dan pembatalan. `Setting` mendukung nilai per tenant dan izin berbasis role sudah tersedia, tetapi belum ditemukan matriks approval SIS yang dapat dikonfigurasi dan diperiksa oleh layanan server. Rancang konfigurasi per transisi dengan penolakan default ketika tidak diatur.
- Keputusan ini diperbarui pada `docs/product/SIS-MVP-SANTRI.md`. Belum ada implementasi skema atau UI approval; status backlog mencerminkan pekerjaan yang masih diperlukan. Tidak ada akses data santri nyata, perubahan produksi, atau deploy.

## 2026-12-21 — Route Edit calon PPDB langsung lintas tenant — SIS-03/TEN-01

- Menambah regresi untuk pengelola PPDB tenant A yang mengakses ID rekam calon santri tenant B pada route Edit; request langsung ditolak HTTP 404.
- Suite `PpdbResourceTest` lulus **5 tes / 26 assertion** melalui `scripts/test-local.ps1`, wrapper exit code 0, dan role database test dibersihkan.
- PHP lint dan `git diff --check` lulus. Pengujian memakai data sintetis; tidak ada deploy, DNS, atau data santri nyata. Cakupan seluruh resource/peran/tenant tetap belum selesai.

## 2026-12-21 — Workflow approval perubahan status SIS — SIS-02/SIS-04/WFL-01/TEN-01

- Menambah permintaan perubahan status tenant-scoped dan memakai mesin approval lintas-modul yang sudah tersedia. Tiap transisi status memerlukan aturan aktif dengan kode transisi yang tepat; status tidak berubah bila aturan belum dikonfigurasi. Role penyetuju harus sesuai aturan tenant, pengusul tidak dapat menyetujui permintaannya sendiri, dan status asal diperiksa ulang di bawah row lock sebelum penerapan.
- Urutan lock diseragamkan menjadi Santri → permintaan → approval pada pengajuan, persetujuan, penolakan, dan pembatalan untuk menghindari deadlock saat tindakan status bersamaan.
- UI Santri mengajukan permintaan untuk perubahan status, mutasi keluar, dan kelulusan; perubahan data, riwayat status, catatan Alumni, serta penutupan penempatan diterapkan dalam satu transaksi setelah approval. `KelulusanService::prosesLulus()` mengajukan keputusan akademik final dan mencegah duplikasi permintaan yang masih menunggu. Jalur status legacy langsung ditutup.
- Pembatalan permintaan yang masih menunggu dapat dilakukan pemohon atau pengelola approval tenant. Koreksi atau pembatalan setelah status diterapkan belum tersedia; kewenangan untuk kasus tersebut dan transisi akhir pengabdian masih perlu diputuskan. Superadmin setiap lembaga menjadi pengatur role approval; tidak ada matriks role × tenant lengkap atau verifikasi visual UI pada pekerjaan ini.
- Pemilik produk mengonfirmasi non-mukim termasuk master SIS, terpisah dari okupansi Asrama. Pengabdian dimaknai sebagai masa tugas layanan yang biasanya satu tahun, tanpa pembelajaran akademik, seperti pengajar/pengurus/pengasuh; model penugasan, perpanjangan, akhir masa tugas, dan status sesudahnya tetap terbuka.
- `SantriLifecycleMvpTest` penuh lulus **8 tes / 47 assertion** (`scripts/test-local.ps1`, exit code 0). `KelulusanTest` penuh lulus **5 tes / 40 assertion**; error resolver manifest yang sebelumnya sempat muncul tidak terulang saat suite diulang terpisah. `KesantrianTest` penuh lulus **11 tes / 30 assertion**. Ketiga wrapper selesai membersihkan database/role uji.
- Setelah urutan lock workflow diseragamkan, filter lifecycle `status_request|missing_rule|graduation` lulus **4 tes / 32 assertion** dan wrapper exit code 0.
- `php -l` lulus pada **16 file PHP** yang berubah dan `git diff --check` lulus. Tes menggunakan tenant sintetis; tidak ada data santri nyata, deploy, perubahan DNS, atau demo publik.

## 2026-12-21 — Verifikasi penyetuju approval SIS lintas tenant — SIS-02/TEN-01

- Menambahkan regresi yang memanggil layanan persetujuan status tenant A dengan aktor tenant B. Layanan menolak pembacaan approval tenant A; status Santri tetap `aktif` dan approval tetap `menunggu`.
- `SantriLifecycleMvpTest` penuh lulus **9 tes / 50 assertion** melalui `scripts/test-local.ps1`, exit code 0. Database dan role pengujian dibersihkan oleh wrapper.
- Tes hanya membuktikan lintasan penyetuju lintas tenant ini, bukan seluruh matriks role × tenant. Koreksi/pembatalan setelah approval, model penugasan pengabdian, serta validasi visual/pilot masih terbuka. Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-21 — Pencocokan model jabatan santri dengan pengabdian umum — SIS-01/WFL-01/TEN-01

- Inspeksi `PengurusSantri`, migrasi, `AppSantriPengurusController`, dan `Wp21PengurusSantriTest` menemukan record jabatan/qism santri dengan periode dan flag aktif. Record tersebut menjadi gerbang fitur App Santri pengurus; masa jabatan lewat atau nonaktif memblokir route pengurus.
- Model ini belum mencakup pengabdian umum yang disebut pemilik produk (pengajar/pengurus/pengasuh), unit/pembimbing, approval penugasan, atau transisi setelah tugas berakhir. UI `/pengabdian` tetap berorientasi agenda/presensi kegiatan, bukan sumber kanonis masa pengabdian.
- Pemilik produk meminta rancangan yang dapat menampung rotasi penugasan dan mengingatkan bahwa praktik antarpondok berbeda. Arah rancangan: rekam penugasan berulang/berperiode, tanpa menetapkan durasi atau jumlah tugas baku; status utama Santri dan aturan setelah periode berakhir tetap perlu ditetapkan.
- Fixture `Wp21PengurusSantriTest` dan `PengabdianModulTest` sebelumnya memakai `*.localhost`. Guard `TenantLoginDomain` menolak host subdomain itu sebagai custom domain belum terverifikasi sebelum controller berjalan. Fixture kini menggunakan subdomain platform sintetis `*.pesantren.online`; middleware aplikasi tidak diubah.
- `Wp21PengurusSantriTest` penuh lulus **5 tes / 10 assertion** dan `PengabdianModulTest` penuh lulus **3 tes / 36 assertion** via `scripts/test-local.ps1`, exit code 0. Database/role pengujian dibersihkan oleh wrapper.
- Dokumentasi SIS membedakan jabatan/qism yang sudah ada dari model pengabdian umum yang sekarang dibuat. Penugasan dapat berulang dan berotasi dengan peran, unit, periode mulai/selesai, serta flag aktif; tidak ada transisi status utama otomatis. Kebijakan approval, pembimbing, dan akhir masa tugas masih perlu dirinci.

## 2026-12-21 — Model penugasan pengabdian fleksibel — SIS-01/WFL-01/TEN-01

- Menambah migration, model tenant-scoped `PenugasanPengabdianSantri`, relasi `Santri::penugasanPengabdian()`, dan resource Filament di panel tenant. Satu Santri dapat memiliki beberapa penugasan dengan peran dan unit teks fleksibel, tanggal mulai/selesai, flag aktif, serta jejak pembuat/pengubah.
- Resource memberi akses baca kepada `view_santri`/`manage_santri`, pengelolaan kepada `manage_santri`, dan tidak menyediakan hard delete. Validasi server mewajibkan tenant aktif, menolak `tenant_id` yang berbeda dari tenant aktif, memeriksa Santri dalam tenant aktif, dan menolak tanggal selesai sebelum mulai. Status utama Santri tidak berubah otomatis.
- `PenugasanPengabdianSantriTest` penuh lulus **5 tes / 32 assertion** dalam 169 detik. Selain rotasi beberapa periode, validasi tanggal, batas tenant, izin dan larangan hard delete, pengujian membuat serta mengubah penugasan melalui formulir Livewire. Fixture menginisialisasi kembali tenant setelah helper request HTTP mengakhiri tenancy.
- `php -l` seluruh model/resource/page/migration/test baru dan `git diff --check` lulus. Runner lokal memakai database PostgreSQL khusus test dan membersihkan database/role melalui wrapper.
- Tidak ada deploy/DNS/demo publik/data santri nyata. Status utama, approval dan koreksi penugasan, pembimbing, perpanjangan/penutupan, serta pemetaan dari `PengurusSantri` lama masih perlu kebijakan per lembaga/pilot.

## 2026-12-21 — Regresi silang PPDB → SIS → status/alumni — SIS-02/SIS-03/SIS-04/TEN-01

- `PpdbReregistrationServiceTest`, `SantriLifecycleMvpTest`, dan `SantriExportAccessTest` dijalankan bersama melalui `scripts/test-local.ps1`; semuanya lulus **20 tes / 95 assertion** dalam 854 detik.
- Verifikasi ini mencakup idempotensi handoff PPDB→Santri, alur status/approval dan kelulusan/alumni, serta ekspor dengan batas tenant. Seluruh data/tenant sintetis; wrapper membersihkan basis data dan role test.
- Persyaratan SIS-05 di PRD aktif kini mencatat input pemilik produk tentang tugas layanan dan rotasi, serta batas bahwa implementasi lokal tidak mengubah status utama otomatis. Prioritas P1 dan gate validasi pilot tetap dipertahankan.
- Hasil ini tidak membuktikan seluruh resource/lampiran atau setiap kombinasi role × tenant; validasi oleh pemilik proses/pilot tetap terbuka. Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-21 — Route edit penugasan pengabdian lintas tenant — SIS-01/TEN-01

- Menambahkan tes HTTP langsung dengan pengelola Santri tenant A yang meminta halaman edit memakai ID penugasan yang dimiliki tenant B. Resource menolak permintaan dengan HTTP 404; record tenant B tidak dapat dibuka melalui route tenant A.
- `PenugasanPengabdianSantriTest` penuh lulus **6 tes / 34 assertion** melalui `scripts/test-local.ps1` dengan exit code 0. Cakupannya mencakup create/edit Livewire, validasi periode, beberapa periode/rotasi, batas tenant pada simpanan, izin lihat/kelola, larangan hard delete, dan route edit tenant silang.
- PHP lint dan `git diff --check` lulus. Tes memakai record sintetis; audit seluruh permukaan role × tenant dan validasi workflow/pilot masih terbuka. Tidak ada deploy, perubahan DNS, demo publik, atau data santri nyata.

## 2026-12-21 — Akses konfigurator approval tenant — SIS-02/TEN-01

- Menambahkan tes resource `ApprovalRuleResource` pada panel tenant. Role `admin_pesantren` dengan `kelola_approval` dapat mengelola aturan tenantnya; role guru tanpa izin tidak dapat membuka resource.
- Uji lintas tenant memperhitungkan bahwa database tenant terpisah dapat memakai angka ID yang sama: route host tenant A menampilkan record A saja pada ID bentrok, tidak menampilkan isi aturan tenant B, dan mengembalikan 404 untuk ID tenant B yang tidak ada pada database A.
- `ApprovalRuleTenantAccessTest` lulus **2 tes / 13 assertion** melalui `scripts/test-local.ps1` dengan exit code 0. PHP lint dan `git diff --check` lulus.
- Bukti ini menutup akses konfigurator yang diuji saja; verifikasi lengkap matriks role × tenant, transisi, koreksi/pembatalan setelah keputusan, dan persetujuan workflow/pilot tetap terbuka. Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## 2026-12-21 — Audit batas tenant dan kebijakan arsip SIS — SIS-01/SIS-02/TEN-01

- Audit baca-saja pada model/resource penugasan dan workflow status mengonfirmasi query beroperasi dalam konteks tenant aktif; route edit penugasan tenant lain sebelumnya sudah diuji 404. Lampiran mutasi dilayani lewat route tenant yang memerlukan izin SIS dan rekam status yang cocok.
- Model penugasan v1 tidak melarang periode aktif yang tumpang tindih. Ini memberi keluwesan untuk pola tugas bergilir/bersamaan, tetapi aturan per pondok belum dikonfirmasi; tidak ditambahkan constraint bisnis baru.
- Saat permintaan mutasi ditolak atau dibatalkan, route tidak membuka lampirannya karena belum ada rekam status final, sementara file yang sudah diunggah tetap tersimpan. Aturan retensi/penghapusan perlu keputusan pemilik produk sebelum perilaku arsip diubah.
- Dokumen SIS mencatat kedua hal tersebut sebagai keputusan P1. Tidak ada perubahan kode, migrasi, akses data produksi, deploy, DNS, atau demo publik.

## 2026-12-21 — Uji terarah lampiran mutasi yatim — SIS-02/TEN-01

- `PrivasiFotoPutriPortalTest::test_berkas_santri_dan_disiplin_memerlukan_record_serta_izin_domain` lulus **1 tes / 11 assertion** melalui `scripts/test-local.ps1`; runner berakhir dengan exit code 0 dan membersihkan role uji.
- File mutasi yang terhubung ke riwayat status dapat dibuka oleh pengguna berizin SIS; file yatim tanpa rekam status ditolak HTTP 404. Ini mengonfirmasi kontrol akses yang dicatat pada audit sebelumnya, tetapi tidak menyelesaikan keputusan retensi/penghapusan file yang masih tersimpan.
- Tidak ada perubahan kode atau data produksi, deploy, DNS, maupun demo publik.

## 2026-12-21 — Verifikasi jalur layanan status legacy — SIS-02/SIS-04/TEN-01

- Audit keamanan sebelumnya mengidentifikasi risiko bypass saat `SantriService::ubahStatus()`/`luluskan()` masih menulis status langsung. Pada branch kini kedua metode serta `reaktivasi()` melempar `LogicException`, dan `KelulusanService::mutasiKeluar()` mengajukan workflow `SantriStatusChangeService` dengan pemeriksaan tenant/pemohon.
- `SantriLifecycleMvpTest::test_legacy_status_and_graduation_methods_cannot_bypass_approval` dijalankan melalui `scripts/test-local.ps1` dan lulus **1 tes / 7 assertion**; status/riwayat tetap tidak berubah dan Alumni tidak tercipta.
- Temuan layanan bypass dari audit lama dinyatakan sudah ditutup oleh implementasi sebelumnya serta bukti tes ini. Tidak ada perubahan kode pada pemeriksaan tersebut.

## 2026-12-21 — Audit otorisasi dan status awal jalur impor SIS — SIS-01/SIS-02/TEN-01

- `HasImportAction` hanya menampilkan aksi pada tenant aktif untuk pemegang `manage_santri`; aksi juga memeriksa izin dan saklar kebijakan kembali di sisi server. Perintah CLI `santri:import` menjalankan import dalam konteks tenant yang ditentukan dan bukan aksi panel pengguna.
- `SantriImportService` menerima status awal `aktif`, `cuti`, `keluar`, dan `dikeluarkan`. Status `lulus`/`alumni` tetap ditolak oleh import umum dan `pengabdian` tetap berbeda dari `lulus` lalu ditolak karena belum menjadi status kanonis. Status awal nonaktif pada import berbeda secara teknis dari perubahan status record yang sudah ada, yang wajib melalui approval, tetapi penggunaan untuk backfill historis vs impor operasional belum ditentukan.
- `SantriImportCommandTest` dijalankan dengan `scripts/test-local.ps1` dan lulus **4 tes / 16 assertion**. Runner menutup role database uji; tes memakai fixture sintetis.
- Dokumentasi SIS menambahkan keputusan terbuka: apakah impor panel boleh membuat status awal nonaktif dan metadata apa yang diwajibkan agar status tersebut tidak disalahartikan sebagai transisi yang telah disetujui. Tidak ada perubahan kode, akses data produksi, deploy, DNS, atau demo publik.

## 2026-12-21 — Sanitasi fixture tes impor SIS — SIS-01/TEN-01

- Mengganti baris fixture yang memakai identitas/kontak realistis pada `SantriImportCommandTest` dengan NIS, nama, dan nomor kontak yang jelas sintetis. Cakupan tetap memeriksa import aktif, penolakan pengabdian/alumni, pemetaan legacy, dan pembuatan kelas.
- `SantriImportCommandTest` dijalankan ulang melalui `scripts/test-local.ps1` dan lulus **4 tes / 16 assertion**. `php -l` dan `git diff --check` lulus; tidak ada perubahan perilaku aplikasi.
- Runner membersihkan role database uji. Tidak ada data produksi yang dibaca atau digunakan.

## 2026-12-21 — Verifikasi akses aksi import Santri — SIS-01/TEN-01

- `SantriImportUiTest` menambahkan regresi role `view_santri`: aksi import dan template harus tersembunyi dan gagal dipasang melalui panggilan Livewire langsung; tidak ada rekam yang dibuat.
- `ImportTemplateDownloadTest` kini menyiapkan `module_registry` serta aktivasi tenant untuk `kesehatan`, sehingga tes modal/template Obat tidak lagi gagal karena fixture tidak membuka modul yang diuji.
- `SantriImportUiTest`, `ImportTemplateDownloadTest`, dan `AsramaImportUiTest` lulus bersama **9 tes / 46 assertion** melalui `scripts/test-local.ps1` dengan exit code 0. PHP lint dan `git diff --check` lulus; wrapper membersihkan database/role uji.
- Kebijakan status awal nonaktif pada import, seluruh matriks peran × tenant, serta validasi workflow/pilot masih terbuka. Tidak ada deploy, DNS, demo publik, atau akses data santri nyata.

## 2026-12-21 — Sinkronisasi status branch SIS terhadap PRD — SIS-01–SIS-05/WEB-05/PIL-02

- Audit penyelesaian menemukan checklist PRD masih menandai pemisahan pengembangan lokal SIS dari pembukaan demo sebagai belum dilakukan, meski branch implementasi lokal telah disetujui dan pekerjaan P0 sudah tersedia.
- PRD kini menandai pengembangan lokal terpisah sebagai selesai, merangkum irisan teknis P0 yang dikerjakan, dan mempertahankan daftar validasi P1/pilot yang masih terbuka.
- Narasi gate demo diperjelas: pengembangan lokal SIS pada `codex/central-admin-sis-mvp` tidak membuka demo publik, auto-login, DNS, atau alur reset. `WEB-05`/`PIL-02` tetap memerlukan validasi dan persetujuan tersendiri.
- Perubahan dokumentasi saja; pemeriksaan `git diff --check` dilakukan. Tidak ada deploy, DNS, atau penggunaan data santri nyata.
