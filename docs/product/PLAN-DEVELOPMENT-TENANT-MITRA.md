# Rencana Pengembangan Tenant/Mitra Pesantren.online

Tanggal: 18 Desember 2026
Status: rancangan untuk validasi; belum menjadi persetujuan membangun seluruh modul.

## Tujuan dan batas

Dokumen ini merencanakan pengembangan ruang kerja tenant/mitra setelah Website Pusat dan Panel Admin Pusat memenuhi gerbang penerimaan. Rujukan produk tetap [PRD Redesign](PRD-REDESIGN-PESANTREN-ONLINE.md); [PRD operasional lama](PRD.md) tidak menjadi sumber scope. Pekerjaan aplikasi tenant mengikuti satu codebase Laravel, registry pusat, otorisasi server-side, dan isolasi tenant. Jangan membuat aplikasi, autentikasi, atau basis data terpisah tanpa keputusan arsitektur.

Urutan produk yang dipilih pemilik adalah: Website Pusat → Panel Admin Pusat → modularisasi → demo penuh untuk modul yang disetujui → pengembangan tenant/mitra dan pilot. Penulisan rencana ini tidak membuka demo, mengaktifkan modul, atau menyetujui tenant produksi.

## Gerbang 0 — Keputusan produk dan arsitektur

Sebelum perubahan skema atau pemakaian data mitra:

- Selaraskan model tenancy. Blueprint saat ini menjelaskan satu PostgreSQL bersama dengan row isolation melalui tenant_id, sedangkan kode provisioning memakai Stancl Tenancy dan membuat database tenant. Tentukan kontrak yang berlaku berdasarkan perilaku kode serta dependensi terkunci; jangan menambah pola ketiga.
- Setujui profil lembaga pertama, pemilik proses, tujuan penggunaan, dan satu alur kerja pilot. Asy-Syifaa Wal Mahmuudiyyah tetap kandidat, bukan tenant aktif atau bukti penerimaan sampai disepakati.
- Tetapkan peta domain publik, sistem/login, subdomain platform, DNS/TXT, status sertifikat, siapa pemilik domain, serta cara mencabutnya.
- Putuskan role, unit, masa mandat, pemulihan akses, data yang boleh tampil publik, retensi, ekspor, backup, RPO/RTO, dan penutupan tenant.
- Konfirmasi status katalog dan daftar modul yang akan masuk demo. P0/P1 pada PRD tidak otomatis berarti seluruhnya disetujui untuk dibangun.

**Gerbang lulus:** keputusan dan pemilik tindak lanjut dicatat; tidak ada desain database atau pilot yang bertentangan dengan kontrak tenancy.

## Tahapan pembangunan

| Tahap | Hasil yang dituju | Requirement | Kriteria keluar |
|---|---|---|---|
| 1. Fondasi tenant | Identitas dan kontak; alamat dengan tujuan jelas; domain publik dan login terpisah; status layanan terukur; ringkasan tenant pusat. | TEN-01–TEN-03, TEN-05–TEN-06, MOD-01, MOD-04, SUP-03 | Tenant dan admin awal dapat disiapkan melalui subdomain platform terkelola. Domain khusus belum terverifikasi tidak menerima login/situs/undangan; perubahan identitas/domain tercatat; indikator menyebut sumber dan waktu. |
| 2. Onboarding dan akses | Wizard yang dapat disimpan/dilanjutkan, penanggung jawab, bantuan, pengguna dan role terikat tenant/unit/masa mandat, aktivasi modul dengan prasyarat. | TEN-04, TEN-07, MOD-02–MOD-03, WFL-01, WFL-03 | Pengguna menyelesaikan onboarding dasar tanpa menyalakan semua modul; URL langsung dan mutasi ditolak bila tenant, unit, mandat, atau izin tidak cocok. |
| 3. Situs publik tenant | Identitas publik privat/terpilih, tema terdaftar, draf, preview, publikasi, pemulihan, metadata dan media tenant-scoped. | CMS-01–CMS-04, TEN-03, WFL-03, WFL-06 | Draf tidak bocor ke publik; preview hanya untuk staf tenant berizin; tenant lain tidak dapat membaca/mengubah konten atau berkas. |
| 4. Demo modul yang disetujui | Demo terpisah dengan data sintetis, label jelas, batasan, reset yang aman, serta jalur konsultasi. | WEB-05, PIL-02, MOD-01–MOD-04 | Reset dapat dibuktikan tanpa menyentuh tenant produksi; alur normal dan pengecualian lolos; keputusan buka demo dicatat. |
| 5. Pilot tenant/mitra | Satu alur nyata yang dipilih bersama; proses, petugas/pemeriksa, baseline, jalur cadangan, kondisi berhenti, evaluasi dan tindak lanjut. | PIL-01–PIL-03, WFL-01–WFL-06, OPS-01–OPS-02 | Pemilik proses menyetujui rencana; data nyata hanya dipakai setelah isolasi, ekspor, pemulihan, dukungan, retensi dan akses diuji serta disetujui. |
| 6. Perluasan | Modul tambahan berdasarkan kebutuhan, kapasitas support, bukti penggunaan, dan keputusan biaya/operasi. | MOD-03–MOD-06, SUP-03–SUP-05, DON-01–DON-06 bila relevan | Tiap modul memiliki pemilik proses, keputusan build/buy/integrate, spesifikasi, hak akses, bukti uji, dan persetujuan tata kelola yang diperlukan. |

## Pagar lintas tahap

- Tenant context diperiksa server-side pada halaman, query, route binding, ekspor, file, cache, job, notifikasi, audit, dan API. Menyembunyikan menu bukan kontrol akses.
- Uji penerimaan mencakup tenant A mencoba membaca dan mengubah data tenant B, akses tanpa role, perubahan unit/masa mandat, domain belum terverifikasi, retry/pengiriman ulang, pembatalan/koreksi, ekspor, dan pemulihan.
- File privat disimpan dengan owner tenant/pusat eksplisit. Arsip, URL unduhan, dan hasil ekspor tidak boleh dapat ditebak atau digunakan lintas tenant.
- Data santri bukan sinyal kesehatan tenant. Monitoring hanya memakai keadaan teknis terukur, dengan sumber dan waktu pembaruan.
- Fitur kontribusi tetap terpisah dari invoice layanan. Jangan membuka donasi, penagihan, atau pembayaran sebelum penerima, klasifikasi, tata kelola, dan keputusan DON-04 disetujui.
- Setiap rilis memerlukan bukti pada lingkungan yang dituju. Sesuai pilihan pemilik, penerimaan produk direncanakan langsung pada live setelah perubahan siap ditinjau; ini tidak menggantikan compose config, health/HTTP check, dan pemeriksaan dampak data sebelum rilis.

## Pekerjaan berikutnya

1. Selesaikan dan verifikasi live Website Pusat.
2. Selesaikan dan verifikasi live alur Panel Admin Pusat dengan akun staf berwenang.
3. Minta keputusan Gerbang 0 pada tenancy database, profil/mitra pilot, dan satu proses pilot sebelum implementasi tenant.
4. Jalankan Tahap 1–3 dengan data sintetis; baru kemudian putuskan demo publik dan pilot.
