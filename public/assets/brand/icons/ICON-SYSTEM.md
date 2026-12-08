# Sistem Ikon Pesantren.Online

Dokumen ini menjadi acuan penggunaan ulang paket ikon tematik Pesantren.Online. Paket ini mengikuti gaya UGC yang dibuat dengan ImageGen sebagai referensi art direction, lalu diwujudkan ke SVG dan PNG yang konsisten untuk kebutuhan produk.

## Aset resmi

- Paket lengkap: `brand-assets/ikon-tematik-pesantren-online-300/Pesantren.Online-Paket-Ikon-Tematik-300.zip`
- Pratinjau per tema: `brand-assets/ikon-tematik-pesantren-online-300/`
- Referensi gaya UGC: `brand-assets/ikon-tematik-pesantren-online-300/ugc-style-reference.png`
- Sumber implementasi UI: `resources/icons/pesantren/`

Paket memuat 300 ikon dalam enam tema. Setiap ikon tersedia sebagai SVG 24 × 24 dan PNG transparan pada ukuran 24, 48, 96, dan 256 px. Katalog CSV di dalam ZIP memetakan nama, tema, subtema, asal ikon, dan semua jalur berkas.

## Prinsip visual

- Bentuk dua dimensi dengan siluet sederhana dan ruang negatif yang lega.
- Garis Deep Teal atau Emerald dengan ujung dan sambungan membulat.
- Emerald `#087A58` sebagai warna utama.
- Knowledge Gold `#D9A52E`, Soft Gold `#F3D98B`, dan Mist `#E8F3EF` sebagai bidang aksen terbatas.
- Tidak memakai detail kecil yang hilang pada 24 px.
- Makna ikon harus dapat dikenali tanpa bergantung pada warna.
- Hindari ornamen masjid literal pada ikon fasilitas pesantren.

## Reuse

Gunakan SVG ketika ikon perlu mewarisi `currentColor` dari komponen. Gunakan PNG ketika aset perlu dipakai langsung di konten atau kanal yang tidak mendukung SVG. Pertahankan nama berkas dan viewBox agar pemetaan katalog tetap stabil.

Ikon dekoratif di samping label memakai `aria-hidden="true"` atau `alt=""`. Ikon tindakan memakai label yang menjelaskan tujuan tindakan.

## Pemeliharaan

Jangan menimpa paket yang sudah diterbitkan. Versi baru menggunakan nama arsip dan folder baru. Setiap revisi harus menyertakan pratinjau per tema, katalog CSV, pemeriksaan XML SVG, transparansi PNG, dan uji keterbacaan 24 px.

## Referensi brand

Palet dan batasan ikon berasal dari `docs/brand/BRAND_GUIDELINES.md` §3 dan §5, `docs/brand/BRAND_PORTAL.md`, serta `resources/icons/pesantren/README.md`.
