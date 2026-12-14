# Opsi Panel Admin — Pesantren.online

Status: pilihan A disetujui pemilik produk; migrasi bertahap dimulai
Tanggal: 14 Desember 2026
Lingkup: panel pusat `/platform`; panel tenant tetap dilindungi dari perubahan sampai pilihan disetujui

## Temuan utama

Panel pusat saat ini masih memakai `Filament\Panel` dan layout internal Filament.
Sebelum Tema 1 dibangun ulang, `theme-platform.css` menambahkan shell, navigasi,
topbar, dashboard, form, tabel, modal, dan banyak override selector `fi-*`.
Markup native Filament dan shell custom saling berinteraksi; hasilnya mudah
terlihat berantakan ketika lebar layar, sidebar, halaman resource, atau komponen
Livewire berubah. Entry tersebut kini sudah dicabut dari panel pusat.

Filament dipakai cukup dalam, bukan hanya sebagai router UI:

- `filament/filament` versi `5.6.6`.
- Sekitar 629 berkas aplikasi/modul berkaitan dengan Filament.
- 359 deklarasi resource, page, widget, form, table, atau integrasi Filament
  terdeteksi pada `app/` dan `Modules/`.
- `app/Filament/Resources` berisi 93 berkas PHP.
- `app/Filament/Pages` berisi 38 berkas PHP.
- `app/Filament/Widgets` berisi 16 berkas PHP.
- Panel tenant mendaftarkan modul operasional dalam jumlah besar dan memakai
  provider Filament yang sama-sama terhubung dengan tenancy, permission,
  authentication, MFA, notification, upload, dan audit.

Codebase sudah memiliki fondasi alternatif:

- `inertiajs/inertia-laravel` `3.1.0`.
- `@inertiajs/vue3` `3.3.0`.
- Vue `3.5.x`.
- `resources/js/Pages`, `resources/js/Layouts`, dan komponen UI yang sudah
  dipakai oleh beberapa alur aplikasi.

## Kandidat

| Kandidat | Kelebihan | Kekurangan untuk proyek ini | Kelas migrasi |
| --- | --- | --- | --- |
| Laravel + Inertia + Vue + komponen UI sendiri | Kebebasan visual penuh; cocok dengan fondasi Vue/Inertia yang sudah ada; satu Laravel, satu auth, satu permission, satu deploy; shell tidak bergantung pada markup Filament | CRUD, filter, upload, action, empty/error state, akses, dan halaman harus dibuat atau dipindahkan satu per satu | Besar |
| Livewire/Blade custom + Flux UI | Tetap dekat dengan PHP dan session Laravel; cocok untuk alur server-driven; lebih sederhana untuk tim PHP | Interaksi kompleks dan dashboard besar tetap memerlukan komponen custom; tidak menghilangkan pekerjaan membangun panel | Menengah-besar |
| Backpack 7 | Mendukung Laravel 12/13; CRUD cepat; tema dapat diganti atau dibuat sendiri; UI admin tersedia | Masih framework panel dengan konvensi dan markup sendiri; sebagian fitur lanjutan berbayar; resource Filament tidak dapat dipindahkan langsung | Besar |
| MoonShine 4/5 | Open source; resource, field, table, layout, dan komponen cukup luas | Ekosistem dan pola kode baru; tetap perlu migrasi resource, auth, tenant, dan permission | Besar |
| Laravel Nova 5 | Polished, Vue/Inertia, dukungan Laravel modern, authorization dan resource terstruktur | Lisensi komersial; dokumentasi instalasi saat ini mencantumkan Inertia 2.x dan Laravel Mix 6.x, tidak sejajar dengan fondasi Inertia 3/Vite proyek ini | Besar + biaya |
| Tetap Filament, hanya custom page/shell | Risiko data paling kecil; form, table, MFA, resource, permission, dan tenant tetap utuh | Batas markup/layout Filament tetap ada; semakin banyak override `fi-*`, semakin rapuh | Kecil-menengah |

## Rekomendasi

Rekomendasi teknis: **Laravel + Inertia + Vue untuk panel pusat saja terlebih
dahulu**, sementara panel tenant tetap Filament.

Alasannya:

1. Jalur ini sudah sesuai konstitusi arsitektur proyek: satu codebase Laravel,
   satu authentication, satu database, dan Vue sebagai lapisan tampilan.
2. Vue/Inertia sudah ada dan dipakai oleh banyak halaman; tidak perlu membuat
   aplikasi Next.js atau API/database terpisah.
3. Shell panel dapat dirancang dari awal dengan struktur markup sendiri, bukan
   menyembunyikan atau menimpa layout Filament.
4. Migrasi dapat dibatasi pada `/platform` dan dilakukan per alur: dashboard,
   mitra, pendaftaran, customer service, AI, notifikasi, lalu Blog Pusat.
5. Panel tenant dan pilot Asy-Syifaa tidak tersentuh selama panel pusat diuji.

Backpack adalah kandidat package paling masuk akal jika keputusan produk adalah
tetap memakai admin-panel generator. Namun untuk target visual yang benar-benar
berbeda dan sejalan dengan arah Mekari, custom Inertia/Vue memberikan kontrol
lebih besar dan tidak memindahkan proyek dari satu paradigma panel ke paradigma
panel lain.

## Rencana migrasi yang aman

### Fase 0 — prototipe visual

- Buat layout baru `PlatformAppLayout.vue` dengan sidebar, topbar, command
  navigation, responsive behavior, keyboard focus, dan tema brand.
- Buat satu halaman dashboard pusat menggunakan data read-only dari service
  snapshot yang sudah ada.
- Jalankan berdampingan sebagai preview lokal; tidak mengubah route tenant,
  resource Filament, database, atau permission.

### Fase 1 — alur P0 pusat

- Pindahkan dashboard, Mitra, dan Pendaftaran.
- Controller/server policy tetap di Laravel.
- Izin berasal dari Spatie Permission/server-side policy, bukan sekadar tombol
  yang disembunyikan di Vue.
- Tambahkan smoke test halaman, authorization, empty/loading/error state, dan
  tenant boundary.

### Fase 2 — komunikasi dan operasi

- Customer Service/Live Chat, Pendampingan, Tiket Sistem, Domain & Website,
  Server, Log Gangguan, Pusat Notifikasi, dan AI.

### Fase 3 — CMS Blog Pusat

- Editor visual, media library, upload scan, embed allowlist, revisi, preview,
  publish, dan audit dipindahkan setelah alur operasi stabil.

### Fase 4 — evaluasi tenant

- Baru setelah panel pusat stabil dan diuji di pilot, putuskan apakah panel
  tenant juga perlu dipindahkan. Tidak ada migrasi tenant otomatis berdasarkan
  keputusan panel pusat.

## Keputusan produk

Pemilik produk menyetujui pilihan berikut pada 14 Desember 2026:

> Panel pusat `/platform` dibangun ulang dengan Laravel + Inertia + Vue,
> dimulai dari prototipe dashboard lokal. Panel tenant tetap memakai Filament
> selama fase migrasi dan pilot tidak disentuh.

**Keputusan aktif: A — Inertia + Vue untuk panel pusat, tenant tetap Filament
selama migrasi.**

Implementasi awal sudah dimulai: route root `/platform` memakai controller dan
halaman Inertia/Vue internal. Tema 1 dimulai dari shell baru tersebut; entry CSS
`theme-platform.css` dan render hook shell lama sudah dicabut agar tidak lagi
menimpa atau bercampur dengan shell baru. Route resource lama tetap menjadi
jembatan kompatibilitas sementara per modul. `filament/filament` belum dihapus
dari Composer karena panel tenant dan modul lama masih menggunakannya.
Penghapusan package baru aman setelah seluruh pemakaian tenant dipindahkan dan
smoke test tenant lulus.

## Sumber riset

- Laravel starter kits: https://laravel.com/starter-kits
- Laravel frontend/Inertia: https://laravel.com/php/docs/12.x/frontend
- Inertia: https://inertiajs.com/
- Filament 5 overview: https://filamentphp.com/docs/5.x/introduction/overview
- Filament styling: https://filamentphp.com/docs/5.x/styling/overview
- Backpack 7: https://backpackforlaravel.com/docs/7.x
- MoonShine 4: https://getmoonshine.app/en/docs/4.x
- Laravel Nova 5: https://nova.laravel.com/docs/v5/installation
