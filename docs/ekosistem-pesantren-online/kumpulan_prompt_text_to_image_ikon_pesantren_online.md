# Kumpulan Prompt Text-to-Image Ikon — pesantren.online

Dokumen ini berisi panduan gaya visual (*Master Style*) dan kumpulan prompt *text-to-image* yang dirancang agar seluruh aset ikon **pesantren.online** memiliki gaya seragam, selaras dengan referensi maskot `pesantren-online-icon.png` dan panduan brand resmi.

---

## 1. Master Style & Aturan Visual

Berdasarkan referensi `pesantren-online-icon.png`, seluruh ikon menggunakan gaya **2D flat vector emblem** dengan karakteristik berikut:

* **Bingkai (Frame):** Lengkungan Islami runcing (*pointed Islamic arch*) bergaris ganda (luar: Deep Teal `#064C4A`, dalam: Knowledge Gold `#D9A52E`) yang bertumpu pada buku terbuka (*open book*) di bagian bawah.
* **Karakter/Objek Utama:** Maskot robot mungil ramah berwarna putih dan hijau zamrud (`#087A58`) memakai peci hijau tua bermotif bintang geometris emas, atau objek ikonografis bersih dengan ketebalan garis seragam (*bold uniform dark teal outlines*).
* **Palet Warna Wajib:**
  * Deep Teal / Outline: `#064C4A`
  * Pesantren Emerald: `#087A58`
  * Knowledge Gold: `#D9A52E`
  * Soft Gold: `#F3D98B`
  * Crisp White: `#FFFFFF` (latar belakang polos agar mudah di-vectorize/transparan)
* **Larangan Visual (*Negative Prompt*):** Hindari efek 3D realistis, gradasi rumit, tekstur berantakan, teks/huruf di dalam gambar, serta gambar kubah/menara masjid literal.

### Template Master Style (Tempel di akhir setiap prompt)

> **Style Suffix (English — disarankan untuk hasil terbaik di Midjourney / Imagen / DALL-E / Ideogram):**
> `in clean 2D flat vector mascot emblem style, bold uniform deep teal outlines (#064C4A), framed inside a minimalist double-bordered pointed Islamic arch (deep teal and gold #D9A52E) resting on an open book at the bottom, color palette strictly emerald green (#087A58), deep teal (#064C4A), warm gold (#D9A52E), and crisp white, centered composition, pure solid white background, no text, no 3D shading, no photorealism, modern Islamic tech brand icon --ar 1:1`

> **Negative Prompt (jika didukung generator):**
> `3d render, photorealistic, complex gradients, messy lines, text, letters, watermark, literal mosque dome, minaret, dark background, cluttered details`

---

## 2. Prompt Ikon 6 Klasifikasi Grup Operasional

Gunakan prompt ini untuk header kategori, menu grup, atau kartu klasifikasi ekosistem.

| No | Klasifikasi Grup | Prompt Text-to-Image (Gabungkan dengan *Style Suffix*) |
| :-: | :--- | :--- |
| 1 | **Inti & Fondasi** | `A friendly minimalist white-and-emerald robot mascot wearing a dark teal peci with golden geometric stars, holding a glowing golden gear and digital circuit node, symbolizing core system foundation` |
| 2 | **Publik & Relasi** | `A friendly minimalist white-and-emerald robot mascot wearing a dark teal peci with golden geometric stars, holding a golden megaphone and a connected globe network, symbolizing public communication and community relations` |
| 3 | **Pendidikan & Mutu** | `A friendly minimalist white-and-emerald robot mascot wearing a dark teal peci with golden geometric stars, holding a golden graduation cap and a quality star ribbon badge, symbolizing education and academic quality` |
| 4 | **Kesantrian & Asrama** | `A friendly minimalist white-and-emerald robot mascot wearing a dark teal peci with golden geometric stars, holding a golden shield with a heart and a neat residence key, symbolizing student care and dormitory life` |
| 5 | **Keuangan & Akuntansi** | `A friendly minimalist white-and-emerald robot mascot wearing a dark teal peci with golden geometric stars, holding a balanced golden scale and a neat ledger book with a coin symbol, symbolizing transparent finance and accounting` |
| 6 | **Logistik & Usaha** | `A friendly minimalist white-and-emerald robot mascot wearing a dark teal peci with golden geometric stars, holding a neat delivery box and a small storefront awning symbol, symbolizing procurement and cooperative business` |

---

## 3. Prompt Ikon 22 Modul Operasional (`ModuleRegistrySeeder::CATALOG`)

Seluruh 22 modul resmi dikelompokkan berdasarkan 6 klasifikasi operasional agar konsisten secara visual maupun fungsional.

### A. Inti & Fondasi
1. **`core`**
   > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, holding a golden central hub key and interlocking gears, representing core platform settings and access control` + *[Style Suffix]*
2. **`notifikasi`**
   > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, ringing a golden notification bell with three small gold sparkle lines and a clean message bubble` + *[Style Suffix]*
3. **`file_storage`**
   > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, hugging a neat emerald cloud folder with golden document tabs neatly organized inside` + *[Style Suffix]*
4. **`ai`**
   > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, pointing upward with three golden sparkle lines, holding a dark teal tablet, with a glowing golden microchip emblem on its chest` + *[Style Suffix]* *(Referensi utama `pesantren-online-icon.png`)*

### B. Publik & Relasi
5. **`cms`**
   > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, arranging clean golden web layout blocks on a floating minimalist browser window` + *[Style Suffix]*
6. **`ppdb`**
   > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, holding a neat clipboard with a golden checkmark and welcoming new students with an open hand gesture` + *[Style Suffix]*
7. **`portal_wali`**
   > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, holding a smartphone displaying a golden heart and parent-child connection icon` + *[Style Suffix]*
8. **`crm`**
   > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, holding a golden handshake emblem and neat contact cards symbolizing donor and partner relationships` + *[Style Suffix]*

### C. Pendidikan & Mutu
9. **`akademik`**
   > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, holding a golden pencil and an academic report card with a clean chart` + *[Style Suffix]*
10. **`tahfidz`**
    > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, peacefully holding a golden rehal (Quran stand) with an open illuminated book and a small crescent star sparkle` + *[Style Suffix]*
11. **`mutu`**
    > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, holding a golden quality assurance ribbon medal and a neat checklist badge` + *[Style Suffix]*

### D. Kesantrian & Asrama
12. **`kesantrian`**
    > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, holding a neat student ID card with a golden star emblem and a small notebook` + *[Style Suffix]*
13. **`asrama`**
    > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, holding a golden room key tag and a cozy minimalist bunk bed icon` + *[Style Suffix]*
14. **`kesehatan`**
    > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, wearing a minimalist emerald-and-gold medical headband, holding a clean first-aid kit with a golden heart pulse icon` + *[Style Suffix]*
15. **`kegiatan`**
    > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, holding a neat calendar page with a golden star date and a small event flag` + *[Style Suffix]*

### E. Keuangan & Akuntansi
16. **`keuangan`**
    > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, holding an emerald digital wallet with golden coins and a clean QR payment symbol` + *[Style Suffix]*
17. **`ledger`**
    > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, holding a thick emerald accounting ledger book with a golden balance scale emblem on the cover` + *[Style Suffix]*
18. **`pajak`**
    > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, holding an official golden percentage tax document with a neat verification stamp` + *[Style Suffix]*
19. **`payroll`**
    > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, holding a neat golden salary envelope and a clean staff badge symbolizing teacher and staff payroll` + *[Style Suffix]*
20. **`pembiayaan`**
    > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, holding a golden installment calendar and a hand-held coin sprout symbolizing sharia financing` + *[Style Suffix]*

### F. Logistik & Usaha
21. **`pengadaan`**
    > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, holding a neat procurement checklist and a stacked emerald-and-gold supply box` + *[Style Suffix]*
22. **`koperasi`**
    > `Friendly minimalist emerald-and-white robot mascot with golden-star peci, standing behind a minimalist emerald-and-gold shop counter with a small shopping basket` + *[Style Suffix]*

---

## 4. Prompt Ikon 9 Segmen Lembaga

Cocok untuk halaman landing, pemilihan tipe tenant saat *onboarding*, atau materi presentasi segmen pasar.

| No | Segmen Lembaga | Prompt Text-to-Image (Gabungkan dengan *Style Suffix*) |
| :-: | :--- | :--- |
| 1 | **Pesantren** | `Minimalist emblem icon of an open classical book, a traditional peci with golden geometric stars, and a glowing digital node above it, symbolizing a modern Islamic boarding school` |
| 2 | **Madrasah & Sekolah Islam** | `Minimalist emblem icon of a graduation cap, an open textbook, and a clean digital ruler and compass arranged symmetrically, symbolizing formal Islamic school` |
| 3 | **Yayasan & LAZIS** | `Minimalist emblem icon of two caring hands gently holding a golden glowing heart and a growing emerald leaf sprout, symbolizing Islamic charity and social foundation` |
| 4 | **Majelis Taklim & Komunitas** | `Minimalist emblem icon of a circle of three minimalist community figures connected by golden sparkles around an open book, symbolizing Islamic study group and community` |
| 5 | **KBIHU (Haji & Umrah)** | `Minimalist emblem icon of a minimalist geometric Kaaba silhouette in deep teal with a golden band, paired with a compass and flight path arc, symbolizing Hajj and Umrah guidance` |
| 6 | **DKM & Masjid** | `Minimalist emblem icon of a warm hanging Islamic geometric lantern (fanoos) glowing in gold, paired with a neat schedule scroll and community emblem, symbolizing mosque management` |
| 7 | **Rumah Tahfidz & TPQ** | `Minimalist emblem icon of an open illuminated book on a golden wooden stand (rehal) with rising golden musical-like recitation waves and stars, symbolizing Quran memorization house` |
| 8 | **Panti Asuhan & LKSA** | `Minimalist emblem icon of a protective emerald roof with a golden heart inside, sheltering a small growing sapling, symbolizing orphanage care and nurturing` |
| 9 | **Nazhir Wakaf & BMT** | `Minimalist emblem icon of a golden balanced scale combined with a growing emerald tree rooted in a solid vault emblem, symbolizing productive waqf and sharia cooperative` |

---

## 5. Prompt Ikon Unit Operasional di Setiap Lembaga

Gunakan prompt ini untuk merepresentasikan unit kerja fisik/layanan harian yang sering ada di pesantren maupun lembaga lainnya (seperti pada ekosistem aplikasi terpadu).

| Unit Operasional | Prompt Text-to-Image (Gabungkan dengan *Style Suffix*) |
| :--- | :--- |
| **Kantin & Konsumsi** | `Minimalist emblem icon of a neat cloche serving tray with a fork, spoon, and a small golden nutrition leaf, symbolizing clean canteen and student catering` |
| **Klinik / UKS** | `Minimalist emblem icon of a clean medical shield with a golden heartbeat pulse line and a minimalist stethoscope, symbolizing campus health clinic` |
| **Perpustakaan Digital** | `Minimalist emblem icon of three neatly stacked emerald-and-gold books with a glowing digital tablet bookmark, symbolizing modern library` |
| **Anjungan Mandiri (Kiosk)** | `Minimalist emblem icon of a sleek self-service kiosk terminal screen displaying a golden contactless card tap wave, symbolizing student self-service kiosk` |
| **Kantor / PTSP (eOffice)** | `Minimalist emblem icon of a neat service desk bell, a golden official stamp, and a digital letter envelope, symbolizing one-stop administrative office` |
| **Aset & Inventaris** | `Minimalist emblem icon of a neat isometric storage crate with a golden barcode tag and a verification checkmark, symbolizing institutional asset management` |
| **Koperasi / Toko (POS)** | `Minimalist emblem icon of a minimalist point-of-sale cash register with a golden receipt and a shopping bag, symbolizing campus minimarket and POS` |
| **Penginapan / Guest House** | `Minimalist emblem icon of a cozy minimalist bed with a golden welcome key and a small lantern, symbolizing guest house and lodging service` |
| **Unit Donasi & Wakaf** | `Minimalist emblem icon of a transparent emerald charity box receiving a golden coin with a heart sparkle, symbolizing digital donation unit` |

---

## 6. Tips Eksekusi agar Hasil 100% Konsisten

1. **Gunakan Image-to-Image / Style Reference (`--sref`):** Jika menggunakan Midjourney atau generator yang mendukung *style reference*, unggah `pesantren-online-icon.png` sebagai referensi gaya dengan bobot sedang–tinggi agar ketebalan garis dan nuansa warna tetap identik.
2. **Batch per Kategori:** Generate 4–6 ikon sekaligus dalam satu sesi dengan *seed* yang sama untuk menjaga konsistensi proporsi bingkai lengkungan dan buku di bagian bawah.
3. **Pasca-Proses ke SVG/PNG Transparan:** Karena latar belakang selalu `pure solid white background`, Anda dapat langsung menghapus background secara otomatis (*batch background removal*) dan melakukan *vector trace* ke format `.svg` untuk kebutuhan UI aplikasi maupun web.