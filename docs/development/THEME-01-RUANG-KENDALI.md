# Tema 01 — Ruang Kendali Pesantren.online

Status: implementasi ulang lokal · 14 Desember 2026
Lingkup: panel pusat `/platform`; kontrak komponen dapat dipakai kembali pada panel tenant

## Arah desain

Tema ini adalah ruang kerja operasional untuk tim pusat Pesantren.online. Tugas utamanya membantu petugas memahami kondisi, dampak, antrean, dan tindakan berikutnya dengan cepat.

Tema tidak berusaha terlihat seperti template SaaS generik atau dashboard lama yang seluruh elemennya berupa card. Identitasnya berasal dari kombinasi:

- workspace terang dengan sidebar putih dan kanvas ivory-mint;
- Emerald sebagai tindakan dan status sehat;
- Knowledge Gold sebagai penanda perhatian dan fokus;
- Plus Jakarta Sans sebagai tipografi kerja;
- ikon outline yang konsisten;
- tabel, antrean, dan command links sebagai permukaan kerja utama;
- ruang kosong yang cukup dan hierarki yang tegas.

## Guardrail anti-AI-slop

- Jangan menjadikan semua blok sebagai card yang sama.
- Jangan menggunakan gradient atau glassmorphism sebagai dekorasi tanpa fungsi.
- Jangan memakai uppercase untuk semua label.
- Jangan menambahkan ikon pada setiap teks hanya agar tampak ramai.
- Jangan memakai animasi untuk status yang tidak berubah.
- Jangan menampilkan maskot sebagai hiasan permanen di atas data kerja.
- Jangan mengganti status teks dengan warna saja.
- Jangan menyalin layout, copy, atau identitas produk SaaS lain.

## Kontrak tema

Tema adalah lapisan visual. Ia tidak boleh mengubah:

- authentication dan session;
- permission atau role;
- tenant context dan isolasi data;
- route dan URL kontrak;
- koneksi database pusat/tenant;
- audit, file, queue, notification, knowledge, dan conversation scope.

Tenant boleh memiliki logo dan pilihan tema yang tersedia, tetapi tidak boleh memasukkan CSS/HTML bebas yang dapat merusak isolasi, aksesibilitas, atau keamanan panel.

## Token visual

Implementasi memakai tiga lapisan token:

1. **Primitive:** warna, radius, shadow, dan ukuran mentah.
2. **Semantic:** canvas, surface, text, muted, action, attention, border, focus.
3. **Component:** sidebar, page header, table, input, button, badge, modal, dan dashboard focus.

Token utama Tema 01:

| Peran | Nilai terang | Fungsi |
| --- | --- | --- |
| Canvas | `#F4F7F4` | Latar ruang kerja |
| Surface | `#FFFFFF` | Permukaan form dan data |
| Surface muted | `#F8FAF8` | Header tabel dan kontrol sekunder |
| Ink | `#112C27` | Teks utama |
| Text | `#21463D` | Teks isi |
| Muted | `#71847C` | Metadata dan helper text |
| Sidebar | `#FFFFFF` | Navigasi pusat |
| Sidebar active | `#DFF3E8` | Rail dan latar item aktif |
| Brand | `#087A58` | Aksi utama dan status sehat |
| Gold | `#B47A16` | Fokus dan perhatian |

## Komponen dan perilaku

### Shell

- Root panel pusat memakai shell mandiri dari
  `resources/js/Pages/Platform/Dashboard.vue` dan
  `resources/css/platform.css`; tidak lagi menimpa markup Filament dengan
  render hook atau entry `theme-platform.css`.
- Filament tetap menjadi jembatan kompatibilitas untuk auth/profile/password
  reset pusat yang belum dimigrasikan dan panel tenant. Resource/page/widget
  operasional pusat lama bukan bagian dari shell Tema 01.
- Sidebar desktop dapat diciutkan menjadi rail.
- Kontrol ciut/buka sidebar berada di topbar custom, tetap dapat digunakan dengan
  keyboard, dan sidebar mobile memakai drawer/overlay custom Theme 1 dengan
  focus trap, Escape, overlay, serta focus return.
- Top bar menjadi tempat konteks, notifikasi, user menu, dan tindakan global bila tersedia; treatment-nya tipis tanpa hero gelap.
- Page header memiliki breadcrumb, judul sentence case, deskripsi singkat, dan primary action.
- Pada mobile, sidebar menjadi overlay dan detail drawer menjadi full-screen.

### Batas visual website, login, dan panel

- Website publik memakai entry Vite `resources/css/public-home.css` (serta
  `resources/css/app.css` pada halaman yang membutuhkannya). Website tidak
  memuat `platform.css`.
- Root panel pusat memuat `resources/css/platform.css` secara kondisional dari
  `resources/views/app.blade.php`. Login pusat memuat
  `resources/css/filament/pesantren/auth-login.css` secara langsung; entry
  `theme-platform.css` sudah dihapus.
- Panel tenant tetap memakai `resources/css/filament/pesantren/theme.css`.
  Entry tenant tidak lagi memuat style login pusat; tema tenant, logo tenant,
  dan layout website lembaga tidak ikut berubah saat Tema 01 panel pusat
  dikembangkan.
- Perubahan pada panel pusat tidak boleh dilakukan melalui selector publik
  generik. Style root Tema 01 memakai prefix `.platform-*`; style login memakai
  `.platform-login-*` atau berada di dalam `.platform-login-page`.

### Dashboard

Urutan informasi:

1. Fokus hari ini.
2. Antrean aktif.
3. Kondisi mitra.
4. Agenda.
5. Kesehatan layanan.
6. AI, komunikasi, dan analitik.
7. Pintasan.

Pintasan tetap mempertahankan delapan tujuan PRD, tetapi ditampilkan sebagai command links yang lebih fungsional daripada delapan kartu ikon yang seragam.

### Tabel

- Header tabel menggunakan sentence case.
- Search, filter, sort, pagination, dan batch action berada dekat dengan data.
- Detail panjang dibuka melalui drawer atau halaman detail.
- Pada mobile, tabel berubah menjadi list yang menjaga informasi primer dan aksi penting.

### Form dan modal

- Field dikelompokkan berdasarkan pekerjaan.
- Helper text dan error berada dekat field.
- Primary action memiliki kata kerja yang jelas.
- Modal memakai elevation untuk menunjukkan lapisan kerja, bukan sebagai gaya semua permukaan.

## Arah tema masa depan

Tema berikutnya dapat memiliki warna, tipografi, kepadatan, dan treatment surface berbeda, tetapi harus menggunakan kontrak komponen yang sama. Contoh arah yang dapat dieksplorasi nanti:

- tema minimal berkontras tinggi untuk operator;
- tema editorial hangat untuk pengelola konten;
- tema gelap tenang untuk pekerjaan malam.

Nama dan implementasi tema masa depan belum menjadi keputusan produk. Tema 01 menjadi baseline visual yang harus diuji terlebih dahulu pada desktop, layar 390px, keyboard, dark mode, dan alur kerja nyata.

## Bukti implementasi lokal

- Root Tema 01 terscope pada `.platform-*` di
  `resources/css/platform.css`, dan hanya dimuat pada `/platform`.
- Login pusat memakai entry mandiri `auth-login.css` melalui view
  `PlatformLogin`; website publik tidak mereferensikan entry panel.
- `AdminPanelProvider` tidak lagi memasang `theme-platform.css` atau render hook
  shell lama. Resource pusat yang belum dimigrasikan tetap dapat dibuka dengan
  layout Filament default sebagai jembatan.
- `resources/css/filament/pesantren/theme.css` tetap menjadi entry panel tenant agar pilihan tema tenant dan logo lembaga tidak ikut berubah.
- `bawaan` tetap dipertahankan sebagai key kompatibilitas, tetapi labelnya menjadi **Tema 01 — Ruang Kendali Pesantren.online** pada `app/Support/PanelTheme.php`.
- Panel pusat menggunakan logo utama melalui `resources/views/filament/brand.blade.php`; tenant tetap dapat menyediakan logo lembaga melalui konteks tenant.
- Tidak ada perubahan pada route, permission, database, atau tenant lama.
