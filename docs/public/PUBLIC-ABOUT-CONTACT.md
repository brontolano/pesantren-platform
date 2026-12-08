# Halaman Tentang dan Kontak

## Rute publik

- `/tentang` memakai `resources/views/public/about.blade.php`.
- `/kontak` memakai `resources/views/public/contact.blade.php`.
- Footer dan header memakai route bernama `public.about` dan `public.contact` agar tautan tidak bergantung pada path hard-coded.

## Kontak dan peta

Kanal resmi yang ditampilkan adalah `admin@brontolano.com` dan WhatsApp `+62 855-7271-197`. Halaman kontak menampilkan embed Google Maps yang ringan (lazy-loaded) serta tautan sumber lokasi yang diberikan pemilik produk: `https://share.google/Z2tWZIdp6XLGVYUVR`.

Jika lokasi bisnis berubah, perbarui URL iframe dan tautan sumber secara bersamaan. Jangan menambahkan alamat atau koordinat yang belum dikonfirmasi.

## Aksesibilitas

Ikon Tabler selalu dekoratif (`aria-hidden="true"`), judul peta memiliki `title`, dan tautan eksternal membuka tab baru dengan `rel="noopener"`.
