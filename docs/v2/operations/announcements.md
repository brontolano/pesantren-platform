# Pengumuman platform

## Ruang lingkup

COM-01/COM-02 tersedia sebagai kotak masuk dalam aplikasi. Operator yang memiliki izin `communications.manage` dapat memilih semua pesantren berstatus siap atau satu pesantren berdasarkan domain kanonis, mengisi judul/isi/kategori/urgensi dan waktu berlaku, meninjau pratinjau berisi audiens serta perkiraan jumlah tujuan, lalu menyetujui penerbitan secara eksplisit.

Tenant melihat pengumuman untuk semua pesantren atau organisasinya sendiri. Status baca dan arsip disimpan per admin tenant. Informasi mendesak selalu ditampilkan di kotak masuk dan tidak bisa diarsipkan. Pengumuman hanya terlihat dalam rentang `starts_at` sampai `expires_at`; pengumuman yang belum mulai atau sudah kedaluwarsa tidak terlihat.

Pengumuman tidak mengirim email, WhatsApp, SMS, atau push. Status pengiriman eksternal COM-03/COM-04 belum tersedia. Tidak ada SLA atau klaim bahwa pesan eksternal terkirim.

## Pengendalian dan audit

- Hanya peran pemilik platform dan operasional yang memiliki izin membuat/menerbitkan pengumuman pada kebijakan peran saat ini. Peran produk tidak dapat membuka halaman pengelolaan.
- Penerbitan wajib melewati pratinjau yang disimpan pada sesi operator selama maksimal 20 menit, token acak yang sekali pakai, dan kotak konfirmasi tujuan/konten. Penargetan satu organisasi diverifikasi ulang saat pratinjau dan penerbitan.
- Untuk semua audiens, cakupan mencakup organisasi dengan `setup_state=ready`. Pratinjau menyimpan sidik jari daftar tenant; jika himpunan berubah, penerbitan dibatalkan dan pratinjau harus dibuat ulang. Saat diterbitkan, penerima dibekukan di `announcement_recipients`, sehingga tenant yang baru siap setelahnya tidak menerima pesan lama. Jumlah dan cakupan yang tersimpan diverifikasi sebelum transaksi selesai.
- Isi disajikan sebagai teks Blade yang di-escape, bukan HTML. Audit menyimpan audiens, kategori, urgensi, target, jumlah organisasi yang siap, dan waktu; isi pesan tidak disalin ke metadata audit.
- Receipt tenant mengikat `announcement_id`, `organization_id`, dan ID admin yang hanya bermakna di database tenant tersebut. Unique key mencakup ketiganya untuk mencegah tumpang-tindih ID admin antartenant.

## Migrasi dan pemeriksaan

`2026_11_29_000009_create_platform_announcements` menambahkan `platform_announcements`, `announcement_recipients`, dan `announcement_receipts` pada koneksi pusat. Migrasi tersebut diuji pada PostgreSQL test database. Sebelum staging, buat cadangan dan jalankan migrasi hanya setelah lingkungan target diverifikasi.

Acceptance test mencakup pratinjau dan konfirmasi eksplisit, resolusi domain kanonis, audiens tenant, waktu mulai, status baca/arsip per admin, urgensi yang tidak dapat diarsipkan, dan penolakan peran tanpa izin.
