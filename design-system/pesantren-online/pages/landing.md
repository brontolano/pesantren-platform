# Halaman: situs pusat

Mengikuti [`MASTER.md`](../MASTER.md), dengan penceritaan berbab yang terinspirasi oleh ritme situs Trek Cards. Terapkan pola narasi dan komposisinya ke Pesantren.online; jangan menyalin aset, nama, atau identitas visual Trek.

## Tujuan

Jelaskan bagaimana Pesantren.online membantu pesantren menata website, ruang kerja staf, dan dukungan digital dari kebutuhan nyata lembaga. Pengunjung harus membedakan situs publik pesantren dari ruang kerja staf yang memerlukan akun.

PRD terkait: WEB-01 dan WEB-02. TEN-01, SUP-01, CMS-02, monitoring, dan kontribusi merupakan kemampuan yang berkembang bertahap; jangan menyiratkan semuanya telah tersedia untuk setiap lembaga.

## Arah visual

- Hero memakai ilustrasi lokal suasana pesantren sebagai banner full-bleed tanpa bingkai, dengan lapisan gradient untuk keterbacaan teks.
- Navigasi utama mengambang dalam kapsul gelap. Hero memakai judul sans tebal dan besar, satu pesan utama, dua jalur tindakan, serta tiga kartu berlapis untuk situs, ruang lembaga, dan cerita.
- Pertahankan warna hutan, parchment, sage, biru indigo, dan amber/gold dari sistem Pesantren.online. Hindari menyalin palet neon, ilustrasi kartu, logo, atau aset Trek Cards.
- Aset banner lokal `apps/platform-v2/public/images/landing/pesantren-campus.webp` adalah ilustrasi suasana, bukan dokumentasi pesantren tertentu. Pertahankan keterangan tersebut; jangan menyebutnya foto kontribusi pengguna.
- Bab cerita berganti antara kanvas hutan, bidang terang, dan bab biru. Gunakan perbedaan komposisi serta warna untuk memberi ritme; jangan mengulang kisi tiga kartu pada setiap bab.
- Ikon SVG satu keluarga, makna Islam yang sesuai, serta hover/gerak kartu yang halus. Hormati `prefers-reduced-motion` dan jangan mengunci gulir.

## UGC: cerita dari pesantren

- Jangan membuat testimoni, kutipan, jumlah pengguna, atau kisah pilot tanpa sumber dan izin.
- Undang pengelola pesantren mengirim pengalaman mereka melalui `mailto:admin@pesantren.online`. Email membuka aplikasi surat milik pengunjung; halaman tidak mengunggah konten secara otomatis.
- Minta persetujuan eksplisit sebelum cerita atau foto dipublikasikan, lalu simpan catatan izin dan lingkup pemakaiannya.
- Jangan meminta biodata santri atau informasi pribadi. Foto yang menampilkan santri hanya dapat dipertimbangkan setelah izin wali yang sesuai.
- Isi cerita pertama baru dapat ditampilkan setelah lembaga mengirim materi dan memberi izin; kartu undangan bukan kutipan pengguna.
- Tampilkan status kosong secara terbuka ketika belum ada cerita kiriman yang disetujui. Jangan mengisi ruang UGC dengan materi buatan tim seolah-olah kiriman pengguna.

## Alur halaman

1. Kapsul navigasi: gagasan, layanan, perjalanan, cerita, tema, dan jalur masuk.
2. Hero banner ilustrasi: pesan utama, CTA perjalanan, jalur masuk pesantren, dan tiga kartu layanan konseptual.
3. Peta cerita tentang situs publik, ruang lembaga, dan dukungan.
4. Bab layanan dan perjalanan yang menjelaskan cara mulai sesuai kebutuhan lembaga.
5. Undangan cerita/UGC dengan pertanyaan pemantik, tautan email berisi format cerita, status kiriman pertama yang masih ditunggu, dan batas izin serta privasi.
6. Kontribusi sukarela tanpa syarat akses, FAQ, ajakan masuk, dan footer.

## Interaksi, aksesibilitas, dan performa

- Navigasi ponsel memakai `<details>/<summary>` native; tautannya dapat digunakan lewat papan ketik dan menutup setelah dipilih.
- Toggle tema Dhuha/Tahajud menyimpan preferensi secara lokal, memiliki nama aksesibel dan state `aria-pressed`.
- FAQ memakai `<details>/<summary>`, fokus selalu terlihat, dan target tombol utama ponsel minimal 44px.
- Gunakan WebP lokal dengan dimensi tetap; preload hanya gambar hero. Jangan menambah font eksternal, carousel otomatis, atau dependensi JavaScript.
- Anchor bab menggulir ke target dengan ruang untuk header mengambang. Tidak boleh ada gulir horizontal atau fokus keyboard yang tertutup.
- `Organization`, `WebSite`, `FAQPage`, Open Graph, dan Twitter metadata harus sesuai isi terlihat. Jangan menambahkan harga, uptime, klaim dampak, atau testimoni tanpa bukti.

## Jalur pengguna

- CTA hero mengarah ke bab perjalanan; jalur pesantren memakai `tenant-access.create`, jalur tim memakai `platform.login`.
- CTA UGC membuka email baru ke alamat platform dan hanya mengundang materi—tidak mengirim otomatis atau menyimpan unggahan.
- Jangan mengarang tautan WhatsApp, demo, atau formulir yang belum memiliki kanal resmi.
