# Panduan rilis aplikasi

Panduan ini menjelaskan cara menyiapkan rilis tanpa membuka konfigurasi lingkungan produksi. Nilai rahasia dan detail host harus disimpan di pengelola rahasia, bukan di repositori.

## Pisahkan aplikasi lama dan v2

Berkas root docker-compose.production.yml mengatur aplikasi lama. Jangan memakai atau mengganti stack tersebut untuk meluncurkan v2. Kandidat v2 dibangun dari apps/platform-v2/Dockerfile. Siapkan manifest deployment v2 tersendiri dengan basis data, penyimpanan, jaringan, dan rahasia terpisah sebelum staging dibuat.

Repositori tidak menetapkan bahwa setiap perubahan branch otomatis menjadi rilis produksi. Sebelum merge atau rilis, periksa konfigurasi pipeline yang aktif dan pastikan targetnya lingkungan yang dimaksud.

## Alur rilis

1. Tinjau perubahan kode, migrasi, izin, dan dokumentasi. Pastikan pemeriksaan CI untuk commit kandidat lulus.
2. Bangun image dari commit yang ditinjau dan catat digest serta hasil build.
3. Pasang image di staging terisolasi menggunakan rahasia yang disiapkan di luar repositori.
4. Jalankan migrasi sesuai prosedur yang disetujui. Aplikasi tidak menjalankan migrasi otomatis saat startup.
5. Uji login dan MFA, isolasi tenant, email, antrean, penjadwal, unggahan privat, aksesibilitas, pemulihan cadangan, serta pemantauan.
6. Dapatkan persetujuan pemilik sebelum perubahan lalu lintas produksi. Siapkan cara mengembalikan layanan ke versi sebelumnya.

Jangan gunakan data santri nyata di staging sebelum kebijakan akses, retensi, dan pemulihan disetujui. Gunakan akun serta data sintetis.

## Rahasia dan data

Sediakan APP_KEY, kredensial PostgreSQL, SMTP, penyimpanan berkas, dan kredensial pemindai lampiran melalui pengelola rahasia. Jangan memasukkannya ke image, berkas contoh, log, tiket, atau tangkapan layar.

Simpan data pusat, basis data tenant, unggahan privat, dan berkas publik pada volume persisten yang terpisah sesuai klasifikasi data. Batasi akses operator dan proses aplikasi. Uji pemulihan dari cadangan sebelum rilis.

## Pemantauan dan pemulihan

Periksa health check aplikasi, log proses, antrean tertunda/gagal, hasil pengiriman email, dan status migrasi setelah pemasangan. Hindari mencatat kata sandi, token, isi tiket, atau data pribadi dalam log.

Sebelum rilis, uji prosedur rollback dengan kandidat dan data sintetis. Kembalikan lalu lintas ke versi sebelumnya bila pemeriksaan kesehatan atau fungsi utama gagal. Jangan menghapus volume atau menjalankan migrasi mundur yang menghapus data tanpa rencana pemulihan yang sudah diuji.

## Status kandidat saat ini

V2 belum memiliki penerimaan staging yang lengkap. Belum ada bukti end-to-end untuk pemulihan seluruh data tenant dan berkas, pengukuran performa staging, uji aksesibilitas, pengiriman email nyata, atau latihan rollback. Jangan menafsirkan build image atau tes lokal sebagai persetujuan rilis produksi.
