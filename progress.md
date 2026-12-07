# Progress log — Project MVP Pesantren.online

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

## Pemeriksaan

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

## Status

MVP aktif dikerjakan pada branch/worktree saat ini. Belum ada commit, push, atau deploy.
