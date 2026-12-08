# Ikon Ekosistem pesantren.online

Hasil generate awal berdasarkan [kumpulan prompt ikon](../kumpulan_prompt_text_to_image_ikon_pesantren_online.md).

## Lembar ikon

| File | Isi |
|---|---|
| `ikon-modul-01-16.png` | Modul `core` sampai `kegiatan` sesuai urutan prompt modul 1–16 |
| `ikon-modul-17-22-segmen-01-09.png` | Modul `ledger` sampai `koperasi`, lalu 9 segmen lembaga |
| `ikon-klasifikasi-unit-01-15.png` | 6 klasifikasi operasional, lalu 9 unit operasional |

Setiap file adalah contact sheet 4×4 dengan satu ikon per tile. Asset ini merupakan hasil eksplorasi visual raster PNG; sebelum digunakan di produksi, lakukan peninjauan brand, pemotongan tile, penghapusan latar bila diperlukan, dan vector trace sesuai kebutuhan UI.

## Ikon individual

- `modul/` berisi 22 file PNG, satu per modul.
- `<nama-lembaga>/ikon-lembaga.png` berisi ikon lembaga.
- `<nama-lembaga>/modul/` berisi salinan ikon modul yang relevan sesuai `data/pemetaan-modul-lembaga.csv`.
- `<nama-lembaga>/unit-operasional/` berisi ikon unit operasional untuk setiap lembaga.
- `klasifikasi-01.png` sampai `klasifikasi-06.png` berisi ikon enam klasifikasi operasional.

Sembilan folder lembaga yang tersedia langsung di bawah `output/`: `pesantren`, `madrasah-sekolah`, `yayasan-lazis`, `majelis-taklim-komunitas`, `kbihu`, `dkm-masjid`, `rumah-tahfidz-tpq`, `panti-asuhan-lksa`, dan `nazhir-wakaf-bmt`.

## Inventaris terakhir

- 22 ikon modul pusat.
- 9 ikon lembaga.
- 151 salinan ikon modul sesuai kebutuhan lembaga.
- 53 ikon unit operasional terkurasi per lembaga.
- 6 ikon klasifikasi.
- 3 contact sheet referensi batch.

## Pembaruan terakhir

Ikon unit operasional tambahan telah ditempatkan di `<nama-lembaga>/unit-operasional/` berdasarkan kecocokan kebutuhan tiap lembaga. Jumlahnya sengaja berbeda per lembaga agar tidak menyiratkan bahwa setiap lembaga memakai seluruh unit.

| Lembaga | Ikon unit |
|---|---:|
| `pesantren` | 9 |
| `madrasah-sekolah` | 8 |
| `panti-asuhan-lksa` | 7 |
| `dkm-masjid`, `kbihu`, `nazhir-wakaf-bmt`, `yayasan-lazis` | 5 masing-masing |
| `rumah-tahfidz-tpq` | 5 |
| `majelis-taklim-komunitas` | 4 |

File ikon unit yang sebelumnya dirapikan manual langsung di folder lembaga dipertahankan. Folder `unit-operasional/` menjadi lokasi kanonis untuk tambahan dan pemakaian terstruktur berikutnya.

## Catatan

- Ikon `file_storage` tetap diberi label status `development` pada dokumentasi produk; visualnya bukan klaim bahwa modul tersebut sudah tersedia di produksi.
- Tidak ada teks atau watermark yang sengaja ditambahkan ke ikon.
- Jangan menganggap gambar ini sebagai sumber otorisasi, aktivasi tenant, atau status modul runtime.
- Untuk kebutuhan tampilan web, 22 ikon modul ini dicerminkan ke `public/assets/brand/icons/ekosistem/modules/`. Folder publik tersebut adalah salinan delivery untuk browser; sumber desain tetap berada di paket output ini.
