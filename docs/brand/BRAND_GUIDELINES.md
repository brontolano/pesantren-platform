# pesantren.online — Brand Guidelines

Versi 1.1 · 8 Desember 2026

## Tentang dokumen ini

Dokumen ini adalah sumber acuan utama untuk penggunaan identitas pesantren.online oleh tim produk, desain, engineering, pemasaran, mitra, dan vendor. Gunakan aturan ini untuk menjaga konsistensi logo, warna, tipografi, ilustrasi, bahasa, dan penerapan digital. Untuk positioning, audiens, tiga lapisan produk, dan status klaim, baca `docs/brand/BRAND-CONTEXT.md`.

## 1. Fondasi brand

**Esensi:** Pendamping digital bagi lembaga yang ingin menata pekerjaan dan tumbuh bertahap.

**Misi:** Membantu pesantren dan lembaga Islam serta sosial memahami kebutuhan digitalnya, menata pekerjaan, mengelola layanan, dan mengembangkan sistem yang dapat digunakan secara mandiri.

**Visi:** Menjadi fondasi digital yang tepercaya bagi pesantren dan lembaga yang terus bertumbuh.

**Nilai:** Amanah, terhubung, bertumbuh, sederhana, berdampak.

**Kepribadian:** Hangat, cerdas, tertata, terpercaya, progresif.

**Positioning:** Platform pendamping digital yang membantu lembaga menata pekerjaan, mengelola layanan, dan mengembangkan sistem sesuai tahap pertumbuhannya.

## 2. Sistem logo

### Logo utama

Logo terdiri dari simbol dan wordmark “pesantren.online”. Simbol menggabungkan lengkung pesantren, buku terbuka, node AI, dan jalur teknologi. Gunakan logo utama pada website, presentasi, dokumen resmi, dan komunikasi eksternal.

### Varian resmi

- **Horizontal penuh:** simbol di kiri, wordmark di kanan. Varian utama.
- **Simbol saja:** favicon, avatar, tombol aplikasi, dan ruang sempit.
- **Monokrom gelap:** untuk latar terang atau produksi satu warna.
- **Monokrom terang:** untuk latar gelap.
- **Reverse:** logo terang di atas latar emerald/teal/navy.

### Clear space

Sisakan ruang kosong minimal sebesar tinggi titik pada “.Online” di seluruh sisi logo. Jangan menempatkan teks, garis, tombol, atau objek visual di dalam area ini.

### Ukuran minimum

- Digital horizontal: minimum 160 px lebar.
- Digital simbol saja: minimum 24 px.
- Cetak horizontal: minimum 35 mm lebar.
- Jika lebih kecil, gunakan simbol saja dan jangan mengecilkan wordmark.

### Jangan lakukan

- Jangan meregangkan, memiringkan, atau memutar logo.
- Jangan mengganti warna dengan warna di luar palet.
- Jangan menambahkan bayangan, bevel, outline, atau glow baru.
- Jangan menaruh logo di latar ramai tanpa bidang kontras.
- Jangan memisahkan simbol dan wordmark dengan proporsi baru.
- Jangan mengubah isi simbol atau mengganti wordmark dengan font lain.

## 3. Warna

| Peran | Nama | HEX | RGB |
|---|---|---|---|
| Primary | Pesantren Emerald | #087A58 | 8, 122, 88 |
| Primary dark | Deep Teal | #064C4A | 6, 76, 74 |
| Accent | Knowledge Gold | #D9A52E | 217, 165, 46 |
| Accent light | Soft Gold | #F3D98B | 243, 217, 139 |
| Neutral | Warm Ivory | #FFF9EF | 255, 249, 239 |
| Neutral dark | Ink Navy | #102B3A | 16, 43, 58 |
| Support | Sky Teal | #48C8B0 | 72, 200, 176 |
| Support | Mist | #E8F3EF | 232, 243, 239 |

**Rasio penggunaan:** emerald/teal 55%, ivory/putih 25%, navy 10%, gold 8%, sky teal 2%.

**Aksesibilitas:** teks utama harus memakai Ink Navy atau Deep Teal di atas Warm Ivory/Mist. Gold digunakan sebagai aksen, bukan untuk paragraf kecil. Sediakan versi reverse untuk latar gelap.

## 4. Tipografi

**Primary:** Plus Jakarta Sans — antarmuka, heading, navigasi, dan wordmark pendamping.

**Secondary:** Noto Sans — dokumen panjang, fallback, dan teks operasional.

**Hierarchy:**

| Level | Weight | Ukuran web | Line height |
|---|---:|---:|---:|
| H1 | 700 | 48–64 px | 1.05 |
| H2 | 700 | 32–40 px | 1.15 |
| H3 | 600 | 22–28 px | 1.25 |
| Body | 400 | 16–18 px | 1.55 |
| Caption | 500 | 12–14 px | 1.4 |
| Label | 600 | 11–13 px | 1.2 |

Gunakan sentence case. Hindari all caps kecuali label pendek atau status.

## 5. Iconografi dan simbol

Ikon memakai bentuk sederhana, sudut sedikit membulat, stroke 1.75–2 px, dan kombinasi outline dengan bidang solid secukupnya. Hindari detail kecil yang hilang di ukuran 24 px.

Simbol brand membawa tiga lapisan makna: pesantren melalui lengkung dan buku, teknologi melalui sirkuit/node, AI melalui pusat jaringan. Jangan menggambar masjid secara literal.

### Paket ikon tematik

Paket ikon tematik berisi 300 ikon dalam enam tema dan tersedia di `brand-assets/ikon-tematik-pesantren-online-300/`. Gunakan `docs/brand/BRAND-ICON-SYSTEM.md` untuk aturan ekspor, aksesibilitas, dan reuse. Referensi gaya UGC ImageGen disimpan bersama paket sebagai art direction, sedangkan aset produksi tetap memakai SVG dan PNG yang memiliki nama serta ukuran stabil.

### Mascot modul

Setiap modul pada `ModuleRegistrySeeder::CATALOG` memiliki mascot di `public/assets/brand/icons/modules/`. Mascot memakai rangka brand yang sama dengan simbol fungsi di tengah. Gunakan `docs/brand/BRAND-MODULE-MASCOTS.md` untuk pemetaan key, format, dan aturan perubahan.

## 6. Ilustrasi dan imagery

Gaya utama adalah ilustrasi 2D editorial/isometrik: hangat, bersih, detail terkontrol, arsitektur terstruktur, manusia beragam, dan ruang kerja yang aktif. Gunakan cream, emerald, teal, gold, dan pencahayaan natural.

Hindari: fotorealisme berlebihan, suasana gelap tanpa konteks, gedung yang tampak seperti masjid, panel UI yang terlalu padat, stok foto generik, dan dekorasi yang mengalahkan fungsi ruang.

## 7. Suara brand

pesantren.online berbicara dengan jelas, hangat, tenang, dan membantu. Gunakan bahasa Indonesia yang mudah dipahami tanpa jargon berlebihan.

**Kita mengatakan:** ruang kerja, modul, terhubung, amanah, bantu, kelola, tumbuh, data, layanan, pesantren.

**Kita hindari:** revolusi terbesar, solusi ajaib, pasti sukses, ribet, kuno, pengguna awam, Anda wajib, dan klaim tanpa bukti.

## 8. Pesan utama

**Core message:** Setiap lembaga memiliki pekerjaan yang perlu ditata. pesantren.online membantu menyiapkan ruang kerja dan solusi yang sesuai.

**Value proposition:** pesantren.online membantu lembaga mengelola situs publik, ruang kerja pengelola, dan modul operasional dalam satu fondasi yang dapat dikembangkan bertahap.

**Tagline kerja:** Ruang kerja digital untuk lembaga yang terus bertumbuh.

**Status penerapan:** Token warna, Plus Jakarta Sans, Tabler Icons, logo resmi, header/footer publik, landing page, halaman platform, halaman modul, blog, kontak, registrasi, legal, dan `/brand` telah diarahkan ke sistem ini. Halaman `/v3` tetap merupakan preview legacy dengan stylesheet terpisah dan bukan acuan production.

## 9. Penerapan digital

Hero image menempatkan logo pada area kosong dengan clear space yang cukup. Gunakan simbol atau logo reverse jika latar memiliki banyak detail. HTML Image Map harus memakai area ruangan yang jelas, nama alternatif yang informatif, fokus keyboard, dan label aksesibel.

CTA menggunakan emerald sebagai aksi utama dan gold hanya sebagai penekanan. Status sukses memakai emerald; peringatan memakai gold; error harus memakai warna merah yang kontras dan tidak hanya dibedakan lewat warna.

## 10. Checklist persetujuan

- [ ] Logo memakai varian resmi.
- [ ] Clear space dan ukuran minimum terpenuhi.
- [ ] Warna berada dalam palet.
- [ ] Kontras teks dapat dibaca.
- [ ] Tipografi memakai Plus Jakarta Sans/Noto Sans.
- [ ] Ilustrasi tetap 2D, hangat, dan terstruktur.
- [ ] Copy jelas, tidak hiperbolis, dan berbahasa Indonesia.
- [ ] Ruangan/modul dapat dikenali tanpa bergantung pada warna saja.

## 11. Struktur aset

Lihat folder `assets/` untuk logo PNG, versi simbol, dan contoh penerapan. File sumber sebaiknya disimpan dalam SVG/Figma dan diekspor ke PNG/WebP sesuai kebutuhan kanal.

**Brand guardian:** Pemilik produk pesantren.online.

