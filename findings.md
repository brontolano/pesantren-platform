# Findings — Project MVP Pesantren.online

## Release verification follow-up — 15 Desember 2026

- Akar bug tombol tutup Live Chat sudah diperbaiki dengan menaikkan root widget di atas layer maskot; browser smoke sekarang lulus pada **66 pemeriksaan** lintas 33 route publik/modul dan dua viewport, tanpa console error.
- Jalur backend/API tidak menunjukkan regresi pada batch terpisah: Live Chat **21/167**, alur/isolasi tenant **37/340**, dan panel **22/120** semuanya lulus. Hasil ini lebih dapat ditindaklanjuti daripada menjalankan seluruh suite besar sekaligus.
- Semua container development yang diperlukan kembali `healthy`, termasuk worker default dan worker broadcast yang sebelumnya sempat tidak sehat saat suite penuh berjalan. Kondisi ini perlu dipantau lagi pada acceptance environment, bukan diasumsikan sama dengan production.
- Build frontend lulus dengan 862 module transformed. Config development dan config production berhasil diparse; config production hanya diuji dengan placeholder proses karena secret runtime resmi tidak tersedia di lokal. Tidak ada secret yang ditulis ke repository.
- Full PHPUnit masih terbuka sebagai gate karena proses suite besar sebelumnya mendapat signal 9 setelah test PanelTheme. Ini belum membuktikan kegagalan fungsional tertentu, tetapi juga belum boleh dianggap lulus.
- Branch fitur bersih dan telah didorong ke remote fitur; `main`, production, VPS, dan tenant pilot Asy-Syifaa tidak disentuh. Sebelum merge/release diperlukan full-suite yang stabil atau strategi batch CI, secret/runtime resmi, provider/delivery nyata, acceptance staging/production, dan approval pemilik produk.

## Batch tenant/platform follow-up — 15 Desember 2026

- Kegagalan HTTP 419 pada beberapa feature test bukan celah production: route mutasi memang dilindungi CSRF, sedangkan test lama tidak menyiapkan token. Fixture sekarang memakai `withTestingCsrfToken()`; regresi setelah perbaikan lulus dan middleware production tetap aktif.
- Kontrak test Provider AI Tenant masih memeriksa class Filament lama walaupun panel pusat sengaja tidak lagi mendaftarkan resource legacy. Assertion kini memverifikasi surface Theme 1 `/platform/platform-ai-provider-configs` sekaligus memastikan resource legacy tetap tidak terdaftar.
- Smoke tenant menemukan bug nyata pada `/admin/pusat-modul`: parameter `Tenant` terselesaikan ke namespace `App\\Filament\\Pages` sehingga `App\\Models\\Tenant` memicu `TypeError`. Import model eksplisit memperbaiki HTTP 500; smoke panel penuh lulus **220 assertion**.
- Boundary login custom tenant mengembalikan 404 secara benar untuk domain sistem yang belum terverifikasi. Fixture test diperbaiki menjadi domain sistem terverifikasi; perilaku guard tidak dilonggarkan.
- Kontrak warna lama mengharapkan `#0b8f63`, `#fffaf3`, dan permukaan gelap legacy. Tema 1 saat ini menggunakan brand `#075d47` serta token `var(--po-surface)`; test diperbarui untuk kontrak desain aktif dan build bawaan/eksternal kembali lulus.
- Sisa risiko tetap bersifat release gate: full suite 418 file belum selesai dalam satu run karena signal 9, environment/provider/delivery nyata, acceptance staging/production, dan pilot Asy-Syifaa belum dijalankan.

## Authenticated performance trace — 14 Desember 2026

- Performa yang terasa lambat tidak boleh disimpulkan dari satu laptop. Trace 30 route pada browser context baru membuktikan perbedaan runtime: preview PHP lokal berada pada median **2.533 ms** dan p95 **4.379 ms**, sedangkan Docker development berada pada median **1.033 ms** dan p95 **1.841 ms** pada kondisi uji saat ini.
- Perbandingan kandidat sebelum/sesudah di preview PHP tercatat **2.897 ms → 2.533 ms** untuk median dan **4.698 ms → 4.379 ms** untuk p95. Ini belum cukup untuk mengklaim persentase peningkatan karena kedua pengambilan terjadi pada waktu/cache yang berbeda dan belum memakai environment acceptance/staging yang sama.
- Rata-rata resource tetap sekitar **14 request** per route; pengurangan beban utama berasal dari isolasi CSS panel, font lokal, prefetch navigasi, cache badge/schema, dan optimasi query Pendaftaran yang telah dicatat sebelumnya. Trace tidak menemukan page/console error.
- Kesimpulan release: localhost Docker bukan bukti SLA production. Acceptance staging dengan konfigurasi nyata, perangkat/jaringan representatif, dan baseline before/after yang berpasangan masih diperlukan.
- Status checklist saat ini adalah **113/119 selesai (95,0%)**. Angka 77/81 yang muncul di catatan historis tidak lagi mewakili branch terbaru; enam item terbuka sudah dipisahkan antara keputusan/baseline acceptance dan gate eksternal.

## Mobile table/card hardening — 14 Desember 2026

- Sisa tabel yang masih berpotensi terasa berat di ponsel bukan semata masalah server: tabel AI Platform, storage Server, dan Knowledge Resmi mempertahankan lebar minimum desktop. Sekarang baris berisi berubah menjadi kartu berlabel melalui `data-label`, sehingga tidak memaksa scroll horizontal.
- Acceptance 390×844 memeriksa dua hal yang sebelumnya belum menjadi kontrak runner: `document/body.scrollWidth` tidak boleh melebihi viewport, dan setiap tabel berisi harus memiliki label kartu. Lima route pusat lulus tanpa page/console error.
- Sweep penuh menemukan cascade global `.platform-table` yang mengembalikan `min-width: 720px` setelah aturan kartu Dashboard. Override akhir dan `data-label` pada Dashboard/Registry/Pendaftaran menutup celah itu; **30 route desktop + 30 route mobile** kini lulus tanpa overflow maupun page/console error.
- Perubahan ini menjaga kontrak desktop dan tidak mengubah query, tenancy, otorisasi, provider AI, atau data tenant. Bukti lokalnya adalah build **862 module**, regresi **22 test / 120 assertion**, dan screenshot smoke yang menunjukkan empty state Pendaftaran tetap rapi.
- Performa yang terasa berat masih perlu dibaca berdasarkan environment: browser smoke lokal membuktikan tidak ada layout overflow, tetapi durasi Docker Desktop/bind-mount Windows bukan SLA production. Staging dan production belum diverifikasi.

## Release candidate: isolasi asset panel — 14 Desember 2026

- Beban panel sebelumnya bukan hanya PHP/Docker: `resources/js/app.js` mengimpor `app.css`, sementara `app.css` juga memuat token, utilitas, dan gaya website publik. Karena itu dashboard ikut mengunduh sekitar **188,1 KiB** CSS sebelum kompresi pada build terakhir.
- State kosong yang tampak terpotong bukan masalah data. Penyebab tambahannya adalah markup state dibuat terpisah di beberapa halaman; helper `PlatformState.vue` sekarang menyatukan ukuran, spacing, ikon, status aksesibel, dan action recovery untuk Theme 1.
- Perbaikannya dibuat tanpa mengubah kontrak halaman tenant/website: `app.js` sekarang hanya menjadi bootstrap Inertia; `app.blade.php` memilih `platform-base.css` untuk `/platform` dan `app.css` untuk route non-panel. `platform.css` dan CSS modul tetap dimuat sesuai route.
- Build lulus **862 module**. Asset fondasi panel sekitar **8,5 KiB** sebelum kompresi dan **1,2 KiB gzip**, sehingga beban CSS global yang tidak dibutuhkan panel tidak lagi ikut first paint. Pengukuran waktu terautentikasi tetap diperlukan sebelum menyatakan persentase peningkatan.
- Risiko yang masih perlu diuji: navigasi dari panel ke surface non-panel melalui full reload, browser cache lama, dan kemungkinan komponen vendor yang diam-diam mengandalkan preflight Tailwind global. Pemeriksaan browser localhost dan build menjadi gate sebelum merge ke `main`.
- Empty state Pendaftaran kini memiliki blok copy terpisah, `role=status`, `aria-live`, layout terpusat, dan visual ringan. Bila pengguna masih melihat teks polos, itu mengarah ke asset build/cache browser lama, bukan data pendaftaran.
- Browser login lokal setelah build tidak lagi menemukan `fonts.bunny.net`; `auth-login` memuat font Plus Jakarta Sans dari asset lokal. Smoke panel lulus **16 test / 63 assertion**.
- Preview uji disposable berhasil login dan sweep **29 route panel terautentikasi** tanpa error render maupun console; navigasi mobile membuka/menutup dengan ARIA dan restore focus. Ini membuktikan route/shell lokal; acceptance staging tetap terpisah.
- Setelah helper state diterapkan, browser smoke terautentikasi menguji Pendaftaran, Blog Pusat, dan Live Chat Pusat pada database uji disposable. Tiga halaman HTTP 200, shell hydrate, screenshot state kosong tampil utuh, dan console/page error kosong. Akun dan server preview hanya digunakan lokal lalu dihentikan.
- Klaim trace kini memiliki bukti yang dapat diulang melalui `PLATFORM_BROWSER_TRACE=1`: browser context baru, durasi navigasi, dan daftar path asset ditulis tanpa kredensial. Run 29 route lulus; baseline full reload preview PHP built-in **2,0–8,0 detik** dengan median sekitar **2,9 detik**. Pengukuran Docker `8000`, staging, dan production tetap perlu dipisahkan karena runtime berbeda.
- Release candidate berada di `codex/release-ready-2026-12-14`; `origin/main` tidak berubah. Ini membuktikan jalur version control, bukan persetujuan merge atau health production.
- Gate sebelum merge/main: secret/environment production nyata, staging, provider/worker/delivery eksternal, pilot terisolasi, dan approval aset/produk.

## Audit implementasi dan navigasi Theme 1 — 14 Desember 2026

- Frontend audit menemukan tautan internal pada Dashboard/Mitra/Pendaftaran yang masih berupa anchor biasa. Ini berpotensi memicu bootstrap Laravel penuh saat berpindah halaman. Tautan utama sudah dipindahkan ke `Link` Inertia + prefetch hover.
- CSS page-level sebelumnya dipilih lewat `request()->is(...)` pada HTML awal. Saat navigasi SPA, halaman baru bisa tidak membawa stylesheet modulnya. Komponen Platform sekarang mengimpor CSS modul masing-masing agar style ikut chunk halaman dan tetap tersedia setelah navigasi Inertia.
- Topbar Customer Service sebelumnya selalu terlihat meskipun sidebar sudah difilter capability. Sekarang tombol mengikuti item navigasi Chat yang dikirim server-side; backend tetap menjadi pengaman utama.
- Empty state Pendaftaran sudah benar secara data dan visual: kondisi tanpa data memakai `Belum ada pengajuan`, sedangkan filter kosong memakai `Pengajuan tidak ditemukan`.
- Performa localhost belum dapat dinyatakan dalam persentase: Docker Desktop + bind-mount Windows + mode debug/development dan cold start masih menjadi faktor. Test fitur Pendaftaran lulus **3 test / 33 assertion** dan build lulus; pengukuran network trace authenticated sebelum/sesudah masih diperlukan.
- Audit produk menemukan gap yang memerlukan keputusan/lingkungan, bukan patch UI: `WFL-03/TEN-07`, `TEN-04`, `OPS-01/PIL-01/PIL-02`, `OPS-02/WFL-06`, `COM-03/04`, serta `DON-01..06`.

## Empty state dan overhead development — 14 Desember 2026

- Screenshot sebelumnya disebabkan selector CSS singular (`.platform-lead-empty`) yang tidak pernah cocok dengan komponen plural (`.platform-leads-empty`), bukan kerusakan data. Selector sudah diperbaiki dan browser localhost memverifikasi layout terpusat.
- Overhead lokal tidak hanya berasal dari laptop: Docker Desktop + bind-mount Windows + pemeriksaan OPcache setiap request adalah faktor utama. `revalidate_freq=1` sekarang membatasi pemeriksaan menjadi paling banyak sekali per detik tanpa mematikan deteksi perubahan kode.
- Cache metadata tabel Chat selama satu menit mengurangi query skema berulang pada semua halaman `/platform`. Cache ini tidak mengubah isolasi tenant atau otorisasi.
- Container aplikasi dibangun ulang secara lokal dan kembali healthy. Tidak ada database yang dihapus, VPS, production, atau tenant aktif yang disentuh.

## Pendaftaran dan performa navigasi — 14 Desember 2026

- Masalah visual pada kondisi tanpa data diperbaiki: halaman tidak lagi memakai pesan “Pengajuan tidak ditemukan” ketika memang belum ada pengajuan; pesan tersebut dipertahankan untuk pencarian/filter yang tidak menghasilkan baris.
- Beban halaman dipangkas melalui proyeksi kolom, eager-load petugas yang lebih sempit, satu agregasi ringkasan status, dan indeks `platform_leads_status_created_index` pada `status, created_at`.
- Prefetch hover pada navigasi Inertia mengurangi waktu tunggu yang terasa saat pengguna berpindah antarhalaman. Cache badge handoff hanya 5 detik sehingga indikator tetap cukup segar tanpa query berulang.
- Local evidence: suite Pendaftaran **3/33**, smoke panel **7/43**, build Vite **859 module**, migrasi dan lint lulus, serta browser localhost memverifikasi tampilan. Tidak ada commit, push, deploy, VPS, atau tenant lama yang disentuh.
- Diagnosis awal: lambatnya localhost bukan semata-mata laptop; bind-mount filesystem Windows, Docker Desktop, Laravel debug/dev bootstrap, dan cold start ikut berpengaruh. Belum ada pengukuran authenticated page sebelum/sesudah yang cukup untuk menyatakan persentase peningkatan.
- Sampel warm request terbaru setelah build: `/up` **731–877 ms** dan `/platform/login` **655–681 ms** pada tiga pengulangan. Angka ini membantu baseline localhost saja; halaman panel terautentikasi tetap perlu network trace terpisah.
- Font eksternal terdeteksi sebagai beban first paint yang tidak perlu pada panel. `app.css` sekarang memakai Plus Jakarta Sans dari `node_modules`, dan asset build terverifikasi tidak lagi memiliki `fonts.googleapis.com`; ini mengurangi ketergantungan jaringan, meski ukuran CSS utama menjadi sekitar **183,7 KiB** sebelum kompresi.
- Gap visual pada daftar Pendaftaran juga teridentifikasi: selector page sudah ada, tetapi styling tabel/baris belum lengkap. CSS sekarang menambahkan hierarchy data dan mode kartu mobile berlabel; ini menyelesaikan irisan `REG-01` pada halaman yang sedang diuji, tetapi belum menjadi sistem mobile universal untuk semua modul.
- Dashboard dan Registry Mitra kini ikut memiliki mode kartu pada breakpoint kecil. Provider AI Tenant, akses, Domain & Website, dan Statistik Respons CS sekarang juga memiliki pass kartu mobile berlabel sesuai struktur kolom masing-masing; universalitas untuk tabel modul lain masih menjadi pekerjaan tersisa.
- Statistik Respons memiliki selector CSS lama yang menargetkan `.platform-response-table`, sementara template belum memasang class tersebut. Class kini dipasang pada dua kartu tabel sehingga aturan desktop/mobile benar-benar aktif; ekspor CSV/PDF sengaja tetap berupa anchor download dan navigasi Live Chat memakai Inertia.
- Revalidasi terbaru tidak menemukan regresi alur Pendaftaran: filter status, proses review, accept/reject, dan penolakan akses tenant tetap lulus **3/33**.

## Preflight deployment compose — 14 Desember 2026

- Pemeriksaan langsung tanpa environment deployment menghasilkan kegagalan yang tepat karena `DB_PASSWORD` dan `MINIO_ROOT_PASSWORD` wajib diisi; tidak ada secret yang dibaca atau ditulis.
- Pemeriksaan struktur diulang dengan placeholder proses sementara untuk variable wajib dan `docker compose -f docker-compose.production.yml config --quiet` lulus. Ini hanya memvalidasi interpolasi/struktur Compose; health check production, secret manager, domain/TLS, egress, dan deploy tetap belum dilakukan.
- Runtime development tetap sehat: delapan service Compose (`app`, PostgreSQL, Redis, scheduler, worker, worker-ai, worker-broadcast, dan `clamav-updater`) berstatus healthy; `/up`, `/`, `/chat`, dan `/platform/login` mengembalikan HTTP 200.

## Audit route pusat Theme 1 — 14 Desember 2026

- `php artisan route:list --path=platform --json` memuat **104 route pusat** setelah URI tenant `admin/*` dipisahkan dari filter substring.
- Hanya **5 action** pusat yang masih memakai Filament: login, logout, password reset request/reset, dan profile. Seluruh route operasional dashboard, Mitra, Pendaftaran, Domain, Server, AI, Knowledge, Chat, Blog, Media, Notifikasi, Pendampingan, akses, dan statistik memakai controller `App\Http\Controllers\Platform\*`.
- Ini sesuai batas migrasi: Filament dipertahankan hanya untuk auth/profile/password reset dan panel tenant, bukan sebagai surface operasional Theme 1.
- Regresi terbaru `CentralBlogRbacTest` + `PlatformPanelAuthedSmokeTest` lulus **11 test / 78 assertion**. Verifikasi ini mengunci bahwa `/platform/roles` memakai `PlatformAccessController` + Inertia/Vue, bukan registrasi `RoleResource` pada panel pusat, sekaligus mengunci toggle sidebar dan pelepasan UI Filament operasional.

## Verifikasi media runtime development — 14 Desember 2026

- Stack lokal tetap sehat: delapan service Compose berstatus `healthy`; `/up`, `/`, `/chat`, dan `/platform/login` mengembalikan HTTP 200. `platform:chat-runtime-check --strict` melaporkan Live Chat pusat dan AI pusat aktif.
- `platform:media-runtime-check --strict` pada konfigurasi default lokal berhenti dengan status `disabled`, sesuai fail-closed policy. Saat dijalankan dengan override proses sementara `CENTRAL_MEDIA_SCANNER=clamav` dan `CENTRAL_MEDIA_METADATA_DRIVER=ffprobe`, pemeriksaan lulus: ClamAV `ready` dan ffprobe `ready`. Tidak ada `.env`, secret, atau environment eksternal yang diubah.

## Penyelarasan dokumentasi arsitektur UI — 14 Desember 2026

- PRD Redesign, PRD Dashboard, Project MVP, `TEAM-CONTEXT.md`, dan panduan development telah diperbarui agar `/platform` secara eksplisit memakai shell Theme 1 custom Inertia/Vue. Filament tetap disebut hanya pada batas auth/profile/password reset pusat yang belum dimigrasikan dan panel tenant.
- Referensi dashboard lama pada `app/Filament/Pages`, widget, dan resource tidak lagi ditulis sebagai surface operasional utama; rujukan implementasi diarahkan ke `Platform*Controller`, `PlatformAppLayout.vue`, dan `resources/js/Pages/Platform`.
- `THEME-01-RUANG-KENDALI.md` dan `RESEARCH-PANEL-ADMIN-SAAS.md` juga telah diselaraskan: rekomendasi awal Filament diberi konteks historis, sedangkan keputusan aktif A menetapkan Inertia + Vue untuk panel pusat dan Filament hanya untuk tenant/bridge yang tersisa.
- PRD Dashboard juga telah diperbaiki agar link sumber mengarah ke `Platform*Controller`/halaman Vue aktif; form Blog dan `SupportDesk` Filament ditandai sebagai baseline/bridge, bukan surface pusat saat ini.

## Revalidasi pilot sintetis Chat — 14 Desember 2026

- Suite `CentralChatTest` + `TenantAiChatIsolationTest` + `CentralChatWidgetTest` lulus **41 test / 400 assertion** dalam Compose PostgreSQL, durasi 409,23 detik.
- Cakupan meliputi handoff pusat → demo dengan token opaque sekali pakai, consent dan redaksi PII, knowledge approved/citation, rate limit/timeout/follow-up, operator claim/reply/return-to-AI, penolakan host tenant, isolasi tenant A ke domain B untuk Chat/Tanya Ustadz/rating/export, serta widget OFF/ON, Lottie, drag, roaming, dan reduced-motion.
- Fixture tenant dan data uji bersifat disposable; tidak ada Asy-Syifaa, tenant VPS, staging, production, provider eksternal, atau kanal delivery yang disentuh.

## Release check lokal — 14 Desember 2026

- `npm run build` berhasil dengan **859 module transformed** dalam 1m11s.
- `docker compose config --quiet` berhasil tanpa mengubah `.env`, secret, atau deployment.
- Build dan konfigurasi Compose ini hanya menjadi bukti review lokal, bukan bukti release staging/production.

## Audit worktree dan checklist — 14 Desember 2026

- `git diff --check` seluruh worktree tidak menemukan error whitespace; output hanya memberi warning normal tentang normalisasi CRLF/LF pada beberapa file.
- Catatan audit lama menyebut **77/81**; itu adalah snapshot historis. Hitungan branch terbaru adalah **113/119**, dengan 6 item terbuka yang sudah dirinci di `task_plan.md`.

## Audit aset maskot runtime — 14 Desember 2026

- `khadim-actions-frames.json` memiliki canvas 312×312, 60 fps, 348 frame, 41 asset path; pemeriksaan path menemukan **0 missing** dan **0 duplicate**.
- `python tools/validate_khadim_assets.py` lulus: **40 frame aktif + atlas actions tervalidasi, semua transparan dan tidak terpotong**.
- Contact sheet/PNG legacy yang masih menyimpan halo merah tidak direferensikan manifest runtime. Aset aktif memakai frame `*-clean.png` dan `khadim-actions-clean.png`; approval visual final tetap menjadi keputusan pemilik produk.

## Kontrak interaksi sidebar dan mascot — 14 Desember 2026

- Toggle desktop pada `PlatformAppLayout.vue` menyimpan state collapse/expand di `localStorage` secara fail-safe, memperbarui `aria-expanded`/label, menyediakan skip-link focus yang terlihat, dan tetap dipisahkan dari drawer mobile yang memiliki focus trap.
- Mascot pada Live Chat memakai Lottie `khadim-actions-frames.json` dengan fallback `mascot-ai.png`, drag berbasis pointer capture, keyboard movement, roaming saat idle, respons saat mengetik, dan penempatan ulang untuk menghindari panel/bubble. Halaman chat penuh tidak merender bubble.
- Customer Service pada mobile kini berpindah ke satu surface per waktu, memiliki tombol kembali yang fokusnya dipulihkan, dan thread tidak memaksa scroll ketika operator sedang membaca riwayat lama.
- Kontrak `CentralChatWidgetTest` + `PlatformPanelAuthedSmokeTest` + `PlatformCustomerServiceUiTest` lulus **14 test / 127 assertion**; `npm run build` lulus **859 module**. Browser localhost membuktikan tombol collapse/expand dan state `Lebarkan sidebar` tetap tersimpan setelah reload. Belum ada klaim acceptance staging/production atau uji semua kombinasi browser/touch.

## Theme 1 — Panel pusat tanpa registrasi UI Filament legacy — 14 Desember 2026

- Audit route menunjukkan nama route lama `filament.admin.*` masih dipertahankan hanya sebagai alias kompatibilitas; action aktualnya adalah controller `Platform\*Controller`, bukan page/resource Filament.
- Registrasi resource, widget, dan page operasional pusat dicabut dari `AdminPanelProvider`. Auth/profile/password reset tetap menggunakan Filament karena belum memiliki surface pengganti dan bukan bagian dari UI operasional; panel tenant juga tidak diubah.
- `SuaraPasar` tidak lagi didaftarkan melalui `AIServiceProvider`; class dan telemetry agregat tetap dipertahankan sebagai bridge agar fungsi riset tidak hilang. Karena tidak ada route/page registration, ia bukan surface user-facing Theme 1 maupun UI Filament pusat.
- Smoke panel lulus **6 test / 37 assertion**. Regresi lintas dashboard, akses, Blog, media upload, instalasi, dan aktivasi lulus **31 test / 200 assertion**; `AiResearchTelemetryTest` + smoke panel lulus **14 test / 90 assertion**. Test dashboard lama yang memaksa Livewire `PlatformOverview` pada route pusat diarahkan ke props Inertia `Platform/Dashboard`; test aktivasi modul memakai helper CSRF agar menguji route web production secara benar.
- Gate eksternal tetap tidak berubah: pilot/staging/production, provider/worker/delivery nyata, domain/TLS/egress, dan approval aset visual belum dijalankan.

## Theme 1 — Upload media gagal dan lifecycle publikasi Blog — 14 Desember 2026

- Uploader custom pada editor Blog dan Pustaka Media sebelumnya hanya menampilkan `Mengunggah…` dan pesan error; sekarang memakai `XMLHttpRequest` terukur sehingga progress persentase, `progress`, dan tombol `Coba lagi` tersedia tanpa mengubah endpoint validasi server.
- Riwayat `CentralMediaUploadAttempt` sekarang dirender melalui `PlatformMediaUploadAttemptController` + `MediaUploadAttempts.vue` pada `/platform/central-media-upload-attempts`. Daftar menyaring status failed/rejected/exhausted/expired, retry tetap melewati `CentralMediaLibrary`, dan akun tenant ditolak sebelum membaca data pusat.
- Aksi `Batalkan jadwal` dan `Tarik publikasi` ditambahkan ke controller/editor Blog. Keduanya menghapus referensi versi publik, mempertahankan isi sebagai draf, dan merekam event revisi `schedule_cancelled`/`withdrawn`.
- Registrasi `CentralMediaUploadAttemptResource` dan page `KelolaKuotaPenyimpanan` dihapus dari `AdminPanelProvider`; class lama dan resource lain yang masih diperlukan test/kompatibilitas tidak dianggap sebagai UI resmi Theme 1.
- Bukti: `PlatformMediaUploadAttemptsTest` **3 test / 20 assertion**, `PlatformBlogTest` **7 test / 79 assertion**, build Vite **859 module**, dan `PlatformPanelAuthedSmokeTest` lulus **6 test / 51 assertion**. Smoke panel awal menemukan satu ekspektasi test lama yang mencari label Filament di HTML; assertion sudah diarahkan ke props Inertia/navigasi Theme 1.

## Theme 1 — Manajemen akses pusat — 14 Desember 2026

- `/platform/users` dan `/platform/roles` sekarang menjadi surface Inertia/Vue Theme 1 dari blank. Pengguna pusat dapat dicari/difilter, dibuat, diedit, diberi beberapa role, atau dihapus; role dapat dibuat/diedit dengan permission terkelompok dan jumlah pengguna.
- Guard controller membedakan user pusat (`tenant_id === null`) dari akun tenant dan memeriksa `manage_users`/`manage_roles` di server. Role sistem tenant tidak ditawarkan pada editor pusat; `super_admin` tidak dapat dihapus. Aksi hapus role yang masih dipakai ditolak agar tidak memutus akses aktif.
- `UserResource` dan `RoleResource` Filament tidak lagi didaftarkan di `AdminPanelProvider` sebagai surface user-facing. Class lama tetap dipertahankan sebagai bridge sampai seluruh dependensi kompatibilitas selesai diaudit.
- `PlatformAccessUiTest` lulus **3 test / 54 assertion**, `route:list` lulus, `npm run build` lulus **856 module**, dan browser lokal memverifikasi halaman `Peran & Izin` beserta shell/toggle sidebar. Akun browser disposable sudah dihapus.
- Risiko terbuka: acceptance multi-role pada browser, approval matriks permission non-superadmin, serta migrasi surface internal Filament lain belum menjadi bukti staging/production. Tidak ada perubahan VPS, pilot Asy-Syifaa, tenant lama, commit, push, atau deploy.

## Theme 1 — Wizard Instalasi Tenant — 14 Desember 2026

- `/platform/instalasi-tenant` sekarang menjadi surface Inertia/Vue Theme 1 dari blank dengan empat tahap: identitas/admin awal, domain, profil awal, dan konfirmasi. Halaman memuat CSS entry khusus melalui `app.blade.php`; tanpa wiring ini layout kembali menjadi teks tanpa grid/card.
- `PlatformTenantInstallationService` mengorkestrasi `Tenant::create`, domain subdomain/website/sistem, `TenantProvisioner`, profil awal opsional, `TenantHealthCheck`, audit tenant, dan riwayat lokasi. Password admin ditampilkan hanya pada hasil redirect satu kali; submit nyata belum dijalankan pada acceptance agar tidak membuat tenant/database tanpa persetujuan.
- Guard controller membatasi GET/POST pada `super_admin` pusat. Slug dicadangkan/unik, domain dicek terhadap registry pusat dan tidak boleh sama satu sama lain, koordinat/warna divalidasi server-side. Page Filament lama `InstalasiTenant` tidak lagi didaftarkan di `AdminPanelProvider`; class bridge tetap ada untuk kompatibilitas.
- `PlatformTenantInstallationUiTest` + `InstalasiTenantPageTest` lulus **4 test / 20 assertion**, `route:list` menampilkan dua route Theme 1, `npm run build` lulus **851 module**, dan browser lokal memverifikasi wizard ter-styled serta open/close drawer sidebar. Akun browser uji sudah dihapus.
- Risiko terbuka: instalasi gagal setelah row tenant dibuat belum memiliki alur repair khusus; sebelum pilot perlu keputusan apakah retry harus memakai repair/idempotent continuation. Pilot Asy-Syifaa, tenant lama, staging, dan production tetap tidak disentuh.

## Theme 1 — Hardening drawer mobile dan status Server — 14 Desember 2026

- `PlatformAppLayout` sekarang mengelola siklus drawer mobile secara eksplisit: fokus dipindah ke tombol tutup saat drawer dibuka, Tab tetap berada di dalam drawer, Escape/overlay/link menutupnya, fokus kembali ke tombol pembuka, dan scroll halaman dikembalikan setelah close/unmount. CSS memberi `visibility` dan `pointer-events` yang fail-closed pada drawer tertutup serta target sentuh minimal 44px.
- `Server.vue` tidak lagi mengembalikan `ok` ketika kumpulan status kosong; keadaan tersebut ditampilkan sebagai `Belum ada data` dan tidak dianggap sehat. Snapshot dengan layanan terukur tetap menampilkan status per komponen seperti sebelumnya.
- Dashboard Inertia `/platform` sekarang menolak operator pusat yang hanya memiliki capability panel dan tidak mengirim snapshot lintas-mitra kepada mereka. `PlatformNavigation` juga hanya mengirim item yang sesuai capability Chat, Knowledge, Blog, dan Broadcast; tautan footer legacy ikut disembunyikan dari operator; route server-side tetap menjadi otoritas.
- Widget overview yang masih memakai Blade kini membangun link detail melalui route `filament.admin.resources.tenants.view` secara langsung, sehingga migrasi detail Theme 1 tidak lagi gagal karena helper `TenantResource::getUrl('view')` yang mengharuskan parameter Filament lama.
- Regresi terarah Server dan boundary dashboard lulus **3 test / 21 assertion** dan `npm run build` lulus **849 module**. Acceptance browser lokal mengonfirmasi toggle desktop; akun uji sementara sudah dihapus. Mobile drawer sudah diverifikasi melalui kontrak source/build, sementara acceptance visual viewport kecil penuh tetap menjadi bagian checklist browser berikutnya.

## Theme 1 — Pengaturan Kuota Pustaka Media Pusat — 14 Desember 2026

- `/platform/central-media-settings` sekarang memakai `PlatformMediaSettingsController` + `MediaSettings.vue`, bukan page Filament. Akses GET/PATCH dibatasi server-side ke `super_admin` pusat; akun tenant dan operator/editor pusat ditolak.
- Halaman menampilkan quota aktif, pemakaian disk pusat, sisa kapasitas, persentase, batas file, retensi orphan, dan status `Belum ada data` ketika pengukuran gagal. Pesan UI menegaskan perubahan kuota aplikasi tidak melakukan upgrade server otomatis; upload penuh tetap mengarahkan SOP upgrade tier.
- `PlatformMediaStorageSettings` dikeluarkan dari `AdminPanelProvider` agar nama route tidak berkonflik dan surface lama tidak mengambil alih. Class lama sengaja dipertahankan sebagai bridge untuk kontrak RBAC/test yang belum seluruhnya dimigrasikan.
- `PlatformMediaSettingsUiTest` lulus **3 test / 23 assertion**. `npm run build` lulus **849 module**. Acceptance browser lokal mengonfirmasi render desktop/mobile, progress kapasitas, drawer/sidebar, dan `console_errors=[]`. CSS baru wajib didaftarkan di `vite.config.js`; tanpa entry manifest, container akan 500 saat `@vite` memuat halaman.
- Akun audit browser lokal sudah dihapus setelah pemeriksaan. Tidak ada perubahan production, VPS, Asy-Syifaa, tenant lama, commit, atau push.

## Theme 1 — Aktivasi Modul Tenant dan toggle sidebar — 14 Desember 2026

- Route `/platform/aktivasi-modul-tenant` dan `/platform/tenants/{tenant}/modules` memakai controller/service + Inertia/Vue Theme 1 dari blank. Katalog modul dibagi menjadi core, released, dan development; server hanya menerima perubahan modul released, mempertahankan `installed_at`, dan mencatat sinkronisasi melalui audit.
- Akses aktivasi tetap central superadmin. Nilai modul core/development tidak dapat diubah dari request meskipun payload dimanipulasi; tenant user tidak dapat membuka halaman atau menyimpan perubahan.
- `PlatformTenantModuleActivationUiTest` lulus **4 test / 36 assertion**. `npm run build` lulus **847 module**. Route Filament user-facing aktivasi dikeluarkan dari registrasi; class lama dipertahankan hanya sebagai bridge kompatibilitas.
- `PlatformAppLayout` kini mendukung collapse/expand desktop dengan ukuran sidebar 264px/82px, label dan `aria-expanded` yang konsisten, preferensi browser setelah reload, serta drawer mobile yang tetap aktif. Browser acceptance lokal mengonfirmasi state expanded/collapsed, persistensi, dan fallback viewport 699px tanpa console error.
- Smoke gabungan masih memuat ekspektasi lama untuk sidebar Filament dan route resource `/platform/users`; dua kegagalan tersebut tidak berasal dari toggle baru. Nama route kompatibilitas AI yang tertinggal juga sudah diselaraskan menjadi `filament.admin.pages.ai-platform`.

## Theme 1 — Editor Mitra create/edit — 14 Desember 2026

- Route `/platform/tenants/create` dan `/platform/tenants/{tenant}/edit` sekarang memakai controller + Inertia/Vue `TenantEditor` dari blank. Route `create/edit` Filament lama tidak lagi didaftarkan pada `TenantResource`; resource dan page lama tetap ada hanya sebagai bridge kompatibilitas action/test yang belum dimigrasikan.
- `PlatformTenantManagementService` mempertahankan kontrak `TenantProvisioner`, audit perubahan, status-derived `is_active`, dan riwayat lokasi. Saat domain diganti, domain lama dari tipe yang sama dihapus sebelum mapping baru disimpan agar registry tidak meninggalkan orphan.
- Browser audit lokal pada create/edit menemukan `.platform-app=1`, selector `.fi-sidebar/.fi-layout/.fi-main=0`, dan `console_errors=[]`. Detail Mitra kini menyediakan `Edit profil` serta menampilkan kredensial admin hanya sekali setelah create.
- `PlatformTenantsTest` penuh lulus **6 test / 87 assertion**; build Vite lulus **845 module**; lint controller/service/resource dan `git diff --check` lulus. Ini bukti localhost saja; tidak menyentuh Asy-Syifaa, tenant lama, VPS, staging, production, commit, atau push.

## Theme 1 — Audit browser dan login panel — 14 Desember 2026

- Route pusat yang sudah bermigrasi dan diuji dengan browser lokal merender shell `.platform-app` dari blank, tanpa `.fi-sidebar`, `.fi-layout`, atau `.fi-main`; halaman create/editor yang diuji juga tetap berada pada shell baru.
- Tidak ada console error pada smoke authenticated desktop/mobile. Status ini hanya membuktikan localhost; belum menjadi acceptance staging, production, atau pilot Asy-Syifaa.
- Login sempat mengirim submit native ke `/platform/login` dan menerima 405 karena output `@vite` menjadi elemen root pertama Livewire. View kini memiliki satu root `platform-login-root`; submit authenticated berhasil dan `PanelSmokeTest` lulus **9/19**.
- Akun audit lokal disposable dibuat hanya untuk browser smoke dan sudah dihapus setelah pemeriksaan. Tidak ada kredensial audit yang ditulis ke source, `.env`, log, atau Git.

## Theme 1 — Provider AI Tenant — 14 Desember 2026

- Route user-facing `/platform/platform-ai-provider-configs`, create, edit, dan health sekarang memakai controller + Inertia/Vue Theme 1 dari blank. Resource Filament lama tetap tersedia untuk kompatibilitas test/action, tetapi tidak lagi menjadi route create/edit.
- Workspace baru memisahkan daftar registry dan editor koneksi: pesantren, endpoint OpenAI-compatible, API key, model per tier, status aktif, dan health. API key hanya ditampilkan sebagai status tersimpan; field rahasia tidak pernah dipetakan ke props Inertia.
- Update tanpa API key mempertahankan key terenkripsi yang sudah ada. Endpoint tetap divalidasi melalui `AiProviderEndpointPolicy`, konfigurasi tenant unik ditegakkan di server, dan tenant user ditolak dengan 403.
- `PlatformAiProviderConfigTest` lulus **8 test / 63 assertion**. Build Vite lulus **841 module**. Verifikasi ini masih lokal; provider eksternal, worker, staging, production, dan pilot Asy-Syifaa tetap belum disentuh.

## Theme 1 — Statistik Respons Customer Service — 14 Desember 2026

- Route `/platform/statistik-respons-cs` sekarang memakai controller + Inertia/Vue Theme 1 dari blank. Service `CentralChatResponseStatistics` tetap menjadi sumber tunggal metrik; page Filament lama dikeluarkan dari registrasi panel agar tidak mengambil alih route.
- Laporan baru menampilkan periode bulan, lima ringkasan metrik, tren harian, perbandingan Admin CS, tabel aksesibel, filter bulan, dan ekspor CSV/PDF. Tautan statistik ditambahkan dari workspace Live Chat Pusat.
- Guard tetap memakai `CentralChatAccess`; tenant user ditolak server-side. Route ekspor juga memeriksa guard yang sama dan hanya mengeluarkan data agregat.
- `CentralChatResponseStatisticsTest` lulus **6 test / 51 assertion**. Build Vite lulus **843 module**. Tidak ada provider, delivery, tenant pilot, atau production yang disentuh.

## Hardening tambahan — 14 Desember 2026

- **Handoff testing:** `LOCAL-TESTING.md` sekarang menyediakan checklist pemilik produk untuk alur dashboard, Chat, Blog/Media, mobile, dan format laporan bug; batas localhost versus staging/production dibuat eksplisit.
- **Queue telemetry:** regression `PlatformMetricsTest` lulus **15 test / 73 assertion** setelah menambahkan verifikasi ukuran queue `default`, `broadcast`, dan `ai` secara terpisah. Mock mengikuti konfigurasi lokal yang memakai koneksi `redis` untuk queue default dan broadcast.
- **Rekonsiliasi audit lama:** beberapa laporan read-only sebelumnya membaca snapshot sebelum hardening. Sumber saat ini mengonfirmasi dashboard dan widget memakai `isPlatformSuperAdmin()`, snapshot mengukur queue `default`/`broadcast`/`ai`, statistik agen memakai koneksi pusat, `waiting_contact` masuk kendala aktif, dan daftar Blog publik merender cover. Temuan lama tersebut tidak diperlakukan sebagai gap baru.
- **Smoke runtime pasca-verifikasi visual:** Compose lokal tetap sehat untuk app, PostgreSQL, Redis, scheduler, worker umum, worker AI, worker broadcast, dan `clamav-updater`; `/up`, `/`, `/chat`, serta `/platform/login` merespons HTTP 200 dan `docker compose config --quiet` lulus. Pemeriksaan bersifat read-only.
- **Audit TODO AI:** tiga TODO yang tersisa pada jalur AI adalah batas terencana, bukan gap dashboard lokal: persistence peta de-redaksi PII untuk job async, korpus kitab shared setelah lisensi/governance, dan balasan WhatsApp inbound/outbound resmi. Batas dan larangannya sekarang dicatat di `docs/development/TEAM-CONTEXT.md` agar tidak diimprovisasi.
- **Handoff dokumentasi:** indeks root dan indeks `docs/development` kini mengarahkan semua tim ke urutan baca yang sama: konteks ekosistem, PRD redesign/dashboard, keputusan owner, blueprint arsitektur, dan local testing. Tidak ada requirement baru yang dibuat; perubahan ini mencegah PRD lama terbaca sebagai sumber kebutuhan dashboard baru.
- **Boundary host pusat:** guard /platform kini berjalan di awal grup web sebelum InitializeTenancyForWebRequests, dan tetap dipasang pada middleware panel sebagai lapisan kedua. Host tenant ditolak 404 tanpa mencoba bootstrap database tenant.
- **Performa statistik:** laporan bulanan kini memakai batch 250 conversation dan proyeksi kolom minimum pada relasi pesan; hanya satu ringkasan per conversation disimpan sebelum laporan dibuat. Regresi statistik lulus 5 test / 35 assertion.
- **Media runtime:** pemeriksaan strict pertama tanpa override hanya melaporkan driver default `disabled`, sesuai konfigurasi development. Dengan override proses yang ditentukan `LOCAL-TESTING.md`, `ClamAV=ready` dan `ffprobe=ready`; volume app/updater berisi `main.cvd` + `daily.cld`, dan probe `clamscan` langsung mengembalikan `OK`.
- **VIS-01 dashboard projection:** eager-load jadwal sebelumnya hanya mengambil koordinasi/terjadwal, sehingga request waiting_contact dapat hilang dari kendala aktif. Snapshot kini memuat ketiga status; request tanpa tanggal tetap bukan next visit. Regresi dashboard lulus 1 test / 5 assertion.
- **CMS-02 public listing:** daftar Blog Pusat sebelumnya hanya menampilkan tanggal/judul/ringkasan. Controller kini eager-load featured media dan view menampilkan sampul beserta alt text; registrasi VideoKajianBlock tenant di model artikel pusat dihapus. Regresi Blog terarah lulus 2 test / 10 assertion.

## Audit lanjutan dan resolusi — 14 Desember 2026

- **RBAC dashboard:** audit menemukan `CentralBlogAccess::canEnterPanel()` terlalu luas untuk dashboard lintas-tenant. `PlatformDashboard::canAccess()` dan `PlatformOverview::canView()` kini memakai `isPlatformSuperAdmin()`. Akses modul Customer Service/Blog tetap capability-based dan tidak otomatis membuka snapshot dashboard.
- **REG-01 activation:** aktivasi sebelumnya memanggil `TenantProvisioner` di dalam `DB::transaction()`, sehingga PostgreSQL menolak `CREATE DATABASE`. Service kini memvalidasi dan mengunci token di transaksi singkat, memprovision tenant di luar transaksi, lalu menyimpan status lead/token dalam transaksi final. Lock aplikasi dipakai bila store mendukung lock. Integration test membuktikan akun tenant `super_admin` dibuat dan password dapat diverifikasi.
- **VIS-01 tenant surface:** model jadwal sekarang mengizinkan request awal tanpa `scheduled_at`; halaman `TenantVisits` membatasi Admin Mitra pada tenant aktif, memprefill kontak/lokasi dari profil, menampilkan jadwal/laporan baca-saja, dan hanya mengizinkan pembatalan `waiting_contact`. Dashboard pusat menyaring request tanpa tanggal dari `next_visit`.
- **VIS-01 cross-database actor:** uji halaman tenant menemukan request/pembatalan Pendampingan mencoba mengisi FK user pusat dengan ID user tenant, sehingga PostgreSQL menolak insert. Migration dan service kini memisahkan actor pusat dari actor tenant: ID lokal + snapshot dipakai untuk tenant, FK pusat tetap untuk petugas pusat. Regresi Pendampingan terbaru `PlatformVisitTest` + `TenantVisitsTest` lulus **7 test / 60 assertion**, mencakup request tanpa tanggal, sumber kontak Superadmin, kalender Minggu/Bulan, pembatalan tenant, laporan, dan riwayat.
- **VIS-01 detail pusat:** resource Pendampingan pusat kini memiliki modal baca-saja `Detail & riwayat`, dengan eager-load tenant/petugas/pembuat/laporan dan actor central/tenant yang ditampilkan ramah pengguna. Render detail terarah lulus **1 test / 4 assertion**.
- **VIS-01 migration safety:** rollback actor tenant kini menolak operasi bila masih ada row tanpa actor pusat, lalu hanya memulihkan FK lama ketika data kompatibel. Ini mencegah rollback parsial yang menghapus jejak actor.
- **MSG-01:** checkbox konfirmasi penerima pada modal broadcast kini diteruskan ke `PlatformBroadcastService::publish()` dan ditolak bila service dipanggil langsung tanpa confirmation. Tidak ada pengiriman eksternal pada test; delivery tetap dicatat per kanal.
- **BLOG-03:** renderer/editor Blog Pusat tidak lagi mendaftarkan `VideoKajianBlock` tenant atau host Vimeo. Blok pusat hanya menerima YouTube/Google Maps melalui `CentralEmbed`; URL/provider lain fallback sebagai tautan aman atau ditolak tanpa iframe.
- **OPS-01/DASH-01:** queue health kini memeriksa `default`, `broadcast`, dan `ai` terpisah. Scheduler contract menegaskan `platform:domain-health-check` berjalan setiap 5 menit.
- **Koneksi pusat:** lookup nama agen statistik Chat dipin ke `central_connection` untuk mencegah regresi saat service dipanggil ketika tenancy aktif.
- **Performa statistik:** laporan bulanan sebelumnya meng-hydrate seluruh pesan dalam satu query besar. Query kini memakai `chunkById` 250 conversation, memilih kolom minimum (`id`, `conversation_id`, `sender`, `meta`, `created_at`), lalu hanya menyimpan satu ringkasan per conversation. Regresi `CentralChatResponseStatisticsTest` lulus **5 test / 35 assertion**.
- **Observasi UI lokal:** sesi Superadmin pada browser lokal berhasil merender `Ruang Kendali` beserta fokus harian, 8 pintasan, ringkasan pendaftaran/pendampingan, agenda, telemetri, kondisi teknis, AI, antrean Chat, dan tindakan cepat. Ini memperkuat bukti render lokal; acceptance visual Chat aktif, staging, dan production tetap terpisah.

Pemeriksaan setelah resolusi: Broadcast **8 test**, renderer central embed **6 test**, Pendampingan **4 test**, dashboard/Blog RBAC/host boundary dalam suite gabungan **45 test / 262 assertion**, scheduler **1 test**, dan activation integration **10 test** lulus. Gate staging, production, provider/WhatsApp/SMTP nyata, pilot Asy-Syifaa, domain HTTPS nyata, serta review visual tetap eksternal.

## 2026-12-14 — Audit dashboard `/platform` dan handoff lintas tim — DASH-01/ISO-01/CHAT-01

- Audit read-only menemukan gap penting: widget dashboard hanya mengizinkan superadmin walaupun panel menerima operator pusat berpermission; model operasional tertentu belum memaksa koneksi pusat; exception snapshot dapat terlihat sebagai data kosong; dan kartu insiden belum menyebut cakupan layanan terdampak.
- Perbaikan lokal: `PlatformOverview::canView()` mengikuti `CentralBlogAccess::canEnterPanel()`, `PlatformIncident`, `PlatformVisitSchedule`, dan `PlatformInstitutionLead` memaksa central connection, snapshot mengembalikan `data_status`, alert insiden menyertakan service scope/bukti terakhir, dan `checkAppHealth()` mencatat waktu pemeriksaan request dashboard.
- Tabel mitra sekarang memuat domain utama, pemeriksaan terakhir, status pengguna, dan versi mobile berbentuk kartu. Drawer detail memiliki label aksesibel dan focus trap; filter grafik memiliki `aria-pressed`; titik grafik memiliki daftar teks tersembunyi untuk pembaca layar.
- Collector token tenant sekarang membedakan token AI pusat dan AI mandiri berdasarkan sumber AI aktif per mitra. Detail modul tenant menampilkan tanggal aktivasi bila tersedia.
- Bukti: target dashboard **4 test / 42 assertion lulus**, akses operator pusat **1 / 8**, insiden **1 / 7**, telemetry **1 / 9**, build Vite **802 module transformed**, browser smoke authenticated desktop + 390px lulus dengan `console_errors=[]` dan `page_errors=[]`.
- Hardening lanjutan menambahkan `EnsureCentralPlatformHost` pada panel Filament pusat; request `/platform/login` dari host tenant kini 404. Tabel mitra mengelompokkan kendala menjadi Domain & Website, Tiket Sistem, dan Pendampingan serta menampilkan waktu pemeriksaan terakhir. Regresi console penuh terbaru lulus **24 test / 159 assertion**.
- Handoff lengkap berada di [`docs/development/TEAM-CONTEXT.md`](docs/development/TEAM-CONTEXT.md). Compose production config belum dapat diverifikasi karena environment deployment lokal tidak lengkap; VPS, Asy-Syifaa, tenant lama, commit, push, dan deploy tidak disentuh.

## 2026-12-13 — Loop audit tenancy, CSRF, dan fixture PostgreSQL — ISO-01/CHAT-01/REG-01

- Audit regresi Compose menemukan endpoint Web Push dan auth Jemaah mengembalikan 419 karena test HTTP lama mengirim POST tanpa token CSRF. Test kini memakai token session/header yang sama; middleware CSRF production tetap aktif dan tidak ada route yang dikecualikan.
- `TenantAiChatIsolationTest` sempat 500 karena fixture hanya membuat row registry tanpa database tenant fisik. Fixture kini memakai provisioning tenant disposable dengan ID acak; empat jalur chat, Tanya Ustadz, rating, dan ekspor draf kembali memverifikasi 403 lintas tenant.
- `TenantIsolationTest` sempat menjalankan `RefreshDatabase` saat event tenant mencoba `CREATE DATABASE` di dalam transaksi PostgreSQL. Suite scope model kini memakai fixture central tanpa database bootstrapper; pengujian route/database-per-tenant tetap dilakukan oleh fixture provisioned.
- `PpdbDecisionNotificationServiceTest` dan `PpdbDocumentUploadServiceTest` diperbaiki agar mengikuti `TEST_DB_*`, memakai tenant ID acak, menyemai row `tenants` pada database tenant untuk memenuhi FK, dan menghapus database disposable setelah test. Ini menutup benturan database sisa antar-loop.
- Bukti loop terbaru: **43 test / 132 assertion lulus** untuk Web Push (8/15), Jemaah (12/58), Chat isolation (4/6), Tenant isolation (5/12), notifikasi (4/16), keputusan PPDB (5/13), dan upload dokumen (5/12). Lint target 8/8, Compose config, build Vite, dan smoke publik 28 pemeriksaan juga lulus.
- Tidak ada perubahan VPS, tenant Asy-Syifaa, tenant lama, commit, push, atau deploy. Gate staging/production/provider eksternal tetap terbuka.

## 2026-12-13 — Regresi Blog Pusat dan guard host — BLOG-01–04/ISO-01

- Regresi lokal awal menemukan empat kegagalan: state `fillForm()` Filament 4 kembali ke default setelah refresh test, validasi artikel Terbit/Terjadwal tidak memeriksa data yang benar-benar diterima server, autosave tidak teruji dengan state path Livewire yang tepat, dan host tenant dengan database fixture yang belum diprovisioning menghasilkan 500 sebelum Blog Pusat menolak host.
- Validasi server-side kini mewajibkan judul, slug, isi semantik (termasuk menolak RichEditor kosong seperti `<p></p>`), serta waktu masa depan untuk status Terjadwal. Test memakai `data.*` state path eksplisit agar mencerminkan request Livewire yang sebenarnya.
- `InitializeTenancyForWebRequests` menolak `/blog` dan `/blog/*` pada host non-pusat sebelum bootstrap tenancy, sehingga boundary Blog Pusat mengembalikan 404 walaupun database tenant belum tersedia.
- Bukti terbaru: regresi gabungan `CentralBlogPublicTest` + `CentralMediaLibraryTest` lulus **54 test / 215 assertion** pada PostgreSQL Compose. Cakupan mencakup editor/autosave/pratinjau, media privat, quota, retry, scanner/durasi, embed, cover, galeri, dan isolasi tenant. Tidak ada provider eksternal atau production yang dijalankan.

## 2026-12-13 — Normalisasi piksel transparan animasi Khadim — CHAT-01

- Audit visual ulang menunjukkan bentuk 3D tidak terpotong; padding karakter terdekat dari tepi frame adalah 7 piksel. Masalah yang tampak seperti potongan berasal dari RGB merah/kuning yang tersimpan pada piksel alpha 0 dan dapat bocor saat texture diinterpolasi.
- Cleaner kini mengosongkan RGB setiap piksel alpha 0 atau alpha sangat rendah. Validator juga menolak RGB nonzero pada alpha 0. Empat puluh frame aktif dan atlas `khadim-actions-clean.png` dibuat ulang tanpa mengubah pose atau ukuran karakter.
- Cache-busting runtime dinaikkan ke `clean-atlas-v3`. Validasi asset lulus **40 frame aktif + atlas actions**, dan pemeriksaan visual frame jalan menunjukkan karakter utuh tanpa halo.

## 2026-12-13 — Fixture tenant demo Live Chat — CHAT-01/ISO-01

- Regresi vertical slice menemukan tiga kegagalan `CentralChatTest`: alur `/coba`, handoff lintas origin, dan handoff kedaluwarsa menginisialisasi tenant `demo` yang hanya memiliki row registry tanpa database fisik.
- Test kini memakai `createProvisionedTenant()` lalu mengakhiri tenancy dan menghapus database disposable pada `finally`. Ini menjaga acceptance demo tetap merepresentasikan runtime tenant nyata tanpa meninggalkan database uji.
- Bukti: targeted **3 test / 25 assertion** dan full `CentralChatTest` **33 test / 334 assertion** lulus pada PostgreSQL Compose.

## 2026-12-13 — Perbaikan healthcheck ClamAV — BLOG-03/04

- Pemeriksaan Compose menemukan `clamav-updater` berstatus `unhealthy` walaupun `freshclam` berhasil mengunduh dan menguji signature. Log menunjukkan database harian berubah dari `daily.cvd` menjadi `daily.cld`, sedangkan healthcheck hanya mencari ekstensi `.cvd`.
- Healthcheck pada `docker-compose.yml` dan `docker-compose.production.yml` kini menerima `daily.cvd` atau `daily.cld` sambil tetap mewajibkan `main.cvd` yang tidak kosong.
- Command updater juga menghapus directive `NotifyClamd` karena deployment ini memakai `clamscan` langsung tanpa daemon `clamd`; log updater setelah recreate tidak lagi memunculkan error konfigurasi tersebut. `docker compose config --quiet` lulus; service development direcreate tanpa build ulang dan kembali `healthy`. Strict `platform:media-runtime-check --strict` lulus dengan ClamAV `ready` dan ffprobe `ready`. Peringatan versi paket ClamAV yang tertinggal satu patch masih berasal dari image base dan bukan kegagalan health/scanner.

## 2026-12-13 — Pembersihan atlas dan halo frame Khadim — CHAT-01

- Pemeriksaan visual terhadap aset yang benar-benar dirujuk manifest menemukan `khadim-actions.png` masih berupa atlas opaque dengan background/artefak; beberapa PNG frame juga membawa piksel halo merah/kuning ber-alpha sangat rendah.
- Frame aktif dibersihkan secara deterministik tanpa mengubah pose, ukuran, atau komposisi 3D. Atlas baru `khadim-actions-clean.png` disusun dari frame transparan yang sudah dibersihkan; manifest tidak lagi merujuk atlas lama maupun frame lama.
- Validator `tools/validate_khadim_assets.py` kini memeriksa 40 frame 312×312, atlas 1254×1254 RGBA, transparansi background, dan piksel halo transparan. Hasil: **40 frame aktif + atlas actions tervalidasi**.
- Build Vite lulus **802 modules transformed**. Audit browser localhost sebelumnya memuat `khadim-actions-frames.json?v=2026-12-13-clean-atlas-v2`; setelah normalisasi RGB transparan, cache-busting dinaikkan ke `clean-atlas-v3` dan HTTP localhost memuat atlas baru berstatus 200.
- Regresi `CentralChatWidgetTest` lulus **3 test / 44 assertion** setelah manifest dialihkan; widget global, halaman penuh `/chat`, animasi, dan reduced-motion tetap lulus.

## 2026-12-13 — Hardening eager-load dan koneksi health domain — DASH-01/MSG-01/CHAT-01

- Audit tabel pusat menemukan resource `Provider AI Tenant`, `Pendampingan`, `Pengumuman Platform`, dan `Jadwal Pemeliharaan` masih dapat membaca relasi `tenant`/`officer` secara lazy saat runtime development melarang lazy loading. Resource kini eager-load relasi yang ditampilkan; `PlatformAiProviderConfigTest` lulus **6 test / 30 assertion** dan syntax check lulus.
- Acceptance broadcast target tenant sebelumnya menemukan `LazyLoadingViolationException` pada list; `PlatformBroadcastResource` sudah diperbaiki dan acceptance browser end-to-end kembali lulus.
- Regresi lampiran lintas tenant sempat mengembalikan HTTP 500 karena `PlatformDomainHealth` memakai koneksi tenant ketika middleware fallback membaca tabel health pusat. Model kini dipaksa ke `tenancy.database.central_connection`; test lintas tenant terisolasi lulus **1 test / 5 assertion**.
- Regresi `PlatformMaintenanceWindowTest` lulus **12 test / 31 assertion** dan `PlatformVisitTest` lulus **3 test / 3 assertion**. Tidak ada perubahan pada deployment atau production.
- Revalidasi penuh `PlatformOperationsConsoleTest` lulus **21 test / 142 assertion** setelah perbaikan tersebut, termasuk dashboard, agenda, antrean Chat, shortcut, heartbeat, assignment support, dan isolasi lampiran lintas tenant.

## 2026-12-13 — Provider AI pusat dan Live Chat nyata — CHAT-01

- Gap yang ditemukan: `PlatformAiProviderConfigResource` mengelola provider AI mandiri per tenant, sedangkan Live Chat website resmi berada pada runtime AI pusat; konfigurasi tenant tidak boleh dipakai sebagai konfigurasi pusat.
- `AiProviderEndpointPolicy` kini memiliki pemeriksaan central terpisah. HTTP/private host hanya dapat dipakai bila diaktifkan eksplisit dan host tetap wajib berada dalam allowlist; kebijakan tenant lama tidak dilonggarkan.
- `CompatibleProvider` kini dapat membaca konfigurasi central atau tenant-independent sesuai `AiRuntimeResolver`. Router tier chat pusat dapat memakai `AI_CENTRAL_PROVIDER` dan `AI_CENTRAL_MODEL`; secret tetap berasal dari environment proses.
- Bukti kode: `AiProviderEndpointPolicyTest` + `CentralCompatibleProviderTest` lulus **4 test / 18 assertion**. Acceptance browser provider nyata pada preview `18088` lulus dan row pesan terakhir menunjukkan `compatible/hamdan-lite/degraded=false`.
- Catatan operasional: preview `18088` menyimpan key hanya di memori proses dan akan kehilangan konfigurasi ketika proses dihentikan. Persistensi runtime yang aman untuk staging/production masih memerlukan secret manager atau environment deployment; tidak ada secret yang ditulis ke Git.

## 2026-12-12 — Vertical slice Pesan Broadcast pusat — MSG-01/COM-01–04

- Gap lokal pada broadcast umum ditutup dengan `PlatformBroadcast`, `PlatformBroadcastDelivery`, `PlatformBroadcastService`, resource Filament `/platform/platform-broadcasts`, dan permission `central_notifications.broadcast` untuk Admin platform/Superadmin.
- Server membuat announcement inbox, membatasi audiens semua tenant aktif/suspended atau satu tenant, mencatat outcome per kanal, menjaga idempotensi, dan menarik terbitan tanpa menghapus ledger audit.
- WhatsApp manual dinormalisasi dan dikirim sekali tanpa nomor disimpan; consent environment, webhook, dan push tetap fail-closed. Kegagalan gateway dicatat tanpa retry atau fallback.
- `PlatformBroadcastTest` lulus **7 test / 36 assertion**; regression maintenance, Blog RBAC, dan seeder terbaru lulus **11 test / 64 assertion**. Route resource dan jadwal `platform:broadcast-prune` juga terverifikasi.
- Belum tertutup: provider WhatsApp/push tenant nyata, staging, production, dan keputusan operasional untuk mengaktifkan kanal eksternal. Acceptance browser lokal end-to-end pada akun pusat + tenant disposable sudah lulus dan seluruh fixture sudah dibersihkan.

## 2026-12-12 — Acceptance browser resource broadcast — MSG-01

- Akun pusat disposable dengan permission `central_notifications.broadcast` berhasil login dan membuka `/platform/platform-broadcasts` melalui browser lokal.
- Screenshot memperlihatkan grup sidebar `Pusat Notifikasi`, halaman `Pesan Broadcast`, tombol `Buat broadcast`, kolom tabel, dan empty state `No Pesan broadcast`; tidak ada page/console error. Fixture akun dihapus setelah pemeriksaan.
- Harness dashboard umum sempat gagal pada assertion label metrik ketika dipakai oleh akun permission-only; login dan route broadcast tetap berhasil. Assertion tersebut tidak dipakai untuk menyimpulkan kesiapan dashboard terautentikasi penuh.

## 2026-12-12 — Permukaan konfigurasi RBAC Blog pusat — BLOG-01/02

- Audit menemukan permission editorial sudah ada, tetapi `RoleResource` hanya didaftarkan pada panel tenant sehingga Admin platform belum dapat mengatur role Blog dari `/platform`.
- Pada snapshot 12 Desember, `RoleResource` didaftarkan pada `AdminPanelProvider`; akun pusat dengan `manage_roles` dapat membuka `/platform/roles`, sementara guard tenant-null pada Blog tetap mencegah akun tenant mengakses Blog Pusat. Surface tersebut kemudian dimigrasikan ke controller + Inertia/Vue Theme 1 pada 14 Desember.
- `CentralBlogRbacTest` kini lulus **4 test / 27 assertion**, termasuk akses Admin platform ke `RoleResource`, pembuatan role editor, dan pembatasan publisher; `route:list` mengonfirmasi `/platform/roles`.
- Regresi gabungan terbaru `CentralMediaLibraryTest` + `CentralBlogRbacTest` lulus **36 test / 141 assertion**; fixture role/browser tetap dibersihkan setelah acceptance.
- `PlatformPanelAuthedSmokeTest` + `PanelSmokeTest` lulus **10 test / 65 assertion** setelah `RoleResource` ditambahkan ke panel pusat; semua resource/page platform tetap tidak 500 dan sidebar tetap lengkap.
- Acceptance browser lokal dengan akun pusat disposable berizin juga membuka `/platform/roles`; screenshot memperlihatkan menu `Peran & Izin`, tabel role, kolom permission, dan tombol `Buat peran` tanpa page/console error. Fixture akun dihapus setelah uji.
- Catatan migrasi Theme 1 (14 Desember 2026): `/platform/roles` sekarang memakai `PlatformAccessController` + Inertia/Vue; `RoleResource` tidak lagi diregistrasikan pada panel pusat. `CentralBlogRbacTest` diperbarui untuk memverifikasi route custom dan lulus **4 test / 35 assertion**. Fakta historis bahwa resource pernah didaftarkan dipertahankan sebagai riwayat, bukan status runtime saat ini.

## 2026-12-12 — Seri harian statistik respons Chat — CHAT-01

- `CentralChatResponseStatistics::forMonth()` kini mengembalikan titik statistik untuk setiap hari dalam bulan laporan, termasuk hari tanpa chat, di samping ringkasan total dan per-admin yang sudah ada.
- Kontrak data ini menyiapkan tren harian lengkap; keputusan owner memilih kedua visual, yaitu grafik garis tren harian dan grafik batang per Admin Customer Service.
- `CentralChatResponseStatisticsTest` lulus **3 test / 27 assertion** menggunakan `DB_HOST=postgres`; lint PHP untuk service dan test juga lulus sebelum lapisan grafik ditambahkan.

## 2026-12-12 — Grafik statistik respons Chat — CHAT-01

- Keputusan owner memilih kedua visual: grafik garis tren harian dan grafik batang per Admin Customer Service.
- Halaman Statistik Respons kini merender kedua grafik sebagai SVG server-rendered yang responsif, memiliki legenda, judul/deskripsi aksesibel, titik/bar yang dapat difokuskan keyboard, serta tabel harian sebagai fallback aksesibel.
- Ekspor CSV dan PDF/fallback HTML tetap menyertakan seri harian. Halaman juga memiliki fallback kondisi kosong ketika belum ada respons Admin. `CentralChatResponseStatisticsTest` lulus **5 test / 35 assertion**; `view:cache` berhasil.

## 2026-12-12 — Consent eskalasi WhatsApp Chat — CHAT-01

- `CentralChatWhatsappNotifier` kini fail-closed melalui `CENTRAL_CHAT_WA_ENABLED`, default `false`; webhook dan target tidak cukup untuk mengirim pesan.
- Tanpa consent, outcome dicatat `not_configured` dan tidak ada request HTTP. Dengan consent, kegagalan gateway tetap dicatat tanpa retry otomatis.
- `CentralChatSlaEscalationTest` lulus **4 test / 20 assertion**.

## 2026-12-12 — Retensi log notifikasi Chat — CHAT-01

- Command `platform:chat-notification-prune` kini memiliki regresi yang membuat log lebih tua dari satu tahun terhapus sementara log yang lebih baru tetap dipertahankan.
- Cadence scheduler tetap setiap hari pukul 03.10; eksekusi worker production belum diverifikasi.
- `CentralChatSlaEscalationTest` lulus **5 test / 24 assertion**.

## 2026-12-12 — Revalidasi vertical slice lokal — DASH-01/BLOG-03/04/CHAT-01/MSG-01

- Regresi terarah terbaru di Compose lulus **53 test / 225 assertion** untuk `CentralChatRuntimeCheckTest`, `CentralChatResponseStatisticsTest`, `CentralChatSlaEscalationTest`, `PlatformSchedulerTest`, `PlatformMaintenanceDeliveryTest`, dan `CentralMediaLibraryTest`.
- Image `app` aktif memiliki `clamscan` dan `ffprobe`; `platform:media-runtime-check --strict` dengan driver eksplisit menunjukkan antivirus dan extractor durasi `ready`.
- `docker compose config --quiet`, profile worker config, `docker compose ps`, dan `git diff --check` lulus. Warning yang tersisa hanya normalisasi CRLF pada berkas lama.
- Profile `scheduler` dijalankan ulang tanpa build, tetap `running` melewati satu siklus observasi, dan log menunjukkan heartbeat serta `platform:chat-sla-escalate` selesai; `OOMKilled=false`. Container kemudian dihentikan sengaja setelah pemeriksaan, sehingga tidak menjadi proses latar belakang.
- Bukti ini tetap lokal. Provider AI, delivery WhatsApp/SMTP/push, worker runtime berkelanjutan, tenant pilot, staging, dan production belum dinyatakan selesai.

## 2026-12-12 — Regresi runtime/scheduler — CHAT-01/MSG-01

- `CentralChatRuntimeCheckTest`, `PlatformSchedulerTest`, `PlatformOperationalCommandsTest`, dan `PlatformMaintenanceDeliveryTest` lulus gabungan **13 test / 56 assertion**.
- Provider AI, delivery WhatsApp/push, dan delivery maintenance tetap difake atau fail-closed; tidak ada notifikasi eksternal yang dikirim selama pemeriksaan.

## 2026-12-12 — Gate provider tanpa model — CHAT-01/DASH-01

- Audit menemukan health Ollama sebelumnya dapat melaporkan ok=true ketika /api/tags hidup tetapi daftar model kosong; kondisi itu tetap akan gagal saat inferensi.
- OllamaProvider::health() kini mengembalikan ok=false dan detail yang jelas bila tidak ada model tersedia. platform:chat-runtime-check --strict dengan demikian berhenti sebelum Chat dinyatakan siap.
- CentralChatRuntimeCheckTest lulus **5 test / 15 assertion**, termasuk provider sehat, provider HTTP gagal, provider tanpa model, dan guard bahwa endpoint /api/generate tidak dipanggil.

## Evidence

## 2026-12-12 — Animasi maskot Live Chat — CHAT-01

- Audit UI menemukan aset maskot sudah dirender tetapi belum dianimasikan.
- Ditambahkan gerak float ringan pada maskot bubble dan header. Media query prefers-reduced-motion mematikan animasi agar tidak memaksa motion pada pengguna yang meminta pengurangan gerakan.
- CentralChatWidgetTest lulus **3 test / 35 assertion**. Ini menutup perilaku animasi dasar; review ilustrasi/motion final tetap menjadi gate produk.

## REG-01 — Profil demo dan pengajuan ulang — 2026-12-12

- Pendaftar kini diprovisikan sebagai akun pada ruang demo bersama tanpa memindahkan catatan internal pusat ke tenant; status, alasan penolakan, field yang dapat diubah, dan riwayat versi dikirim melalui prop Profil yang tersanitasi.
- Form `/daftar` kini meminta alamat lengkap dan menyediakan input manual lintang/bujur serta tombol geolocation perangkat satu kali. Koordinat dibatasi server-side pada rentang bumi dan diteruskan sebagai virtual columns tenant saat aktivasi; tidak ada pelacakan berkelanjutan.
- Registry pusat `platform_tenant_location_histories` kini menyimpan snapshot alamat/titik dengan actor, source, dan waktu. Detail Mitra menampilkan koordinat, tautan Google Maps server-side, serta riwayat; Admin Mitra dapat memperbarui alamat dan pasangan koordinat melalui Setup Pesantren tanpa notifikasi otomatis ke tim pusat.
- Pengajuan ulang memakai data pengajuan terakhir yang ditolak, menghubungkan `previous_lead_id`, mempertahankan hash password akun demo, dan idempotent terhadap `idempotency_key`; Profil kini menampilkan label pengajuan ulang, dapat membuka snapshot field versi lama, dan membandingkan nilai lama/baru hanya pada field yang berubah.
- Query status dibatasi ke demo tenant atau tenant saat ini; test membuktikan tenant lain tidak dapat membaca status pengajuan demo.
- `PlatformInstitutionLeadTest` + `PlatformDemoApplicantTest` lulus **12 test / 95 assertion**; bukti mencakup submit lokasi, validasi/penyimpanan koordinat, transfer alamat/titik dan riwayat ke tenant registry, akun demo, label/snapshot versi, dan diff pengajuan ulang. `TenantResourceTest` lulus **5 test / 23 assertion** dan `SetupPesantrenTest` lulus **11 test / 29 assertion**. Compile PHP untuk service/controller/test dan `npm run build` juga lulus.
- `PlatformDemoApplicantTest` sendiri lulus **4 test / 46 assertion**; `PlatformInstitutionLeadTest` lulus **8 test / 49 assertion**. Helper database test sekarang menjalankan pending migration pada schema yang sudah ada.
- Yang belum diverifikasi: provisioning database tenant nyata, login Superadmin Mitra pada pilot, provider email produksi, dan SOP penerimaan.

## MSG-01 — Retensi delivery pemeliharaan — 2026-12-12

- Outcome delivery inbox/WhatsApp/push kini memiliki command `platform:maintenance-prune` yang menghapus row lebih tua dari satu tahun; jadwal harian pukul 03.15 ditambahkan di `routes/console.php`.
- Consent operasional per environment kini menjadi opt-in eksplisit melalui `PLATFORM_NOTIFICATION_WA_ENABLED` dan `PLATFORM_NOTIFICATION_PUSH_ENABLED`, default mati. Kanal tanpa consent dicatat `not_configured` tanpa request atau fallback otomatis.
- `PlatformMaintenanceDeliveryTest` lulus **6 test / 26 assertion**, termasuk pembuktian row lama dihapus, row baru dipertahankan, dan consent WhatsApp ditolak secara fail-closed. `PlatformSchedulerTest` lulus dengan cadence pruning yang dikunci.
- Delivery eksternal tetap tidak dijalankan pada pemeriksaan ini; flag production, provider WhatsApp/push tenant nyata, staging, dan production tetap menjadi gate.

## Audit UI operator Knowledge Resmi — CHAT-01 — 2026-12-12

- Halaman `PlatformKnowledge` menyediakan pembuatan draf, pengajuan, persetujuan, penolakan dengan alasan, pencabutan, dan riwayat audit lifecycle baca-saja.
- Guard server-side dan pemisahan tenant tetap aktif: permission `central_chat.knowledge` diperlukan untuk operator platform, superadmin platform memiliki bypass, dan superadmin tenant ditolak. Role `customer_service`/permission `central_chat.operator` tidak otomatis memperoleh akses knowledge.
- `PlatformKnowledgeRbacTest` lulus **4 test / 8 assertion** dengan `TEST_DB_HOST=postgres`; percobaan awal tanpa override host gagal sebelum assertion karena `127.0.0.1` dari dalam container bukan service database. Tidak ada perubahan data produksi.
- Status rencana diperbaiki agar UI/policy operator knowledge tidak lagi dicatat sebagai gap implementasi lokal. Review kebijakan operasional, limiter/provider runtime, tenant pilot, staging/production, dan approval maskot animasi tetap terbuka; grafik statistik respons sudah tersedia secara lokal dalam dua bentuk sesuai keputusan owner.

## Keputusan cakupan traffic situs — `DEC-DASH-METRICS` — 2026-12-12

- Owner memilih opsi C: dua seri terpisah, `site_visits_central` untuk website pusat dan `site_visits_tenants` untuk seluruh website tenant.
- `PlatformTrafficMetrics` kini mencatat respons HTML GET/HEAD pada route publik yang diizinkan; halaman aplikasi tenant, endpoint API, asset, dan data identitas pengunjung tidak dihitung.
- Dashboard `/platform` dan halaman Server membaca dua seri tersebut. Histori lama `site_visits` dipindahkan ke `site_visits_central` melalui migration, sehingga sample pusat sebelum keputusan tetap tersedia.
- Regresi baru menegaskan satu request pusat, satu request tenant, dan satu halaman aplikasi tenant: hasilnya masing-masing satu seri pusat, satu seri tenant, dan satu request aplikasi. Validasi runtime Docker/staging/production masih terbuka.
- `PlatformTrafficMetricsTest` lulus **2 test / 14 assertion** dan `PlatformMetricsTest` lulus **11 test / 48 assertion**. PostgreSQL sempat read-only dan recovery fsync setelah restart Docker Desktop, lalu kembali menerima koneksi; tidak dilakukan reset volume atau penghapusan data.
- Regresi `PlatformOperationsConsoleTest` setelah perubahan dua seri metrik lulus **20 test / 139 assertion dalam 165,52 detik**, termasuk render dashboard, shortcut Server/AI, agenda, antrean Chat, dan boundary tenant.
- Harness browser dashboard diperkuat dengan assertion dua label traffic pada `/platform` dan `/platform/server`; `python -m py_compile` serta smoke tanpa kredensial lulus untuk login/auth guard. Assertion authenticated belum dijalankan karena environment tidak menyediakan kredensial disposable.
- Kontrak render Livewire Server/AI juga memeriksa kedua label tersebut; targeted `PlatformOperationsConsoleTest --filter=shortcut_server_dan_ai` lulus **1 test / 12 assertion**. Acceptance Playwright authenticated tetap menunggu kredensial disposable.

- Acceptance browser Chat dua-origin kini lulus pada fixture sementara database test: bridge pusat menerbitkan token opaque, host demo menukar token, fragment dibersihkan, session tetap sama, dan tidak ada console/page error. Fixture tenant/database demo dibersihkan setelah uji.
- Acceptance browser terautentikasi dashboard/editor kini lulus pada akun editor disposable: `/platform`, daftar Blog Pusat, form editor artikel, dan Pustaka Media terbuka tanpa redirect login atau console/page error. Fixture akun dibersihkan setelah regresi RBAC.
- Gap yang ditemukan dan diperbaiki: consent disimpan per-origin. Halaman demo sebelumnya menampilkan gerbang consent sebelum memproses handoff, sehingga token tidak ditukar. `resources/js/central-chat.js` kini memprioritaskan `handoffToken` pada inisialisasi halaman penuh; Vite build menghasilkan bundle baru dan acceptance ulang lulus.
- Browser proof ini hanya mencakup host lokal dan fixture test sementara. Autosave editor pada viewport mobile, status gagal permanen, transfer dan registrasi upload dua berkas sampai row muncul di Pustaka Media, serta pemulihan upload transient sudah lulus setelah perbaikan brandLogo, guard Alpine, dan migration lokal diterapkan; partial failure multi-file, provider AI, worker/monitoring, tenant pilot nyata, staging, dan production masih belum tertutup.
- Smoke runner `PLATFORM_BROWSER_RECOVERY_MEDIA_FILE` sudah dijalankan dengan akun editor dan file fixture disposable: simulasi `503` satu kali menampilkan retry FilePond, upload pulih sampai `Upload complete`, dan tidak ada error browser tak terduga setelah failure yang diharapkan dikecualikan. Fixture dibersihkan setelah acceptance.
- Partial failure browser belum diklaim: FilePond/Livewire menahan path invalid atau file oversized sebelum `Create`, sedangkan manipulasi state Livewire langsung dapat menghasilkan `HTTP 500` pada validasi `BaseFileUpload`. Bukti yang sah saat ini tetap service-side pada PostgreSQL disposable; eksperimen browser dan seluruh fixture dibersihkan.
- Acceptance browser aktual untuk `PLATFORM_BROWSER_PARTIAL_FAILURE_MEDIA_FILES` lulus pada akun editor disposable: dua file ditransfer, satu item tetap `Upload complete`, satu item menampilkan retry aktif setelah HTTP 503 terarah, tidak ada console/page error tak terduga, dan akun fixture dibersihkan (`browser-partial-*` tersisa 0).
- Snapshot Livewire pada dua upload normal memperlihatkan objek `livewire-file` temporary baru dipetakan menjadi path saat submit. Menghapus atau mengubah token pada tahap itu akan menguji hydration/validasi upload, bukan boundary `CentralMediaLibrary::registerStoredPaths()`, sehingga tidak dipakai sebagai klaim acceptance.
- Verifikasi submit media sempat keliru karena selector browser menekan `Create & create another`, sementara migration `central_media_upload_attempts`, `duration_seconds`, dan `central_media_settings` belum diterapkan pada database development. Setelah migration diterapkan dan selector diubah menjadi tombol `Create` exact, `central_media_files` berstatus `ready` dan `central_media_upload_attempts` berstatus `registered`. Form upload kini `previewable(false)` karena disk private tidak boleh menghasilkan URL `/storage` publik; preview privat tetap dilayani endpoint terautentikasi.
- Gap UI yang ditemukan: `resources/views/filament/brand.blade.php` dipakai sebagai `brandLogo` Filament tetapi merender katalog brand lengkap. Panel katalog menutupi editor dan menangkap klik tombol form. View kini hanya merender `<img>` logo; acceptance dashboard/editor + autosave lulus setelah perbaikan. Fixture artikel/editor dibersihkan.
- Audit PRD awal menemukan dan memperbaiki tiga catatan stale: batas media kini eksplisit 20/50/100/1024 MB dengan durasi 60/120 menit, provider embed YouTube dan Google Maps sudah dinyatakan disetujui, dan role penulis/editor/publisher dinyatakan dapat diatur Admin platform melalui permission Blog. Scope `site_visits` saat itu masih terbuka; keputusan opsi C dicatat pada temuan terbaru di atas.
- Pemeriksaan Compose production tanpa menampilkan rahasia fail-closed pada `.env` lokal karena `MINIO_ROOT_PASSWORD` belum disediakan. Dengan nilai dummy sementara untuk pemeriksaan sintaks, `docker compose -f docker-compose.production.yml config --quiet` lulus; warning WAHA/n8n menegaskan delivery eksternal belum siap diverifikasi.
- Regresi fresh `CentralMediaLibraryTest` + `CentralBlogRbacTest` pada PostgreSQL disposable lulus **35 test / 133 assertion** dalam 109,51 detik; hasil mencakup regresi form partial failure dan tautan antrean upload gagal yang baru ditambahkan.
- Smoke publik fresh pada **14 rute × 2 viewport = 28 pemeriksaan** (`1440×900` dan `390×844`) lulus tanpa console error. Harness kini benar-benar mengulang kedua viewport. Kegagalan awal hanya assertion harness yang mengharapkan satu `<form>` di `/daftar`; halaman memiliki form lead dan form Chat AI. Assertion diperbaiki agar memeriksa form lead melalui `input[name="organization"]`, dan acceptance ulang lulus.
- Strict runtime check fresh dari container `app` dengan driver eksplisit lulus: ClamAV `ready` dan `ffprobe` `ready`. Probe ClamAV sempat memerlukan lebih dari 30 detik saat memuat database signature; proses dipastikan selesai sebelum hasil dikonfirmasi. Production belum diklaim.
- Strict Chat runtime dengan flag Chat/AI aktif gagal secara fail-closed karena health endpoint provider Ollama tidak terjangkau (`cURL error 6`, host `ollama` tidak ter-resolve). `docker compose config --services` development hanya memuat `app`, `postgres`, dan `redis`, jadi provider runtime belum diwiring pada stack lokal; tidak ada inferensi atau model yang dijalankan.
- Full suite fresh `PlatformOperationsConsoleTest` setelah helper cleanup database fisik diperbaiki lulus **20 test / 139 assertion dalam 288,53 detik**. Test lampiran A/B kini lulus bersama seluruh regresi dashboard; database fisik fixture tidak lagi tertinggal setelah test.
- Rerun REG-01 setelah disk dipulihkan menghasilkan `PlatformInstitutionLeadTest` **8 test / 44 assertion** dan `ProvisioningRegressionTest` **5 test / 19 assertion** lulus. Token/session CSRF eksplisit menutup 419 pada submit idempoten; provisioning default, rollback flag, branding, roles/admin, dan idempotensi juga lulus. PostgreSQL project sempat melakukan `chown` volume 8,5 GB selama sekitar tujuh menit, lalu kembali sehat. Tidak ada reset volume atau penghapusan data.
- Audit cache menunjukkan cache Laravel tidak signifikan (`storage/framework/views` sekitar 3 MB; cache aplikasi sekitar 2 KB). Ruang drive `C:` kini sekitar 186 GB kosong, Docker daemon aktif, dan container project sehat. Image WAHA/n8n yang tidak terpakai serta build cache belum dihapus.
- Setelah recovery, `CentralMediaLibraryTest` + `CentralBlogRbacTest` pada PostgreSQL project lulus **35 test / 133 assertion dalam 365,72 detik**. Hasil ini memverifikasi ulang partial failure service/form, retry state, quota, scanning/duration guard, media reference, isolasi host/tenant, dan RBAC Blog Pusat; acceptance browser partial failure dan runtime production tetap terbuka.
- Rebuild development Docker selesai setelah `Dockerfile.dev` memasang `clamav` dan `ffmpeg`. Binary `clamscan` dan `ffprobe` tersedia; setelah database di-refresh dengan `freshclam`, strict runtime dengan driver eksplisit menunjukkan `ffprobe=ready` dan `ClamAV=ready`. Probe command diperbaiki agar memakai payload non-kosong dan timeout scanner yang cukup untuk memuat signature.
- Gap operasional yang tersisa adalah refresh/persistensi database virus dan konfigurasi driver ClamAV pada production, provider AI nyata, serta bukti worker/delivery pada staging/production. Profile scheduler dan tiga worker berhasil start serta scheduler berjalan, lalu dihentikan kembali setelah smoke.
- Regresi PHPUnit pada database project sempat terhenti karena recovery/fsync, tetapi suite yang sama pada PostgreSQL disposable lulus **35 test/133 assertion**, termasuk notifikasi form partial failure dengan tautan antrean upload gagal serta state `rejected` dan `exhausted`. Percobaan awal tanpa override host gagal karena `127.0.0.1` tidak menunjuk service database dari dalam app container; volume project tidak di-reset.
- Acceptance tooling mendukung viewport mobile (`PLATFORM_BROWSER_VIEWPORT`) dan batch file (`PLATFORM_BROWSER_MEDIA_FILES`). Acceptance aktual pada `390x844` lulus untuk transfer/registrasi dua file dan render keduanya di Pustaka Media tanpa page/console/HTTP error. Acceptance retry operator juga lulus: attempt `failed` dikonfirmasi melalui `Coba lagi`, berubah menjadi registered, hilang dari antrean, dan row media muncul. Acceptance autosave artikel dan state `rejected`/gagal permanen pada `390x844` juga lulus tanpa page/console error. Partial failure UI masih terbuka.
- Acceptance editor mobile memakai fixture artikel draf dan akun editor disposable, lalu dibersihkan setelah uji. Bukti ini hanya menyatakan perilaku lokal; provider AI/scanner aktif, worker eksternal, tenant pilot nyata, staging, dan production belum terverifikasi.
- Audit lanjutan BLOG-03/04 memperbaiki state upload permanen: error validasi tidak lagi disimpan sebagai `failed` yang dapat diulang, melainkan `rejected`; retry yang mencapai batas diberi `exhausted`. Resource operator menampilkan keduanya tanpa aksi retry. Lint, suite disposable **35 test/133 assertion**, dan acceptance browser mobile state permanen lulus; partial failure UI masih terbuka.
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
- Migrasi DASH-01, REG-01, OPS-01, dan VIS-01 belum diterapkan ke database pusat lokal/production; bukti saat ini berasal dari database disposable Docker.
- CMS Blog Pusat belum lengkap untuk pustaka media, galeri, PDF/audio/video, embed allowlist, autosave, konflik editor, dan izin penulis/penerbit terpisah.
- Live Chat AI, antrean Customer Service lintas host, source knowledge publik/internal, dan handoff manusia–AI kini memiliki acceptance lokal parsial; provider AI, worker/monitoring, tenant pilot, staging, dan production belum tervalidasi.
- Login tenant, DNS/TLS, staging, dan pengiriman formulir eksternal belum diverifikasi lewat runtime pada sesi ini; dispatcher central/tenant `/daftar` sudah diverifikasi.

## 2026-12-11 — Revalidasi DASH-01 setelah build

- `PlatformOperationsConsoleTest` diulang dengan `--compact` dan lulus **17 test / 115 assertion**.
- Tidak ada indikasi regresi pada dashboard pusat lokal. Hasil ini tidak menggantikan acceptance sesi superadmin di browser atau verifikasi telemetry/staging/production.
- Site Kanban bersifat read-only untuk pemantauan. Sumber kebenaran status tetap PRD dan catatan lokal.

## 2026-12-11 — Regresi Support Desk ditemukan dan ditutup

- Sweep panel platform menemukan `LazyLoadingViolationException` pada render awal `SupportDesk`: relasi `replies` belum dimuat pada tiket pertama.
- Perbaikan memakai eager-load bersyarat yang aman untuk daftar awal maupun tiket yang dipilih; tidak mengubah otorisasi atau scope tenant.
- Bukti setelah perbaikan: `PlatformPanelAuthedSmokeTest` **5 test / 48 assertion** dan `PlatformOperationsConsoleTest` **18 test / 118 assertion** lulus.

## 2026-12-11 — Worker broadcast diuji dengan konteks tenant lama

- `BroadcastWaJob` sudah memiliki perilaku perpindahan konteks yang benar melalui `tenancy()->initialize()`, tetapi sebelumnya belum ada bukti ketika worker masih membawa tenant lain.
- Regresi baru memastikan data broadcast tenant A dibaca saat tenant B sedang aktif, service tidak menerima data tenant yang salah, dan konteks berakhir bersih setelah job.
- `NotifDispatcherTest` penuh lulus **14 test / 73 assertion**. Ini belum membuktikan worker produksi, retry scheduler, atau provider WhatsApp.

## 2026-12-11 — Komunikasi pusat/tenant tervalidasi ulang

- `PlatformCommunicationPostgresTest` lulus **2 test / 4 assertion**.
- Query `visibleTo()` membatasi pengumuman berdasarkan tenant dan jadwal; query tiket tenant membatasi tenant serta hanya memuat balasan publik.

## 2026-12-11 — Cache tenant non-AI tervalidasi ulang

- Regresi gabungan `EmbedWidgetTest`, `PublicDirectoryApiTest`, dan `SuratIzinSantriServiceTest` lulus **8 test / 40 assertion**.
- Key tenant pada widget, direktori, dan PDF surat izin tetap terpisah. Cakupan ini belum berarti seluruh cache aplikasi, browser service worker, atau cache pusat AI sudah terverifikasi.

## 2026-12-11 — Inbox notifikasi akun tervalidasi ulang

- `AkunNotifikasiTest` lulus **7 test / 21 assertion**.
- Boundary tenant untuk target email identik dan operasi mark-as-read tetap terjaga; delivery channel eksternal dan scheduler masih belum diaktifkan.

## 2026-12-11 — Queue OTP diuji dengan konteks tenant lama

- `SendPesertaOtpJob` terbukti mengganti konteks worker B ke tenant A sebelum mengambil template `ppdb_otp`; renderer dan gateway menerima template A, kemudian konteks diakhiri.
- `NotifDispatcherTest` penuh lulus **15 test / 83 assertion**. Ini menutup lifecycle payload OTP lokal, bukan verifikasi provider WA atau retry produksi.

## 2026-12-11 — Queue AI WA diuji dengan konteks tenant lama

- `ProsesPesanWaJob` kini memiliki regresi eksplisit untuk worker yang masih membawa tenant B sebelum menerima payload tenant A.
- Pesan masuk dan perubahan opt-out hanya terlihat pada tenant A; tenancy berakhir bersih setelah job.
- `AiWaIntentWaliTest` penuh lulus **12 test / 114 assertion**. Ini belum membuktikan worker produksi, provider WAHA, atau observabilitas production.

## 2026-12-11 — REG-01 provisioning lokal tervalidasi ulang

- Gabungan `PlatformInstitutionLeadTest` dan `ProvisioningRegressionTest` lulus **13 test / 63 assertion**.
- Health check provisioning kini tetap mengenali modul core dari registry meskipun `tenant_modules` belum memiliki baris pilihan; bukti ini masih memakai listener/provisioner terisolasi, bukan database tenant pilot nyata.

## 2026-12-11 — Regresi lintas vertical slice terbaru

- Gabungan 10 suite Blog/Media, Chat, Dashboard, Insiden, Pendampingan, REG-01, Detail Mitra, dan MSG-01 lulus **99 test / 519 assertion**.
- Tidak ada kegagalan setelah perbaikan render awal Support Desk dan penambahan regresi perpindahan konteks queue tenant.
- Bukti tetap lokal; browser authenticated, provider eksternal, staging, production, dan keputusan owner masih menjadi gate terpisah.

## 2026-12-11 — Prasyarat browser authenticated

- Instruksi lokal menyediakan server uji terpisah dengan `scripts/start-local.ps1 -CreateSuperAdmin`, database `pesantren_test_asrama_solo`, dan MFA lokal.
- Tanpa sesi MFA dari pemilik produk, browser hanya dapat memverifikasi permukaan publik/login; feature test terautentikasi sudah membuktikan render server-side. Tidak dibuat bypass autentikasi dan tidak dibaca kredensial dari log.

## Sprint 2026-12-10 — dashboard, pendaftaran, insiden, kunjungan, dan Blog Pusat

- DASH-01 memakai snapshot pusat untuk status layanan; nilai Server/AI yang belum memiliki sumber adapter tetap dilabeli “Belum ada data” dan tidak boleh disimpulkan sebagai sehat.
- REG-01 memiliki resource Filament Pendaftaran, tetapi pembuatan tenant dan penerbitan tautan aktivasi masih merupakan langkah lanjutan yang belum diverifikasi end-to-end.
- OPS-01 menyimpan satu record insiden aktif per tenant/komponen/key. Pemeriksaan normal berulang menambah bukti pemulihan; dua hasil normal menutup tiket terkait. Insiden lama yang muncul kembali membuka tiket lama kembali bila record insiden dipertahankan.
- VIS-01 memakai satu record kunjungan plus laporan. Tanggal lama tetap tersimpan sampai tanggal pengganti dikonfirmasi; konfirmasi kedua petugas yang bersamaan harus tetap menunggu transaksi database/lock pada aksi production.
- Blog Pusat menyimpan publikasi lama tetap terpisah dari draft revision. Pustaka media dan aturan referensi file masih terbuka pada fase berikutnya.
- Bukti validasi: 22 test/109 assertion untuk DASH-01, REG-01, BLOG-02; 15 test/96 assertion untuk VIS-01, OPS-01, dan dashboard.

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

## Sprint 2026-12-10 — sinkronisasi dokumentasi

- Memperbarui `progress.md`, `task_plan.md`, `docs/product/PROJECT-MVP-PESANTREN-ONLINE.md`, dan `findings.md` dengan status terkini per 2026-12-07.
- Tidak ada implementasi kode baru; sesi ini hanya menyelaraskan catatan proyek agar Agents Orchestrator dan pekerjaan lanjutan memiliki konteks akurat.
- Branch `main` dengan perubahan lokal uncommitted; tidak ada commit, push, atau deploy.
- Semua bukti runtime lokal (PostgreSQL database-per-tenant, PHPUnit contract suite, browser smoke 15 route) tetap valid.
- Blocker eksternal tidak berubah: Docker executable, akses staging/Hostinger, keputusan Kanban Site.

## Audit 2026-12-10 — PRD Dashboard vs kode terbaru

### Bukti yang sudah ada

- `app/Filament/Platform/Pages/PlatformDashboard.php`, `PlatformOverview`, `PlatformOperationsSnapshot`, dan view widget membentuk dashboard privat `/platform` untuk superadmin platform.
- Snapshot dashboard sudah menggabungkan tenant, pendaftaran, pendampingan, tiket/insiden, agenda, status runtime, serta placeholder kondisi server dan AI. Peringatan “Belum ada data” dipakai ketika adapter belum tersedia, sehingga tidak disimpulkan sebagai sehat.
- `AdminPanelProvider` mendaftarkan resource pusat untuk tenant, pendaftaran, pendampingan, billing, pengumuman, Blog Pusat, dan manajemen proyek; halaman SupportDesk, InstalasiTenant, AktivasiModulTenant, KelolaKuotaPenyimpanan, dan LogGangguan juga tersedia secara lokal.
- Model/editor Blog Pusat menyimpan publikasi lama terpisah dari kolom draf, membatasi publikasi pada host pusat, dan menyediakan pratinjau superadmin. `RichEditor` saat ini hanya menyediakan format teks, tautan, dan gambar sampul melalui `FileUpload`.
- Registry modul dan `PusatModul` sudah membedakan status tersedia, perlu dilengkapi, aktif, dan terkunci; itu belum membuktikan tiap modul punya alur operasional lengkap.

### Gap terhadap PRD-DASHBOARD-PLATFORM.md

- **DASH-01:** 8 shortcut sudah dirender, tetapi URL Server masih mengarah ke direktori tenant, URL AI ke aktivasi modul, dan URL Log Gangguan ke SupportDesk. Dashboard belum memiliki tujuan khusus yang sesuai untuk seluruh shortcut.
- **DASH-01/SUP-03:** CPU, RAM, storage, akun online, bandwidth, dan sebagian health AI masih placeholder adapter. Sumber metrik, interval refresh, rentang grafik, dan definisi online account belum diputuskan/diimplementasikan.
- **REG-01:** lifecycle antrean lokal sudah ada, tetapi tautan aktivasi satu minggu, resend invalidation, pembuatan workspace bersih, email gagal, dan aktivasi idempoten belum dibuktikan end-to-end.
- **BLOG-01/02:** vertical slice editorial lokal sudah ada, tetapi status UI baru draf/terbit; jadwal, pembatalan jadwal, tarik publikasi, konflik dua editor, dan metadata audit lengkap perlu diselaraskan dengan skenario BLOG-01/02.
- **BLOG-03/04:** belum ada model/relasi pustaka media pusat yang mengikat file ke blok/artikel, galeri multi-gambar, audio/video/PDF, visibility privat sebelum publikasi, referensi pemakaian, pencegahan hapus file yang masih dipakai, progres multi-upload, retry sebagian, atau server-side embed allowlist.
- **CHAT-01:** implementasi AI yang ditemukan adalah AI tenant/WhatsApp dan endpoint tenant terautentikasi yang default OFF. Belum ada percakapan guest pusat, identity/session continuity, knowledge scope publik pusat, Customer Service queue pusat, handoff web, unread count, timeout satu jam, atau relinking chat setelah daftar.
- **MSG-01:** service broadcast/WhatsApp tenant sudah ada, tetapi halaman pusat untuk Jadwal Pemeliharaan, audiens/kanal pusat, pratinjau, konfirmasi, pembatalan pengingat, deduplikasi pengiriman, dan status per kanal belum dicocokkan sebagai vertical slice baru.

### Risiko tenant/data

- Media pusat tidak boleh memakai disk atau policy tenant secara tidak sengaja; URL langsung untuk draf/jadwal harus privat sampai artikel terbit, sedangkan media yang dipakai artikel publik tetap tersedia sesuai referensi.
- Live Chat harus memisahkan knowledge platform, knowledge internal tenant, percakapan guest, dan konteks akun setelah pendaftaran. Akses pusat tidak boleh membuka isi internal tenant tanpa izin dan audit.
- Dashboard hanya boleh membaca agregat/telemetri yang memiliki sumber dan definisi. Isi data santri tidak boleh menjadi dasar “kesehatan” atau “keaktifan” tenant.
- Perubahan pada resource pusat tetap harus memeriksa akses server-side untuk URL langsung, Livewire, upload/download, preview, export, cache, queue, dan notifikasi.

### Pertanyaan pemilik produk

1. Apakah `platform_editor` dan `platform_publisher` dipisahkan pada tahap Blog Pusat pertama, atau sementara hanya superadmin platform?
2. Apakah audio, video, PDF, galeri, dan embed wajib masuk irisan BLOG-03 pertama, atau media gambar + blok teks lebih dulu untuk pilot?
3. Provider embed apa yang disetujui, dan apakah fallback selalu menjadi tautan biasa jika provider gagal?
4. Apa sumber pengetahuan AI publik pusat, kebijakan retensi chat guest, jam layanan CS, dan kanal pertama (web saja atau web + WhatsApp)?
5. Sumber dan interval apa yang disepakati untuk metrik Server/AI; kapan dashboard boleh menyebut status “sehat”?
6. Apakah “seluruh modul” berarti semua modul tampil di registry/katalog dengan status, atau setiap modul harus memiliki alur operasional yang diuji sebelum fase dashboard ditutup?

## Perbaikan DASH-01 — shortcut Log Gangguan

- `PlatformOverview` kini menyediakan `logUrl` dari `LogGangguan::getUrl()` dan view memakai URL tersebut untuk pintasan Log Gangguan.
- Regresi dashboard membuktikan URL shortcut bukan lagi `SupportDesk`; test terarah lulus 1 test/2 assertion.
- Server dan AI sengaja belum diarahkan ke halaman baru karena PRD masih memerlukan keputusan apakah halaman khusus dan adapter metrik sudah menjadi gerbang fase dashboard.

## Perbaikan DASH-01 — ringkasan status terfilter

- Ringkasan Pendaftaran/Pendampingan sebelumnya hanya menampilkan angka. Sekarang setiap kartu membawa URL resource dengan `tableFilters.status`, mengikuti pola Filament yang sudah dipakai `KesiapanEmis`.
- Link kartu diberi `color: inherit`, tanpa underline default, hover state, dan `focus-visible`; ini menjaga navigasi keyboard dan keterbacaan pada panel.
- Regresi lulus 2 test/4 assertion. Filter runtime Filament penuh dan browser belum dijalankan.

## Rencana vertical slice per modul

- Dokumen kerja baru: `docs/development/PRD-DASHBOARD-MODULE-PLAN.md`.
- Dokumen tersebut memecah PRD menjadi tujuh irisan: dashboard/detail mitra, pendaftaran/aktivasi, notifikasi pusat, editorial Blog Pusat, media/embed Blog Pusat, Live Chat AI/Customer Service, dan isolasi/pilot.
- Setiap irisan mencatat status lokal, pekerjaan tersisa, keputusan yang harus disetujui, batas server-side, serta gerbang test. Status “ada lokal” tidak diperlakukan sebagai bukti staging atau production.
- Batas arsitektur yang perlu dijaga: `MediaFile` tetap tenant-scoped; media Blog Pusat memerlukan model, policy, disk, visibility, dan referensi penggunaan yang eksplisit untuk scope pusat.
- Pekerjaan kode pertama yang sudah dilakukan adalah DASH-01 yang berisiko rendah dan deterministik. Implementasi BLOG-03/04, CHAT-01, dan MSG-01 menunggu keputusan produk yang memengaruhi storage, knowledge, retensi, kanal, dan alur operasional.

## Implementasi lokal CMS Blog Pusat BLOG-03/04

- `central_media_files` dan `central_article_media` membentuk scope media pusat yang terpisah dari `media_files` tenant. `CentralMediaAttachmentProvider` tidak mengizinkan attachment ID mentah melewati validasi record pusat.
- `CentralBlogMediaController` hanya melayani host pusat. Media draf/terjadwal membutuhkan akun platform; media hanya menjadi publik jika direferensikan versi artikel yang sedang `scopePublished()`.
- `CentralMediaFileResource` menyediakan pustaka media pusat dan menolak penghapusan ketika masih ada referensi. Blok `CentralMediaBlock` merender gambar, audio, video, atau lampiran melalui URL yang sama.
- `CentralArticleContentRenderer` memakai sanitizer untuk elemen artikel dan iframe allowlist dari `VideoEmbed` yang sudah tersedia. Provider awal yang terpakai adalah YouTube/Vimeo; Google Maps belum diaktifkan karena keputusan provider belum diberikan.
- Artikel terjadwal tidak tampil sebelum `published_at`; artikel yang ditarik menjadi draf dan media rujukannya tidak lagi dapat diakses anonim. Ini diuji pada regresi publik/media.
- Bukti historis: 12 test/42 assertion untuk regresi Blog Pusat dan media; 3 test/8 assertion untuk renderer embed/sanitizer pada test terpisah. Suite media/renderer terbaru setelah galeri lulus **11 test/30 assertion**; browser mobile, upload sebagian gagal/retry, alt/caption per gambar, atau autosave/konflik editor masih belum terbukti.

## Implementasi lokal galeri Blog Pusat BLOG-03/04

- `CentralGalleryBlock` mengambil beberapa `CentralMediaFile` bertipe gambar melalui `Select::multiple()` pada editor visual, mempertahankan urutan pilihan, dan merender grid responsif yang sama untuk preview/render publik.
- `CentralMediaLibrary::extractKeys()` mengenali `media_keys` galeri. Referensi dipakai untuk menjaga media publik tetap tersedia dan mencegah penghapusan media yang masih digunakan.
- Bukti: test media/renderer menambahkan pemeriksaan dua referensi galeri dan dua elemen gambar pada hasil render. Per-gambar alt/caption, ganti satu item, dan browser touch layout masih merupakan pekerjaan lanjutan.
- Pustaka media menampilkan daftar pemakaian artikel melalui relasi server-side dan menyediakan filter status/jenis; penghapusan tetap ditolak selama ada referensi.

## Implementasi lokal cover privat Blog Pusat

- Artikel pusat memiliki `featured_media_id` untuk cover terbit dan `draft_featured_media_id` plus marker clear untuk cover draf. Cover baru diunggah ke disk privat pusat, bukan `public` disk.
- `CentralMediaLibrary::syncFeaturedReference()` mencatat cover sebagai usage terpisah (`cover`) pada versi draf/terbit. URL media cover anonim hanya lolos jika artikel terbit merujuknya.
- Form artikel dapat memilih cover dari pustaka atau mengunggah sampul baru saat menyimpan. Halaman publik menampilkan cover melalui controller media pusat; cover legacy tetap dibaca sebagai fallback dan belum dimigrasikan otomatis.
- Bukti: `CentralMediaLibraryTest` + `CentralBlogPublicTest` lulus 14 test/51 assertion, termasuk akses cover sebelum/sesudah publikasi dan HTML halaman artikel.

## Guard konflik editor Blog Pusat BLOG-02/03

- `central_articles.editor_revision` menjadi optimistic lock integer yang dinaikkan pada setiap update model. Token editor menggabungkan revisi dan timestamp.
- `CentralArticleConcurrencyGuard` membaca ulang artikel dari database sebelum `EditCentralArticle` mendaftarkan upload atau menyimpan draf. Token stale menghasilkan `ValidationException`; tidak ada overwrite diam-diam.
- State `editor_loaded_at` diisi ulang setelah save berhasil sehingga alur menyimpan-lanjutkan tetap dapat dipakai.
- Bukti: test guard menerima token terbaru dan menolak token stale; test lulus 2/2 assertion. Browser dua-tab belum dijalankan.

## Implementasi lokal Live Chat AI CHAT-01

- `central_chat_conversations` dan `central_chat_messages` memakai koneksi pusat dan tidak membawa `tenant_id`. Controller memeriksa host pusat sebelum membaca atau menulis percakapan.
- `CentralChatService` membuat token guest acak, hanya menyimpan HMAC, meredaksi PII sebelum persistence, dan mengembalikan riwayat yang aman untuk dirender sebagai teks. Token panjang yang tidak dikenal tidak dapat membuat conversation baru melalui endpoint message/handoff.
- Status `ai`, `handoff`, dan `closed` sudah dimodelkan. Handoff menyimpan pesan sistem antrean dan timeout default 60 menit mengembalikan status ke AI bila tidak ada petugas.
- Session dapat ditautkan ke akun terautentikasi setelah login. Konfigurasi AI pusat dan widget publik default OFF; konfigurasi AI OFF tidak memanggil gateway/provider eksternal.
- Bukti: `CentralChatTest` lulus 6 test/23 assertion, termasuk token tidak tersimpan polos, redaksi email, handoff, timeout, host tenant ditolak, dan relinking akun. Route list menemukan 3 route pusat.
- Batas yang masih terbuka: sumber knowledge publik dan kebijakan prompt, provider/agent AI, inbox Customer Service dan assignment, agent reply/unread, consent/retensi/penghapusan, observability, browser/mobile test, dan keputusan kanal web versus WhatsApp.

## Hardening dan inbox petugas CHAT-01

- Assignment pusat disimpan pada `assigned_to_user_id`; resource Filament `CentralChatConversationResource` membatasi akses dan seluruh action dengan `isPlatformSuperAdmin()`.
- Petugas hanya dapat membalas conversation handoff yang belum ditugaskan atau yang ditugaskan kepadanya. Percakapan yang ditugaskan ke petugas lain ditolak oleh service, bukan hanya disembunyikan oleh UI.
- Thread operator hanya menampilkan `body_redacted`; pesan guest diberi `read_at` saat diambil alih/dibalas. Resource tidak menampilkan `session_hash`.
- Ditemukan dan diperbaiki dua jalur kebocoran PII: response guest sebelumnya mengembalikan input mentah, dan prompt gateway sebelumnya memakai input mentah saat AI aktif. Keduanya sekarang memakai hasil redaksi.
- Bukti: 8 test/32 assertion pada `CentralChatTest`, lint PHP lulus, dan route resource panel terdaftar. Belum ada browser test atau verifikasi panel dengan user superadmin nyata.
- Regresi gabungan CHAT-01 + Blog Pusat/media/renderer lulus **28 test / 95 assertion** setelah migration assignment, cover privat, guard konflik editor, dan metadata dimensi media ditambahkan.

## Metadata media yang terukur

- `central_media_files.width` dan `height` diisi dari bytes gambar yang sudah lolos validasi tipe/ukuran. Nilai null dipertahankan bila extractor tidak dapat membaca file.
- Resource Pustaka Media menampilkan dimensi gambar; durasi audio/video belum diisi karena dependency/extractor durasi belum tersedia dan keputusan penambahan dependency belum dibuat.
- Bukti: test upload gambar 640×360 membaca nilai server-side yang sama; suite media lulus 10 test/28 assertion.

## Ketahanan multi-upload Media Pusat BLOG-03/04

- `CentralMediaFileResource` memakai `FileUpload::multiple()`; `CreateCentralMediaFile` tidak lagi mengambil elemen pertama saja.
- `CentralMediaLibrary::registerStoredPaths()` memproses setiap path secara independen. MIME aktual, ukuran, keberadaan path, dan metadata tetap divalidasi server-side; path yang gagal dibersihkan tanpa menghapus record/file yang berhasil.
- Halaman memberi warning jika hanya sebagian berkas berhasil dan mempertahankan form gagal bila tidak ada satu pun yang berhasil.
- Bukti: `CentralMediaLibraryTest` lulus **12 test / 39 assertion**, termasuk dua file berhasil dalam satu batch, metadata alt text, dan satu file gagal tanpa menghapus file valid.
- Batas yang masih terbuka: progress/retry visual per file belum diverifikasi di browser, belum ada scanning antivirus/kuota/retensi, serta upload via RichEditor masih mengikuti lifecycle Filament dan belum diuji pada ponsel.
- Regresi pusat terbaru (`CentralChatTest`, `CentralBlogPublicTest`, `CentralMediaLibraryTest`, `CentralArticleContentRendererTest`) lulus **30 test / 106 assertion**.

## Metadata dan penggantian item galeri BLOG-03/04

- `CentralGalleryBlock` kini menyimpan `items` berurutan dengan `media_key`, `alt_text`, dan `caption`. Editor dapat menambah, menghapus, mengurutkan, serta mengganti satu gambar melalui repeater; data lama berbentuk `media_keys` tetap didukung.
- Renderer galeri menggunakan alt/caption per item dan tetap dipakai oleh preview serta halaman publik. `CentralMediaLibrary::extractKeys()` mengindeks semua `items` agar referensi media tidak hilang.
- Bukti: `CentralMediaLibraryTest` lulus **13 test / 45 assertion**, termasuk urutan, alt, caption, dan dua referensi galeri. Modal Filament, keyboard/touch interaction, dan browser mobile belum diverifikasi.
- Regresi pusat terbaru setelah perubahan galeri lulus **31 test / 112 assertion** pada CHAT-01, Blog Pusat, media, dan renderer.

## Preview dan edit metadata Pustaka Media BLOG-03/04

- `CentralMediaFileResource` sekarang memiliki thumbnail gambar, aksi pratinjau, dan route edit metadata. `EditCentralMediaFile` hanya mengubah `alt_text`; upload baru disembunyikan pada operasi edit.
- `canEdit()` dan seluruh resource tetap dibatasi `isPlatformSuperAdmin()`. Route media tetap melewati host pusat dan aturan privat/publik yang sama.
- Bukti: `CentralMediaLibraryTest` lulus **14 test / 47 assertion** dan regresi pusat lulus **32 test / 114 assertion**. Browser/UI Filament belum menjadi bukti.

## Fallback tautan embed BLOG-03/04

- `VideoKajianBlock` memiliki toggle `show_as_link`. `VideoEmbed::toLinkHtml()` hanya menghasilkan tautan untuk URL absolut HTTP(S); URL tidak valid atau skema berbahaya kembali ke pesan unsupported tanpa iframe.
- Jalur iframe tidak berubah: URL tetap dinormalisasi ke host YouTube/Vimeo allowlist, sehingga input mentah tidak pernah menjadi `src` iframe.
- Bukti: suite embed/renderer lulus **36 test / 91 assertion**. Google Maps tetap belum diaktifkan sampai provider disepakati.
- Regresi pusat terbaru setelah fallback embed lulus **34 test / 120 assertion**.

## Soft-delete Media Pusat BLOG-03/04

- `CentralMediaFile` sekarang memakai `SoftDeletes`; resource memakai `TrashedFilter`, `RestoreAction`, dan `ForceDeleteAction`. File disk tidak dihapus saat trash.
- Callback `forceDeleted` menghapus file fisik hanya setelah force-delete. `canDelete()` dan `canForceDelete()` sama-sama menolak record yang masih punya referensi artikel.
- Bukti: regresi pusat terbaru lulus **35 test / 128 assertion**, termasuk lifecycle trash/restore/force-delete dan tetap mempertahankan file saat restore.

## Consent eksplisit dan anti-orphan CHAT-01

- `CentralChatService::resolve()` membedakan session baru dari resume session. Session baru tanpa `consent=true` ditolak; session yang sudah menyimpan `consented_at` dapat di-resume tanpa mengirim consent ulang.
- Widget `central-chat` memiliki gate persetujuan eksplisit. `localStorage` hanya dipakai untuk menghindari prompt berulang pada browser yang sama; server tetap memvalidasi consent dan menyimpan `consented_at`.
- `message`/`handoff` tidak lagi memakai jalur create saat menerima token. Token asing menghasilkan 404 tanpa membuat conversation baru, sehingga input token tidak dapat menambah data yatim.
- Route limiter yang tersedia dan dipertahankan adalah `30,1` untuk session/message dan `10,1` untuk handoff. Ini bukti batas anti-spam dasar, bukan kebijakan retensi atau monitoring lengkap.
- Middleware aktif lulus regresi: request ke-31 pada session dan message serta request ke-11 pada handoff menghasilkan `429`. Signature default limiter berbasis IP dan dapat berbagi bucket antar-route; bila owner menginginkan jatah independen per endpoint, route perlu memakai named limiter dengan key yang menyertakan endpoint.
- Karena exception JSON global hanya aktif untuk `/api/*`, controller chat menangkap `ValidationException` dan mengembalikan `422` JSON langsung pada `/chat/central/session`.
- Bukti terbaru: `CentralChatTest` **14 test / 115 assertion**; suite gabungan Chat, Blog publik, Media Library, dan renderer **43 test / 213 assertion** setelah boundary resource inbox tenant; lint PHP serta syntax check JavaScript lulus.
- Risiko tersisa: kebijakan retensi/penghapusan belum ditetapkan, keputusan bucket limiter gabungan versus per-endpoint belum ditetapkan, dan browser/mobile consent flow belum diverifikasi.

## Sinkronisasi rencana dan boundary ISO-01

- Rencana vertical slice sebelumnya tertinggal dari implementasi. `PRD-DASHBOARD-MODULE-PLAN.md` kini mencatat media pusat, editor/renderer Blog, guest Chat, inbox operator, consent, anti-orphan, dan rate-limit runtime sebagai status lokal yang sudah ada, dengan gap yang masih eksplisit.
- Boundary media pusat tidak hanya bergantung pada host: akun tenant yang login di host pusat tetap ditolak saat membuka media draf. Superadmin platform tetap dapat membuka draf, sedangkan media yang dirujuk artikel terbit dapat diakses publik.
- Bukti: test boundary media dan preview tenant masing-masing lulus 1/1 assertion; test resource inbox tenant lulus 2/2 assertion; `CentralMediaLibraryTest` lengkap lulus **16 test / 56 assertion**, `CentralBlogPublicTest` lulus **8 test / 28 assertion**, `CentralChatTest` lulus **14 test / 115 assertion**, dan regresi gabungan terbaru lulus **43 test / 213 assertion**.
- ISO-01 belum selesai: belum ada matriks dua tenant sintetis yang mencakup attachment, knowledge, laporan, chat, dan export sekaligus, serta belum ada bukti browser/staging/production.

## Fondasi MSG-01 — Jadwal Pemeliharaan Pusat

- `PlatformMaintenanceWindow` memisahkan jadwal pemeliharaan pusat dari `PlatformAnnouncement`; scope `all` selalu mengosongkan `tenant_id`, sedangkan scope `tenant` memerlukan tenant pusat yang valid.
- Service lifecycle menolak transisi yang tidak sah dan mengulang operasi terminal secara idempoten. Preview menampilkan audiens, waktu, dan slot pengingat H-24/H-1 tanpa melakukan pengiriman.
- Resource Filament memakai guard superadmin platform dan hanya mengubah status melalui action terkonfirmasi. Delivery channel belum diaktifkan karena keputusan owner belum tersedia.
- PHP lint lulus untuk migration/model/service/resource/pages/test. Test runtime belum dapat dieksekusi karena PostgreSQL lokal tidak aktif; kegagalan yang tercatat adalah `SQLSTATE[08006] connection refused`, bukan assertion code.
- Boot Laravel berhasil dan route Filament pusat terdaftar: `platform/platform-maintenance-windows`, `/create`, dan `/{record}/edit`. Ini membuktikan provider/resource registration, tetapi belum membuktikan persistence atau Livewire runtime.
- Risiko terbuka: keputusan kanal pertama, consent, fallback, retensi log, scheduler/queue, serta browser verification.

## Integrasi dashboard MSG-01 — DASH-01

- `PlatformOperationsSnapshot` sekarang memiliki adapter read-only `maintenance_windows` yang hanya membaca status `scheduled`/`active`, memerlukan `starts_at`/`ends_at`, membuang jadwal yang sudah lewat, dan membatasi hasil ke 10 item.
- Relasi tenant hanya dipakai untuk label audiens di koneksi pusat; jadwal `all` tetap tidak membawa `tenant_id` dan jadwal `tenant` tidak mengubah scope query tenant lain.
- Widget dashboard menampilkan jadwal yang sudah diumumkan/berlangsung dan tidak menampilkan draf atau pembatalan. Delivery email/WhatsApp/push tetap tidak dipanggil.
- Regresi dashboard sudah ditulis untuk snapshot dan Livewire view; setelah PostgreSQL lokal tersedia, suite gabungan MSG-01 + DASH-01 lulus **27 test / 146 assertion**.
- Failure awal pada lifecycle menunjukkan `recover()` memutasi instance `active` yang dipakai caller. Service kini memanggil `fresh()` sebelum transisi `schedule`, `start`, `cancel`, dan `recover`, sehingga snapshot status yang dikembalikan caller tidak berubah diam-diam.

## Panel Detail Mitra baca-saja — DASH-01

- Issue pada tabel kondisi mitra sekarang menjadi tombol keyboard-accessible yang membuka overlay panel melalui Alpine; panel hanya membaca data snapshot dan tidak memiliki action mutasi.
- Panel memperlihatkan status, kendala aktif beserta dampak, jadwal kunjungan terdekat, waktu pemeriksaan terakhir, dan tautan ke resource Detail Mitra untuk perubahan melalui alur modul.
- Bukti: `PlatformOperationsConsoleTest` lulus **12 test / 72 assertion** setelah assertion panel ditambahkan. Struktur Detail Mitra penuh, tab Informasi/Lokasi/Kendala, dan browser/mobile masih terbuka.

## Agenda Pekan/Bulan — DASH-01

- Snapshot dashboard mengambil kunjungan pusat bulan berjalan yang belum dibatalkan/selesai, eager-load tenant dan petugas, lalu menandai item yang berada pada pekan berjalan agar toggle tidak melakukan query tambahan.
- Toggle Pekan/Bulan menggunakan Alpine dan hanya mengubah tampilan data; tidak ada mutasi `PlatformVisitSchedule`, pengiriman notifikasi, atau perubahan status.
- Bukti dasar sebelumnya: `PlatformOperationsConsoleTest` lulus **13 test / 80 assertion**. Navigasi antarbulan, kalender grid penuh, browser mobile, dan staging/production tetap terbuka.

## Detail agenda kunjungan — DASH-01

- `PlatformOperationsSnapshot` sekarang menormalisasi data detail kunjungan yang memang sudah ada di pusat: label jadwal, alamat lokasi, `superadmin_contact`, dan `maps_url` Google Maps. URL hanya dibuat bila alamat tersedia; tidak ada geocoding atau provider eksternal yang dipanggil server.
- Widget agenda memakai panel baca-saja yang dapat dibuka dengan pointer, Enter, atau Space. Escape/tombol Tutup menutup panel. Kontak dan alamat dirender sebagai data ter-escape/Alpine text binding, sehingga tidak menjadi HTML mentah.
- Bukti: `PlatformOperationsConsoleTest` lulus **13 test / 85 assertion**. Acceptance klik/detail agenda lokal tertutup untuk data yang tersedia; rentang kalender antarbulan, browser/mobile, dan runtime production masih belum diverifikasi.

## Navigasi agenda dan riwayat — DASH-01

- Widget `PlatformOverview` sekarang menyimpan bulan agenda sebagai properti Livewire dan mengirim referensi itu ke `PlatformOperationsSnapshot`. Tombol sebelumnya/berikutnya/kembali ke bulan ini hanya memuat ulang snapshot pusat; tidak menulis `PlatformVisitSchedule`.
- Query agenda mempertahankan kunjungan `completed` dan `cancelled` agar jadwal berlalu/dibatalkan tetap tercatat sesuai PRD. Label status dinormalisasi di server agar tampilan tidak menyebut semua status non-scheduled sebagai “Koordinasi”.
- Bukti: 3 test / 21 assertion untuk navigasi/riwayat dan regresi console **16 test / 101 assertion**. Grid kalender penuh dan browser tetap terbuka.

## Halaman tujuan shortcut Server dan AI — DASH-01

- Shortcut Server tidak lagi membuka direktori Mitra; shortcut AI tidak lagi membuka aktivasi modul tenant. Keduanya menuju halaman panel pusat dengan guard server-side yang sama seperti dashboard.
- `PlatformServer` menampilkan kesehatan adapter server, probe database/queue, dan heartbeat runtime. `PlatformAi` menampilkan ringkasan provider, token, gangguan, serta tautan inbox Live Chat Pusat.
- Halaman sengaja read-only dan tidak menampilkan angka palsu. CPU/RAM/storage/akun online/bandwidth/provider/token tetap `unknown` sampai sumber, timestamp, unit, rentang, dan kebijakan stale/error disepakati.
- Bukti: render halaman, tujuan URL, dan penolakan akun tenant diuji melalui `PlatformOperationsConsoleTest`, yang kini lulus **16 test / 103 assertion**.

## Regresi gabungan terbaru — 2026-12-11

- Suite gabungan `CentralArticleContentRendererTest`, `CentralBlogPublicTest`, `CentralMediaLibraryTest`, `CentralChatTest`, dan `PlatformOperationsConsoleTest` lulus **59 test / 316 assertion** pada PostgreSQL lokal.
- Bukti ini menguatkan bahwa perubahan agenda dan halaman Server/AI tidak merusak renderer/editor visual Blog Pusat, preview publik/draf, media pusat, embed, consent/handoff Chat, atau dashboard.
- Bukti belum mencakup browser editorial/mobile, dua tenant lintas attachment/knowledge/report/export, provider email/AI, scheduler delivery, staging, production, atau backup/restore.

## Detail Mitra read-only — DASH-01

- `TenantResource` kini menyediakan `ViewTenant` dengan tab Informasi, Lokasi, dan Kendala & Kunjungan. `canView()` tetap dibatasi `userCanManageTenants()`, dan tombol Edit hanya memakai izin resource yang sama.
- Data modul aktif dibaca dari `TenantModule` pada koneksi pusat; kendala memakai `getActiveIssues()` dan kunjungan dibatasi tenant record dengan status belum selesai. Tidak ada status tenant yang ditulis dari halaman view.
- Bukti: route index/create/view/edit terdaftar dan `TenantResourceTest` lulus **4 test / 19 assertion**, termasuk render tiga tab dengan domain/modul/kunjungan sintetis serta `canView()` yang menolak akun tenant. Browser panel/tab, keyboard tab persistence, dan tampilan mobile masih perlu diverifikasi.

## Regresi lintas vertical slice — 2026-12-11

- Suite gabungan 10 file fitur lulus **75 test / 373 assertion** pada PostgreSQL lokal.
- Cakupan aktual: renderer Blog Pusat, publik Blog, Pustaka Media, Live Chat, Insiden, Pendampingan, Pendaftaran, Detail Tenant, Dashboard Operations, dan Maintenance Window.
- Tidak ditemukan regresi dari integrasi dashboard/MSG-01 maupun halaman Detail Mitra. Hasil tidak menutup acceptance browser/mobile, ISO-01 penuh lintas attachment/knowledge/report/chat/export, atau gate staging/production.

## Boundary lampiran tiket — ISO-01

- `PlatformSupportAttachment` menyimpan `tenant_id` terdenormalisasi selain relasi ke `PlatformSupportTicket`; endpoint unduh sebelumnya memeriksa user/tenant tetapi belum memastikan dua metadata tersebut sama.
- Controller kini membandingkan tenant lampiran dengan tenant tiket dan mengembalikan 404 untuk row tidak konsisten sebelum file disentuh. Ini mengurangi risiko file salah tenant akibat data pusat yang rusak atau manipulasi metadata.
- Regresi `PlatformOperationsConsoleTest` membuat tenant A/B dan attachment B: A mendapat 403, B mendapat 200 dengan `nosniff`, dan attachment yang menunjuk tiket A tetapi membawa tenant B mendapat 404 bahkan untuk superadmin platform. Full console terbaru: **17 test / 108 assertion**.
- ISO-01 belum selesai: knowledge, report, chat, export, cache/queue/notification scope, browser, staging, production, dan dua-tenant matrix lintas semua irisan masih terbuka.

## Grid kalender dashboard — DASH-01

- Agenda Bulan sebelumnya hanya menampilkan daftar terurut; snapshot kini membangun minggu Senin–Minggu dari bulan terpilih, termasuk hari padding sebelum/sesudah bulan dan kelompok kunjungan per tanggal.
- View memisahkan daftar Pekan dari grid Bulan, menandai hari ini, mempertahankan status selesai/dibatalkan, menampilkan empty state, dan memakai tombol fokus-visible yang membuka panel detail lama.
- Regresi agenda lulus **3 test / 28 assertion** dan full console lulus **17 test / 115 assertion**. Tidak ada adapter metrik baru atau data sintetis yang ditambahkan; browser mobile masih perlu diverifikasi.

## Verifikasi export ISO-01 — gap harness

- `KeuanganExportController` membangun query melalui model `Tagihan`/`Pembayaran` yang memakai `BelongsToTenant`, sehingga jalur produksinya tetap bergantung pada konteks tenant.
- Upaya menambah matriks dua tenant pada `KeuanganExportControllerTest` tidak dapat dijadikan bukti karena kelas tersebut memakai `RefreshDatabase`, sedangkan `tenancy()->initialize()` memanggil provisioning database fisik dan PostgreSQL menolak `CREATE DATABASE` di dalam transaksi (`SQLSTATE[25001]`). Perubahan percobaan dibatalkan; tidak ada kode produksi yang diubah.
- `KeuanganExportControllerTest` existing masih memerlukan pemindahan ke harness non-transaksional/disposable database bila ingin dipakai sebagai matriks dua tenant; kelas itu sendiri tidak cocok untuk provisioning database di dalam transaksi.

### Harness khusus berhasil

- `PlatformExportIsolationTest` memakai pola `InteractsWithPpdbTestDatabase` + `createRuntimeTenant`, sehingga dua database tenant dapat dibuat di luar transaksi `RefreshDatabase` dan masing-masing diisi baris `tenants` lokal sebelum FK user/data dipakai.
- Bukti terbaru: **1 test / 6 assertion** lulus untuk `KeuanganExportController::tagihanCsv()` dan `tagihanPrint()`. Tenant A menerima data A; nama dan keterangan tagihan B tidak muncul di CSV maupun HTML laporan.
- Temuan ini menutup bukti lokal report/export dasar, tetapi belum menutup export modul lain, knowledge, chat, cache/queue/notification, browser, staging, atau production.

## Boundary knowledge Live Chat pusat — ISO-01

- `CentralChatService` tidak memakai `Retriever`; saat AI pusat aktif, service mengirim prompt guest teredaksi langsung ke `AiGateway` dengan `ringkasanKonteks` `central guest chat` dan tanpa `context` knowledge.
- Regresi `CentralChatTest::test_chat_pusat_tidak_membaca_korpus_knowledge_tenant` menangkap query database selama pengiriman dan memastikan tidak ada akses ke `ai_chunk` atau `ai_knowledge_source`, serta tenancy tetap tidak terinisialisasi. Bukti: **1 test / 7 assertion lulus**.
- `AiRetrievalSitasiTest::test_isolasi_tenant_korpus_tenant_lain_tidak_bocor` sudah membuktikan korpus tenant A tidak terbaca dari tenant B. Dengan demikian, gap berikutnya bukan pagar query dasar, melainkan keputusan sumber knowledge publik pusat dan matriks lintas cache/queue/notification/chat.

## Queue notifikasi dan cleanup tenancy — ISO-01

- `BroadcastWaJob` sebelumnya menginisialisasi tenancy tanpa `try/finally`; exception pada `BroadcastWaService::execute()` dapat meninggalkan konteks tenant pada worker yang hidup lama.
- Job kini menyimpan penanda apakah konteks dibuat oleh job, menghindari initialize ulang jika tenant sudah sesuai, dan membersihkan konteks hanya bila job memang memilikinya.
- Regresi `NotifDispatcherTest::test_broadcast_job_mengunci_dan_membersihkan_konteks_tenant` lulus **1 test / 8 assertion** termasuk jalur exception. Ini menutup kebocoran lifecycle queue yang ditemukan, tetapi belum membuktikan recipient notification, payload queue, dan cache key lintas dua tenant.

## Queue AI WhatsApp — idempotensi dan cleanup — ISO-01

- `ProsesPesanWaJob` memiliki tiga jalur balasan langsung (mode uji, opt-out, opt-in) yang sebelumnya tidak membawa `meta.balasan_untuk`; retry pada mode uji terbukti menambah satu request WA dan merusak kontrak idempotensi.
- Job kini memuat `AiMessage` lebih awal, menghentikan retry jika sudah ada balasan untuk `wa_message_id`, menyimpan kunci tersebut pada balasan langsung, dan mengakhiri tenancy hanya bila job yang menginisialisasinya.
- `AiWaIntentWaliTest::test_retry_job_pesan_sama_tidak_membalas_dobel` lulus **1 test / 7 assertion** setelah perbaikan. Queue OTP (`SendPesertaOtpJob`) dan matriks recipient/payload lintas tenant masih belum diaudit penuh.

## Prompt cache tenant — ISO-01

- `PromptRegistry` membentuk cache key dari generasi agen, `agentKey`, dan tenant (`_central` untuk pusat), lalu memakai `CentralCache` yang tidak ikut tertag oleh bootstrapper tenancy.
- Regresi `AiPromptRegistryTest::test_isolasi_flag_tenant_lain_tidak_terdampak` dijalankan ulang dan lulus **1 test / 3 assertion**: override nonaktif tenant A tidak memengaruhi resolve tenant B.
- Bukti ini tidak boleh digeneralisasi ke seluruh cache aplikasi; cache non-AI serta kombinasi cache dengan queue/notifikasi masih memerlukan audit dan matriks tenant tersendiri.

## Queue OTP tenant — ISO-01

- `SendPesertaOtpJob` sebelumnya selalu mengakhiri tenancy di `finally`, termasuk saat worker sudah berada di tenant yang sama sebelum job dijalankan.
- Job kini mengikuti pola `initDiSini`: tidak mengganggu konteks tenant yang sudah sesuai, tetapi membersihkan konteks yang dibuatnya sendiri setelah sukses maupun exception.
- `NotifDispatcherTest::test_otp_job_mempertahankan_konteks_yang_sudah_aktif_dan_membersihkan_konteks_miliknya` lulus **1 test / 9 assertion**. Ini menutup lifecycle context OTP, bukan membuktikan pengiriman provider atau recipient lintas tenant.

## Regresi gabungan queue/notifikasi — 2026-12-11

- Setelah hardening tiga job, `AiWaInboundTest` dan `NotifDispatcherTest` dijalankan bersama: **23 test / 104 assertion lulus** dalam sekitar 10 menit pada database disposable.
- Suite membuktikan perubahan lifecycle tidak merusak webhook, opt-in/opt-out, mode uji, retry, broadcast, template, atau OTP. Provider WA/email tetap difake; belum ada bukti pengiriman jaringan produksi maupun matriks recipient/payload dua tenant penuh.

## Fixture pipeline intent dan default mode uji — 2026-12-11

- `AiWaIntentWaliTest` sebelumnya hanya mengaktifkan `fitur_per_peran.wali.chatbot`, sementara `AiTenantSettingDefaults::konservatif()` tetap mengaktifkan `mode_uji_wa`; akibatnya 9 test menerima balasan template mode uji, bukan menjalankan intent/RAG yang ingin diuji.
- Fixture kini mengirim `mode_uji_wa=false` saat mengaktifkan chatbot wali. Ini perubahan test-only dan menjaga default produksi tetap konservatif (`true`).
- Bukti setelah koreksi: **11 test / 111 assertion lulus** untuk verifikasi, intent/tool, RAG, handoff/policy, retry, multi-anak, dan isolasi tenant.

## Browser smoke platform — 2026-12-11

- Server lokal yang sudah aktif diuji dengan Playwright headless. `/platform/login` menampilkan form login dengan HTTP 200 tanpa console/page error; `/platform` tanpa sesi berakhir di `/platform/login`.
- Smoke ini hanya membuktikan route publik login dan redirect middleware. Tidak memakai kredensial atau membuat sesi superadmin browser, sehingga tidak membuktikan render dashboard terautentikasi, tab Detail Mitra, agenda Pekan/Bulan, atau mobile reflow.

## Probe adapter operasional — DASH-01

- `getDbHealth()` kini memakai probe koneksi pusat dan membedakan `ok`/`error`; `getQueueHealth()` memakai driver queue aktif, ukuran antrean, unit `pekerjaan`, serta status `error` bila koneksi gagal.
- Placeholder CPU/RAM/storage/akun online/AI/token tetap berstatus `unknown` dengan label `Belum ada data`; tidak ada angka sintetis yang dipresentasikan sebagai kesehatan.
- Bukti regresi: `PlatformOperationsConsoleTest` lulus **13 test / 80 assertion**.

## 2026-12-11 — REG-01 token aktivasi dan idempotensi

- Lead pusat sekarang menyimpan hash password, bukan password polos; model menyembunyikan field tersebut dari serialisasi.
- Token aktivasi dipisah ke `platform_institution_activation_tokens` agar riwayat token lama dapat diberi status `revoked_at` dan pesan “gunakan tautan email terbaru”, sementara token polos hanya masuk ke mailable.
- Resend dari token kedaluwarsa atau token aktif menerbitkan token baru dan mencabut token sebelumnya. Status email (`pending`, `sent`, `failed`) dan nama pemicu tercatat tanpa menyimpan isi exception atau token.
- Aktivasi mengunci token dan lead, membuat satu tenant, menambahkan domain subdomain, lalu memanggil `TenantProvisioner`. `TenantProvisioner` menolak benturan email dengan akun pusat/tenant lain untuk mencegah admin terlepas dari workspace yang benar.
- Bukti lokal: `PlatformInstitutionLeadTest` **8 test / 44 assertion** lulus, termasuk password hash, latest-only token, expired-link resend, delivery failure, benturan email, activation idempotency, dan akses resource. Masih terbuka: provisioning database tenant nyata, email provider/queue, SOP penerimaan, tenant pilot, dan status Profil/demo.
- Preflight email konflik dilakukan sebelum `Tenant::create`; blok cleanup juga menjaga database fisik tidak tertinggal bila `TenantProvisioner` gagal setelah tenant dibuat.
- Regresi provisioning mengungkap health check lama hanya menghitung `tenant_modules`, sehingga default modul minimal keliru dianggap menu kosong. `TenantHealthCheck` kini menghitung modul core dari `module_registry` dan tetap menghitung modul pilihan dari `tenant_modules`; `TenantHealthCheckTest` **2/24** dan `ProvisioningRegressionTest` **5/15** lulus setelah perbaikan.

## Audit CMS Blog Pusat setelah sinkronisasi PRD — 2026-12-11

- `CentralMediaLibrary` dan resource Filament sudah menangani batas MIME/ukuran, registrasi multi-file per berkas, partial failure, cleanup file yang ditolak, alt text, dimensi gambar, daftar pemakai, edit metadata, soft-delete, dan pembatasan media yang masih dirujuk.
- Editor pusat sudah memakai media pusat yang privat, blok gambar/audio/video/PDF/galeri, embed server-side allowlist, fallback URL HTTP(S), cover media, preview, schedule/withdraw, dan referensi draft/published. Tidak ditemukan gap isolasi baru dari pembacaan kode sempit dan acceptance test yang ada.
- Menambahkan progress/retry per berkas tanpa keputusan retensi berisiko meninggalkan file upload sementara atau membuka retry terhadap objek yang sudah dibersihkan. Menambahkan durasi tanpa library/ffprobe yang disetujui juga akan mengubah dependensi/runtime. Karena itu kedua hal tersebut ditahan sebagai keputusan teknis/hosting, bukan diimprovisasi.
- Role editor/publisher, autosave, kuota, scanning, retensi/orphan, batas media per jenis, dan provider embed masih merupakan keputusan pemilik produk. Fase BLOG-03/04 tetap `in_progress`, tetapi tidak ada perubahan kode aman yang perlu dipaksakan sebelum keputusan tersebut.
- Regresi `CentralMediaLibraryTest` + `CentralBlogPublicTest` dijalankan ulang dan lulus **24 test / 84 assertion**; ini memperkuat bukti galeri per-item dan visibilitas media, tetapi belum menggantikan browser mobile atau runtime staging/production.

## Recipient/payload notifikasi lintas tenant — ISO-01

- `WaGatewayService` membentuk payload dari konteks tenancy aktif, sementara `LogNotifikasi` mengisi `tenant_id` melalui `BelongsToTenant`. Regresi dua tenant kini membuktikan keduanya tetap sejalan untuk target A dan B.
- Bukti: `NotifDispatcherTest` targeted **1 test / 11 assertion lulus** dengan HTTP fake. Ini menutup satu jalur payload/recipient, bukan seluruh queue, cache, push, email, atau scheduler lintas tenant.

## Tab status editorial Blog Pusat — BLOG-01

- PRD meminta tab Semua/Draf/Terjadwal/Terbit. Sebelumnya resource hanya memiliki `SelectFilter` status; `ListCentralArticles` kini menyediakan empat `Tab` dengan `modifyQueryUsing` server-side.
- Regresi `CentralBlogPublicTest::test_daftar_artikel_menyediakan_tab_status_editorial` lulus **1 test / 5 assertion**. Ini menutup gap daftar status, tetapi tidak mengklaim autosave, role editor/publisher, atau browser acceptance.
- Full `CentralBlogPublicTest` lulus **9 test / 33 assertion** setelah perubahan; preview, draft/public version, host boundary, dan jadwal tetap aman.

## Empty state Blog Pusat — BLOG-01

- Empty state sebelumnya hanya memiliki heading/description. Sekarang tersedia action **Tulis artikel pertama** yang terlihat hanya ketika `CentralArticleResource::canCreate()` mengizinkan.
- Bukti: Livewire targeted **1 test / 2 assertion** dan full `CentralBlogPublicTest` **10 test / 35 assertion** lulus. Search-empty recovery tetap mengikuti perilaku filter bawaan Filament dan perlu browser acceptance.

## Alt text sampul per versi artikel — BLOG-01/02

- Form sebelumnya belum menyediakan alt text sampul, dan view selalu memakai `Sampul: {judul}`. Sekarang `featured_alt_text` dan `draft_featured_alt_text` dipisahkan agar penyimpanan draf tidak mengubah metadata versi publik.
- Fallback aman memakai alt text media pusat atau judul artikel bila field artikel kosong. Bukti: targeted **1 test / 6 assertion** dan full `CentralBlogPublicTest` **11 test / 41 assertion** lulus.
- Migration baru belum dianggap diterapkan pada staging/production; browser editor, aksesibilitas visual, dan deploy migration tetap terbuka.

## Pratinjau langsung dari editor — BLOG-02

- Daftar artikel sebelumnya memiliki action preview, tetapi layar edit tidak memiliki jalur preview langsung. `EditCentralArticle` kini menyediakan action `previewDraft` menuju route pusat yang sama, dengan pembukaan tab baru dan keterangan bahwa perubahan harus disimpan terlebih dahulu.
- Bukti: targeted **1 test / 6 assertion** dan full `CentralBlogPublicTest` **12 test / 47 assertion** lulus. Preview masih hanya memuat versi terakhir yang tersimpan; autosave dan browser mobile tetap belum ditutup.

## Tautan publik dari daftar Blog — BLOG-01/02

- Action daftar sebelumnya hanya membuka preview. `CentralArticleResource` kini menyediakan `viewPublic` yang dibatasi `CentralArticle::isPubliclyAvailable()`, sehingga draf dan jadwal masa depan tidak menawarkan URL yang akan 404.
- Bukti: targeted **1 test / 9 assertion** dan full `CentralBlogPublicTest` **13 test / 56 assertion** lulus; action publik dan preview draf tidak dicampur.

## Recovery pencarian kosong Blog — BLOG-01

- Empty state sekarang membedakan daftar benar-benar kosong dari hasil pencarian kosong: action **Hapus filter** hanya terlihat ketika `hasTableSearch()` aktif dan menjalankan `resetTableSearch()` pada komponen Livewire.
- Bukti: targeted **1 test / 2 assertion** dan full `CentralBlogPublicTest` **14 test / 58 assertion** lulus. Browser keyboard/mobile masih perlu verifikasi visual.

## Regresi media setelah metadata sampul — BLOG-03/04

- `CentralMediaLibraryTest` penuh lulus **16 test / 56 assertion** setelah model artikel memiliki alt text publik/draf. Bukti mencakup media pusat privat sebelum publikasi, media publik saat dirujuk, referensi dua artikel, galeri metadata, partial upload, soft-delete/force-delete, dan boundary host/tenant.

## Toggle lebar pratinjau Blog — BLOG-02

- Preview sebelumnya hanya memiliki satu layout. Controller sekarang menormalkan query `viewport` ke `desktop` atau `mobile`; template menampilkan toggle yang dapat diakses dan layout ponsel terbatas.
- Bukti: targeted **1 test / 7 assertion** dan full `CentralBlogPublicTest` **15 test / 65 assertion** lulus. Browser visual desktop/mobile masih perlu dijalankan pada acceptance UI.

## Runtime development dan browser smoke Blog — 2026-12-11

- Pemeriksaan browser pertama gagal HTTP 500 karena database Compose lokal belum menjalankan migration apa pun; pesan PostgreSQL adalah `relation "central_articles" does not exist`.
- Setelah migration lokal dijalankan, `migrate:status` menunjukkan **0 migration pending**. Tidak ada perubahan pada source code, production, staging, atau deployment.
- Playwright headless membuktikan `/blog` HTTP 200 pada desktop `1440x900` dan mobile `390x844`, `<main>` dan skip link tersedia, serta tidak ada console error. Bukti ini menutup smoke route publik dasar, bukan acceptance editor Filament atau preview artikel terautentikasi.

## Media terkunci dan regresi dashboard di Compose — 2026-12-11

- Media yang masih direferensikan artikel tetap tidak dapat dihapus, tetapi sekarang pustaka memberi affordance yang jelas melalui aksi nonaktif **Hapus terkunci** dan alasan pelepasan referensi.
- `CentralMediaLibraryTest` lulus **16 test / 57 assertion** setelah perubahan resource/test.
- Harness database test sebelumnya memaksa host `127.0.0.1`, sehingga tidak dapat dipakai dari dalam service `app`. Override `TEST_DB_*` memperbaiki koneksi tanpa mengubah default script Windows.
- `PlatformOperationsConsoleTest` lulus **17 test / 115 assertion** dengan `APP_ENV=testing`, PostgreSQL Compose, dan database test terpisah. Environment `local` sengaja tetap mengaktifkan pemeriksaan database tenant fisik.

## Isolasi cache surat izin dan batas retry upload — 2026-12-11

- Ditemukan cache key tenant-scoped yang belum aman pada `Modules/Kegiatan/app/Services/SuratIzinSantriService.php`: key lama hanya memakai `izin_id`. Key sekarang memuat tenant dan regresi unit lulus **1 test / 3 assertion**.
- Audit upload tidak menemukan API aman untuk retry per berkas pada kombinasi Filament FilePond + Livewire yang dipakai. Progres per item dan partial failure sudah tersedia; retry memerlukan state/action baru agar tidak mengulang temporary path yang telah dibersihkan atau membuat media duplikat.
- `KegiatanServiceTest` tidak dapat dijadikan bukti runtime Compose karena fixture `Tenant` mencoba `CREATE DATABASE` di dalam transaksi `RefreshDatabase`; masalah ini berada pada topology test tenancy, bukan pada regresi cache key.

## Empty state Pustaka Media — BLOG-03/04

- Resource Pustaka Media Pusat sekarang memiliki empty state dengan jalur unggah langsung dan pemulihan pencarian kosong melalui `resetTableSearch()`. Ini melengkapi pencarian/filter/pratinjau tanpa mengubah policy media atau batas tenant.
- Bukti: `CentralMediaLibraryTest` lulus **16 test / 57 assertion** dan PHP lint resource lulus. Acceptance browser Filament, staging, serta production belum dilakukan.

## Kembalikan ke AI pada inbox Chat — CHAT-01

- Sebelumnya inbox hanya menyediakan ambil antrean, balas, tutup, dan buka kembali; belum ada transisi eksplisit dari petugas kembali ke AI.
- `CentralChatService::returnToAi()` sekarang hanya mengizinkan petugas yang memegang assignment, mengaktifkan status AI, melepas assignment/handoff timestamp, dan menulis pesan sistem audit. Action Filament hanya terlihat untuk petugas yang sesuai.
- Bukti: `CentralChatTest` lulus **18 test / 133 assertion**. Ini menutup transisi status lokal dan route halaman penuh, bukan bukti knowledge provider, SLA, retensi, atau browser lintas halaman saat chat aktif.

## Halaman penuh Live Chat Pusat — CHAT-01

- Route `/chat` sekarang hanya dapat dibuka pada host pusat dan menggunakan partial serta JavaScript chat yang sama dengan bubble. Saat flag `ai.central_chat.enabled` mati, route tidak membuat session dan menampilkan status persiapan.
- Entry `resources/js/central-chat.js` ditambahkan ke `vite.config.js`; build Vite berhasil sehingga `@vite` tidak lagi menghasilkan manifest error saat chat aktif.
- Bukti: `CentralChatTest` targeted lulus **1 test / 4 assertion** untuk host pusat/tenant dan marker halaman penuh. Smoke Playwright desktop `1440×900` dan mobile `390×844` lulus HTTP 200, `<main>`, skip link, dan tanpa console error; interaksi chat aktif, continuity lintas halaman, unread badge, dan keputusan aset maskot masih belum terbukti.

## Badge unread dan status polling Chat — CHAT-01

- `CentralChatService::unreadCount()` menghitung balasan AI, petugas, dan sistem yang belum dibaca. Endpoint `public.chat.central.status` memakai resolve non-create dan tidak memanggil `messagesForGuest()`, sehingga polling tidak membuat orphan atau menandai pesan terbaca.
- JavaScript hanya melakukan polling ketika session sudah consented dan panel bubble tertutup. Saat panel dibuka, `session` mengambil riwayat dan baru kemudian menandai balasan terbaca; pesan sistem handoff sendiri sudah ditandai terbaca karena dibuat sebagai respons yang langsung dilihat pengguna.
- Bukti: `CentralChatTest` penuh lulus **20 test / 146 assertion**, termasuk **12 assertion** untuk unread/status transition dan satu assertion urutan antrean; syntax JavaScript dan build Vite lulus. Browser chat aktif satu-tab, dua-tab, balasan operator, dan unread sudah lulus lokal; staging/production serta aset maskot belum.

## Prioritas antrean CS tertua — CHAT-01

- `CentralChatConversationResource::getEloquentQuery()` sekarang menempatkan status `handoff` sebelum status lain, mengurutkan `handoff_at` ascending dengan `NULLS LAST`, lalu memakai aktivitas terbaru sebagai tie-breaker. Resource menampilkan kolom `Menunggu sejak`.
- Bukti: `CentralChatTest` lulus **20 test / 146 assertion**, termasuk oldest handoff → newer handoff → AI. Ini membuktikan urutan query lokal, bukan SLA atau monitoring produksi.

## Acceptance browser Chat aktif — CHAT-01

- Server lokal pada port `8088` dijalankan dengan flag chat aktif dan database test; `/blog` memuat bubble, consent berhasil membuat session, lalu `/chat` memakai session `localStorage` yang sama tanpa meminta consent ulang.
- Playwright tidak menemukan console error pada alur tersebut. Bukti continuity satu tab sudah ada; acceptance operator/unread lintas panel dilakukan pada uji berikutnya.

## Polling thread saat panel terbuka — CHAT-01

- Browser smoke dengan flag chat aktif menangkap payload status `include_messages=true` saat panel terbuka dan `include_messages=false` saat bubble tertutup; console error tetap kosong.
- Endpoint terbuka memanggil `messagesForGuest()` agar balasan terbaru tampil dan terbaca, sedangkan endpoint tertutup hanya menghitung unread. Uji dengan balasan operator dari database test membuktikan pesan tampil saat panel terbuka dan badge `1` muncul saat panel ditutup; guard `pollGeneration` mencegah respons polling lama mereset badge.

## Acceptance dua-tab dan unread operator — CHAT-01

- Playwright pada server lokal terisolasi menerima balasan operator yang disuntikkan ke database test. Balasan tampil pada panel terbuka, lalu panel tertutup menampilkan badge unread `1`.
- Request status yang tertangkap memakai `include_messages=true` saat panel terbuka dan `include_messages=false` saat tertutup; console error kosong.
- Acceptance browser lokal untuk continuity, balasan operator, dan unread sudah tertutup. Staging/production, push notification, dan aset maskot masih menjadi gate terpisah.

## Guard identitas tenant pada permukaan AI — ISO-01

- `KhadimChatController`, `TanyaUstadzController`, dan `RatingJawabanController` sebelumnya hanya memastikan tenancy aktif, modul AI terlihat, atau flag widget menyala. Guard baru memastikan user yang login memang milik tenant dari domain request sebelum `ModuleService`, `AiGateway`, `EscalationService`, atau `ResearchTelemetry` membaca/menulis konteks tenant.
- Skenario akun tenant A pada domain tenant B menghasilkan **403** dan tidak pernah mencapai service lanjutan. Bukti: `TenantAiChatIsolationTest` lulus **3 test / 3 assertion**.
- Ini menutup satu celah boundary runtime, tetapi belum menggantikan matriks dua tenant untuk knowledge, cache, queue, notification non-AI, browser, staging, dan production.

## Audit retry upload Media Pusat — BLOG-03/04

- `FileUpload::multiple()` sudah memberi retry transport per item melalui FilePond. Ini berbeda dari retry registrasi server setelah path temporary berhasil diunggah tetapi gagal masuk ke `CentralMediaFile`.
- `CreateCentralMediaFile` saat ini hanya memberi warning partial failure, sedangkan `CentralMediaLibrary::registerStoredPaths()` mengembalikan alasan gagal dan membersihkan path yang ditolak. Belum ada token/state retry yang bisa menjamin idempotensi.
- Jangan menambahkan tombol retry yang hanya mengulang path lama: path temporary dapat kedaluwarsa, file valid dapat terduplikasi, dan kegagalan MIME/ukuran dapat menjadi loop. Acceptance yang harus dipenuhi: nama/alasan/status per item, retry hanya item gagal, tepat satu row/file saat sukses, expired path meminta unggah ulang, dan cleanup/scanning/kuota/retensi memiliki kebijakan eksplisit.
- Audit agent tidak mengubah kode; bukti media terbaru tetap `CentralMediaLibraryTest` **16 test / 57 assertion**.

## Audit cache tenant non-AI — ISO-01

- `EmbedWidgetController` memakai key `embed-widget-data-{tenant_id}`. `PublicDirectoryApiController` memakai key terpisah untuk status/gender dan selalu menambahkan `tenant('id')`; data callback juga memakai model tenant-scoped.
- `SuratIzinSantriService` sudah diuji dengan key tenant + izin. `CentralCache` tidak boleh dipaksa tenant-scoped karena dipakai untuk circuit breaker provider dan router pusat; `PromptRegistry` membedakan tenant pada key prompt.
- `PanelMasukController` memakai `panel-link:{nonce}` untuk pencegahan replay, bukan cache data tenant. Tidak ditemukan key non-AI yang menggabungkan payload tenant dengan key tenant lain dalam audit ini.
- Bukti baru: `EmbedWidgetTest::test_cache_widget_tetap_terpisah_antar_tenant` dan `PublicDirectoryApiTest::test_cache_direktori_santri_tetap_terpisah_antar_tenant` masing-masing lulus **1 test / 4 assertion** setelah fixture mengakhiri tenancy A sebelum request B. Ini menutup bukti widget/direktori cache dasar, bukan seluruh cache aplikasi atau browser service worker.

## Boundary queue broadcast antar-tenant — ISO-01

- `BroadcastWaJob` menginisialisasi konteks berdasarkan `tenantId`, lalu mengambil `BroadcastWa` melalui model dengan `TenantScope`. Job yang membawa tenant B tidak dapat menemukan record broadcast tenant A.
- Regresi membuktikan `BroadcastWaService::execute()` tidak dipanggil pada mismatch dan `finally` tetap mengakhiri tenancy yang dibuat job. Bukti: `NotifDispatcherTest::test_broadcast_job_tidak_dapat_mengambil_broadcast_tenant_lain` lulus **1 test / 3 assertion**.
- Ini memperkuat boundary queue broadcast, tetapi belum membuktikan semua job notifikasi, scheduler, provider eksternal, atau matriks recipient dua tenant penuh.

## Boundary queue OTP antar-tenant — ISO-01

- `SendPesertaOtpJob` menerima tenant ID eksplisit, menginisialisasi konteks tersebut, lalu `TemplateNotifikasi::query()` memakai `TenantScope`. Regresi dua tenant memastikan template dengan kode sama dari tenant A tidak dipakai saat payload job menunjuk tenant B.
- Renderer dan gateway mock menerima template B serta tenant key B; `finally` mengakhiri konteks yang dibuat job. Bukti: `NotifDispatcherTest::test_otp_job_mengambil_template_dari_tenant_payload_job` lulus **1 test / 11 assertion**.
- Primary key template tidak dipakai sebagai identitas lintas tenant dalam assertion karena database tenant uji bersama dapat menghasilkan ID yang sama; tenant key adalah boundary yang benar.

## Guard ekspor draf AI — ISO-01

- Tiga endpoint ekspor `DrafSoalCetakController`, `DrafRppCetakController`, dan `DrafIkhtisarCetakController` sebelumnya hanya menguji permission setelah tenancy aktif. Guard kini memastikan user login berasal dari tenant domain aktif sebelum permission atau query draf dijalankan.
- Pemeriksaan lintas-tenant ekspor menolak ketiga endpoint dengan **1 test / 3 assertion**; suite generator soal lulus **12 test / 104 assertion**; ekspor RPP lulus **1 test / 12 assertion**; handout ikhtisar lulus **1 test / 15 assertion**.
- Isolasi database-per-tenant tetap menjadi lapisan utama untuk row draf/approval; guard ini menutup risiko sesi autentikasi tenant lain yang terbawa ke domain aktif. Browser, staging, production, dan provider eksternal belum diverifikasi.

## Callback gagal job AI dan konteks worker — ISO-01

- Empat job AI sudah benar saat `handle()` berjalan dari central, tetapi callback `failed()` sebelumnya hanya menginisialisasi tenant bila worker tidak sedang tenancy. Worker long-running yang membawa tenant berbeda dapat menandai row gagal pada database yang salah.
- Callback kini membandingkan tenant aktif dengan `tenantId` payload, mengakhiri konteks yang tidak cocok, lalu menginisialisasi tenant target dan membersihkannya pada `finally`.
- Regresi ingest dengan tenant lain yang sengaja aktif lulus **1 test / 4 assertion**, dan suite ingest lengkap lulus **10 test / 46 assertion**. Pola yang sama diterapkan pada generator soal, RPP, dan ikhtisar; lint keempat job juga lulus.

## Smoke browser dashboard mobile — DASH-01

- Browser headless pada viewport `390×844` berhasil memuat `/platform/login` dari server lokal port `8000`; heading, form login, dan tautan publik ter-render.
- Tidak ada `pageerror` atau console error. Pemeriksaan ini hanya guest/login surface karena tidak memakai kredensial; dashboard superadmin terautentikasi dan interaksi Livewire masih perlu browser session khusus.

## Isolasi halaman notifikasi antar-tenant — ISO-01

- Audit Orchestrator menemukan `AkunNotifikasiTest` sebelumnya hanya menguji pemisahan antar-user dalam satu tenant. Regresi A/B baru menggunakan target email identik pada dua tenant untuk menguji boundary sebenarnya.
- Request tenant A hanya mengembalikan payload tenant A; payload tenant B tidak terbaca. Ini terjamin oleh `LogNotifikasi` yang memakai `BelongsToTenant`/`TenantScope`, sehingga tidak ada perubahan controller yang diperlukan.
- Bukti: targeted **1 test / 3 assertion** dan suite lengkap **6 test / 18 assertion**.

## Guard akun tenant — ISO-01

- `AkunController` sebelumnya mempercayai objek user dari middleware `auth` tanpa membandingkan `tenant_id` dengan tenant hasil resolusi host. Sesi yang terbawa dari tenant A ke host B dapat mencapai payload profil atau alur ubah password.
- Guard baru fail-closed dengan 403 sebelum payload profil, validasi password, atau `save()` dijalankan jika identitas tenant tidak cocok.
- Bukti lintas-tenant: **1 test / 3 assertion**; suite akun/notifikasi **7 test / 21 assertion**. Tidak ada provider eksternal, staging, production, commit, push, atau deploy.

## Guard session Portal Wali lintas tenant — ISO-01

- Middleware `EnsureUserIsWali` sebelumnya hanya memeriksa role/permission. Karena objek user dapat sudah berada di session saat host berganti, pemeriksaan itu belum cukup untuk membuktikan identitas tenant.
- Guard sekarang membandingkan `User::tenant_id` dengan tenant aktif pada middleware dan resolver konteks Portal Wali. Ini menutup dashboard, halaman santri, finansial, notifikasi, izin, pembayaran, dan endpoint lain yang berada di bawah middleware `wali` sebelum service membaca data.
- Bukti: request tenant B dengan session wali tenant A menghasilkan **403**; targeted **3 test / 3 assertion** dan suite `PortalWaliAccessTest` **4 test / 7 assertion**. Tidak ada Docker, provider eksternal, staging, production, commit, push, atau deploy.

## Bukti recovery tenant lokal — PIL-01/02

- Implementasi lokal sudah memiliki backup database/file tenant, restore CMS yang membatasi dump pada scope CMS, recovery gate yang hanya menerima superadmin platform, serta reset tenant yang melakukan backup pengaman sebelum menghapus data.
- Suite `CadanganPemulihanTest`, `CadanganWebsiteTest`, `TenantRecoveryGateTest`, dan `TenantResetTest` lulus **10 test / 41 assertion**.
- Ini memperkuat bukti kode lokal, tetapi tidak membuktikan restore production, integritas storage eksternal, jadwal backup, drill pilot, atau runbook operasional.

## Draft runbook penerimaan pilot — PIL-01/02

- Runbook baru memisahkan pemeriksaan lokal, staging, dan produksi. Isinya mencakup host dan autentikasi, CMS/media, Chat, matriks dua tenant, recovery, serta kondisi yang harus menghentikan pilot.
- Runbook merujuk suite recovery **10 test / 41 assertion** dan tidak menyalin kredensial, token, data santri, atau detail rahasia dari environment.
- Dokumen belum menjadi bukti drill. Scope pilot, akun uji, provider eksternal, jadwal backup, dan RTO nyata tetap harus disetujui serta diukur pada environment yang dituju.

## Sinkronisasi PRD dan health lokal — PIL-01/02

- PRD Dashboard utama sekarang mengarahkan pembaca ke runbook pilot, dan README operasional mencatat status per 11 Desember 2026.
- `http://localhost:8000/up` merespons HTTP **200** dengan label `Application up` pada pemeriksaan lokal.
- Respons ini tidak boleh dipakai sebagai bukti health production, routing Traefik, atau penerimaan pilot.

## Smoke browser publik desktop dan mobile — DASH-01/CHAT-01/BLOG-01

- Playwright menguji `/`, `/blog`, `/platform/login`, dan `/chat` pada desktop `1440×900` serta ponsel `390×844`.
- Delapan kombinasi route/viewport lulus HTTP 200, memiliki satu `<main>`, dan tidak menghasilkan page error atau console error.
- Keterbatasan tetap berlaku: belum ada kredensial yang dipakai, sehingga dashboard terautentikasi, editor Filament, upload media, dan Chat aktif belum terbukti melalui browser.

## Guard session Jemaah lintas tenant — ISO-01

- `EnsureUserIsJemaah` sebelumnya hanya memeriksa role dan permission. Sesi user Jemaah tenant A yang dibawa ke host tenant B dapat melewati pemeriksaan identitas bila tidak ada perbandingan tenant.
- Guard kini fail-closed sebelum alur Jemaah berjalan: tenancy wajib aktif, `User::tenant_id` harus sama dengan tenant aktif, dan role/permission Jemaah tetap wajib terpenuhi.
- Test launcher controller langsung juga diperbaiki agar memasang `Request` dengan host tenant terdaftar; production `TenantLoginDomain` tetap menolak host yang tidak terdaftar.
- Bukti terarah: **2 test / 2 assertion lulus** untuk launcher dan session lintas-tenant. Suite penuh `JemaahAuthFlowTest` kemudian lulus **12 test / 58 assertion** setelah PostgreSQL lokal pulih; percobaan sebelumnya terhenti karena shared memory database, bukan kegagalan assertion aplikasi. Tidak ada perubahan production, staging, provider eksternal, commit, push, atau deploy.

## Gap otorisasi editorial Blog Pusat — BLOG-01/02

- PRD menetapkan penulis berizin dapat membuat/menyunting/pratinjau, sedangkan penerbit berizin dapat menjadwalkan, menerbitkan, dan menarik tulisan; satu orang boleh memegang kedua izin.
- Kode saat ini masih memusatkan akses panel dan `CentralArticleResource` pada `isPlatformSuperAdmin()`. `AdminPanelProvider` juga menolak akun pusat non-superadmin, sehingga permission editorial baru tidak bisa dipakai tanpa keputusan tentang model akun pusat, role, dan akses panel.
- Ini bukan gap yang aman ditutup hanya dengan menyembunyikan action: URL resource, Livewire, dan action publikasi harus mengikuti permission server-side yang sama. Keputusan owner diperlukan sebelum implementasi RBAC editorial.
- Regresi `CentralBlogPublicTest` tetap lulus **15 test / 65 assertion** setelah audit; tidak ada perubahan kode autentikasi atau publikasi yang dilakukan.

## Acceptance skip link publik — WEB-04/DASH-01/CHAT-01/BLOG-01

- Smoke browser lokal menguji `/blog`, `/platform/login`, dan `/chat` pada desktop `1440×900` serta ponsel `390×844`; seluruh kombinasi lulus HTTP 200, satu `<main>`, dan tanpa page/console error.
- Acceptance pointer menemukan bug nyata pada skip link Blog: link berada di bawah header sticky karena `z-index: 20` berhadapan dengan header `z-index: 50`, sehingga pointer click terintersep.
- Fix `resources/css/public-home.css` menaikkan skip link menjadi `z-index: 100`. Setelah `npm run build`, pointer click berhasil dan `document.activeElement.id` menjadi `main` pada kedua viewport. Ini menutup acceptance keyboard/pointer untuk skip link publik, bukan dashboard terautentikasi atau editor Filament.

## Regresi media dan renderer setelah build — BLOG-03/04

- `CentralMediaLibraryTest` dan `CentralArticleContentRendererTest` lulus bersama **21 test / 71 assertion** setelah build asset publik.
- Tidak ditemukan regresi pada referensi media, visibility privat/publik, renderer blok, atau fallback embed. Ini tetap bukti lokal; keputusan kuota, scanning, retensi, durasi media, dan browser editor belum tertutup.

## Draf Blog Pusat boleh disimpan parsial — BLOG-01/02

- PRD menyatakan editor dapat menyimpan draf walau judul dan isi belum lengkap. Form sebelumnya menerapkan `required` tanpa membedakan status draf dari artikel yang akan terbit.
- `CentralArticleResource` kini memakai validasi kondisional: judul, slug, dan isi wajib untuk `published`/`scheduled`, tetapi opsional untuk `draft`. Schema pusat mengizinkan nilai nullable pada tiga kolom tersebut; RichEditor boleh menyimpan representasi kosong `<p></p>` yang tidak dipublikasikan.
- Bukti: targeted **3 test / 18 assertion** dan full `CentralBlogPublicTest` **18 test / 83 assertion** lulus pada PostgreSQL lokal. Migration `2026_12_11_000014_allow_incomplete_central_drafts` diterapkan hanya ke `pesantren_test_asrama_solo`.
- Ini menutup penyimpanan draf parsial, indikator waktu simpan manual, dan peringatan perubahan belum tersimpan; autosave, indikator koneksi/gagal, RBAC editor/publisher, atau acceptance browser Filament masih terbuka.

## Guard waktu jadwal Blog Pusat — BLOG-01/02

- Sebelumnya `CreateCentralArticle` dan `EditCentralArticle` memberi default `now()` untuk status `scheduled`, sehingga pilihan jadwal yang kosong atau lampau dapat berubah menjadi terbit segera.
- Guard bersama `ValidatesCentralArticleSchedule` kini menolak `scheduled` tanpa `published_at` masa depan; field form juga wajib untuk status tersebut. Status `published` tetap memakai `now()` sebagai default yang sah.
- Bukti: regresi terarah **1 test / 10 assertion** dan full `CentralBlogPublicTest` **19 test / 93 assertion** lulus pada PostgreSQL lokal.

## Autosave draf Blog Pusat — BLOG-01/02

- Autosave diterapkan hanya pada halaman Edit untuk record yang sudah ada. `live(debounce: 1200)` pada field editorial memicu `EditCentralArticle::autosave`, yang memakai jalur `save(false, false)` sehingga tidak redirect dan tidak mengirim notifikasi manual berulang.
- Autosave tetap melewati `CentralArticleConcurrencyGuard`, validasi status/jadwal, registrasi cover, sinkronisasi referensi media, dan authorization resource. Jika validasi gagal, event gagal dikirim dan tombol Simpan manual tetap tersedia.
- Footer editor menampilkan status `Menyimpan…`, waktu terakhir tersimpan, dan `Gagal menyimpan otomatis` melalui event browser; Create sengaja tidak autosave karena belum memiliki record.
- Autosave mencakup meta title selain judul, slug, ringkasan, isi, meta description, dan alt text.
- Bukti: targeted autosave **1 test / 6 assertion**, kontrak status render **1 test / 3 assertion**, dan full `CentralBlogPublicTest` **21 test / 102 assertion** lulus pada PostgreSQL lokal. Acceptance browser editor, upload, dan recovery koneksi masih terbuka.

## Fail-closed notifikasi push dan payload queue lintas-tenant — ISO-01

- `PushNotificationService` sebelumnya hanya mengandalkan `TenantScope`. Guard eksplisit sekarang mewajibkan tenancy aktif dan `User::tenant_id` sama dengan tenant aktif sebelum membaca atau mengirim subscription.
- Bukti: `WebPushTest` penuh **8 test / 15 assertion** lulus, termasuk tanpa konteks tenant dan user dari tenant lain; tidak ada jaringan Web Push nyata karena VAPID test kosong.
- `BroadcastWaService` sudah mengirim `tenantId`, tetapi kontrak producer sebelumnya belum memiliki bukti A/B. `NotifikasiServiceTest` sekarang membuat tenant ID unik, membersihkan database tenant fixture, dan memverifikasi dua job dengan `broadcastId`–`tenantId` berpasangan serta queue `broadcast`; suite penuh **4 test / 16 assertion** lulus.
- Ini memperkuat ISO-01 untuk queue/notifikasi non-AI, tetapi belum menggantikan matriks cache, scheduler, provider eksternal, staging, atau production.

## Named limiter Live Chat antar-operasi — CHAT-01

- Laravel `throttle:30,1`/`throttle:10,1` numerik hanya membentuk signature berbasis host + IP. Akibatnya request session, message, dan handoff dari IP yang sama berbagi bucket walaupun angka batasnya berbeda.
- Route pusat kini memakai named limiter `central-chat-session`, `central-chat-status`, `central-chat-message`, dan `central-chat-handoff`. Masing-masing menggunakan kunci `operasi + host pusat + IP`, dengan batas 30/60/30/10 per menit.
- Bukti: `CentralChatTest` penuh lulus **22 test / 269 assertion**, termasuk status ke-61, 30 session lalu 30 message dan handoff pada IP yang sama. Batas individual ke-31/ke-11 tetap diuji dan ditolak `429`.
- Ini menutup bug bucket antar-route pada konfigurasi lokal. Pemilihan key produksi (IP versus session/edge identity), burst policy, trusted proxy, provider AI, knowledge, retensi, dan observability tetap merupakan keputusan/gate terpisah.

## Antrean Live Chat pada dashboard pusat — DASH-01/CHAT-01

- Snapshot dashboard sebelumnya sudah memiliki dukungan/maintenance, tetapi belum membawa antrean Customer Service Live Chat sebagai metrik operasional. Implementasi baru hanya membaca conversation berstatus `handoff` pada koneksi pusat.
- Payload `chat` berisi `available`, `handoff_count`, dan `oldest_handoff_at`. Tidak ada interpretasi SLA, perubahan status, atau query tenant; tabel yang belum termigrasi menghasilkan status belum tersedia.
- Widget `/platform` menampilkan jumlah chat menunggu, waktu tunggu tertua, dan tautan ke `CentralChatConversationResource`. Handoff tertua tetap menjadi sumber urutan inbox yang sudah diuji di resource Chat.
- Bukti: `PlatformOperationsConsoleTest` penuh lulus **19 test / 125 assertion**, termasuk dua handoff dan satu conversation AI; targeted panel lulus **1 test / 7 assertion**.
- Gap tetap: SLA numerik, sumber telemetry eksternal, browser superadmin, staging, production, serta provider AI/knowledge masih belum disetujui atau diverifikasi.

## Regresi gabungan Chat dan Dashboard terbaru — 2026-12-11

- `CentralChatTest` + `PlatformOperationsConsoleTest` lulus bersama **41 test / 394 assertion** pada PostgreSQL lokal.
- Bukti mencakup limiter session/status/message/handoff, host/tenant boundary, inbox dan unread, snapshot antrean handoff tertua, agenda/maintenance/dashboard adapters, serta penolakan akses akun tenant.
- Hasil ini tidak membuktikan provider AI, kanal notifikasi, telemetry eksternal, browser superadmin, staging, atau production.

## Guard preview reminder pemeliharaan — MSG-01

- Regression baru memeriksa bahwa `PlatformMaintenanceService::preview()` menghitung reminder H-24 dan H-1 berdasarkan jadwal mulai.
- `delivery_enabled` tetap `false`, sehingga preview tidak menyiratkan pengiriman dan tidak menyalakan channel, queue, atau scheduler eksternal.
- `PlatformMaintenanceWindowTest` terbaru lulus **8 test / 21 assertion**; gabungan dengan `PlatformOperationsConsoleTest` menjadi **27 test / 146 assertion**.
- Keputusan kanal pertama, consent penerima, fallback, retensi log, dan scheduler tetap terbuka.

## Dashboard fail-closed untuk migration insiden — DASH-01/OPS-01-UJI

- `PlatformOperationsSnapshot` sebelumnya menjalankan query `platform_incidents` tanpa guard tabel, berbeda dari adapter dashboard lain yang sudah fail-closed.
- Snapshot kini memeriksa migration insiden dan mengembalikan `active_incidents`/`recovered_incidents` kosong bila tabel belum tersedia atau query gagal; ini bukan status sehat dan tidak menghapus data.
- Bukti: `PlatformIncidentTest` + `PlatformOperationsConsoleTest` lulus **22 test / 145 assertion** pada PostgreSQL lokal.

## Matriks isolasi lintas permukaan — ISO-01

- Regresi gabungan `PlatformExportIsolationTest`, `TenantAiChatIsolationTest`, `AiIngestRagTest`, `NotifDispatcherTest`, `WebPushTest`, `EmbedWidgetTest`, `PublicDirectoryApiTest`, dan `SuratIzinSantriServiceTest` lulus **46 test / 196 assertion**.
- Bukti mencakup pemisahan data tenant A/B pada knowledge, export/report, cache publik, queue notifikasi, Web Push, direktori, dan media/izin; `CentralChatTest` terpisah mengunci host pusat, consent, redaksi, serta larangan query knowledge tenant.
- Tidak ada provider eksternal nyata. Acceptance browser authenticated, staging, production, backup/restore production, dan tenant pilot tetap belum terverifikasi.

## Checklist keputusan owner terpusat — PRD planning

- Pertanyaan yang sebelumnya tersebar kini memiliki ID `DEC-DASH-METRICS`, `DEC-BLOG-RBAC`, `DEC-MEDIA-POLICY`, `DEC-EMBED-PROVIDER`, `DEC-CHAT-KNOWLEDGE`, `DEC-CHAT-RETENTION`, `DEC-CHAT-OPS`, `DEC-MSG-CHANNEL`, `DEC-PILOT`, dan `DEC-RELEASE-GATE`.
- Ini adalah artefak koordinasi, bukan keputusan produk. Implementasi yang bergantung pada ID tersebut tetap ditahan agar tidak mengunci provider, retensi, kanal, role, atau sumber metrik tanpa persetujuan.

## Preview reminder dan registrasi media idempoten — 2026-12-11

- View preview jadwal pemeliharaan sebelumnya sudah menerima `reminder_24h_at` dan `reminder_1h_at` dari service, tetapi belum menampilkannya. View kini menampilkan kedua waktu tersebut dan tetap memberi label delivery belum aktif saat `delivery_enabled=false`.
- `central_media_files.path` bersifat unik. Registrasi path yang sama kini idempoten untuk row aktif, batch duplicate dideduplikasi, dan race duplicate tidak menghapus file yang sudah dimiliki row pertama. Row soft-deleted tidak dihidupkan kembali; pengguna diminta mengunggah ulang.
- Bukti: `CentralMediaLibraryTest` lulus **17 test / 62 assertion**, `PlatformMaintenanceWindowTest` lulus **9 test / 26 assertion**, dan gabungannya lulus **26 test / 88 assertion** pada PostgreSQL lokal.
- Perubahan ini sengaja tidak memilih kuota, scanning, retensi/orphan cleanup, provider embed, kanal delivery, atau role editorial; semua tetap menunggu keputusan owner.

## Audit retry registrasi media per berkas — BLOG-03/04

- `FileUpload::multiple()` sudah menangani retry transport melalui FilePond, tetapi `CreateCentralMediaFile` menerima path temporary sekaligus dan langsung mendaftarkannya tanpa state retry yang persisten per item.
- Idempotensi path aktif kini menutup risiko duplikasi pada pengiriman ulang yang masih valid. Risiko path temporary yang kedaluwarsa, status item sukses/gagal, dan cleanup tetap belum memiliki kontrak runtime.
- Acceptance retry yang harus dipenuhi sebelum UI diaktifkan: retry hanya item gagal; item sukses tidak ditulis ulang; sukses menghasilkan tepat satu row/file; path expired meminta unggah ulang; kegagalan permanen tidak masuk retry loop.
- Kesimpulan audit: tidak menambahkan tombol retry semu. `DEC-MEDIA-POLICY` diperlukan untuk menetapkan scanning, kuota, retensi, dan orphan cleanup yang memengaruhi lifecycle tersebut.

## Fallback tautan embed publik — BLOG-03/04

- `VideoEmbed::toIframeHtml()` sekarang menambahkan tautan sumber HTTP(S) yang sudah di-escape di bawah iframe provider yang diizinkan. Jika URL tidak cocok provider, renderer menampilkan pesan unsupported dan tautan sumber aman tanpa iframe.
- Fallback tidak menerima `javascript:`, `data:`, URL invalid, atau HTML mentah. Perubahan ini tidak menambah provider dan tidak mengubah allowlist iframe YouTube-nocookie/Vimeo.
- Bukti: `CentralArticleContentRendererTest` lulus **5 test / 17 assertion** dan gabungan dengan `CentralMediaLibraryTest` lulus **22 test / 79 assertion** pada PostgreSQL lokal.
- Skenario jaringan provider benar-benar mati belum dapat disimulasikan oleh feature test; tautan fallback membuktikan jalur render, bukan ketersediaan eksternal provider.

## Audit timeout handoff Live Chat — CHAT-01

- Timeout saat ini bersifat request-time: `resolve()` memanggil `refreshHandoffTimeout()`, lalu status `handoff` yang melewati 60 menit diubah menjadi `ai`, `handoff_at` dikosongkan, dan satu pesan sistem `handoff_timeout` ditulis. Jalur ini dipakai sebelum session/status/message/handoff melanjutkan proses.
- Test yang ada membuktikan perubahan status dan pesan sistem setelah 61 menit, tetapi belum menetapkan bagaimana inbox memperlakukan pertanyaan yang belum dijawab setelah AI aktif kembali. Query inbox hanya memprioritaskan status `handoff`, sehingga percakapan timeout tidak lagi berada di antrean handoff.
- Keputusan produk yang diperlukan: apakah status AI setelah timeout cukup menjadi riwayat, atau harus memiliki flag/antrean follow-up yang tetap terlihat petugas tanpa menghentikan AI. Ini dimasukkan ke `DEC-CHAT-OPS`; tidak ada patch data atau scheduler yang ditebak.

## Guard waktu mulai pemeliharaan — MSG-01

- Form sebelumnya hanya membatasi `ends_at` setelah `starts_at`; service dapat menerima jadwal lampau bila dipanggil lewat action/server-side path.
- `PlatformMaintenanceService::schedule()` kini menolak `starts_at <= now()`, dan `PlatformMaintenanceWindowResource` memberi `minDate(now())` sebagai bantuan UX. Guard utama tetap berada di service.
- Bukti: `PlatformMaintenanceWindowTest` lulus **10 test / 27 assertion**, termasuk pengumuman lampau yang ditolak tanpa perubahan status atau delivery.

## Urutan prioritas kondisi mitra — DASH-01

- Snapshot dashboard sebelumnya mengurutkan tenant berdasarkan dampak lalu langsung mengurutkan ulang berdasarkan nama. Karena itu prioritas dampak tidak menjadi urutan final yang dapat diandalkan.
- Comparator server-side sekarang mempertahankan prioritas dampak (`critical`, `high`, `medium`, `low`, `none`) dan hanya memakai nama sebagai tie-breaker. Ini tetap read-only dan tidak mengubah sumber atau cakupan data tenant.
- Regresi `PlatformOperationsConsoleTest::test_tabel_kondisi_mitra_mengurutkan_dampak_sebelum_nama` lulus **1 test / 3 assertion**; suite console penuh terbaru lulus **20 test / 134 assertion**.
- Tidak ada keputusan owner baru yang terkunci. Sumber metrik Server/AI dan acceptance browser authenticated tetap menjadi gap DASH-01.

## Guard timeout setelah takeover petugas — CHAT-01

- Timeout handoff sebelumnya hanya memeriksa status dan umur `handoff_at`; percakapan yang sudah memiliki petugas juga berisiko diubah kembali menjadi AI.
- Guard kini mensyaratkan `assigned_to_user_id` masih kosong. Percakapan yang sudah diambil tetap handoff, assignment tetap utuh, dan pesan sistem timeout tidak dibuat.
- Bukti: `CentralChatTest` penuh lulus **23 test / 272 assertion**, termasuk regresi takeover berumur 61 menit.
- Gap PRD yang berbeda tetap terbuka: setelah timeout tanpa takeover, pertanyaan berubah menjadi AI dan belum memiliki kontrak follow-up queue terpisah; ini masih dicatat pada `DEC-CHAT-OPS`.

## Regresi gabungan Chat dan Dashboard setelah guard takeover — CHAT-01/DASH-01

- `CentralChatTest` + `PlatformOperationsConsoleTest` lulus bersama **43 test / 400 assertion** pada PostgreSQL lokal.
- Suite gabungan membuktikan perubahan timeout tidak merusak assignment/inbox Chat maupun snapshot Dashboard; provider eksternal tetap tidak dipanggil.
- Hasil ini belum menutup follow-up queue pasca-timeout tanpa takeover, browser authenticated, staging, production, atau keputusan owner.

## Antrean follow-up setelah timeout Live Chat — CHAT-01/DASH-01

- Kontrak PRD menyebut AI aktif kembali setelah satu jam tanpa takeover, tetapi pertanyaan tetap mengantre. Implementasi kini menyimpan penanda `follow_up_pending` di metadata pusat tanpa mengubah status AI atau menambah migrasi.
- Inbox dan snapshot dashboard memperlakukan penanda tersebut sebagai antrean tindak lanjut; status inbox dibedakan sebagai `AI aktif · perlu tindak lanjut`, dan petugas dapat claim/reply. Claim, close, reopen, serta return-to-AI membersihkan penanda.
- Metadata lain pada percakapan dipertahankan. Bukti: `CentralChatTest` lulus **24 test / 283 assertion** dan gabungan dengan `PlatformOperationsConsoleTest` lulus **44 test / 411 assertion**.
- Keputusan owner yang masih terbuka hanya menyangkut detail operasional lanjutan—SLA, pemilik antrean, retensi, dan jam layanan—bukan lagi hilangnya pertanyaan dari antrean setelah timeout.

## Hindari perhitungan kendala tenant ganda — DASH-01

- Snapshot sebelumnya memanggil `Tenant::getActiveIssues()` untuk daftar kendala lalu memanggil `getHighestImpact()` yang menghitung ulang issue yang sama. Ini menggandakan query support ticket dan kunjungan ketika tabel kondisi mitra dirender.
- Mapping snapshot sekarang menghitung issue sekali, mereduksi dampak dari collection yang sama, dan mempertahankan urutan serta output payload.
- Bukti: `PlatformOperationsConsoleTest` penuh lulus **20 test / 134 assertion**; targeted sorting/tenant summary lulus **2 test / 7 assertion**.

## Fokus kembali setelah panel dashboard ditutup — DASH-01/WEB-04

- Panel dashboard sebelumnya menutup state Alpine tanpa mengembalikan fokus keyboard ke tombol kendala atau agenda yang membukanya.
- Root dashboard kini menyimpan trigger panel, memfokuskan tombol Tutup saat terbuka, dan mengembalikan fokus saat ditutup lewat tombol, klik overlay, atau Escape. Agenda keyboard tetap memakai handler buka yang sama.
- Bukti: render contract lulus **1 test / 24 assertion** dan `PlatformOperationsConsoleTest` penuh lulus **20 test / 134 assertion**.

## Eager-load jadwal pada kondisi tenant — DASH-01

- Snapshot sudah memuat `visitSchedules` non-selesai, tetapi `getActiveIssues()` sebelumnya selalu memanggil relasi query baru untuk mencari `waiting_contact`.
- Model kini membaca collection eager-loaded bila tersedia dan hanya menggunakan query fallback ketika relasi belum dimuat; output issue dan dampak tetap sama.
- Bukti: `PlatformOperationsConsoleTest` penuh lulus **20 test / 134 assertion** dan lint model lulus.

## State memuat dan gagal pada tabel kondisi mitra — DASH-01

- Tabel kondisi mitra sebelumnya hanya membedakan ada data dan tidak ada data. Snapshot sekarang membawa penanda ketersediaan tabel agar kegagalan membaca sumber pusat tidak terlihat sebagai kondisi bersih.
- View menyediakan state memuat dengan live-region, state kosong, dan pesan kegagalan yang fail-closed. Perubahan ini tidak mengubah sumber metrik, query tenant, atau kemampuan edit.
- Bukti: `PlatformOperationsConsoleTest` penuh lulus **20 test / 135 assertion**; gabungan dengan `PlatformMaintenanceWindowTest` menjadi **30 test / 162 assertion**.

## Gate keputusan owner sebelum development lanjutan — PRD Dashboard

- Pemeriksaan ulang `PlatformOperationsSnapshot` memastikan adapter CPU/RAM/storage/akun online/bandwidth/AI/token tetap menampilkan `Belum ada data` sampai sumber resmi, satuan, timestamp, dan aturan stale ditetapkan. Ini mencegah dashboard menyebut layanan sehat berdasarkan data yang tidak terukur.
- Tidak ada bug teknis baru yang dapat diperbaiki secara aman tanpa mengunci kebijakan: `DEC-BLOG-RBAC`, `DEC-MEDIA-POLICY`, `DEC-EMBED-PROVIDER`, `DEC-CHAT-KNOWLEDGE`, `DEC-CHAT-RETENTION`, `DEC-CHAT-OPS`, dan `DEC-MSG-CHANNEL` masih menjadi prasyarat untuk mengubah perilaku tersebut.
- Status saat ini: **45/51 task selesai (88,2%)**; sisa **6 task (11,8%)** terdiri dari empat irisan in-progress, satu fase review owner, dan satu task blocked pada Kanban Site karena source workflow belum memiliki binding repository.

## Acceptance aksesibilitas login dan katalog modul — WEB-04/DASH-01

- `/platform` saat guest memang mengarah ke `/platform/login`; sebelumnya halaman login tidak memiliki skip link. View login kini memakai `class="skip-link" href="#main"` dan `<main id="main" tabindex="-1">`, tanpa mengubah autentikasi atau route guard.
- Halaman `module.blade.php` sebelumnya juga hanya memiliki `<main>` tanpa target fokus. Skip link ditambahkan agar seluruh katalog modul publik mengikuti kontrak halaman pusat.
- Skrip smoke lama menunjuk route publik yang sudah dihapus (`/layanan`, `/cara-kerja`, `/untuk-lembaga`, `/status`, `/bantuan`). Skrip diperbarui ke route aktif dan menerima `BROWSER_MVP_BASE_URL`, sehingga hasil smoke tidak lagi gagal karena daftar URL usang.
- Bukti: `PanelSmokeTest` **5 test / 11 assertion**, `PublicLandingAccessibilityContractTest` **1 test / 43 assertion**, build Vite **801 modules transformed**, dan Playwright **28/28 halaman** pada desktop/mobile dengan console error kosong.

## Durasi antrean Live Chat terukur — CHAT-01/DASH-01

- Dashboard sebelumnya hanya memiliki jumlah handoff dan timestamp `handoff_at`; kini snapshot juga menghasilkan `oldest_wait_seconds` untuk antrean handoff/follow-up, tanpa menyebut angka tersebut sebagai SLA.
- Widget dashboard memformat durasi antrean tertua, dan resource inbox menghitung durasi aktif hanya untuk conversation yang masih `handoff` atau memiliki `follow_up_pending`; percakapan AI/closed tidak diberi durasi menunggu.
- Bukti: test terarah **1 test / 11 assertion**, suite console penuh **20 test / 139 assertion**, dan gabungan maintenance + console **30 test / 166 assertion** lulus pada PostgreSQL lokal. Target SLA, jam layanan, pemilik antrean, dan eskalasi tetap menunggu `DEC-CHAT-OPS`.

## Keputusan RBAC Blog Pusat

- Keputusan owner: Blog Pusat memakai role dan izin yang dapat diatur admin platform pusat. Ini memilih opsi akun pusat berizin pada PRD.
- Permission minimum: `central_blog.write` untuk membuat atau menyunting, `central_blog.preview` untuk melihat pratinjau, dan `central_blog.publish` untuk menjadwalkan, menerbitkan, atau menarik publikasi.
- Superadmin platform tetap memiliki akses penuh. Admin tenant tidak termasuk dalam akses ini. Kode belum diubah pada tahap pencatatan keputusan; implementasi berikutnya harus mengunci izin di panel, resource, action, Livewire, dan URL.

## Keputusan jenis media Blog Pusat

- Jenis media yang disetujui: gambar, PDF, audio, dan video.
- Batas ukuran tiap jenis, kuota, scanning, retensi, pembersihan orphan, dan durasi audio/video masih terbuka. Keputusan ini belum mengaktifkan retry atau mengubah validasi ukuran yang sudah ada.

## Sinkronisasi putusan produk sebelumnya

- Dokumen putusan sebelumnya mengonfirmasi kontrak dashboard yang belum boleh ditanyakan ulang: urutan pintasan, satu baris per mitra, pengurutan dampak sebelum nama, rentang grafik 24 jam/7 hari/30 hari, akun aktif lima menit, dan pemisahan AI pusat dengan AI mandiri.
- Kontrak Chat publik kini jelas: hanya pengetahuan resmi platform, pertanyaan yang tidak terjawab masuk ke Customer Service, timeout satu jam dapat mengaktifkan AI kembali, dan pertanyaan tetap menjadi tindak lanjut yang terlihat petugas. Detail SLA, jam layanan, pemilik antrean, retensi, dan eskalasi belum ditetapkan.
- Provider embed awal sudah diputuskan sebagai YouTube dan Google Maps. Implementasi tetap wajib memakai allowlist server-side dan fallback tautan aman; pola URL dan provider tambahan adalah detail teknis atau keputusan lanjutan.
- Kanal notifikasi bawaan sudah diputuskan sebagai kotak masuk platform dan WhatsApp, dengan push hanya untuk perangkat yang telah memberi izin. Consent operasional, fallback, retensi log, dan kewenangan broadcast masih terbuka.
- Sumber knowledge publik bukan lagi blocker produk. Approval/audit pengetahuan resmi, provider AI, dan pemisahan pengetahuan internal tenant tetap harus dijaga dalam implementasi.
- PRD sebelumnya tidak menetapkan batas ukuran media, kuota, scanning, retensi/orphan, durasi audio/video, sumber telemetri, atau interval refresh. Pertanyaan berikutnya tetap difokuskan satu per satu pada batas media yang paling langsung dibutuhkan implementasi.

## Batas ukuran gambar Blog Pusat

- Batas maksimum gambar yang disetujui adalah **20 MB per file**.
- Validasi PDF, audio, dan video belum boleh dikunci dari keputusan ini saja; masing-masing masih memerlukan batas terpisah.

## Batas ukuran PDF Blog Pusat

- Batas maksimum PDF yang disetujui adalah **50 MB per file**.
- Validasi audio dan video tetap menunggu batas ukuran masing-masing.

## Batas ukuran audio Blog Pusat

- Batas maksimum audio yang disetujui adalah **100 MB per file**.
- Validasi video tetap menunggu batas ukuran yang disepakati.

## Batas ukuran video Blog Pusat

- Batas maksimum video yang disetujui adalah **1 GB per file**.
- Semua batas ukuran per jenis media sudah tersedia untuk validation server-side; kebijakan kuota dan lifecycle media masih terbuka.

## Kuota Pustaka Media Blog Pusat

- Kuota total Pustaka Media Blog Pusat yang disetujui adalah **100 GB**.
- Implementasi masih perlu menentukan guard saat kuota hampir penuh atau penuh, tanpa menghapus media secara otomatis.

## Scanning media Blog Pusat

- Scanning antivirus diputuskan berjalan di latar belakang setelah upload.
- Media berstatus scanning boleh dipilih untuk pratinjau dan disisipkan ke artikel, tetapi belum boleh diterbitkan sebelum hasil scanning tersedia.

## Retensi media orphan Blog Pusat

- Media yang tidak lagi dirujuk artikel disimpan selama **30 hari** sebelum dapat dibersihkan.
- Media yang masih dirujuk artikel harus dipertahankan dan tidak boleh masuk cleanup orphan.

## Durasi audio Blog Pusat

- Durasi maksimum audio yang disetujui adalah **60 menit per file**.
- Durasi maksimum video masih menunggu keputusan.

## Durasi video Blog Pusat

- Durasi maksimum video yang disetujui adalah **120 menit per file**.
- Ukuran, durasi, kuota, scanning, dan retensi orphan sudah memiliki putusan. Media yang dipakai artikel publik tetap tersedia selama artikel tersebut masih merujuknya.

## Cleanup saat kuota media penuh

- Saat kuota 100 GB tercapai, cleanup otomatis boleh menghapus media orphan yang sudah melewati retensi 30 hari.
- Media yang masih dirujuk artikel tidak boleh menjadi target cleanup.
- Jika kapasitas tetap penuh, sistem harus menampilkan notifikasi untuk meng-upgrade tier server.
- Superadmin Platform mengajukan upgrade ke pihak kantor melalui SOP. Upgrade server berlangsung di luar aplikasi, lalu Superadmin mengatur kuota baru setelah tier naik.

## Retensi chat guest

- Retensi chat guest yang disetujui adalah **30 hari**.
- Setelah 30 hari, identitas percakapan dianonimkan dan statistik agregat tetap dipertahankan.
- Transcript handoff mengikuti retensi yang sama, yaitu **30 hari**, lalu dianonimkan dengan statistik agregat tetap dipertahankan.
- Data audit Chat dipertahankan selama **1 tahun**.

## Jam layanan Customer Service

- Petugas Customer Service melayani Senin–Jumat, 08.00–17.00 WIB.
- AI Live Chat tersedia 24 jam setiap hari, termasuk di luar jam petugas.
- SLA respons pertama petugas adalah maksimal 15 menit selama jam layanan.
- Pemilik utama antrean adalah Admin khusus Customer Service.

## Statistik respons Customer Service

- Evaluasi awal menggunakan statistik respons; eskalasi otomatis WhatsApp + tiket internal berjalan saat SLA terlewati.
- Metrik minimum: jumlah chat masuk, jumlah chat terjawab, waktu respons pertama, persentase memenuhi SLA 15 menit, chat belum terjawab, dan perbandingan per Admin Customer Service.
- Laporan statistik respons dibuat secara bulanan.
- Bentuk visualisasi belum ditetapkan.

## Putusan batch operasional dan acceptance

- Kanal eskalasi sudah diputuskan: ketika SLA 15 menit terlewati, buat tiket internal otomatis dan kirim WhatsApp.
- Statistik bulanan memakai tabel, grafik, ringkasan angka, serta ekspor PDF dan Excel.
- Provider AI pusat memakai endpoint kompatibel yang dapat dikonfigurasi. Metrik host memakai sumber host/Docker dengan refresh satu menit.
- Maskot dipilih sebagai animasi khusus. Kegagalan WhatsApp hanya dicatat tanpa retry/fallback otomatis; log pengiriman disimpan satu tahun.
- Broadcast pusat boleh dikirim Admin platform dan Superadmin.
- Tenant pilot Asy-Syifaa dan SMTP Hostinger sudah dipilih.
- Acceptance dilakukan berurutan dari local Docker ke staging, lalu production hanya setelah persetujuan eksplisit.
- Review owner untuk pilihan utama sudah selesai. Status checklist menjadi **46/51 task, 90,2%**. Sisa gap tidak lagi berupa pilihan produk utama, melainkan implementasi adapter/scheduler/policy, approval-audit knowledge, aset maskot final, provisioning pilot, staging, dan production.
- Belum diverifikasi: runtime scheduler pada Docker, konfigurasi target/webhook WhatsApp per lingkungan, UI/policy operator knowledge, staging, dan production. Acceptance browser lokal dua-origin sudah lulus pada fixture test sementara; anonymization 30 hari serta lifecycle approval/audit knowledge sudah memiliki implementasi dan test lokal, tetapi belum dijalankan penuh di Docker. Tidak ada commit, push, atau deploy.

## 2026-12-11 — Temuan retensi Live Chat

- Retensi 30 hari dapat diterapkan tanpa menghapus baris percakapan atau pesan, sehingga metrik agregat bulanan tetap dapat dihitung.
- Anonymization mengganti `session_hash` dengan nilai HMAC acak, mengosongkan relasi user/assignment, menutup status percakapan, dan mengganti isi pesan dengan placeholder standar.
- Metadata yang dipertahankan hanya penanda retensi serta referensi tiket eskalasi, bukan isi percakapan atau PII.
- Bukti terbaru: `CentralChatRetentionTest` lulus **2 test / 16 assertion**. Profile worker Docker untuk scheduler/queue sudah tersedia, tetapi belum dijalankan; approval/audit knowledge, browser, staging, dan production belum diverifikasi.

## 2026-12-11 — Temuan korpus knowledge resmi platform

- `AiKnowledgeSource`, `AiChunk`, `IngestService`, dan `Retriever` tetap tenant-scoped dan tidak disentuh oleh Chat pusat.
- Korpus pusat baru memakai tabel dan model terpisah pada koneksi central. Hash SHA-256, versi, actor lifecycle, alasan penolakan, timestamp approval/revoke, dan audit append-only tersimpan bersama sumber.
- Approval menerapkan separation of duties: pembuat draft tidak boleh menyetujui draftnya sendiri. Saat versi baru disetujui, versi approved sebelumnya pada `source_key` yang sama otomatis menjadi revoked.
- Retriever tidak melakukan semantic RAG tenant pada irisan awal. Ia hanya menyusun context dari sumber approved terkurasi dan memberi batas karakter, sehingga rollout awal tetap deterministik.
- Bukti terbaru: `PlatformKnowledgeApprovalTest` lulus **4 test / 23 assertion**, `PlatformKnowledgeRbacTest` lulus **4 test / 8 assertion**, dan regresi `CentralChatTest` lulus **24 test / 283 assertion**; gabungan knowledge + Chat lulus **28 test / 306 assertion**. UI operator, riwayat audit baca-saja, permission `central_chat.knowledge`, dan trigger append-only PostgreSQL sudah ditambahkan; penetapan role operasional dan runtime Docker masih terbuka.

## 2026-12-11 — Implementasi statistik respons dan eskalasi SLA Live Chat

- `app/Services/CentralChatResponseStatistics.php` dan `app/Filament/Pages/PlatformChatResponseStatistics.php` menyediakan laporan bulanan read-only pada panel pusat, dengan metrik total dan per Admin Customer Service.
- Perhitungan SLA memakai jam layanan WIB dan memperlakukan akhir pekan/di luar jam sebagai waktu non-layanan. Query periode bulanan dikonversi dari WIB ke timezone database UTC; ini menutup bug fixture/runtime yang sempat menggeser waktu tujuh jam.
- Ekspor tersedia sebagai CSV ber-BOM yang kompatibel dengan Excel dan PDF DomPDF; fallback HTML siap cetak dipakai bila DomPDF tidak tersedia.
- `CentralChatSlaEscalationService` dan command `platform:chat-sla-escalate` membuat tiket internal idempoten setelah tenggat SLA. Tiket guest pusat boleh memiliki `tenant_id` dan `created_by_user_id` null karena sumbernya pusat, tanpa membuka tiket itu ke tenant mana pun.
- `CentralChatWhatsappNotifier` hanya mengirim bila target dan webhook platform dikonfigurasi, mencatat `sent`, `failed`, atau `not_configured` satu kali ke `platform_chat_notification_logs`, tidak retry/fallback, dan tidak menyimpan isi percakapan. Command harian `platform:chat-notification-prune` menjaga retensi log satu tahun.
- Bukti terbaru: `CentralChatResponseStatisticsTest` lulus **2 test / 16 assertion**; `CentralChatSlaEscalationTest` lulus **3 test / 18 assertion**, termasuk idempotensi tiket, batas SLA lintas akhir pekan, status `not_configured`, dan kegagalan WhatsApp tanpa retry.
- Belum diverifikasi: runtime scheduler pada Docker, konfigurasi target/webhook WhatsApp per lingkungan, permission/citation UI knowledge, browser acceptance, staging, dan production. Anonymization 30 hari serta lifecycle approval/audit knowledge sudah memiliki implementasi dan test lokal. Tidak ada commit, push, atau deploy.

## 2026-12-11 — Temuan delivery Pusat Notifikasi

- `platform_maintenance_deliveries` menjadi idempotency ledger pusat dengan kunci jadwal + event + channel + penerima. Pengiriman ulang scheduler tidak membuat pengumuman atau request eksternal kedua.
- Reminder H-24 dan H-1 dihitung dari timestamp yang sudah dinormalisasi ke timezone runtime; pengumuman awal, reminder, pembatalan, dan pemulihan mempunyai event key terpisah.
- Kontak WhatsApp Superadmin Mitra tidak dibaca dari registry pusat. Service masuk ke database tenant hanya untuk lookup kontak, lalu memastikan context tenancy diakhiri kembali pada jalur sukses maupun exception.
- Tidak ada nomor WhatsApp tenant yang disimpan di ledger pusat. Jika kontak belum tersedia, outcome `skipped`; jika webhook belum tersedia setelah kontak ditemukan, outcome `not_configured`; kegagalan jaringan menjadi `failed` tanpa retry.
- Perubahan jadwal menaikkan `delivery_revision`; ledger event baru memakai key seperti `changed:r2`, sehingga reminder revision lama tidak memblokir reminder jadwal baru.
- Bukti: `PlatformMaintenanceWindowTest` lulus **12 test / 31 assertion** dan `PlatformMaintenanceDeliveryTest` lulus **4 test / 17 assertion**; gabungan lulus **16 test / 48 assertion**. Guard mencegah jadwal terjadwal disimpan tanpa waktu mulai/selesai atau dengan waktu mulai lampau. Database tenant nyata, webhook WhatsApp, consent per environment, browser, Docker scheduler, staging, dan production masih belum diverifikasi.

## 2026-12-11 — Guard cakupan traffic pusat — DASH-01

- `PlatformTrafficMetricsTest` sekarang juga mengirim request HTML pada host tenant dan membuktikan bahwa request tersebut tidak menambah counter `site_visits` pusat; suite lulus **2 test / 9 assertion**.
- Implementasi tetap sengaja mengukur pusat saja sampai owner memilih cakupan gabungan tenant atau dua seri terpisah.

## 2026-12-11 — RBAC Knowledge Resmi — CHAT-01

- `central_chat.knowledge` sekarang menjadi permission platform yang dapat diatur pada role, tetapi tidak diberikan ke role tenant default; superadmin platform tetap memiliki bypass.
- `PlatformKnowledge::canAccess()` dan akses panel memeriksa permission serta `tenant_id === null`; superadmin tenant tidak dapat membuka halaman knowledge pusat.
- Bukti: `PlatformKnowledgeRbacTest` lulus **4 test / 8 assertion** dan `RolesAndPermissionsSeederTest` lulus **1 test / 9 assertion**.

## 2026-12-11 — Temuan RBAC Blog Pusat

- Role/permission tenant tidak cukup sebagai gerbang Blog Pusat karena `super_admin` tenant juga menerima katalog izin yang sama saat provisioning. `CentralBlogAccess` karena itu mensyaratkan `tenant_id === null` sebelum memeriksa permission.
- Panel platform sekarang menerima akun pusat yang memiliki akses platform/editorial yang relevan; resource tetap fail-closed per kemampuan. Akun dengan `central_blog.write` dapat membuat/mengubah draf dan mengelola media, akun `central_blog.preview` dapat membuka preview privat, dan `central_blog.publish` dapat menjadwalkan/menerbitkan/menarik publikasi.
- Status publish/schedule tidak hanya bergantung pada visibility action: halaman Create/Edit menolak mutasi ke status non-draft tanpa `central_blog.publish`. URL preview dan endpoint media privat juga diperiksa langsung.
- RoleResource/UserResource yang sudah ada menjadi permukaan administrasi role dan akun pusat; tidak perlu membuat panel atau database RBAC baru.
- Bukti: `CentralBlogRbacTest` **3 test / 15 assertion**, `RolesAndPermissionsSeederTest` **1 test / 7 assertion**, serta regresi Blog Pusat/media **40 test / 173 assertion** lulus. Browser editorial, runtime Docker, staging, dan production belum diverifikasi.

## 2026-12-11 — Temuan riwayat revisi Blog Pusat

- `editor_revision` tetap dipakai sebagai nomor konflik editor; histori konten memakai tabel pusat terpisah agar versi publik dan overlay draf dapat disimpan tanpa menambah kolom snapshot ke tabel artikel.
- Draft perubahan pada artikel terbit disimpan sebagai snapshot `version=draft` melalui `draftPayload()`, sehingga riwayat memperlihatkan draf baru tanpa mengubah isi publik lama.
- Autosave tidak dicatat sebagai revisi karena dapat berjalan berkali-kali saat mengetik; snapshot histori dibuat setelah penyimpanan manual dan action lifecycle publikasi.
- UI histori hanya menampilkan data baca-saja yang sudah diambil dari koneksi pusat; tidak ada action restore atau mutasi snapshot pada irisan ini.
- Bukti: `CentralArticleRevisionTest` **2 test / 8 assertion** dan regresi `CentralBlogPublicTest` **21 test** lulus. Browser editor, retry media, runtime Docker, staging, dan production belum diverifikasi.

## 2026-12-11 — Temuan regresi kontrak Mode UI

- Kegagalan `SuperAdminAccessTest` bukan akibat RBAC Blog: sumber `UiMode::current()` dan migrasi `ui_mode` menetapkan default `simple`, sementara assertion test masih menyebut default `advanced`.
- Test diperbarui mengikuti kontrak sumber yang juga tercatat di `DevRoadmapSeeder`, tanpa mengubah implementasi mode tampilan.
- Bukti terbaru: `SuperAdminAccessTest` lulus **5 test / 32 assertion**.

## 2026-12-11 — Temuan adapter telemetry Dashboard pusat

- Telemetry CPU/RAM/storage tidak aman dibaca langsung dari setiap request dashboard karena dapat menjalankan proses eksternal dan menghasilkan beban yang tidak konsisten. Sample dipisahkan ke command scheduler satu menit; dashboard hanya membaca sample pusat terakhir.
- Procfs memberi beban CPU 1 menit yang dinormalisasi terhadap jumlah core, bukan persentase CPU host absolut. Metadata definisi dan scope disimpan agar operator tidak salah menafsirkan angka container sebagai seluruh host.
- Docker production saat ini tidak memasang Docker socket pada service `app`. Adapter Docker karena itu opt-in dan fail-closed; konfigurasi default memakai sumber runtime host yang tersedia. Verifikasi metrik host penuh tetap membutuhkan acceptance pada lingkungan Docker/staging yang sesuai.
- Sample yang lebih tua dari `PLATFORM_METRICS_STALE_AFTER` diberi status `stale`. UI mempertahankan label `Belum ada data` untuk nilai unknown dan menampilkan alasan teknis di bawahnya.
- Storage per tenant, akun online lintas database tenant, bandwidth, token per tenant, health provider AI end-to-end, dan grafik historis belum memiliki collector final. Tidak ada nilai sintetis yang dimasukkan untuk menutup gap tersebut.
- Registry provider dan circuit-breaker dapat ditampilkan dengan aman tanpa network probe. Status itu bukan bukti endpoint sehat; probe runtime tetap harus dijalankan terpisah dan diberi timestamp sendiri.
- Collector akun online membaca sesi terautentikasi unik (`user_id` non-null) dari pusat dan setiap tenant aktif dengan cutoff 300 detik. Jika session driver bukan database, tabel sesi hilang, atau tenant gagal diinisialisasi, hasil tidak dipoles menjadi sehat: collector mengembalikan unknown/warning beserta metadata scan.

## Temuan ledger retry media Blog Pusat — BLOG-03/04

- Registrasi batch sebelumnya hanya mengembalikan alasan string. Itu cukup untuk partial failure, tetapi tidak memberi state server atau token yang dapat mengikat satu file gagal dengan percobaan berikutnya.
- `central_media_upload_attempts` sekarang menjadi ledger pusat per path: token acak, pemilik, disk/path temporary, nama asli, alt text, status, expiry, jumlah percobaan, alasan gagal, dan `central_media_file_id` saat berhasil.
- `CentralMediaLibrary::retryRegistration()` hanya mengulang attempt yang belum kedaluwarsa dan belum melewati batas tiga percobaan. Jalur sukses memanfaatkan pemeriksaan disk/path yang sudah idempoten sehingga retry paralel tidak membuat row media kedua; attempt yang sudah `registered` mengembalikan media yang sama.
- Kegagalan validasi MIME/ukuran dan path yang sudah hilang tidak diberi retry token. File transient dipertahankan; file permanen dibersihkan. Ini menjaga agar token tidak menjadi loop untuk kesalahan yang tidak dapat diperbaiki dengan retry.
- Cover legacy sebelumnya hanya menjadi fallback render dan tidak muncul sebagai field editor. Field `featured_image_url` kini tersedia di form dan `EditCentralArticle` mempertahankan nilai lama saat menyimpan draf artikel terbit; migrasi otomatis URL lama ke pustaka media belum dilakukan.
- Bukti antara: `CentralMediaLibraryTest` **19 test / 74 assertion** lulus sebelum penambahan quota/batas MIME. Setelah itu suite media menjadi **22 test / 85 assertion**; browser action retry, scanning background, runtime media, dan konfigurasi upgrade masih menjadi gate.

## Temuan batas ukuran MIME media — BLOG-03/04

- Angka global 50 MB tidak sesuai keputusan owner karena akan menolak audio 100 MB dan video 1 GB sebelum service dapat memvalidasi MIME.
- `CentralMediaLibrary::maxBytesForMime()` sekarang memetakan prefix `image/`, `audio/`, `video/`, dan MIME exact `application/pdf` ke konfigurasi batas per jenis. `storeUploadedFile()` dan `registerStoredPath()` memakai helper yang sama, sehingga RichEditor dan pustaka batch tidak memiliki aturan berbeda.
- Form upload memakai `CENTRAL_MEDIA_MAX_UPLOAD_MB=1024` sebagai batas transport maksimum; ukuran khusus tetap ditegakkan ulang oleh service setelah MIME aktual terbaca. Ini bukan penggantian batas produk menjadi 1 GB untuk semua jenis.
- Bukti terbaru: `CentralMediaLibraryTest` **20 test / 76 assertion** lulus. Kuota 100 GB, scanning asynchronous, metadata durasi, orphan cleanup 30 hari, dan flow upgrade tier belum diimplementasikan.

## Temuan kuota dan orphan cleanup media — BLOG-03/04

- Quota media pusat memakai ukuran fisik disk pada direktori media pusat, bukan hanya jumlah row database. Ini mencakup file temporary yang belum berhasil diregistrasikan dan file soft-deleted yang masih ada secara fisik.
- Saat kapasitas tidak cukup, `CentralMediaQuotaService` menjalankan satu cleanup terukur: media pusat tanpa relasi artikel dan lebih tua dari 30 hari di-force-delete bersama file fisiknya; attempt temporary yang sudah kedaluwarsa juga dibersihkan.
- Referensi `central_article_media` menjadi batas pengaman. Media lama yang masih dirujuk tidak dihapus meskipun kuota penuh; setelah cleanup gagal menyediakan ruang, error menyebut alur pengajuan upgrade tier melalui SOP, tanpa menaikkan kuota otomatis.
- `CreateCentralMediaFile` memunculkan notifikasi persisten untuk kondisi kuota penuh. Pengaturan kuota setelah server benar-benar naik tier masih memerlukan halaman/operator flow terpisah.
- Bukti terbaru: `CentralMediaLibraryTest` **22 test / 85 assertion** dan regresi `CentralArticleContentRendererTest` + `CentralBlogPublicTest` **26 test / 119 assertion** lulus. Scanning background, durasi audio/video, UI retry operator, pengaturan tier, dan runtime storage produksi belum diverifikasi.

## Temuan scanning dan durasi media — BLOG-03/04

- Scanner tidak tersedia di host saat audit (`clamscan` dan `ffprobe` tidak ditemukan). Implementasi karena itu memakai adapter eksplisit, bukan status bersih palsu: `disabled` di local berarti hasil `unavailable`, sedangkan production dapat mewajibkan driver melalui `*_REQUIRED_IN_PRODUCTION=true`.
- `ScanCentralMediaFile` menjalankan `clamscan` pada file sementara dari disk pusat bila driver `clamav` aktif. Status `scanning` boleh dipreview/disisipkan oleh editor pusat; endpoint publik mensyaratkan status `ready` dan guard publikasi menolak content/cover yang belum ready.
- `CentralMediaMetadataExtractor` menjalankan `ffprobe` bila driver `ffprobe` aktif, menyimpan `duration_seconds`, menolak audio di atas 3.600 detik dan video di atas 7.200 detik. Media image/PDF tidak dipaksa memiliki durasi.
- Bukti lokal terbaru: `CentralMediaLibraryTest` **26 test / 94 assertion** dan regresi Blog/renderer **26 test / 119 assertion** lulus. Yang belum terbukti adalah binary scanner nyata, queue worker, konfigurasi production, dan acceptance browser status scanning.

## Temuan UI retry media per file — BLOG-03/04

- Retry sekarang memiliki permukaan operator nyata melalui `CentralMediaUploadAttemptResource` dan halaman `Upload media gagal`, bukan hanya kontrak service. Query hanya menampilkan attempt `failed`/`expired`; attempt `registered` hilang dari antrean retry.
- Tombol `Coba lagi` melewati guard `central_blog.write`, memakai token attempt, dan memanggil retry satu file. Jika sukses, row media dibuat/diambil idempoten; jika expiry, operator diminta unggah ulang.
- Resource sengaja tidak mengizinkan create/edit/delete attempt agar operator tidak dapat mengubah token, path temporary, jumlah percobaan, atau status melalui form.
- Bukti server-side: RBAC Blog Pusat **3 test / 15 assertion** dan media **26 test / 94 assertion** lulus. Klik UI Filament, responsive mobile, queue worker scanner, dan production binary masih belum diverifikasi.

## Temuan pengaturan quota pasca-upgrade — BLOG-03/04

- Quota awal 100 GB masih berasal dari konfigurasi bila belum ada row setting. Setelah tier server dinaikkan di luar aplikasi, Superadmin Platform dapat menyimpan nilai quota baru pada singleton `central_media_settings` melalui halaman `Kuota Media Pusat`.
- Halaman tidak mengubah tier server, tidak memproses pembayaran, dan tidak memberi akses kepada akun tenant. Service quota membaca row pusat tersebut pada setiap pemeriksaan kapasitas.
- Bukti: `CentralMediaLibraryTest` **27 test / 96 assertion** lulus, termasuk set quota 250 GB dan pembacaan ulang. Acceptance browser halaman setting dan koordinasi SOP kantor masih terbuka.

## Temuan telemetry lintas tenant — DASH-01

- Storage per tenant tidak boleh dihitung dari model pusat saja. Collector menginisialisasi konteks tenant, memakai `StorageQuotaService::breakdown()`, dan menyimpan footprint disk + database beserta metrik kuota media/PPDB pada sample pusat.
- Token AI tidak tersedia pada `ai_credit_ledger` sebagai token mentah; sumber yang tepat adalah `ai_usage_event` di database tenant. Collector menjumlahkan `token_masuk` + `token_keluar` untuk bulan kalender berjalan dan menyimpan periode pada metadata agar angka tidak disalahartikan sebagai lifetime usage.
- Dashboard membaca `platform_metric_samples`, bukan menjalankan loop tenant pada setiap request. Koneksi/tabel tenant yang gagal menjadi row `unknown` dan agregat `warning`/`unknown`, sehingga tidak dipoles menjadi sehat.
- `finally { tenancy()->end(); }` menjadi batas isolasi wajib setelah setiap tenant. Tes collector memeriksa rincian per mitra dan memastikan konteks tenant ditutup setelah scan.
- Yang belum diimplementasikan dari DASH-01: bandwidth terukur, probe endpoint provider AI tanpa inferensi, dan histori grafik 24 jam/7 hari/30 hari.

## Temuan histori metrik — DASH-01

- Tabel `platform_metric_samples` sudah memiliki timestamp dan indeks metric/waktu, sehingga histori tidak memerlukan tabel baru untuk rentang 24 jam, 7 hari, dan 30 hari.
- `PlatformMetricSampleStore::history()` memfilter berdasarkan rentang, mempertahankan unit/source, dan mengembalikan status unknown bila tidak ada sample. View menggambar polyline hanya dari titik yang benar-benar tersimpan.
- Tiga seri PRD (`site_visits`, `application_requests`, `bandwidth`) sudah memiliki kontrak UI dan selector rentang, tetapi statusnya sengaja tetap `Belum Ada Data` karena adapter sumber traffic belum ada. Ini bukan bukti kunjungan atau bandwidth aktual.
- Regresi setelah perubahan: `PlatformMetricsTest` **7 test / 33 assertion**; `PlatformOperationsConsoleTest` **20 test / 139 assertion**. Sumber traffic, probe endpoint AI, dan acceptance browser/dashboard terautentikasi tetap menjadi gate berikutnya.

## Temuan probe provider AI — DASH-01

- `AiGateway` sudah menyediakan `providerHealth()` yang memanggil `LlmProvider::health()` tanpa generate/embed. Collector scheduler memakainya sebagai sumber status endpoint, sehingga request dashboard tidak menjalankan network probe dan tidak mengaktifkan inferensi.
- Detail error provider disederhanakan menjadi `Provider tidak terjangkau atau mengembalikan error`; nama model/latency dan circuit state hanya dicatat sebagai metadata sample pusat.
- Probe dapat dimatikan melalui `PLATFORM_AI_PROVIDER_PROBE_ENABLED=false` dan menghasilkan unknown, bukan provider sehat palsu. Bukti lokal terbaru `PlatformMetricsTest` **8 test / 36 assertion**.
- Traffic publik, permintaan aplikasi, dan bandwidth tetap belum memiliki adapter sumber; kartu grafik PRD sengaja menampilkan `Belum Ada Data` sampai sumber tersebut disepakati dan diukur.

## Temuan bandwidth Docker — DASH-01

- `docker stats` menyediakan counter kumulatif `NetIO`, bukan rate. Adapter menyimpan `rx_bytes`/`tx_bytes` pada metadata sample dan menghitung `(delta RX + delta TX) / interval` dalam `MB/s`.
- Baseline pertama tidak dianggap sebagai bandwidth terukur dan dikeluarkan dari `history()`. Reset counter/container menghasilkan baseline baru agar grafik tidak menampilkan spike negatif/rekaan.
- Implementasi hanya aktif bila Docker stats benar-benar tersedia; procfs/filesystem host tidak dipakai untuk mengklaim bandwidth. Seri kunjungan publik dan permintaan aplikasi masih membutuhkan sumber/definisi metrik terukur.

## Temuan counter traffic aplikasi — DASH-01

- Counter request ditempatkan setelah response selesai sehingga hanya route yang benar-benar memiliki nama dan tidak berstatus 5xx yang dihitung. Middleware tidak dapat menggagalkan response bila cache telemetry bermasalah.
- `CentralCache` dipakai karena middleware juga berjalan setelah konteks tenancy; penggunaan facade cache biasa berisiko membuat counter pusat terfragmentasi oleh tag tenant.
- Window counter memakai awal menit dan key tanpa PII. Scheduler membaca window sebelumnya, sehingga angka grafik merupakan request per menit yang terukur, bukan estimasi sesi atau unique visitor.
- Definisi produk sekarang eksplisit di kode dan dokumen: kunjungan publik = HTML GET/HEAD pusat; permintaan aplikasi = named route dinamis non-publik. Browser authenticated, cache/Redis runtime, dan verifikasi produksi masih diperlukan.
- Cakupan “website publik” belum diputuskan owner: implementasi saat ini hanya menghitung host pusat `pesantren.online`. Jangan menyajikannya sebagai total seluruh tenant sebelum owner memilih pusat saja, gabungan tenant, atau dua seri terpisah.

## Temuan retensi sample telemetry — DASH-01

- Karena sampler berjalan tiap menit, tanpa cleanup tabel `platform_metric_samples` akan tumbuh tanpa batas walaupun UI hanya membaca maksimal 30 hari.
- `platform:metrics-prune` memakai retensi minimum 31 hari dan dijadwalkan harian. Opsi CLI tidak dapat menurunkan retensi di bawah 31 hari.
- Bukti lokal: sample 32 hari dihapus, sample 30 hari tetap ada; test cleanup lulus **1 test / 3 assertion**.

## Temuan smoke browser Dashboard — DASH-01

- Server Docker lokal tersedia pada `127.0.0.1:8000`. Smoke anonim berhasil memuat `/platform/login` dan memastikan `/platform` menolak sesi kosong melalui redirect ke login.
- Smoke memakai Playwright headless dan menangkap console/page error; hasil lokal tidak menemukan error.
- Render dashboard, grafik, halaman Server/AI, dan interaksi Livewire dalam sesi superadmin belum dapat diverifikasi tanpa kredensial uji. Tidak ada password yang ditebak atau dibaca dari file rahasia.

## Pemeriksaan binary media pada container lokal — BLOG-03/04

- Container `pesantren-platform-app-1` berjalan dengan PHP 8.3.7, tetapi tidak menyediakan `clamscan` maupun `ffprobe` pada PATH.
- Implementasi scanner/metadata tetap fail-closed dan tidak boleh diubah menjadi status bersih/durasi palsu. Verifikasi runtime media memerlukan image/worker yang memang memasang binary tersebut.

## Pembaruan dependency image media — BLOG-03/04

- `Dockerfile` production dan `Dockerfile.dev` sekarang memasang paket Debian `clamav` dan `ffmpeg`; `ffmpeg` menyediakan binary `ffprobe` yang dipakai extractor durasi.
- Perubahan ini belum diverifikasi dengan rebuild karena build image penuh sengaja tidak dijalankan pada tahap ini. Container yang sedang berjalan masih memakai image sebelum perubahan, sehingga hasil pemeriksaan PATH lama tetap berlaku.
- Driver tidak diaktifkan otomatis. Production harus menetapkan `CENTRAL_MEDIA_SCANNER=clamav` dan `CENTRAL_MEDIA_METADATA_DRIVER=ffprobe`, lalu memastikan queue worker menjalankan `ScanCentralMediaFile`.
- Sebelum perubahan ini, `Dockerfile` membatasi `post_max_size` production 20 MB dan `Dockerfile.dev` 32 MB, sehingga video 1 GB tidak mungkin mencapai validator aplikasi. Keduanya kini 1 GB sebagai batas transport; validator service tetap menolak file yang melewati batas jenisnya.
- Binary `clamscan` saja belum berarti scanner siap: database definisi virus, refresh berkala, dan observability worker perlu dikonfigurasi di environment tujuan.

## Hardening ekspor statistik Chat — CHAT-01

- Halaman statistik sebelumnya membatasi akses lewat `canAccess()`, tetapi action ekspor belum memiliki guard mandiri. `exportCsv()` dan `exportPdf()` kini fail-closed dengan `403` untuk akun tenant atau akun pusat tanpa role platform.
- Bukti lokal: `CentralChatResponseStatisticsTest` lulus **3 test / 20 assertion**, termasuk nama file CSV periode dan penolakan ekspor tenant.

## Citation Live Chat Pusat — CHAT-01/ISO-01

- Retriever knowledge resmi hanya mengambil row `approved`; citation yang keluar ke guest dibatasi pada `title` dan `version`, bukan isi, path, source key, atau metadata actor.
- Server mengirim citation pada pesan AI dan frontend membangun elemen menggunakan `textContent`, sehingga konten judul knowledge tetap diperlakukan sebagai teks.
- Bukti: `PlatformKnowledgeApprovalTest` + `CentralChatTest` lulus **28 test / 306 assertion**. Perbaikan audit submit menjaga `from_status` tetap `draft`, trigger PostgreSQL menolak perubahan audit, dan actor/status tersedia untuk UI baca-saja; build asset belum dijalankan; pemeriksaan JavaScript sintaks lulus.

## 2026-12-11 — Audit Knowledge append-only — CHAT-01

- Database audit sebelumnya hanya bergantung pada konvensi service. Migration central `2026_12_11_100100_protect_platform_knowledge_audits` sekarang menambahkan trigger PostgreSQL `BEFORE UPDATE OR DELETE`.
- Bukti: `PlatformKnowledgeApprovalTest` lulus **4 test / 23 assertion** dan gabungan dengan `CentralChatTest` lulus **28 test / 306 assertion**. SQLite/non-PostgreSQL belum mendapat enforcement trigger setara.

## Pemeriksaan runtime media — BLOG-03/04

- `platform:media-runtime-check` sekarang memberi pemeriksaan repeatable untuk dependency media tanpa mengunggah atau mengubah data. Pada local default, hasil aktual adalah antivirus `disabled` dan extractor durasi `disabled`, exit 0.
- `--strict` dipakai sebagai gate acceptance/release; ia gagal bila driver disabled atau binary/database belum siap. Probe ClamAV memakai payload teks kecil yang bersih, bukan file kosong, karena file kosong menghasilkan exit code gagal walaupun database siap.
- Runbook pilot telah diperbarui. Verifikasi image baru, database virus `freshclam`, worker queue, dan environment production masih terbuka.

## 2026-12-11 — Runtime check Live Chat AI — CHAT-01

- `platform:chat-runtime-check` menyediakan pemeriksaan repeatable untuk flag Chat/AI dan health provider tanpa inferensi; provider Ollama hanya dipanggil pada endpoint `/api/tags`.
- Local default aktual: Chat dan AI `disabled`, exit 0. `--strict` gagal bila AI disabled atau semua provider gagal. Bukti `CentralChatRuntimeCheckTest` lulus **4 test / 10 assertion**; provider runtime Docker/staging/production masih belum diverifikasi.

## 2026-12-11 — Smoke publik pada stack Docker aktif — WEB-04/DASH-01/CHAT-01

- Stack lokal saat pemeriksaan terdiri dari `pesantren-platform-app-1`, PostgreSQL, dan Redis yang seluruhnya berstatus healthy; endpoint `/up` merespons HTTP 200.
- Smoke Playwright dengan base URL eksplisit `http://127.0.0.1:8000` lulus untuk 14 route publik/panel guard. Pemeriksaan mencakup skip link, perpindahan fokus keyboard ke `main`, form `/daftar`, serta tidak adanya console error.
- Smoke dashboard lulus pada `/platform/login` dan memastikan `/platform` tanpa sesi diarahkan ke login. Dashboard terautentikasi, editor Filament, upload media, dan interaksi Chat aktif belum diuji karena tidak ada kredensial uji.
- Percobaan default tanpa `BROWSER_MVP_BASE_URL` berhenti karena script memang memakai port preview `8088`; ini bukan kegagalan aplikasi. Stack Docker memakai port `8000`, sehingga acceptance harus menjalankan base URL eksplisit atau server preview `8088`.

## 2026-12-11 — Gate konfigurasi production — RELEASE-GATE

- Compose production dapat dipanggil saat Docker Desktop aktif, tetapi `docker compose -f docker-compose.production.yml config --quiet` berhenti pada interpolasi `services.minio.environment` karena `MINIO_ROOT_PASSWORD` belum disediakan. Beberapa variabel N8N/WAHA juga masih kosong.
- Ini dicatat sebagai blocker environment release. Tidak ada rahasia yang dibaca atau diisi otomatis; verifikasi compose, health HTTP, dan routing production tetap menunggu environment yang lengkap.
- Dengan placeholder proses lokal untuk `MINIO_ROOT_PASSWORD` saja, `docker compose -f docker-compose.production.yml config --quiet` lulus sebagai pemeriksaan sintaks/interpolasi; warning N8N/WAHA tetap menunjukkan konfigurasi integrasi belum lengkap. Hasil ini tidak menggantikan gate secret production.
- `.env.example` sebelumnya tidak mencantumkan nama variabel tersebut. Template sekarang mendokumentasikannya sebagai nilai kosong, sehingga setup dapat menemukan kebutuhan environment tanpa membocorkan atau membuat secret.
- Kedua command runtime juga dapat dipanggil dari container `app` yang sedang sehat dan exit 0 pada konfigurasi disabled. Ini membuktikan wiring command di image/runtime lokal, bukan kesiapan provider AI, ClamAV, atau ffprobe production.
- Regresi terbaru `PlatformTrafficMetricsTest`, `CentralChatRuntimeCheckTest`, dan `CentralMediaLibraryTest` lulus bersama **35 test / 119 assertion**. Bukti ini tetap terbatas pada PostgreSQL/runtime lokal; belum mencakup provider eksternal, image hasil rebuild, staging, atau production.
- `schedule:list` dari container aktif membuktikan wiring scheduler `MSG-01`, `CHAT-01`, dan DASH-01. Eksekusi delivery sengaja tidak dilakukan karena dapat menulis ledger dan mengirim kanal notifikasi; verifikasi runtime scheduler worker tetap terbuka.
- `PlatformSchedulerTest` lulus **1 test / 12 assertion** untuk keberadaan dan frekuensi enam command pusat. Test sengaja tidak menjalankan command delivery; idempotensi dan hasil kanal tetap diuji oleh suite service delivery.
- Hasil `docker compose config --format json` menunjukkan topology scheduler/worker sesuai blueprint: `schedule:work`, queue `notifikasi,default`, `broadcast`, dan `ai`. Ini hanya validasi konfigurasi; health production dan secret runtime belum diverifikasi.

## 2026-12-12 — Profile worker development — MSG-01/CHAT-01/BLOG-03/04

- Gap runtime lokal ditutup secara non-default: Compose development sekarang memiliki profile `workers` untuk scheduler dan tiga queue worker, tanpa mengubah service yang aktif pada stack default.
- Kedua varian Compose (`default` dan `--profile workers`) lulus validasi konfigurasi. Build image, start worker, health scheduler, scan media aktual, dan delivery nyata tetap ditahan sampai acceptance eksplisit.
- Kontrak environment Live Chat pusat sekarang terdokumentasi di `.env.example` dengan Chat/AI disabled secara default; ini mencegah operator mengira halaman publik aktif hanya karena flag tidak terlihat.
- Verifikasi stack default setelah penambahan profile tetap menunjukkan hanya `app`, `postgres`, dan `redis` yang running serta healthy; tidak ada worker yang menyala tanpa profile eksplisit.
- `CentralChatWidgetTest` lulus **2 test / 14 assertion** untuk include `public-header`, state flag disabled/enabled, endpoint session, dan pencegahan duplikasi bubble pada halaman penuh `/chat`.

## Revalidasi scheduler dan widget Chat — 2026-12-12

- Eksekusi ulang dalam service `app` lulus **3 test / 26 assertion** untuk `PlatformSchedulerTest` dan `CentralChatWidgetTest`.
- Pemeriksaan `git diff --check` tetap tidak menemukan whitespace error; dua peringatan CRLF berasal dari berkas tracked yang sudah memiliki perubahan lokal.

## RBAC operator Customer Service — 2026-12-12

- Gap role operasional Chat ditutup secara lokal dengan `central_chat.operator` dan role `customer_service` yang dapat diatur melalui resource Role/User pusat.
- Inbox Live Chat dan Statistik Respons CS menerima akun pusat berpermission; akun tenant dengan permission yang sama tetap ditolak. Permission knowledge tetap dipisahkan untuk menjaga separation of duties.
- Bukti: `CentralChatOperatorRbacTest` + `RolesAndPermissionsSeederTest` **4 test / 19 assertion**; regresi knowledge, Chat, dan statistik **31 test / 311 assertion**; lint PHP lulus.

## Sidebar Customer Service — 2026-12-12

- Navigasi pusat kini memiliki grup `Customer Service` tersendiri. Inbox Live Chat dan Statistik Respons CS dipindahkan ke grup ini; halaman Knowledge Resmi tetap terpisah di grup AI.
- Assertion struktur navigasi lulus bersama `CentralChatOperatorRbacTest` (**3 test / 10 assertion**).

## Exit status scheduler Chat — 2026-12-12

- Ditemukan dan diperbaiki false-success pada dua command scheduler Chat: exception sebelumnya dicatat tetapi tetap mengembalikan status sukses.
- `PlatformOperationalCommandsTest` lulus **2 test / 4 assertion** untuk memastikan kegagalan service diteruskan sebagai exit code failure.
## 2026-12-12 — Gap maskot widget ditutup sebagian — CHAT-01

- Audit menemukan aset `mascot-ai.png` sudah tersedia tetapi belum direferensikan oleh widget Live Chat.
- Perubahan lokal sekarang memasang aset tersebut pada bubble dan header chat. Ini memenuhi fallback maskot statis, tetapi belum menyatakan kebutuhan maskot animasi/final visual selesai.

## 2026-12-12 — CTA Live Chat diselaraskan — CHAT-01

- CTA `Daftar lembaga`, `Hubungi petugas`, dan `Lanjut bersama AI` kini terlihat pada widget aktif dan halaman penuh.
- `Lanjut bersama AI` tidak memanggil API baru; ia menjaga consent server-side dan hanya memfokuskan input setelah sesi diizinkan.

## 2026-12-12 — Allowlist Embed Blog Pusat — BLOG-03/04

- Editor pusat kini memiliki blok `Embed` eksplisit untuk YouTube dan Google Maps. Vimeo lama tetap dirender melalui blok legacy agar artikel existing tidak rusak.
- Renderer pusat mendaftarkan blok baru dan sanitizer mengizinkan host Maps yang diperlukan; validasi blok tetap mengunci scheme, host, path, dan query sebelum iframe dibentuk.
- Bukti lokal: `CentralEmbedTest` **4 test / 14 assertion** dan `CentralArticleContentRendererTest` **6 test / 19 assertion**.

## 2026-12-12 — Sapaan Live Chat — CHAT-01

- Gap sapaan sekali per perangkat ditutup pada layer UI: greeting dikirim sebagai data konfigurasi yang di-escape, lalu ditampilkan lokal setelah consent/session berhasil.
- Penanda versi di `localStorage` mencegah pengulangan; sapaan tidak masuk transcript pusat sehingga retensi/audit Chat tetap hanya mencatat percakapan pengguna dan sistem yang nyata.

## 2026-12-12 — Audit Chat ruang demo — CHAT-01/ISO-01

- Sebelum perubahan, halaman tenant demo dan pemilih demo belum menyertakan Chat pusat dan controller hanya mengizinkan host pusat.
- Guard `CentralChatPublicAccess` sekarang memisahkan host pusat, host demo yang dikonfigurasi, dan identitas tenant; session demo tetap guest pada koneksi pusat dan tidak menautkan user tenant.
- Verifikasi host lokal lulus **29 test / 339 assertion** untuk `CentralChatTest` dan `CentralChatWidgetTest`, termasuk landing resmi, formulir `/daftar`, `/coba`, landing demo, halaman penuh Chat, dan handoff opaque sekali pakai. Verifikasi dalam container tidak dapat dipakai karena PostgreSQL dari container diarahkan ke loopback `127.0.0.1`; test host berhasil setelah assertion memakai koneksi pusat secara eksplisit.
- Risiko yang masih terbuka: browser belum memverifikasi navigasi fragment dan cleanup URL pada dua origin nyata. Handoff tidak menaruh token session mentah di URL; kode opaque dibatasi origin demo, expiry, dan satu kali pakai.

## 2026-12-12 — Audit continuity formulir pusat — CHAT-01

- Audit menemukan landing resmi `/` dan formulir `/daftar` belum menyertakan widget meskipun halaman eksplorasi sudah memilikinya.
- Partial Chat kini dipasang pada kedua halaman pusat; karena origin tetap sama, session `localStorage` dapat dibaca kembali tanpa mekanisme baru.
- Regresi gabungan lulus **29 test / 339 assertion**. Bridge lintas-origin pusat ↔ demo sudah ada secara server-side; browser dua-origin tetap menjadi gate keamanan tersendiri.

## 2026-12-12 — Audit handoff Chat lintas-origin — CHAT-01/ISO-01

- Handoff lintas-origin kini memakai row pusat yang menyimpan hash kode opaque, ciphertext session sementara, host sumber/tujuan, expiry, dan `used_at`.
- Endpoint issue hanya menerima origin demo yang sama dengan `DEMO_PUBLIC_URL`; endpoint accept mengunci host tujuan, memakai row lock, menandai kode terpakai, dan menghapus ciphertext session.
- Frontend menaruh kode pada fragment `#chat_handoff=...`, bukan query string, lalu membersihkan fragment setelah accept; ini menghindari pengiriman kode melalui request HTTP awal.
- Browser dua-origin lokal dan pengaturan `DEMO_PUBLIC_URL` dengan port test sudah diverifikasi memakai fixture database test; pengaturan origin production masih harus diverifikasi sebelum gate CHAT-01 ditutup.

## 2026-12-12 — Acceptance browser Chat aktif lokal — CHAT-01

- Skrip Playwright `tools/browser_central_chat_acceptance.py` dijalankan melalui `with_server.py` pada server Laravel sementara dengan `CENTRAL_CHAT_ENABLED=true` dan `CENTRAL_CHAT_AI_ENABLED=false`.
- Bukti: `/`, `/daftar`, dan `/chat` HTTP 200; satu widget Chat per halaman; consent berhasil; `POST /chat/central/message` mengembalikan pesan guest yang dikirim; tidak ada console error atau page error; exit code 0.
- Batas bukti: balasan provider AI belum diaktifkan, fragment handoff pusat → demo dan cleanup URL belum diuji pada dua origin nyata, tenant demo production belum diprovisioning, serta staging/production belum dijalankan.
- Query read-only pada database Compose lokal mengembalikan `demo-missing`; fixture tenant demo atau environment staging diperlukan sebelum browser handoff dua-origin dapat dijalankan secara bermakna.

## 2026-12-12 — Hardening expiry handoff Chat — CHAT-01/ISO-01

- Regresi `CentralChatTest --filter=handoff_yang_kadaluarsa` lulus **1 test / 5 assertion**.
- Bukti menunjukkan handoff yang melewati `expires_at` ditolak pada origin tujuan, tidak ditandai terpakai, dan ciphertext token session tidak didekripsi atau dihapus.

## 2026-12-12 — Cleanup handoff Chat terjadwal — CHAT-01/ISO-01

- Menambahkan `platform:chat-handoff-prune` dengan frekuensi setiap 10 menit untuk menghapus handoff yang sudah melewati expiry dari koneksi pusat.
- Regresi expiry + cleanup lulus **2 test / 9 assertion**; `PlatformSchedulerTest` lulus **1 test / 14 assertion**.
- Ini menutup risiko ciphertext handoff expired tertinggal pada database lokal. Eksekusi scheduler nyata pada worker Docker, staging, dan production masih belum diverifikasi.
- Runtime read-only `schedule:list --json` dari container aktif menampilkan command tersebut pada expression `*/10 * * * *`; scheduler worker belum dijalankan sehingga belum ada bukti eksekusi nyata.

## 2026-12-12 — Hardening telemetry tenant DASH-01

- Test metrik di dalam container awalnya gagal karena tenant fixture hanya memiliki row registry tanpa database fisik. `tenancy()->initialize()` menandai tenancy aktif sebelum melempar `TenantDatabaseDoesNotExistException`; cleanup berikutnya memicu `Undefined array key local` pada FilesystemTenancyBootstrapper.
- `PlatformTenantTelemetryCollector` kini memeriksa `tenant->database()->manager()->databaseExists()` sebelum inisialisasi. Tenant tanpa database dicatat sebagai unavailable, tidak mengarang footprint/token, dan tidak memanggil cleanup tenancy parsial.
- Setelah perbaikan, `docker compose exec` dengan `DB_HOST=postgres` menghasilkan `PlatformMetricsTest` **10 test / 43 assertion** dan `PlatformOperationsConsoleTest` **20 test / 139 assertion** lulus. Ini juga memverifikasi snapshot dashboard tetap berjalan ketika registry memiliki tenant yang belum diprovisikan penuh.
- Label UI `Kunjungan situs publik` di dashboard dan halaman Server diubah menjadi `Kunjungan situs pusat` karena scope tenant masih menunggu keputusan owner.

## 2026-12-12 — Hardening online accounts telemetry — DASH-01

- `PlatformOnlineAccountsCollector` memakai preflight database yang sama sebelum memanggil `tenancy()->initialize()`. Tenant registry tanpa database fisik sekarang dihitung sebagai unavailable, sementara akun pusat tetap dihitung.
- Test baru membuktikan tidak ada konteks tenancy tertinggal. `PlatformMetricsTest` lengkap lulus **11 test / 48 assertion** di Compose dengan `DB_HOST=postgres`.

## 2026-12-12 — Hardening delivery tenant — MSG-01/ISO-01

- `PlatformMaintenanceDeliveryService` sebelumnya memanggil `tenant->run()` untuk lookup kontak WhatsApp/push meskipun tenant registry belum memiliki database fisik; cleanup package kemudian dapat memicu `Undefined array key local`.
- Preflight `tenant->database()->manager()->databaseExists()` kini dilakukan sebelum kedua lookup. Tenant yang belum diprovisikan menghasilkan delivery `skipped`, tanpa request WhatsApp/push dan tanpa konteks tenancy tertinggal.
- `PlatformMaintenanceDeliveryTest` di Compose dengan `DB_HOST=postgres` lulus **4 test / 18 assertion**.

## 2026-12-12 — Acceptance browser partial failure media — BLOG-03/04

- `tools/browser_platform_dashboard_smoke.py` dijalankan pada fixture akun `super_admin` disposable dengan `PLATFORM_BROWSER_PARTIAL_FAILURE_MEDIA_FILES` dan memaksa satu request `/upload-file` mengembalikan HTTP 503.
- Acceptance lulus: satu berkas menyelesaikan upload, satu berkas tetap memiliki retry aktif, retry hanya muncul pada item yang gagal, dan tidak ada page/console error tak terduga. Ini menutup acceptance browser partial failure multi-file secara lokal.
- Fixture akun dibersihkan pada `finally`; pemeriksaan read-only setelah run menemukan **0** akun dengan prefix `browser-partial-`. Container `app`, `postgres`, dan `redis` tetap `running/healthy`.
- Gate yang belum tertutup adalah konfigurasi/persistensi scanner dan `ffprobe` di production, provider AI nyata, delivery eksternal, tenant pilot, staging, dan production.

## 2026-12-13 — Temuan runtime AI tenant — CHAT-01/ISO-01

- Gap awal: Chat pusat dan Chat tenant sama-sama memakai `AiGateway`, tetapi belum memiliki profil sumber runtime yang eksplisit. Perbaikan menambahkan resolver pusat/tenant-pusat/tenant-mandiri dan registry provider tenant pada koneksi pusat.
- Risiko isolasi circuit-breaker ditemukan oleh audit: kunci `provider:compatible` sebelumnya global. Kunci kini menjadi `tenant:<tenant_id>:provider:<provider>` untuk mode mandiri; AI pusat tetap memakai kunci global. Regresi tenant A gagal lalu tenant B berhasil menutup risiko availability bleed.
- `AiRuntimeSeparationTest` lulus **6/33** dan `AiTenantSettingTest` lulus **12/54**. Health check mode mandiri hanya memeriksa endpoint tenant; tidak ada request ke provider pusat pada mode mandiri yang gagal; API key tenant tidak tampil sebagai plaintext pada row database.
- Status provider mandiri fail-closed: konfigurasi tidak lengkap atau endpoint gagal tidak memanggil fallback pusat otomatis. Pesan rekomendasi pusat bukan bukti fallback; operator tetap perlu tindakan eksplisit.
- Risiko tersisa: provider kompatibel nyata belum diaktifkan, DNS rebinding pada hostname tetap memerlukan kontrol jaringan/egress environment, serta acceptance browser/staging/production belum dijalankan.
- Regresi Wizard `AiWizardPengaturanTest` ternyata berada pada helper test Filament `fillForm()` yang me-refresh schema dan mengembalikan field step Wizard ke default. Test kini memakai `set('data.…')` untuk state Livewire eksplisit; suite lulus **12 test / 61 assertion** tanpa perubahan alur produksi.
- Resource registry provider AI tenant memiliki guard superadmin platform terpisah dari izin tenant; `PlatformAiProviderConfigTest` lulus **2/7** untuk akses superadmin, akun pusat biasa, dan akun tenant.
- Hardening gateway memastikan hasil non-provider (policy blocked, prompt disabled, runtime unavailable, dan degradasi) tetap membawa scope runtime yang benar; pesan runtime unavailable untuk konteks pusat juga tidak lagi menyebut AI mandiri.

## 2026-12-13 — Audit wiring status runtime UI — CHAT-01/ISO-01

- Audit menemukan `PengaturanAi` sempat tidak lagi memanggil `AiRuntimeResolver`, sehingga Blade menerima runtime kosong dan menampilkan `Belum ada data` walaupun gateway sudah memiliki profil runtime.
- Wiring runtime dikembalikan dan label statis `Mesin AI (Ollama)` diganti menjadi `Provider AI` agar konfigurasi kompatibel maupun mandiri tidak salah diberi nama.
- Regresi terarah lulus: smoke `PengaturanAi` **1/5** dan suite penuh `AiWizardPengaturanTest` **12/62**.

## 2026-12-13 — Hardening endpoint provider tenant — CHAT-01/ISO-01

- Provider AI mandiri kini wajib memakai host yang masuk `AI_TENANT_PROVIDER_ALLOWED_HOSTS`; wildcard hanya berlaku untuk subdomain, HTTP default ditolak, dan IP privat/reserved literal, userinfo, query, serta fragment ditolak.
- Form resource provider memakai validasi server-side yang sama. Request kompatibel mematikan redirect agar endpoint tidak dapat mengarahkan worker ke host lain.
- Bukti: `AiProviderEndpointPolicyTest` lulus **2 test / 9 assertion** dan `AiRuntimeSeparationTest` lulus **8 test / 44 assertion**, termasuk konfigurasi provider yang diblokir tanpa request jaringan serta persistensi health provider tenant.
- Sisa risiko operasional: DNS rebinding hostname dan egress firewall tetap harus dikunci pada environment staging/production; provider nyata belum diaktifkan.

## 2026-12-13 — Regression resource provider AI tenant — CHAT-01/ISO-01

- Form resource sempat gagal sebelum validasi URL karena closure `rules()` dievaluasi sebagai closure konfigurasi oleh Filament. Bentuknya diubah ke `->rule(fn () => validatorClosure)` agar parameter validator diteruskan saat validasi form.
- Resource juga ternyata belum mendaftarkan halaman `index`; route list/create/edit kini lengkap dan action health memiliki halaman tujuan yang valid.
- Bukti: `PlatformAiProviderConfigTest` **4 test / 20 assertion** lulus, termasuk tombol buat pada list, endpoint di luar allowlist tidak membuat registry, dan endpoint yang diizinkan menyimpan API key melalui cast encrypted.
- Regresi gabungan AI/Filament sebelumnya lulus **32 test / 164 assertion**; route list resource mengonfirmasi `/platform/platform-ai-provider-configs`, `/create`, dan `/{record}/edit` terdaftar. Container app, PostgreSQL, dan Redis tetap sehat.
- Smoke auth terakhir tidak dapat menyelesaikan login karena password akun disposable telah berubah saat sesi testing; tidak ada reset paksa agar perubahan pengguna tidak tertimpa. Proses server preview tetap aktif, tetapi PostgreSQL lokal kemudian crash saat regresi gabungan karena `/dev/shm` kehabisan ruang dan sekarang menolak koneksi; tidak ada reset atau penghapusan container/data.
- Test resource terisolasi sesudah penambahan tombol tetap lulus **4 test / 20 assertion**. Percobaan gabungan pertama menghasilkan 15 lulus / 17 gagal karena PostgreSQL masuk recovery, bukan assertion fungsional baru.
- Pemeriksaan container menunjukkan `ShmSize=67108864` (64 MB) dan `/dev/shm` menjadi penyebab migrasi memicu crash. Service PostgreSQL dipulihkan/recreate tanpa menghapus volume/data; konfigurasi lokal kemudian dinaikkan menjadi 512 MB.
- Setelah pemulihan, regresi gabungan enam suite lulus **32 test / 164 assertion**; container app, PostgreSQL, dan Redis kembali sehat. Preview `/platform/login` HTTP 200 dan smoke guard browser lulus.
- Revalidasi dashboard pusat lulus **32 test / 193 assertion** (`PlatformMetricsTest` 12/52 + `PlatformOperationsConsoleTest` 20/141), termasuk telemetry sample/stale, akun online tenant, urutan dampak, agenda, pemeliharaan, antrean Chat, shortcut, dan isolasi lampiran tiket.
- Acceptance authenticated terbaru menggunakan akun superadmin disposable lulus untuk `/platform/platform-ai-provider-configs`, termasuk login, heading, tombol `Buat provider AI tenant`, render tabel health, dan screenshot visual tanpa error page/console; verifikasi database menunjukkan akun disposable sudah dihapus (`0`).
- Pemeriksaan runtime media lokal dengan `CENTRAL_MEDIA_SCANNER=clamav` dan `CENTRAL_MEDIA_METADATA_DRIVER=ffprobe` lulus dalam mode strict: binary/database ClamAV dan ffprobe siap. Default production tidak diubah; bukti deployment worker/scanner tetap memerlukan environment target.
- Revalidasi CMS Blog Pusat pada PostgreSQL Compose lulus **53 test / 216 assertion** (`CentralBlogPublicTest` + `CentralMediaLibraryTest`), termasuk editor/autosave/pratinjau, media privat, quota, retry, scanner/duration, embed, gallery, cover, dan isolasi tenant.
- Runner browser dashboard kini mencakup halaman list provider AI pada mode terautentikasi. Smoke tanpa kredensial membuktikan login/redirect guard, dan acceptance visual provider sudah dijalankan dengan akun superadmin disposable pada server preview.

## 2026-12-13 — Browser acceptance provider AI tenant — CHAT-01/DASH-01

- Acceptance dijalankan pada server preview sementara port `18088` dengan database `pesantren_test_asrama_solo`; login superadmin disposable berhasil dan halaman `/platform/platform-ai-provider-configs` merender list provider.
- Smoke lulus tanpa error page/console yang tidak diharapkan. Setelah selesai, server dihentikan dan akun test dihapus (`remaining_test_account = 0`).
- Bukti ini menutup acceptance browser lokal halaman list provider, bukan bukti provider AI eksternal, worker, staging, atau production.
- Runbook lokal diperbarui dengan perintah preview port alternatif, environment smoke, dan aturan cleanup agar pemilik produk dapat mengulang pemeriksaan tanpa menyimpan secret.

## 2026-12-13 — Probe health provider AI tenant — CHAT-01/DASH-01

- `PlatformTenantAiProviderHealthService` memeriksa database tenant sebelum masuk konteks tenant, melewati provider mandiri yang belum aktif, memanggil `AiGateway::providerHealth()` tanpa inferensi, lalu menyimpan status/model/latensi/scope ke `last_health` dan `last_health_at` pada registry pusat.
- Command `platform:ai-tenant-health` dan scheduler lima menit sudah terdaftar. Konteks tenancy dikembalikan setelah tiap probe; database tenant yang belum tersedia menghasilkan `unknown`, bukan error jaringan palsu.
- Bukti lokal: test health provider tenant lulus sebagai bagian dari `AiRuntimeSeparationTest` **8 test / 44 assertion**; `PlatformSchedulerTest` lulus **1 test / 18 assertion**.
- Tabel resource pusat kini menampilkan status/detail health terakhir dan action manual `Periksa sekarang`, sehingga admin dapat memvalidasi provider tanpa menunggu scheduler.

## 2026-12-13 — Snapshot health tenant pada dashboard AI — DASH-01/CHAT-01

- Gap UI: `last_health` provider mandiri sudah tersimpan di registry, tetapi belum dibawa ke halaman `AI Platform`. Collector kini memproyeksikan data itu sebagai metadata read-only tanpa probe jaringan tambahan.
- Saat probe pusat disabled atau gagal, collector tetap mengembalikan daftar snapshot tenant; status pusat tetap `unknown`, sehingga dashboard tidak mengubah data yang belum terukur menjadi sehat.
- View menampilkan tenant/provider/status/model/waktu pemeriksaan/detail dan aman untuk kondisi kosong atau status `unknown`.
- Bukti: `PlatformMetricsTest` **12/52** dan `PlatformOperationsConsoleTest` **20/141** lulus pada PostgreSQL Compose dengan hostname `postgres`; `php -l` service lulus. Percobaan awal tanpa `TEST_DB_HOST=postgres` gagal karena loopback container `127.0.0.1:5432`, lalu diulang sesuai `LOCAL-TESTING.md` dan lulus.

## 2026-12-13 — Default knowledge dan persona Live Chat — CHAT-01

- Sebelum seed, `platform_chat` belum memiliki prompt registry aktif sehingga Live Chat hanya berjalan dengan prompt fallback. Persona Khadim kini terdaftar sebagai `platform_chat` versi 1 aktif dan tercatat pada `ai_audit_log.prompt_version_id`.
- Knowledge pusat sengaja dibuat sebagai sumber `approved` bawaan aplikasi agar Live Chat publik dapat langsung memakai fakta resmi produk. Revisi berikutnya tetap harus melalui draft, approval, audit, dan dapat dicabut operator.
- Knowledge default tidak boleh dipakai untuk status akun, harga, jadwal, data lembaga, atau klaim kemampuan yang tidak tertulis. Persona diarahkan untuk mengatakan `Belum ada data resmi` dan menawarkan petugas.
- Preview yang sudah hidup sebelum perubahan masih memakai environment `CENTRAL_CHAT_OFFICIAL_KNOWLEDGE_ENABLED=false`; ini menjelaskan audit chat yang memiliki prompt persona tetapi `official_knowledge_source_ids` kosong. Kode dan seed sudah siap, namun runtime perlu direstart dengan flag knowledge `true` untuk verifikasi source citation end-to-end.
- Animasi maskot diperluas menjadi state-driven: idle, thinking, reply, handoff, dan error. `prefers-reduced-motion` menonaktifkan seluruh gerak dekoratif dan reveal pesan.

## 2026-12-13 — Regresi persistensi Provider AI Tenant

- Bug terkonfirmasi pada resource provider: `Select` boolean untuk `is_enabled` mengirim `''` ketika status dinonaktifkan, sehingga PostgreSQL menolak update tipe boolean dan UI tampak kembali ke konfigurasi sebelumnya.
- Perbaikan memakai `Toggle` boolean. Test edit sekarang membuktikan endpoint/model/status berubah sesuai input dan API key lama tetap dipertahankan jika field API key dikosongkan.
- Bukti: `PlatformAiProviderConfigTest` lulus **5/29** pada PostgreSQL Compose dengan `TEST_DB_HOST=postgres`; secret tidak dicetak atau ditulis ke repository.

## 2026-12-13 — Provider kompatibel lokal berhasil dipakai Live Chat

- Endpoint provider lokal `/v1/models` hidup di IPv4 dan mengembalikan 222 model, termasuk `hamdan-lite`. Endpoint chat menolak request tanpa bearer key (HTTP 401) dan menerima request terautentikasi (HTTP 200, balasan tidak kosong).
- Database lokal aktif sempat belum memiliki row knowledge resmi karena seeder belum dijalankan pada database tersebut. `PlatformKnowledgeSeeder` dijalankan idempoten; jalur chat berikutnya mencatat satu sumber `approved` dan satu citation publik.
- Uji end-to-end `CentralChatService` memakai runtime `compatible/hamdan-lite` berhasil. Konfigurasi lokal kini persisten pada `.env` yang diabaikan Git; ini belum menjadi bukti worker, staging, atau production.
- Smoke HTTP dengan cookie sesi dan header CSRF seperti browser berhasil membuat session, mengirim message, menerima status `ai`, balasan non-kosong, dan satu citation. POST tanpa cookie mendapat 419 sesuai proteksi CSRF.

## 2026-12-13 — Revalidasi Docker lokal untuk rencana Dashboard/CMS — DASH-01/CHAT-01/BLOG-03/04/ISO-01

- Compose aktif dan sehat: konfigurasi lulus, `app`/PostgreSQL/Redis healthy, dan `/up` HTTP 200.
- Scheduler terdaftar lengkap pada container aktif; profile worker sengaja tidak dinyalakan dalam pemeriksaan ini supaya tidak memproses antrean tanpa persetujuan operasional.
- Runtime Chat default disabled dan tidak menghubungi provider. Strict media check memakai override proses sementara menemukan `clamscan` serta `ffprobe` ready; default environment tidak diubah.
- Regresi container lulus **13/103** untuk runtime AI tenant, default knowledge/persona, dan widget maskot. Audit sebelumnya yang menyebut breaker global tidak lagi berlaku pada kode saat ini; test tenant A gagal lalu tenant B berhasil membuktikan kunci provider mandiri terisolasi per tenant.
- Revalidasi `CentralChatTest` terbaru lulus **29/315** pada PostgreSQL Compose; tidak ada provider eksternal yang dipanggil. Handoff, limiter, consent, redaksi PII, isolasi korpus tenant, timeout/follow-up, assignment, dan kontrol operator tetap lulus.
- Test end-to-end knowledge menambah bukti bahwa hanya sumber `approved` pusat yang diteruskan ke `AiGenerateRequest`, dicatat pada audit/context dan metadata pesan, lalu diproyeksikan sebagai citation publik; suite terbaru `CentralChatTest` lulus **30/325**.
- Gap health stale DASH-01 ditutup: collector menghitung timestamp `last_health_at` dengan ambang konfigurasi 180 detik, hanya status `ok` yang kedaluwarsa diubah menjadi `stale`, dan view memetakan status itu menjadi `Kedaluwarsa` tanpa request provider baru. `PlatformMetricsTest` lulus **13/54**.
- Revalidasi `CentralBlogPublicTest` + `CentralMediaLibraryTest` terbaru lulus **53/216**; private media, host/tenant isolation, quota cleanup, retry, scanner/duration, embed allowlist, cover, gallery, dan autosave tetap terjaga.
- Revalidasi `PlatformOperationsConsoleTest` terbaru lulus **20/141**; dashboard, agenda, maintenance, antrean Chat, shortcut pusat, heartbeat, support assignment, dan guard lampiran tetap lulus setelah hardening stale health.
- Temuan yang masih membutuhkan environment/keputusan rilis: provider kompatibel nyata dan secret manager, egress/DNS, worker aktif, delivery eksternal, pilot Asy-Syifaa, staging/production, serta approval final motion maskot.
- Acceptance Playwright pada Docker aktif (`BROWSER_MVP_EXPECT_AI=true`) lulus untuk `/`, `/daftar`, dan `/chat`, termasuk consent, message submit, balasan AI, widget tunggal, serta tanpa error console/page.
- Smoke publik fresh sesudah runtime AI aktif mencakup 14 route pada desktop dan mobile (28 pemeriksaan); seluruh HTTP 200, fokus aksesibilitas benar, dan `console_errors=[]`.

## 2026-12-13 — Healthcheck worker lokal

- Container worker lokal sebelumnya tetap `health: starting` karena image FrankenPHP membawa healthcheck port `2019`, sedangkan service queue/scheduler mengganti command menjadi proses Artisan tanpa Caddy.
- `docker-compose.yml` kini memberi healthcheck berbasis command PID 1 untuk scheduler, queue `notifikasi,default`, queue `broadcast`, dan queue `ai`. Setelah recreate, keempatnya berstatus `healthy`.
- Ini menutup verifikasi worker lokal, tetapi tidak mengubah `docker-compose.production.yml` yang memang menonaktifkan healthcheck worker dan belum menjadi bukti delivery/worker production.
- Log runtime scheduler mengonfirmasi `platform:heartbeat`, `platform:metrics-sample`, dan `platform:chat-sla-escalate` dieksekusi sampai `DONE`; sample metric terbaru tercatat pada koneksi pusat.

## 2026-12-13 — Production compose preflight

- Production compose dapat dirender dengan `config --quiet` menggunakan placeholder proses untuk `MINIO_ROOT_PASSWORD`; warning variable opsional WAHA/N8N tetap terlihat karena secret lokal tidak tersedia.
- Compose production tidak memuat referensi retired v2; satu kecocokan di `.github/copilot-instructions.md` adalah instruksi larangan, bukan service atau route.
- Gate yang belum tertutup: Hostinger `pesantren-platform`, Traefik routing, HTTP/health production, worker production, dan delivery eksternal.

## 2026-12-13 — Dashboard legacy dikeluarkan dari panel pusat

- Permukaan legacy aman untuk dikeluarkan melalui registrasi Filament, tanpa menghapus model/migrasi yang mungkin masih menjadi dependensi alur internal.
- Resource yang tidak lagi terdaftar di panel `admin`: billing/langganan, invoice, katalog modul legacy, pengumuman lama, dan resource proyek internal.
- Widget `PlatformOverview` sebelumnya masih memanggil URL pengumuman/proyek/modul lama; seluruh referensi tersebut sudah dihapus atau diarahkan ke broadcast/blog/media yang sesuai PRD.
- Halaman instalasi/aktivasi/kuota bukan menu utama PRD, tetapi masih dibutuhkan sebagai deep-link/alur operasional; semuanya disembunyikan dari navigasi, bukan dihapus dari route.
- Verifikasi statis: PHP lint seluruh berkas yang diubah lulus, `git diff --check` lulus, dan `route:list --path=platform` menampilkan route baru tanpa route legacy yang dikeluarkan.
- Verifikasi test terautentik tertahan oleh PostgreSQL test pada `127.0.0.1:5432` yang menolak koneksi. Ini blocker lingkungan, bukan kegagalan assertion kode.
- Percobaan ulang menggunakan `TEST_DB_HOST=postgres` juga dihentikan setelah sekitar dua menit tanpa output; PostgreSQL Compose tetap sehat dan menerima koneksi, tetapi suite belum menghasilkan bukti lulus.

## 2026-12-13 — Domain monitoring dan insiden otomatis — DASH-01/ISO-01

- Gap lokal yang ditemukan dari PRD: scheduler belum memeriksa DNS/HTTPS/akses/waktu respons domain tenant. Kini tersedia probe, health ledger pusat, command lima-menitan, dan integrasi ke snapshot kendala aktif.
- Klasifikasi sengaja tidak menganggap satu timeout sebagai gangguan aktif: akses gagal menunggu 24 jam, respons lambat menunggu tiga probe, sedangkan DNS salah arah dan HTTPS kedaluwarsa langsung menjadi insiden.
- Ditemukan saat regresi bahwa key insiden terhapus sebelum pemeriksaan sehat kedua. Lifecycle diperbaiki agar setiap probe sehat diteruskan ke `PlatformIncidentService`; suite akhir lulus dan tiket benar-benar berubah menjadi `closed` setelah dua probe sehat.
- Tiket otomatis membutuhkan `created_by_user_id` nullable. Migrasi tambahan menerapkan aturan ini tanpa menyimpan secret atau menebak actor.
- `PlatformDomainProbe` tidak menjalankan redirect bebas, tidak memakai HTML/script dari domain, dan hanya menganggap status 2xx–4xx sebagai endpoint yang terjangkau; status 5xx tetap dianggap tidak sehat.
- Sisa risiko: `expected_ips` harus diisi sesuai routing DNS lingkungan acceptance; fallback subdomain, notifikasi inbox/WhatsApp, dan pengujian egress DNS/TLS nyata masih memerlukan keputusan dan lingkungan staging.
- Bukti lokal akhir: `PlatformDomainMonitoringTest` **3/13**; migrasi development selesai; semua file terkait lulus PHP lint.

## 2026-12-13 — Panel PRD baru tervalidasi — DASH-01

- Percobaan awal panel gagal karena proses test memakai `127.0.0.1:5432` dari dalam container. Setelah memakai `TEST_DB_HOST=postgres`, suite berjalan normal.
- `PlatformPanelAuthedSmokeTest` lulus **6 test / 58 assertion**. Tidak ada bukti runtime yang mengharuskan penghapusan model/migrasi legacy; cukup mengeluarkan registrasinya dari permukaan `/platform` sambil mempertahankan deep-link internal yang masih diperlukan.
- `PlatformIncidentTest` lulus **3/20**, sehingga deduplikasi tiket, pemulihan, guard superadmin, dan kondisi normal tanpa insiden tetap aman.

## 2026-12-13 — Modul Domain & Website pada sidebar — DASH-01

- PRD mensyaratkan menu `Domain & Website`; sebelumnya hasil monitoring hanya masuk ke snapshot/kendala mitra. Halaman baca-saja `/platform/domain-website` kini ditambahkan agar operator memiliki modul eksplisit.
- Halaman sengaja membaca ledger, bukan melakukan probe pada request web, sehingga membuka halaman tidak membebani domain tenant atau membuat insiden baru.
- `PlatformDomainWebsiteTest` lulus **2/7**: superadmin melihat status health dan akun tenant ditolak di server-side.

## 2026-12-13 — Pengingat HTTPS tenant — DASH-01/MSG-01

- Requirement H-30/H-7/H-1 kini memakai `PlatformAnnouncement` terbit pada inbox tenant, dengan stage pada ledger domain untuk mencegah duplikasi.
- Saat tanggal sertifikat berubah karena perpanjangan, stage di-reset agar pengingat siklus baru tidak tertahan oleh sertifikat lama.
- Delivery WhatsApp/push sengaja tidak dipaksa oleh probe; environment harus mengaktifkan consent/provider melalui alur Pusat Notifikasi.
- Regresi akhir monitoring menjadi **4/18** dan seluruh migrasi development berstatus `Ran`.

## 2026-12-13 — Konsistensi pintasan Domain & Website — DASH-01

- Setelah halaman Domain & Website dibuat, ditemukan pintasan beranda yang masih menuju anchor lama pada daftar Mitra. URL tersebut diganti ke route halaman domain pusat dan diuji melalui Livewire.
- Regresi console penuh setelah perubahan lulus **21/142**; proses sempat lama karena sinkronisasi disk PostgreSQL, tetapi selesai PASS tanpa restart atau kill proses.

## 2026-12-13 — Verifikasi Live Chat knowledge runtime — CHAT-01

- Runtime config container aktif menunjukkan Chat, AI, dan official knowledge semuanya `true`; health command menemukan provider compatible sehat dengan 222 model.
- Acceptance browser nyata lokal menghasilkan balasan AI dan tidak menemukan console/page error pada tiga route publik.
- Query metadata pesan AI terbaru hanya mengeluarkan jumlah source/citation: masing-masing **1**. Isi pesan, endpoint, dan secret tidak dicetak.

## 2026-12-13 — Fallback domain custom ke subdomain — DASH-01/ISO-01

- Fallback tidak boleh aktif hanya karena satu timeout. Service menunggu status `unavailable` setelah ambang 24 jam, lalu memeriksa subdomain fallback secara terpisah.
- Middleware hanya mempercayai ledger health pusat, memastikan target masih merupakan domain subdomain milik tenant yang sama, memeriksa health target yang fresh, dan memakai 302 agar pemulihan tidak tertahan cache browser.
- Exclusion admin/API/Livewire/embed/storage/signed URL mencegah sesi, webhook, upload, atau tautan bertanda tangan berpindah origin secara diam-diam.
- `RedirectDomainKanonis` diberi guard anti-loop saat subdomain menjadi tujuan fallback meskipun domain custom ditandai canonical.
- Uji fallback lulus **7 assertion**; validasi domain nyata, DNS/TLS publik, dan routing edge staging/production tetap belum terbukti.

## 2026-12-13 — Audit penutup panel dan environment lokal

- `PlatformPanelAuthedSmokeTest` terbaru lulus **6 test / 59 assertion** dengan host database Compose yang benar; kegagalan percobaan pertama hanya karena `TEST_DB_HOST` tidak diteruskan ke container dan Laravel memakai `127.0.0.1`.
- `docker compose config --quiet`, health seluruh service lokal, dan `git diff --check` lulus.
- Checklist `task_plan.md` menunjukkan **61 selesai, 4 terbuka (93,8%)**. Empat item terbuka tidak dapat dibuktikan dari localhost: staging/domain nyata, provider-worker-delivery acceptance, pilot Asy-Syifaa, dan approval aset maskot final.

## 2026-12-13 — Recheck target staging

- `docker compose ls` mengonfirmasi hanya project lokal `pesantren-platform` yang aktif dengan 7 service sehat. Target `pesantren-platform-stage` tidak tersedia pada Docker Desktop lokal.
- Tidak ditemukan URL/host staging pada konfigurasi non-secret yang bisa dipakai untuk acceptance. Gate staging tetap menunggu target yang disetujui pemilik produk; tidak ada deploy atau perubahan production.

## 2026-12-13 — Strict media runtime lokal — BLOG-03/04

- Strict check awal gagal hanya pada ClamAV karena database signature belum tersedia; ffprobe sudah siap.
- Akar masalahnya adalah Compose development belum memiliki volume signature/updater. Perbaikan menambahkan `clamav_data` pada app/worker dan `clamav-updater` opsional di profile `workers`.
- Setelah fresh signature selesai, strict check lulus dengan ClamAV dan ffprobe `ready`; updater juga berstatus `healthy`.
- Perbaikan ini menutup gap lokal reproducibility, bukan bukti konfigurasi scanner/worker pada staging atau production.
- Regresi `CentralMediaLibraryTest` sesudah recreate service lulus **32 test / 114 assertion**; tidak ditemukan regresi akibat volume signature atau updater lokal.

## 2026-12-13 — Isolasi test runtime provider — CHAT-01/MSG-01

- Provider kompatibel yang sengaja aktif pada `.env` development membuat `CentralChatRuntimeCheckTest` mendeteksi provider tambahan, sehingga tiga assertion fixture gagal meskipun runtime aplikasi sehat.
- Akar masalah berada pada fixture test yang tidak mengunci `ai.router.defaults`, bukan pada command production. `setUp` test kini mengosongkan defaults dan tetap membiarkan production membaca konfigurasi provider sebenarnya.
- Regresi sesudah perbaikan lulus **12 test / 59 assertion** untuk Chat runtime, scheduler, dan delivery maintenance.
- Smoke HTTP pascarecreate tetap lulus pada `/up`, landing `/`, `/chat`, dan `/platform/login` (semuanya HTTP 200).
# 2026-12-12 — Revalidasi runtime dan target lingkungan

- Compose lokal kembali menunjukkan `app`, `postgres`, dan `redis` sehat; `docker compose config --quiet` serta `git diff --check` lulus. Regresi `CentralChatRuntimeCheckTest` + `CentralChatWidgetTest` lulus **8 test / 50 assertion**, termasuk provider Ollama tanpa model yang ditolak fail-closed dan animasi maskot dengan fallback `prefers-reduced-motion`.
- Pemeriksaan Computer secara read-only menemukan Docker Desktop aktif dan hanya project lokal `pesantren-platform`; target `pesantren-platform-stage` tidak terlihat. Chrome menunjukkan landing `http://localhost/`, sedangkan `/platform` berhasil menuju halaman login lokal. Tidak ada perubahan atau deploy production.
- Smoke browser publik fresh pada `http://127.0.0.1` lulus **14 route × 2 viewport = 28 pemeriksaan**, dengan HTTP 200, fokus skip link benar, satu target `<main tabindex="-1">`, dan tanpa console error. `/chat` secara benar menampilkan pesan mode AI disabled karena flag provider tidak diaktifkan di development.
- Gate yang masih memerlukan input/lingkungan eksternal: URL/host staging, provider AI nyata, scanner/ffprobe dan worker production, delivery WhatsApp/SMTP/push, provisioning pilot Asy-Syifaa, serta persetujuan aset maskot final.
# 2026-12-15 — Root cause Live Chat tidak bisa ditutup

- Reproduksi browser: buka widget, drag maskot ke koordinat tombol `×`, lalu klik tombol. Playwright melaporkan `.central-chat-mascot-shell` dari `.khadim-path` mengintersep pointer event.
- Akar masalah adalah urutan stacking layer, bukan route/controller/API. `khadim-path` memang dibuat selalu di atas halaman (`z-index: 10001`), sementara root chat hanya `z-index: 80`.
- Solusi paling kecil dan aman adalah menaikkan root widget ke `z-index: 10002`; maskot tetap bebas melayang, tetapi panel, tombol, input, dan tombol tutup selalu menerima interaksi.
- Regresi static/feature widget dan browser setelah rebuild lulus. Jalur backend/API tidak disentuh; coverage alur session/consent/message/status/handoff/timeout/isolasi tetap berasal dari test Live Chat yang sudah ada.
- Full suite tidak dapat dijadikan gate release saat ini: runner dihentikan signal 9 setelah test tema panel yang sangat lambat. Selain itu worker default lokal restart dan worker broadcast unhealthy; perlu pemeriksaan resource/log service terpisah sebelum acceptance environment.
# Temuan terbaru — 15 Desember 2026

- Bug Live Chat `/chat` bukan berasal dari logika source terbaru, tetapi dari bundle `public/build` yang tertinggal. Setelah rebuild Vite, guard Escape bekerja dan smoke browser lulus 66/66 pemeriksaan pada 33 route dan 2 viewport.
- Default konfigurasi lokal dapat membuat Live Chat tampil sebagai “sedang disiapkan” bila `CENTRAL_CHAT_AI_ENABLED` belum aktif atau knowledge resmi belum tersedia. Ini fail-closed yang disengaja; pengujian production harus memakai provider, knowledge, dan secret runtime resmi.
- Fixture AI yang berjalan berulang pada database lokal dapat mewarisi pivot role lama ketika auto-increment id dipakai ulang. Fixture telemetry sekarang membersihkan role pivot sebelum assertion RBAC; ini memperbaiki determinisme test tanpa melonggarkan otorisasi production.
- `AiGateway` sebelumnya mengembalikan runtime scope yang benar kepada pemanggil tetapi menulis scope default ke metering/audit. Scope sekarang dipasang sebelum post-policy, metering, dan audit.
- Status release tetap lokal: Compose sehat, build lulus, browser/API regressions lulus, tetapi full suite stabil, staging/production health, provider/delivery eksternal, pilot, dan approval masih memerlukan bukti terpisah.

# 2026-12-15 — Gate release setelah revalidasi modul

- `AkademikServiceTest` lulus **4/16** setelah fixture central tidak lagi menginisialisasi database tenant fisik dan route assertion disamakan dengan panel tenant aktual.
- `AkuntanModulTest` lulus **5/33** setelah request pembalikan jurnal pada fixture mengirim token CSRF melalui helper yang sama dengan alur HTTP test lain. Proteksi CSRF production tidak dilonggarkan.
- Unit suite selesai **161/463**. Percobaan full feature suite terpisah tidak menghasilkan exit summary karena child runner terputus setelah proses panjang; hasilnya tidak dianggap PASS.
- Build Vite lulus **862 module**. `docker compose config --quiet` dan production compose config dengan placeholder proses lulus. Endpoint publik lokal mengembalikan 200; latency localhost terukur sekitar 2,5–11 detik per request pada Docker Desktop Windows sehingga acceptance performa perlu diulang setelah optimasi/resource check.
- Semua service Docker lokal saat recheck berstatus `healthy`. Smoke browser 33 route × 2 viewport yang sudah lulus tetap menjadi bukti terakhir yang valid; rerun terbaru dihentikan karena runner tertahan pada latency dan tidak menghasilkan ringkasan.

# 2026-12-15 — Temuan API tenant: urutan middleware dan state worker

- `/api/tenant/*` sebelumnya menjalankan `auth:sanctum` sebelum konteks tenant efektif pada API group. Gejalanya token dibaca dari koneksi pusat atau token tenant A dapat terbawa ke tenant B pada proses test yang sama.
- Akar masalah terdiri dari dua lapis: middleware resolver belum masuk prioritas Laravel sebelum `AuthenticatesRequests`, dan guard Sanctum/AuthManager dapat menyimpan state antar-request pada worker long-lived. Middleware baru sekarang me-resolve host, membersihkan tenancy pada `finally`, dan memanggil `forgetGuards()` sebelum/sesudah request.
- `ThemeApiController` tidak lagi menambahkan `auth:sanctum` dari constructor; route group menjadi satu-satunya gerbang autentikasi sebelum pemeriksaan permission controller.
- Bukti: `ThemeApiTest` PASS **1 test / 18 assertion** meliputi tenant A, central host, tenant B, persistensi Setting, dan isolasi token.
- Rangkaian percobaan membuat 37 database tenant disposable dan memenuhi `/dev/shm` PostgreSQL lokal. Semua database dengan pola khusus test dan row central terkait sudah dibersihkan; PostgreSQL healthy setelah restart. Ini masalah resource test lokal, bukan indikasi kerusakan data production.
- Belum terbukti: full suite stabil, acceptance browser/API lengkap sesudah perubahan ini, staging/production, provider/delivery eksternal, dan pilot Asy-Syifaa.

# 2026-12-15 — Bukti targeted terakhir

- `ThemeApiTest` PASS **1/18**, `PanelSmokeTest` PASS **9/20**, dan `CentralChatWidgetTest` PASS **4/63** setelah middleware priority, cleanup tenancy/auth, dan cleanup fixture test diterapkan.
- Semua service Docker development healthy. PostgreSQL tidak lagi menyimpan database `tenanttheme-api-*` atau row `theme-api-*` setelah teardown; `/dev/shm` hanya 1% terpakai.
- Validasi sintaks PHP, `git diff --check`, dan `docker compose config --quiet` lulus. Build frontend 862 module dan smoke browser 33 route × 2 viewport tetap merujuk bukti lulus terakhir yang tidak terdampak perubahan PHP ini.
- Release belum boleh dianggap final: full PHPUnit belum memperoleh exit summary stabil, external provider/delivery, staging/production, pilot Asy-Syifaa, dan approval aset visual belum diverifikasi.

# 2026-12-15 — Koreksi bukti global API tenant

- Resolver tenant sekarang dipasang pada seluruh middleware group `api` dan hanya aktif untuk route dengan `auth:sanctum`. Ini menutup celah urutan autentikasi pada seluruh modul API tenant, tanpa memblokir katalog publik.
- Bukti terbaru: `ThemeApiTest` PASS **1/19**, `PanelSmokeTest` PASS **9/20**, `CentralChatWidgetTest` PASS **4/63**, serta `GET /api/wilayah/provinces` **HTTP 200**.
- Middleware priority menempatkan resolver sebelum `AuthenticatesRequests`; konteks tenancy dan auth guard dibersihkan pada akhir request. Database disposable dan `/dev/shm` bersih setelah test.
- Status release belum final karena full PHPUnit belum memiliki exit summary stabil dan environment eksternal/staging/production/provider/pilot belum diuji pada putaran ini.

# 2026-12-15 — Bukti regresi batch dan runner lokal

- Sumber kegagalan Unit sebelumnya adalah runtime PHP workspace tanpa `pdo_sqlite`, bukan kode platform. Runner sekarang memilih kandidat runtime yang memiliki extension tersebut dan memisahkan kredensial admin PostgreSQL dari role provisioner test.
- Batch yang lulus: Unit **161/463**; CMS/Media/Blog **77/396**; Live Chat/Embed **57/521**; autentikasi **36/166**; domain/isolasi **45/133**; platform/operasional **138/917**.
- Total batch lulus **514 test / 2.596 assertion**. Ini memperkuat kesiapan lokal, tetapi belum membuktikan seluruh Feature suite, provider nyata, staging, atau production.
- Tidak ada perubahan production pada putaran ini; deploy baru boleh dilakukan setelah gate berikutnya dan verifikasi health production.

# 2026-12-15 — Bukti live setelah push main

- Push `f4d2b221` ke `main` memicu rollout pull-based. Selama restart edge sempat memberi `404 page not found`, lalu kembali normal.
- Pemeriksaan stabil: landing, `/up`, `/platform/login`, dan endpoint wilayah publik semuanya **HTTP 200**; endpoint authenticated tenant pada central host **HTTP 404 JSON** seperti kontrak baru.
- Ini membuktikan jalur HTTP production sudah mengikuti perilaku middleware baru, tetapi bukan bukti langsung container commit karena akses SSH VPS dari laptop tidak tersedia.
- Batch AI tenant dihentikan atas permintaan pemilik untuk memprioritaskan deploy; hasilnya tetap open dan harus dijalankan ulang saat goal dilanjutkan.
