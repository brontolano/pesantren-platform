# Konteks lintas tim Pesantren.online

Status: aktif untuk development lokal · diperbarui 14 Desember 2026

Catatan hardening terbaru: guard host pusat untuk path /platform berjalan di awal grup web sebelum inisialisasi tenancy dan tetap dipasang pada middleware Filament sebagai lapisan kedua. Statistik respons Live Chat membaca conversation secara batch 250 record dan hanya memilih kolom pesan yang diperlukan. Request Pendampingan tanpa tanggal tetap muncul sebagai kendala aktif tetapi tidak dihitung sebagai kunjungan terdekat. Daftar publik Blog Pusat kini memuat sampul terbit, sementara editor/model pusat tidak lagi mendaftarkan blok video tenant. Pendampingan memiliki kontrak actor lintas database: jadwal berada pada koneksi pusat, sedangkan actor tenant disimpan sebagai ID lokal dan snapshot identitas; FK user pusat hanya dipakai untuk petugas pusat. Drawer mobile Theme 1 sekarang fail-closed saat tertutup dan memiliki focus trap, focus return, Escape, overlay, serta body scroll lock. Snapshot Server kosong ditampilkan sebagai `Belum ada data`, bukan sehat; link detail widget legacy langsung memakai route Theme 1. Dashboard Inertia hanya menerima superadmin pusat dan navigasi pusat memfilter Chat/Knowledge/Blog/Broadcast berdasarkan capability server-side. Wizard Instalasi Tenant Theme 1 kini memuat CSS entry halaman secara eksplisit dan menegakkan guard/validasi/audit server-side; submit nyata tetap ditahan sebelum keputusan pilot. Manajemen Akses Pusat Theme 1 kini memakai surface `/platform/users` dan `/platform/roles` dari blank dengan guard user pusat/capability server-side; route user-facing `UserResource`/`RoleResource` tidak lagi didaftarkan, sementara class lama tetap menjadi bridge kompatibilitas. Uploader Blog/Pustaka Media Theme 1 kini menampilkan progress/retry, riwayat kegagalan punya route custom, dan Blog memiliki aksi batalkan jadwal/tarik publikasi; `CentralMediaUploadAttemptResource` serta `KelolaKuotaPenyimpanan` tidak lagi diregistrasikan user-facing. **Registrasi resource/page/widget operasional pusat dari `AdminPanelProvider` dan halaman AI legacy dari `AIServiceProvider` kini dicabut; route web Theme 1 tetap menjadi surface resmi. `SuaraPasar` hanya dipertahankan sebagai class bridge telemetry, dan panel tenant tetap menggunakan Filament.**

Dokumen ini adalah ringkasan kerja bersama untuk tim produk, desain, frontend, backend, AI, QA, dan operasi. Sumber normatif tetap berada di PRD dan keputusan owner; dokumen ini menjelaskan cara membaca konteks tersebut saat mengubah codebase.

## Produk yang sedang dibangun

Pesantren.online adalah brand awal dari ekosistem SaaS terintegrasi untuk lembaga pendidikan, keagamaan, dan sosial. Sistem harus dapat diperluas ke sekolah, madrasah, yayasan, masjid, majelis, komunitas, KBIHU, dan lembaga sosial setelah kebutuhan divalidasi.

Prinsip produk:

- Pengguna non-teknis harus dapat memahami pekerjaan berikutnya tanpa membaca istilah infrastruktur.
- `/platform` adalah ruang kendali operasional pusat: fokus pada kondisi, dampak, dan tindakan, bukan hanya kumpulan menu.
- Pesantren, lembaga, dan mitra adalah istilah tampilan yang ramah; `tenant` tetap dipakai di kode dan dokumentasi teknis bila diperlukan.
- AI membantu dalam batas permission dan knowledge resmi; AI tidak menggantikan persetujuan, audit, atau keputusan manusia.
- Brand memakai nuansa hijau, krem, emas, hangat, humanis, ilustratif, dan maskot Khadim. Benchmark seperti Mekari hanya untuk belajar modularitas dan integrasi, bukan menyalin identitas atau UI.

## Sumber kebenaran

1. [PRD Redesign Pesantren.online](../product/PRD-REDESIGN-PESANTREN-ONLINE.md) — strategi produk, arsitektur brand, website pusat, ruang kerja pusat, dan website tenant.
2. [PRD Dashboard Platform](../product/PRD-DASHBOARD-PLATFORM.md) — kontrak `/platform`, modul operasional, Live Chat AI, CMS Blog Pusat, notifikasi, dan acceptance.
3. [Keputusan owner](OWNER-DECISIONS.md) — keputusan normatif yang sudah disetujui; jangan mengarang keputusan untuk bagian yang belum diputuskan.
4. [Rencana modul dashboard](PRD-DASHBOARD-MODULE-PLAN.md) — pemecahan implementasi dan requirement ID.
5. [Riset panel admin SaaS](RESEARCH-PANEL-ADMIN-SAAS.md) — pola benchmark, usulan information architecture, kontrak shell, dan rekomendasi arsitektur UI.
6. [Blueprint arsitektur](../architecture/BLUEPRINT-ARSITEKTUR.md) dan [LOCAL-TESTING](../operations/LOCAL-TESTING.md) — batas teknis dan cara verifikasi lokal.
7. [Tema 01 — Ruang Kendali](THEME-01-RUANG-KENDALI.md) — baseline visual panel pusat dan kontrak yang harus dipatuhi tema berikutnya.

## Kontrak teknis yang tidak boleh dilanggar

- Satu codebase Laravel, shell Theme 1 Inertia/Vue untuk operasional pusat, Filament terbatas pada auth/profile/password reset dan panel tenant, modul di `Modules/`, tenancy, serta permission server-side. Jangan membuat aplikasi, auth, atau database kedua tanpa keputusan arsitektur.
- `pesantren-platform` adalah project production tunggal. Jangan membuat, memilih, deploy, atau menghidupkan `pesantren-v2-live`/`pesantren-v2-stage`.
- Asy-Syifaa dan tenant lama yang masih aktif di VPS berada di luar eksperimen. Acceptance lokal memakai data sintetis, tenant disposable, atau staging terisolasi.
- Semua query, file, cache, antrean, notifikasi, AI knowledge, percakapan, tiket, laporan, dan ekspor harus menjaga batas tenant. Menyembunyikan tombol bukan otorisasi.
- Dashboard ringkasan lintas-tenant `/platform` adalah surface `super_admin` platform saja. Operator pusat lain tetap masuk ke panel hanya melalui capability yang diberikan, misalnya Customer Service ke inbox Chat, bukan ke snapshot semua mitra.
- Model pusat yang dipakai dashboard operasional harus membaca koneksi pusat secara eksplisit. Context `/platform` tidak boleh mewarisi koneksi tenant dari request sebelumnya.
- Broadcast wajib membawa konfirmasi penerima/isi pesan yang ditegakkan di service, bukan hanya checkbox UI. Pendampingan tenant hanya menerima jenis kunjungan dan uraian; tanggal resmi diatur pusat dan request tanpa tanggal tidak boleh muncul sebagai jadwal. Karena tabel jadwal berada di koneksi pusat, `created_by_user_id`/`cancelled_by_user_id` hanya boleh berisi user pusat; actor tenant wajib memakai field actor tenant dan snapshot, tanpa FK lintas database.
- Error, data belum tersedia, data kosong, memuat, dan berhasil harus dibedakan. Jangan mengubah exception menjadi angka nol atau label sehat.
- Jangan menyalin secret dari `.env`, log, database, atau browser ke source, fixture, dokumentasi, atau output.

## Pembagian konteks per tim

| Tim | Fokus | Rujukan utama |
|---|---|---|
| Produk | Journey calon mitra → demo → pemeriksaan → aktivasi; urutan prioritas dashboard; keputusan terbuka | PRD Redesign §0, PRD Dashboard §1–2, `OWNER-DECISIONS.md` |
| Desain/UX | Bahasa sederhana, fokus tindakan, responsive mobile, status kosong/error, keyboard, brand Pesantren.online | PRD Dashboard §2–3, `resources/css/filament/pesantren/theme.css` |
| Frontend/Theme 1 | Shell dashboard, toggle/drawer, filter URL, CMS editor, Live Chat, state loading/empty/failure | `PlatformAppLayout.vue`, `resources/js/Pages/Platform`, `app/Http/Controllers/Platform`, resource/page legacy hanya bila menjadi bridge |
| Backend/tenancy | Snapshot operasional, model koneksi pusat, policy, query scoping, ekspor, audit, isolasi | `PlatformOperationsSnapshot.php`, model `Platform*`, `Tenant.php`, ISO-01 |
| AI | AI pusat vs AI mandiri, provider health, knowledge approval, handoff petugas, token telemetry | `AiRuntimeResolver`, `PlatformTenantTelemetryCollector`, CHAT-01 |
| QA | Acceptance per alur, host pusat vs host tenant, 390px/desktop, drawer keyboard, data failure, no console error | `tests/Feature/*`, `tools/browser_platform_dashboard_smoke.py` |
| Operasi/Release | Docker health, scheduler/worker, storage/scanner, Traefik/FrankenPHP, staging/pilot/production gates | `LOCAL-TESTING.md`, production compose, AGENTS.md |

## Status implementasi dashboard per 14 Desember 2026

Sudah tersedia dan diverifikasi lokal:

- Theme 1 shell global memiliki sidebar collapse/expand desktop dengan preferensi browser, label/ARIA konsisten, dan drawer mobile. Aktivasi Modul Tenant, Pengaturan Kuota Pustaka Media Pusat, Wizard Instalasi Tenant, serta Manajemen Akses Pusat sudah memakai controller + Inertia/Vue dari blank; page Filament lama pada surface yang sudah dimigrasikan tidak lagi didaftarkan sebagai route user-facing. Wizard instalasi memiliki empat tahap identitas/domain/profil/konfirmasi dan memakai `TenantProvisioner` + `TenantHealthCheck` yang sama dengan jalur provisioning resmi. Manajemen akses menyediakan `/platform/users` dan `/platform/roles` untuk akun pusat, role, dan permission Blog Pusat.
- Pengaturan Kuota Media Pusat menampilkan pemakaian/sisa kapasitas, status pengukuran gagal, batas file, retensi orphan, dan SOP upgrade tier. Perubahan kuota hanya dapat dilakukan superadmin pusat dan tidak menjalankan upgrade server otomatis. Regresi terbaru `PlatformMediaSettingsUiTest` lulus **3 test / 23 assertion**; build Vite **849 module**; browser desktop/mobile tanpa console error.
- Fokus harian di atas dashboard: gangguan mendesak, kasus menunggu, pendaftaran baru, dan kunjungan hari ini.
- Delapan pintasan sesuai PRD, ringkasan pendaftaran/pendampingan, agenda, kondisi teknis, AI, tiket, Live Chat, dan tindakan cepat.
- Tabel kondisi mitra dengan status ramah pengguna, domain utama, kendala aktif, urutan dampak → nama, kunjungan terdekat, dan tampilan kartu pada ponsel.
- Kendala aktif dikelompokkan langsung sebagai Domain & Website, Tiket Sistem, dan Pendampingan; tabel juga menampilkan Pemeriksaan terakhir dengan label WIB atau Belum ada data.
- `/platform` dipagari `EnsureCentralPlatformHost`: host tenant menerima 404 sebelum panel pusat dapat digunakan, termasuk halaman login panel.
- Drawer detail baca-saja dengan `aria-labelledby`, focus return, dan focus trap keyboard.
- Peringatan gangguan menyertakan cakupan layanan terdampak dan waktu bukti pemeriksaan bila insiden terkait tersedia.
- Status data terukur membedakan data siap, kosong, belum tersedia, dan gagal. Koneksi model insiden, jadwal, pendaftaran, dan tiket pusat dipaksa ke central connection.
- Telemetry token tenant membawa rincian AI pusat dan AI mandiri berdasarkan sumber AI aktif per mitra; angka belum tersedia tetap tidak dibuat-buat.
- Live telemetry antrean memeriksa queue `default`, `broadcast`, dan `ai` secara terpisah agar satu queue sehat tidak menutupi penumpukan queue lain.
- Statistik respons Live Chat membaca conversation secara batch 250 record dan hanya memilih kolom pesan yang dibutuhkan; ekspor bulanan tidak lagi meng-hydrate seluruh histori pesan sekaligus.
- Live Chat pusat sudah memiliki knowledge resmi approved, citation, consent, handoff/timeout, antrean petugas, isolasi knowledge tenant, dan widget maskot state-driven; regresi `CentralChatTest` + `CentralChatWidgetTest` terbaru lulus **36 test / 378 assertion**.
- Detail Mitra menampilkan modul aktif beserta tanggal aktivasi.
- Tenant Admin Mitra memiliki halaman `TenantVisits` untuk mengajukan kunjungan onsite, melihat kalender/riwayat/laporan baca-saja, dan membatalkan hanya saat status `Menunggu Dihubungi`; query selalu dibatasi `tenant_id` aktif.
- Kontrak Pendampingan tenant sudah diuji end-to-end: `created_by_tenant_user_id` dan `created_by_tenant_user_snapshot` menyimpan pengaju tenant, `cancelled_by_tenant_user_id` dan snapshot menyimpan pembatal tenant, sedangkan actor pusat tetap memakai FK user pusat. Kalender tenant tersedia dalam mode Minggu/Bulan dan hanya membaca jadwal resmi pusat. Regresi terbaru `PlatformVisitTest` + `TenantVisitsTest` lulus **7 test / 60 assertion**.
- Resource Pendampingan pusat menyediakan modal `Detail & riwayat` baca-saja yang menampilkan kebutuhan, lokasi, kontak Superadmin, petugas, laporan, actor pusat/tenant, alasan, waktu, dan detail perubahan.
- Migration actor Pendampingan bersifat fail-closed saat rollback: schema lama hanya dipulihkan jika tidak ada row yang dibuat actor tenant, sehingga rollback tidak menghapus jejak actor atau FK secara diam-diam.
- Aktivasi lead memisahkan transaksi validasi pusat dari provisioning database tenant. Ini wajib karena PostgreSQL melarang `CREATE DATABASE` di dalam transaction block; lock aplikasi menjaga klik aktivasi ganda tetap idempoten.
- Blog Pusat hanya merender blok embed pusat yang mengizinkan YouTube dan Google Maps. Blok Vimeo/HTML/iframe bebas tetap menjadi tautan aman atau ditolak; dukungan provider CMS tenant tidak otomatis berlaku untuk Blog Pusat.
- Build Vite lulus dengan 802 module transformed. Browser smoke `/platform` lulus pada viewport desktop dan 390px dengan `console_errors=[]` dan `page_errors=[]`.
- Strict media runtime lokal lulus dengan override proses `CENTRAL_MEDIA_SCANNER=clamav` dan `CENTRAL_MEDIA_METADATA_DRIVER=ffprobe`; mode default development tetap `disabled` agar worker tidak memaksa scanner saat acceptance biasa. Database signature ClamAV tersedia pada volume bersama dan tidak mengubah `.env`.
- Observasi browser read-only terbaru pada sesi Superadmin lokal merender halaman `Ruang Kendali` dan seluruh permukaan utama dashboard: fokus harian, 8 pintasan, ringkasan pendaftaran/pendampingan, agenda, telemetri, kondisi teknis, AI, antrean Chat, serta tindakan cepat. Ini bukti render lokal, bukan acceptance staging/production.
- Regresi console dashboard penuh terbaru, termasuk boundary host pusat, kontrak tabel, agenda, antrean Chat, shortcut, heartbeat, assignment support, dan isolasi lampiran, lulus **24 test / 159 assertion**.
- Regresi gabungan perubahan operasional terbaru lulus **45 test / 262 assertion**: Broadcast dengan confirmation server-side, renderer embed YouTube/Google Maps, request Pendampingan tanpa tanggal, dashboard/RBAC, host boundary, dan Blog RBAC. Scheduler cadence termasuk `platform:domain-health-check` lulus.
- Integration activation lulus **10 test** pada suite pendaftaran, termasuk provisioning database tenant disposable dan verifikasi akun `super_admin`; database test dibersihkan setelah uji.

Pemeriksaan lokal yang belum dapat diklaim sebagai release:

- `docker compose -f docker-compose.production.yml config --quiet` memerlukan environment deployment lokal yang lengkap; pada mesin ini berhenti karena variabel wajib belum tersedia. Ini bukan deploy dan tidak mengubah VPS.
- `view:cache` penuh dihentikan setelah memindai seluruh aplikasi terlalu lama. View dashboard sudah dikompilasi oleh Livewire feature test dan smoke browser.
- Pilot Asy-Syifaa, tenant lama, staging, provider/worker eksternal, delivery WhatsApp/SMTP, dan production masih menunggu gate serta persetujuan terpisah.
- Belum terverifikasi: provider/kanal eksternal di staging/production, pilot Asy-Syifaa, domain HTTPS nyata, performa skala tenant besar, dan persetujuan release/aset visual. Tidak ada perubahan ke VPS atau tenant lama.

## Batas backlog AI yang sengaja ditahan

Beberapa `TODO` pada modul AI adalah batas desain yang sudah diketahui, bukan tanda bahwa fitur boleh diaktifkan diam-diam:

- Peta de-redaksi PII masih hidup hanya selama satu request. Jika jawaban kelak dipindahkan ke job async, peta wajib dipersistenkan secara terenkripsi dengan TTL pendek; jangan menaruh nilai mentah ke queue, log, atau database.
- Retrieval `RetrieverSource::SHARED` untuk korpus kitab pusat masih mengembalikan hasil kosong sampai lisensi, governance, dan skema korpus shared disetujui. Jangan menggantinya dengan query tenant atau menyalin korpus tanpa keputusan.
- Balasan eskalasi melalui WhatsApp masih berupa ledger `pending` karena inbound/outbound conversation routing resmi belum tersedia. Jangan membuat jalur WhatsApp baru di luar adapter dan approval kanal yang ditetapkan.

Ketiga item ini tidak mengurangi status readiness dashboard lokal; semuanya harus masuk rencana tersendiri dengan requirement ID, keputusan owner, dan acceptance pada environment yang dituju.

## Cara melanjutkan pekerjaan

Sebelum mengubah kode, baca PRD terkait, cek `git status`, petakan requirement ke halaman/model/permission/test, lalu jalankan pemeriksaan terkecil yang membuktikan alur. Setelah perubahan, catat berkas, requirement ID, test yang benar-benar dijalankan, hal yang belum terverifikasi, dan keputusan yang masih diperlukan. Jangan commit, push, mengubah GitHub, atau deploy sebagai langkah sampingan.
