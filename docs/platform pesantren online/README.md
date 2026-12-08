# Dokumentasi pesantren.online

Vault ini menjadi ruang kerja dokumentasi untuk `pesantren.online`, platform pesantren berbasis multi-tenant. Platform ini menaungi situs pusat, panel superadmin, modul operasional, dan situs publik setiap pesantren dalam satu codebase Laravel.

Dokumen di folder kategori membantu tim memahami produk, arsitektur, onboarding tenant, integrasi, operasional, situs publik, dan identitas brand. Salinan di vault ini mengikuti dokumentasi pada repository; sumber kebenaran teknis tetap berada di folder `docs/` repository.

## Mulai dari sini

- [[Peta dokumentasi]]: peta area kerja dan alur dari perencanaan sampai operasional.
- [[Second Brain/Resources/Documentation/product/README|Produk]]: PRD, MVP, CMS, dan prinsip kerja bersama Codex.
- [[Second Brain/Resources/Documentation/architecture/README|Arsitektur]]: batas sistem, modul, tenancy, dan struktur folder.
- [[Second Brain/Resources/Documentation/onboarding/README|Onboarding]]: pendaftaran pesantren, DNS, domain, dan aktivasi tenant.
- [[Second Brain/Resources/Documentation/integrations/README|Integrasi]]: API, n8n, website, dan layanan Asy-Syifaa.
- [[Second Brain/Resources/Documentation/operations/README|Operasional]]: pemeriksaan lokal, deployment, topology, dan pemulihan bencana.
- [[Second Brain/Resources/Documentation/public/README|Situs publik]]: sitemap serta halaman Tentang dan Kontak.
- [[Second Brain/Resources/Documentation/brand/README|Brand]]: konteks brand, guideline, ikon, dan mascot modul.
- [[Second Brain/README|Second Brain]]: aturan C.O.D.E., struktur PARA, dan sinkronisasi Google Drive.

## Cara menggunakan vault

1. Mulai dari [[Peta dokumentasi]], lalu buka kategori yang sesuai dengan pekerjaan Anda.
2. Saat mengubah keputusan produk atau teknis, perbarui dokumen sumber di repository terlebih dahulu.
3. Sinkronkan salinan ke vault setelah isi tervalidasi.
4. Tempatkan catatan baru di kategori yang tepat dan tautkan dari [[Peta dokumentasi]].

Untuk catatan kerja yang belum menjadi dokumentasi resmi, ikuti [[Second Brain/README|alur C.O.D.E.]] dan tempatkan catatan di folder PARA yang sesuai.

## Batas penggunaan

- Jangan memasukkan rahasia, kredensial, log autentikasi, atau data santri ke dalam vault.
- Isolasi tenant dan otorisasi server harus tetap menjadi pertimbangan setiap kali dokumentasi teknis berubah.
- Folder `.obsidian/` berisi konfigurasi vault dan tidak perlu diedit sebagai bagian dari sinkronisasi dokumentasi.
