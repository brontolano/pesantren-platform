# PRD Pesantren.online — Pengelolaan platform dan lembaga pelanggan

| Atribut | Keterangan |
|---|---|
| Versi dan status | 1.1 · 1 Desember 2026 · Diperbarui dari arahan pemilik; beberapa keputusan operasi masih perlu validasi |
| Pembaca | Pemilik produk, tim desain, pengembang, penguji, keuangan, dukungan dan perwakilan lembaga pilot |
| Dasar | [Dokumentasi produk dan operasional v1.3](https://chatgpt.com/library?file_id=libfile_78f95296733881918d9a877885f01a20&account_id=c103ac7c-faeb-430e-8887-44879c68aeff) |
| Sasaran rilis | Satu tim platform dapat melayani banyak lembaga melalui konsol yang sama. Setiap lembaga dapat mengaktifkan, menggunakan dan mengelola layanan sesuai mandatnya. |

## 1. Masalah dan hasil yang diinginkan

Pengurus perlu memastikan tiga hal setelah mendaftar: siapa yang harus bertindak, layanan mana yang sudah siap, dan ke mana harus meminta bantuan. Operator perlu melihat pelanggan yang tertahan saat penyiapan tanpa membuka data operasional pribadi lembaga. Keuangan perlu menghubungkan transfer rekening dengan lembaga, periode dan pilihan donasinya secara dapat ditelusuri.

Rilis pertama dinilai dari satu perjalanan utuh. Pondok Pesantren Islam Internasional Terpadu Asy-Syifaa Wal Mahmuudiyyah menjadi lembaga pilot. Tahap awal berfokus pada perapian website internal `pesantren.online`, lalu uji CMS pelanggan untuk domain, status layanan, kesehatan website, dan log yang aman. Setiap lembaga menerima ruang kerja terpisah. Kontribusi kepada platform bersifat sukarela dan tidak menentukan akses layanan. PRD ini mendeskripsikan kondisi target; status implementasi ditentukan melalui demonstrasi dan uji penerimaan.

## 2. Pengguna, mandat dan batas produk

| Peran | Keputusan dan tanggung jawab | Tampilan pertama |
|---|---|---|
| Calon pelanggan | Memeriksa cakupan layanan, dasar donasi dan syarat penggunaan, mengajukan lembaga | Landing page dan formulir pendaftaran |
| Operator platform | Memverifikasi mandat, membuka ruang kerja, menyiapkan modul dan kanal | Antrean aktivasi dan profil lembaga |
| Keuangan platform | Mengelola ketentuan donasi, mencocokkan mutasi dan menutup periode. Pemeriksa berbeda menyetujui perubahan rekening atau koreksi terposting | Antrean transfer dan rekonsiliasi |
| Teknisi dan dukungan | Menangani gangguan, notifikasi dan tiket yang ditugaskan | Kondisi layanan dan tiket |
| Penanggung jawab lembaga | Menyetujui ketentuan, menunjuk admin, mengelola layanan, mengajukan klarifikasi atau ekspor | Layanan lembaga saya |
| Staf lembaga | Menjalankan pekerjaan unit yang ditugaskan | Beranda tugas di sistem internal lembaga |
| Wali, siswa, jemaah atau donatur | Menggunakan layanan personal sesuai hubungan yang terverifikasi | Website atau aplikasi lembaga masing-masing |

Satu ruang kerja mewakili satu pelanggan dengan mandat pengelolaan data. Satu yayasan dapat memiliki sejumlah unit. Agregasi antarorganisasi yang memiliki mandat mandiri membutuhkan persetujuan tersendiri. Di tahap pilot, rekap lintas unit dibatasi pada unit dalam satu ruang kerja.

## 3. Peta layar dan alur pengguna

| Permukaan | Navigasi minimum | Tindakan yang menandai keberhasilan |
|---|---|---|
| Halaman publik platform | Solusi, modul dan status ketersediaannya, demo pengurus, Donasi Layanan, panduan, Daftarkan Lembaga, Masuk Pelanggan | Permohonan tercatat satu kali dengan pilihan layanan yang dibawa dari halaman asal |
| Konsol tim platform | Ringkasan, pendaftaran, lembaga, modul dan kanal, donasi, pemberitahuan, monitoring, tiket, tim dan audit | Operator membuka profil lembaga, melihat hambatan dan menyelesaikan tindakan berikutnya |
| Area pelanggan | Layanan saya, unit dan admin, domain, status dan kesehatan website, ringkasan log aman, kontribusi sukarela, pengumuman, bantuan, ekspor | Admin melihat domain dan kondisi layanan sesuai mandat, meninjau log yang telah disaring, lalu memilih **Buka sistem internal** pada kanal aktif |
| Sistem dan portal lembaga | Tugas petugas, layanan anggota, publikasi dan bantuan lembaga | Wali atau jemaah memperoleh layanan dari lembaga yang benar |

**Aktivasi.** Penanggung jawab membaca ketentuan dan mendaftar → operator memeriksa mandat → admin menerima undangan → memilih unit, identitas dan modul → operator menyiapkan kanal → admin memeriksa pratinjau dan menyatakan siap. Jika data kurang, operator mengembalikan permintaan disertai alasan. Jika penyiapan domain gagal, simpan konfigurasi yang berhasil dan beri petugas tindakan lanjutan.

**Dukungan.** Wali menghubungi lembaga melalui portal lembaga. Pengurus menyelesaikan masalah bisnis seperti koreksi catatan. Bila terjadi gangguan teknis, admin mengirim tiket ke platform beserta referensi pekerjaan. Petugas memberi pembaruan, admin memeriksa penyelesaian, dan lembaga memberi kabar kepada wali.

## 4. Syarat fungsional dan penerimaan

P0 menjadi syarat pilot. P1 mengikuti setelah alur dasar lulus. Setiap baris menjadi satu kelompok pekerjaan yang dapat dipecah menjadi cerita pengguna.

| ID | Prioritas | Kebutuhan | Bukti penerimaan |
|---|---|---|---|
| F01 | P0 | Landing page membedakan demo, pendaftaran dan login. Tampilkan cakupan tersedia dan ketentuan donasi | Dari demo dan halaman modul, pengunjung bisa mendaftar. Pilihan dan versi ketentuan tersimpan |
| F02 | P0 | Pendaftaran, pemeriksaan mandat dan undangan admin | Pengiriman ulang menghasilkan satu permohonan. Undangan kedaluwarsa dapat diganti. Riwayat pemeriksa tersedia |
| F03 | P0 | Login, pemulihan, autentikasi multifaktor untuk peran istimewa, keanggotaan per lembaga dan unit | Pengguna dengan dua penugasan memilih konteks. Pencabutan mandat memutus akses terkait dan mempertahankan atribusi historis |
| F04 | P0 | Direktori pelanggan dan ringkasan lembaga | Operator melihat status penyiapan, admin, modul, donasi dan tiket. Admin pelanggan hanya melihat ruang kerja yang dimandatkan |
| F05 | P0 | Aktivasi modul per unit dan kanal, termasuk pemeriksaan ketergantungan | Pengaktifan pada A tidak mengubah B. Modul yang dihentikan memiliki tanggal efektif dan arsip sesuai ketentuan |
| F06 | P0 | Website atau aplikasi lembaga, identitas dan subdomain layanan | Admin dapat meninjau lalu membuka kanal yang benar. Kanal gagal terbit menunjukkan sebab dan pemilik tindak lanjut |
| F07 | P0 | Ketentuan donasi, rekening platform dan bukti persetujuan | Nilai periode lama dapat direkonstruksi sesudah rumus atau rekening berubah. Rekening pengganti diperiksa oleh orang kedua |
| F08 | P0 | Transfer langsung dan verifikasi manual | Pembukuan mengacu ke mutasi bank. Dua petugas yang mencocokkan transfer sama menghasilkan satu penerimaan dan satu bukti |
| F09 | P0 | Notifikasi kepada pelanggan per lembaga atau modul | Petugas memeriksa audiens sebelum mengirim. Pengiriman ulang hanya menyasar kegagalan yang relevan |
| F10 | P0 | Monitoring, tiket dan akses bantuan sementara | Gangguan ditautkan ke lembaga dan kanal. Tiket mencatat pemilik, status dan pembaruan. Izin mengakses isi data berakhir sesuai waktu |
| F11 | P0 | Siklus jadwal, presensi dan rekap | Perubahan satu sesi tidak mengubah seri. Petugas mencatat dari HP. Rekap memisahkan sesi batal dari absensi yang belum diisi |
| F12 | P0 | Ekspor, cadangan, pemulihan dan penutupan | Ekspor satu lembaga bisa dibuka. Jumlah catatan dan lampiran cocok. Simulasi pemulihan menjaga data lembaga kedua |
| F13 | P1 | Domain sendiri, templat aktivasi per profil dan analitik penggunaan | Kepemilikan domain diperiksa, kanal dapat ditinjau sebelum alih alamat. Analitik memakai data seminimal mungkin |
| F14 | P0 | CMS pelanggan untuk domain, status layanan, kesehatan teknis website/ruang kerja dan ringkasan log sistem/website yang sudah disaring | Pengguna hanya melihat ruang kerja yang dimandatkan. Log tidak memuat kata sandi, token, data santri, atau isi privat; akses tercatat di audit. Pemeriksaan menyebut sumber dan waktu; kesehatan database tidak boleh disebut pemeriksaan ketersediaan website. Domain baru diubah melalui alur terkontrol dengan verifikasi kepemilikan |

## 5. Aturan donasi dan verifikasi rekening

Kontribusi kepada Pesantren.online bersifat sukarela. Tidak ada nominal kontribusi yang menjadi syarat layanan, dan layanan tetap berjalan meski lembaga tidak berkontribusi. Dana sukarela ditujukan untuk menunjang infrastruktur, sumber daya manusia, dan kebutuhan pengembangan Pesantren.online. Penerima resmi, pemilik tata kelola/komplain, ketentuan publik, bukti penerimaan, pengembalian, serta rekening masih harus ditetapkan sebelum informasi rekening atau permintaan kontribusi diterbitkan. Donasi sosial milik lembaga merupakan alur terpisah dengan rekening dan pembukuannya sendiri.

1. **Konfigurasi.** Keuangan menetapkan nominal atau rumus, satuan, periode, jatuh tempo, masa tenggang, cakupan layanan dan tanggal berlaku. Simpan versi ketentuan serta waktu persetujuan pelanggan. Pemeriksa kedua menyetujui penambahan dan perubahan rekening resmi.
2. **Permintaan.** Terbitkan referensi unik per kewajiban lembaga dan periode. Simpan salinan nominal serta rekening saat diterbitkan. Admin dapat memilih tambahan sukarela dan melihat rincian sebelum transfer. Bila rekening ditutup, tarik instruksi lama, terbitkan pengganti, dan beri tahu pelanggan.
3. **Konfirmasi.** Lembaga memasukkan referensi, tanggal, nama pengirim, jumlah dan bukti privat. Layar menampilkan “Menunggu verifikasi”. Saldo baru berubah setelah pemeriksaan mutasi.
4. **Pencocokan.** Petugas mencocokkan baris mutasi, rekening tujuan, jumlah, tanggal dan alokasi. Bukti tak cocok masuk “Perlu klarifikasi”. Jika cocok, pembukuan, alokasi dan nomor bukti disimpan sebagai satu transaksi. Kegagalan kirim pemberitahuan dapat diulang tanpa membukukan ulang.
5. **Penyesuaian.** Cicilan mengurangi saldo wajib sebesar bagian yang terverifikasi. Kelebihan tanpa instruksi pemberi masuk saldo belum teralokasi. Pembalikan atau pengembalian memuat alasan, kaitan ke transaksi asal dan pemeriksa lain. Perbedaan mutasi dan buku ditampilkan saat tutup periode.
6. **Kontribusi sukarela.** Lembaga dapat memilih memberi kontribusi atau tidak. Tidak memberi kontribusi tidak mengubah akses, cakupan, atau keberlanjutan layanan. Jangan tampilkan tagihan wajib, denda, atau pemutusan akses karena kontribusi yang tidak diberikan.

**Contoh uji sintetis.** Kewajiban Rp200.000, sukarela dipilih Rp0, transfer Rp250.000. Setelah diverifikasi, Rp200.000 melunasi kewajiban dan Rp50.000 menunggu arahan lembaga. Jika transfer pertama hanya Rp75.000, sisa wajib Rp125.000. Jika sejak awal pemberi memilih sukarela Rp50.000 dan mentransfer Rp250.000, bukti menampilkan dua komponen. Angka ini khusus pengujian.

## 6. Data, privasi dan ketahanan layanan

| Kelompok data | Informasi yang harus dapat ditelusuri |
|---|---|
| Organisasi dan akses | Lembaga, unit, pengguna, keanggotaan, peran, mandat, tanggal aktif dan pencabutan |
| Penyediaan layanan | Permohonan, status pemeriksaan, versi kesepakatan, modul, konfigurasi per unit, kanal, domain, pelaksana dan waktu aktivasi |
| Donasi platform | Versi aturan, bukti persetujuan, rekening berversi, permintaan, konfirmasi, identitas baris mutasi, alokasi, bukti dan pembalikan |
| Operasi | ID tiket, dampak, penerima pemberitahuan, hasil pengiriman, persetujuan akses dukungan, jejak ekspor dan bukti pemulihan |

Lingkup lembaga diperiksa di server pada daftar, pencarian, detail, berkas, ekspor, laporan dan pekerjaan latar. Audit menyimpan pelaku, waktu, objek, tindakan dan alasan koreksi. CMS pelanggan menampilkan hanya status dan kesehatan teknis minimum serta log sistem/website yang telah disaring; rahasia, isi data santri, dan konten privat tidak boleh tampil. Pemeriksaan teknis menyebut waktu pemeriksaan dan tidak diklaim sebagai pemantauan kontinu kecuali benar-benar aktif. Lampiran kontribusi dan data privat hanya tersedia bagi petugas berwenang.

Di HP, status draf, pengiriman dan penerimaan server dapat dibedakan. Kirim ulang karena koneksi terputus menggunakan referensi operasi yang sama. Uji formulir pada ukuran layar dan jaringan yang dipakai petugas pilot, termasuk skenario berkas gagal terunggah. Data lembaga direncanakan dihapus satu tahun setelah layanan/langganan berakhir; mekanisme penghapusan data utama dan salinan backup perlu dibangun, diaudit, serta diuji sebelum janji ini dipublikasikan sebagai kemampuan otomatis. Pemilik meminta penanganan gangguan dalam 1–2 jam saat operasi stabil dan pemeliharaan terencana maksimal satu hari kerja. Ini adalah target pemilik, bukan SLA yang sudah dibuktikan. Nilai RPO—berapa banyak perubahan terbaru yang masih mungkin hilang—tetap TBD. Backup per lembaga, restore, dan rollback harus diuji untuk mengurangi risiko kehilangan data dan menjaga isolasi.

## 7. Tahapan dan dependensi

| Tahap | Keluaran yang diterima | Penanggung jawab persetujuan |
|---|---|---|
| A — Fondasi | F01–F04. Dua lembaga sintetis, mandat dan login berfungsi. Hasil pengujian isolasi tersedia | Pemilik produk dan penguji |
| B — Layanan pertama | F05, F06, F09–F11. Pengurus menerbitkan jadwal, petugas mencatat dan admin menerima rekap. Tiket bisa ditutup serta dibuka kembali | Admin pilot dan tim operasi |
| C — Donasi dan operasi | F07, F08, F12. Rekening terverifikasi, SOP mutasi, ekspor dan simulasi pulih lulus | Keuangan, pemeriksa dan operasi |
| D — Pilot terbatas | Semua P0 lulus, petugas dilatih, kontak dukungan aktif, kendala tercatat | Pemilik produk bersama admin pilot |
| E — Perluasan | F13 dan modul lanjutan diprioritaskan berdasarkan pemakaian, biaya dukungan dan kebutuhan pelanggan | Pemilik produk |

**Peta produk lanjutan.** Pendidikan dapat menambah PPDB, asrama, hafalan, akademik dan web LMS. Yayasan dapat menambah anggaran, aset dan laporan unit. Majelis dan KBIHU dapat menambah relawan serta bimbingan manasik. LAZ dan penyelenggara dana sosial dapat menambah penerimaan, penyaluran, kampanye dan wakaf. Perjalanan haji/umrah, ziarah domestik serta pasar komunitas memerlukan alur peserta atau pesanan tersendiri. Masing-masing menggunakan kembali layanan identitas, unit, persetujuan, dokumen dan audit. Modul dipublikasikan sebagai tersedia setelah ada demonstrasi yang diterima.

## 8. Pilot, ukuran keberhasilan dan keputusan rilis

Pilot pertama adalah Pondok Pesantren Islam Internasional Terpadu Asy-Syifaa Wal Mahmuudiyyah. Pemilik produk akan mencatat masukannya. Fokus awal untuk platform ialah CMS pelanggan yang menampilkan pengelolaan domain, status, kesehatan, dan log aman, setelah perapian website internal Pesantren.online. Sebelum uji operasional, tetapkan peserta, mandat, data yang digunakan, jalur eskalasi WhatsApp, dan kriteria berhenti. Catat hasil serta kendala tanpa mengumpulkan data santri yang tidak diperlukan.

| Ukuran | Cara ukur | Penggunaan |
|---|---|---|
| Aktivasi | Waktu dari persetujuan mandat sampai rekap pertama dibuka admin | Temukan langkah yang menahan pelanggan |
| Kelengkapan presensi | Sesi terlaksana dengan rekap lengkap dibagi sesi terlaksana | Bandingkan cara lama dan cara baru |
| Beban pengurus | Median menit per rekap, jumlah salin ulang serta permintaan bantuan | Tentukan kebutuhan pelatihan dan perbaikan layar |
| Verifikasi donasi | Waktu dari konfirmasi sampai keputusan, kasus klarifikasi, saldo belum teralokasi dan selisih buku–bank | Tentukan kapasitas pemeriksa sebelum memperluas layanan |
| Dukungan | Waktu respons pertama, waktu penanganan, waktu selesai, pemeliharaan terencana dan tiket dibuka kembali | Ukur apakah target pemilik 1–2 jam untuk penanganan saat stabil dan maksimal satu hari kerja untuk pemeliharaan dapat dipenuhi; tetapkan SLA publik hanya setelah validasi kapasitas |

**Gerbang kelulusan.** Seluruh uji P0 memiliki bukti, akses lintas pelanggan sesuai mandat, mutasi duplikat menghasilkan satu penerimaan, selisih keuangan dapat dijelaskan, dan simulasi pemulihan berhasil. Temuan kebocoran data, pembukuan ganda atau kegagalan pemulihan menahan perluasan sampai perbaikan diuji ulang. Jika rilis menimbulkan gangguan, operator menghentikan aktivasi baru, memberi kabar kepada pelanggan terdampak, lalu memulihkan versi atau data sesuai hasil pemeriksaan.

**Keputusan sebelum produksi.** Kontribusi tetap sukarela dan tidak menentukan layanan. Sebelum menerima atau mempublikasikannya, pemilik produk menetapkan badan penerima, tata kelola/komplain, ketentuan publik, bukti penerimaan, kebijakan pengembalian, dan rekening. Penjadwalan bantuan onsite disepakati melalui WhatsApp; nomor resmi dan kapasitas support masih perlu ditetapkan. Tim operasi membuktikan backup terisolasi per lembaga, pemulihan, rollback, masa retensi satu tahun termasuk salinan backup, target penanganan 1–2 jam saat stabil, dan batas pemeliharaan satu hari kerja. RPO numerik tetap TBD sampai jadwal backup dan hasil pemulihan mendukung angka yang dapat dipenuhi. Admin pilot menyepakati akses dan data uji; pemilik produk akan mencatat feedback pilot.
