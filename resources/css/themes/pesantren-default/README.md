# Tema default Pesantren Online

Tema ini melayani dua permukaan: panel pusat `/platform` (Vue/Inertia) dan panel admin tenant, termasuk tenant demo (Filament). Arah layout mengambil pola umum dari template lokal `template-tema-1`: sidebar terang, header pencarian, area judul terpisah, navigasi bagian, dan kartu kerja yang ringan. Warna, teks, konten, ikon, serta alur tetap milik Pesantren Online. Tidak ada skrip AI, pembayaran, aset logo, atau logika aplikasi template yang disalin.

## Entry CSS

- `tokens.css`: palet dan ukuran bersama; mode gelap tenant memakai token sendiri.
- `platform-foundation.css`: entry awal panel pusat yang membundel fondasi layout/interaksi lama.
- `platform.css`: entry visual yang dimuat setelah CSS halaman pada rute `/platform`, agar seluruh halaman pusat memakai gaya default yang sama.
- `tenant.css`: entry Vite tema bawaan Filament; mengimpor fondasi `resources/css/filament/pesantren/theme.css`, token bersama, lalu `tenant-layout.css`.
- `tenant-layout.css`: shell, navigasi, komponen Filament, dan widget dashboard tenant. Tema eksternal tetap memakai build CSS masing-masing.

Perubahan tampilan tidak mengubah route, izin, tenancy, publikasi konten, atau sumber metrik. Identitas tema dipilih dari `PanelTheme::DEFAULT_CSS_ENTRY`, sedangkan panel pusat memakai atribut `data-platform-theme="pesantren-default"`.

## Cakupan produk

`TEN-05` dan `SUP-03`: ringkasan pusat tetap memakai data operasional yang sudah ada. `CMS-02`: halaman konten tetap mengikuti draf, pratinjau, dan publikasi yang sudah berjalan. Paket ini hanya mengganti presentasi.
