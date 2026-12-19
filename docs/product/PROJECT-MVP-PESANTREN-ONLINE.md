# Catatan resmi — Project MVP Pesantren.online

Tanggal: 7 Desember 2026

Dokumen ini menjadi catatan konteks untuk Agents Orchestrator dan pekerjaan lanjutan pada Project MVP Pesantren.online. Sumber requirement adalah PRD Redesign. Dokumen ini menjaga agar pekerjaan berikutnya dimulai dari scope yang sudah disepakati di sesi ini.

## Mandat MVP

Prioritas pertama adalah situs resmi pesantren.online dan dashboard internal yang menjadi pusat kendali SaaS platform. Dashboard mengelola tenant, domain, katalog dan aktivasi modul, CMS blog pusat, komunikasi, dukungan, audit, dan pengaturan yang disetujui.

Situs tenant menjadi permukaan kedua. Tenant dapat memilih tema yang terdaftar, mengelola identitas dan konten publik, melihat pratinjau, lalu menerbitkan. Tema khusus tetap memakai kontrak konten dan modul yang sama.

PPDB/SPMB menjadi modul pemilik proses pendaftaran. CMS tenant hanya menghubungkan CTA, status, dan tujuan pendaftaran pada konteks tenant. Data calon murid, dokumen, akun peserta, dan keputusan seleksi tidak dipindahkan ke CMS.

## Aturan implementasi

- Laravel menjadi sumber kebenaran akun, tenant, domain, izin, modul, CMS, dan PPDB/SPMB.
- `/platform` memakai shell Theme 1 custom berbasis Inertia/Vue setelah alur akses dipilih dan diuji. Filament tetap terbatas pada panel tenant serta auth/profile/password reset yang belum dimigrasikan; UI operasional pusat lama bukan kontrak desain.
- Kode lama dapat dipakai ulang, dirapikan, atau diganti. Tidak ada rute, panel, atau builder lama yang dianggap kontrak desain tanpa bukti pemakaian.
- Isolasi tenant wajib ditegakkan di server pada query, policy, binding, media, cache, job, notifikasi, dan ekspor.
- Konten publik hanya berasal dari versi terbit.
- Perubahan besar yang memerlukan keputusan pemilik produk dicatat sebelum implementasi.
- MVP tidak mencakup pembayaran, donasi, page builder bebas, analitik perilaku santri, atau integrasi eksternal tanpa keputusan keamanan dan pemilik proses.

## Status awal

PRD MVP sudah ditambahkan pada bagian 2.6 Project MVP — situs resmi dan pusat kendali platform. Roadmap lima fase dan daftar tugas tersedia di bagian tersebut. Form konsultasi pusat kini memiliki penyimpanan idempoten, perlindungan race pada key yang sama, konfirmasi nomor referensi, dan kanal tindak lanjut; dispatcher `POST /daftar` central/tenant sudah diverifikasi runtime melalui `PublicPlatformLeadTest` (4 test/18 assertion), GET `/daftar` tenant tidak merender form pusat, dan boundary login/panel tenant lulus `TenantLoginDomainRuntimeTest` (3 test/9 assertion). Staging, DNS/TLS, pengiriman eksternal, browser tenant, dan production belum diverifikasi pada sesi ini.

### Status WEB-01

Landing utama kini menyebut empat ruang kerja secara langsung: Resepsionis, Kesantrian, SDM, dan Pusat Kendali, masing-masing dengan fungsi singkat dan tautan ke katalog lengkap. Kontrak statis memeriksa label modul dan CTA; browser, ukuran ponsel, serta validasi copy pada pengguna nyata belum diverifikasi.

## Sumber pelacakan

- PRD: docs/product/PRD-REDESIGN-PESANTREN-ONLINE.md
- Rencana CMS: docs/product/PLAN-CMS-PESANTREN-ONLINE.md
- Rencana integrasi: docs/integrations/PLAN-INTEGRASI-WEBSITE.md
- Findings: docs/development/records/findings.md
- Progress: docs/development/records/progress.md
- Task plan: docs/development/records/task_plan.md

Kanban visual dibuat sebagai Site read-only untuk membantu melihat progres. Status resmi tetap berasal dari PRD dan log lokal agar perubahan di Site tidak mengubah requirement tanpa review.

### Status WEB-03

Blog pusat memiliki regresi kontrak publik untuk artikel draf, terbit, dan terjadwal; pratinjau draft hanya dapat dibuka superadmin, dan host tenant ditolak sebelum query artikel pusat. Tes ditambahkan tetapi belum dijalankan karena sesi ini tetap menghindari database/runtime berat; migrasi `central_articles`, staging, dan audit browser masih perlu diverifikasi.

### Status TEN-03

Daftar tenant kini menampilkan tujuan dan status domain (subdomain platform, website publik, atau sistem/login). Operator platform dapat memulai pemeriksaan TXT DNS atau `.well-known` per domain; domain dipilih ulang melalui relasi tenant sebelum token diterbitkan atau verifikasi dijalankan. Runtime Filament, DNS nyata, dan staging belum diverifikasi.

### Status COM-01

Resource pengumuman platform kini memiliki pratinjau yang menampilkan target, isi, kategori, urgensi, dan waktu berlaku. Superadmin menerbitkan atau menarik pengumuman melalui aksi terkonfirmasi dengan ringkasan audiens yang jelas; form create/edit tidak dapat mengubah status publikasi secara langsung. Target `all` dan target tenant tetap dibatasi oleh scope `PlatformAnnouncement::visibleTo`. Runtime Filament, inbox, database, dan staging belum diverifikasi.

### Status COM-02

Kotak masuk tenant mempertahankan pengumuman berprioritas `mendesak` di folder utama dan tidak menyediakan aksi arsip untuknya. Query serta `toggleArchive()` menegakkan aturan itu setelah scope tenant dan user diterapkan; pesan tenant lain tetap tersaring. Runtime Livewire, pembacaan inbox, database, dan staging belum diverifikasi.

### Status SUP-01

Form bantuan tenant kini menerima satu lampiran opsional PDF/JPG/PNG/TXT hingga 10 MB. Berkas dan metadata terikat pada tenant serta tiket, disimpan pada disk private central yang tidak ikut re-root tenancy, dan diunduh melalui endpoint yang memeriksa tenant terkait atau superadmin platform. Runtime upload/download, antivirus scanning, migrasi database, dan staging belum diverifikasi.

### Status SUP-02

SupportDesk platform kini dapat mengubah kategori kasus selain status dan prioritas. Kategori divalidasi server-side dari daftar yang sama dengan form tenant; waktu dan pelaku perubahan status tetap dicatat, dan balasan/catatan internal tetap dipisahkan. Tiket juga dapat ditugaskan kepada superadmin platform yang dipilih dari daftar staf platform; validasi server-side menolak pengguna tenant/non-superadmin dan perubahan assignment tidak mengubah `tenant_id`. Rotasi, SLA, dan audit event khusus assignment masih terbuka.

### Status CMS-04

Website Builder kini memiliki aksi terkonfirmasi untuk mengembalikan section, kontak, dan SEO draf ke struktur template awal. Aksi ini mempertahankan tema yang tersedia untuk tenant, tidak mengubah section terbit atau riwayat versi, dan tetap memerlukan penerbitan terpisah sebelum perubahan terlihat publik. Runtime Livewire/database dan verifikasi browser belum dijalankan.

### Status TEN-01

Form create/edit tenant kini meminta konfirmasi sebelum membuat atau menyimpan perubahan identitas, status, dan pemetaan domain. Setelah operasi berhasil, `tenant.created` atau `tenant.updated` dicatat melalui `AuditLogger` dengan snapshot terbatas pada identitas, kontak internal, status, domain, dan status verifikasi; kredensial admin awal serta token verifikasi tidak masuk metadata. Lint dan pemeriksaan statis lulus, sedangkan runtime Filament/database belum dijalankan.

### Status TEN-02

Alamat korespondensi internal memakai key kanonis `contact_address`, selaras dengan data tenant yang sudah ada. Editor tetap membaca fallback legacy `address` agar data lama tidak hilang saat form dibuka atau disimpan; alamat publik CMS tetap berada pada konfigurasi website tenant yang terpisah. Runtime database dan verifikasi tenant-scope belum dijalankan.

### Status TEN-03

Verifikasi domain kini mendukung rotasi challenge yang membatalkan `verified_at` lama, dan pemeriksaan/kanonisitas domain dicatat melalui `AuditLogger` tanpa menyimpan token. Aksi suspend/activate tenant juga mencatat transisi status. Lint/static gate lulus; DNS, Filament, database, dan staging belum dijalankan.

### Status akses registry tenant

Fixture akses `TenantResourceTest` kini merepresentasikan superadmin platform dengan `tenant_id` kosong; regresi staf tenant tetap dipertahankan. Test runtime belum dijalankan pada sesi ini.

### Status CMS-01

`WebsiteIdentity` legacy kini hanya tampil untuk tenant dengan `website_mode=custom`, sedangkan tenant builder diarahkan ke `WebsiteBuilder` yang menyimpan draf, menyediakan preview, dan menerbitkan secara terpisah. Jalur custom tetap mempertahankan kontrak pengaturan identitasnya; lint/static lulus, runtime panel belum dijalankan.

### Status WEB-04

Landing utama, halaman `/daftar`, permukaan pusat `/platform`, `/jelajahi-platform`, `/tentang`, `/kontak`, `/blog`, dan layout legal memiliki skip link keyboard menuju `<main>` yang dapat difokuskan. Contract suite PHPUnit mencakup permukaan tersebut dan lulus 12 test/115 assertion; audit database, browser, pembaca layar, dan ukuran target pointer belum dijalankan.

Tautan navigasi header/footer pusat non-ikon memiliki `min-height: 24px` dan indikator fokus global. Kontrak statis memeriksa aturan target; audit browser dan hitungan box model belum dijalankan.

### Status TEN-04

Wizard onboarding tenant kini meminta `penanggung_jawab_user_id` pada staf tenant, menyimpan pilihan pada Setting tenant-scoped, dan memvalidasi ulang pilihan di server agar akun platform/eksternal tidak dapat ditetapkan. Pusat Setup menampilkan nama penanggung jawab untuk memperjelas tindak lanjut. Lint dan kontrak pengujian ditambahkan; runtime Livewire/database dan verifikasi browser belum dijalankan.

### Status TEN-03 — enforcement login

Permukaan login, root launcher domain sistem, dan panel Filament tenant kini memakai `TenantLoginDomain`. Subdomain platform tetap dikelola platform, sedangkan domain custom website/sistem harus berstatus terverifikasi dan tenant harus aktif sebelum login atau panel diproses. Runtime boundary lulus 3 test/9 assertion untuk domain custom belum terverifikasi, tenant nonaktif, dan domain aktif-terverifikasi; verifikasi DNS, Filament UI, browser, staging, dan production tetap terbuka.

### Status CMS-03 — akses keyboard tenant

Landing tema standar dan AlbaKids kini menyediakan skip link menuju `<main id="main-content" tabindex="-1">`, dengan fokus link yang terlihat dan label navigasi utama. Regresi PHPUnit kontrak Vue lulus; uji browser, pembaca layar, reflow, dan target pointer belum dijalankan.

### Status CMS-02 — akses preview draf

Preview draf website tenant kini mewajibkan URL signed, sesi login, tenant yang sama, akun staf tenant, dan izin `manage_tenant_settings` sebelum draf dibaca. Regresi kontrak ditambahkan; runtime Livewire/database/browser belum dijalankan.

### Status CMS-01 — tautan lokasi publik

`contact.maps_url` kini diteruskan dari Website Builder ke landing tenant hanya bila memakai URL `http`/`https`. Landing menampilkan tautan lokasi eksternal dengan `noopener noreferrer`; regresi kontrak statis lulus, sedangkan runtime CMS/browser belum dijalankan.

### Status CMS-03 — keamanan URL CTA

Target tautan CTA yang dikendalikan editor kini dinormalisasi di service payload sebelum menjadi `href` publik. Hanya path/hash internal, URL HTTP(S), `mailto`, dan `tel` yang diteruskan; `javascript:`, scheme-relative, whitespace, dan format tidak valid kembali ke fallback aman. Kontrak statis serta uji perilaku helper lulus; runtime CMS/browser belum dijalankan.

### Status MOD-02 — dampak aktivasi

Katalog Pusat Modul kini menampilkan ringkasan dampak pemasangan pada kartu dan konfirmasi, termasuk status prasyarat serta sisa setup setelah modul aktif. Guard `isTenantStaff()`/`manage_modules` dan pemasangan tenant-scoped tidak diubah; runtime panel/database belum dijalankan.

### Status CMS-02 — ringkasan publikasi

Konfirmasi Website Builder kini menghitung perubahan draf terhadap versi publik untuk section, tema, kontak publik, dan metadata SEO. Modal menyatakan perubahan yang akan terlihat serta bahwa versi lama tetap berada di riwayat; runtime Livewire/database/browser belum dijalankan.

### Status MOD-01 — status katalog modul

Pusat Modul kini membedakan modul yang tersedia untuk dipasang, sudah dipasang tetapi perlu dilengkapi, sudah aktif, dan belum didukung untuk tenant. Modul `locked` tetap read-only tanpa tombol pemasangan sehingga status platform terlihat tanpa membuka jalur aktivasi. Regresi kontrak statis dan PHP lint lulus; runtime Filament/database/browser belum dijalankan.

### Status CMS-01 — tautan resmi tenant

Website Builder kini menyediakan field kosong-by-default untuk Website resmi, Instagram, Facebook, dan YouTube. Service tenant hanya meneruskan URL HTTP(S) yang tervalidasi ke `officialLinks` dan metadata `sameAs`; tema standar serta AlbaKids menampilkannya dengan relasi tautan eksternal yang aman. Tidak ada URL tenant yang diisi otomatis; runtime Livewire/database/browser belum dijalankan.

### Status CMS-03/WEB-04 — target navigasi tenant

Tema tenant bawaan dan tautan kontak/footer Alba Kids kini memberi `inline-flex min-h-6 items-center` atau padding setara pada target interaktif. Ini menutup gap statis target pointer minimum 24 CSS px; verifikasi browser, keyboard, zoom, dan reflow masih terbuka.

### Bukti runtime lokal terbaru — CMS tenant dan PPDB

Runner PostgreSQL lokal kini memprovision database fisik tenant, menanamkan row tenant lokal, dan membersihkan database/role runner setelah sesi. Slice CTA PPDB pada `CmsLandingPageTest` lulus 1 test/11 assertion setelah fixture mendaftarkan domain logis subdomain dan host publik. Suite CMS penuh, verifikasi browser, staging, dan produksi belum dilakukan; tidak ada commit, push, atau deploy.

Verifikasi lanjutan kini mencakup seluruh `CmsLandingPageTest` (13 test/99 assertion) dan `PpdbPublicFormTest` (4 test/28 assertion) dengan PostgreSQL database-per-tenant fisik. Form, submit tenant-scoped, tracking, dan CTA portal lulus. PostgreSQL runner dihentikan setelah test; bukti browser, staging, produksi, dan Site Kanban masih terbuka.

Smoke browser lokal juga memuat `/` dan `/daftar` dengan HTTP 200. Navigasi keyboard pada skip link memfokuskan `#konten`; tiga modul bernama, form lead, dan field `organization` terdeteksi tanpa console error. PHP built-in server menyisipkan notice `php://stdout` yang hanya dicatat sebagai artefak development Windows; FrankenPHP/Caddy production, staging, dan Site Kanban belum diverifikasi.

Validasi `docker-compose.production.yml` belum dilakukan karena executable `docker` tidak tersedia di environment lokal. Tidak ada container, staging, atau produksi yang diubah.

Guard domain PPDB juga telah diuji pada PostgreSQL lokal: form publik dan API headless menolak domain website yang belum diverifikasi serta domain sistem (4 test/4 assertion). Ini belum menggantikan verifikasi staging atau production.

Browser smoke kemudian mencakup 15 route publik pusat. Semua route mengembalikan HTTP 200; skip link berfungsi melalui keyboard menuju `#konten`/`#main`, homepage menampilkan modul bernama, blog empty state aman, dan form `/daftar` hadir tanpa console error. Ini tetap hanya bukti lokal; staging/production dan FrankenPHP/Caddy belum diuji.

Runner PostgreSQL lokal diperkuat agar cleanup database-per-tenant tidak meninggalkan database invalid yang mengganggu preview berikutnya. Database disposable kini dipaksa dihapus dan ditunggu sampai hilang dari katalog; slice `PublicPlatformLeadTest` lulus 1 test/5 assertion dan database tidak tersisa setelah sesi.

Runtime CMS-02 kemudian lulus 1 test/15 assertion pada dua tenant fisik: draf, signed preview, isolasi tenant, publish, history, restore, dan publish ulang. `WebsiteBuilder::restoreVersion()` menormalkan snapshot lama ke tujuh section template agar hasil restore dapat diterbitkan kembali.

## 2026-12-10 — Sinkronisasi Dokumentasi

- Memperbarui `docs/development/records/progress.md`, `docs/development/records/task_plan.md`, `docs/product/PROJECT-MVP-PESANTREN-ONLINE.md`, dan `docs/development/records/findings.md` dengan status terkini per 2026-12-07.
- Tidak ada implementasi kode baru; sesi ini hanya menyelaraskan catatan proyek agar Agents Orchestrator dan pekerjaan lanjutan memiliki konteks akurat.
- Branch `main` dengan perubahan lokal uncommitted; tidak ada commit, push, atau deploy.
- Semua bukti runtime lokal (PostgreSQL database-per-tenant, PHPUnit contract suite, browser smoke 15 route) tetap valid.
- Blocker eksternal tidak berubah: Docker executable, akses staging/Hostinger, keputusan Kanban Site.
