# Restyling ikon 2D

Tanggal: 2026-12-09

## Cakupan

- Aset PNG pada `public/assets/brand/icons/300/png/24` dan `public/assets/brand/icons/300/png/256`.
- Nama file, struktur kategori, dan ukuran ikon dipertahankan.
- Aset SVG di `public/assets/brand/icons/300/svg` tidak dipakai lagi setelah migrasi ini.

## Treatment visual

PNG dipadatkan ke palet ilustrasi 2D yang konsisten: deep teal sebagai outline, emerald/teal sebagai warna utama, ivory sebagai bidang terang, dan emas sebagai aksen. Transparansi dipertahankan.

## Batasan

Ini adalah normalisasi batch terhadap aset yang sudah ada, bukan regenerasi semantik satu per satu dengan AI. Karena itu, makna dan siluet ikon dipertahankan dari aset sumber.

## Pemeriksaan

- Jumlah file PNG setelah proses perlu dibandingkan dengan katalog `public/assets/brand/icons/300/katalog.csv`.
- Pastikan halaman yang memakai path PNG tetap memuat ikon pada ukuran 24 dan 256.

## Batch AI yang sudah diproses

- Batch 1 — `ruang-pesantren`: gerbang-pesantren, perpustakaan, ruang-kelas, aula, kantin.
- Batch 2 — `akademik-tahfiz`: mushaf, kitab-kuning, progres-hafalan, presensi, rapor.
- Batch 3 — `kehidupan-asrama`: kamar-santri, jadwal-ibadah, kotak-p3k, izin-pulang, kegiatan-pagi.
- Batch 4 — `komunitas-komunikasi`: pengumuman, forum-diskusi, pesan-masuk, grup-komunitas, notifikasi.
- Batch 5 — `operasional-layanan`: pembayaran, inventaris, jadwal-piket, surat-resmi, pengaduan.
- Batch 6 — `platform-tenant`: profil-tenant, pengaturan-brand, pratinjau-situs, terbitkan-halaman, status-domain.
- Batch 7 — `platform-tenant`: modul-diaktifkan, modul-dijeda, menu-navigasi, verifikasi-domain, unggah-media.
- Batch 8 — `platform-tenant`: masuk-platform, prasyarat-modul, peran-pengelola, undangan-admin, sinkronisasi.
- Batch 9 — `ruang-pesantren`: akses-kursi-roda, area-wudu, bengkel-praktik, dapur-umum, gazebo.
- Batch 10 — `ruang-pesantren`: gudang-kampus, halte, kebun-edukasi, klinik, kolam-ikan.
- Batch 11 — `ruang-pesantren`: koridor, laboratorium-komputer, laboratorium-sains, lapangan-basket, lapangan.
- Batch 12 — `ruang-pesantren`: pintu-utama, pos-jaga-malam, pos-satpam, resepsionis, ruang-bahasa.
- Batch 13 — `ruang-pesantren`: ruang-guru, ruang-ibadah, ruang-kelas, ruang-konseling, ruang-linen.
- Batch 14 — `ruang-pesantren`: ruang-multimedia, ruang-pengasuhan, ruang-rapat, ruang-serbaguna, sanggar-seni.
- Batch 15 — `ruang-pesantren`: selasar-terbuka, studio-audio, taman, tangga, tata-usaha.
- Batch 16 — `ruang-pesantren`: tempat-isi-air, tempat-sampah, titik-kumpul, toilet, trek-lari.
- Batch 17 — `akademik-tahfiz`: audio-murottal, bahan-presentasi, belajar-mandiri, bibliografi, buku-induk.
- Batch 18 — `akademik-tahfiz`: catatan-kelas, daftar-mata-pelajaran, diskusi-kelas, ekstrakurikuler, halaqah.
- Batch 19 — `akademik-tahfiz`: ijazah, jadwal-pelajaran, jeda-belajar, jurnal-mengajar, kamus.
- Batch 20 — `akademik-tahfiz`: kartu-hafalan, kelas-daring, kelompok-belajar, kelulusan, kenaikan-kelas.
- Batch 21 — `akademik-tahfiz`: kitab-kuning, koleksi-digital, lembar-jawaban, lembar-kerja, lomba-santri.
- Batch 22 — `akademik-tahfiz`: materi-unduhan, mentoring, murajaah, mushaf, nilai-angka.
- Batch 23 — `akademik-tahfiz`: peminjaman-buku, perpindahan-kelas, praktikum, presensi, progres-hafalan.
- Batch 24 — `akademik-tahfiz`: rapor, rekap-nilai, remedial, rencana-mengajar, rubrik.
- Batch 25 — `akademik-tahfiz`: semester, sertifikat, setoran-hafalan, tanya-ustaz, target-hafalan.
- Batch 26 — `kehidupan-asrama`: angkutan-santri, antrian-makan, apel-asrama, botol-minum, buku-pelanggaran.
- Batch 27 — `kehidupan-asrama`: catatan-kesehatan, cek-suhu, cuci-pakaian, cuci-tangan, dukungan-emosional.
- Batch 28 — `kehidupan-asrama`: hidrasi, ijin-menginap, izin-keluar, izin-pulang, izin-sakit.
- Batch 29 — `kehidupan-asrama`: jadwal-besuk, jadwal-ibadah, jadwal-pengasuh, jadwal-piket, jam-bangun.
- Batch 30 — `kehidupan-asrama`: jam-istirahat, jemur-pakaian, kamar-santri, kartu-asrama, kebugaran.
- Batch 31 — `kehidupan-asrama`: kegiatan-malam, kegiatan-pagi, koper-santri, kotak-makan, kotak-p3k.
- Batch 32 — `kehidupan-asrama`: kunjungan-wali, lapor-kehilangan, lapor-masuk-asrama, lemari-santri, makan-bersama.
- Batch 33 — `kehidupan-asrama`: mandi, masker, menu-gizi, mukena, obat-santri.
- Batch 34 — `kehidupan-asrama`: peci, pengambilan-paket, perlengkapan-mandi, perlengkapan-tidur, ransel-santri.
- Batch 35 — `kehidupan-asrama`: rapikan-kamar, sandal, sarung, serah-terima-santri, waktu-tenang.
- Batch 36 — `komunitas-komunikasi`: agenda-acara, alumni, apresiasi, aspirasi, balas-pesan.
- Batch 37 — `komunitas-komunikasi`: bantuan-cepat, buletin, cerita-alumni, daftar-penerima, daftar-relawan.
- Batch 38 — `komunitas-komunikasi`: direktori-alumni, dokumentasi-acara, forum-diskusi, forum-wali, gotong-royong.
- Batch 39 — `komunitas-komunikasi`: grup-komunitas, jajak-pendapat, jejaring-pesantren, kemitraan, kerja-bakti.
- Batch 40 — `komunitas-komunikasi`: komitmen-bersama, kontak-mitra, kontak-pesantren, kotak-masuk, kunjungan-mitra.
- Batch 41 — `komunitas-komunikasi`: mentor-alumni, notifikasi, panggilan-video, panggung-acara, penampil-acara.
- Batch 42 — `komunitas-komunikasi`: pendaftaran-acara, penghargaan-relawan, pengingat-acara, pengumuman, pesan-masuk.
- Batch 43 — `komunitas-komunikasi`: pesan-pribadi, pesan-suara, pesan-terjadwal, peta-alumni, profil-mitra.
- Batch 44 — `komunitas-komunikasi`: program-mitra, rapat-komite, rekaman-acara, relawan, reuni.
- Batch 45 — `komunitas-komunikasi`: saran-kegiatan, setelan-notifikasi, siaran-langsung, siaran-wali, surat-edaran.
- Batch 46 — `operasional-layanan`: anggaran, antrian-layanan, arsip-permanen, arsip-santri, arus-kas.
- Batch 47 — `operasional-layanan`: audit-aktivitas, barang-keluar, barang-masuk, bukti-transaksi, buku-kas.
- Batch 48 — `operasional-layanan`: buku-tamu, disposisi, eskalasi, formulir-daftar, insiden-layanan.
- Batch 49 — `operasional-layanan`: inventaris, jadwal-piket, jalur-evakuasi, kantong-kas, kartu-pengunjung.
- Batch 50 — `operasional-layanan`: keselamatan-kebakaran, kode-aset, koperasi, kotak-temuan, kunci-akses.
- Batch 51 — `operasional-layanan`: kwitansi, laminasi, laporan-bulanan, logistik-gudang, nomor-agenda.
- Batch 52 — `operasional-layanan`: pembayaran, pemesanan-ruang, peminjaman, pengadaan, pengaduan.
- Batch 53 — `operasional-layanan`: pengaduan-tercatat, perawatan-aset, pindai-dokumen, prioritas-tiket, rekonsiliasi.
- Batch 54 — `operasional-layanan`: rincian-biaya, saldo, serah-terima-aset, status-antrian, stempel-lembaga.
- Batch 55 — `operasional-layanan`: stok-barang, surat-keluar, surat-masuk, surat-resmi, tagihan.
- Batch 56 — `platform-tenant`: aktivasi-modul, alih-domain, antrean-sistem, berita-tenant, blok-konten.
- Batch 57 — `platform-tenant`: cabang-lembaga, cadangan-data, domain-situs, draf-halaman, galeri-foto.
- Batch 58 — `platform-tenant`: halaman-beranda, halaman-profil, identitas-lembaga, integrasi, izin-modul.
- Batch 59 — `platform-tenant`: katalog-modul, kesehatan-layanan, koneksi-api, konteks-kerja, kunci-api.
- Batch 60 — `platform-tenant`: log-integrasi, lokasi-lembaga, masuk-platform, menu-navigasi, moderasi-konten.
- Batch 61 — `ruang-pesantren`/`platform-tenant`: lift, papan-informasi, parkir, parkir-sepeda, pemberitahuan-gagal.
- Batch 62 — `ruang-pesantren`/`platform-tenant`: pemulihan-data, penunjuk-arah, peta-kampus, pulihkan-halaman, sertifikat-situs.
- Batch 63 — `platform-tenant`/`komunitas-komunikasi`/`operasional-layanan`: setup-lembaga, subdomain, survei-wali, tanda-tangan, tata-letak-ruang.
- Batch 64 — `platform-tenant`/`komunitas-komunikasi`/`operasional-layanan`: tautan-resmi, templat-situs, tiket-acara, tiket-bantuan, tindak-lanjut.
- Batch 65 — `akademik-tahfiz`/`komunitas-komunikasi`: ujian, ujian-lisan, ujian-praktik, umpan-balik, undangan-acara.
- Batch 66 — `platform-tenant`/`komunitas-komunikasi`: unit-lembaga, usulan-wali, verifikasi-dua-langkah, versi-halaman, versi-modul.
- Batch 67 — `akademik-tahfiz`/`platform-tenant`: video-pelajaran, webhook.
- Batch 19 — `akademik-tahfiz`: ijazah, jadwal-pelajaran, jeda-belajar, jurnal-mengajar, kamus.
