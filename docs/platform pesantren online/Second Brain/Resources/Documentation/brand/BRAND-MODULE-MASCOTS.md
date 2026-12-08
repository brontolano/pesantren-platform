# Mascot modul pesantren.online

## Sumber katalog

Jumlah mascot mengikuti `ModuleRegistrySeeder::CATALOG`, bukan daftar halaman marketing. Saat ini ada 22 modul:

`core__, `kesantrian__, `keuangan__, `notifikasi__, `cms__, `ppdb__, `portal_wali__, `ledger__, `pajak__, `payroll__, `pembiayaan__, `pengadaan__, `akademik__, `asrama__, `tahfidz__, `kesehatan__, `kegiatan__, `mutu__, `crm__, `koperasi__, `file_storage__, dan `ai__.

## Struktur aset

- Sumber generator: `tools/generate-module-mascots.php`
- Renderer PNG: `tools/render-module-mascots.py`
- Aset produksi: `public/assets/brand/icons/modules/`
- Manifest: `public/assets/brand/icons/modules/manifest.json`
- PNG per modul: `public/assets/brand/icons/modules/<key>.png`
- Referensi gaya UGC: `brand-assets/ikon-tematik-pesantren-online-300/ugc-style-reference.png`

## Aturan visual

Mascot berbagi rangka yang sama agar terbaca sebagai satu keluarga brand. Simbol tengah membedakan fungsi modul. Garis memakai Deep Teal, bidang utama memakai Mist atau Warm Ivory, dan aksen memakai Emerald serta Knowledge Gold. Tidak ada mascot yang menggambar masjid literal.

## Reuse dan perubahan

Mascot mengikuti keluarga visual pesantren.online: crest hijau-teal, outline tebal, aksen emas, ekspresi ramah, dan prop yang menjelaskan fungsi modul. Sheet sumber tersimpan di `public/assets/brand/icons/modules/ugc-reference.png`; potongan per modul dibuat oleh `tools/crop-module-mascot-sheet.py`.

Gunakan key registry sebagai nama file. Halaman brand dan kartu modul memakai PNG sebagai format tampilan resmi karena hasil mascot lebih rapi pada raster yang sudah diekspor. SVG tetap disimpan sebagai sumber generator internal, tetapi tidak ditampilkan sebagai format mascot di halaman brand. Jika katalog modul berubah, jalankan generator dan renderer, lalu perbarui manifest serta halaman `/brand`.

Perubahan ini berkaitan dengan MOD-01 sampai MOD-04. Ikon menjelaskan fungsi dan identitas modul. Ikon tidak mengubah status aktivasi, dependensi, izin, atau isolasi tenant. Penggunaan mascot lintas pesantren tetap mengikuti identitas tenant dan hak akses yang berlaku.
