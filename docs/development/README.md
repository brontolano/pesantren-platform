# Panduan Pengembangan dan Handoff Tim

Dokumen di folder ini membantu tim memahami konteks sebelum menyentuh codebase. Dokumen ini bukan pengganti PRD, melainkan peta kerja yang menghubungkan keputusan produk, arsitektur, implementasi, dan bukti verifikasi.

## Urutan baca

1. [TEAM-CONTEXT.md](TEAM-CONTEXT.md) — konteks ekosistem Pesantren.online, posisi brand, batas pusat-versus-tenant, kontrak keamanan, pembagian tim, dan status lokal terbaru.
2. [PRD-DASHBOARD-MODULE-PLAN.md](PRD-DASHBOARD-MODULE-PLAN.md) — breakdown modul `/platform`, requirement ID, alur pengguna, acceptance criteria, risiko data, dan gate yang masih terbuka.
3. [OWNER-DECISIONS.md](OWNER-DECISIONS.md) — keputusan pemilik produk yang sudah disepakati; jangan membuat keputusan baru yang bertentangan tanpa konfirmasi.
4. [../product/PRD-REDESIGN-PESANTREN-ONLINE.md](../product/PRD-REDESIGN-PESANTREN-ONLINE.md) — cakupan produk baru.
5. [../product/PRD-DASHBOARD-PLATFORM.md](../product/PRD-DASHBOARD-PLATFORM.md) — kebutuhan rinci dashboard pusat, Live Chat AI, CMS Blog, notifikasi, dan monitoring.
6. [../architecture/BLUEPRINT-ARSITEKTUR.md](../architecture/BLUEPRINT-ARSITEKTUR.md) — batas arsitektur dan pola sistem.
7. [../operations/LOCAL-TESTING.md](../operations/LOCAL-TESTING.md) — pemeriksaan lokal dan urutan verifikasi.
8. [Riset panel admin SaaS](RESEARCH-PANEL-ADMIN-SAAS.md) — benchmark navigasi, tabel, status, responsive shell, IA `/platform`, dan keputusan Filament/Vue/Next.js.
9. [Tema 01 — Ruang Kendali](THEME-01-RUANG-KENDALI.md) — token visual, guardrail anti-AI-slop, kontrak komponen, dan arah tema masa depan.
10. [Rencana implementasi DASH-01](DASH-01-IMPLEMENTATION-PLAN.md) — rencana dashboard pusat `/platform` (implementasi lokal parsial, menunggu keputusan metrik dan halaman Server/AI).
11. [Opsi panel admin](PANEL-UI-OPTIONS.md) — pilihan arsitektur UI panel yang disetujui pemilik produk.
12. [Panduan ikonografi platform](ICONOGRAPHY-GUIDELINES.md) — acuan ikon lembaga dan ikon navigasi.
13. [Catatan kerja development (`records/`)](records/README.md) — indeks `plan.md`, `progress.md`, `task_plan.md`, dan `findings.md`.
14. [Alur riset teknis dan pencarian kode](ALUR-RISET-TEKNIS.md) — penggunaan Context7, Exa, dan `gh-grep` dengan batas keamanan data proyek.

Untuk ringkasan implementasi website pusat, login, dan `/platform`, baca [WEBSITE-CENTRAL-ADMIN-HANDOFF.md](WEBSITE-CENTRAL-ADMIN-HANDOFF.md). Untuk alur vertikal SIS yang menjadi irisan development lokal berikutnya, baca [SIS-MVP-SANTRI.md](../product/SIS-MVP-SANTRI.md) setelah PRD aktif. Dokumen itu mencatat batas PPDB/Kesantrian/Akademik, riset, acceptance, dan keputusan pengabdian yang masih terbuka.

## Status handoff terakhir

Per 14 Desember 2026, checklist implementasi tercatat **77/81 (95,1%)**. Angka ini adalah progres checklist development, bukan klaim kesiapan production. Dashboard `/platform`, Live Chat AI, Blog/Media, Pendampingan, Pendaftaran, dan Pusat Notifikasi telah memiliki implementasi lokal serta regresi yang sesuai di `progress.md` dan `findings.md`.

Empat checkbox yang tersisa adalah gate environment dan persetujuan: pilot terisolasi, verifikasi domain/TLS staging, provider/worker/delivery pada environment acceptance, serta approval release dan aset visual maskot. Tenant Asy-Syifaa aktif di VPS tidak menjadi fixture atau target pengujian. Jangan menutup gate tersebut hanya berdasarkan test localhost.

## Aturan handoff singkat

- Kerjakan satu alur pengguna sampai utuh; petakan requirement ID ke route, page/resource, model, policy, job, dan test sebelum mengubah kode.
- Perlakukan pusat dan tenant sebagai konteks data yang berbeda. Permission di server, koneksi database, cache, queue, notifikasi, file, AI knowledge, dan ekspor harus mengikuti isolasi tenant.
- Jangan menganggap test lokal sebagai bukti staging atau production. Status terbaru dan batas bukti dicatat di [progress.md](records/progress.md), [findings.md](records/findings.md), dan [task_plan.md](records/task_plan.md).
- Jangan menyentuh tenant Asy-Syifaa yang aktif di VPS, project compose produksi, commit, push, atau deployment sebagai langkah sampingan.
- Jika requirement PRD masih terbuka, catat keputusan yang diperlukan pemilik produk; jangan mengisinya dengan asumsi teknis.

## Peta tim

| Area | Dokumen atau permukaan utama | Fokus verifikasi |
| --- | --- | --- |
| Produk dan UX | PRD redesign, PRD Dashboard, OWNER-DECISIONS | Alur pengguna, copy, status kosong/gagal, mobile, akses keyboard |
| Dashboard pusat | `app/Http/Controllers/Platform`, `resources/js/Layouts/PlatformAppLayout.vue`, `resources/js/Pages/Platform`, `PlatformOperationsSnapshot` | Host pusat, RBAC, snapshot terukur, toggle/drawer, agenda, tenant isolation; Filament lama hanya bridge |
| Tenant dan onboarding | `Modules/`, `app/Services`, resource tenant | Domain, provisioning, koneksi tenant, status akun, audit |
| Blog dan media | Resource Blog Pusat, `CentralMedia*`, renderer | Draft/publik, media privat, quota, scanning, embed allowlist, referensi |
| Live Chat dan AI | `CentralChat*`, `AiGateway`, knowledge/policy | Consent, token, handoff, provider, knowledge approved, retensi, limiter |
| Notifikasi dan worker | `PlatformMaintenance*`, `PlatformBroadcast*`, jobs/queues | Idempotensi, target tenant, kanal opt-in, scheduler, ledger delivery |
| Operasi dan release | `docs/operations`, Compose, smoke/regression test | Health, runtime dependency, staging, production, rollback, approval |

Status readiness yang ditulis di dokumen harus menyebutkan environment-nya: `local`, `staging`, atau `production`.
