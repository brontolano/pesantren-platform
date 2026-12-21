# Keputusan owner

Dokumen ini mencatat keputusan produk yang menjadi acuan implementasi PRD Dashboard Platform.

## 20 Desember 2026

### Akun dan navigasi operator — `DEC-PLATFORM-OPERATOR-ACCESS`

- Akun operator pusat menggunakan email dan kata sandi. MFA dan passkey tidak diperlukan untuk akun pusat.
- Pemulihan kata sandi bersifat mandiri: operator meminta tautan melalui email, membuka tautan tersebut, lalu menetapkan kata sandi baru.
- Login, profil, dan pemulihan kata sandi pusat mengikuti bahasa visual serta alur PRD baru. Kontrak backend Filament yang masih menjadi fondasi autentikasi dipertahankan sesuai batas migrasi pada `TEAM-CONTEXT.md`.
- Setiap operator dapat memilih sendiri menu sidebar yang ditampilkan, hanya dari daftar yang sudah diizinkan RBAC. Preferensi disimpan di browser per ID operator dan tidak memberikan izin tambahan.
- Audit pusat disimpan satu tahun di daftar aktif, lalu dipindahkan ke arsip. Grant dukungan dihapus setelah 30 hari. Catatan audit tetap disimpan jika pengguna dihapus dan `user_id` menjadi `null`.
- Hak akses darurat break-glass tetap nonaktif. Bantuan terkontrol tetap mengikuti baseline: operator yang ditugaskan, alasan, grant berbatas waktu, verifikasi kata sandi, dan pencatatan audit.
- Data konsultasi diarsipkan sebulan sekali dan dihapus setelah satu tahun.
- Wizard instalasi tenant harus dapat dilanjutkan kembali setelah operator meninggalkan atau mengalami gangguan di tengah proses.

## 13 Desember 2026

### Posisi ekosistem dan arsitektur brand — `DEC-PRODUCT-ECOSYSTEM`

- Pesantren.online adalah brand awal dan pintu masuk pertama untuk ekosistem digital terintegrasi bagi lembaga pendidikan, keagamaan, dan sosial.
- Pesantren menjadi konteks awal dan pendekatan pilot, tetapi platform tidak boleh dikunci secara arsitektural hanya untuk pesantren. Madrasah, sekolah, yayasan, masjid, majelis, komunitas, lembaga sosial, KBIHU, dan organisasi serupa dapat menjadi perluasan berikutnya setelah divalidasi.
- Fondasi bersama tetap satu codebase Laravel/Filament dan satu registry tenant. Ruang kerja, data, pengguna, modul, knowledge, file, cache, antrean, notifikasi, ekspor, dan audit harus tetap terisolasi per tenant atau berada pada lingkup pusat yang eksplisit.
- Brand publik mempertahankan nuansa Pesantren.online: hijau, krem, emas, hangat, humanis, ilustratif, dan maskot Khadim. Struktur pengalaman boleh mengambil pelajaran dari ekosistem SaaS modular seperti Mekari, tetapi tidak menyalin identitas atau UI-nya.
- Bahasa produk publik boleh memakai Pesantren.online. Bahasa platform dan model data memakai istilah yang dapat diperluas seperti lembaga, mitra, ruang kerja, program, layanan, dan modul.
- Dashboard `/platform` diperlakukan sebagai pusat kendali pekerjaan dan kondisi ekosistem, bukan hanya daftar menu. AI menjadi pendamping lintas alur, dengan izin, knowledge, audit, dan eskalasi manusia tetap eksplisit.
- Keputusan ini menjadi konteks lintas tim dan melengkapi PRD [`PRD-REDESIGN-PESANTREN-ONLINE.md`](../product/PRD-REDESIGN-PESANTREN-ONLINE.md). Keputusan ini tidak otomatis menyetujui semua modul katalog; prioritas tetap mengikuti requirement ID, validasi pengguna, dan gate pilot.

## 12 Desember 2026

### Cakupan metrik kunjungan situs — `DEC-DASH-METRICS`

- Dipilih opsi C: dua seri terpisah, yaitu website pusat dan seluruh website tenant.
- Kontrak penyimpanan: `site_visits_central` dan `site_visits_tenants`.
- Seri pusat menghitung respons HTML GET/HEAD pada route publik host pusat; seri tenant menghitung route website publik pada seluruh host tenant.
- Halaman aplikasi tenant, endpoint API, asset, dan data identitas pengunjung tidak dihitung. Kedua seri tidak dijumlahkan menjadi total gabungan.
- Histori lama `site_visits` diperlakukan sebagai histori pusat dan dipindahkan ke `site_visits_central` melalui migration.

## 11 Desember 2026

### Blog Pusat

- Admin platform pusat dapat mengatur role dan izin Blog Pusat.
- Permission minimum: `central_blog.write`, `central_blog.preview`, dan `central_blog.publish`.
- Superadmin platform memiliki akses penuh.
- Admin tenant tidak memiliki akses Blog Pusat.

### Media Blog Pusat

- Jenis media yang diizinkan: gambar, PDF, audio, dan video.
- Batas maksimum gambar: 20 MB per file.
- Batas maksimum PDF: 50 MB per file.
- Batas maksimum audio: 100 MB per file.
- Batas maksimum video: 1 GB per file.
- Kuota total Pustaka Media Blog Pusat: 100 GB.
- Scanning antivirus berjalan di latar belakang setelah upload.
- Media yang masih discan boleh dipratinjau dan disisipkan ke artikel, tetapi belum boleh diterbitkan.
- Media orphan yang tidak dirujuk artikel disimpan selama 30 hari sebelum dapat dibersihkan.
- Durasi maksimum audio: 60 menit per file.
- Durasi maksimum video: 120 menit per file.
- Media yang sudah digunakan artikel publik tetap tersedia selama artikel publik tersebut masih merujuknya.
- Saat kuota 100 GB tercapai, sistem otomatis membersihkan media orphan yang sudah melewati masa simpan 30 hari terlebih dahulu.
- Jika kapasitas tetap penuh setelah cleanup, sistem menampilkan notifikasi untuk meng-upgrade tier server.
- Superadmin Platform berwenang menyetujui dan mengajukan upgrade melalui SOP ke pihak kantor. Upgrade tier dilakukan di luar aplikasi; setelah server naik tier, Superadmin dapat mengatur penambahan kuota di platform.

### Live Chat AI

- Retensi chat guest: 30 hari.
- Setelah 30 hari, chat guest dianonimkan; statistik agregat tetap disimpan.
- Transcript chat yang pernah diambil alih petugas juga disimpan 30 hari dan kemudian mengikuti anonimisasi yang sama; statistik agregat tetap disimpan.
- Data audit Chat disimpan selama 1 tahun.

### Operasi Customer Service

- Jam layanan petugas Customer Service: Senin sampai Jumat, 08.00–17.00 WIB.
- AI Live Chat tersedia 24 jam setiap hari.
- SLA respons pertama petugas Customer Service: maksimal 15 menit selama jam layanan.
- Pemilik utama antrean Customer Service: Admin khusus Customer Service.
- Untuk tahap awal, statistik respons digunakan sebagai bahan evaluasi dan kanal eskalasi otomatis tetap diterapkan saat SLA terlewati.
- Statistik awal mencakup jumlah chat masuk, jumlah chat yang mendapat respons, waktu respons pertama, kepatuhan terhadap SLA 15 menit, chat yang belum terjawab, dan perbandingan per Admin Customer Service.
- Laporan statistik respons dibuat secara bulanan.
- Visual laporan statistik respons memakai keduanya: grafik garis tren harian dan grafik batang per Admin Customer Service.

### Putusan operasional lanjutan

- Jika SLA respons 15 menit terlewati, sistem membuat tiket internal otomatis dan mengirim eskalasi melalui WhatsApp.
- Laporan statistik bulanan menampilkan tabel, grafik, ringkasan angka, serta dapat diekspor ke PDF dan Excel.
- Provider AI pusat memakai endpoint kompatibel yang dapat dikonfigurasi.
- Metrik CPU, RAM, storage, dan metrik host dashboard mengambil sumber host/Docker dengan interval penyegaran satu menit.
- Live Chat memakai maskot animasi khusus.
- Jika pengiriman WhatsApp gagal, sistem hanya mencatat kegagalan; tidak ada retry atau fallback otomatis yang dikunci pada tahap ini.
- Log pengiriman notifikasi disimpan selama satu tahun.
- Broadcast pusat dapat dikirim oleh Admin platform dan Superadmin.
- Tenant pilot: Asy-Syifaa.
- Provider email aktivasi: SMTP Hostinger.
- Urutan acceptance: local Docker, staging, lalu production setelah persetujuan eksplisit.

### Sinkronisasi putusan produk sebelumnya

Putusan berikut dianggap normatif untuk PRD Dashboard Platform dan tidak perlu ditanyakan ulang:

- Dashboard `/platform` memakai urutan pintasan Mitra, Pendaftaran, Domain & Website, Tiket Sistem, Pendampingan, Server, AI, dan Log Gangguan.
- Tabel utama dashboard memakai satu baris per mitra, mengutamakan kendala aktif berdasarkan dampak Kritis, Tinggi, Sedang, Rendah, lalu nama. Kendala selesai hanya muncul di riwayat.
- Dashboard menampilkan ringkasan pendaftaran, pendampingan, kunjungan pekan/bulan, kondisi aplikasi dan server, grafik kunjungan situs pusat, kunjungan seluruh situs tenant, permintaan aplikasi, bandwidth, akun aktif lima menit terakhir, token AI, serta gangguan aktif. Rentang grafik: 24 jam, 7 hari, dan 30 hari.
- Sidebar pusat mencakup Beranda, Mitra, Pendaftaran, Domain & Website, Tiket Sistem, Pendampingan, Server, AI, Log Gangguan, Customer Service, Pusat Notifikasi, dan Blog Pusat. Pusat Notifikasi memiliki Jadwal Pemeliharaan dan Pesan Broadcast.
- Status mitra, alur pendaftaran dan aktivasi, ruang demo, onboarding, pendampingan onsite, pemeriksaan domain, tiket, dan log gangguan mengikuti putusan produk yang diberikan pada 11 Desember 2026.
- Live Chat AI publik hanya memakai pengetahuan resmi platform. Pertanyaan yang tidak terjawab masuk ke Customer Service; setelah satu jam tanpa takeover, AI dapat aktif kembali dan pertanyaan tetap menjadi tindak lanjut. Antrean diurutkan berdasarkan waktu tunggu terlama.
- Live Chat AI tenant memakai pengetahuan platform dan pengetahuan internal mitra. Chat publik tenant awalnya nonaktif; Superadmin Mitra memilih pengetahuan publik dan mengaktifkannya. Pertanyaan internal masuk ke Admin Mitra, sedangkan pertanyaan platform masuk ke Tim Pusat dengan konteks relevan saja.
- Embed Blog Pusat yang disetujui adalah YouTube dan Google Maps. Provider lain belum boleh ditambahkan tanpa putusan baru. URL yang gagal atau tidak didukung tetap dapat ditampilkan sebagai tautan aman.
- Pemeliharaan dan broadcast memakai kotak masuk platform serta WhatsApp. Operator memilih kanal pada setiap jadwal pemeliharaan. Push hanya untuk perangkat yang sudah memberi izin; nomor WhatsApp manual dipakai satu kali dan tidak disimpan otomatis.
- Isolasi tenant, izin server-side, audit status penting, label `Belum Ada Data`, state memuat/kosong/gagal/berhasil, dukungan keyboard, dan rancangan ponsel berlaku untuk seluruh modul.

Putusan tersebut menutup pilihan produk untuk urutan dashboard, perilaku tabel, sumber dan interval metrik host, scope knowledge publik, alur timeout Chat, provider AI, provider embed awal, operasi Customer Service, kanal notifikasi, pilot, dan urutan acceptance. Detail adapter, approval/audit, scheduler, aset final, dan bukti runtime tetap menjadi pekerjaan implementasi.

## Keputusan 20 Desember 2026 — irisan MVP Sistem Informasi Santri

- Pengembangan lokal/branch MVP SIS diizinkan untuk target lingkungan `demo.pesantren.online`; izin ini tidak membuka demo publik, tidak mengizinkan data santri nyata, perubahan DNS/production, atau deploy.
- Alur awal yang diprioritaskan: PPDB → registrasi ulang → rekam santri → status/riwayat → kelulusan → alumni. Gunakan satu codebase, model, dan tenancy yang sudah ada.
- Pekerjaan SIS memerlukan verifikasi batas PPDB, Kesantrian, Akademik, dan Alumni. Modul `Khidmah` payroll pegawai tidak boleh dianggap sebagai rekam pengabdian santri.
- **Masih terbuka:** bentuk data pengabdian santri — penugasan terpisah tertaut ke santri, status langsung pada santri, atau ditunda. Jangan menulis skema/aturan transisi bagian ini sebelum keputusan pemilik produk.
- Persyaratan yang dicatat di PRD aktif sebagai `SIS-01`–`SIS-05`; detail workflow, riset, acceptance, dan TODO berada di `docs/product/SIS-MVP-SANTRI.md`.
