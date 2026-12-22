# Pesantren Online Admin Design System v1

Status: draft prototype direction

## Arah visual

**Calm Operations** — panel kerja yang tenang, jelas, dan nyaman digunakan berjam-jam oleh pengelola pesantren.

- Kanvas netral terang, bukan halaman penuh warna.
- Sidebar dark slate untuk orientasi, violet sebagai aksi utama.
- Emerald/teal hanya untuk status sehat dan identitas brand.
- Amber dan merah hanya untuk perhatian serta kegagalan.
- Kartu dan tabel memakai border tipis, radius kecil, dan shadow rendah.
- Tidak memakai hero dekoratif besar pada halaman operasional.

## Token inti

| Token | Nilai | Penggunaan |
|---|---|---|
| `--po-admin-primary` | `#4f39f6` | aksi utama, active navigation |
| `--po-admin-primary-soft` | `#eef2ff` | selected state, icon background |
| `--po-admin-ink` | `#161c2d` | heading dan teks penting |
| `--po-admin-muted` | `#8492a6` | teks sekunder |
| `--po-admin-canvas` | `#f8f9fc` | background halaman |
| `--po-admin-sidebar` | `#1e293b` | sidebar |
| `--po-admin-success` | `#059669` | sehat/sukses |
| `--po-admin-warning` | `#d97706` | perlu perhatian |
| `--po-admin-danger` | `#dc2626` | gagal/berisiko |
| `--po-admin-line` | `#e9ecef` | border dan divider |

## Typography

- Font utama: Nunito.
- Heading: 600–700, letter spacing negatif ringan.
- Body: 14–16px dengan line-height 1.5.
- Label tabel: 11–12px, uppercase hanya untuk header kolom.
- Jangan menggunakan font weight 800 untuk seluruh teks navigasi.

## Layout

- Sidebar desktop: 250px, dark slate, sticky.
- Topbar: 70px, putih, border bawah tipis.
- Content: max-width 1440px, padding 28px desktop.
- Dashboard metrics: 4 kolom desktop, 2 tablet, 1–2 mobile.
- Detail/form: grid dua kolom dengan panel bantuan di sisi kanan.
- Tabel: panel putih, header abu muda, row divider, overflow horizontal mobile.

## Komponen wajib

`AdminShell`, `AdminSidebar`, `AdminTopbar`, `AdminPageHeading`, `AdminCard`, `AdminTable`, `AdminToolbar`, `AdminFormField`, `AdminStatus`, `AdminAlert`, `AdminEmptyState`, dan `AdminPagination`.

## Aturan UX

- Setiap halaman memiliki satu heading utama dan satu primary action.
- Status harus memiliki label teks, bukan warna saja.
- Loading, error, empty, dan unauthorized state wajib tersedia.
- Tombol destructive harus memakai konfirmasi.
- Permission tetap diputuskan server-side.
- Tenant boundary tidak boleh bergantung pada visibility tombol.

## Prototype scope

Prototype pertama mencakup Dashboard, Mitra, Pendaftaran, Customer Service, dan satu halaman Form Editor. Setelah arah visual disetujui, token dan komponen menjadi sumber tunggal untuk semua halaman platform.
