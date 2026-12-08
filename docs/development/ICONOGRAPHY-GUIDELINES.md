# Panduan Iconografi Platform
Dokumen ini menjadi acuan development untuk icon lembaga dan icon navigasi di Pesantren Platform.

## Prinsip tampilan

- Icon harus menyampaikan satu metafora utama dengan bentuk yang sederhana dan mudah dikenali.
- Nama lembaga ditampilkan satu kali saja, di bawah icon, menggunakan teks tebal sebagai penguat konteks.
- Icon tidak diletakkan di dalam kartu putih atau container dekoratif. PNG harus memiliki latar transparan.
- Jangan memotong atau meregangkan aset. Gunakan rasio asli, `height: auto`, dan `object-fit: contain`.
- Set ikon harus konsisten dalam gaya, bobot visual, ukuran, kontras, dan jarak.
- Jangan menambahkan teks, rating, badge, atau drop shadow ke dalam aset icon. Efek platform diterapkan oleh antarmuka bila diperlukan.
- Icon yang berfungsi sebagai kontrol harus memiliki nama atau `aria-label` yang jelas serta target interaksi yang cukup.
- Untuk aset baru, prioritaskan SVG transparan yang responsif. PNG hanya digunakan sebagai fallback atau ketika aset ilustrasi memang bitmap.

## Implementasi showcase lembaga

Showcase di halaman utama memakai satu icon `ikon-lembaga.png` untuk setiap segmen lembaga di:

`public/assets/brand/icons/ekosistem/institutions-transparent/`

Nama lembaga dirender di bawah icon melalui elemen teks. Jangan menambahkan judul kategori kedua di atas icon karena menyebabkan label ganda.

## Referensi desain

- Microsoft — [Panduan desain untuk ikon aplikasi Windows](https://learn.microsoft.com/id-id/windows/apps/design/iconography/app-icon-design): metafora tunggal, siluet jelas, detail minimum, dan penggunaan warna yang terukur.
- Apple — [Icons](https://developer.apple.com/design/human-interface-guidelines/icons): icon harus jelas, mudah dikenali, dan konsisten dengan konteks platform.
- Android — [Spesifikasi desain ikon Google Play](https://developer.android.com/distribute/google-play/resources/icon-design-specifications?hl=id): aset dasar tidak diberi radius atau drop shadow tambahan; platform menangani masking secara dinamis.
- web.dev — [Ikon](https://web.dev/learn/design/icons?hl=id): gunakan SVG untuk skalabilitas, sediakan teks/alt yang bermakna, dan pertahankan aksesibilitas.
- Dribbble — [10 iconography rules](https://dribbble.com/stories/2021/09/15/ui-icon-tips): sederhana, mudah dikenali, scalable, accessible, seragam, dan tidak berlebihan warna.

