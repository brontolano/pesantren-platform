# Petunjuk Codex untuk Pesantren Platform

## Deployment topology (pesantren.online)

- `pesantren-platform` is the single production compose project. It owns `https://pesantren.online`, `/platform`, master modules, and the tenant registry.
- Never create, deploy to, or select `pesantren-v2-live` or `pesantren-v2-stage`. Those projects are retired and must remain absent.
- Public landing changes belong to the root application (`resources/views/landing.blade.php`, `resources/css/public-home.css`, `resources/css/chronicle.css`, `resources/js/public-home.js`, and `public/assets/chronicle`). The retired `apps/platform-v2` image and project must remain absent from production.
- Tenant applications are isolated per institution while remaining controlled by the platform master registry. Tenant URLs use `[tenant].pesantren.online`, optional custom domains, and the institution public domain.
- Before any release, verify Hostinger contains `pesantren-platform` and neither retired v2 project. Never delete or recreate `pesantren-platform` for a landing release.
- Production edge routing uses Traefik for public HTTPS and host routing. The app container uses FrankenPHP with Caddy internally for HTTP, PHP execution, and static files. Do not remove the FrankenPHP Caddy runtime; do not add public TLS or reverse-proxy routes back to its Caddyfile.
- A release is complete only after `docker compose -f docker-compose.production.yml config --quiet` passes and the production `pesantren-platform` health/HTTP check confirms the new landing page.

## Dokumen acuan

- PRD produk baru: `docs/product/PRD-REDESIGN-PESANTREN-ONLINE.md`. Dokumen ini berstatus draf 0.1 dan mencakup situs pusat, ruang kerja superadmin, aktivasi modul, serta situs publik tenant.
- `docs/product/PRD.md` adalah PRD lama untuk kebutuhan operasional pesantren. Jangan mencampur dua cakupan itu tanpa permintaan.
- Persyaratan PRD baru memiliki ID seperti `TEN-01`, `SUP-01`, dan `CMS-02`. Cantumkan ID terkait pada rencana kerja dan catatan implementasi.
- `docs/architecture/BLUEPRINT-ARSITEKTUR.md` menjelaskan batas arsitektur. Cocokkan keputusan di sana dengan kode dan `composer.json` sebelum mengubah sistem.
- `docs/operations/LOCAL-TESTING.md` berisi cara menjalankan aplikasi dan pemeriksaan lokal. Baca sebelum menyalakan proses atau memakai basis data uji.
- `docs/product/VIBE-CODING-PRD.md` berisi cara kerja Codex bersama pemilik produk.
- `docs/development/ALUR-RISET-TEKNIS.md` menjelaskan penggunaan Context7, Exa, dan `gh-grep` untuk referensi teknis dan pencarian kode.
- Saat skill `pesantren-agent-routing` dipakai untuk koordinasi, profil kanonis Orchestrator adalah `Agents Orchestrator` dengan slug `agents-orchestrator`. Profil yang dimuat harus mengikuti `AGENTS.md` ini dan panduan riset teknis; profil lokal berada di `.codex/agents/` dan tidak otomatis dibagikan melalui Git.

## Batas produk yang harus dijaga

- PRD masih perlu validasi dengan pesantren uji. Jangan anggap seluruh bagian P0/P1/P2 sudah disetujui untuk dibangun sekaligus.
- Kerjakan satu alur pengguna sampai utuh. Sebelum mengubah kode, petakan kebutuhan PRD ke halaman, model, izin, modul, dan pola yang sudah ada.
- Jangan mengarang keputusan untuk pertanyaan terbuka PRD. Catat pilihan yang dibutuhkan pemilik produk dan lanjutkan bagian lain yang tidak bergantung padanya.
- Fitur kontribusi platform harus tetap terpisah dari tagihan layanan. Jangan mengaktifkan alur pembayaran atau penggalangan sebelum penerima, tata kelola, klasifikasi, dan keputusan DON-04 disetujui.
- Definisikan monitoring dari kondisi layanan yang benar-benar terukur. Jangan menyimpulkan mutu atau keaktifan pesantren dari isi data santri.

## Aturan teknis

- Periksa `git status` sebelum mengubah berkas. Pertahankan perubahan yang sudah ada dan tetap di branch yang sedang dipakai kecuali pemilik produk meminta hal lain.
- Gunakan versi serta dependensi dari `composer.json`, `composer.lock`, `package.json`, dan `package-lock.json`. Blueprint dan README dapat tertinggal.
- Untuk API/library/CLI yang dipakai atau dibahas, ambil dokumentasi versi terkini melalui Context7: resolve library ID lalu query konsep yang spesifik dengan versi dari lockfile. Gunakan Exa untuk mencari dan membaca referensi eksternal, utamakan sumber resmi. Gunakan `gh-grep` hanya untuk pencarian kode di GitHub dengan owner/repository serta `--include` yang dibatasi; pakai `rg` untuk checkout lokal.
- Aplikasi ini satu codebase Laravel dengan panel Filament, modul di `Modules/`, tenancy, izin berbasis peran, serta Vue/Inertia. Ikuti pola di modul yang disentuh; jangan menambahkan aplikasi, autentikasi, atau basis data terpisah tanpa keputusan arsitektur.
- Isolasi tenant adalah batas keamanan. Periksa konteks tenant dan otorisasi di server untuk halaman, query, ekspor, lampiran, antrean, cache, dan notifikasi. Menyembunyikan tombol saja tidak cukup.
- Jangan membaca, menampilkan, atau menyalin rahasia dari `.env`, log autentikasi, atau basis data produksi. Jangan memasukkan kredensial atau data santri ke kode, fixture publik, keluaran terminal, atau Git.
- Jangan mengirim rahasia, kredensial, data santri, atau isi produksi sensitif ke permintaan Context7/Exa atau pencarian GitHub.
- Untuk perubahan UI, gunakan komponen dan gaya yang telah ada. Pastikan label, validasi, fokus keyboard, status kosong/gagal, dan tampilan ponsel masuk ke rancangan alur.
- Jangan menyalakan Docker, build penuh, atau rangkaian test yang berat tanpa permintaan verifikasi. Bila diminta memeriksa, pilih pemeriksaan terkecil yang memberi bukti dan jelaskan kebutuhan resource sebelum menjalankan proses berat.

## GitHub dan produksi

- Catatan ini mencerminkan pemeriksaan VPS tanggal 27 November 2026. Produksi mengikuti `origin/main` dari VPS melalui cron `/etc/cron.d/pesantren-platform-autodeploy`, sekitar setiap lima menit, memakai `/opt/deploy.sh`. Karena itu push ke `main` adalah pemicu rilis otomatis; jangan membuat workflow baru yang menargetkan container v2.
- Setelah perubahan routing, verifikasi Traefik tetap memakai project `pesantren-platform`, network proxy eksternal, dan route HTTPS untuk `pesantren.online`, tenant, Asy-Syifaa, n8n, dan WAHA. Jangan menghapus `Caddyfile` internal selama image masih memakai FrankenPHP.
- `.github/workflows/deploy.yml` di `main` hanya menyediakan pemicu manual. Jangan menganggap push GitHub Actions sebagai jalur deploy produksi.
- Perubahan pada branch lokal atau branch fitur tidak tampil di produksi sampai masuk ke `main`.
- Script produksi memakai `git reset --hard origin/main`, membangun ulang dan memulai ulang container aplikasi, lalu menjalankan migrasi. Perubahan server yang dilacak Git dapat tertimpa dan aplikasi dapat mengalami jeda singkat.
- Jangan melakukan commit, push, mengubah pengaturan GitHub, menjalankan perintah VPS, atau deploy hanya sebagai langkah sampingan. Lakukan jika permintaan yang sedang berlaku memang mencakup tindakan itu.

## Cara bekerja dan melaporkan

1. Ringkas tujuan pengguna dan requirement ID yang dipilih.
2. Periksa kode terkait dan pola yang sudah tersedia; gunakan Graphify sebagai peta tambahan bila graph ada, lalu buka sumber kodenya untuk memastikan.
3. Sebelum implementasi multi-berkas, tunjukkan satu rencana kecil berisi perubahan, kriteria penerimaan, risiko tenant/data, dan pemeriksaan yang diperlukan.
4. Implementasikan hanya irisan yang disetujui. Jangan mengubah requirement lain agar tampak lengkap.
5. Setelah pekerjaan, sebutkan berkas, perilaku yang berubah, pemeriksaan yang benar-benar dijalankan, hal yang belum terverifikasi, dan langkah berikutnya.

Bahas pekerjaan dengan pemilik produk dalam bahasa Indonesia yang jelas. Pertahankan nama file, kelas, perintah, dan istilah teknis dalam bentuk aslinya.

## Loop Engineering — automatic coding-task preflight

For every new task that will inspect, review, or change code in this repository, perform one brief Loop Engineering preflight before implementation:

1. Read `loop-constraints.md` and `STATE.md`; stop if `loop-pause-all` is present.
2. Follow `.codex/skills/loop-constraints/SKILL.md`, then `.codex/skills/loop-triage/SKILL.md`.
3. Run one L1, read-only triage using only the local evidence allowed by those files. Briefly report important findings—or say there are none—and then continue with the user's task.

Run this once at the start of a new coding task, not on every follow-up message. Do not run it for unrelated questions or design-only discussion. The preflight must not write `STATE.md`, the run log, or source files. A full user-requested triage may update only the state and run-log files as specified by the skills. Do not create or use a scheduled Automation; this is a task-start instruction, not a background watcher.
