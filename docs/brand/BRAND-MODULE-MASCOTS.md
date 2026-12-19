# Maskot modul pesantren.online

## Aset yang digunakan

Situs memakai file PNG yang sudah menjadi bagian dari brand aktif: `public/assets/brand/mascot-<key>.png`. Beranda memakai `mascot-khadim.png`, widget chat memakai `mascot-ai.png`, dan halaman katalog memakai mascot masing-masing modul.

`public/assets/brand/mascot-manifest.json` menyimpan key, label, dan path file yang dipakai halaman `/brand`. Manifest ini menunjuk ke aset live yang sama; tidak ada salinan PNG atau SVG di folder pengembangan terpisah.

## Aturan penggunaan

- Pertahankan nama key yang sama dengan katalog modul.
- Gunakan path PNG dari manifest pada halaman brand.
- Jangan menambahkan aset mascot baru tanpa persetujuan desain.
- Maskot menjelaskan identitas/fungsi visual; maskot tidak menentukan status modul, dependensi, izin, atau isolasi tenant.
