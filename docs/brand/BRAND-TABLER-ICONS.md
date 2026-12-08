# Tabler Icons di pesantren.online

## Paket

Dependensi resmi: `@tabler/icons-webfont` (versi dikunci di `package.json`/`package-lock.json`). Tabler Icons menyediakan ribuan ikon SVG berlisensi MIT; proyek ini memakai webfont untuk ikon UI umum, bukan untuk menggantikan logo atau mascot brand.

## Pemakaian

```html
<i class="ti ti-school" aria-hidden="true"></i>
```

CSS global di `resources/css/public-home.css` mengimpor stylesheet webfont dan menyediakan class `.brand-tabler-icon` untuk warna Emerald dan ukuran dasar brand.

## Aturan brand

- Gunakan Tabler untuk navigasi, status, aksi, metadata, dan ikon utilitas.
- Jangan memakai Tabler sebagai logo pesantren.online atau mascot modul.
- Pertahankan `currentColor`/warna Emerald, Deep Teal, atau Ink Navy dari token brand.
- Tambahkan `aria-hidden="true"` bila ikon hanya dekoratif; gunakan label aksesibel bila ikon menjadi satu-satunya nama kontrol.
- Jangan menyalin seluruh font ke asset manual. Dependensi npm dan lockfile adalah sumber versinya.

## Reuse

Import CSS melalui entry Vite yang sudah ada. Halaman publik production memuatnya melalui `resources/css/public-home.css`. Komponen baru cukup menggunakan class `ti ti-<nama-icon>`. Rujukan dan daftar ikon resmi: https://github.com/tabler/tabler-icons.

## Preview lokal

- Outline: `public/assets/brand/tabler/icons-outline.png`
- Filled: `public/assets/brand/tabler/icons-filled.png`

Halaman `/brand` menggunakan kedua file lokal tersebut untuk preview dokumentasi.
