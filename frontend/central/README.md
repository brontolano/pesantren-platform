# Frontend pusat

WEB-01, WEB-04, TEN-05, SUP-01–SUP-03. Halaman utama dan beranda superadmin
memakai ekspor statis Next.js. Laravel tetap melayani rute, sesi, izin, artikel,
dan chat. Tautan modul membuka halaman aplikasi yang sudah berjalan.

Dari direktori ini jalankan `npm ci` dan `npm run build`. Skrip persiapan menyalin
CSS dari `resources/css/template-reference.css` di root. Verifikasi pascabuild
memeriksa penanda Blade serta berkas CSS dan JavaScript yang dirujuk kedua halaman.

Docker menyalin hanya `out/_next/static` ke `public/_next/static`. Kedua dokumen
HTML tetap di luar direktori publik. Pengujian terintegrasi menggunakan host
pusat Laravel. Server pengembangan Next.js sendiri tidak menyediakan sesi
atau API Laravel.

- `/` memakai artikel terbit dan chat sesuai konfigurasi akses di Laravel.
- `/platform` memerlukan sesi superadmin pusat. Navigasi dari modul Inertia
  memuat dokumen baru.
- `GET /platform/api/dashboard` memakai sesi yang sama dan mengirim data JSON
  tanpa cache. Ringkasan yang gagal diukur bernilai null.
- Akses tanpa sesi ke API harus ditolak. Setelah login, uji tombol Perbarui,
  menu aplikasi, daftar mitra, dan navigasi kembali dari modul.
