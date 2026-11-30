# Konsol Superadmin Pesantren.online

Mengikuti [`MASTER.md`](../MASTER.md). Halaman ini berlaku untuk konsol platform V2.

## Ringkasan platform

- Gunakan judul **Ringkasan Platform**, sapaan superadmin, dan CTA utama **Tambah pesantren**.
- Tampilkan tiga angka yang bersumber dari registri pusat: pesantren terdaftar, akun operator pusat yang aktif, serta layanan yang tersedia dan telah diimplementasikan.
- Jangan menyamarkan hitungan operator sebagai total akun tenant. Akun admin organisasi disimpan pada database tenant dan tidak dijumlahkan di konsol pusat.
- Grafik **Tren Aktivitas Platform** menghitung catatan audit harian pada rentang 7, 30, atau 90 hari. Tampilkan keadaan kosong jika belum ada catatan; jangan mengisi garis tren atau persentase contoh.
- **Aktivitas Terbaru** menampilkan empat perubahan audit terbaru dengan nama pesantren, pelaku, dan waktu yang tersedia. Jangan tampilkan metadata sensitif seperti email undangan.
- Sediakan pintasan tambah pesantren, kelola akun operator, dan kelola layanan. Setiap pintasan harus menuju alur yang sudah tersedia.

## Pengelolaan pesantren

- Beri judul **Pesantren** dengan satu CTA tambah pesantren. Formulir penyiapan tetap dapat dibuka tanpa mendominasi daftar.
- Pencarian nama/domain, filter status layanan, dan filter layanan aktif harus bekerja di desktop dan ponsel.
- Tabel desktop berisi nomor, nama pesantren, domain, status layanan/penyiapan, jumlah modul aktif, dan aksi.
- Ponsel memakai kartu dengan nama, domain, status, modul, dan aksi yang dapat dibungkus. Jangan menampilkan tabel yang terpotong atau memerlukan scroll horizontal halaman.
- Lokasi dan jumlah akun tenant tidak tersedia di registri pusat. Jangan mengarang atau mengambil angka tersebut dari database tenant.

## Akun, navigasi, dan gaya

- Sidebar berisi Ringkasan Platform, Pesantren, Akun, Layanan, Laporan, dan Pengaturan; tautan mengarah ke route nyata.
- Halaman Akun menampilkan operator pusat beserta status akun dan MFA. Jangan membaca `tenant_admins` dari database tenant.
- Pertahankan sidebar hijau hutan, kanvas ivory, permukaan putih hangat, aksen jade dan emas, ikon garis, Inter, radius kartu 12 px, serta bayangan tipis dari Design System Pesantren.online.
- Bilah atas menampilkan sapaan, pintasan aktivitas, dan identitas operator. Pada layar sempit, informasi sekunder disederhanakan.
- Status selalu memiliki label teks; warna hanya memperkuat makna.

## Batas data dan implementasi

- Konsol dirender dengan Blade dan komponen `pesantren-design-system`; jangan menambahkan Filament ke alur ini.
- Model ringkasan, operator, layanan, organisasi, entitlement, dan audit memakai registri pusat. Jangan menampilkan agregat santri atau pendaftaran tenant di dashboard superadmin.
- Status layanan adalah konfigurasi pusat, bukan jaminan uptime.
- Periksa desktop dan ponsel serta fokus keyboard. Jangan menambah dependensi grafik untuk satu grafik ringan; gunakan SVG dengan data audit.
