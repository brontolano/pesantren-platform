# Konsol internal platform

## Peta halaman menurut PRD redesign v0.3

Beranda superadmin merangkum jumlah pesantren di registri pusat, operator aktif, modul yang tersedia dan sudah diimplementasikan, aktivitas audit, serta antrean tindak lanjut untuk status penyiapan, domain login yang belum diverifikasi, layanan yang ditangguhkan, dan tiket dukungan yang belum selesai. Ringkasan tiket hanya terlihat bagi operator berizin melihat tiket; ringkasan organisasi/domain hanya terlihat bagi operator berizin melihat organisasi. Registry memisahkan tujuan domain login dan situs publik; masing-masing memiliki tantangan TXT, status verifikasi, dan jejak audit sendiri. Status domain berasal dari catatan verifikasi, bukan probe DNS/sertifikat atau jaminan website online. Angka dashboard bukan ukuran pemakaian tenant maupun pemantauan uptime; tiket belum selesai juga bukan SLA atau insiden teknis otomatis. Setiap tautan membuka daftar dengan filter yang sesuai.

| Area konsol | Kegunaan saat ini | Requirement PRD dan batas kesiapan |
|---|---|---|
| Pesantren | Membuat draf organisasi, melihat status penyiapan/layanan, menjalankan penyiapan atau pemeriksaan teknis, serta mengatur modul per organisasi. | Fondasi `TEN-01`–`TEN-04` tersedia sebagian. Pendaftaran mandiri dan pemeriksaan mandat belum tersedia; ringkasan lintas data tenant `TEN-05` belum lengkap. |
| Layanan dan modul | Melihat pengguna utama, prasyarat, kesiapan implementasi, ketersediaan platform, serta modul aktif per pesantren. Admin tenant dapat mengajukan aktivasi atau meminta informasi kesiapan melalui tiket dukungan. | `MOD-01` dan jalur permintaan `MOD-02` kini tersedia dan diuji lokal. Aktivasi tetap ditinjau operator serta dibatasi status platform dan kesiapan tenant; permintaan tidak mengubah entitlement otomatis. Dependensi, pemilik proses, versi, dan keputusan build/buy `MOD-04`/`MOD-06` belum lengkap. Modul belum didukung tidak boleh dianggap siap produksi. |
| Pengumuman | Meninjau sasaran dan isi sebelum menerbitkan pengumuman ke kotak masuk pesantren. | `COM-01`–`COM-02` tersedia. Pengiriman dan status baca melalui email/WhatsApp `COM-03`–`COM-04` belum tersedia. |
| Dukungan | Mengelola tiket, prioritas, penugasan, balasan publik/catatan internal, dan pencarian akun admin untuk satu pesantren pilihan. | Alur dasar `SUP-01`–`SUP-02` tersedia. Monitoring kontinu dan pengaitan insiden `SUP-03`–`SUP-04` belum lengkap; SLA `SUP-05` belum ditetapkan. |
| Donasi platform | Mengelola rekening secara terbatas, membuat permintaan sukarela, melihat laporan transfer, dan mengonfirmasi mutasi secara manual. | Mendukung sebagian `DON-01`–`DON-06`. Layanan tetap berjalan tanpa donasi. Penerima bernama, tata kelola/hukum, tanda terima, komplain dan pengembalian masih memerlukan keputusan; fitur ini bukan tagihan layanan. |
| Metrik, laporan, dan konfigurasi | Melihat metrik registri/audit, riwayat perubahan, dan mengubah konfigurasi yang diizinkan. | Tidak menampilkan pemakaian tenant atau performa runtime tanpa sumber telemetri yang benar. Pemeriksaan teknis adalah tindakan operator, bukan monitoring kontinu. |
| Akun operator dan keamanan | Mengundang operator, mengatur peran/akses, dan mengelola MFA sesuai izin. | Menjadi kontrol akses konsol; belum menggantikan kebutuhan keanggotaan pengguna tenant menurut unit/peran/masa mandat `TEN-07`. |

### Batas yang belum boleh diasumsikan tersedia

- `CMS-01` memiliki editor profil publik tenant dan `CMS-02` memiliki editor halaman teks sederhana. Keduanya mendukung draf, pratinjau privat, publikasi berkonfirmasi, riwayat versi, serta pemulihan. Situs dapat dibuka melalui host pusat atau domain publik tenant yang lolos verifikasi TXT secara terpisah dari domain login. Host login hanya menerima ruang kerja `/pondok`; host publik hanya menerima beranda, logo, dan halaman publik. Builder blok/artikel, galeri, templat, audit aksesibilitas formal, pengukuran performa di staging, dan penerimaan rilis masih belum lengkap; CMS belum siap untuk rilis publik.
- `OPS-01`: jadwal–presensi adalah usulan layanan pertama, belum menjadi modul operasional dan belum dipilih sebagai pilot.
- `OPS-02` dan `WFL-06`: ekspor tenant, pemulihan terisolasi, retensi, RPO/RTO, serta prosedur penutupan belum dibuktikan lewat staging.
- `PIL-01`–`PIL-02`: mitra, pemilik proses, alur pilot, dan bukti uji penerimaan bersama masih terbuka.

Status di atas menggambarkan implementasi yang ditinjau pada branch lokal. Keberadaan menu, route, atau migration saja tidak menutup kriteria penerimaan PRD dan bukan bukti kesiapan rilis publik. Lihat [roadmap v2](roadmap.md) dan [ledger gerbang rilis](../../../GATES.md) untuk bukti terbaru.

## Peran dan akses

Konsol memakai akun operator pusat dengan empat peran. Server memeriksa izin pada setiap route dan perubahan data.

| Peran | Tugas yang diizinkan |
|---|---|
| Pemilik platform | Mengelola akun operator, rekening donasi, pengaturan sistem, organisasi, layanan, metrik, dan log pusat. |
| Operasional | Menyiapkan organisasi, mengubah status layanan, meninjau status proses, membuat permintaan donasi, dan mencocokkan transfer. |
| Support | Mencari akun admin pada satu pesantren yang dipilih dan mengubah status aksesnya. |
| Produk | Melihat metrik agregat dan mengelola ketersediaan layanan produk. |

Semua operator memakai MFA ketika `PLATFORM_MFA_REQUIRED` aktif. Pemilik pertama disiapkan dari perintah CLI interaktif `php artisan platform:bootstrap-owner`; pemilik mengundang operator lain dengan tautan satu kali yang hash tokennya disimpan di pusat. Perubahan peran/status menaikkan versi akses sesi sehingga sesi lama ditolak.

Peran tidak memberi akses ke data santri, kata sandi, token, impersonasi, atau ekspor tenant. Daftar bank dan nomor rekening memang ditampilkan untuk keperluan transfer; hanya pemilik platform dapat mengubahnya.

## Pencarian akun untuk support

Support memilih satu organisasi dari registri pusat. Server memakai ID organisasi yang sudah terverifikasi untuk membuka koneksi tenant, mengambil nama, email, dan status akun admin, lalu mengembalikan koneksi ke konfigurasi pusat setelah permintaan selesai. Pencarian tidak memindai seluruh database tenant. Perubahan status akun mencatat aktor, organisasi, ID internal akun, dan nilai sebelum/sesudah tanpa menulis email atau isi tenant ke log.

## Langganan dan penagihan

Platform memakai dukungan donasi sukarela melalui transfer manual, bukan provider langganan. Pemilik memasukkan satu atau lebih nama bank, nama pemilik rekening, nomor rekening, logo PNG/JPG/WebP, dan petunjuk transfer. Detail rekening ditampilkan di portal admin pesantren.

Operator operasional dapat membuat permintaan manual dengan nominal anjuran atau nominal bebas untuk pesantren yang penyiapannya siap dan layanannya aktif. Pemilik juga dapat menjadwalkan permintaan sukarela bulanan, triwulanan, semesteran, atau tahunan untuk pesantren aktif. Jadwal mati secara default, memerlukan rekening aktif, dan berjalan lewat Laravel Scheduler. Permintaan muncul di portal admin tanpa email otomatis.

Admin pesantren dapat melaporkan jumlah yang ditransfer; laporan itu menunggu pemeriksaan. Nominal anjuran, nominal yang dilaporkan, dan nominal yang dikonfirmasi dicatat terpisah. Operator yang membuat permintaan tidak dapat memeriksa mutasinya sendiri; konfirmasi memerlukan petugas lain yang berizin dan tetap tercatat pada log audit append-only. Jadwal permintaan mati secara default dan kunci periode mencegah permintaan berkala ganda. Sistem tidak memblokir atau mengubah layanan jika pesantren tidak berdonasi. Tidak ada invoice wajib, biaya langganan, atau pendapatan provider. Penerima bernama, tata kelola, tanda terima, komplain, dan pengembalian tetap perlu keputusan sebelum informasi rekening digunakan secara publik.

## Konfigurasi sistem

Halaman sistem hanya mengubah pengaturan yang tercantum di daftar izin aplikasi. Kredensial, URL database, nilai `.env`, dan secret tidak pernah ditampilkan atau dapat diubah dari konsol. Perubahan pengaturan dicatat di audit pusat.

## Metrik

Metrik v2 hanya memakai data registri pusat dan event audit yang sudah dikumpulkan. Nilai donasi berasal dari transfer yang dikonfirmasi manual. Pemakaian modul tenant dan performa runtime ditandai belum tersedia sampai sumber telemetrinya benar-benar terpasang.
