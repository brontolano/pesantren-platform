# Mascot modul pesantren.online

Folder ini menyimpan mascot reusable untuk 22 modul pada `database/seeders/ModuleRegistrySeeder.php`.

Setiap modul memiliki PNG tampilan dengan nama yang sama:

- `<key>.png` sebagai ekspor transparan 256 × 256.

`manifest.json` adalah katalog sumber yang memuat key, label, jalur SVG internal, dan simbol pembeda.

Semua mascot memakai kerangka visual yang sama, yaitu lengkung pesantren, buku terbuka, node terhubung, Emerald, Deep Teal, Gold, dan Mist. Gunakan PNG untuk kartu modul, materi pemasaran, halaman brand, dan aplikasi. Mascot menjelaskan fungsi visual; mascot tidak menentukan status modul atau hak akses.

Jangan mengganti key file agar pemetaan ke registry modul tetap stabil. Tambahkan mascot baru hanya setelah key modul ditambahkan ke katalog registry dan manifest.
