# Tiket dukungan tenant

## Ruang lingkup

Fitur ini menutup alur dasar SUP-01/SUP-02. Admin tenant dapat membuat tiket, melihat percakapan tenant-nya, membalas, dan mengunduh lampiran pada tiketnya. Operator berizin dapat memilah antrean, mengatur status/prioritas/penanggung jawab, menulis balasan tenant, menyimpan catatan internal, serta mengunduh lampiran yang terkait.

Belum ada target SLA, eskalasi otomatis, notifikasi email/WhatsApp, pengiriman status per kanal, atau relasi tiket ke insiden. Jangan menjanjikan waktu tanggapan sebelum jam layanan, kapasitas dan kebijakan disepakati.

## Isolasi dan akses

- Tiket, pesan, dan metadata lampiran disimpan di database pusat, tetapi setiap query tenant dibatasi pada `current-organization` yang diverifikasi middleware domain.
- Operator memerlukan `support.tickets.view` untuk antrean/baca dan `support.tickets.manage` untuk membalas serta mengubah status, prioritas, dan penugasan. Peran support memperoleh izin tersebut; pemilik platform memiliki seluruh izin.
- Pesan internal ditandai `is_internal` dan tidak dimuat pada halaman tenant. Unduhan tenant juga memeriksa bahwa pesan lampiran bukan internal.
- Berkas disimpan pada disk `local` di `storage/app/private`, dengan nama acak dan tanpa URL publik. Unduhan memerlukan sesi tenant pada organisasi pemilik tiket atau izin operator. Respons menggunakan `application/octet-stream` dan `nosniff`.
- Jenis yang diterima hanya JPG, PNG, dan PDF; paling banyak tiga berkas per kiriman, maksimal 5 MB per berkas. Nama berkas dibersihkan sebelum ditampilkan. Pesan form melarang data santri dan informasi rahasia.
- Sebelum disimpan, setiap berkas dikirim melalui koneksi jaringan privat ke layanan ClamAV dengan protokol `zINSTREAM`. Hanya respons `OK` yang mengizinkan penyimpanan; hasil terinfeksi ditolak, sedangkan pemindai yang belum dikonfigurasi, tidak tersedia, atau memberi respons tak dikenal menyebabkan unggahan gagal tertutup. Atur `SUPPORT_ATTACHMENT_SCAN_HOST`, `SUPPORT_ATTACHMENT_SCAN_PORT`, dan `SUPPORT_ATTACHMENT_SCAN_TIMEOUT`; jangan arahkan koneksi ini ke host publik.
- Audit mencatat identitas aktor, nomor tiket, perubahan status/prioritas/penugasan, visibilitas pesan dan jumlah lampiran. Isi pesan tidak dimasukkan ke metadata audit.

## Siklus status

`open` → `in_progress` → `waiting_on_tenant` atau `waiting_on_platform` → `resolved` → `closed`.

Pesan tenant mengembalikan tiket ke `waiting_on_platform`; balasan publik operator mengubahnya menjadi `waiting_on_tenant`; catatan internal tidak mengganti status. Pesan tenant pada tiket `resolved` membuka kembali percakapan. Tiket `closed` tidak menerima balasan; tenant membuat tiket baru. Operator dapat mengubah status secara manual untuk koreksi atau tindak lanjut.

## Migrasi dan verifikasi

Migrasi `2026_11_29_000008_create_support_tickets` menambah tiga tabel pada koneksi pusat. Jalankan `php artisan migrate --database=central` sesudah cadangan dan pemeriksaan versi pada lingkungan tujuan. Jangan jalankan migrasi produksi dari sesi pengembangan.

Penerimaan lokal: `scripts/test-local.ps1 tests/Feature/SupportTicketTest.php --no-progress`. Tes meliputi pembuatan tiket, unduhan privat, penolakan akses silang tenant, penyembunyian catatan internal, pengelolaan peran, perubahan status/prioritas/penugasan, penolakan saat pemindai belum tersedia, dan pemeriksaan bahwa lampiran yang ditolak tidak membuat tiket atau berkas.

Sebelum produksi, sediakan ClamAV privat dengan basis data signature yang terpelihara, verifikasi koneksi dan hasil pemindaian bersih/terinfeksi di staging, tetapkan kebijakan retensi/penghapusan dan target SLA, lalu uji pemulihan storage/database. Tanpa konfigurasi ClamAV, unggahan lampiran memang ditolak; formulir tiket tanpa lampiran tetap dapat digunakan.
