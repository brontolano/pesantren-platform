# Sitemap Pesantren.online

Sitemap publik pusat tersedia otomatis di `/sitemap.xml` ketika host termasuk `tenancy.central_domains`. Sitemap berisi 31 URL pusat tetap di bawah ini dan URL artikel pusat yang berstatus terbit.

## Halaman utama

- `/`
- `/jelajahi-platform`
- `/tentang`
- `/kontak`
- `/keamanan-privasi`
- `/daftar`
- `/brand`

## Modul

- `/core`
- `/kesantrian`
- `/keuangan`
- `/notifikasi`
- `/cms`
- `/ppdb`
- `/portal_wali`
- `/ledger`
- `/pajak`
- `/payroll`
- `/pembiayaan`
- `/pengadaan`
- `/akademik`
- `/asrama`
- `/tahfidz`
- `/kesehatan`
- `/kegiatan`
- `/mutu`
- `/crm`
- `/koperasi`
- `/file_storage`
- `/ai`

## Konten

- `/chat`
- `/blog`
- `/blog/{slug}` untuk artikel pusat yang sudah terbit

Alias `/modul/{key}` mengarah ke `/{key}` dengan status 301 dan tidak dimasukkan ke sitemap. Tenant menggunakan sitemap dinamisnya sendiri pada host tenant melalui route tenant `/sitemap.xml`.
