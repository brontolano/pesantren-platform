# Halaman: situs pusat

Mengikuti prinsip produk di [`MASTER.md`](../MASTER.md), dengan pola penceritaan sinematik per bab untuk landing page.

## Tujuan

Jelaskan bahwa Pesantren.online membantu lembaga menata website, domain, ruang kerja staf, dan dukungan digital secara bertahap. Pengunjung harus dapat membedakan situs publik lembaga dari ruang kerja staf yang perlu diakses dengan akun.

PRD terkait: WEB-01 dan WEB-02. TEN-01, SUP-01, CMS-02, monitoring, dan alur kontribusi merupakan kemampuan produk yang berkembang bertahap. Halaman tidak boleh menyiratkan semuanya telah tersedia untuk setiap lembaga.

## Arah visual: cerita dalam bab

- Gunakan struktur chapter-led seperti situs naratif modern: navigasi mengambang, hero sinematik, headline besar, potongan cerita yang berganti suasana, dan ilustrasi produk bertumpuk.
- Adaptasi ke identitas Pesantren.online: hutan hijau, kertas hangat, terakota, nila, dan sage. Hindari menyalin logo, ilustrasi karakter, susunan khas, atau detail visual Trek Cards.
- Hero memakai ilustrasi halaman pesantren yang digambar sebagai SVG lokal, dengan panel pratinjau ruang kerja dan kartu konteks kecil. Hindari ketergantungan gambar jarak jauh.
- Tema Dhuha memakai bidang kertas terang di sela bab bernuansa hijau/nila; tema Tahajud memakai kanvas malam dan bidang gelap. CTA tetap memakai kontras yang cukup pada kedua tema.
- Tipografi sans proyek untuk teks besar dan Georgia sistem untuk detail editorial. Jangan memuat font eksternal.
- Panel ruang kerja, domain, dan dukungan adalah ilustrasi konsep. Labeli pratinjau dan jangan tampilkan data operasional palsu.
- Animasi hanya memberi gerak kecil pada kartu dan hover. Hormati `prefers-reduced-motion`, jangan mengunci scroll, dan jangan memakai carousel otomatis.

## Alur halaman

1. Navigasi bab mengambang dengan Gagasan, Layanan, Perjalanan, Dukungan, tema, dan jalur masuk.
2. Hero sinematik: kebutuhan pesantren, ilustrasi latar pendidikan, serta pratinjau panel berlapis.
3. Peta visual tiga bagian: situs publik, ruang lembaga, dan tim dukungan.
4. Bab layanan dengan kartu website/domain, ruang staf, dan dukungan.
5. Bab perjalanan dimulai dari kebutuhan, menyiapkan ruang, lalu menyampaikan masukan.
6. Kontribusi sukarela dengan penegasan bahwa kontribusi tidak wajib dan tidak menentukan akses.
7. FAQ, ajakan masuk, dan footer.

## Interaksi dan aksesibilitas

- Navigasi ponsel memakai `<details>/<summary>` native dan tetap bekerja tanpa JavaScript.
- Pengalih tema memakai label yang jelas, `aria-pressed`, penyimpanan pilihan secara lokal, dan mulai dengan tema Dhuha jika penyimpanan tidak tersedia.
- FAQ memakai `<details>/<summary>` agar dapat dioperasikan dengan papan ketik.
- Fokus harus terlihat, target tombol utama minimal 44px, teks isi minimal 16px, dan tidak ada gulir horizontal pada lebar ponsel.
- Bab navigasi menggulir ke bagian yang benar dengan ruang untuk header mengambang.
- JavaScript halaman ringan, tanpa dependensi atau panggilan font/ilustrasi jarak jauh.
- `Organization`, `WebSite`, dan `FAQPage` JSON-LD harus cocok dengan isi terlihat. Jangan mempublikasikan testimoni, harga, jumlah pengguna, uptime, atau layanan yang belum terbukti.

## Jalur pengguna

- Tombol utama mengajak melihat layanan di halaman.
- Jalur masuk pesantren memakai `tenant-access.create`.
- Jalur masuk tim memakai `platform.login`.
- Jangan mengarang tautan konsultasi/demo atau formulir kontak sebelum tersedia endpoint dan kanal resmi yang disetujui.
