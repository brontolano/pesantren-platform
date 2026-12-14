# Rencana dashboard pusat Pesantren.online — /platform

Draf untuk tinjauan pemilik produk · 10 Desember 2026

## 1. Tujuan dan batas rancangan

Saat membuka `/platform`, petugas pusat harus bisa menjawab tiga pertanyaan: mitra mana yang membutuhkan perhatian, apa dampaknya, dan ke mana petugas perlu masuk untuk menanganinya. Beranda menyediakan ringkasan dan jalan masuk. Pekerjaan seperti menerima lembaga, membalas chat, atau mengatur tanggal kunjungan berlangsung di halaman detail.

Ini rancangan baru untuk ruang kerja pusat dalam proyek Pesantren.online yang sama. Dokumen ini merangkum keputusan desain dan usulan urutan kerja. Status implementasi, isi halaman website resmi, serta penyelarasan dengan PRD dan desain frontend akan diperiksa setelah tinjauan ini. Rujukan awal untuk penelusuran kebutuhan: TEN-01/TEN-03/TEN-05 (mitra dan domain), WFL-01/WFL-03 (pengajuan dan undangan), SUP-01–SUP-05 (dukungan), COM-01–COM-04 (komunikasi). Usulan baru di bawah perlu pemetaan tersendiri saat penyusunan PRD.

## 2. Beranda /platform

Urutan baca berikut diusulkan untuk layar desktop. Pada ponsel, pertahankan urutan prioritas yang sama dan pastikan nama mitra serta dampak tertinggi tetap mudah dibaca.

| Posisi | Isi yang dilihat petugas | Saat dibuka |
|---|---|---|
| Atas | Delapan ikon sesuai urutan: **Mitra, Pendaftaran, Domain & Website, Tiket Sistem, Pendampingan, Server, AI, Log Gangguan** | Buka modul terkait. |
| Ringkasan pekerjaan | Empat angka pendaftaran: Baru, Diproses, Diterima, Ditolak. Tiga angka pendampingan: Menunggu Dihubungi, Koordinasi, Terjadwal. | Setiap angka membuka daftar dengan filter status yang dipilih. |
| Tepat di atas tabel mitra | Peringatan gangguan kritis yang masih berlangsung. | Buka detail gangguan dan cakupan layanan terdampak. |
| Tabel kondisi semua mitra | Satu baris per mitra. Tampilkan nama dan seluruh kendala aktif beserta dampaknya, dikelompokkan dalam Domain & Website, Tiket Sistem, dan Pendampingan. | Klik kendala membuka panel samping baca-saja. Tabel tetap terlihat. Perubahan status dilakukan dari Detail Mitra sesuai alur modulnya. |
| Agenda | Kalender kunjungan pekan berjalan (Senin–Minggu), pilihan tampilan Bulan, serta pengingat pemeliharaan sejak diumumkan. Kunjungan terdekat memuat tanggal, identitas mitra, lokasi, arah Google Maps, petugas dan kontak Superadmin Mitra. | Klik kunjungan membuka detail kunjungan. Jadwal yang berlalu atau dibatalkan tetap tercatat. |
| Kondisi teknis | Kesehatan aplikasi, CPU, RAM, database, antrean, storage total dan per mitra. Akun online adalah akun unik pusat dan seluruh mitra yang aktif dalam 5 menit terakhir. | Buka Server untuk rincian. Tiga grafik terpisah untuk kunjungan situs publik, permintaan aplikasi, dan bandwidth; bawaan 24 jam, pilihan 7 dan 30 hari. |
| AI dan gangguan | Kesehatan AI, grafik token per mitra dengan pemisahan AI pusat dan mandiri, serta gangguan yang masih berlangsung. | Detail AI untuk penggunaan dan pengetahuan. Gangguan pulih masuk riwayat Log Gangguan. |

**Aturan tabel.** Urutkan mitra menurut kendala aktif dengan dampak tertinggi di antara ketiga kategori: Kritis, Tinggi, Sedang, Rendah. Jika sama, urut menurut nama. Mitra tanpa kendala aktif tampil sesudahnya menurut abjad. Tampilkan waktu pemeriksaan terakhir; usulan tampilan untuk data yang belum tersedia adalah “Belum ada data”, agar petugas bisa membedakannya dari kondisi sehat.

## 3. Rancangan menu dan modul

Sidebar menyediakan akses ke Beranda dan modul berikut. Customer Service serta Pusat Notifikasi bisa dibuka langsung dari sidebar. Delapan pintasan beranda tetap seperti pada bagian 2.

| Menu | Halaman dan pekerjaan utama |
|---|---|
| Mitra | Direktori dengan kolom Nama Mitra, Status, Domain, Kendala Aktif, Kunjungan Terdekat, dan Detail. Detail memiliki tab Informasi, Lokasi, serta Kendala & Kunjungan. Tampilkan modul aktif dan tanggal aktivasinya untuk dilihat tim pusat. Kendala aktif tampil lebih dulu; pekerjaan selesai dapat dibuka lewat Lihat Riwayat. |
| Pendaftaran | Antrean dan detail pengajuan. Cari berdasarkan lembaga, kontak, email, atau WhatsApp. Urutkan berdasarkan tanggal, status, lokasi, jenis atau nama lembaga. Petugas bisa membuka telepon, email, dan WhatsApp dari detail. |
| Domain & Website | Status DNS, masa berlaku HTTPS, akses situs, waktu respons, laporan manual petugas, tautan sementara, dan riwayat pemulihan per mitra. |
| Tiket Sistem | Tiket dari pengguna, petugas, pemantauan otomatis, atau tindak lanjut kunjungan. Detail menyatukan tingkat dampak, penanggung jawab, bukti pemeriksaan, perubahan status, dan riwayat gangguan berulang. |
| Pendampingan | Permintaan kunjungan untuk dukungan teknis, workshop, atau tutor. Tim pusat mengatur kalender, petugas, laporan, serta pengajuan yang masih memerlukan kunjungan lagi. |
| Server | Kondisi layanan dan grafik sebagaimana dirinci di beranda, termasuk penggunaan storage per mitra. Gunakan ukuran layanan yang benar-benar terukur. |
| AI | Kesehatan penyedia, penggunaan token, pengaturan URL/model/API key, sumber pengetahuan serta persetujuan usulan pengetahuan. Akses dibatasi menurut lingkup pusat atau mitra. |
| Log Gangguan | Gangguan aktif dan riwayat pulih, layanan serta mitra terdampak, waktu mulai, bukti pemulihan, dan tiket terkait. |
| Customer Service | Antrean percakapan dengan waktu tunggu terlama di atas. Petugas membaca konteks yang diizinkan, mengambil alih chat, membalas, dan menyerahkannya kembali ke AI. |
| Pusat Notifikasi | Dua halaman: **Jadwal Pemeliharaan** untuk jadwal, cakupan dan pemberitahuan perubahan/pemulihan; **Pesan Broadcast** untuk memilih audiens, kanal, pratinjau, konfirmasi dan pengiriman. |

## 4. Alur yang menyambungkan halaman

### Dari website resmi ke mitra aktif

1. Calon mitra bisa bertanya sebagai tamu, lalu membuka formulir melalui **Daftar lembaga**. Formulir meminta nama dan jenis lembaga, nama kontak, email, WhatsApp, lokasi, kebutuhan utama, dan kata sandi. Alamat lengkap wajib. Lokasi dapat ditentukan dari alamat, GPS satu kali, atau pin manual.
2. Setelah daftar, pengguna langsung dapat berlatih di demo bersama. Banner tetap menjelaskan reset setiap pukul 00.00 WIB. Status pendaftaran dan perbaikan pengajuan ada di Profil.
3. Pengajuan masuk **Baru**. Klik **Mulai pemeriksaan** mengubahnya menjadi **Diproses**. Nama petugas aktif dan riwayat pengambilalihan hanya terlihat di pusat. Kecocokan email, WhatsApp, atau domain ditandai untuk konfirmasi manual.
4. **Ditolak** memerlukan alasan yang dikirim lewat email. Pengajuan ulang memakai data sebelumnya dan kembali **Baru**, berlabel **Pengajuan ulang**. Detail membandingkan hanya kolom yang berubah dengan pengajuan terakhir yang ditolak. Versi sebelumnya tetap dapat dibuka.
5. **Diterima** membuat mitra **Terdaftar** dan mengirim tautan aktivasi ke email. Tautan berlaku satu minggu; pengiriman ulang membatalkan tautan lama. Catat waktu dan pemicu pengiriman serta waktu aktivasi. Jika email gagal, petugas mengonfirmasi alamat pengganti sebelum mengirim ulang. Pendaftar juga dapat meminta tautan pengganti sendiri setelah kedaluwarsa.
6. Klik aktivasi mengubah mitra menjadi **Aktif**. Akun pendaftar menjadi Superadmin Mitra dengan ruang kerja bersih, pemilihan modul mandiri, serta panduan interaktif yang bisa dilewati dan dilanjutkan. Progres panduan tersimpan di mitra.

**Kontrol setelah aktivasi.** Pusat mengatur status secara manual dengan catatan petugas, waktu, dan alasan. Mitra **Ditangguhkan** dapat login dan memakai layanan pilihan pusat, tanpa pemberitahuan pembatasan. Mitra **Nonaktif** masih bisa menjelajah dalam mode baca dengan peringatan utama dan banner. Unduhan seluruh data milik lembaga tetap tersedia sesuai izin pengguna, termasuk Excel/CSV untuk tabel dan PDF untuk laporan. Catat pengunduh, waktu, serta data yang diunduh.

### Dari gangguan ke pemulihan

- Periksa domain setiap 5 menit. DNS salah arah atau HTTPS kedaluwarsa langsung menjadi gangguan. Situs tidak dapat diakses masuk pemantauan dan menjadi gangguan aktif setelah 24 jam berturut-turut. Tiga respons berturut-turut di atas 3 detik menandai situs lambat; dua respons berurutan maksimal 3 detik mengembalikannya ke Normal.
- Peringatkan masa berlaku HTTPS pada H-30, H-7 dan H-1. Pengingat perpanjangan nama domain mengikuti tanggal kedaluwarsa registrasi jika tersedia. Jika memenuhi kondisi pengalihan, arahkan tautan platform ke subdomain mitra yang sehat dan beri tahu semua pihak terdampak. Kembalikan ke domain khusus setelah DNS, HTTPS dan akses situs kembali terverifikasi. Akses langsung ke domain dengan sertifikat rusak tetap dapat tertahan di browser.
- Pemeriksaan berulang menambah bukti ke tiket aktif yang sama. Tiket otomatis ditutup setelah dua hasil normal berturut-turut untuk komponen yang bermasalah. Jika masalah yang sama muncul kembali, buka tiket lama agar riwayat tetap utuh.

### Dari permintaan kunjungan ke laporan

- Admin mitra mengajukan jenis kunjungan dan uraian kebutuhan. Lokasi dan kontak Superadmin Mitra berasal dari profil. Tim pusat juga dapat mencatat permintaan atas nama mitra. Pengajuan menunggu dihubungi, lalu masuk Koordinasi. Tim pusat mencocokkan tanggal dengan Superadmin lewat WhatsApp dan mengonfirmasi jadwal di modul.
- Kapasitas satu kunjungan per hari. Beberapa kebutuhan mitra yang sama dapat digabung. Saat menjadwalkan ulang, tanggal lama tetap terisi sampai tanggal pengganti dikonfirmasi. Pembatalan yang dicatat membebaskan tanggal tersebut. Mitra dapat membatalkan saat menunggu dihubungi; mulai Koordinasi, pembatalan dilakukan pusat. Simpan pelaku, waktu dan alasan.
- Admin mitra melihat kalender lembaganya, timeline dan laporan. Kirim notifikasi jadwal, perubahan, pembatalan, dan pengingat H-1 melalui kotak masuk serta WhatsApp. Laporan tim pusat berisi tujuan, kegiatan, hasil tiap kebutuhan, tindak lanjut dan dokumentasi. Satu laporan dapat dibuka dari setiap pengajuan terkait.
- Petugas pusat menutup tiap pengajuan secara manual setelah laporan terakhir tersimpan dan kunjungan lanjutan tidak diperlukan. Tombol **Buat Tiket Support** meneruskan tindak lanjut teknis. Tiket tetap dapat dilacak sesudah pengajuan ditutup. Kirim tautan laporan terakhir, riwayat pengajuan dan tiket terkait ke Superadmin Mitra.

### Dari pengunjung website ke Customer Service

- Maskot baru Live Chat AI tampil di pojok kanan bawah situs resmi dan modul demo. Sapaan tampil sekali per perangkat. Chat terbuka saat diklik dan punya halaman penuh. Pertahankan percakapan di situs, formulir dan demo; setelah pendaftaran, tautkan riwayat tamu ke akun.
- AI publik menjelaskan manfaat, merekomendasikan modul dan membantu pendaftaran dari pengetahuan resmi platform. Pertanyaan yang belum terjawab atau tombol **Hubungi petugas** membuka antrean pusat. Pengunjung boleh menambah pesan atau melanjutkan dengan AI. Setelah satu jam tanpa pengambilalihan, sampaikan permohonan maaf dan aktifkan AI kembali; pertanyaan tetap di antrean.
- Saat petugas menekan **Ambil alih chat**, tampilkan **Sedang dilayani petugas** dan hentikan balasan AI sampai petugas menekan **Kembalikan ke AI**. Bubble menampilkan jumlah pesan belum dibaca.
- Sambungan ke mitra aktif: menu mitra membuka chat penuh dengan pengetahuan platform dan pengetahuan internal sesuai izin. Pertanyaan internal masuk ke admin mitra, sedangkan pusat hanya menerima pertanyaan platform dan konteks yang relevan. Chat di situs publik lembaga awalnya nonaktif. Superadmin Mitra memilih materi publik dan mengaktifkannya sendiri.

### Pengetahuan AI dan pemberitahuan

- AI pusat siap dipakai mitra, dengan pilihan konfigurasi mandiri. Jika penyedia mandiri gagal, hentikan sementara dan tawarkan AI pusat. Pengetahuan, percakapan, file dan indeks mitra harus tetap terisolasi. Pengetahuan hasil pembelajaran dari chat memerlukan persetujuan admin pemilik lingkup. Materi unggahan awalnya internal; penggunaan publik dipilih tersendiri. Asisten belajar, asisten kerja dan otomatisasi menjadi arah berikutnya.
- Pemeliharaan pusat menyebut layanan terdampak; untuk jadwal khusus mitra, hanya pengguna layanan terdampak pada mitra tersebut yang diberi tahu. Kirim saat diumumkan, 24 jam dan 1 jam sebelumnya, saat jadwal berubah/dibatalkan, serta setelah layanan pulih. Operator memilih kanal; bawaan kotak masuk dan WhatsApp.
- Broadcast pusat dapat menjangkau semua atau sebagian mitra. Admin mitra hanya menjangkau pengguna lembaganya. Nomor WhatsApp manual berlaku sekali setelah konfirmasi keanggotaan dan kesediaan penerima. Semua broadcast memerlukan pratinjau dan konfirmasi serta mendukung push ke perangkat yang mengizinkan.

## 5. Usulan urutan pembangunan untuk direview

| Irisan | Hasil yang dapat diperiksa pemilik produk |
|---|---|
| 1. Beranda dan Detail Mitra | Petugas menemukan kasus paling berdampak, membuka panel samping, lalu menelusuri mitra. Uji kondisi sehat, gangguan, data kosong, dan data belum terukur. |
| 2. Pendaftaran hingga aktivasi | Satu lembaga uji mendaftar dari situs, masuk demo, diperiksa, lalu mengaktifkan ruang kerja bersih melalui email. |
| 3. Domain, Tiket, Server dan Log Gangguan | Satu gangguan terukur muncul di beranda, memiliki bukti, lalu masuk riwayat setelah pulih. |
| 4. Pendampingan dan Pusat Notifikasi | Satu permintaan berjalan hingga laporan dan tiket lanjutan. Jadwal pemeliharaan serta broadcast mencapai audiens yang dipilih. |
| 5. AI dan Customer Service | Satu percakapan tamu berpindah dari AI ke petugas dan kembali lagi. Tinjau tampilan maskot, antrean dan batas pengetahuan sebelum perluasan ke mitra. |

**Yang diminta untuk review sekarang:** susunan beranda, posisi menu, batas pekerjaan tiap modul, dan urutan irisan. Sesudah disetujui, susun PRD dengan mencocokkan keputusan ini terhadap PRD terbaru, kondisi kode dan produksi yang terverifikasi, serta rancangan desain frontend, konten, halaman dan fitur website resmi. Catat perbedaan sebagai keputusan terbuka sebelum menetapkan prioritas rilis.
