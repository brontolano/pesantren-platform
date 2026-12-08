# Paket Dokumentasi & Visual Ekosistem Modul — pesantren.online

Paket ini merangkum pemetaan 22 modul operasional **pesantren.online** beserta visual infografis klasifikasi kebutuhan untuk **9 segmen lembaga** (Pesantren serta 8 lembaga Islam dan sosial lainnya). Seluruh materi disusun mengikuti identitas brand resmi `pesantren.online` (versi 1.1, 8 Desember 2026).

## Struktur Paket

```text
docs/ekosistem-pesantren-online/
├── README.md
├── kumpulan_prompt_text_to_image_ikon_pesantren_online.md
├── docs/
│   ├── 01-katalog-22-modul-operasional.md
│   ├── 02-pemetaan-kebutuhan-9-segmen-lembaga.md
│   └── 03-ringkasan-panduan-brand.md
├── data/
│   └── pemetaan-modul-lembaga.csv
├── gambar/
│   ├── 00-ekosistem-22-modul-operasional.jpg
│   ├── 01-kebutuhan-pesantren.jpg
│   ├── 02-kebutuhan-madrasah-sekolah.jpg
│   ├── 03-kebutuhan-yayasan-lazis.jpg
│   ├── 04-kebutuhan-majelis-taklim-komunitas.jpg
│   ├── 05-kebutuhan-kbihu.jpg
│   ├── 06-kebutuhan-dkm-masjid.jpg
│   ├── 07-kebutuhan-rumah-tahfidz-tpq.jpg
│   ├── 08-kebutuhan-panti-asuhan-lksa.jpg
│   └── 09-kebutuhan-nazhir-wakaf-bmt.jpg
└── referensi-dan-draf/
    ├── draf-awal-ekosistem-bernama.jpg
    └── referensi-ekosistem-epesantren.jpg
├── output/
│   ├── modul/                         # 22 ikon modul pusat
│   ├── <nama-lembaga>/                # ikon dan modul per lembaga
│   │   ├── ikon-lembaga.png
│   │   ├── modul/
│   │   └── unit-operasional/
│   ├── klasifikasi-01.png ... 06.png
│   └── README.md
└── arsip/
    └── pesantren-online-ekosistem-modul.zip
```

## Catatan Penggunaan

- **Resolusi Gambar:** Seluruh infografis utama di folder `gambar/` beresolusi **2720 × 1530 px (rasio 16:9)**, siap digunakan untuk presentasi, proposal, maupun materi halaman publik.
- **Status Klaim:** Daftar modul mengikuti katalog resmi `ModuleRegistrySeeder::CATALOG`. Keberadaan modul pada diagram menjelaskan pemetaan kebutuhan dan arsitektur layanan, bukan jaminan bahwa seluruh modul telah aktif di produksi. Gunakan label *tersedia*, *sedang dikembangkan*, atau *direncanakan* sesuai status verifikasi aktual saat dipublikasikan.
- **Arti Status:** Dalam katalog, `released` berarti modul tersedia untuk diaktifkan sesuai izin dan kesiapan tenant; status ini tidak berarti modul otomatis aktif pada setiap tenant. `development` berarti modul belum boleh dipasarkan sebagai kemampuan produksi umum. Status yang dirujuk paket ini diverifikasi dari `database/seeders/ModuleRegistrySeeder.php` pada 8 Desember 2026.
- **Penamaan Brand:** Gunakan `pesantren.online` pada judul, URL, dan materi resmi. Gunakan "Pesantren Online" hanya jika bentuk nama domain tidak sesuai struktur kalimat.
- **Konsep Design Icon:** Baca "kumpulan_prompt_text_to_image_ikon_pesantren_online.md"
- **Output Asset Generate:** Simpan hasil generate di `docs/ekosistem-pesantren-online/output/`. Ikon pusat berada di `modul/`; ikon lembaga, modul yang relevan, dan unit operasional berada di `nama-lembaga/<nama-lembaga>/`. Gunakan nama file lowercase dengan tanda hubung, format `.png`, dan jangan memindahkan asset ke `public/` atau menganggapnya siap produksi sebelum ditinjau.
- **Status Asset:** PNG di `output/` adalah asset eksplorasi raster yang dibuat dari master style yang sama. Contact sheet dipertahankan sebagai referensi batch; ikon individual adalah asset yang dipakai untuk pemetaan folder. Semua asset tetap memerlukan review brand dan vector trace sebelum masuk UI produksi.
- **Pemetaan Lembaga:** Daftar modul per lembaga di `output/<nama-lembaga>/modul/` diturunkan dari `data/pemetaan-modul-lembaga.csv`, bukan dari asumsi bahwa semua 22 modul aktif pada setiap lembaga.
- **Unit Operasional:** Ikon unit tambahan ditempatkan di `output/<nama-lembaga>/unit-operasional/` sesuai kecocokan kebutuhan lembaga. Jumlah ikon dapat berbeda antar lembaga; file yang sebelumnya dirapikan manual di folder lembaga tetap dipertahankan.
