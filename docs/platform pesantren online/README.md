# Dokumentasi pesantren.online

Vault ini menjadi ruang kerja dokumentasi untuk `pesantren.online`, platform pesantren berbasis multi-tenant. Platform ini menaungi situs pusat, panel superadmin, modul operasional, dan situs publik setiap pesantren dalam satu codebase Laravel.

Dokumen teknis kanonis berada di folder `docs/` repository. Seluruh tautan di bawah mengarah langsung ke sumber tersebut agar tidak ada salinan duplikat yang tertinggal.

## Mulai dari sini

- [[Peta dokumentasi]]: peta area kerja dan alur dari perencanaan sampai operasional.
- [Produk](../product/README.md): PRD, MVP, CMS, dan prinsip kerja bersama Codex.
- [Arsitektur](../architecture/README.md): batas sistem, modul, tenancy, dan struktur folder.
- [Onboarding](../onboarding/README.md): pendaftaran pesantren, DNS, domain, dan aktivasi tenant.
- [Integrasi](../integrations/README.md): API, n8n, website, dan layanan Asy-Syifaa.
- [Operasional](../operations/README.md): pemeriksaan lokal, deployment, topology, dan pemulihan bencana.
- [Situs publik](../public/README.md): sitemap serta halaman Tentang dan Kontak.
- [Brand](../brand/README.md): konteks brand, guideline, ikon, dan mascot modul.
- [Konten](../content/README.md): paket editorial artikel blog pusat.
- [Pengembangan](../development/README.md): handoff tim, rencana modul, dan catatan kerja.
- [[Second Brain/README|Second Brain]]: aturan C.O.D.E., struktur PARA, dan sinkronisasi Google Drive.

## Cara menggunakan vault

1. Mulai dari [[Peta dokumentasi]], lalu buka kategori yang sesuai dengan pekerjaan Anda.
2. Perbarui dokumen sumber langsung di `docs/` repository tanpa membuat salinan duplikat di dalam vault.
3. Tempatkan catatan kerja baru di folder PARA yang sesuai dan tautkan dari [[Peta dokumentasi]].

Untuk catatan kerja yang belum menjadi dokumentasi resmi, ikuti [[Second Brain/README|alur C.O.D.E.]] dan tempatkan catatan di folder PARA yang sesuai.

## Batas penggunaan

- Jangan memasukkan rahasia, kredensial, log autentikasi, atau data santri ke dalam vault.
- Isolasi tenant dan otorisasi server harus tetap menjadi pertimbangan setiap kali dokumentasi teknis berubah.
- Folder `.obsidian/` berisi konfigurasi vault dan tidak perlu diedit sebagai bagian dari pembaruan dokumentasi.
