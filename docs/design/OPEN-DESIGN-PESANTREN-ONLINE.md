# OpenDesign Template — Pesantren Online Admin

Status: prototype-ready · v0.1  
OpenDesign direction: `human-approachable` dengan aksen brand Pesantren Online.

## Tujuan produk

Ruang kerja admin harus membantu operator pesantren mengetahui apa yang perlu dilakukan dalam satu pandangan, menyelesaikan pekerjaan tanpa berpindah konteks, dan memahami status sistem tanpa membaca istilah teknis.

Requirement yang menjadi dasar: `SUP-01` (ruang kerja superadmin), `TEN-01` (registry tenant), `CMS-02` (modul dan konten tenant). Route Laravel yang sudah ada tetap menjadi kontrak; template hanya mengganti presentasi dan komposisi frontend.

## Arah visual

- **Nada:** tenang, tepercaya, membumi, dan membantu; bukan dashboard teknis yang dingin.
- **Tipografi:** `Söhne`/`Avenir Next` untuk display jika tersedia, fallback system sans; body system sans untuk keterbacaan Bahasa Indonesia.
- **Warna inti:** ink `#14213D`, surface `#FFFFFF`, canvas `#F7F8FA`, brand teal `#087F73`, action violet `#4F39F6`, success `#16A56B`, warning `#D97706`, danger `#DC4B4B`.
- **Bentuk:** radius 14px untuk kartu, 10px untuk kontrol, border 1px netral; shadow hanya pada elemen aktif.
- **Grid:** sidebar 248px desktop, header 72px, content max 1440px, 24px gap desktop, 16px mobile.

## Prototype journey

1. **Beranda ruang kerja** — operator melihat sapaan, alert, empat metrik, peta mitra, dan kondisi layanan.
2. **Mitra** — filter status, cari pesantren, buka detail tenant, domain, modul, dan riwayat.
3. **Pendaftaran** — daftar permintaan baru, review data, simpan draft, lanjut aktivasi.
4. **Katalog modul** — modul dikelompokkan berdasarkan kebutuhan (website, komunikasi, operasional); tiap modul memiliki status dan prasyarat.
5. **Aktivasi tenant** — wizard progresif dengan ringkasan dampak dan konfirmasi step-up.
6. **Akses & keamanan** — pengguna, peran, sesi, dan support access dipisahkan dari operasi tenant.
7. **Kondisi layanan/notifikasi** — status terukur, timestamp, sumber probe, dan tindakan lanjut.

## Template halaman

Semua halaman memakai shell yang sama: sidebar konteks, topbar pencarian/perintah, breadcrumb, page heading dengan primary action, tab konteks bila perlu, lalu content grid.

| Keluarga | Route yang dipertahankan | Komposisi |
|---|---|---|
| Overview | `/platform` | hero heading, alert strip, metric row, attention table, service health |
| Tenant registry | `/platform/tenants`, `/platform/tenants/{tenant}` | filter toolbar, table, detail header, tabs, activity timeline |
| Onboarding | `/platform/instalasi-tenant` | stepper, form sections, live summary, draft/status actions |
| Modules | `/platform/katalog-modul`, `/platform/aktivasi-modul-tenant` | module cards, status badge, dependency panel, activation drawer |
| Access | `/platform/users`, `/platform/roles`, `/platform/pengaturan-menu` | data table, permission matrix, safe destructive states |
| Security | `/platform/security/sessions`, `/platform/support-access/{grant}` | session cards, revoke controls, audit timeline |
| Support | `/platform/customer-service`, `/platform/ticket-sistem`, `/platform/pendampingan` | queue tabs, SLA/status chips, conversation/detail split |

## Acceptance criteria prototype

- Semua keluarga halaman memiliki hierarchy heading, focus state, empty/error/loading state, dan mobile layout.
- Primary action selalu tunggal per halaman; tindakan berisiko memakai step-up/confirmation server yang sudah ada.
- Tidak ada perubahan URL, controller, permission, tenant query, atau payload form.
- Komponen yang sama (`PageShell`, `MetricCard`, `StatusBadge`, `DataTable`, `EmptyState`, `ActivityTimeline`) menjadi primitive template.
- Kontras teks normal minimal WCAG AA; status tidak disampaikan hanya lewat warna.

## Handoff OpenDesign

Gunakan manifest `opendesign/pesantren-admin.template.json` sebagai sumber token dan daftar halaman saat membuat artboard/prototype berikutnya. Prototype HTML awal tetap berada di `prototype-dashboard.html` untuk presentasi offline.
