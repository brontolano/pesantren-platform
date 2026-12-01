# Peta kode v2 dengan Graphify

Graphify dipakai untuk menelusuri hubungan antarkomponen v2. Peta ini membantu pemeriksaan arsitektur, tetapi bukan bukti bahwa fitur lulus uji atau siap dirilis.

## Cakupan

Graph gabungan hanya memuat dua bagian berikut:

- `apps/platform-v2`: aplikasi Laravel, rute, konfigurasi, migrasi, dan tes.
- `packages/pesantren-design-system`: paket komponen dan integrasi antarmukanya.

Folder dependensi dan hasil kompilasi dikecualikan lewat `.graphifyignore` di tiap bagian. Gunakan `--no-gitignore` agar Graphify tidak membaca berkas pengecualian global Git di komputer pengembang; aturan `.graphifyignore` tetap berlaku. Berkas `.env` yang ditandai sensitif dilewati oleh Graphify.

Graph lama pada `graphify-out/graph.json` mencakup modul legacy dalam checkout ini. Jangan gunakan graph tersebut untuk menyimpulkan arsitektur v2.

## Membuat ulang

Jalankan dari akar `pesantren-online-v2` di PowerShell:

```powershell
graphify extract apps/platform-v2 --code-only --no-cluster --no-gitignore --out graphify-out/v2-app
graphify extract packages/pesantren-design-system --code-only --no-cluster --no-gitignore --out graphify-out/v2-design-system
graphify merge-graphs graphify-out/v2-app/graphify-out/graph.json graphify-out/v2-design-system/graphify-out/graph.json --out graphify-out/v2-scoped/graph.json
graphify cluster-only graphify-out/v2-scoped --graph graphify-out/v2-scoped/graph.json --no-viz --no-label --backend=none
```

Graph gabungan tersimpan di `graphify-out/v2-scoped/graph.json`. Laporan klaster ada di `graphify-out/v2-scoped/graphify-out/GRAPH_REPORT.md`. Seluruh hasil tersebut berada di folder yang diabaikan Git dan dapat dibuat ulang dari source.

## Hasil dan batas pembacaan

Pembuatan ulang 30 November 2026 memproses 206 berkas kode aplikasi dan 15 berkas kode paket. Graph gabungan memuat 1.229 node dan 2.888 tautan setelah penggabungan; tahap klaster menghasilkan 146 komunitas dan graph berisi 2.844 sisi. Hasil ekstraksi tetap tidak mencakup simbol dari templat Blade maupun stylesheet CSS.

Ekstraksi memakai `--code-only`. Karena itu dokumen panduan, stylesheet CSS, dan sejumlah templat Blade tidak dibaca sebagai relasi semantik. Beberapa templat tercatat sebagai berkas tanpa simbol. Gunakan pembacaan source dan dokumentasi secara langsung untuk menilai tampilan UI, aturan bisnis, keamanan, atau kelengkapan produk.
