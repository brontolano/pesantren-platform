# Task plan — Project MVP Pesantren.online

## Verifikasi release follow-up — 2026-12-15 (terbaru)

- [x] Perbaiki guard Escape full-page `/chat` dan rebuild asset produksi lokal agar source tidak tertinggal dari `public/build`.
- [x] Jalankan browser smoke Live Chat **33 route × 2 viewport = 66 pass**, termasuk full-page `/chat`, tombol tutup, maskot, dan console error.
- [x] Revalidasi batch backend/API Live Chat dan AI tenant: consent, handoff, timeout, knowledge, rate limit, inbound WA, intent wali, metering, runtime separation, retrieval, ingestion, tools, FAQ, wizard, dan telemetry.
- [x] Revalidasi panel/website smoke **23 test / 344 assertion** dan CMS Blog/Media/Knowledge **42 test / 262 assertion**.
- [x] Perbaiki telemetry `runtime_scope` sebelum metering/audit dan selaraskan gerbang `SuaraPasar` ke `isPlatformSuperAdmin()`.
- [x] Rebuild Vite **862 module transformed**, `git diff --check`, Compose config, dan health service development.
- [x] Persempit konfigurasi provider deterministik di `tests/TestCase.php` hanya untuk kelas test AI agar test feature non-AI tidak terkena mutasi config global; regresi silang lulus **54 test / 420 assertion**.
- [x] Jalankan Unit suite terisolasi: **161 test / 463 assertion** lulus.
- [x] Jalankan dua batch regresi permukaan platform: **63 test / 465 assertion** dan **104 test / 690 assertion** lulus, mencakup modul pusat, tenant registry, maintenance, media, metrics, support, visits, dan scheduler.
- [x] Isolasi dan ulangi regresi auth/tenancy yang sebelumnya terkena CSRF atau lock provisioning: App Santri **3/11**, Peserta SPMB **6/32**, reset password tenant **2/2**, dan permission resource **1/2** lulus.
- [x] Isolasi `DomainMappingTest` dari event provisioning database fisik dan ulangi kontrak domain/website: **6/6 test / 7 assertion** lulus; seluruh batch domain, host, landing, login boundary, dan URL safety tidak menyisakan kasus gagal.
- [ ] Selesaikan full PHPUnit suite tanpa signal 9/OOM/timeout; bila perlu pecah menjadi batch CI yang terdokumentasi.
- [ ] Jalankan acceptance dengan secret/runtime resmi pada staging dan production; jangan deploy sebelum gate ini terbukti.

## Verifikasi release follow-up — 2026-12-15

- [x] Verifikasi browser widget Live Chat lintas seluruh route publik/modul pada desktop dan mobile; 66 pemeriksaan lulus tanpa console error.
- [x] Jalankan regresi terpisah Live Chat: 21 test / 167 assertion lulus.
- [x] Jalankan regresi terpisah alur API dan isolasi tenant: 37 test / 340 assertion lulus.
- [x] Jalankan regresi panel admin: 22 test / 120 assertion lulus.
- [x] Pulihkan dan verifikasi snapshot health seluruh service Docker development, termasuk worker default dan worker broadcast.
- [x] Jalankan build frontend, config check development/production, `git diff --check`, dan compile smoke runner.
- [x] Audit dan ulangi batch platform/tenant yang gagal: CSRF fixture, resource legacy Theme 1, registry mitra, kuota/media, notifikasi, support, pendampingan, public registration, tenant login, theme contract, dan panel tenant.
- [x] Perbaiki type-hint `PusatModul` ke `App\\Models\\Tenant`; tenant panel smoke lulus 220 assertion.
- [ ] Selesaikan full PHPUnit suite tanpa signal 9/OOM/timeout; bila perlu pecah menjadi batch CI yang terdokumentasi.
- [ ] Jalankan acceptance dengan secret/runtime resmi pada staging dan production; jangan deploy sebelum gate ini terbukti.

## Release candidate — 2026-12-14

- [x] Pisahkan fondasi CSS ringan panel dari `app.css` website agar `/platform` tidak memuat asset global yang tidak dipakai.
- [x] Perhalus empty state Pendaftaran dan tambahkan status aksesibel untuk kondisi tanpa data/filter kosong.
- [x] Build ulang Vite dan ukur ukuran asset panel sebagai bukti regresi performance awal.
- [x] Bundel font panel/login secara lokal dan verifikasi browser tidak lagi meminta Bunny Fonts.
- [x] Commit dan push release candidate ke branch `codex/release-ready-2026-12-14` tanpa mengubah `main` atau deployment.
- [x] Lakukan authenticated network trace dengan browser context baru dan baseline durasi/resource sebelum merge ke `main` (staging/production trace tetap terpisah).
- [x] Sweep 29 route panel terautentikasi dan uji toggle navigasi mobile tanpa error render/console.

## Audit PRD dan optimasi Theme 1 — 2026-12-14

- [x] Audit implementasi terhadap PRD Dashboard dan PRD Redesign dengan pembagian orchestrator/frontend/UI.
- [x] Migrasikan tautan internal utama Dashboard, Mitra, dan Pendaftaran ke `Link` Inertia + prefetch hover.
- [x] Pastikan CSS page-level ikut dimuat oleh komponen Inertia agar navigasi SPA tidak kehilangan style modul.
- [x] Selaraskan tombol Customer Service topbar dengan capability navigasi server-side (`ISO-01`).
- [x] Validasi build Vite dan test alur Pendaftaran setelah perubahan.
- [x] Hilangkan ketergantungan font eksternal dari CSS utama panel dan ukur ulang request warm localhost.
- [x] Lengkapi visual tabel Pendaftaran dan ubah menjadi kartu berlabel pada viewport kecil (`DASH-01`, `REG-01`).
- [x] Terapkan pola kartu mobile berlabel pada tabel ringkasan Dashboard dan Registry Mitra (`DASH-01`, `TEN-01`).
- [x] Terapkan pola kartu mobile berlabel pada Provider AI Tenant dan manajemen akses pusat (`DASH-01`, `ISO-01`).
- [x] Terapkan pola kartu mobile berlabel pada Domain & Website dan Statistik Respons CS, termasuk memperbaiki target selector tabel statistik (`DASH-01`, `VIS-01`).
- [x] Rancang ulang tabel mobile menjadi list/card tanpa overflow pada AI Platform, Server, dan Knowledge Resmi; acceptance viewport 390px lulus (`DASH-01`, `VIS-01`).
- [x] Tambahkan helper focus dialog untuk modal utama dengan Escape, Tab trap, fokus awal, dan restore fokus (`DASH-01`, `CHAT-01`).
- [x] Buat helper state bersama untuk loading/empty/error/success (`DASH-01`, `CHAT-01`, `BLOG-03`).
- [ ] Putuskan dan kerjakan vertical slice pilot serta konteks keanggotaan/unit/periode (`OPS-01`, `PIL-01`, `PIL-02`, `WFL-03`, `TEN-07`).

## Pekerjaan terbaru — empty state dan runtime localhost — 2026-12-14

## Pekerjaan terbaru — mobile table/card pass — 2026-12-14

- [x] Tambahkan `data-label` dan layout kartu mobile untuk tabel AI Platform, storage Server, dan sumber Knowledge Resmi; tabel tetap desktop pada viewport besar.
- [x] Tambahkan acceptance mobile ke `tools/browser_platform_dashboard_smoke.py`: viewport <=700px memeriksa tidak ada overflow horizontal dan setiap tabel berisi memiliki label kartu.
- [x] Browser smoke akun uji lokal pada `390x844` lulus untuk `/platform/ai-platform`, `/platform/server`, `/platform/knowledge-resmi`, `/platform/platform-ai-provider-configs`, dan `/platform/platform-institution-leads`; semua route hydrate tanpa page/console error.
- [x] Perbaiki cascade mobile Dashboard dan tambahkan label kartu pada Dashboard, Registry Mitra, dan Pendaftaran; sweep penuh **30 route desktop + 30 route mobile** lulus tanpa overflow atau page/console error.
- [x] `npm run build` lulus **862 module transformed**, `python -m py_compile tools/browser_platform_dashboard_smoke.py`, `git diff --check`, dan regresi terarah lulus **22 test / 120 assertion**.
- [x] Sisa checklist saat ini adalah keputusan vertical slice/pilot, trace before/after yang terukur, dan gate staging/production/provider/delivery/approval eksternal; tidak ada deployment yang dilakukan.

- [x] Satukan state Theme 1 untuk Pendaftaran, Blog Pusat, dan Live Chat Pusat: empty state konsisten, error dapat dicoba ulang, dan helper siap untuk loading/success.
- [x] Jalankan smoke browser terautentikasi setelah perubahan pada tiga halaman terdampak tanpa page error atau console error; server preview lokal dihentikan kembali.
- [x] Perbaiki selector dan layout empty state Pendaftaran dari blank/terpotong menjadi panel terpusat Theme 1.
- [x] Kurangi metadata schema check berulang pada shared props `/platform`.
- [x] Turunkan overhead OPcache bind-mount development menjadi pemeriksaan timestamp satu kali per detik dan rebuild container aplikasi lokal.
- [x] Verifikasi container app healthy, browser localhost, test Pendaftaran, dan build frontend.

## Pekerjaan terbaru — Pendaftaran dan performa lokal — 2026-12-14

- [x] Perbaiki empty state Pendaftaran agar kondisi tanpa data dan hasil filter kosong tidak tertukar.
- [x] Kurangi beban query daftar/ringkasan Pendaftaran dan tambahkan indeks antrean.
- [x] Tambahkan prefetch navigasi Theme 1 dan cache singkat badge handoff.
- [x] Verifikasi dengan test terarah, smoke panel, build Vite, lint, migrasi lokal, dan browser localhost.
- [ ] Ukur authenticated page melalui network trace sebelum/sesudah pada profil development dan acceptance; angka peningkatan belum diklaim.

## Latest hardening evidence — 2026-12-14

- Network trace terautentikasi terbaru mencakup 30 route pada browser context baru: preview PHP lokal median **2.533 ms**/p95 **4.379 ms**, Docker development median **1.033 ms**/p95 **1.841 ms**. Trace before/after ini dipakai sebagai baseline development dan regresi, bukan SLA; pasangan acceptance/staging dengan environment yang sama masih terbuka.
- Release preflight: production Compose gagal-closed tanpa `DB_PASSWORD`/`MINIO_ROOT_PASSWORD`, lalu `docker compose -f docker-compose.production.yml config --quiet` lulus dengan placeholder proses sementara. Ini bukan verifikasi runtime production dan tidak mengubah secret, VPS, atau deployment.
- Runtime development terbaru: delapan service Compose sehat, endpoint `/up`, `/`, `/chat`, dan `/platform/login` HTTP 200, serta `platform:chat-runtime-check --strict` lulus. Media runtime default lokal tetap fail-closed saat driver `disabled`; override proses `CENTRAL_MEDIA_SCANNER=clamav` + `CENTRAL_MEDIA_METADATA_DRIVER=ffprobe` lulus `ready`, sehingga konfigurasi environment acceptance masih menjadi gate.
- Validasi terbaru akses/shell: `CentralBlogRbacTest` + `PlatformPanelAuthedSmokeTest` lulus **11 test / 78 assertion**; `/platform/roles` memakai `PlatformAccessController` + Inertia/Vue dan toggle sidebar Theme 1 tetap teruji beserta persistensi/ARIA. Catatan historis `RoleResource` tidak lagi diperlakukan sebagai surface runtime pusat.
- Sinkronisasi dokumen normatif: PRD Redesign, PRD Dashboard, Project MVP, `TEAM-CONTEXT.md`, dan panduan development kini menetapkan Theme 1 custom Inertia/Vue sebagai surface operasional `/platform`; Filament dibatasi pada auth/profile/password reset yang belum dimigrasikan dan panel tenant.
- Sinkronisasi riset UI: `THEME-01-RUANG-KENDALI.md` dan `RESEARCH-PANEL-ADMIN-SAAS.md` kini membedakan rekomendasi historis Filament dari keputusan aktif A, sehingga handoff desain/frontend memakai Inertia + Vue untuk panel pusat.
- Sinkronisasi referensi PRD Dashboard: sumber Dashboard/Tiket diarahkan ke controller + halaman Theme 1, form Blog Filament ditandai historis, dan aturan otorisasi menyebut Laravel + Theme 1 dengan Filament sebagai bridge terisolasi.
- Revalidasi pilot sintetis lokal: `CentralChatTest` + `TenantAiChatIsolationTest` + `CentralChatWidgetTest` lulus **41/400** dalam Compose PostgreSQL; handoff, consent, knowledge, operator, tenant boundary, widget/Lottie/drag/reduced-motion terbukti pada fixture disposable. Staging, production, provider eksternal, dan delivery tetap gate terpisah.
- Release check fresh: `npm run build` lulus **859 module transformed** dalam 1m11s dan `docker compose config --quiet` lulus; bukti hanya untuk review lokal.
- Audit worktree pada release candidate: `git diff --check` lulus tanpa whitespace error; hitungan checklist aktual saat ini **113/119**, dengan 6 item terbuka. Dua item adalah keputusan vertical slice dan pasangan trace acceptance; empat lainnya gate pilot/staging/production/provider-delivery/approval eksternal.
- Audit aset maskot fresh: manifest 312×312/60 fps/348 frame/41 asset path tervalidasi tanpa missing atau duplikasi; `python tools/validate_khadim_assets.py` lulus untuk **40 frame aktif + atlas actions**, transparansi dan batas frame. Aset legacy berhalo tidak dipakai runtime; approval visual final tetap terbuka.
- DASH-01/CHAT-01: kontrak UI untuk toggle sidebar dan maskot diperketat. Test memverifikasi collapse/expand + persistensi browser fail-safe + ARIA + skip-link pada shell Theme 1, serta Lottie frame, pointer drag, roaming, keyboard movement, reduced-motion, dan bubble/full-page behavior pada Live Chat. Customer Service mobile juga memiliki surface inbox/detail terpisah, fokus kembali, dan scroll thread yang tidak mengganggu pembacaan. `CentralChatWidgetTest` + `PlatformPanelAuthedSmokeTest` + `PlatformCustomerServiceUiTest` lulus **14/127**, build lulus **859 module**, dan browser localhost membuktikan collapse serta persistensi setelah reload. Browser matrix dan acceptance eksternal tetap gate terpisah.
- DASH-01/ISO-01: registrasi UI Filament operasional pusat dicabut dari `AdminPanelProvider` dan `AIServiceProvider`; route `/platform/*` tetap memakai controller + Inertia/Vue Theme 1 dengan alias route lama hanya untuk kompatibilitas. Auth/profile Filament dan panel tenant tetap dipertahankan, sedangkan `SuaraPasar` hanya menjadi class bridge telemetry non-user-facing. `PlatformPanelAuthedSmokeTest` lulus **6/37**, regresi dashboard/akses/Blog/media/instalasi/aktivasi lulus **31/200**, dan gabungan telemetry AI + smoke panel lulus **14/90** setelah kontrak test lama diarahkan ke Inertia dan request PATCH diberi CSRF production-like.
- BLOG-02/BLOG-03/BLOG-04/CMS-02/ISO-01: uploader editor/Pustaka Media Theme 1 sekarang menampilkan progress upload dan tombol retry; riwayat kegagalan dipindahkan ke `/platform/central-media-upload-attempts` dengan filter, retry service-side, expiration, serta tenant guard. Blog custom menambahkan pembatalan jadwal dan tarik publikasi dengan sinkronisasi referensi publik/draf serta revisi. Bukti `PlatformMediaUploadAttemptsTest` **3/20**, `PlatformBlogTest` **7/79**, build Vite **859 module**; `CentralMediaUploadAttemptResource` dan `KelolaKuotaPenyimpanan` tidak lagi diregistrasikan user-facing.
- DASH-01/ISO-01: manajemen akses pusat Theme 1 tersedia di `/platform/users` dan `/platform/roles` dengan controller + Inertia/Vue dari blank, guard user pusat/capability server-side, editor user/role, permission terkelompok, dan delete guard. `UserResource`/`RoleResource` tidak lagi didaftarkan sebagai surface user-facing pusat. `PlatformAccessUiTest` lulus **3 test / 54 assertion**, route list lulus, build Vite lulus **856 module**, dan browser lokal memverifikasi halaman Peran & Izin serta toggle sidebar; akun disposable dibersihkan.
- REG-01/TEN-01/TEN-03/WFL-01/03/ISO-01: wizard Instalasi Tenant Theme 1 dari blank tersedia di `/platform/instalasi-tenant`; controller/service memakai provisioning dan health check resmi, validasi server-side, audit, kredensial satu kali, dan hasil pemeriksaan. Page Filament lama tidak lagi diregistrasikan. `PlatformTenantInstallationUiTest` + `InstalasiTenantPageTest` lulus **4 test / 20 assertion**, route list lulus, build Vite **851 module**, dan browser lokal mengonfirmasi wizard + drawer. Submit nyata ditahan agar tidak membuat tenant/database baru tanpa persetujuan.
- DASH-01: `PlatformMetricsTest` lulus **15 test / 73 assertion** setelah regression memastikan ukuran queue `default`, `broadcast`, dan `ai` diukur terpisah; konfigurasi lokal yang berbagi koneksi `redis` untuk default/broadcast juga tercakup.
- Guard /platform berjalan sebelum bootstrap tenancy dan tetap dipasang di panel Filament; statistik Chat memakai batch 250 conversation dan kolom minimum. Regresi statistik lulus **5 test / 35 assertion**.
- VIS-01: proyeksi snapshot dashboard memuat request waiting_contact tanpa tanggal sebagai kendala Pendampingan dan menyaringnya dari next visit. Regresi lulus **1 test / 5 assertion**.
- VIS-01: surface tenant `TenantVisits` kini memiliki kalender Minggu/Bulan dan audit actor lintas database. Request/pembatalan tenant memakai ID lokal + snapshot (`created_by_tenant_user_*`/`cancelled_by_tenant_user_*`), sedangkan actor pusat tetap memakai FK pusat. Regresi gabungan terbaru `PlatformVisitTest` + `TenantVisitsTest` lulus **7 test / 60 assertion**.
- VIS-01: resource pusat menambahkan modal baca-saja `Detail & riwayat` dengan eager-load tenant/petugas/pembuat/laporan dan render actor central/tenant, alasan, waktu, serta detail perubahan. Render terarah lulus **1 test / 4 assertion**.
- VIS-01: rollback migration actor tenant dibuat fail-closed dan hanya mengembalikan FK actor pusat jika tidak ada row tenant yang kehilangan representasi.
- BLOG-01/03: daftar publik Blog Pusat kini menampilkan sampul terbit dengan alt text dan controller memakai eager-load media; model artikel pusat tidak lagi mendaftarkan blok video tenant. Regresi terarah lulus **2 test / 10 assertion**.

## Goal

Memperbarui PRD baru menjadi prioritas MVP untuk situs resmi, dashboard pusat kendali SaaS, CMS blog pusat, situs tenant berbasis tema, dan konektor PPDB/SPMB. Membuat Kanban Sites read-only untuk memantau progres serta catatan lokal yang dapat dipakai Agents Orchestrator.

## Latest execution evidence — 2026-12-13

## Latest execution evidence — 2026-12-14

- Audit lanjutan menutup gap lokal yang sebelumnya tertinggal: dashboard lintas-tenant dikunci ke `super_admin` platform; broadcast confirmation ditegakkan service-side; Blog Pusat hanya YouTube/Google Maps; Pendampingan memiliki surface tenant dengan request tanpa tanggal; activation PostgreSQL dipisahkan dari transaction block; queue `default`/`broadcast`/`ai` dipantau terpisah.
- Evidence: suite operasional gabungan **45 test / 262 assertion** lulus; scheduler cadence lulus; suite pendaftaran **10 test** termasuk provisioning database tenant nyata dan verifikasi akun `super_admin`; tidak ada VPS, tenant lama, staging, production, commit, atau push yang disentuh.
- Catatan risiko tersisa: volume fixture tenant besar/performa polling dan export belum diuji skala; provider/kanal eksternal, domain HTTPS nyata, pilot Asy-Syifaa, staging/production, dan approval release tetap gate terpisah.
- Perbaikan performa lokal: `CentralChatResponseStatistics::forMonth()` memakai batch 250 conversation dan proyeksi kolom minimum pada relasi pesan; `CentralChatResponseStatisticsTest` lulus **5 test / 35 assertion**. Uji beban produksi tetap gate eksternal.

- DASH-01/ISO-01/CHAT-01: dashboard `/platform` diperbarui dengan fokus tindakan, status data yang jujur, koneksi model pusat eksplisit, akses operator pusat yang konsisten, detail cakupan insiden, split token AI pusat/mandiri, pemeriksaan terakhir, modul + tanggal aktivasi, focus trap drawer, dan kartu mobile.
- DASH-01/ISO-01: batas host panel pusat kini eksplisit melalui `EnsureCentralPlatformHost`; `/platform/login` pada host tenant ditolak 404. Kontrak tabel kondisi mitra menampilkan tiga kelompok kendala dan pemeriksaan terakhir. Regresi console penuh terbaru lulus **24 test / 159 assertion**.
- Bukti terbaru: target dashboard **4/42**, akses operator **1/8**, insiden **1/7**, telemetry **1/9** lulus; `npm run build` lulus **802 module transformed**; browser smoke authenticated desktop dan 390px lulus tanpa console/page error.
- Handoff konteks pengembangan dikonsolidasikan di [`docs/development/TEAM-CONTEXT.md`](docs/development/TEAM-CONTEXT.md). Production compose config belum diverifikasi karena env deployment lokal belum lengkap. Tidak ada commit, push, deploy, atau perubahan VPS.

- **Local development gate: READY FOR COMMIT REVIEW.** Smoke publik terbaru lulus **14 route × 2 viewport = 28 pemeriksaan**, tanpa page/console error; runtime Docker, strict media, provider compatible lokal, queue broadcast, dan regresi vertical slice sudah diverifikasi. Sisa checkbox tetap khusus staging/production/pilot/provider-delivery eksternal dan approval aset; tidak ada commit, push, atau deploy.
- Recheck lokal final lulus: `docker compose config --quiet`, validator aset **40 frame + atlas**, dan smoke publik **28 pemeriksaan** dengan `console_errors=[]` pada desktop/mobile.
- Provider AI lokal direvalidasi **12 test / 51 assertion**: registry/RBAC, allowlist endpoint, enkripsi dan preservasi API key saat edit, provider compatible, serta runtime check tanpa inferensi.
- Loop audit regresi lokal terbaru lulus **43 test / 132 assertion**: Web Push **8/15**, Jemaah **12/58**, Chat isolation **4/6**, Tenant isolation **5/12**, Notifikasi **4/16**, keputusan PPDB **5/13**, dan upload dokumen **5/12**. Perbaikan hanya menyentuh fixture/helper test: CSRF production tetap aktif, tenant disposable diprovisioning dan dibersihkan, koneksi DB mengikuti `TEST_DB_*`, dan tidak ada tenant VPS yang disentuh.
- Final verification setelah loop: lint target **8/8**, `docker compose config --quiet`, `npm run build` (**802 modules transformed**), dan smoke publik **14 route × 2 viewport = 28** dengan `console_errors=[]` lulus. Satu percobaan smoke dengan argumen CLI diabaikan script karena URL memang dikontrol `BROWSER_MVP_BASE_URL`; rerun dengan environment yang benar lulus.

- CHAT-01: audit visual menemukan atlas lama `khadim-actions.png` memiliki background/artefak, sementara sebagian frame memiliki halo transparan. Frame aktif dibersihkan menjadi aset `*-clean.png`, RGB pada piksel alpha 0 dinormalkan agar tidak bocor saat interpolasi, atlas transparan `khadim-actions-clean.png` menggantikan atlas lama di manifest, cache-busting dinaikkan ke `clean-atlas-v3`, validator `tools/validate_khadim_assets.py` lulus **40 frame aktif + atlas actions**, dan audit visual ulang memastikan karakter tidak terpotong. Aset legacy tetap tersimpan tetapi tidak direferensikan runtime.
- CHAT-01: `CentralChatWidgetTest` setelah penggantian aset lulus **3 test / 44 assertion**; widget `/chat`, animasi maskot, dan reduced-motion tetap terjaga.
- CHAT-01/ISO-01: regresi gabungan menemukan fixture demo yang membuat tenant tanpa database fisik pada tiga acceptance handoff/session. Fixture diperbaiki memakai `createProvisionedTenant()` dengan cleanup database disposable; targeted lulus **3 test / 25 assertion** dan full `CentralChatTest` lulus **33 test / 334 assertion**.
- BLOG-01–04/ISO-01: regresi Blog/Media menutup validasi server-side artikel Terbit/Terjadwal termasuk RichEditor kosong, autosave state path Filament, serta guard 404 Blog Pusat sebelum bootstrap tenant. `CentralBlogPublicTest` lulus **22 test / 101 assertion** dan `CentralMediaLibraryTest` lulus **32 test / 114 assertion**.
- MSG-01: publish broadcast manual kini benar-benar masuk queue `broadcast` melalui `DeliverPlatformBroadcastJob`; `docker-compose.yml` menyuntikkan `DB_HOST=postgres` dan `REDIS_HOST=redis` ke app/scheduler/worker. Acceptance browser lokal pada akun pusat + tenant disposable lulus untuk create draft, target satu tenant, preview, publish queued, worker delivery, dan modal `Hasil pengiriman` dengan status `sent`; seluruh fixture sudah dibersihkan.
- MSG-01: list broadcast target satu tenant diperbaiki dengan eager-load relasi `tenant`, sehingga tidak lagi memicu `LazyLoadingViolationException` saat lazy loading Eloquent dinonaktifkan.
- DASH-01/MSG-01/CHAT-01: eager-load relasi pusat ditambahkan pada resource Provider AI Tenant, Pendampingan, Pengumuman Platform, dan Jadwal Pemeliharaan. `PlatformDomainHealth` kini selalu memakai koneksi pusat; ini memperbaiki 500 pada middleware fallback saat request tenant berjalan. `PlatformAiProviderConfigTest` lulus **6 test / 30 assertion**, `PlatformVisitTest` **3 test / 3 assertion**, dan regresi lampiran lintas tenant **1 test / 5 assertion**.
- DASH-01: revalidasi penuh `PlatformOperationsConsoleTest` setelah perbaikan koneksi `PlatformDomainHealth` lulus **21 test / 142 assertion**, termasuk guard lampiran lintas tenant.
- CHAT-01: provider AI pusat OpenAI-compatible sudah tersambung melalui `AI_CENTRAL_*`, terpisah dari registry provider mandiri tenant, dan tetap melewati `AiGateway`.
- `AiProviderEndpointPolicyTest` + `CentralCompatibleProviderTest`: **4 test / 18 assertion lulus**.
- Acceptance browser provider nyata pada preview `http://127.0.0.1:18088`: `/`, `/daftar`, `/chat`, consent, dan `POST /chat/central/message` lulus tanpa console/page error; bukti DB terakhir `compatible/hamdan-lite/degraded=false`.
- Regresi panel pusat terbaru dengan `TEST_DB_HOST=postgres`: `PlatformPanelAuthedSmokeTest` **6 test / 59 assertion lulus**, termasuk render `/platform`, widget, sweep resource/page, sidebar, penghapusan registrasi legacy, dan klasifikasi modul.
- Strict media runtime lokal kini lulus setelah Compose development menambahkan volume signature dan `clamav-updater` pada profile `workers`: ClamAV `ready`, ffprobe `ready`. Healthcheck updater diperbaiki agar menerima database ClamAV `daily.cvd` maupun format terkompresi `daily.cld`; directive `NotifyClamd` yang tidak relevan dihapus saat updater mulai; setelah recreate service, `clamav-updater` berstatus `healthy`.
- Regresi setelah perubahan Compose: `CentralMediaLibraryTest` **32 test / 114 assertion lulus**, mencakup runtime check, upload, retry, quota, scanning, durasi, media privat/publik, embed/reference, galeri, cover, dan isolasi host/tenant.
- Regresi runtime setelah recreate worker lulus **14 test / 65 assertion** (`CentralChatRuntimeCheckTest`, `PlatformSchedulerTest`, `PlatformMaintenanceDeliveryTest`); fixture Chat diisolasi dari provider kompatibel lokal yang tersimpan di `.env`.
- Smoke HTTP setelah recreate app/worker: `/up`, `/`, `/chat`, dan `/platform/login` seluruhnya mengembalikan HTTP 200.
- Verifikasi akhir lokal: `docker compose config --quiet`, container app/PostgreSQL/Redis/scheduler/worker/worker-ai/worker-broadcast serta `clamav-updater` `healthy`, strict media check dengan override proses sesuai `LOCAL-TESTING.md` menunjukkan ClamAV/ffprobe `ready`, queue `broadcast` **0 OK**, dan `git diff --check` lulus. Checklist terkini **113/119 selesai (95,0%)**; dua item lokal/keputusan dan empat gate eksternal masih terbuka.
- Gate yang belum ditutup: secret manager/environment deployment permanen, Docker/provider egress, staging, production, dan pilot nyata. Tidak ada commit, push, atau deploy.
- Audit completion PRD: enam checkbox terbuka saat ini terdiri dari keputusan vertical slice/konteks pilot, pasangan trace acceptance, pilot Chat terisolasi, domain nyata staging, provider/worker/delivery pada environment acceptance, serta approval release/aset visual. Empat terakhir memerlukan environment/otorisasi eksternal; dua pertama dapat ditutup setelah keputusan dan baseline acceptance tersedia.
- Pemeriksaan runtime serial terbaru lulus: container project berjalan, strict media check ClamAV/ffprobe `ready`, provider compatible Chat memiliki 222 model, dan queue `broadcast` **0 OK**; Ollama unavailable tidak menghalangi karena provider compatible aktif.

## Phases

| Phase                                  | Status   | Deliverable                                                                                                                               |
| -------------------------------------- | -------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| 1. Audit konteks                       | complete | PRD, blueprint, kode CMS, Filament, tenant, PPDB/SPMB diperiksa                                                                           |
| 2. PRD MVP                             | complete | scope, batas, arsitektur, roadmap, todo, metrik ditambahkan                                                                               |
| 3. Catatan proyek lokal                | complete | findings dan progress untuk handoff                                                                                                       |
| 4. Kanban Sites                        | blocked  | Site private berhasil dibuat, tetapi source workflow gagal menyiapkan repository sebelum versi disimpan                                   |
| 5. Verifikasi akhir                    | complete | ID, akses, versi, blocker, dan keterbatasan dicatat                                                                                       |
| 6. Hardening konektor PPDB             | complete | Guard domain publik pada endpoint pendaftaran headless dan bukti isolasi host                                                             |
| 7. Guard dependency aktivasi modul     | complete | MOD-02 menolak dependency hilang/terkunci secara all-or-nothing                                                                           |
| 8. Kontrak konsultasi pusat            | complete | WEB-02 memiliki konfirmasi kanal lanjut dan retry idempoten race-safe                                                                     |
| 9. Batas publik PPDB Inertia           | complete | Controller form, submit, dan tracking memakai guard domain tenant terverifikasi                                                           |
| 10. Kontrak publik blog pusat          | complete | Regresi draf/terbit/preview dan penolakan host tenant ditulis                                                                             |
| 11. Batas aksi aktivasi modul          | complete | Aksi Livewire tanpa permission ditolak 403 tanpa menulis aktivasi tenant                                                                  |
| 12. Status verifikasi domain           | complete | TenantResource menampilkan tipe/status domain dan instruksi verifikasi tenant-scoped                                                      |
| 13. Publikasi pengumuman platform      | complete | COM-01 memiliki pratinjau target/isi dan aksi publikasi terkonfirmasi                                                                     |
| 14. Ketahanan inbox pesan mendesak     | complete | COM-02 menjaga pesan mendesak tetap terlihat dan tenant-scoped                                                                            |
| 15. Lampiran tiket dukungan            | complete | SUP-01 menerima satu file privat yang tervalidasi dan tenant-scoped                                                                       |
| 16. Klasifikasi kasus dukungan         | complete | SUP-02 memungkinkan operator mengubah kategori dengan status/prioritas                                                                    |
| 17. Assignment kasus dukungan          | complete | SUP-02 membatasi penanggung jawab ke superadmin platform dan mempertahankan tenant ownership                                              |
| 18. Reset template CMS                 | complete | CMS-04 menyediakan reset draf terkonfirmasi tanpa mengubah publikasi atau riwayat                                                         |
| 19. Identitas tenant dan audit         | complete | TEN-01 memberi konfirmasi create/edit dan audit perubahan identitas/domain tanpa rahasia                                                  |
| 20. Alamat korespondensi tenant        | complete | TEN-02 menyelaraskan key `contact_address` dengan fallback data legacy dan batas alamat publik                                            |
| 21. Audit dan rotasi domain            | complete | TEN-03 dapat memutar challenge, membatalkan verifikasi lama, dan mencatat transisi domain/status tanpa token                              |
| 22. Bukti akses registry tenant        | complete | Fixture TenantResourceTest sesuai batas superadmin platform dan akses staf tenant tetap ditolak                                           |
| 23. Batas editor identitas CMS         | complete | WebsiteIdentity legacy hanya tersedia untuk website custom; builder tetap memakai draf/preview/publikasi                                  |
| 24. Jalur keyboard landing             | complete | WEB-04 memiliki skip link dan target fokus konten utama dengan regresi statis                                                             |
| 25. Penanggung jawab onboarding tenant | complete | TEN-04 menyimpan staf tenant penanggung jawab setup, memvalidasi scope server-side, dan menampilkannya di Pusat Setup                     |
| 26. Enforcement domain login tenant    | complete | TEN-03 menolak login/launcher/panel pada domain custom belum terverifikasi dan tenant nonaktif; runtime boundary lulus 3 test/9 assertion |
| 27. Akses keyboard landing tenant      | complete | CMS-03/WEB-04 menambahkan skip link dan target fokus untuk tema standar serta AlbaKids                                                    |
| 28. Akses preview draf tenant          | complete | CMS-02 menegakkan signed URL, sesi, tenant ownership, staf tenant, dan permission sebelum membaca draf                                    |
| 29. Tautan lokasi publik CMS           | complete | CMS-01 meneruskan `maps_url` secara aman ke landing tenant dengan validasi protokol dan relasi eksternal                                  |
| 30. Keamanan URL CTA tenant            | complete | CMS-03 menormalisasi target CTA editor-controlled dan menolak scheme berbahaya sebelum render publik                                      |
| 31. Dampak aktivasi modul tenant       | complete | MOD-02 menampilkan dampak, dependency, dan sisa setup sebelum aksi pemasangan                                                             |
| 32. Ringkasan publikasi CMS            | complete | CMS-02 merangkum perubahan draf terhadap versi publik sebelum konfirmasi terbit                                                           |
| 33. Status katalog modul               | complete | MOD-01 membedakan modul tersedia, perlu dilengkapi, aktif, dan belum didukung tanpa membuka pemasangan terkunci                           |
| 34. Tautan resmi profil tenant         | complete | CMS-01 menyediakan field tautan resmi tenant, allowlist HTTP(S), payload publik, dan render pada tema standar serta AlbaKids              |
| 35. Akses keyboard halaman pendaftaran | complete | WEB-04 menerapkan skip link dan target fokus pada `/daftar` pusat dengan regresi kontrak yang diperluas                                   |
| 36. Modul pada homepage pusat          | complete | WEB-01 menampilkan nama, fungsi, dan CTA modul langsung pada landing utama                                                                |
| 37. Akses keyboard permukaan pusat     | complete | WEB-04 menyamakan skip link dan target fokus pada halaman platform, eksplorasi, tentang, kontak, blog, dan layout legal                   |
| 38. Ukuran target navigasi pusat       | complete | WEB-04 memberi tinggi minimum 24px pada tautan navigasi header/footer non-ikon                                                            |
| 39. Ukuran target navigasi tenant      | complete | CMS-03/WEB-04 memberi tinggi minimum 24px pada tautan menu dan footer tema tenant bawaan                                                  |
| 40. Status dan ringkasan DASH-01       | complete | Dashboard memiliki status Mitra, ringkasan Pendaftaran/Pendampingan, gangguan kritis, tabel mitra, dan placeholder data server/AI         |
| 41. Antrean pendaftaran REG-01         | complete | Resource Pendaftaran plus form hash password, alamat lengkap/titik lokasi nullable dengan validasi batas koordinat, transfer lokasi saat aktivasi, riwayat lokasi pusat, update lokasi Admin Mitra melalui Setup Pesantren, pin/Google Maps pada Detail Mitra, token aktivasi 7 hari/latest-only, resend, status delivery, provisioning tenant idempoten, akun demo per pendaftar, status Profil/riwayat keputusan tersanitasi, pengajuan ulang idempoten, dan audit lifecycle; runtime provider/pilot masih terbuka |
| 42. Revisi Blog Pusat BLOG-02          | complete | Versi publik tetap terpisah dari draft; pratinjau draf dan penerbitan perubahan tersedia                                                  |
| 43. Insiden dan pemulihan OPS-01-UJI   | complete | Insiden deduplikasi, bukti pemulihan berturut-turut, tiket sama, pembukaan ulang, Log Gangguan, dan snapshot dashboard tersedia           |
| 44. Pendampingan VIS-01                | complete | Jadwal, kapasitas harian, koordinasi ulang, pembatalan, laporan, dan tiket tindak lanjut tersedia di resource Filament                    |
| 45. Audit PRD Dashboard vs kode        | complete | Status DASH-01, REG-01, BLOG-01–04, CHAT-01, MSG-01, dan katalog modul dicocokkan dengan PRD serta gap dicatat                 |
| 46. Review pemilik produk              | complete | Putusan batch terbaru menutup metrik host/Docker satu menit, provider AI endpoint kompatibel, operasi CS, kebijakan media, retensi Chat, eskalasi, notifikasi, pilot Asy-Syifaa, SMTP Hostinger, dan urutan acceptance local Docker → staging → production dengan persetujuan eksplisit. Sisa pekerjaan adalah implementasi, approval/audit knowledge, aset visual, dan bukti runtime |
| 47. CMS Blog Pusat BLOG-03/04          | in_progress | Fondasi media pusat, upload multi-file per-berkas dengan progress per item dan warning partial failure, registrasi path aktif yang idempoten, resource pustaka dengan preview/edit metadata, halaman retry per file, pengaturan quota pusat pasca-upgrade, empty state unggah/hapus-filter, aksi Hapus terkunci, dan soft-delete, cover privat baru, blok media/embed/galeri dengan metadata per item, fallback tautan embed aman, schedule/withdraw dengan guard waktu masa depan, referensi pemakaian, guard konflik editor, penyimpanan draf parsial sebelum judul/slug/isi lengkap, notifikasi waktu simpan manual, peringatan perubahan belum tersimpan, autosave pada record yang sudah ada, RBAC pusat `central_blog.write`/`central_blog.preview`/`central_blog.publish` melalui `PlatformAccessController` + Inertia/Vue `/platform/roles` untuk Admin platform, histori snapshot revisi baca-saja, ledger retry registrasi per-file dengan state/token/expiry, preservasi field cover legacy, validasi batas MIME server-side, quota check 100 GB, cleanup orphan 30 hari, notifikasi upgrade saat kapasitas tetap penuh, status scanning background, guard publikasi, dan metadata durasi sudah tersedia. Batas gambar 20 MB, PDF 50 MB, audio 100 MB, video 1 GB, scanning latar belakang setelah upload, status scanning yang boleh dipratinjau/disisipkan tetapi belum diterbitkan, durasi audio 60 menit, durasi video 120 menit, retensi media publik selama masih dirujuk, alur SOP pengajuan upgrade oleh Superadmin lalu pengaturan kuota setelah tier naik telah diputuskan. `Dockerfile` production dan dev kini memasang `clamav`/`ffmpeg`; image development sudah direbuild dan profile worker lokal berhasil start. Setelah refresh database lokal, strict check driver eksplisit menunjukkan `ClamAV=ready` dan `ffprobe=ready`; probe command menggunakan payload non-kosong serta timeout scanner yang cukup. State upload `failed`/`rejected`/`exhausted` kini dibedakan dan aksi retry dibatasi hanya untuk kegagalan transient; acceptance autosave desktop/mobile, transfer upload, registrasi dua berkas pada mobile, retry operator, state gagal permanen, dan recovery koneksi transient sudah lulus. Persistensi/refresh database dan konfigurasi production serta release masih terbuka; acceptance browser partial failure multi-file sudah lulus. Provider embed dan jenis media sudah diputuskan |
| 48. Live Chat AI CHAT-01               | in_progress | Guest session dengan consent eksplisit, HMAC token, redaksi PII, handoff/timeout, relinking akun, handoff lintas-origin opaque sekali pakai pada fragment dengan allowlist origin demo dan expiry lima menit, widget lintas halaman termasuk landing resmi `/` dan formulir `/daftar`, halaman penuh `/chat`, bubble pada pemilih/landing tenant demo dengan guard host demo, badge unread dengan status polling tanpa mengubah read state, inbox superadmin dengan antrean tertua, assignment, agent reply, unread, close/reopen, Kembalikan ke AI, route host pusat/demo terdaftar, anti-orphan resolve, guard timeout takeover, antrean follow-up, limiter 30/60/30/10, widget default OFF, korpus knowledge resmi pusat dengan lifecycle approval/audit, citation judul/versi sumber approved, scheduler anonymization 30 hari, timeout satu jam, tindak lanjut, urutan antrean, retensi dengan statistik agregat, audit 1 tahun, jam layanan, AI 24 jam, SLA 15 menit, pemilik antrean Admin khusus Customer Service, grup sidebar Customer Service, statistik bulanan read-only dengan seri harian lengkap, grafik garis tren harian, grafik batang per Admin, tabel aksesibel dan kondisi kosong, ekspor CSV/PDF fallback dengan guard server-side, tiket internal idempoten, log WhatsApp dengan opt-in `CENTRAL_CHAT_WA_ENABLED` default mati dan tanpa retry/fallback, pruning log satu tahun, permission `central_chat.operator`, dan role siap pakai `customer_service` sudah tersedia; acceptance browser handoff dua-origin lokal pada fixture tenant sementara sudah lulus; runtime AI tenant kini memiliki resolver, registry provider terenkripsi, circuit-breaker per tenant, allowlist host, penolakan IP privat/literal, validasi form, dan redirect-off; sisa: provider AI nyata, DNS/egress environment, review aset maskot animasi/final, monitoring, konfigurasi webhook runtime, tenant pilot nyata, dan acceptance Docker/staging/production; `CentralChatTest` + `CentralChatWidgetTest` terbaru lulus **36 test / 378 assertion**, approval knowledge **4 test / 23 assertion**, RBAC knowledge **4 test / 8 assertion**, RBAC operator **3 test / 15 assertion**, runtime check **4 test / 10 assertion**, regresi gabungan knowledge + Chat **28 test / 306 assertion**, retention **2 test / 16 assertion**, statistik **5 test / 35 assertion**, eskalasi **5 test / 24 assertion** |
| 49. Pusat Notifikasi MSG-01            | in_progress | Fondasi `PlatformMaintenanceWindow`, lifecycle service draf/terjadwal/berlangsung/pulih/dibatalkan, scope audiens, pilihan kanal per jadwal, delivery inbox/WhatsApp/push opt-in, reminder H-24/H-1, revision saat perubahan jadwal, outcome idempoten per event/channel/penerima, resource pusat, serta integrasi agenda dashboard sudah diuji; vertical slice `PlatformBroadcast` menambah target semua/satu tenant, inbox/WhatsApp/push, pratinjau/konfirmasi, ledger idempotensi, penarikan terbitan, nomor manual sekali pakai tanpa penyimpanan, dan permission `central_notifications.broadcast`; pengirim Admin platform + Superadmin, log satu tahun dengan command `platform:maintenance-prune`/`platform:broadcast-prune` harian, consent environment eksplisit via flag opt-in default mati, dan pencatatan gagal tanpa retry/fallback otomatis sudah diputuskan. Edit jadwal terjadwal kini wajib mempertahankan waktu mulai/selesai melalui guard service-side. Profile worker Docker sudah dibangun dan berhasil start secara lokal; acceptance browser lokal end-to-end sudah lulus pada fixture disposable dan bug eager-load target tenant sudah diperbaiki; sisa: pengaktifan flag serta delivery WhatsApp/push dengan database tenant nyata dan acceptance staging/production; `PlatformMaintenanceWindowTest` **12 test / 31 assertion**, `PlatformMaintenanceDeliveryTest` **8 test / 32 assertion**, `PlatformBroadcastTest` **7 test / 36 assertion**; gabungan maintenance + console sebelumnya **30 test / 166 assertion** |
| 50. Dashboard adapters dan detail       | in_progress | Shortcut Log Gangguan, Server, dan AI Platform; halaman Server/AI read-only; 7 kartu ringkasan; agenda pemeliharaan; panel antrean Live Chat pusat dengan jumlah handoff, waktu mulai, dan durasi antrean tertua; panel baca-saja kendala mitra; agenda Pekan/Bulan dengan navigasi bulan, riwayat selesai/dibatalkan, grid Senin–Minggu, detail lokasi/kontak/Google Maps; probe Database/Antrean; dan Detail Mitra read-only tiga tab sudah diarahkan serta diuji. `PlatformMetricsAdapter`, tabel sample pusat, `platform:metrics-sample`, scheduler satu menit, cleanup harian retensi minimal 31 hari, `measured_at`, unit, source, stale state CPU/RAM/storage runtime, registry/circuit state provider AI, collector akun online lima menit, collector storage per tenant, token AI bulanan, probe kesehatan provider tanpa inferensi, bandwidth Docker delta, dua seri traffic `site_visits_central` dan `site_visits_tenants`, serta histori rentang 24 jam/7 hari/30 hari sudah tersedia; snapshot `last_health` provider mandiri tenant kini tampil read-only pada AI Platform tanpa request baru saat dashboard dibuka; keputusan owner opsi C sudah diterapkan dan kedua seri tidak dijumlahkan; acceptance browser dashboard/editor terautentikasi lokal sudah lulus pada fixture editor disposable, sedangkan verifikasi runtime Docker/staging/production masih terbuka; `PlatformMetricsTest` **12 test / 52 assertion**, `PlatformTrafficMetricsTest` mengunci dua seri traffic dan pengecualian halaman aplikasi tenant, `PlatformOperationsConsoleTest` **20 test / 141 assertion**, shortcut Server/AI **1 test / 12 assertion** |
| 51. Rencana implementasi per modul      | complete | `docs/development/PRD-DASHBOARD-MODULE-PLAN.md` memecah irisan PRD, batas tenant/media, keputusan owner, dan gerbang test/runtime |

Verifikasi terbaru CHAT-01 memperketat provider gate: Ollama yang merespons tanpa model kini dinyatakan gagal secara fail-closed. CentralChatRuntimeCheckTest lulus **5 test / 15 assertion**; tidak ada inferensi atau provider eksternal yang dijalankan.
Perilaku maskot Chat memiliki animasi state-driven pada bubble/header (idle, thinking, reply, handoff, error), typing indicator, dan fallback reduced-motion; CentralChatWidgetTest lulus **3 test / 44 assertion**. Review aset visual final masih menunggu persetujuan produk.

## Next Step

Review pemilik produk fase 46 selesai untuk putusan RBAC Blog, media, provider AI, operasi Chat, notifikasi, metrik dashboard, pilot Asy-Syifaa, SMTP Hostinger, dan urutan acceptance. Yang tersisa adalah implementasi policy/adapter/scheduler, approval/audit knowledge, aset maskot, browser acceptance, provisioning tenant nyata, staging, production, dan persetujuan rilis. Secara teknis, boundary ISO-01 lokal sudah diperluas ke knowledge pusat/tenant, prompt cache, export/report, attachment, `BroadcastWaJob`, dan `ProsesPesanWaJob`; matriks lokal gabungan cache/queue/notification non-AI dan permukaan export/knowledge kini lulus **46 test / 196 assertion**, sementara `CentralChatTest` lulus terpisah **24 test / 283 assertion**. Tidak ada commit, push, atau deploy dalam scope audit ini.

Regresi runtime yang tercatat `PlatformTrafficMetricsTest` + `CentralChatRuntimeCheckTest` + `CentralMediaLibraryTest` lulus **35 test / 119 assertion** pada saat database sehat. Revalidasi terarah terbaru untuk Chat runtime/statistik/eskalasi, scheduler, maintenance delivery, dan media library lulus **53 test / 225 assertion**. Catatan recovery PostgreSQL dan keterbatasan ruang disk bersifat historis; pemeriksaan Compose terbaru menunjukkan `app`, `postgres`, dan `redis` kembali `healthy`. Smoke publik, route guard platform, browser acceptance dashboard/editor terautentikasi, recovery upload transient, deteksi binary `clamscan`/`ffprobe`, strict media check, dan smoke profile worker tetap menjadi bukti lokal; database ClamAV, provider/scanner aktif di production, staging, dan production tetap menjadi gerbang berikutnya.

Catatan verifikasi terbaru REG-01: setelah ruang disk dipulihkan dan PostgreSQL Compose kembali sehat, `PlatformInstitutionLeadTest` **8 test / 49 assertion**, `ProvisioningRegressionTest` **5 test / 19 assertion**, dan `PlatformDemoApplicantTest` **4 test / 46 assertion** lulus, total **17 test / 114 assertion**. `TenantResourceTest` **5 test / 23 assertion** dan `SetupPesantrenTest` **11 test / 29 assertion** juga lulus untuk pin/Google Maps, riwayat lokasi pusat, update Admin Mitra, serta validasi koordinat. Fixture test kini menerapkan pending migration; koordinat manual/GPS satu kali, transfer alamat/titik saat aktivasi, label pengajuan ulang, pembukaan versi lama, dan perbandingan hanya field yang berubah sudah diuji; provisioning tenant pilot nyata, provider email production, dan SOP penerimaan tetap terbuka.

Hardening scheduler Chat terbaru memastikan `platform:chat-sla-escalate` dan `platform:chat-anonymize` mengembalikan exit code failure bila service gagal; `PlatformOperationalCommandsTest` lulus **2 test / 4 assertion**. Ini menutup false-success command, tetapi belum menggantikan verifikasi worker aktif, provider eksternal, staging, atau production.

Checklist keputusan terpusat kini tersedia di `PRD-DASHBOARD-MODULE-PLAN.md` dengan ID `DEC-DASH-METRICS`, `DEC-BLOG-RBAC`, `DEC-MEDIA-POLICY`, `DEC-EMBED-PROVIDER`, `DEC-CHAT-KNOWLEDGE`, `DEC-CHAT-RETENTION`, `DEC-CHAT-OPS`, `DEC-MSG-CHANNEL`, `DEC-PILOT`, dan `DEC-RELEASE-GATE`.

Bukti ISO-01 terbaru menambahkan payload webhook dan log recipient dua tenant (`NotifDispatcherTest`: **1 test / 11 assertion**), perpindahan konteks worker broadcast dan OTP (`NotifDispatcherTest`: suite penuh **15 test / 83 assertion**), `ProsesPesanWaJob` saat worker diawali tenant lain (`AiWaIntentWaliTest`: suite penuh **12 test / 114 assertion**), isolasi cache PDF surat izin (`SuratIzinSantriServiceTest`: **1 test / 3 assertion**), serta guard session Jemaah/launcher lintas-tenant. Suite `PlatformInstitutionLeadTest` + `ProvisioningRegressionTest` juga lulus **13 test / 63 assertion**. `CentralBlogPublicTest` terbaru lulus **21 test / 102 assertion**, termasuk penyimpanan draf parsial, notifikasi waktu simpan, peringatan perubahan belum tersimpan, autosave metadata editorial, status UX autosave, validasi artikel terbit, dan guard jadwal masa depan. Regresi gabungan 10 suite vertical slice terbaru lulus **99 test / 519 assertion**. Suite penuh `JemaahAuthFlowTest` kini lulus **12 test / 58 assertion** setelah PostgreSQL lokal pulih; percobaan sebelumnya sempat terhenti karena shared memory, tetapi tidak menghasilkan kegagalan assertion aplikasi. Cakupan ini belum boleh digeneralisasi ke seluruh queue, push/email, cache non-AI, scheduler, staging, atau production. Runtime development Compose sudah dibootstrap dengan seluruh migration, smoke `/blog` desktop/mobile lulus, dan regresi console dashboard terbaru lulus **19 test / 125 assertion**; acceptance editor Filament, preview artikel berdata, staging, dan production tetap terbuka.

Bukti ISO-01 tambahan terbaru: `WebPushTest` penuh lulus **8 test / 15 assertion** dengan guard fail-closed tanpa konteks/mismatch tenant; `NotifikasiServiceTest` penuh lulus **4 test / 16 assertion** setelah fixture tenant dibuat unik dan dibersihkan, termasuk pasangan payload `broadcastId`–`tenantId` A/B pada queue `broadcast`.

Bukti DASH-01 terbaru: `PlatformOperationsConsoleTest` penuh lulus **20 test / 139 assertion dalam 288,53 detik**, termasuk snapshot dan widget antrean Live Chat pusat yang menghitung handoff serta durasi tunggu tertua tanpa menetapkan SLA, urutan dampak tenant sebelum nama, kontrak fokus panel, state loading/empty/failure tabel kondisi mitra, dan guard lampiran lintas tenant. Helper cleanup database fisik tenant uji tervalidasi pada suite lengkap.

Bukti DASH-01/OPS-01-UJI tambahan: snapshot kini fail-closed saat migration `platform_incidents` belum tersedia; regresi `PlatformIncidentTest` + `PlatformOperationsConsoleTest` lulus **22 test / 145 assertion**.

Regresi gabungan terbaru `CentralChatTest` + `PlatformOperationsConsoleTest` lulus **44 test / 411 assertion**; bukti ini mencakup guard timeout takeover, antrean follow-up, Chat aktif, dan dashboard pusat secara bersamaan, tetapi belum menggantikan gate browser authenticated, provider eksternal, staging, atau production.

Bukti BLOG-03/04 terbaru: `CentralArticleContentRendererTest` lulus **6 test / 19 assertion** dan `CentralEmbedTest` lulus **4 test / 14 assertion**; embed YouTube/Google Maps memakai allowlist server-side, URL provider lain menjadi fallback tautan aman, dan skema/path yang tidak disetujui tetap ditolak. Browser acceptance transfer/registrasi dua berkas pada mobile, retry operator, autosave editor mobile, state gagal permanen, dan recovery koneksi transient juga lulus; partial failure multi-file, scanning production, dan release masih terbuka. Regresi PHPUnit media/RBAC pada PostgreSQL disposable lulus **35 test / 133 assertion**, termasuk notifikasi form partial failure dan tautan antrean upload gagal.

Bukti CHAT-01 terbaru: timeout handoff satu jam mengaktifkan kembali AI secara idempoten sambil menandai `follow_up_pending`; follow-up tetap terlihat dan dapat diambil petugas dari inbox/dashboard. Keputusan `DEC-CHAT-OPS` kini berfokus pada SLA, pemilik antrean, jam layanan, retensi, dan kanal eskalasi.

Bukti matriks ISO-01 terbaru: gabungan `PlatformExportIsolationTest`, `TenantAiChatIsolationTest`, `AiIngestRagTest`, `NotifDispatcherTest`, `WebPushTest`, `EmbedWidgetTest`, `PublicDirectoryApiTest`, dan `SuratIzinSantriServiceTest` lulus **46 test / 196 assertion** pada PostgreSQL lokal. Provider eksternal tetap di-fake/no-op; hasil ini belum menjadi bukti browser, staging, atau production.

## 2026-12-10 — Implementasi dan sinkronisasi

- Menyelesaikan slice DASH-01, REG-01, BLOG-01/02, OPS-01-UJI, dan VIS-01 pada kode lokal.
- Migration baru terdaftar sebagai pending hingga diterapkan pada environment pusat yang sesuai.
- Docker Desktop PostgreSQL digunakan untuk migration dan test disposable.
- Bukti lintas: 22 test/109 assertion untuk Dashboard/Pendaftaran/Blog dan 15 test/96 assertion untuk VIS-01/OPS-01/Dashboard.
- Branch `main` tetap berisi perubahan lokal uncommitted; tidak ada commit, push, atau deploy.
- Verifikasi browser, staging, dan production, serta media Blog Pusat/Live Chat/notification channel masih terbuka.

## Acceptance gates

- PRD memiliki scope MVP dan batas eksplisit.
- Roadmap memiliki fase, requirement ID, dan gerbang selesai.
- To-do list dapat dipakai sebagai backlog.
- Catatan lokal menyebut keputusan, status, dan risiko.
- Kanban Site dibuat untuk melihat progress, log, dan backlog.
- Endpoint PPDB headless menolak host central, asing, domain sistem, custom domain yang belum diverifikasi, dan tenant nonaktif sebelum menyimpan data.
- Pemasangan modul tenant menolak dependency yang tidak terdaftar atau terkunci sebelum menulis `tenant_modules`.
- Form konsultasi pusat mengembalikan referensi stabil untuk key idempotensi yang sama dan menyediakan kanal tindak lanjut kontekstual.
- Form PPDB Inertia menolak domain website yang belum diverifikasi dan domain sistem sebelum render, validasi, insert, notifikasi, atau tracking.
- Blog pusat hanya mempublikasikan artikel yang sudah terbit; preview draf dibatasi superadmin dan host tenant ditolak.
- Aksi `PusatModul::pasang()` menolak staf tenant tanpa `manage_modules` sebelum menulis `tenant_modules`.
- TenantResource menampilkan status domain dan memverifikasi domain yang dipilih melalui relasi tenant, dengan instruksi TXT/`.well-known` saat bukti belum ditemukan.
- Pengumuman platform menampilkan target/isi sebelum publikasi; perubahan status hanya melalui aksi terkonfirmasi yang menjaga target `all` atau tenant tertentu.
- Inbox tenant mempertahankan pengumuman `mendesak` di folder utama dan menolak arsip melalui guard server-side tanpa melewati scope tenant.
- Tiket dukungan tenant dapat menyimpan satu lampiran privat dengan allowlist MIME/ukuran, metadata tenant+tiket, dan endpoint unduh berotorisasi.
- SupportDesk dapat memperbarui kategori, status, dan prioritas kasus melalui validasi server-side tanpa mengubah `tenant_id`.
- SupportDesk dapat menetapkan penanggung jawab hanya dari superadmin platform yang tervalidasi server-side tanpa mengubah `tenant_id`.
- Website Builder dapat mengembalikan draf ke tujuh section template awal dengan tema tenant yang valid tanpa mengubah versi terbit atau riwayat.
- Create/edit tenant meminta konfirmasi dan mencatat `tenant.created`/`tenant.updated` dengan snapshot terbatas tanpa password atau token verifikasi.
- Editor tenant memakai `contact_address` untuk alamat korespondensi internal dan tidak mencampurnya dengan alamat publik CMS.
- Verifikasi domain dapat memutar challenge, menghapus status verifikasi lama, dan mencatat hasil tanpa menyimpan token pada audit.
- Pusat Modul menampilkan modul `locked` sebagai belum didukung secara read-only, sementara modul yang dapat dipasang diberi label status yang jelas.
- Website Builder menyediakan tautan resmi kosong-by-default; hanya URL HTTP(S) yang lolos ke landing tenant dan schema `sameAs`.
- Halaman `/daftar` pusat memiliki jalur skip keyboard menuju konten utama yang dapat difokuskan.
- Homepage pusat menampilkan beberapa modul bernama, fungsi singkat, dan CTA menuju katalog ruang kerja lengkap.
- Permukaan publik pusat yang memiliki `<main id="main">` memakai skip link global dan `tabindex="-1"` pada target konten.
- Tautan navigasi header/footer pusat non-ikon memiliki target minimum 24px dengan focus-visible yang tetap terlihat.
- Dashboard DASH-01 menampilkan ringkasan Pendaftaran/Pendampingan dan tabel mitra dari snapshot pusat.
- Resource Pendaftaran REG-01 membatasi lifecycle dan alasan penolakan kepada superadmin platform.
- Revisi Blog Pusat BLOG-02 tidak mengubah versi publik lama saat draft disimpan atau dipratinjau.
- OPS-01 membuka satu tiket per insiden berulang, menutup setelah dua hasil normal, dan membuka kembali tiket lama bila insiden berulang.
- VIS-01 menolak dua kunjungan terkonfirmasi pada tanggal yang sama, mempertahankan tanggal lama saat koordinasi ulang, dan mencatat laporan/pembatalan/tiket tindak lanjut.
- Review PRD Dashboard menyetujui status audit lokal, bukan klaim bahwa CMS media lengkap, Live Chat web end-to-end, atau seluruh adapter dashboard sudah siap produksi.
- Shortcut Log Gangguan pada DASH-01 mengarah ke halaman `LogGangguan`; shortcut Server/AI mengarah ke halaman pusat `PlatformServer`/`PlatformAi`. Regresi console terbaru membuktikan tujuan, render, dan penolakan akun tenant; sumber telemetri eksternal masih menunggu keputusan.
- Tujuh kartu ringkasan DASH-01 mengarah ke resource dengan filter status yang sesuai; regresi terarah lulus 2 test/4 assertion dan filter browser penuh masih terbuka.
- Rencana implementasi per modul tersedia dan mencantumkan requirement ID, batas data/tenant, keputusan owner, serta acceptance gate sebelum irisan BLOG-03/04, CHAT-01, MSG-01, dan ISO-01 dilanjutkan.
- Fondasi BLOG-03/04 menyimpan media pusat dan cover baru secara privat, mencatat referensi draf/terbit, menyediakan blok media/embed/galeri dengan metadata per item, guard konflik editor, metadata dimensi gambar, dan upload multi-file per-berkas dengan partial failure; status fase tetap `in_progress` karena acceptance browser partial failure, cover legacy, durasi media, konfigurasi runtime production, dan release belum lengkap. Regresi service/RBAC disposable **35 test / 133 assertion** dan acceptance editorial ponsel dasar/autosave/state gagal permanen/recovery transient sudah memiliki bukti lokal.
- Regresi pusat terbaru setelah preview/edit metadata Pustaka Media lulus **32 test / 114 assertion**; verifikasi UI browser, runtime produksi, dan keputusan owner masih terbuka.
- Suite embed/renderer terbaru lulus **36 test / 91 assertion**, termasuk fallback tautan HTTP(S), allowlist YouTube/Google Maps, dan penolakan skema berbahaya; provider embed awal sudah diputuskan.
- Regresi pusat terbaru setelah perubahan embed lulus **34 test / 120 assertion**.
- Regresi pusat terbaru setelah soft-delete media lulus **35 test / 128 assertion**; browser/UI Filament dan produksi masih belum diverifikasi.
- Fondasi CHAT-01 menyimpan conversation/message pada koneksi pusat, menyimpan HMAC token alih-alih token guest, meredaksi PII, mendukung handoff/timeout/relink akun, dan menyediakan widget default OFF; status fase tetap `in_progress` karena knowledge, provider, retensi, monitoring, dan keputusan owner belum lengkap.
- CHAT-01 kini memiliki resource inbox pusat dengan assignment, thread terredaksi, balasan agent, unread guest message, close/reopen, Kembalikan ke AI dengan guard kepemilikan petugas, serta guard service untuk mencegah petugas membalas conversation milik petugas lain; status fase tetap `in_progress` karena knowledge, provider, retensi, dan monitoring belum lengkap.
- CHAT-01 kini mewajibkan consent eksplisit untuk session baru, menolak token asing tanpa membuat conversation orphan, memakai named limiter terpisah untuk session/status/message/handoff dengan batas 30/60/30/10 per menit, mengunci inbox pusat untuk superadmin platform, mempertahankan timeout tanpa takeover pada antrean follow-up, serta mengembalikan validation consent sebagai JSON 422. Bukti terbaru: `CentralChatTest` penuh **24 test / 283 assertion**, termasuk penolakan status ke-61 dan 30 session → 30 message → handoff pada IP yang sama, sehingga bucket antar-operasi tidak saling menggerus.
- Gate CHAT-01 belum tertutup: kebijakan key/burst limiter produksi, knowledge/provider/retensi/monitoring/jam layanan/pemilik antrean/kanal masih menunggu keputusan owner. Alur browser aktif, continuity halaman penuh, dua-tab, balasan operator, dan unread badge sudah diverifikasi lokal; staging/production dan aset maskot belum.

- Acceptance CHAT-01 yang sudah terbukti lokal: session baru tanpa consent ditolak tanpa insert, session ber-consent menyimpan `consented_at`, resume session lama tidak meminta consent ulang, token asing ditolak 404 tanpa orphan, response validation consent berbentuk JSON 422, limiter aktif menolak session/message ke-31 dan handoff ke-11, serta timeout hanya mengaktifkan AI bila belum ada petugas yang mengambil alih.
- Acceptance ISO-01 parsial yang sudah terbukti lokal: akun tenant yang login tidak dapat membuka media draf, preview draf Blog Pusat, resource/navigasi inbox Chat Pusat, maupun lampiran tiket tenant lain; tenant pemilik dapat mengunduh lampirannya sendiri, row lampiran yang tenant-nya tidak cocok dengan tiket menghasilkan 404, export CSV serta laporan print keuangan tenant A tidak memuat baris tenant B, AI Live Chat pusat tidak mengirim `context` knowledge tenant atau mengeksekusi query `ai_chunk`/`ai_knowledge_source`, `BroadcastWaJob`, `ProsesPesanWaJob`, dan `SendPesertaOtpJob` menjaga lifecycle konteks tenancy, retry WA tidak mengirim balasan kedua, dan prompt cache tenant A tidak memengaruhi tenant B. Akses superadmin dan media publik tetap mengikuti policy. Matriks dua tenant lintas chat, cache non-AI/queue/notification, dan browser runtime masih menjadi gate.
- ISO-01 Portal Wali kini fail-closed terhadap session user lintas tenant pada middleware `wali` dan resolver konteks bersama; request host tenant B dengan user wali tenant A ditolak `403` sebelum payload portal dibaca. Bukti: targeted **3 test / 3 assertion**, suite `PortalWaliAccessTest` **4 test / 7 assertion**.
- PIL-01/02 menambah bukti recovery lokal: backup database/file tenant, restore CMS yang menolak dump di luar scope, recovery gate superadmin, dan reset yang memanggil backup pengaman lulus **10 test / 41 assertion**. Ini belum membuktikan backup/restore produksi, scheduler, storage eksternal, atau runbook pilot.
- Draft `docs/operations/RUNBOOK-PILOT-PESANTREN-PLATFORM.md` tersedia dengan urutan penerimaan konsol, CMS, Chat, isolasi tenant, recovery, dan kriteria berhenti. Runbook sengaja berstatus draf sampai owner menetapkan scope pilot, akun penguji, provider, dan jadwal drill.
- PRD utama sudah menunjuk runbook pilot; health lokal `/up` merespons HTTP **200** dengan `Application up`. Ini belum membuktikan health production, routing Traefik, atau penerimaan pilot.
- Smoke browser publik pada desktop `1440×900` dan ponsel `390×844` memuat `/`, `/blog`, `/platform/login`, dan `/chat` dengan HTTP 200, satu `<main>` per halaman, serta tanpa page/console error. Skip link `/blog` diuji dengan pointer click dan memindahkan fokus ke `<main>` setelah z-index header diperbaiki. Bukti ini belum mencakup sesi dashboard terautentikasi, editor Filament, upload, atau Chat aktif.
- Regresi gabungan terbaru `AiWaInboundTest` + `NotifDispatcherTest` lulus **23 test / 104 assertion** setelah hardening queue; ini memperkuat bukti opt-in/opt-out, mode uji, retry idempotency, webhook tenant, broadcast, dan OTP tanpa provider eksternal.
- Regresi penuh `AiWaIntentWaliTest` lulus **11 test / 111 assertion** setelah fixture pipeline intent menetapkan `mode_uji_wa=false`; default tenant produksi tetap mode uji aktif.

- Regresi Chat Pusat terbaru lulus **20 test / 146 assertion**, termasuk route halaman penuh host pusat/tenant, badge unread/status polling yang tidak mengubah read state, antrean handoff tertua di atas, transisi petugas yang ditugaskan dari handoff ke AI, penolakan petugas lain, dan pencatatan pesan audit tanpa mempertahankan assignment.
- Acceptance browser Chat aktif terbaru lulus pada server lokal terisolasi: Playwright menyuntikkan balasan operator ke database test, memastikan balasan tampil saat panel terbuka, lalu memastikan panel tertutup menampilkan badge unread `1`; request `include_messages=true/false` sesuai state panel dan console error kosong. Guard `pollGeneration` mencegah respons polling lama menghapus badge setelah panel ditutup.
- ISO-01 menambahkan guard eksplisit pada permukaan AI tenant `KhadimChatController`, `TanyaUstadzController`, dan `RatingJawabanController`: user yang terautentikasi dari tenant A ditolak saat request masuk melalui domain tenant B sebelum service AI/telemetri membaca konteks tenant. Bukti: `TenantAiChatIsolationTest` lulus **3 test / 3 assertion**.
- ISO-01 memperluas guard identitas tenant ke endpoint ekspor `DrafSoalCetakController`, `DrafRppCetakController`, dan `DrafIkhtisarCetakController`; permission baru dievaluasi setelah user terbukti milik tenant domain aktif. Pemeriksaan: regresi lintas-tenant ekspor lulus **1 test / 3 assertion**, suite `AiGeneratorSoalTest` lulus **12 test / 104 assertion**, test ekspor RPP lulus **1 test / 12 assertion**, dan test handout ikhtisar lulus **1 test / 15 assertion**.
- ISO-01 memperbaiki callback `failed()` pada `IngestDocumentJob`, `GenerateSoalJob`, `GenerateRppJob`, dan `GenerateIkhtisarJob`: callback kini mengakhiri konteks yang salah sebelum menginisialisasi tenant dari payload, sehingga status gagal/notifikasi tidak tertulis ke DB tenant lain pada worker long-running. Bukti targeted: `AiIngestRagTest::test_job_gagal_menandai_status_gagal_dengan_error_ringkas` lulus **1 test / 4 assertion**; suite ingest lengkap lulus **10 test / 46 assertion**.
- Gate DASH-01 mendapat smoke browser mobile baru: viewport `390×844` berhasil memuat `/platform/login` dengan heading/form/tautan dan tanpa page/console error. Acceptance desktop terautentikasi kemudian lulus untuk dashboard serta permukaan editorial pusat; interaksi Livewire editorial dan dashboard superadmin/MFA penuh masih perlu sesi khusus.
- ISO-01 menambah regresi dua tenant untuk halaman `/notifikasi`: target email yang sama pada tenant B tidak muncul saat user tenant A membuka host A. `AkunNotifikasiTest` lengkap lulus **6 test / 18 assertion**; tidak ada perubahan produksi karena `LogNotifikasi` sudah memakai `BelongsToTenant`/`TenantScope`.
- ISO-01 menutup sesi lintas-tenant pada `AkunController`: `profil()` dan `updatePassword()` kini menolak user yang `tenant_id`-nya berbeda dari domain aktif sebelum data profil atau mutasi password diproses. Regresi profil + password lintas tenant dan suite `AkunNotifikasiTest` lengkap lulus **7 test / 21 assertion**.
- Audit retry BLOG-03/04 menyimpulkan retry transport sudah disediakan FilePond, tetapi retry registrasi per-file belum boleh diimplementasikan sebelum kontrak state/token, cleanup path sementara, dan kebijakan scanning/kuota/retensi ditetapkan. Kriteria berikutnya: retry hanya file gagal, tidak menggandakan row/file, path kedaluwarsa meminta unggah ulang, dan kegagalan permanen tidak masuk loop.
- Audit cache ISO-01 menemukan key cache `EmbedWidget` dan `PublicDirectory` sudah membawa tenant ID; `CentralCache` sengaja global hanya untuk state provider AI dan `PanelMasuk` memakai nonce acak, bukan data tenant. Regresi gabungan widget, direktori, dan PDF surat izin lulus **8 test / 40 assertion**.
- Audit queue ISO-01 menambahkan guard bukti pada `BroadcastWaJob`: broadcast tenant A tidak dapat diambil ketika job dijalankan dengan `tenantId` B; service tidak dipanggil dan konteks dibersihkan. `NotifDispatcherTest` targeted lulus **1 test / 3 assertion**.
- Audit queue OTP ISO-01 membuktikan `SendPesertaOtpJob` dengan payload tenant B mengambil template B dan mengirim pada konteks B, bukan template tenant A; konteks dibersihkan setelah selesai. `NotifDispatcherTest` targeted lulus **1 test / 11 assertion**.

- CHAT-01 menambahkan `CentralChatRetentionService` dan command `platform:chat-anonymize`. Percakapan pusat yang lebih tua dari 30 hari dianonimkan secara idempoten, identitas sesi/user/assignment dibersihkan, isi pesan diganti placeholder, dan statistik agregat tetap tersedia. Scheduler harian ditambahkan pukul 02.45. Bukti: `CentralChatRetentionTest` lulus **2 test / 16 assertion**.
- CHAT-01/ISO-01 menambahkan korpus knowledge resmi pusat yang terpisah dari knowledge tenant: migration/model `PlatformKnowledgeSource` dan `PlatformKnowledgeAudit`, service approval/reject/revise/revoke dengan separation of duties, audit append-only di PostgreSQL, UI riwayat audit baca-saja, `PlatformKnowledgeRetriever` yang hanya mengirim sumber approved ke `CentralChatService`, halaman operator `PlatformKnowledge`, dan permission pusat `central_chat.knowledge` yang tetap menolak akun tenant. Bukti: `PlatformKnowledgeApprovalTest` **4 test / 23 assertion**, `PlatformKnowledgeRbacTest` **4 test / 8 assertion**, dan regresi `CentralChatTest` **24 test / 283 assertion**; gabungan knowledge + Chat **28 test / 306 assertion**. Penetapan role operasional, provider runtime, dan acceptance Docker/staging/production masih terbuka.
- MSG-01 menambahkan kolom kanal per jadwal maintenance, ledger `platform_maintenance_deliveries`, service delivery inbox/WhatsApp/push opt-in, event pengumuman/reminder H-24/H-1/pembatalan/pulih, dan command `platform:maintenance-deliver` tiap menit. Lookup kontak WhatsApp dilakukan di database tenant dan context dipulihkan pada exception. Bukti: `PlatformMaintenanceWindowTest` lulus **10 test / 28 assertion** dan `PlatformMaintenanceDeliveryTest` lulus **3 test / 15 assertion**. Consent runtime, database tenant nyata, perubahan jadwal, Docker, staging, dan production masih terbuka.

## Errors encountered — continuation ISO-01 cache

- Fixture awal `EmbedWidgetTest` memanggil `createProvisionedTenant()` tanpa argumen domain wajib; diperbaiki dengan domain unik per tenant.
- Percobaan berikutnya mempertahankan tenancy A setelah request pertama sehingga request B tidak menginisialisasi ulang konteks; test diperbaiki dengan `tenancy()->end()` sebelum request B. Setelah itu test lulus **1/1**.
- Assertion awal OTP membandingkan primary key template antar tenant; fixture memakai database tenant uji bersama sehingga ID dapat sama. Assertion diperbaiki menjadi tenant key + kode template, lalu test lulus **1/11**.
- Percobaan test pertama memakai opsi PHPUnit `--without-tty` yang tidak tersedia pada PHPUnit 12.5; diulang dengan perintah standar dan berhasil. Filter awal `--filter='cetak'` tidak menemukan nama test karena nama method memakai istilah ekspor; pemeriksaan diulang dengan nama method yang tepat.

## Errors encountered — WEB-04 browser acceptance

- Smoke awal memakai daftar route lama dan berhenti pada `/layanan` dengan HTTP 404; skrip `tools/browser_mvp_smoke.py` diperbarui ke route publik aktif dan menerima `BROWSER_MVP_BASE_URL`.
- Kontrak aksesibilitas awal gagal karena assertion CSS terlalu bergantung pada satu baris formatting, bukan karena perilaku halaman; assertion dibuat berbasis selector/token dan dead CSS `.landing-module-card` yang tidak lagi dipakai dihapus. `PublicLandingAccessibilityContractTest` kemudian lulus **1 test / 43 assertion**.

## 2026-12-11 — Citation Live Chat Pusat — CHAT-01/ISO-01

- Knowledge `approved` kini mengirim citation publik berupa judul dan versi pada respons AI; endpoint dan UI tetap text-only dan tidak membuka knowledge tenant.
- Regresi `PlatformKnowledgeApprovalTest` + `CentralChatTest` lulus **28 test / 306 assertion**. Perbaikan audit submit memastikan transisi `draft` → `pending_approval` tercatat benar, trigger PostgreSQL menolak update/delete audit, dan data audit actor/status dimuat untuk UI baca-saja. Sisa CHAT-01 tetap mencakup penetapan role operator, provider runtime, monitoring, aset maskot, build asset, dan acceptance Docker/staging/production.

## 2026-12-11 — Pemeriksaan runtime media — BLOG-03/04

- `platform:media-runtime-check` dan `--strict` tersedia untuk memeriksa driver, binary `clamscan`, database definisi virus, dan `ffprobe` tanpa mutasi data. Test runtime lulus **2 test / 4 assertion**; image development memuat kedua binary, `freshclam` berhasil memperbarui database lokal, dan strict check eksplisit menunjukkan ClamAV/ffprobe `ready`. Recovery upload transient browser juga lulus. Persistensi/refresh database, konfigurasi driver production, partial failure multi-file, serta acceptance staging/production masih menunggu verifikasi.

## 2026-12-11 — Guard edit jadwal pemeliharaan — MSG-01

- `PlatformMaintenanceService::prepareScheduledAttributes()` menolak edit jadwal terjadwal yang mengosongkan waktu mulai/selesai atau memindahkan mulai ke masa lalu.
- Halaman edit Filament memakai guard service-side tersebut sebelum menyimpan; revision delivery dan event perubahan tetap berjalan setelah perubahan valid.
- `PlatformMaintenanceWindowTest` terbaru lulus **12 test / 31 assertion**; gabungan dengan `PlatformMaintenanceDeliveryTest` lulus **16 test / 48 assertion**.
- Verifikasi webhook WhatsApp, consent per environment, eksekusi profile worker Docker, browser, staging, dan production masih terbuka; profile worker sekarang tersedia tanpa mengubah stack default.

## 2026-12-11 — Guard cakupan traffic pusat — DASH-01

- `PlatformTrafficMetricsTest` memastikan HTML tenant masuk ke `site_visits_tenants`, tidak masuk ke `site_visits_central`, dan halaman aplikasi tenant tidak dihitung; suite diperbarui untuk kontrak dua seri setelah keputusan owner opsi C.

## 2026-12-11 — RBAC Knowledge Resmi — CHAT-01

- Permission pusat `central_chat.knowledge` ditambahkan untuk mengatur akses halaman Knowledge Resmi tanpa membuka akun tenant; superadmin platform tetap bypass.
- Bukti: `PlatformKnowledgeRbacTest` **4 test / 8 assertion** dan `RolesAndPermissionsSeederTest` **1 test / 9 assertion** lulus. Penetapan role operasional tetap menunggu owner.

## 2026-12-11 — Audit Knowledge append-only — CHAT-01

- Migration central `2026_12_11_100100_protect_platform_knowledge_audits` menambahkan trigger PostgreSQL yang menolak `UPDATE` dan `DELETE` pada `platform_knowledge_audits`, termasuk delete cascade dari sumber.
- `PlatformKnowledgeApprovalTest` lulus **4 test / 23 assertion**; verifikasi gabungan dengan `CentralChatTest` lulus **28 test / 306 assertion**.
## Progress terbaru — Maskot Live Chat

- CHAT-01: aset statis `public/assets/brand/mascot-ai.png`, CTA utama, dan sapaan sekali per perangkat kini dipasang pada widget; `CentralChatWidgetTest` lulus **2 test / 20 assertion**. Review maskot animasi/final visual tetap menjadi gate produk.

## 2026-12-12 — Chat ruang demo — CHAT-01/ISO-01

- Tambahkan `CentralChatPublicAccess` sebagai batas host/identitas untuk widget, halaman penuh `/chat`, dan controller API.
- Pemilih demo dan landing tenant demo menyertakan Chat hanya ketika flag demo aktif; session demo disimpan pada koneksi pusat sebagai guest (`user_id` kosong), bukan sebagai user tenant.
- Acceptance lokal: `CentralChatTest` + `CentralChatWidgetTest` lulus **27 test / 321 assertion** dari host Windows, termasuk landing resmi, formulir `/daftar`, `/coba`, landing demo, halaman penuh Chat, dan session pusat guest. Test container belum valid karena `DB_HOST=127.0.0.1` mengarah ke loopback container.
- Status tetap `in_progress`: handoff session lintas origin pusat ↔ demo sudah memiliki bridge server-side opaque sekali pakai dan tidak menaruh token mentah di URL; acceptance browser lokal dua-origin sudah lulus pada fixture test sementara, sementara origin production, provider, monitoring, tenant pilot, staging, dan production masih terbuka.

## 2026-12-12 — Acceptance browser Chat aktif lokal — CHAT-01

- `tools/browser_central_chat_acceptance.py` dijalankan melalui runner server lokal `with_server.py` dengan `CENTRAL_CHAT_ENABLED=true` dan AI provider disabled.
- `/`, `/daftar`, dan `/chat` lulus HTTP 200; widget, consent, dan submit `POST /chat/central/message` terverifikasi; tidak ada console/page error; exit code 0.
- Acceptance browser handoff dua-origin pusat → demo sudah lulus pada fixture tenant sementara database test; fixture tersebut dibersihkan setelah uji. Sisa gerbang CHAT-01: provider AI aktif, tenant pilot nyata, worker/monitoring, staging, dan production.
- Pemeriksaan awal database Compose memang menemukan `demo-missing`; untuk acceptance lokal kemudian dipakai fixture terisolasi `pesantren_test_asrama_solo`, bukan database development/production.

## 2026-12-12 — Hardening expiry handoff Chat — CHAT-01/ISO-01

- Menambahkan regresi expiry pada `CentralChatTest`; targeted lulus **1 test / 5 assertion**.
- Handoff yang sudah kedaluwarsa ditolak, tidak diubah menjadi `used_at`, dan ciphertext session tetap tersimpan sementara untuk audit/retensi sampai cleanup terjadwal.

## 2026-12-12 — Cleanup handoff Chat terjadwal — CHAT-01/ISO-01

- `platform:chat-handoff-prune` menghapus handoff pusat yang sudah melewati `expires_at` setiap 10 menit dengan `withoutOverlapping`.
- Bukti: `CentralChatTest` expiry + prune **2 test / 9 assertion** dan `PlatformSchedulerTest` **1 test / 14 assertion** lulus. Runtime worker/scheduler Docker, staging, dan production tetap menjadi gate.
- `schedule:list --json` dari container aktif menampilkan `platform:chat-handoff-prune` pada `*/10 * * * *`; command tidak dieksekusi agar tidak memutasi database lokal di luar test.

## 2026-12-12 — Acceptance browser handoff dua-origin Chat — CHAT-01/ISO-01

- Tenant `demo` diprovisikan sementara hanya pada database test `pesantren_test_asrama_solo`; database tenant, row registry, dan fixture terkait dibersihkan setelah verifikasi.
- `tools/browser_central_chat_handoff_acceptance.py` lulus pada server Laravel port sementara dengan `DEMO_PUBLIC_URL` ber-port: Chat pusat menerbitkan bridge, halaman demo menukar token pada host demo, fragment dihapus, session tetap sama, dan tidak ada console/page error.
- Ditemukan dan diperbaiki gap UX: consent tersimpan per-origin, sehingga halaman demo harus menerima handoff sebelum menampilkan gerbang consent origin baru. Vite build berhasil (**801 modules transformed**) setelah perubahan `resources/js/central-chat.js`.
- Bukti ini menutup gate browser lokal dua-origin, bukan origin production, tenant pilot nyata, provider AI aktif, worker/monitoring, staging, atau production.

## 2026-12-12 — Hardening telemetry tenant — DASH-01

- Preflight database tenant ditambahkan sebelum inisialisasi telemetry agar tenant yang belum memiliki database fisik dilaporkan unavailable secara fail-closed dan tidak meninggalkan konteks tenancy parsial.
- `PlatformMetricsTest` **11/48** dan `PlatformOperationsConsoleTest` **20/139** lulus di Compose dengan `DB_HOST=postgres`. UI kini menampilkan `Kunjungan situs pusat` dan `Kunjungan seluruh situs tenant` sesuai keputusan opsi C.
- Collector akun online juga sudah memakai preflight database tenant; regresi tenant tanpa database lulus sebagai unavailable tanpa kebocoran konteks. `PlatformMetricsTest` kini **11/48**.
- Delivery maintenance WhatsApp/push juga memakai preflight database tenant; `PlatformMaintenanceDeliveryTest` **4/18** lulus tanpa request eksternal dan tanpa konteks tenancy tertinggal.

## 2026-12-12 — Revalidasi dashboard dan media — DASH-01/BLOG-03/04

- `PlatformOperationsConsoleTest` fresh lulus **20 test / 139 assertion** setelah helper cleanup database tenant fisik diperbaiki; fixture database attachment dibersihkan tanpa menghapus registry tenant pusat yang append-only.
- `CentralMediaLibraryTest` + `CentralBlogRbacTest` fresh lulus **35 test / 133 assertion**. Cakupan mencakup quota 100 GB, cleanup orphan 30 hari, scanning/duration guard, retry state, isolasi tenant, cover/gallery, embed allowlist, dan RBAC Blog Pusat.
- Acceptance browser `tools/browser_platform_dashboard_smoke.py` pada fixture editor disposable lulus untuk dashboard/editor/media, autosave desktop/mobile, transfer dan registrasi media, recovery transient, state gagal permanen, serta batch partial failure dengan satu item berhasil dan satu retry aktif setelah HTTP 503 terarah. Fixture akun dibersihkan.
- Pemeriksaan akhir: `python -m py_compile tools/browser_platform_dashboard_smoke.py`, `git diff --check`, dan `docker compose ps` lulus; `app`, `postgres`, dan `redis` tetap `running/healthy`.
- Gerbang yang masih terbuka: provider AI nyata, konfigurasi scanner/ffprobe production, delivery SMTP/WhatsApp, pilot tenant, staging, production, dan review maskot animasi. Keputusan scope `site_visits` sudah ditetapkan sebagai dua seri terpisah.
# 2026-12-12 — Revalidasi lanjutan

- Compose lokal: `app`, `postgres`, dan `redis` sehat; konfigurasi Compose lulus.
- Regresi runtime Chat + widget lulus **8 test / 50 assertion**. Provider tanpa model ditolak fail-closed; maskot memiliki animasi ringan dan fallback reduced-motion.
- Pemeriksaan Computer read-only menemukan hanya target lokal `pesantren-platform`; staging `pesantren-platform-stage` belum tersedia/teridentifikasi. `/platform` lokal dapat dimuat sampai halaman login.
- Jangan menganggap project lokal sebagai staging atau production. Acceptance berikutnya membutuhkan URL/host staging yang benar dan persetujuan eksplisit sebelum penggunaan provider/delivery eksternal.

## 2026-12-12 — Vertical slice Pesan Broadcast — MSG-01/COM-01–04

- Menambahkan model, migration, delivery ledger, service, resource Filament, permission `central_notifications.broadcast`, dan command retensi `platform:broadcast-prune` untuk broadcast pusat.
- Alur lokal mencakup target semua/satu tenant, inbox/WhatsApp/push opt-in, pratinjau + konfirmasi, penarikan terbitan, idempotensi, outcome per kanal, nomor WhatsApp manual sekali pakai tanpa penyimpanan, dan batas server-side akun pusat.
- Bukti: `PlatformBroadcastTest` **6 test / 32 assertion**; regression `PlatformMaintenanceDeliveryTest`, `CentralBlogRbacTest`, dan `RolesAndPermissionsSeederTest` **11 test / 64 assertion**; `route:list`, `schedule:list`, `docker compose config --quiet`, lint PHP, dan `git diff --check` lulus.
- Sisa gate: browser acceptance dengan akun Admin platform, tenant database nyata untuk kontak/push, consent/provider eksternal, staging, production, dan tidak ada commit/push/deploy dalam scope ini.

## 2026-12-12 — Browser acceptance Pesan Broadcast — MSG-01

- Akun pusat disposable dengan permission `central_notifications.broadcast` dibuat hanya di database lokal, membuka `/platform/platform-broadcasts`, lalu dihapus setelah uji.
- Browser desktop merender sidebar `Pusat Notifikasi`, halaman `Pesan Broadcast`, tombol `Buat broadcast`, header tabel, dan empty state tanpa page/console error.
- Harness dashboard umum memiliki assertion label telemetry yang tidak berlaku untuk akun permission-only; hasil itu dipisahkan dari acceptance route broadcast dan tidak mengubah bukti test service/resource.

## 2026-12-12 — Admin platform mengatur RBAC Blog — BLOG-01/02

- Mendaftarkan `RoleResource` pada panel pusat agar permission `central_blog.write`, `central_blog.preview`, dan `central_blog.publish` dapat diatur Admin platform melalui `/platform/roles`.
- Pada snapshot 12 Desember, regresi `CentralBlogRbacTest` lulus **4 test / 27 assertion**; `route:list` mengonfirmasi route Role pusat, role editor dapat dibuat dan publisher tetap dibatasi. Guard tenant-null dan akses superadmin tetap dipertahankan. Surface Role tersebut kemudian dimigrasikan ke controller + Inertia/Vue Theme 1 pada 14 Desember.
- Browser lokal membuka `/platform/roles` dengan akun Admin platform disposable; menu `Peran & Izin`, tabel role/permission, dan tombol `Buat peran` tampil tanpa error, lalu fixture dibersihkan.

## 2026-12-13 — CHAT-01 runtime AI tenant

- [x] Petakan gap sumber AI pusat vs tenant dan seluruh jalur tetap melalui `AiGateway`.
- [x] Tambahkan resolver runtime `central`/`tenant_central`/`tenant_independent` dan fail-closed tanpa fallback diam-diam.
- [x] Tambahkan registry provider kompatibel tenant di koneksi pusat dengan API key terenkripsi dan resource konfigurasi Admin platform.
- [x] Tambahkan pilihan sumber AI pada pengaturan tenant, approval field sensitif, dan default kompatibel untuk payload lama.
- [x] Isolasi circuit-breaker provider mandiri per tenant; tambahkan regresi tenant A/B.
- [x] Verifikasi lokal: `AiRuntimeSeparationTest` **8/44**, `AiTenantSettingTest` **12/54**, `AiProviderEndpointPolicyTest` **2/9**, `PlatformSchedulerTest` **1/18**, lint PHP terkait, migration lokal, dan `docker compose config --quiet`.
- [x] Perbaiki kompatibilitas test Filament Wizard dengan state path eksplisit; `AiWizardPengaturanTest` lulus **12/62** tanpa mengubah alur produksi.
- [x] Tambahkan regresi akses dan validasi form registry provider AI; `PlatformAiProviderConfigTest` lulus **5/29** untuk superadmin platform vs akun pusat biasa/tenant, endpoint di luar allowlist, route list resource, tombol `Buat provider AI tenant`, API key terenkripsi, dan persistensi edit endpoint/model/status.
- [x] Propagasikan metadata sumber runtime pada seluruh hasil gateway agar policy/degradasi tidak salah terbaca sebagai AI pusat.
- [x] Pulihkan wiring status runtime pada halaman `Pengaturan AI` tenant, ubah label provider menjadi generik, dan verifikasi smoke **1/5** serta suite Wizard **12/62**.
- [x] Tambahkan allowlist host provider tenant, penolakan IP privat/literal dan URL berbahaya, opsi HTTP internal eksplisit, validasi form server-side, nonaktifkan redirect HTTP, serta probe health tenant terjadwal yang menyimpan `last_health`; bukti `AiProviderEndpointPolicyTest` **2/9**, runtime **8/44**, dan scheduler **1/18**.
- [x] Tampilkan status/detail health pada resource Provider AI Tenant, action manual `Periksa sekarang`, dan tombol `Buat provider AI tenant` dari halaman list melalui service gateway yang sama.
- [x] Bawa snapshot `last_health` provider mandiri ke halaman `AI Platform` secara read-only; dashboard menampilkan status per mitra tanpa request provider baru, termasuk saat probe pusat disabled/gagal. Bukti: `PlatformMetricsTest` **12/52** dan `PlatformOperationsConsoleTest` **20/141**.
- [x] Perluas `tools/browser_platform_dashboard_smoke.py` agar acceptance auth default juga membuka `/platform/platform-ai-provider-configs` dan memeriksa heading list provider; smoke publik/guard dan acceptance visual dengan sesi superadmin disposable lulus.
- [x] Jalankan acceptance browser provider AI tenant pada server preview + database test disposable; login, route, render list, dan tidak ada error page/console tak terduga. Akun test dihapus setelah uji.
- [x] Uji provider kompatibel lokal nyata tanpa memasukkan secret ke repo/log; `/v1/models` dan `/v1/chat/completions` memakai model `hamdan-lite`, knowledge approved, dan citation publik berhasil. Provider staging/production tetap terbuka.
- [x] Browser acceptance pengaturan sumber AI/provider dan verifikasi worker AI lokal; halaman provider lulus smoke auth, seluruh worker profile Docker berstatus healthy, dan `platform:chat-runtime-check --strict` lulus dengan provider compatible.
- [ ] Pilot terisolasi tanpa menyentuh Asy-Syifaa aktif atau tenant existing; gunakan tenant disposable/sintetis atau staging, lalu verifikasi staging, production, dan gate release untuk Chat.

## 2026-12-13 — Penyelarasan dashboard pusat dengan PRD baru

- [x] Audit registrasi `AdminPanelProvider` dan referensi widget terhadap menu PRD baru.
- [x] Keluarkan resource billing/langganan, invoice, katalog modul legacy, pengumuman lama, dan Manajemen Proyek dari panel pusat.
- [x] Ganti tautan widget beranda yang menunjuk ke resource legacy dengan Broadcast dan Blog Pusat.
- [x] Selaraskan label/grup navigasi untuk Mitra, Tiket Sistem, Operasional, Pusat Notifikasi, Customer Service, AI, dan Blog Pusat.
- [x] Sembunyikan halaman instalasi/aktivasi/kuota dari sidebar tanpa memutus route deep-link yang masih diperlukan alur baru.
- [x] Verifikasi route baru dan absennya route legacy melalui `php artisan route:list --path=platform`.
- [x] Ulangi `PlatformPanelAuthedSmokeTest` dengan `TEST_DB_HOST=postgres`; lulus **6 test / 59 assertion**, termasuk guard resource legacy tidak terdaftar.

## 2026-12-13 — Domain & Website monitoring — DASH-01/ISO-01

- [x] Tambahkan ledger health domain pusat dengan status monitoring, unavailable, slow, DNS mismatch, HTTPS expired, dan normal.
- [x] Tambahkan probe DNS, TLS certificate, akses publik, HTTP status, dan response time dengan timeout yang dapat dikonfigurasi.
- [x] Jadwalkan `platform:domain-health-check` setiap 5 menit dan cegah eksekusi ganda melalui `withoutOverlapping`.
- [x] Terapkan ambang PRD: 24 jam untuk akses gagal, tiga probe lambat, dan dua probe sehat untuk pemulihan.
- [x] Tambahkan pengingat HTTPS H-30, H-7, dan H-1 ke inbox tenant secara idempoten; kanal eksternal tetap mengikuti consent environment.
- [x] Hubungkan insiden domain ke tiket sistem otomatis, reopen saat kambuh, dan close setelah pulih; creator otomatis boleh null.
- [x] Tampilkan hasil health sebagai kendala aktif pada tabel mitra dashboard dan pertahankan isolasi tenant di query server.
- [x] Tambahkan halaman sidebar `/platform/domain-website` berbasis ledger dengan filter status/jenis, detail HTTP/response, dan guard superadmin; `PlatformDomainWebsiteTest` lulus **2 test / 7 assertion**.
- [x] Arahkan pintasan Domain & Website di beranda langsung ke halaman baru; `PlatformOperationsConsoleTest` lulus **1 test / 1 assertion**.
- [x] Revalidasi console operasi penuh setelah shortcut baru; `PlatformOperationsConsoleTest` lulus **21 test / 142 assertion**.
- [x] Terapkan migrasi ke database development dan luluskan `PlatformDomainMonitoringTest` **3 test / 13 assertion**.
- [ ] Verifikasi domain nyata di staging dengan IP DNS yang disetujui, TLS, egress, dan notifikasi.
- [x] Rancang serta validasi fallback otomatis ke subdomain sehat dan pengalihan kembali setelah dua pemeriksaan sehat; guard host, status normal, freshness 10 menit, signed URL/API/Livewire/admin exclusion, dan anti-loop kanonisasi diuji lokal sesuai PRD.

## 2026-12-13 — Knowledge dan persona Live Chat — CHAT-01

- [x] Tambahkan agen pusat `platform_chat` dengan persona Khadim dan prompt versi aktif.
- [x] Tambahkan knowledge resmi default Pesantren.online yang idempotent, approved, diaudit, dan terisolasi di central.
- [x] Hubungkan seed persona/knowledge ke `DatabaseSeeder` tanpa mengubah korpus tenant.
- [x] Tambahkan maskot state-driven, typing indicator, status presence, animasi balasan, dan reduced-motion fallback.
- [x] Verifikasi lint, targeted feature test **5/59**, build frontend **801 modules**, dan acceptance browser Live Chat dengan provider aktif pada preview `18090`.
- [x] Verifikasi runtime/preview lokal dengan `CENTRAL_CHAT_OFFICIAL_KNOWLEDGE_ENABLED=true`: browser acceptance `/`, `/daftar`, `/chat` lulus, balasan AI tersimpan, dan pesan AI terbaru memiliki **1 source knowledge approved + 1 citation**. Staging/production tetap terbuka.
- [x] Verifikasi provider/worker lokal dan citation knowledge approved sudah dilakukan.
- [ ] Provider, worker, staging, production, dan approval release eksternal tetap terbuka.

## 2026-12-13 — Revalidasi dashboard AI tenant — DASH-01/CHAT-01

- `PlatformAiProviderHealthCollector` sekarang menyertakan `tenant_providers`, jumlah sehat, dan jumlah provider tenant pada snapshot AI platform; data berasal dari `last_health` yang ditulis scheduler/manual probe.
- Blade `platform-ai` menampilkan tabel health AI mandiri per mitra dan tetap fail-closed untuk `unknown`/belum diperiksa.
- Verifikasi Compose: `PlatformMetricsTest` **12 test / 52 assertion**, `PlatformOperationsConsoleTest` **20 test / 141 assertion**, lint PHP service, dan `docker compose ps` sehat.

## 2026-12-13 — Revalidasi PRD pada Docker lokal — DASH-01/CHAT-01/BLOG-03/04/ISO-01

- [x] Verifikasi `docker compose config --quiet`, health `app`/PostgreSQL/Redis, dan endpoint `/up` HTTP 200.
- [x] Jalankan smoke publik fresh **14 route × 2 viewport = 28 pemeriksaan**; HTTP 200, skip link/fokus `<main>` benar, dan tanpa console error.
- [x] Verifikasi `schedule:list --json` untuk metrics, AI tenant health, Chat lifecycle, maintenance, dan broadcast prune.
- [x] Verifikasi strict media runtime dengan override proses sementara: `clamscan=ready`, `ffprobe=ready`, tanpa mengubah `.env`.
- [x] Jalankan regresi container: `AiRuntimeSeparationTest`, `PlatformDefaultKnowledgeTest`, dan `CentralChatWidgetTest` lulus **13/103**.
- [x] Jalankan regresi `CentralChatTest`: **29/315** lulus untuk handoff, consent, isolasi knowledge, limiter, timeout/follow-up, assignment, dan kontrol operator.
- [x] Tambahkan dan lulus regresi end-to-end knowledge approved pada `CentralChatTest`: suite menjadi **30/325**, context gateway, audit summary, metadata message, dan citation publik terverifikasi.
- [x] Tandai snapshot health provider tenant yang melewati ambang 180 detik sebagai `stale`/`Kedaluwarsa`; `PlatformMetricsTest` lulus **13/54**.
- [x] Revalidasi terbaru `CentralBlogPublicTest` + `CentralMediaLibraryTest`: **54 test / 215 assertion** lulus untuk editor, media privat, quota, retry, scanner/durasi, embed, cover, galeri, autosave, dan isolasi tenant.
- [x] Revalidasi `PlatformOperationsConsoleTest`: **20/141** lulus untuk dashboard, agenda, maintenance, Chat queue, shortcut, heartbeat, support assignment, dan attachment isolation.
- [ ] Aktifkan dan buktikan provider/worker/delivery pada environment acceptance; staging, production, pilot, dan approval final aset visual tetap terbuka.
- [x] Perbaiki persistensi `Provider AI Tenant`: ubah status boolean dari `Select` ke `Toggle`, pertahankan API key terenkripsi saat edit kosong, dan luluskan `PlatformAiProviderConfigTest` **5/29**.
- [x] Validasi provider kompatibel lokal pada jalur Live Chat: `/v1/models` dan `/v1/chat/completions` berhasil dengan `hamdan-lite`; `CentralChatService` menghasilkan balasan, satu knowledge source approved, dan satu citation publik menggunakan runtime sementara tanpa menulis secret ke repository.
- [x] Smoke jalur HTTP Live Chat dengan cookie/token CSRF seperti browser: session consent, message, status `ai`, balasan AI, dan citation publik berhasil.
- [x] Acceptance Playwright Docker dengan provider lokal aktif: `/`, `/daftar`, `/chat` HTTP 200, widget/consent/message/balasan AI lulus, `errors=[]`.
- [x] Jalankan smoke publik ulang sesudah provider/worker aktif: **14 route × 2 viewport = 28** pemeriksaan HTTP 200, skip-link/fokus main benar, tanpa console error.
- [x] Aktifkan profile `workers` lokal dan perbaiki healthcheck berbasis command: scheduler, worker notifikasi/default, broadcast, dan AI berstatus `healthy`; `schedule:list` memuat seluruh cadence PRD.
- [x] Jalankan preflight `docker-compose.production.yml config --quiet` dengan placeholder proses untuk variable wajib; tidak ada referensi retired v2 pada compose/workflow deployment. Runtime production tetap belum dijalankan.
- [x] Verifikasi eksekusi scheduler lokal melalui log: `platform:heartbeat`, `platform:metrics-sample`, dan `platform:chat-sla-escalate` selesai pada tick berjalan; sample metric tersimpan.

## 2026-12-12 — Regresi final Blog/Media/RBAC — BLOG-01–04

- `CentralMediaLibraryTest` + `CentralBlogRbacTest` di PostgreSQL Compose lulus **36 test / 141 assertion**.
- Cakupan terbaru memasukkan akses Admin platform ke `RoleResource`, selain media quota/cleanup, scanning/duration, reference/cover/gallery, embed allowlist, retry, partial failure, dan tenant/host isolation.

## 2026-12-12 — Regression panel pusat setelah RBAC Blog — DASH-01/BLOG-01/02

- `PlatformPanelAuthedSmokeTest` + `PanelSmokeTest` lulus **10 test / 65 assertion**; seluruh resource/page platform tetap tidak 500, sidebar group lengkap, dan route Role pusat terdaftar.

## 2026-12-13 — Hardening hasil audit PRD module plan

- [x] Samakan domain aktivasi dengan instalasi manual melalui `PlatformTenantDomain`; domain utama tenant menjadi `[slug].pesantren.online`.
- [x] Kirim alasan penolakan pendaftaran melalui `PlatformInstitutionRejectionMail` dan tampilkan CTA login tenant setelah aktivasi.
- [x] Fail-closed Chat untuk percakapan tertutup dan knowledge resmi kosong/gagal; tambah command timeout handoff satu jam yang dijadwalkan setiap menit.
- [x] Gunakan `handoff_at` sebagai awal SLA statistik/eskalasi jika tersedia.
- [x] Perbaiki idempotency recipient WhatsApp maintenance, kontrak sukses WhatsApp/push, dan validasi audience broadcast di service boundary.
- [x] Verifikasi `PlatformInstitutionLeadTest` **8/50**, Chat hardening **3/9**, maintenance + broadcast + scheduler **13/128**, lint PHP, `git diff --check`, dan `docker compose config --quiet`.
- [x] Validasi ulang tiga fixture demo Chat dengan `APP_ENV=testing` agar helper tenant tanpa database fisik tidak terkena guard environment lokal; lulus **3/25**.
- [x] Queue/detail delivery MSG-01 dan acceptance browser lokal sudah selesai pada fixture disposable; [ ] provider eksternal, pilot nyata, staging, production, dan approval aset maskot.

## 2026-12-13 — Operasional delivery, knowledge, dan email aktivasi

- [x] Tambahkan penggantian email aktivasi ter-audit sebelum resend dan regresi email baru.
- [x] Expose owner/source type/audience pada Knowledge Resmi dan sediakan pembuatan revisi dari versi approved.
- [x] Tambahkan modal hasil delivery read-only untuk maintenance dan broadcast.
- [x] Pindahkan publish broadcast dan scheduler maintenance ke job queue `broadcast` dengan `tries=1`; verifikasi job menggunakan Queue fake.
- [x] Perjelas acknowledgement penerima broadcast dan ubah pratinjau inbox menjadi 100 pesan terbaru.
- [x] Jalankan regresi **33 test / 200 assertion** pada area pendaftaran, knowledge, panel, maintenance, dan broadcast; Blade cache dan lint lulus.
- [x] Tambahkan pagination/load-more transcript operator dengan komponen Livewire 50 pesan per batch dan guard akses pusat; `CentralChatTranscriptTest` lulus **1/4**.
- [x] Acceptance browser MSG-01 lokal sudah selesai; [ ] provider nyata, tenant pilot, staging, production, SOP, dan approval aset visual.
# 2026-12-15 — Verifikasi Live Chat lintas halaman

- [x] Reproduksi bug tombol tutup terintersep maskot pada browser.
- [x] Perbaiki stacking layer widget tanpa mengubah backend/API.
- [x] Tambahkan assertion regresi z-index pada `CentralChatWidgetTest`.
- [x] Tambahkan smoke runner Playwright untuk desktop/mobile, tombol tutup, `Escape`, full-page chat, maskot overlap, dan console error.
- [x] Build frontend dan verifikasi targeted widget test.
- [ ] Selesaikan full PHPUnit tanpa signal 9/OOM/timeout.
- [ ] Pulihkan dan verifikasi worker default serta worker broadcast lokal.
- [ ] Ulangi acceptance backend/API setelah resource Docker stabil.
- [ ] Verifikasi production compose dengan secret runtime yang disediakan melalui environment resmi, lalu acceptance staging/production. Jangan deploy sebelum gate ini terbukti.

## 2026-12-15 — Revalidasi lintas modul sebelum release

- [x] Stabilkan fixture `AkademikServiceTest` agar tidak meminta database tenant fisik dan verifikasi route memakai panel tenant aktual; lulus **4/16**.
- [x] Verifikasi alur pembalikan jurnal Akuntan dengan token CSRF seperti browser; lulus **5/33**.
- [x] Verifikasi ulang seluruh service Docker lokal setelah batch; seluruh service development berstatus healthy.
- [ ] Jalankan full PHPUnit tanpa signal 9/OOM/timeout dan catat suite yang benar-benar selesai.
- [ ] Ulangi smoke website/panel serta acceptance backend/API setelah full suite dan build terakhir.
- [ ] Commit dan push branch fitur setelah gate lokal lulus.
- [ ] Minta/terima keputusan eksplisit sebelum merge ke `main` atau deployment; production/pilot Asy-Syifaa tidak disentuh pada tahap ini.

## 2026-12-15 — Hardening tenant API setelah verifikasi release

- [x] Pastikan route API tema menginisialisasi tenant sebelum autentikasi Sanctum melalui middleware priority.
- [x] Reset konteks tenancy dan auth guard pada akhir request agar worker long-lived tidak membawa tenant/token ke request berikutnya.
- [x] Hapus middleware auth controller yang duplikat dan tambahkan `ThemeApiTest`; lulus **1/18 assertion**.
- [x] Bersihkan database tenant disposable khusus test dan pulihkan PostgreSQL lokal dari kondisi `/dev/shm` penuh; service kembali healthy.
- [ ] Ulangi smoke website/panel dan backend/API setelah perubahan terakhir.
- [ ] Jalankan full PHPUnit sampai memperoleh exit summary tanpa signal 9/OOM/timeout.
- [ ] Commit dan push branch fitur; merge `main`/deploy tetap menunggu persetujuan eksplisit dan seluruh gate eksternal.

## 2026-12-15 — Regresi targeted setelah hardening API

- [x] `ThemeApiTest` lulus **1/18 assertion** dengan cleanup database tenant disposable.
- [x] `PanelSmokeTest` lulus **9/20 assertion**.
- [x] `CentralChatWidgetTest` lulus **4/63 assertion**.
- [x] PostgreSQL kembali bersih: tidak ada database `tenanttheme-api-*`, tidak ada row `theme-api-*`, `/dev/shm` 1%, dan seluruh service lokal healthy.
- [ ] Ulangi smoke website/panel dan backend/API browser setelah perubahan terakhir.
- [ ] Jalankan full PHPUnit sampai exit summary tanpa signal 9/OOM/timeout.
- [ ] Commit dan push branch fitur setelah pemeriksaan final; deploy/merge tetap memerlukan keputusan eksplisit.

## 2026-12-15 — Koreksi akhir API group dan status release

- [x] Perluas `InitializeTenancyForApiRequests` ke middleware group `api`; resolver melewati endpoint publik dan hanya menginisialisasi tenant pada route dengan `auth:sanctum`.
- [x] Pastikan endpoint publik `/api/wilayah/provinces` tetap **HTTP 200** setelah hardening global.
- [x] Ulangi `ThemeApiTest`: **1/19**, `PanelSmokeTest`: **9/20**, dan `CentralChatWidgetTest`: **4/63**; service Docker lokal healthy.
- [x] Verifikasi middleware group/prioritas, lint PHP, `git diff --check`, dan `docker compose config --quiet`.
- [ ] Jalankan full PHPUnit hingga memperoleh exit summary stabil tanpa signal 9/OOM/timeout.
- [ ] Commit dan push branch fitur setelah pemeriksaan final lokal; merge `main`, staging/production, provider eksternal, pilot Asy-Syifaa, dan approval aset visual menunggu gate masing-masing.

## 2026-12-15 — Regresi batch setelah runner test diperbaiki

- [x] Perbaiki `scripts/test-local.ps1` agar memilih PHP dengan `pdo_sqlite` dan memakai password admin PostgreSQL lokal yang dapat dioverride.
- [x] Jalankan Unit: **161/463**.
- [x] Jalankan CMS/Media/Blog: **77/396**.
- [x] Jalankan Live Chat/Embed: **57/521**.
- [x] Jalankan autentikasi: **36/166**.
- [x] Jalankan domain dan isolasi tenant: **45/133**.
- [x] Jalankan platform/operasional: **138/917**.
- [ ] Jalankan batch AI dan modul tenant lain, lalu audit sisa Feature suite.
- [ ] Verifikasi production compose/health check dan deploy ke `main` setelah seluruh gate lokal yang relevan lulus.

## 2026-12-15 — Deploy live terverifikasi melalui edge HTTP

- [x] Push `f4d2b221` ke `origin/main` sebagai trigger deploy resmi.
- [x] Verifikasi landing production **200**, `/up` **200**, `/platform/login` **200**, dan `/api/wilayah/provinces` **200**.
- [x] Verifikasi behavioral probe central `GET /api/tenant/themes` **404 JSON** setelah rollout; 404 edge sementara saat restart pulih menjadi response aplikasi yang benar.
- [ ] Verifikasi langsung `git rev-parse` dan `docker compose ps` di VPS setelah akses SSH tersedia.
- [ ] Selesaikan batch AI tenant dan Feature suite yang belum mendapat exit summary; deploy live saat ini tidak menutup gate pengujian tersebut.
