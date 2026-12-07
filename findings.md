# Findings — Project MVP Pesantren.online

## Evidence

- PRD baru sudah memisahkan situs pusat, ruang kerja platform, ruang kerja tenant, dan situs publik tenant.
- Kode lokal memiliki panel Filament pusat, panel tenant, modul CMS, modul PPDB, registry tenant, aktivasi modul, domain, dan tema/kustomisasi.
- Implementasi lama diperlakukan sebagai bahan evaluasi. Struktur baru boleh dipilih bila rute, panel, atau builder lama menghambat MVP.
- CMS tenant harus menjaga tenant context pada query, policy, binding, media, cache, job, notifikasi, dan ekspor.
- PPDB/SPMB tetap menjadi modul pemilik data pendaftaran. CMS hanya menampilkan status dan tujuan pendaftaran yang aman dipublikasikan.

## Decisions

- MVP berpusat pada situs resmi Pesantren.online dan dashboard pusat kendali SaaS.
- Blog pusat dikelola tim platform dengan draf, pratinjau, publikasi, dan audit.
- Situs tenant memakai tema terdaftar dan kontrak konten yang sama.
- Domain publik, domain login, dan domain integrasi diperlakukan sebagai tujuan terpisah.
- Kontribusi, pembayaran, dan donasi tidak masuk MVP.

## Risks and open decisions

- Penulis/penerbit blog, tenant pilot, tema alternatif pertama, dan aturan PPDB terbuka masih perlu ditetapkan.
- Login tenant, DNS/TLS, staging, dan pengiriman formulir eksternal belum diverifikasi lewat runtime pada sesi ini; dispatcher central/tenant `/daftar` sudah diverifikasi.
- Site Kanban bersifat read-only untuk pemantauan. Sumber kebenaran status tetap PRD dan catatan lokal.

## Sprint 2026-12-07 — audit lanjutan

- `PpdbPublicApiController::register` berada di `routes/web.php`, sehingga middleware web menginisialisasi tenancy pada host non-central, tetapi controller belum memeriksa bahwa host tersebut adalah permukaan publik tenant yang sah.
- `PublicTenantDomain` sudah menjadi guard bersama untuk landing, PPDB web, artikel, sitemap, komentar, widget, dan API CMS. Endpoint headless PPDB adalah celah yang tersisa pada jalur konektor.
- Perbaikan yang dipilih hanya menambah validasi host dan kecocokan tenant aktif sebelum validasi payload/insert. Tidak mengubah kontrak payload, nomor pendaftaran, notifikasi, atau kredensial peserta.
- Requirement terkait: `MOD-05` (integrasi per tenant) dan batas MVP konektor PPDB/SPMB; hardening ini juga mendukung `CMS-06` tanpa mengaktifkan integrasi baru.

## Sprint 2026-12-07 — validasi dependency aktivasi modul

- Audit `MOD-02` menemukan `installModules()` sebelumnya melewati dependency yang tidak terdaftar atau berstatus `locked`, lalu tetap mengaktifkan modul pemohon.
- Perbaikan memvalidasi seluruh hasil resolusi topologis sebelum transaksi central; satu dependency bermasalah membatalkan seluruh pemasangan dan memberi alasan yang dapat dibaca admin.
- Semantik “pasang lalu setup” tetap dipertahankan karena wizard setup memerlukan modul aktif untuk membuka resource persiapan; perubahan tidak mengubah policy paket atau navigasi tenant.
- Risiko yang masih terbuka: panel/database belum dijalankan pada sesi ini, sehingga pesan notifikasi dan isolasi tenant masih perlu dibuktikan lewat runtime terarah.

## Sprint 2026-12-07 — kontrak konsultasi WEB-02

- Audit `WEB-02` menemukan form pusat sudah menyimpan data minimum dengan `idempotency_key` unik dan nomor referensi, tetapi konfirmasi belum memberi kanal tindak lanjut kontekstual.
- Konfirmasi kini menyediakan WhatsApp dan email dengan nomor referensi yang sama; form contract test menutup field konteks, consent, reference, dan channel.
- `PublicPlatformController` menangani race pada constraint unik dengan mengambil ulang lead pemenang; error database non-unique tetap dilempar agar tidak tertutup diam-diam.
- Risiko yang masih terbuka: browser, pengiriman WhatsApp/email eksternal, dan staging belum dijalankan; test database central untuk alur ini sudah lulus melalui runner lokal.

## Sprint 2026-12-07 — batas GET /daftar

- Audit route menemukan `POST /daftar` sudah dispatch berdasarkan host, tetapi `GET /daftar` pada tenant masih merender form lead pusat.
- Perbaikan memverifikasi host dengan `PublicTenantDomain`, lalu mengarahkan tenant ke form PPDB kanonis atau anchor inline tenant; host central tetap memakai form konsultasi platform.
- Test kontrak memastikan GET tenant tidak membuat atau menampilkan form `PlatformInstitutionLead`; `PublicPlatformLeadTest` kini membuktikan GET/POST central dan batas host tenant pada runtime lokal.

## Sprint 2026-12-07 — guard controller PPDB Inertia

- Route precedence dan `PpdbPublicFormTest` menunjukkan jalur publik utama memakai `Modules\\PPDB\\Http\\Controllers\\PublicPpdbController`, bukan hanya `TenantWebsiteController` legacy.
- Controller utama itu sebelumnya belum memakai `PublicTenantDomain`, sehingga form/tracking langsung belum memiliki verifikasi tipe domain publik yang sama.
- Guard kini dipanggil sebelum render, validasi, insert, notifikasi, dan query tracking; regresi menolak custom website unverified serta domain `sistem`.

## Sprint 2026-12-07 — bukti publik WEB-03

- Blog pusat sudah memiliki model, resource editorial, route daftar/detail, serta preview. Gap yang nyata adalah belum ada regresi terarah untuk memastikan draf dan artikel terjadwal tidak bocor ke publik, preview tidak terbuka untuk akun biasa, dan host tenant tidak masuk ke query central.
- `CentralBlogPublicTest` menutup tiga batas itu tanpa mengubah kontrak artikel atau data tenant. Model tetap memakai koneksi central dan controller menolak host non-central sebelum query artikel.
- Risiko yang masih terbuka: migrasi/runtime database, akses browser/keyboard, staging, dan audit publikasi nyata belum dijalankan; keberadaan test bukan bukti deployment.

## Sprint 2026-12-07 — batas aksi MOD-02

- `PusatModul::canAccess()` dan `pastikanBoleh()` sudah menegakkan permission di server, tetapi coverage sebelumnya hanya membuktikan visibilitas halaman dan jalur aktivasi berizin.
- Regresi baru memanggil `pasang('ppdb')` melalui Livewire sebagai staf tenant tanpa `manage_modules`; respons harus 403 dan tidak boleh menulis baris `tenant_modules`.
- Risiko tenant/data tetap rendah pada kode ini karena assertion memakai `tenant_id` aktif dan tidak mengubah dependency atau semantik setup; test database belum dijalankan.

## Sprint 2026-12-07 — status domain TEN-03

- `DomainVerificationService` sebelumnya hanya memiliki service dan test lookup, sementara tabel tenant menampilkan hostname tanpa tujuan atau status verifikasi yang dapat ditindaklanjuti.
- `TenantResource` kini membedakan `subdomain`, `website`, dan `sistem`, menampilkan `dikelola platform`, `belum diverifikasi`, `menunggu bukti`, atau `terverifikasi`, serta menyediakan aksi cek/verifikasi pada domain yang dipilih melalui relasi tenant.
- Risiko yang masih terbuka: token masih perlu diuji pada browser/retensi notifikasi, DNS dan TLS nyata belum diverifikasi, serta akses Filament/database staging belum dijalankan.

## Sprint 2026-12-07 — publikasi pengumuman COM-01

- Resource pengumuman sebelumnya hanya menyediakan field status pada form; target dan isi belum diringkas sebelum tindakan publikasi, sehingga pilihan audiens mudah terlewat saat menerbitkan.
- Resource kini memberi modal pratinjau dengan judul, isi, target, kategori, urgensi, dan waktu berlaku. Aksi `Terbitkan` dan `Tarik terbitan` meminta konfirmasi, menulis pelaku/waktu yang relevan, dan memeriksa kembali akses superadmin sebelum perubahan.
- Form create/edit mempertahankan status draf atau status terbit yang sudah ada; perubahan status tidak lagi dapat dilakukan lewat penyimpanan form biasa. Jalur inbox tetap memakai `PlatformAnnouncement::visibleTo`, sehingga target `all` dan target tenant tetap mengikuti scope server-side yang sudah diuji.
- Risiko yang masih terbuka: runtime Filament/modal, pembacaan/arsip inbox, notifikasi lintas kanal, dan verifikasi database/staging belum dijalankan.

## Sprint 2026-12-07 — pesan mendesak COM-02

- Audit menemukan `PlatformInbox` sebelumnya menampilkan aksi arsip untuk semua prioritas dan `toggleArchive()` tidak membedakan pesan mendesak.
- Query inbox kini memasukkan pesan `mendesak` secara eksplisit setelah `visibleTo($tenantId)`, sedangkan folder arsip mengecualikannya. Badge unread tidak lagi menghitung pesan yang sudah dibaca/diarsipkan dan tetap menghormati tenant/user scope.
- Tombol arsip disembunyikan untuk pesan mendesak dan guard server mengembalikan notifikasi peringatan bila dipanggil langsung melalui Livewire.
- Risiko yang masih terbuka: runtime Livewire, pengujian klik/akses keyboard, dan database/staging belum dijalankan. Lampiran SUP-01 sengaja tidak disentuh karena memerlukan storage privat dan scanning fail-closed.

## Sprint 2026-12-07 — identitas tenant TEN-01

- Audit `TEN-01` menemukan halaman create/edit tenant sudah memiliki field identitas, kontak internal, status, dan domain, tetapi aksi simpan belum meminta konfirmasi dan belum mencatat perubahan identitas/domain.
- Create/edit kini menambahkan konfirmasi Filament. Setelah operasi berhasil, `AuditLogger` mencatat `tenant.created` atau `tenant.updated` dengan snapshot eksplisit: identifier, nama, status, kontak internal, alamat korespondensi, domain, tipe, primary, dan status verifikasi.
- Snapshot tidak menyalin seluruh `data` virtual tenant dan tidak memasukkan password admin awal atau `verification_token`; batas ini menjaga audit tetap berguna tanpa memperluas rahasia yang disimpan.
- Risiko yang masih terbuka: validasi runtime Filament, migrasi/database audit, dan pemeriksaan browser belum dijalankan. `TEN-02` tetap dipisahkan sebagai keputusan/alur alamat tenant yang lebih lengkap.

## Sprint 2026-12-07 — alamat korespondensi TEN-02

- Audit menemukan data demo dan landing legacy memakai `contact_address`, sedangkan form registry tenant memakai key `address`; akibatnya alamat korespondensi lama berisiko tidak tampil pada editor.
- Form kini memakai `contact_address` sebagai key kanonis. Create/edit membaca fallback `address` dan menormalisasi data form sebelum update, tanpa mengubah konfigurasi alamat publik CMS.
- Risiko yang masih terbuka: runtime database, verifikasi isolasi antar-tenant, dan pemeriksaan browser belum dijalankan.

## Sprint 2026-12-07 — audit dan rotasi domain TEN-03

- Audit menemukan service domain hanya menerbitkan token stabil; tidak ada jalur rotasi yang membatalkan verifikasi lama, dan aksi verifikasi/kanonisitas belum menulis audit event.
- `DomainVerificationService::rotateToken()` kini membuat challenge baru dan mengosongkan `verified_at`. TenantResource menyediakan pilihan rotasi pada dialog verifikasi, mencatat hasil pemeriksaan/kanal bukti tanpa token, serta mencatat perubahan domain kanonis dan suspend/activate tenant.
- Test kontrak domain menutup rotasi token; DNS/HTTP nyata, runtime Filament/database, dan staging tetap belum dijalankan.

## Sprint 2026-12-07 — fixture akses registry tenant

- `TenantResource::canAccess()` sudah membatasi registry ke superadmin platform, tetapi fixture positif `TenantResourceTest` masih membuat user dengan `tenant_id` tenant sehingga bukti test bertentangan dengan batas akses aktual.
- Fixture kini memakai user platform (`tenant_id = null`) dan tetap mempertahankan regresi negatif untuk staf tenant.

## Sprint 2026-12-07 — batas editor identitas CMS-01

- `WebsiteIdentity` legacy dapat menyimpan `WebsiteSetting` langsung dan sebelumnya tidak membedakan tenant builder dari tenant website custom.
- Halaman tersebut kini memakai `BuiltInWebsiteGate`: tenant builder memakai WebsiteBuilder dengan draf/preview/publikasi, sedangkan tenant `website_mode=custom` tetap dapat memakai editor identitas legacy untuk kontrak API custom.
- Risiko yang masih terbuka: runtime panel, preview browser, dan verifikasi custom website nyata belum dijalankan.

## Sprint 2026-12-07 — jalur keyboard landing WEB-04

- Landing utama sudah memakai struktur semantik dan fokus visible, tetapi belum memiliki jalur skip keyboard menuju konten inti.
- Ditambahkan skip link `Lewati ke isi utama`, target `<main id="konten" tabindex="-1">`, serta regresi kontrak statis. Audit browser/pembaca layar dan pointer target tetap terbuka.

## Sprint 2026-12-07 — penanggung jawab onboarding TEN-04

- Wizard `SetupPesantren` sekarang memiliki pilihan wajib `Penanggung jawab setup`; opsi diambil dari user yang lolos `User::isTenantStaff()` pada tenant aktif.
- Nilai disimpan sebagai `setup.penanggung_jawab = {user_id}` melalui `Setting`, lalu diverifikasi ulang di `persist()` sehingga payload Livewire tidak dapat memilih akun eksternal atau user di luar tenant.
- `SetupUnit` menampilkan nama penanggung jawab pada hub agar status onboarding dan pemilik tindak lanjut terlihat dalam satu tempat.
- Regresi pengujian ditambahkan untuk penyimpanan user staf dan penolakan role `peserta`. Runtime Livewire/database/browser belum dijalankan.

## Sprint 2026-12-07 — enforcement domain login TEN-03

- `PublicTenantDomain` sebelumnya melindungi situs publik, tetapi login staf dan panel tenant belum memiliki batas terverifikasi yang sama.
- `TenantLoginDomain` sekarang mengizinkan subdomain platform yang dikelola platform, tetapi menolak domain custom `website`/`sistem` yang belum terverifikasi atau tenant nonaktif.
- Batas dipakai sebelum render/submit login, pada root launcher, dan sesudah tenancy init di middleware panel Filament. Kontrak statis ditambahkan; DNS, panel runtime, dan browser belum dijalankan.

## Sprint 2026-12-07 — akses keyboard landing tenant CMS-03

- Landing tema standar dan AlbaKids sebelumnya langsung memasuki navigasi/dekorasi tanpa jalur skip keyboard yang konsisten.
- Keduanya sekarang memiliki link `Lewati ke konten utama`, target `main-content` yang dapat difokuskan, dan indikator fokus link yang terlihat melalui utility class tema masing-masing.
- Regresi statis memeriksa kedua tema; audit browser, screen reader, reflow, dan target pointer belum dijalankan.

## Sprint 2026-12-07 — akses preview draf CMS-02

- Preview website tenant sebelumnya mengandalkan signed URL/private cache tetapi belum menyatakan sesi login dan permission di route/controller.
- Route preview sekarang memakai `auth`; controller mencocokkan tenant aktif, `isTenantStaff()`, dan `manage_tenant_settings` sebelum membaca `website_builder_draft`.
- Regresi statis menutup kontrak akses; runtime auth/tenant, expiry signed URL, dan browser belum dijalankan.

## Sprint 2026-12-07 — lampiran dukungan SUP-01

- Alur tiket tenant sudah memiliki kategori, dampak, ringkasan, uraian, percakapan publik, dan isolasi query, tetapi belum memiliki lampiran.
- Slice ini menambahkan satu lampiran opsional per tiket dengan allowlist MIME PDF/JPG/PNG/TXT dan batas 10 MB. File diberi nama UUID, metadata menyimpan tenant, tiket, pelaku, MIME, ukuran, serta SHA-256.
- Disk `local` tidak dipakai karena bootstrapper tenancy me-root ulang disk itu. Disk `platform-private` dibuat di luar daftar tenancy, sehingga file yang dibuat pada host tenant tetap dapat dibaca SupportDesk platform tanpa menjadi file publik.
- Endpoint unduh memeriksa login, superadmin pada host central, atau staf pada tenant yang sama; response menggunakan attachment disposition dan `nosniff`. Belum ada antivirus/antimalware scanner terintegrasi, sehingga verifikasi operasional dan kebijakan retensi masih terbuka.

## Sprint 2026-12-07 — kendali kategori SUP-02

- `SupportDesk` sebelumnya hanya menyimpan status dan prioritas; kategori tiket hanya tampil sebagai informasi sehingga operator tidak dapat mengoreksi klasifikasi kasus.
- State kategori kini dimuat saat tiket dipilih, divalidasi dengan daftar yang sama seperti form tenant, ditampilkan sebagai select, dan disimpan bersama status/prioritas. `tenant_id` tidak pernah ikut dalam payload perubahan.
- Regresi console diperluas untuk memastikan kategori `website`, prioritas `high`, dan status perubahan tersimpan pada tiket yang dipilih. Runtime Filament/database belum dijalankan.

## Sprint 2026-12-07 — assignment penanggung jawab SUP-02

- SupportDesk kini memuat daftar pengguna platform yang tidak memiliki `tenant_id` dan memiliki role `super_admin` pada guard `web`.
- Kolom nullable `assigned_to_user_id` dan relasi `assignedTo` menyimpan penanggung jawab tanpa mengubah kepemilikan tenant atau menambahkan foreign key yang dapat mengganggu penghapusan user.
- Assignment divalidasi server-side terhadap daftar superadmin platform sebelum status, prioritas, kategori, dan assignment disimpan; pengguna tenant/non-superadmin ditolak.
- Daftar tiket dan detail tiket menampilkan penanggung jawab. Rotasi otomatis, SLA/escalation, audit event assignment, dan verifikasi runtime/database masih terbuka.
- Regresi console kini juga menolak superadmin yang memiliki `tenant_id` saat dipilih sebagai penanggung jawab platform, dan memastikan `tenant_id` tiket tetap sama.

## Sprint 2026-12-07 — reset template CMS-04

- Website Builder sebelumnya hanya memiliki preview, publish, buang draf, dan restore versi terbit; belum ada jalan aman untuk kembali ke struktur template awal.
- `resetDraftToTemplate()` sekarang menulis draf tenant-scoped berisi tujuh section standar, urutan awal, semua section aktif, kontak/SEO kosong, dan tema yang tersedia untuk tenant aktif. Konfirmasi menjelaskan bahwa publikasi/riwayat tidak berubah.
- Regresi memastikan draf berubah sementara `WebsiteSection` terbit dan halaman publik tetap memakai konten lama. Runtime Livewire/database dan browser belum dijalankan.

## Sprint 2026-12-07 — tautan lokasi publik CMS-01

- Editor Website Builder sudah menangkap `contact.maps_url`, tetapi service payload sebelumnya membuang nilai itu sehingga landing tenant tidak pernah menampilkannya.
- Payload kini hanya meneruskan URL `http`/`https`; validasi form memakai aturan URL dan regex protokol, sedangkan tautan publik memakai `target="_blank"` dengan `noopener noreferrer`.
- Regresi kontrak statis ditambahkan. Runtime builder/database dan browser belum dijalankan.

## Sprint 2026-12-07 — keamanan URL CTA CMS-03

- Target CTA dari section hero, testimonial, dan PPDB dapat berasal dari input editor serta dipakai langsung pada atribut `href` landing.
- `TenantWebsiteService` kini memberi batas server-side: path/hash internal, HTTP(S) tervalidasi, `mailto`, dan `tel` diperbolehkan; `javascript:`, `data:`, scheme-relative, backslash, whitespace, dan URL invalid diganti fallback section.
- Kontrak statis dan uji helper tanpa database lulus. Runtime Livewire/database/browser masih belum dijalankan.

## Sprint 2026-12-07 — dampak aktivasi MOD-02

- Guard MOD-02 sudah mencegah dependency hilang/terkunci, tetapi kartu modul dan konfirmasi sebelumnya hanya menyebut pemasangan secara umum.
- Pusat Modul kini menghitung ringkasan tenant-scoped: modul yang aktif, dependency yang sudah siap/akan ikut dipasang, serta jumlah langkah setup yang tersisa. Aksi paket rekomendasi memakai ringkasan gabungan yang sama.
- Regresi kontrak statis dan PHP lint lulus. Otorisasi, dependency map, dan jalur penulisan `tenant_modules` tidak diubah; runtime Filament/database belum dijalankan.

## Sprint 2026-12-07 — ringkasan publikasi CMS-02

- Modal Website Builder sebelumnya hanya menjelaskan bahwa draf akan menggantikan versi publik, tanpa menunjukkan apa yang berubah.
- `publishSummary()` kini membandingkan section, tema, kontak publik, dan metadata SEO draf dengan payload terbit; konfirmasi juga menyebut bahwa versi lama tetap tersimpan di riwayat.
- Regresi kontrak statis dan PHP lint lulus. Runtime Livewire/database/browser belum dijalankan.

## Sprint 2026-12-07 — status katalog MOD-01

- Audit menemukan `PusatModul` membuang status `locked`, sehingga admin tidak dapat membedakan modul belum didukung dari modul yang tersedia.
- Modul terkunci kini masuk kelompok `belumDidukung`, memakai kartu read-only, dan menampilkan alasan bahwa pemasangan belum tersedia sampai platform merilisnya. Kelompok lain memakai label `Tersedia untuk dipasang` agar statusnya tidak hanya tersirat dari tombol.
- Regresi kontrak statis, PHP lint, dan `git diff --check` lulus. Runtime Filament/database/browser belum dijalankan; tidak ada commit, push, deploy, atau Docker.

## Sprint 2026-12-07 — akses keyboard halaman pendaftaran WEB-04

- Audit lanjutan menemukan `/daftar` pusat memakai `<main class="register-page">` tanpa skip link, sehingga regresi WEB-04 hanya melindungi landing utama.
- Halaman pendaftaran kini memakai `skip-link` menuju `<main id="konten" tabindex="-1">`; kontrak aksesibilitas diperluas untuk memeriksa kedua permukaan.
- Pemeriksaan kontrak statis dan diff check lulus. Audit browser, pembaca layar, dan target pointer belum dijalankan.

## Sprint 2026-12-07 — tautan resmi CMS-01

- CMS-01 masih belum memiliki input tautan resmi; footer tema standar hanya menampilkan kontak dan lokasi, sedangkan tema AlbaKids memiliki URL Instagram hardcoded.
- Website Builder kini menyimpan empat field opsional pada JSON `contact`: website, Instagram, Facebook, dan YouTube. Service memfilter scheme berbahaya/scheme-relative dan hanya meneruskan HTTP(S) valid ke payload `officialLinks` serta `schema.sameAs`.
- Kedua tema merender tautan dari payload tenant dengan `noopener noreferrer`; AlbaKids tidak lagi memakai URL Instagram hardcoded sebagai satu-satunya kanal. Kontrak statis, PHP lint, helper normalization, dan `git diff --check` lulus. Runtime Livewire/database/browser belum dijalankan.

## Sprint 2026-12-07 — modul langsung pada homepage WEB-01

- Audit P0 menemukan landing utama menjelaskan cara mulai, tetapi hanya menyebut “pilih ruang kerja”; nama dan fungsi modul baru terlihat pada `/jelajahi-platform`.
- Homepage kini menampilkan Resepsionis, Kesantrian, SDM, dan Pusat Kendali dengan fungsi singkat dalam section `ruang-kerja`, lalu menyediakan CTA ke katalog lengkap.
- Kontrak statis diperluas untuk memeriksa section, empat label modul, dan CTA. Browser, reflow ponsel, dan evaluasi copy oleh pengguna belum dijalankan.

## Sprint 2026-12-07 — jalur fokus permukaan pusat WEB-04

- Audit permukaan pusat menemukan `/platform`, `/jelajahi-platform`, `/tentang`, `/kontak`, dan blog sudah memiliki tautan lewati, tetapi target `<main>` belum dapat menerima fokus; tautan blog juga memakai kelas `skip` tanpa style global.
- Semua permukaan kini memakai `skip-link` dan target `<main id="main" tabindex="-1">`; halaman legal juga mewarisi kontrak ini, sedangkan halaman pendaftaran dan landing utama tetap memakai target `konten` yang sudah ada.
- Kontrak `PublicLandingAccessibilityContractTest` diperluas untuk memeriksa tujuh permukaan pusat, termasuk layout legal. Browser, pembaca layar, reflow, dan target pointer belum dijalankan.

## Sprint 2026-12-07 — target navigasi pusat WEB-04

- Audit CSS menemukan tautan navigasi header/footer pusat non-ikon hanya mengikuti tinggi teks default, sehingga belum memiliki pagar minimum 24px.
- Tautan header, login, navigasi footer, dan legal kini menjadi `inline-flex` dengan `min-height: 24px`; target ikon sosial sudah memiliki ukuran eksplisit dan tidak diubah.
- Kontrak statis memeriksa selector target dan focus-visible global. Box model browser dan audit pointer masih belum dijalankan.

## Sprint 2026-12-07 — target navigasi tenant CMS-03/WEB-04

- Audit tema tenant menemukan menu desktop dan tautan footer tema bawaan masih bergantung pada tinggi teks.
- Tautan tema bawaan tersebut kini memakai `inline-flex min-h-6 items-center`; audit lanjutan menemukan kontak dan tautan penutup Alba Kids yang masih mengikuti tinggi teks, lalu menambahkan perlindungan setara.
- Kontrak statis tenant diperluas. Browser, keyboard, zoom, reflow, dan audit pointer masih belum dijalankan.

## Sprint 2026-12-07 — verifikasi PHPUnit lokal

- `php -v`, Composer autoload, bootstrap aplikasi, dan `phpunit --version` berhasil; bootstrap kernel memang membutuhkan sekitar 40 detik pada workspace ini.
- Run pertama menangkap ekspektasi marker footer yang terlalu rendah (3 marker, bukan 2), lalu kontrak diperbaiki.
- Run ulang dua kontrak aksesibilitas lulus: 4 test, 52 assertion, exit code 0. Setelah tiga kontrak quoting diperbaiki, seluruh 10 file `*ContractTest.php` lulus: 12 test, 115 assertion, exit code 0. Ini membuktikan kontrak PHPUnit lokal, bukan audit browser/pembaca layar atau database runtime.

## Sprint 2026-12-07 — pemulihan runner PostgreSQL lokal

- `scripts/test-local.ps1` masih merujuk `scripts/assert-local-test-database.php` yang hilang setelah retired v2 dihapus; helper PDO dipulihkan dengan pagar database `pesantren_test_asrama_solo`, host loopback, dan role provisioner runner.
- Runner kini memakai koneksi root `pgsql`, mereset database uji disposable sebelum sesi agar ownership tabel konsisten, lalu membuang database dan role setelah PHPUnit selesai. Trait test memakai `DB_USERNAME`/`DB_PASSWORD` dari runner dengan fallback lokal lama.
- Probe PDO berhasil. Test CMS tenant yang dicoba masih mengasumsikan database fisik `tenantcms-ppdb` sudah diprovision; runner belum mengklaim seluruh suite tenant hijau.

## Sprint 2026-12-07 — runtime WEB-02 dan form central

- Pemeriksaan route efektif menemukan dua `POST /daftar` dengan method/path identik; route tenant yang dideklarasikan belakangan menimpa dispatcher central, sehingga form pusat menerima 404.
- Route kini memakai satu dispatcher `PublicPlatformController::store()` yang sudah membedakan host central dan tenant; rate limit central/PPDB dipasang pada route bersama, dan form AlbaKids memakai nama route yang sama.
- `register.blade.php` diformat ulang dari conditional satu baris `@else@if` menjadi nested Blade conditional yang valid. Ini menutup parse error yang sebelumnya membuat GET `/daftar` 500.
- `PublicPlatformLeadTest` lulus penuh: 4 test, 18 assertion. Bukti ini mencakup form central, idempotensi reference, konfirmasi kanal lanjut, dan penolakan form lead pada host tenant; pengiriman eksternal dan browser tetap belum diverifikasi.

## Sprint 2026-12-07 — runtime CMS tenant dengan database fisik

- Fixture `CmsLandingPageTest` kini membuat database tenant fisik melalui event `TenantCreated`, menanamkan baris `tenants` pada database tenant, dan membersihkan tenant/database pada teardown. Ini menjaga bukti CMS tetap mengikuti arsitektur database-per-tenant, bukan memalsukan konteks dengan satu database pusat.
- Rute `/ppdb` memiliki dua jalur yang disengaja: domain subdomain `*.localhost` memakai `PublicPpdbController` Inertia, sedangkan domain website terdaftar memakai fallback `TenantWebsiteController`. Fixture menambahkan domain logis (`cms-ppdb`) dan host publik (`cms-ppdb.localhost`) agar kedua resolver teruji pada jalurnya.
- Slice `CmsLandingPageTest::test_ppdb_cta_section_exposes_tenant_specific_copy_and_links_to_public_ppdb_form` lulus: 1 test, 11 assertion. Sebelumnya 404 berasal dari domain logis yang belum ada pada fixture, bukan dari isolasi tenant atau controller PPDB.

## Sprint 2026-12-07 — suite CMS dan PPDB publik

- Seluruh `CmsLandingPageTest` lulus pada runner PostgreSQL fisik: 13 test, 99 assertion. Cakupannya meliputi landing, section aktif, branding/kontak, blog, detail artikel, galeri, FAQ, CTA PPDB, testimonial, SEO, dan sitemap.
- Seluruh `PpdbPublicFormTest` lulus: 4 test, 28 assertion. Bukti ini mencakup akses form tanpa login, opsi form minimal, persistensi submit pada tenant saat ini, serta halaman tracking dan CTA portal.
- PostgreSQL portable runner dihentikan setelah verifikasi; `pg_isready` kembali `no response`. Tidak ada commit, push, deploy, Docker, atau perubahan produksi.

## Sprint 2026-12-07 — smoke browser pusat

- Server lokal memakai database uji pusat yang valid dan browser Chromium headless memuat `/` serta `/daftar` dengan HTTP 200.
- Homepage menampilkan satu skip link, satu `main` fokusable, dan tiga modul bernama (`Resepsionis`, `Kesantrian`, `SDM`). Halaman `/daftar` menampilkan satu form dan field `organization`.
- Aksi keyboard `focus()` + `Enter` pada skip link memindahkan fokus ke `#konten` pada kedua halaman; console browser tidak mengeluarkan error.
- PHP built-in server menampilkan notice `file_put_contents(...php://stdout...)` di body karena keterbatasan runner Windows; ini artefak server development, bukan error console aplikasi. Runtime produksi FrankenPHP/Caddy belum diverifikasi.
- `docker compose -f docker-compose.production.yml config --quiet` belum dapat dijalankan karena executable `docker` tidak tersedia di environment ini; tidak ada container yang dinyalakan.

## Sprint 2026-12-07 — smoke browser seluruh permukaan pusat

- Harness Playwright diperluas dari dua halaman menjadi 15 route publik pusat: `/`, `/daftar`, `/platform`, `/jelajahi-platform`, `/tentang`, `/kontak`, `/blog`, `/layanan`, `/cara-kerja`, `/untuk-lembaga`, `/status`, `/bantuan`, `/privasi`, `/ketentuan`, dan `/aksesibilitas`.
- Seluruh route mengembalikan HTTP 200, memiliki satu skip link, satu `main[tabindex="-1"]`, dan aksi keyboard skip link memindahkan fokus ke target utama (`#konten` atau `#main`). Blog kosong-by-default tampil tanpa error; homepage menampilkan tiga modul bernama dan `/daftar` menampilkan satu form dengan field `organization`.
- Chromium headless tidak melaporkan console error. Server PHP development dan PostgreSQL dihentikan setelah pemeriksaan; notice `php://stdout` dari built-in server tetap merupakan artefak development Windows, bukan bukti runtime FrankenPHP production.

## Sprint 2026-12-07 — guard domain PPDB runtime

- `PpdbPublicFormDomainGuardTest` dan `PpdbPublicApiDomainGuardTest` lulus bersama: 4 test, 4 assertion pada PostgreSQL lokal. Form publik dan endpoint headless sama-sama menolak domain custom website yang belum diverifikasi serta domain sistem.
- Runner PostgreSQL kembali dihentikan bersih setelah suite; tidak ada perubahan produksi atau GitHub.

## Sprint 2026-12-07 — cleanup runner PostgreSQL anti-race

- Cleanup `scripts/test-local.ps1` kini memakai `dropdb --force` hanya pada database disposable, menunggu row `pg_database` hilang sebelum membuat ulang database, dan menunggu database tenant milik role provisioner hilang sebelum `DROP ROLE`.
- Pemeriksaan awal juga mengenali database berstatus invalid (`datconnlimit = -2`) dan memulihkannya sebelum test. Test resmi `PublicPlatformLeadTest::test_register_form_exposes_context_and_idempotency_contract` lulus 1 test/5 assertion; setelah cleanup, database uji tidak lagi tercatat dan `pg_isready` kembali `no response`.

## Sprint 2026-12-07 — bukti source GitHub untuk gate Kanban

- Connector GitHub read-only mengonfirmasi repository `brontolano/pesantren-platform`, default branch `main`, dan commit terbaru `49b694966f6b9bd002913f050a5146e6dbff2067`.
- `git rev-parse HEAD` sama dengan `origin/main`, tetapi worktree memiliki perubahan MVP yang belum di-commit. Kanban Site masih `latest_version_number: 0` tanpa source repository credential; penyimpanan versi tidak dapat membuktikan snapshot worktree saat ini tanpa binding eksternal atau commit.
- Tidak ada perubahan GitHub/Sites, commit, push, atau deploy yang dilakukan.

## Sprint 2026-12-07 — runtime CMS-02

- `CmsWebsiteBuilderRuntimeTest` lulus 1 test/15 assertion pada dua database tenant fisik: draf tidak mengubah publik, signed preview menampilkan draf dengan `noindex,nofollow`, tenant B tidak dapat membuka preview tenant A, publish menyimpan history, dan restore dapat diterbitkan ulang.
- `WebsiteBuilder::restoreVersion()` kini menormalkan snapshot lama ke tujuh section template dengan section yang tidak ada dibuat nonaktif serta konfigurasi editor dinormalisasi. Ini mencegah restore lama berhenti pada konflik “simpan perubahan ke draf” saat publish ulang.

## Sprint 2026-12-07 — jalur coba lokal

- `scripts/start-local.ps1` sebelumnya mengharuskan database disposable sudah ada, padahal runner test membersihkannya setelah sesi. Script kini memeriksa dan membuat hanya `pesantren_test_asrama_solo` bila perlu sebelum migrasi.
- Server lokal aktif pada `http://127.0.0.1:8088`; `/`, `/daftar`, dan `/platform` mengembalikan HTTP 200. Smoke Playwright 15 route lulus dengan skip-link keyboard, homepage/form contract, dan console error kosong.
- Tidak ada akun superadmin atau kredensial baru yang dibuat otomatis; pengguna dapat menjalankan `start-local.ps1 -CreateSuperAdmin` secara interaktif bila ingin mencoba panel.

## Sprint 2026-12-07 — runtime enforcement TEN-03

- `TenantLoginDomainRuntimeTest` lulus 3 test/9 assertion pada PostgreSQL lokal: domain custom `website`/`sistem` yang belum terverifikasi ditolak HTTP 404 sebelum login/panel, domain terverifikasi dengan tenant nonaktif ditolak HTTP 503, dan domain aktif-terverifikasi diteruskan oleh boundary panel.
- Bukti ini menutup gap runtime boundary yang sebelumnya hanya didukung kontrak statis. DNS nyata, render Filament UI, browser tenant, staging, dan production tetap di luar environment saat ini.
