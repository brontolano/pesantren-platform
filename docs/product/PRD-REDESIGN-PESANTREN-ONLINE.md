# PRD — Perancangan Ulang Pesantren.online

| Atribut | Nilai |
|---|---|
| Produk | pesantren.online — platform dan pendamping digital untuk pesantren serta lembaga Islam dan sosial |
| Versi | 0.5 — penetapan urutan website resmi, panel pusat, dan irisan lokal SIS |
| Tanggal | 2026-12-20 |
| Status | Draf aktif; fondasi website pusat dan panel admin pusat tetap menjadi baseline, pengembangan lokal MVP SIS diizinkan untuk target lingkungan demo, sedangkan pembukaan publik dan deploy tenant tetap memerlukan gerbang terpisah |
| Pemilik produk | Hamdan / tim Pesantren.online |
| Cakupan | Situs pusat, ruang kerja superadmin, modul platform, ruang kerja tenant dan situs publik tenant |
| Baseline repo | Aplikasi lama: `main` pada `cf87b257dc99663ea34714e85d340b3795de7960`; platform Laravel v2: `apps/platform-v2` ditinjau 29 November 2026, belum dianggap tervalidasi produksi |

> PRD ini adalah sumber kebenaran produk aktif untuk Pesantren.online: website resmi, demo, panel admin pusat, modul platform, serta tenant/mitra. [`docs/product/PRD.md`](PRD.md) adalah PRD operasional lama untuk project Asy-Syifaa dan hanya boleh dibaca sebagai referensi historis. Requirement, acceptance criteria, prioritas, dan keputusan pembangunan aktif **tidak boleh** diambil dari PRD lama tanpa keputusan pemilik produk yang dicatat di PRD ini. Keputusan teknis rinci dibuat setelah alur prioritas tervalidasi.

## 0. Konteks strategi produk dan arsitektur brand

### 0.1 Arah produk

Pesantren.online dibangun sebagai **ekosistem digital terintegrasi untuk lembaga pendidikan, keagamaan, dan sosial**. Pendekatan awalnya memakai brand Pesantren.online karena pesantren adalah konteks penggunaan pertama, paling dekat dengan kebutuhan pilot, dan menjadi sumber bahasa serta identitas produk awal. Arah ini tidak mengunci platform hanya untuk pesantren.

Produk harus dapat berkembang untuk madrasah, sekolah, yayasan, masjid, majelis taklim, komunitas Islam, lembaga amil zakat, lembaga sosial, KBIHU, dan organisasi lain yang memiliki pola kerja serupa. Perluasan tersebut dilakukan melalui fondasi platform dan modul yang dapat diaktifkan bertahap, bukan dengan membuat aplikasi terpisah untuk setiap jenis lembaga.

### 0.2 Arsitektur brand dan produk

Gunakan pembagian berikut sebagai kontrak lintas tim:

| Lapisan | Peran | Contoh bahasa dan permukaan |
|---|---|---|
| **Brand awal** | Pesantren.online menjadi wajah, kepercayaan, dan pintu masuk pertama ekosistem. | Situs pusat, maskot Khadim, konten edukasi, onboarding awal. |
| **Platform bersama** | Fondasi lintas lembaga untuk identitas, tenant, pengguna, peran, modul, komunikasi, audit, AI, media, ekspor, dan pemulihan. | `/platform`, layanan pusat, registry tenant, knowledge resmi. |
| **Ruang kerja lembaga** | Ruang terisolasi untuk menjalankan kebutuhan organisasi sesuai modul dan mandatnya. | Dashboard tenant, pengaturan lembaga, modul aktif, data dan situs publik tenant. |
| **Modul vertikal** | Fitur yang diaktifkan sesuai jenis kebutuhan dan kesiapan lembaga. | Pendidikan, kegiatan keagamaan, sosial, keuangan, PPDB, CMS, AI, komunikasi. |

Istilah **Pesantren.online** tetap dipakai pada pengalaman publik awal. Di dalam desain platform dan model data, gunakan istilah yang dapat diperluas seperti **lembaga**, **mitra**, **ruang kerja**, **program**, **layanan**, dan **modul**. Jangan memakai istilah yang membuat fitur generik hanya tampak berlaku untuk pesantren jika konteksnya sebenarnya lintas lembaga.

### 0.3 Prinsip pengalaman produk

Riset terhadap pola ekosistem SaaS Mekari dipakai sebagai referensi struktur produk, bukan sebagai target penyalinan visual atau identitas. Pola yang relevan adalah modul yang terhubung, satu sumber data, AI sebagai lapisan pendukung, insight operasional, dan pemisahan kebutuhan berdasarkan fungsi pengguna. Lihat [Mekari](https://mekari.com/) dan [daftar produk Mekari](https://mekari.com/produk/) sebagai referensi eksternal yang dapat berubah.

Untuk Pesantren.online, prinsip tersebut diterjemahkan menjadi:

1. **Dashboard berorientasi pekerjaan.** Beranda menjawab lembaga mana yang memerlukan perhatian, apa dampaknya, dan tindakan berikutnya; dashboard bukan sekadar kumpulan pintasan modul.
2. **Navigasi berdasarkan area kerja.** Modul dikelompokkan ke area seperti Mitra & Pendaftaran, Operasional, Website & Konten, Komunikasi, AI Khadim Digital, dan Infrastruktur.
3. **AI hadir sebagai pendamping.** Khadim Digital membantu memahami, menemukan, dan menjalankan pekerjaan, tetapi tidak menggantikan izin, persetujuan, audit, atau keputusan pemilik lembaga.
4. **Satu konteks, satu sumber kebenaran.** Data identitas, mandat, status, komunikasi, knowledge, dan audit harus memiliki pemilik serta lingkup yang jelas. Integrasi tidak boleh menghapus isolasi tenant.
5. **Kompleksitas bertahap.** Lembaga mulai dari kebutuhan yang paling nyata, lalu mengaktifkan modul berikutnya ketika kebutuhan, data, peran, dan kesiapan sudah jelas.
6. **Brand hangat dengan disiplin enterprise.** Visual menggunakan karakter Pesantren.online—hijau, krem, emas, ilustrasi hangat, dan Khadim—dengan interaksi yang rapi, dapat diprediksi, responsif, dan dapat diaudit.
7. **Kepercayaan terlihat dalam produk.** Status layanan, sumber data, waktu pemeriksaan, izin, riwayat perubahan, privasi, dan kondisi gagal harus dapat dipahami pengguna yang berwenang.

### 0.4 Implikasi untuk tim pengembang

- **Produk dan riset:** validasi alur berdasarkan pemilik proses, objek kerja, mandat, pengecualian, dan hasil yang dapat diperiksa; jangan menganggap semua katalog modul sudah menjadi scope MVP.
- **Desain dan frontend:** bangun design system Theme 1 custom untuk shell `/platform`, dashboard, tabel, form, status, empty/error state, mobile, dan maskot; pertahankan identitas Pesantren.online tanpa meniru merek lain. Surface operasional pusat tidak lagi menjadikan Filament sebagai UI utama.
- **Backend dan data:** pertahankan satu codebase dan registry tenant; setiap query, file, cache, antrean, notifikasi, knowledge, ekspor, dan audit wajib memiliki batas tenant atau pusat yang eksplisit.
- **AI:** bedakan knowledge resmi platform, knowledge internal lembaga, dan knowledge publik; AI memberi bantuan dalam lingkup izin dan selalu menyediakan jalur eskalasi manusia.
- **QA dan keamanan:** uji alur lintas peran, akses langsung ke URL/Livewire/file, data kosong/gagal, mobile, isolasi tenant, audit, ekspor, serta pemulihan; tampilan yang menyembunyikan tombol bukan kontrol keamanan.
- **Operasi dan pilot:** ukur layanan dari sinyal teknis yang benar-benar tersedia, gunakan data sintetis/staging untuk acceptance, dan jangan mengganggu tenant Asy-Syifaa atau tenant lama yang aktif di VPS.

Bagian ini berlaku sebagai konteks lintas tim. Requirement modul tetap harus mengikuti ID, keputusan owner, prioritas, dan status validasi masing-masing; konteks strategi ini tidak otomatis menyetujui semua fitur katalog untuk dibangun.

Untuk handoff implementasi harian, gunakan [Konteks lintas tim Pesantren.online](../development/TEAM-CONTEXT.md). Dokumen tersebut menerjemahkan konteks produk ini ke tanggung jawab Produk, Desain/UX, Frontend/Theme 1, Backend/tenancy, AI, QA, dan Operasi/Release, serta mencatat status kode lokal dan gate yang belum boleh dianggap selesai. PRD ini tetap menjadi sumber arah produk; keputusan owner dan acceptance pada PRD modul tetap mengikat.

### 0.5 Keputusan urutan pembangunan saat ini — 20 Desember 2026

Pemilik produk menetapkan urutan kerja berikut sebagai arah awal, bukan persetujuan untuk membangun seluruh katalog sekaligus:

1. **Website resmi Pesantren.online** dan **Panel admin pusat** tetap menjadi fondasi produk dan baseline kerja. Perubahan lanjutan pada kedua permukaan mengikuti requirement pusat yang sudah ada dan catatan implementasi.
2. Pemilik produk mengizinkan pengembangan **lokal/branch fitur MVP Sistem Informasi Santri (SIS)** yang ditujukan untuk lingkungan `demo.pesantren.online`. Ini adalah irisan pengembangan tenant yang dipilih secara khusus, bukan persetujuan membangun seluruh katalog operasional.
3. **Demo publik `demo.pesantren.online` tetap ditunda.** Tidak ada izin untuk membuka akses publik, memasukkan data nyata, mengubah DNS/production, atau melakukan deploy sebagai bagian dari pekerjaan SIS ini. `WEB-05` dan `PIL-02` tetap menjadi gerbang pembukaan demo.
4. Alur pertama SIS menghubungkan PPDB, rekam santri, status dan riwayat, kelulusan, serta alumni. Arah model lokal untuk pengabdian adalah rekam penugasan layanan terpisah yang fleksibel dan tertaut ke Santri; pola rotasi antarpondok belum dijadikan aturan baku. Persetujuan penugasan, pembimbing, dan akibat berakhirnya tugas masih perlu divalidasi per lembaga/pilot. Modul Khidmah pegawai tidak dianggap sebagai sumber data santri.
5. Modul tidak boleh diberi label “siap pilot” hanya karena tercantum di katalog. Asy-Syifaa Wal Mahmuudiyyah tetap kandidat pilot awal dan belum dianggap aktif, terhubung, atau menjadi studi kasus tanpa persetujuan, data uji, dan bukti pilot.

Model harga belum diputuskan. Kandidat yang perlu divalidasi adalah SaaS berbayar berdasarkan lembaga/jumlah pengguna atau santri/modul, dan akses gratis dengan kontribusi infrastruktur yang benar-benar sukarela. Istilah “iuran wajib sukarela” tidak dipakai sebagai copy produk sebelum sifat wajib atau sukarelanya diputuskan secara eksplisit. Tidak ada halaman pembayaran, penagihan, atau kampanye kontribusi pada scope website awal.

Klaim “24/7” dan “uptime 99%” belum menjadi bukti operasional. Sampai monitoring dan baseline produksi tersedia, website tidak boleh menyajikannya sebagai angka yang telah terukur. Status layanan, uptime, backup, dan SLA hanya boleh dipublikasikan setelah definisi, sumber sinyal, periode pengukuran, pengecualian, dan penanggung jawab disetujui.

## 1. Ringkasan

Pesantren.online perlu berfungsi sebagai **platform dan pendamping digital yang mudah dipahami oleh pesantren**, dengan kemungkinan penggunaan oleh madrasah, sekolah, majelis taklim, komunitas Islam, yayasan, lembaga amil zakat, infak, dan sedekah, lembaga penggalangan dana sosial, KBIHU, serta lembaga lain yang memiliki kebutuhan kerja serupa. Produk bukan sekadar kumpulan modul administrasi. Ada tiga permukaan yang harus terasa menyatu tetapi mempunyai tanggung jawab dan hak akses berbeda:

1. **Situs pusat Pesantren.online** untuk menjelaskan manfaat, membangun kepercayaan, menunjukkan cara kerja, dan mengarahkan pesantren ke konsultasi atau onboarding.
2. **Ruang kerja platform (superadmin)** untuk mengelola tenant, konfigurasi dasar dan domain, komunikasi resmi, dukungan, kondisi layanan, modul, serta kontribusi/donasi.
3. **Ruang kerja pesantren dan situs publik tenant** untuk menyiapkan identitas pesantren, memilih fitur yang dibutuhkan, mengelola konten publik, dan mengakses operasional sesuai hak akses.

Masalah produk yang hendak dipecahkan adalah **jarak antara kemampuan sistem yang besar dan kemampuan pesantren untuk memulai serta menjalankannya**. Pusat kendali yang hanya menyediakan banyak pengaturan membuat pesantren harus memahami struktur sistem sebelum memperoleh manfaat. Produk perlu memandu langkah berikutnya, memakai bahasa kerja pesantren, membuka kompleksitas secara bertahap, dan tetap memberi ruang bagi kebutuhan pesantren yang beragam.

Model utama pada PRD ini adalah **platform layanan dengan aktivasi bertahap**: tenant dapat mulai dari identitas dan situs publik, kemudian menyalakan modul saat kebutuhan serta kesiapan datanya sudah jelas. Satu tenant mewakili satu mandat organisasi atas data; unit berada di bawah tenant jika kewenangannya memang sama. Badan yang memiliki kewenangan data mandiri memakai ruang tenant terpisah. Laporan lintas tenant memerlukan mandat tersendiri. Semua permukaan wajib menjaga isolasi tenant dan menampilkan status serta tindakan berikutnya dengan jelas.

## 2. Bukti, inferensi, dan asumsi

### 2.1 Fakta repo historis (aplikasi lama)

| Fakta repo | Bukti yang diperiksa | Batas makna |
|---|---|---|
| Host pusat dan host tenant sudah dibedakan pada rute root; tenant tipe sistem menuju alur login, tipe lain menampilkan landing tenant. | [`routes/web.php`](../../routes/web.php#L51-L64) | Ini fakta alur kode, bukan bukti pengalaman pengguna sudah sederhana atau konsisten. |
| Panel platform telah mendaftarkan resource tenant, invoice, aktivasi modul, dan halaman platform lain. | [`app/Providers/Filament/AdminPanelProvider.php`](../../app/Providers/Filament/AdminPanelProvider.php#L55-L96) | Pendaftaran resource tidak membuktikan semua kebutuhan support/monitoring telah terpenuhi. |
| Pengelolaan tenant punya resource khusus. | [`app/Filament/Resources/Tenants/TenantResource.php`](../../app/Filament/Resources/Tenants/TenantResource.php) dan [`app/Models/Tenant.php`](../../app/Models/Tenant.php) | Struktur field perlu dipetakan kembali terhadap informasi tenant yang benar-benar dibutuhkan. |
| Modul dikelola melalui pusat modul, aktivasi tenant, service, dan konfigurasi tersendiri. | [`app/Filament/Pages/PusatModul.php`](../../app/Filament/Pages/PusatModul.php), [`app/Filament/Pages/AktivasiModulTenant.php`](../../app/Filament/Pages/AktivasiModulTenant.php), [`app/Services/ModuleService.php`](../../app/Services/ModuleService.php), [`config/tenant_modules.php`](../../config/tenant_modules.php) | Perlu validasi dengan pengguna apakah pembagian dan istilah modul masuk akal. |
| Tenant telah memiliki builder situs dan konten CMS seperti profil, artikel, galeri, serta komentar. | [`Modules/CMS/app/Filament/Pages/WebsiteBuilder.php`](../../Modules/CMS/app/Filament/Pages/WebsiteBuilder.php), [`Modules/CMS/app/Http/Controllers/TenantLandingPageController.php`](../../Modules/CMS/app/Http/Controllers/TenantLandingPageController.php), [`Modules/CMS/app/Services/TenantWebsiteService.php`](../../Modules/CMS/app/Services/TenantWebsiteService.php) | Keberadaan CMS tidak menjamin editor mudah dipakai atau mendukung semua kebutuhan publik. |
| Sudah ada konsep integrasi situs eksternal dengan layanan platform melalui subdomain, embed, atau API. | [`docs/integrations/PLAN-INTEGRASI-WEBSITE.md`](../integrations/PLAN-INTEGRASI-WEBSITE.md) | Dokumen itu berstatus perencanaan; jangan menganggap semua pola sudah tersedia di produksi. |
| Panduan onboarding yang ada melibatkan pembuatan tenant, pengaturan domain/modul, DNS, kredensial, branding, dan input data. | [`docs/onboarding/PANDUAN-ONBOARDING-TENANT.md`](../onboarding/PANDUAN-ONBOARDING-TENANT.md) | Panduan adalah bukti beban langkah yang direncanakan, bukan pengukuran lama onboarding aktual. |
| Invoice platform dan pengaturan notifikasi tersedia sebagai permukaan yang berbeda dari pengumuman dukungan lintas tenant. | [`PlatformInvoiceResource.php`](../../app/Filament/Resources/Billing/PlatformInvoiceResource.php), [`PengaturanNotifikasi.php`](../../app/Filament/Pages/PengaturanNotifikasi.php) | Donasi dan pengumuman resmi membutuhkan model dan alur produk yang ditetapkan, bukan sekadar mengganti label. |

Fakta di atas menjelaskan aplikasi lama yang memakai Filament dan menjadi baseline eksplorasi awal; ini bukan sumber kebenaran untuk status UI Laravel v2.

### 2.1.1 Fakta implementasi Laravel v2 yang ditinjau

| Observasi kode | Bukti | Batas makna |
|---|---|---|
| Platform v2 memakai rute/controller dan Blade view terpisah untuk ruang `/platform` dan ruang tenant. | Sumber historis: `apps/platform-v2/routes/web.php`, `apps/platform-v2/app/Http/Controllers/Platform/PlatformConsoleController.php`, `apps/platform-v2/app/Http/Controllers/Tenant/TenantConsoleController.php` (tidak tersedia pada checkout ini). | Bentuk kode tidak membuktikan navigasi atau alur sudah lolos uji pengguna. |
| Tindakan platform diikat ke middleware permission per rute; kode juga memisahkan role/permission, MFA, dan audit platform. | Sumber historis: `apps/platform-v2/app/Http/Middleware/EnsurePlatformPermission.php`, `apps/platform-v2/app/Auth/PlatformRole.php`, `apps/platform-v2/app/Http/Controllers/Platform/PlatformMfaController.php`, `apps/platform-v2/app/Support/PlatformAudit.php` (tidak tersedia pada checkout ini). | Implementasi tetap perlu uji negative-access, konfigurasi, migrasi, dan tenant lintas konteks sebelum produksi. |
| V2 memiliki editor profil publik tenant dan editor halaman teks sederhana dengan draf/preview/publikasi, riwayat revisi, pemulihan, serta halaman publik berbasis slug. Domain login dan situs publik dipisahkan, diverifikasi secara independen, dan diarahkan ke rute sesuai tujuannya. Metadata canonical dan sosial dirender dari URL yang dipakai pengunjung. | Bukti historis berasal dari `apps/platform-v2` yang tidak tersedia pada checkout ini. | Snapshot publik disimpan pada cache per tenant selama maksimal 60 detik dan dibersihkan setelah publikasi/pemulihan; tes lokal historis memeriksa isolasi cache dan kesegaran konten, bukan manfaat performa kuantitatif. Tes domain kustom dan metadata situs lulus secara lokal melalui gate G56–G59; ini tidak membuktikan DNS publik atau staging. Implementasi halaman masih editor teks sederhana; builder halaman/artikel/galeri, blok, dan templat belum tersedia. DNS publik, sertifikat TLS, audit aksesibilitas formal pada browser/pembaca layar, benchmark performa, dan staging belum diverifikasi. Baseline statis landing G55 tidak membuktikan kesesuaian WCAG penuh. CMS aplikasi lama tidak menjadi bukti kapabilitas v2. |
| Permintaan kontribusi punya jalur bank manual, pelaporan transfer tenant, dan konfirmasi nominal oleh operator berbeda dari pembuat permintaan; tes fitur lokal memeriksa pemisahan nominal, idempotensi periode, dan layanan tetap aktif. | Bukti historis berasal dari `apps/platform-v2` yang tidak tersedia pada checkout ini. | Tidak ada bukti integrasi pembayaran otomatis; penerima/tata kelola/tanda terima masih TBD; kode lokal bukan bukti kesiapan produksi. |
| Pemeriksaan kesehatan tenant dipicu oleh operator; permintaan dukungan dan status layanan tersedia sebagai permukaan berbeda. | Bukti historis berasal dari `apps/platform-v2` yang tidak tersedia pada checkout ini. | Bukan monitoring kontinu, SLA, atau sinyal aktivitas santri. Definisi dan kapasitas support masih perlu persetujuan. |

Status implementasi per kelompok ID, batas fitur lokal, dan kebutuhan serah terima pemilik dirinci pada crosswalk PRD–implementasi v2 historis; berkas crosswalk tidak tersedia pada checkout ini.

### 2.2 Temuan Graphify

Graphify terarah memetakan kode `apps/platform-v2` dan `packages/pesantren-design-system`: 1.186 node dan 2.798 tautan mentah. Laporan klaster memuat 136 komunitas dan 2.763 sisi sesudah pembentukan graph. Pemeriksaan tidak menemukan ujung relasi yang hilang; empat *self-loop* tercatat. Peta Graphify v2 dan hasil `graphify-out/v2-scoped/` bersifat historis dan tidak tersedia pada checkout ini; source aktual tetap menjadi rujukan saat development.

Temuan tersebut **bukan penilaian kualitas produk atau bukti dampak bisnis**. Ekstraksi memakai `--code-only`, sehingga panduan, stylesheet CSS, dan sebagian templat Blade tidak dipetakan secara semantik. Graphify hanya alat navigasi; perilaku aktual tetap diperiksa pada source, hasil verifikasi, dan lingkungan yang sesuai. Graph lama yang mencampur kode v2 dengan modul legacy tidak dipakai sebagai dasar temuan di atas.

### 2.3 Inferensi dan asumsi produk

- **Inferensi:** onboarding yang mengharuskan pesantren memahami tenant, paket, toggle modul, DNS, branding, dan data sejak awal kemungkinan menambah hambatan. Ini diturunkan dari urutan pada panduan, bukan hasil uji pengguna.
- **Asumsi untuk rancangan:** setiap pesantren memerlukan satu catatan identitas tenant yang menjadi sumber kebenaran bagi kontak, alamat, domain, status layanan, dan pemilik akun.
- **Keputusan scope saat ini:** website resmi tidak menampilkan pembayaran, penagihan, atau permintaan kontribusi. Model komersial setelah demo masih terbuka antara SaaS berbayar dan akses gratis dengan kontribusi infrastruktur yang benar-benar sukarela.
- **Pertimbangan model kontribusi:** bila kontribusi sukarela dipilih, layanan tetap berjalan ketika kontribusi belum diberikan dan pencatatannya harus terpisah dari tagihan layanan, dana milik tenant, donasi publik tenant, zakat, infak, atau kewajiban kontraktual lain. Ini belum menjadi alur publik.
- **Belum diputuskan:** badan penerima hukum, akad/ketentuan, izin atau klasifikasi penghimpunan yang relevan, perlakuan pengembalian, bentuk tanda terima, dan apakah ada biaya layanan wajib terpisah. Keputusan tersebut harus ditelaah sebelum publikasi atau pengumpulan diperluas.
- **Belum diketahui:** definisi “monitoring aktif”, sumber sinyal uptime/availability, siapa yang merespons, target waktu, serta kapan angka 24/7 atau 99% dapat dipublikasikan.

### 2.4 Sintesis riset terbaru


Tiga bahan yang diberikan pemilik produk ditelaah: `Dokumentasi_Lengkap_Pesantren_Online.md` (versi 1.1, 29 November 2026), `Riset_Sistem_Lembaga_Islam_Indonesia.md`, dan `Laporan_Final_Sistem_Lembaga_Islam_Indonesia_2026-11-29.pdf`. Bahan tersebut berada di luar checkout aktif saat ini. PDF adalah konsolidasi terbaru dan memperluas Markdown riset: 65 alur, 38 modul, 68 kelompok kebutuhan asal (35 umum, 21 perjalanan/dana sosial, 12 pasar komunitas; 54 terinci dan 14 sebagian), serta 143 entri rujukan dengan 140 URL unik. Angka ini menggambarkan isi laporan, bukan jumlah lembaga yang membutuhkan fitur, tingkat adopsi, atau komitmen pembangunan.

Riset menyarankan produk dimulai dari satu alur dengan pemilik proses, kejadian nyata, pengecualian, keluaran, dan hasil yang dapat diperiksa. Peran, unit, periode kewenangan, status persetujuan, kejadian pelaksanaan, penerimaan, dan rekonsiliasi perlu dibedakan. Inti bersama yang layak diuji adalah identitas dan hubungan orang, unit/peran, permintaan/persetujuan, komunikasi, arsip, audit, ekspor, dan alih petugas. Modul pendidikan, asrama, dana sosial, perjalanan, wakaf, perpustakaan, dan ekonomi komunitas menjadi katalog kandidat yang diaktifkan sesuai mandat serta kesiapan.

Status bukti: sumber tertulis, SOP lokal, studi kasus, dan dokumentasi vendor mendukung pemetaan kebutuhan tertentu. Prioritas, skenario, urutan kerja, serta kriteria manfaat adalah rekomendasi untuk diuji. Laporan menyatakan belum melakukan wawancara baru, observasi kerja, uji akun lembaga, pengukuran biaya lapangan, atau survei adopsi nasional. Aturan yang berubah dan koneksi ke sistem pemerintah harus diperiksa kembali untuk jenis lembaga, versi, dan tanggal penerapan.

### 2.5 Penyelarasan dengan usulan PRD v1.0

Bagian ini adalah rekonsiliasi historis untuk menjaga jejak keputusan, bukan sumber urutan pembangunan aktif. Urutan aktif mengikuti §0.5, §2.6, dan §10 pada PRD ini.

Dokumen `_dokumen/PRD_Pesantren_Online.md` bertanggal 29 November 2026 dan berstatus **usulan untuk persetujuan pemilik produk**; salinannya tidak tersedia pada checkout aktif saat ini. Dokumen itu memberi konteks historis tentang fondasi dua lembaga, layanan jadwal–presensi, dukungan, operasi dan pemulihan, lalu pilot terbatas. Pemetaan berikut menyelaraskan kebutuhan tanpa menghapus ID PRD ini atau mengubah usulan menjadi kebijakan yang telah disetujui.

| Usulan F | Pemetaan ke PRD ini | Perlakuan |
|---|---|---|
| F01 — landing, demo, pendaftaran dan ketentuan | WEB-01–WEB-04 | Perjelas konteks modul/demo pada permohonan dan cegah pengiriman ganda. |
| F02 — pendaftaran, pemeriksaan mandat dan undangan | TEN-01, TEN-04, WFL-01, WFL-03 | Catat pemeriksa, izinkan penggantian undangan kedaluwarsa, cegah duplikasi permohonan. |
| F03 — login, pemulihan, MFA, keanggotaan unit | TEN-04, WFL-01, WFL-03 dan keamanan/otorisasi | Akun multi-penugasan memilih konteks; pencabutan mandat memutus akses terkait tanpa menghapus atribusi historis. |
| F04 — direktori dan ringkasan lembaga | TEN-05, SUP-01–SUP-04, MOD-01–MOD-06, DON-01–DON-06 | Tampilkan status hanya dengan sumber, waktu, definisi dan izin yang jelas. |
| F05 — modul per unit dan kanal | MOD-01–MOD-06, WFL-01, WFL-03 | Aktivasi terikat tenant/unit, memeriksa ketergantungan, memiliki tanggal efektif, dan tidak mengubah tenant lain. |
| F06 — situs/aplikasi, identitas dan subdomain | TEN-03, CMS-01–CMS-06 | Kegagalan kanal menyebut sebab dan pemilik tindak lanjut; pratinjau mendahului penerbitan. |
| F07 — aturan donasi, rekening dan persetujuan | DON-01–DON-06, WFL-04 | **Konflik kebijakan:** F07 mengusulkan kewajiban layanan; keputusan pemilik produk sebelumnya menetapkan kontribusi sukarela dan layanan tetap berjalan. Keputusan sebelumnya tetap berlaku sampai diubah secara eksplisit. |
| F08 — transfer manual, rekonsiliasi dan koreksi | DON-03–DON-06, WFL-02, WFL-04 | Perlu idempotensi pencocokan, alokasi, saldo belum teralokasi, koreksi/pengembalian dan pemeriksa berbeda; penerima serta tata kelola harus disetujui. |
| F09 — pemberitahuan per lembaga/modul | COM-01–COM-04 | Periksa audiens sebelum kirim; ulangi hanya kegagalan relevan tanpa menggandakan efek. |
| F10 — monitoring, tiket dan akses dukungan | SUP-01–SUP-05, COM-03–COM-04 | Ikat tiket ke pemilik/status; akses ke isi tenant harus sementara, berizin, tercatat dan berakhir otomatis. |
| F11 — jadwal, presensi dan rekap | WFL-01–WFL-05, PIL-01–PIL-02 | Belum terbukti tersedia sebagai modul v2. Tambahkan kandidat `OPS-01` P0 untuk pilot; jangan anggap sudah diimplementasikan. |
| F12 — ekspor, cadangan, pemulihan dan penutupan | WFL-06, PIL-02, privasi/operasi | Jadikan gerbang sebelum data nyata: ekspor terbuka dan cocok; simulasi pemulihan membuktikan tenant lain tetap utuh. |
| F13 — domain khusus, templat dan analitik | TEN-03, TEN-06, MOD-06, CMS-06 | Bertahap; analitik harus minimal, terdefinisi, berizin dan tidak memakai isi data santri. |

F07/F08, konsekuensi keterlambatan dan penerima rekening tetap berstatus **perlu keputusan**. Nilai rupiah dalam sumber hanya untuk uji sintetis. F11 dan pemulihan F12 adalah kebutuhan usulan, bukan bukti implementasi ataupun kesiapan produksi.

## 2.6 Project MVP — website resmi, demo, platform, dan tenant

Bagian ini menetapkan urutan pembangunan, bukan komitmen membangun seluruh SaaS sekaligus. **Irisan aktif saat ini adalah website resmi Pesantren.online dan panel admin pusat.** Demo publik ditunda; katalog dan aktivasi modul dikerjakan sebagai fondasi modular pusat, sedangkan aplikasi tenant/mitra mengikuti gerbang berikutnya. Kode lama, panel lama, dan rute lama hanya menjadi bahan evaluasi; tidak ada yang menjadi kontrak produk tanpa requirement dan acceptance pada PRD ini.

### Sasaran MVP bertahap

1. Pengunjung memahami Pesantren.online, siapa yang dilayani, manfaat awal, dan langkah konsultasi.
2. Website resmi memiliki jalur konsultasi yang jelas; jalur menuju demo publik disimpan sebagai rencana tertunda dan tidak dianggap readiness.
3. Tim platform dapat menyelesaikan tugas pusat melalui panel admin: lead, konten, registry tenant, domain, katalog modul, support, audit, dan monitoring.
4. Modul platform dapat dikatalogkan, diberi status kesiapan, prasyarat, dan dependensi yang jujur sebelum ada aktivasi tenant.
5. Pengembangan website, sistem, dan aplikasi tenant/mitra dimulai bersama pemilik produk setelah keputusan modular dan bukti fondasi pusat tersedia.
6. Asy-Syifaa Wal Mahmuudiyyah menjadi kandidat pilot awal, bukan tenant aktif atau studi kasus sebelum eksekusi dan persetujuan selesai.

### Batas tahap website resmi

Fondasi aktif mencakup beranda, penjelasan produk, katalog modular yang tidak melebih-lebihkan kesiapan, konsultasi, blog, legal, privasi, aksesibilitas, SEO, status konten, analitik dasar yang tidak memproses data santri, serta panel admin pusat. Atas arahan pemilik produk pada 20 Desember, satu irisan lokal SIS dibangun pada branch kerja untuk target lingkungan demo. Demo publik tetap tertutup dan SIS belum menjadi tenant production/pilot. Tahap ini **belum** mencakup pembayaran, kontribusi, penagihan, seluruh modul operasional tenant, penggunaan data santri nyata, klaim uptime 99%, atau SLA yang belum terukur.

### Permukaan produk menurut tahap

| Permukaan | Tahap | Pengguna | Kontrak utama |
|---|---|---|---|
| Website pusat | Fase 1 — prioritas pertama | Pengunjung dan calon mitra | Nilai produk, konsultasi, legal, SEO, aksesibilitas, blog, dan status kesiapan tanpa klaim yang belum terbukti |
| Panel admin pusat | Fase 2 — sesudah website pusat | Tim Pesantren.online | Lead, konten, tenant registry, domain, katalog/aktivasi modul, support, audit, dan status layanan |
| Demo publik | Ditunda | Calon lembaga setelah keputusan dibuka | Data sintetis/disetujui, reset, label demo, bantuan, dan CTA tindak lanjut |
| Ruang kerja tenant | Sesudah fondasi pusat | Admin/pengelola mitra | Identitas, onboarding, domain, website, modul aktif, dan hak akses terisolasi |
| Website/sistem/aplikasi tenant | Pilot dan perluasan | Lembaga mitra dan penggunanya | Konten terbit, alur operasional yang dipilih, ekspor, pemulihan, dan support |

### Arsitektur bertahap

Laravel tetap menjadi sumber kebenaran akun, tenant, domain, izin, aktivasi modul, CMS, dan alur layanan. Sesuai urutan kerja pemilik produk, Fase 1 menyelesaikan Website Pusat dan Fase 2 menyelesaikan `/platform` sebagai panel admin pusat. Keduanya dapat diuji tanpa menunggu seluruh modul operasional. Demo memakai lingkungan dan data yang dapat di-reset hanya setelah modul, data demo, dan keputusan pembukaan disetujui. Tenant, file, cache, job, notifikasi, AI knowledge, ekspor, dan audit selalu memiliki konteks tenant atau pusat yang eksplisit.

Setiap resource tenant wajib memakai tenant context di query, policy, binding, file, cache, job, notifikasi, dan ekspor. UI boleh menyembunyikan menu, tetapi server tetap memeriksa izin pada setiap permintaan. Domain publik, domain login, domain demo, dan domain integrasi dicatat sebagai tujuan terpisah dengan status verifikasi sendiri.

### Roadmap MVP

| Fase | Hasil | ID utama | Gerbang selesai |
|---|---|---|---|
| 0. Keputusan scope | positioning pesantren-first, CTA, status modul, model demo, batas harga/kontribusi, dan klaim layanan | WEB-01, WEB-02, MOD-01, SUP-03 | keputusan owner tercatat; website tidak memuat klaim yang belum terbukti |
| 1. Website Pusat dan CMS blog | halaman publik aktif, konsultasi, legal, blog/SEO, aksesibilitas, performa dasar, serta publikasi konten pusat | WEB-01–WEB-04, CMS-02 | pengunjung memahami produk dan menyelesaikan konsultasi; draf blog tetap privat sampai diterbitkan |
| 2. Panel Admin Pusat | lead, konten pusat, tenant registry, domain, katalog/aktivasi modul, support, audit, dan status layanan terukur | TEN-01–TEN-05, MOD-01–MOD-04, COM-01–COM-04, SUP-01–SUP-04 | staf berwenang menyelesaikan alur pusat tanpa akses tenant yang salah |
| 3. Modularisasi tenant/mitra | kontrak modul, prasyarat, aktivasi, isolasi tenant, dan alur onboarding yang disepakati | TEN-01–TEN-07, MOD-01–MOD-06, WFL-03/WFL-06 | modul dapat diaktifkan sesuai izin dan tenant sintetis lulus isolasi serta pemulihan |
| 4. Demo publik | demo penuh untuk modul yang sudah disetujui dan diverifikasi; **ditunda sampai Fase 1–3 siap** | WEB-05, PIL-02 | data demo aman, reset teruji, batasan demo jelas, dan keputusan pembukaan disetujui |
| 5. Rencana tenant/mitra dan pilot | rencana pengembangan tenant/mitra, pemilik proses, tahapan onboarding, serta satu alur pilot yang disepakati | TEN-01–TEN-07, PIL-01–PIL-03 | mitra menyetujui scope, akses, baseline, kondisi berhenti, dan hasil uji |
| 6. Perluasan dan operasi | modul tambahan, monitoring terukur, backup/restore, SLA, model komersial, dan tenant lain | MOD-03–MOD-06, SUP-03–SUP-05, DON-01–DON-06 | bukti teknis, keputusan komersial/legal, dan kapasitas support disetujui |

Fase dapat berjalan tumpang tindih hanya setelah gerbang sebelumnya memiliki bukti yang cukup. Setiap fase menghasilkan artefak tinjauan internal seperti preview lokal atau alur kecil yang dapat ditinjau. Artefak ini tidak membuka demo publik `demo.pesantren.online`; kesiapan produksi tetap memerlukan bukti sesuai gerbang fase.

### To-do list MVP saat ini

- [ ] Menetapkan copy pesantren-first dan CTA tunggal website resmi.
- [ ] Menetapkan halaman minimum website pusat: beranda, cara kerja, modul, keamanan/privasi, FAQ, kontak, dan blog.
- [x] Memisahkan pengembangan lokal SIS untuk target demo dari keputusan membuka `demo.pesantren.online`: implementasi berada pada branch pengembangan dan demo publik tetap tertutup sampai `WEB-05`/`PIL-02` lulus.
- [x] Mengimplementasikan irisan teknis P0 SIS lokal sesuai [dokumen SIS](SIS-MVP-SANTRI.md), termasuk handoff PPDB, lifecycle/approval status, Alumni, pembatas tenant pada alur yang diuji, dan penugasan pengabdian fleksibel.
- [ ] Memvalidasi aturan P1 penugasan pengabdian, koreksi pasca-approval, status awal nonaktif via import, matriks role × tenant, dan penerimaan workflow bersama pemilik proses/pilot.
- [ ] Menetapkan status publik modul: tersedia, pilot terbatas, dalam pengembangan, direncanakan, atau belum didukung.
- [ ] Menetapkan model komersial sementara tanpa menampilkan pembayaran sebelum keputusan owner/legal.
- [ ] Memvalidasi sitemap, metadata, structured data, performa, keyboard, ponsel, dan alternatif teks media yang disetujui untuk tiap aset.
- [ ] Memvalidasi scope panel admin pusat: lead, konten, tenant registry, domain, katalog/aktivasi modul, support, audit, dan monitoring.
- [ ] Menetapkan tenant pilot Asy-Syifaa, pemilik proses, izin, data uji, dan kondisi berhenti.
- [ ] Menyusun kontrak tenant, domain, role, modul, ekspor, pemulihan, dan support sebelum tenant produksi.
- [ ] Menyiapkan monitoring dan baseline sebelum mengiklankan uptime 24/7 atau 99%.

### Metrik MVP

Tahap website mengukur pemahaman pesan utama, klik konsultasi, penyelesaian formulir, kualitas lead, error publikasi, waktu muat, aksesibilitas tugas inti, dan penggunaan konten. Tahap demo baru menambah penyelesaian guided tour, reset berhasil, error sesi, dan permintaan tindak lanjut setelah keputusan pembukaan dibuat. Tahap tenant baru mengukur setup, publikasi, isolasi, ekspor, pemulihan, dan hasil pilot. Tidak ada metrik yang menyimpulkan mutu atau keaktifan pesantren dari isi data santri.

## 3. Visi dan hasil produk

### Visi

Pesantren dapat memulai layanan digitalnya tanpa harus menjadi ahli sistem: pahami langkah awal, siapkan informasi pokok, tampilkan wajah pesantren, lalu aktifkan kemampuan tambahan sesuai kebutuhan dan kesiapan.

### Hasil yang diinginkan

| ID | Hasil | Pengukuran awal |
|---|---|---|
| O1 | Pesantren baru paham cara memulai dan mampu menyelesaikan setup dasar dengan bantuan sesedikit mungkin. | Waktu menuju situs/ruang tenant siap, persentase onboarding selesai, langkah yang memerlukan bantuan. Baseline dan target ditetapkan setelah uji coba. |
| O2 | Superadmin mengetahui keadaan tenant dan tindakan berikutnya dari satu tempat. | Waktu menemukan status tenant, kelengkapan profil, domain, pembaruan, dan kasus dukungan. Baseline/target TBD. |
| O3 | Tenant dapat mengelola situs publik tanpa mengubah konfigurasi teknis atau data tenant lain. | Tingkat keberhasilan tugas edit-preview-publish dan insiden akses lintas tenant. Baseline/target TBD. |
| O4 | Modul tersedia dengan penjelasan kegunaan, prasyarat, dan konsekuensi aktivasi yang dipahami. | Rasio aktivasi yang berhasil dan permintaan bantuan terkait modul. Baseline/target TBD. |
| O5 | Komunikasi dan kontribusi ke platform tercatat secara transparan. | Persentase pengumuman terkirim/terbaca; kelengkapan catatan kontribusi dan tanda terima. Target TBD setelah klasifikasi hukum/model diputuskan. |

## 4. Pengguna dan kebutuhan utama

| Pengguna | Pekerjaan yang ingin diselesaikan | Kebutuhan desain |
|---|---|---|
| Pengelola/pengasuh pesantren | Memastikan layanan sesuai identitas, mandat, dan kebutuhan lembaga. | Ringkasan mudah dibaca, kontrol publikasi/keputusan, dan alih tugas saat pengurus berganti. |
| Admin/TU pesantren atau sekolah | Menyelesaikan setup, mengelola profil/konten, menemukan modul, dan menyiapkan keluaran yang diperlukan. | Checklist yang dapat dilanjutkan, pencegahan input ganda, pratinjau perubahan, serta jalur ekspor/pemulihan. |
| Pemilik proses: musyrif, guru, bendahara, pengurus program, atau relawan | Menyelesaikan satu pekerjaan harian dan menyerahkannya ke petugas berikutnya. | Antrean tugas menurut peran/unit/periode; status membedakan persetujuan dari tindakan atau serah terima nyata. |
| Pemeriksa/pimpinan unit atau yayasan | Meninjau persetujuan, pengecualian, bukti, dan ringkasan yang berada dalam mandatnya. | Pemisahan pengaju-pemeriksa untuk tindakan sensitif; rekap dapat ditelusuri ke bukti dan unit sumber. |
| Wali, peserta, jamaah, atau donatur | Melihat informasi dan catatan yang memang terkait dengan dirinya atau yang dipublikasikan. | Hubungan diverifikasi, akses terbatas pada catatannya, kanal alternatif bila tidak memakai aplikasi. |
| Operator konten | Memperbarui artikel, galeri, pengumuman dan halaman situs. | Editor aman, preview nyata, alur draf-terbit, riwayat versi dan pemulihan yang jelas. |
| Superadmin platform | Mengelola tenant, layanan, modul, komunikasi dan dukungan. | Daftar kerja terpadu, filter status, tindakan tercatat dan pembatasan hak akses. |
| Tim support/teknis | Mendiagnosis masalah dan memberi tindak lanjut yang dapat dilacak. | Konteks tenant, riwayat kasus, prioritas, status, pemilik kasus, dan catatan internal yang tidak terlihat oleh tenant. |
| Pengunjung publik / calon santri | Menemukan informasi resmi pesantren dan tindakan publik yang tersedia. | Situs ringan, responsif, informasi kontak jelas, aksesibilitas, batas publik dan privat yang tegas. |

## 5. Prinsip produk dan pengalaman

1. **Mulai dari pekerjaan, bukan daftar menu.** Beranda tenant menunjukkan langkah berikutnya, status setup, dan pekerjaan yang tertunda.
2. **Bertahap, bukan membebani.** Setup awal meminta informasi minimum. Pilihan lanjutan muncul saat relevan.
3. **Bahasa operasional pesantren.** Pakai istilah yang dipahami pengelola; istilah teknis disertai penjelasan dan tidak menjadi hambatan.
4. **Aman secara bawaan.** Tenant hanya melihat data dan tindakan yang menjadi haknya; akses ditolak jika tidak secara eksplisit diizinkan. Izin diperiksa pada tiap permintaan dan tindakan sensitif dicatat, sejalan dengan panduan OWASP.
5. **Jelas sebelum terbit atau mengubah layanan.** Preview, konfirmasi, dampak perubahan, serta pemulihan ditampilkan sebelum tindakan berisiko.
6. **Nyaman di ponsel dan jaringan terbatas.** Tugas umum singkat, halaman ringan, data penting punya status yang dapat dipahami tanpa grafik berat.
7. **Situs dan sistem login dipisahkan secara konseptual.** Pengunjung melihat situs publik; staf masuk ke ruang sistem yang aman. Domain dan integrasi eksternal mengikuti verifikasi kepemilikan serta aturan tenant.
8. **Tampilan data mengikuti pekerjaan.** Konsol pengelola menjadi desktop-first pada tahap ini. Tabel lebar tidak boleh memotong kolom penting atau memaksa pengguna menebak. Prioritaskan kolom inti, pencarian/filter/paginasi, dan tampilan detail per record; di layar kecil gunakan kartu atau detail bertahap. Jangan mengecilkan font hingga sulit dibaca demi mempertahankan tabel. Alur lapangan yang dipilih sebagai pilot tetap diuji pada ponsel karena petugas dapat bekerja di gerbang/asrama.
9. **Satu proses, satu sumber kebenaran.** Persetujuan, kejadian lapangan, penerimaan barang/dana, dan rekonsiliasi merupakan catatan berbeda yang saling merujuk. Pesan terkirim atau tombol ditekan tidak otomatis berarti proses bisnis selesai.

## 6. Arsitektur pengalaman produk

### A. Situs pusat Pesantren.online

Tujuan tahap aktif: membuat produk mudah dipahami, membangun kepercayaan, dan membuka jalur awal yang jelas menuju konsultasi. Halaman minimum: Beranda, Cara Kerja, Fitur/Modul, Untuk Siapa, Keamanan dan privasi, Bantuan/FAQ, Hubungi/ajukan konsultasi, serta status layanan jika produk memilih mempublikasikannya. Pembukaan demo publik `demo.pesantren.online` tetap keputusan dan tahap terpisah. Pengembangan lokal SIS pada branch merupakan pengecualian yang disetujui pemilik produk pada 20 Desember 2026 dan tidak mengubah gerbang publik `WEB-05`/`PIL-02`.

Ajakan utama harus tunggal dan konsisten: “Konsultasikan kebutuhan”. Situs tidak boleh mengklaim fitur, harga, kepatuhan, uptime, atau kisah pelanggan yang belum terverifikasi. Sebelum model harga atau pembukaan demo diputuskan, website hanya menyediakan konsultasi; tidak menampilkan checkout, tagihan, kontribusi, atau CTA demo.

### B. Ruang kerja superadmin

Navigasi dikelompokkan menurut pekerjaan:

- **Ringkasan layanan:** tenant memerlukan tindakan, status domain, setup, insiden, dan perubahan penting.
- **Pesantren/tenant:** identitas, alamat, kontak, domain, status layanan, pengelola utama, modul, dan riwayat perubahan.
- **Komunikasi:** pengumuman umum atau sasaran tenant, pembaruan teknis, pemeliharaan, status terkirim/terbaca, arsip.
- **Dukungan:** tiket/kasus, prioritas, penanggung jawab, percakapan tenant dan catatan teknis internal.
- **Modul:** katalog, status kesiapan, dokumentasi sederhana, prasyarat, aktivasi, dan ringkasan tenant pengguna modul.
- **Kontribusi:** permintaan kontribusi sukarela, pencatatan, rekonsiliasi bila relevan, dan tanda terima; terpisah dari tagihan kewajiban layanan.
- **Audit & pengaturan:** akun staf, izin, log tindakan, kanal notifikasi dan preferensi operasional.

### C. Ruang kerja tenant dan situs publiknya

Beranda tenant memakai checklist ringkas: lengkapi identitas, tentukan domain/alamat, siapkan situs, cek tampilan, publikasikan. Setelahnya, tampilkan kartu modul yang relevan dengan status dan penjelasan manfaat. Website publik memiliki editor/preview terpisah dari konten operasional; akun publik tidak boleh mengubah pengaturan platform.

## 7. Ruang lingkup dan persyaratan fungsional

Prioritas: **P0** = wajib untuk fondasi/versi pertama; **P1** = setelah alur dasar tervalidasi; **P2** = pengembangan lanjut. Setiap requirement memiliki kriteria penerimaan yang dapat diuji.

### 7.1 Situs pusat

| ID | Prioritas | Persyaratan | Kriteria penerimaan |
|---|---|---|---|
| WEB-01 | P0 | Menjelaskan masalah, manfaat, alur memulai, modul, dan cara menghubungi platform. | Pengunjung baru dapat menjawab “apa ini”, “cocok untuk siapa”, dan “langkah pertama apa” dari halaman utama tanpa login. |
| WEB-02 | P0 | Menyediakan jalur kontak/konsultasi dengan konteks kebutuhan pesantren. | Formulir meminta data minimum, menampilkan konfirmasi terkirim, mencegah pengiriman berulang yang tidak disengaja, dan mengarahkan ke kanal tindak lanjut yang benar. |
| WEB-03 | P1 | Menampilkan informasi layanan, perubahan, dan status gangguan yang telah disetujui untuk publik. | Informasi memiliki tanggal/status dan dapat diarsipkan; konten internal tidak muncul di situs pusat. |
| WEB-04 | P0 | Mendukung tampilan responsif, navigasi keyboard, label yang jelas, dan ukuran target interaksi sekurangnya sesuai WCAG 2.2 AA. | Audit tugas inti di lebar ponsel dan desktop; kontrol pointer memenuhi WCAG 2.2 SC 2.5.8 (24×24 CSS px dengan pengecualian yang berlaku). |
| WEB-05 | P1 | Menyediakan jalur ke demo publik `demo.pesantren.online` setelah demo disetujui untuk dibuka. | Demo memakai data sintetis atau data yang disetujui, memiliki label “demo”, dapat di-reset, tidak tercampur dengan tenant produksi, menjelaskan batasan demo, dan mengarahkan pengguna ke konsultasi/tindak lanjut. |

### 7.2 Tenant dan onboarding superadmin

| ID | Prioritas | Persyaratan | Kriteria penerimaan |
|---|---|---|---|
| TEN-01 | P0 | Superadmin dapat membuat dan memperbarui identitas tenant: nama resmi/publik, pengenal, status, penanggung jawab, dan kontak utama. | Field wajib/opsional jelas; validasi mencegah identifier bentrok; perubahan menampilkan konfirmasi dan tercatat dalam audit. |
| TEN-02 | P0 | Superadmin dapat mengelola alamat tenant dengan tujuan alamat yang jelas (korespondensi/lokasi utama bila perlu). | Alamat dapat disimpan/diubah; format dan label tidak ambigu; tenant lain tidak dapat membaca atau mengubahnya. |
| TEN-03 | P0 | Domain situs publik dan domain sistem/login dibedakan dan status verifikasinya terlihat. | Setiap domain menampilkan nilai, tujuan, status verifikasi, instruksi dan pemilik tindak lanjut. Kepemilikan dibuktikan dengan tantangan TXT DNS yang dapat diputar dan diaudit. Tenant dan admin awal boleh disiapkan serta diakses melalui subdomain platform terkelola sebelum TXT domain khusus lolos; domain khusus yang belum lolos tetap ditolak untuk login dan situs publik serta tidak boleh menerima undangan admin. Perubahan domain dicatat. DNS dan sertifikat tetap memiliki status terpisah. |
| TEN-04 | P0 | Onboarding berbentuk tahapan dengan indikator selesai, simpan dan lanjutkan, penanggung jawab, serta bantuan kontekstual. | Pengguna bisa meninggalkan setup lalu kembali tanpa kehilangan data yang sudah tersimpan; langkah yang belum perlu tidak menghalangi publikasi tahap awal. |
| TEN-05 | P1 | Ringkasan tenant menyatukan profil, domain, modul, aktivitas, dukungan, notifikasi penting dan riwayat. | Superadmin dapat menemukan status utama tenant tanpa berpindah ke banyak resource; setiap status mengarah ke tindak lanjut terkait. |
| TEN-06 | P1 | Sistem memberi status aktivitas tenant yang dapat dijelaskan dan tidak memberi kesan pengawasan atas isi data santri. | Setiap indikator punya definisi, sumber, waktu pembaruan, dan batas interpretasi; sinyal sensitif tidak ditampilkan tanpa kebutuhan dan hak akses. |

### 7.3 Komunikasi dan informasi teknis

| ID | Prioritas | Persyaratan | Kriteria penerimaan |
|---|---|---|---|
| COM-01 | P0 | Superadmin dapat membuat pengumuman dengan audiens, judul, isi, kategori, waktu berlaku, dan tingkat urgensi. | Sebelum kirim, pratinjau menampilkan target dan isi; penerima yang salah dapat dicegah lewat ringkasan konfirmasi. |
| COM-02 | P0 | Tenant memiliki kotak masuk notifikasi dan arsip pesan platform. | Pesan berstatus baru/dibaca/diarsip; pengumuman mendesak tetap ditemukan; pengguna tenant hanya melihat pesan untuk tenantnya. |
| COM-03 | P1 | Pesan teknis memisahkan tindakan yang perlu dilakukan tenant dari catatan internal platform. | Pesan tenant tidak menampilkan catatan internal; pesan berisi dampak, waktu, langkah yang perlu dilakukan, dan kanal bantuan jika relevan. |
| COM-04 | P1 | Sistem mencatat status pengiriman dan pembacaan per kanal bila kanal mendukungnya. | Superadmin dapat membedakan dibuat, terantre, terkirim, gagal, dan dibaca; kegagalan dapat dicoba ulang dengan aman. |

### 7.4 Dukungan, teknis, dan monitoring

| ID | Prioritas | Persyaratan | Kriteria penerimaan |
|---|---|---|---|
| SUP-01 | P0 | Tenant dapat membuka kasus dukungan dengan kategori, ringkasan, dampak, uraian, dan lampiran yang dibatasi aman. | Nomor kasus dan status tampil setelah pengiriman; tenant dapat melihat percakapan dan pembaruan kasusnya saja. |
| SUP-02 | P0 | Tim platform dapat menugaskan, mengategorikan, memprioritaskan, memberi status, dan mencatat penyelesaian kasus. | Perubahan status memiliki waktu dan pelaku; catatan internal dibedakan jelas dari balasan yang dilihat tenant. |
| SUP-03 | P1 | Ringkasan operasional menunjukkan sinyal kesehatan layanan yang relevan: ketersediaan endpoint, antrean/notifikasi gagal, domain atau sertifikat bermasalah, serta tenant perlu tindak lanjut. | Setiap sinyal menyertakan sumber, waktu terakhir diperbarui, status, dan tindakan; tidak menyebut “tenant aktif” berdasarkan aktivitas santri kecuali ada dasar kebutuhan, persetujuan, dan kebijakan privasi. |
| SUP-04 | P1 | Peristiwa teknis yang berdampak pada tenant dapat dihubungkan ke insiden, pengumuman, dan kasus dukungan. | Operator dapat melihat tenant terdampak dan status komunikasi/tindak lanjut pada satu insiden tanpa mengekspos data tenant lain. |
| SUP-05 | P2 | Menetapkan target respons/penyelesaian setelah kapasitas support dan kelas prioritas disepakati. | SLA hanya ditampilkan setelah ada definisi jam layanan, kalender, prioritas, pengecualian, dan sumber daya penanggung jawab yang disetujui. |

### 7.5 Modul dan aktivasi

| ID | Prioritas | Persyaratan | Kriteria penerimaan |
|---|---|---|---|
| MOD-01 | P0 | Katalog menjelaskan fungsi modul dengan istilah pesantren, siapa pengguna utamanya, data/prasyarat, dan kesiapan. Pada website resmi, katalog adalah penjelasan roadmap sampai bukti pilot tersedia; bukan janji seluruh modul siap digunakan. | Pengguna dapat membedakan modul yang tersedia, pilot terbatas, dalam pengembangan, perlu persiapan, aktif, direncanakan, dan belum didukung; label tidak hanya berupa nama teknis. |
| MOD-02 | P0 | Admin tenant dapat meminta atau mengaktifkan modul yang diizinkan kebijakan platform. | Dampak dan prasyarat ditampilkan sebelum tindakan; sistem mencegah aktivasi jika persyaratan wajib belum ada serta menerangkan alasannya. |
| MOD-03 | P1 | Ada rekomendasi urutan aktivasi berdasar kesiapan, bukan kewajiban mengaktifkan semua modul ketika setup awal. | Pesantren dapat menyelesaikan setup dasar dan situs publik walau modul operasional lain belum diaktifkan. |
| MOD-04 | P1 | Superadmin mengelola status katalog, dependensi, versi/ketersediaan, dan tenant yang terdampak. | Perubahan status modul menghasilkan daftar tenant terdampak dan memerlukan konfirmasi/audit sebelum diterapkan. |
| MOD-05 | P2 | Integrasi modul dengan situs eksternal melalui subdomain, embed, atau API disediakan per kebutuhan dan tahap. | Token, domain yang diizinkan, batas laju, hak akses tenant, dan dokumentasi telah ditetapkan serta diperiksa sebelum integrasi dibuka. |
| MOD-06 | P1 | Katalog mencatat kelengkapan spesifikasi, dukungan per profil, prasyarat data/peran, dan keputusan build/buy/integrate untuk setiap modul. | Modul “sebagian/perlu validasi” tidak ditampilkan sebagai siap produksi; alasan memilih membangun fungsi khusus dibanding alat yang ada dapat ditelusuri. |

#### Irisan MVP Sistem Informasi Santri (SIS)

Requirement berikut disetujui untuk pengembangan lokal/branch pada 20 Desember 2026. Ini tidak membuka demo publik, tidak mengizinkan penggunaan data santri nyata, dan tidak menyatakan siap pilot. Detail temuan kode dan TODO ada di [SIS-MVP-SANTRI.md](SIS-MVP-SANTRI.md).

| ID | Prioritas | Persyaratan | Kriteria penerimaan |
|---|---|---|---|
| SIS-01 | P0 | Data santri memakai rekam dan tenant yang sudah ada, dengan data minimum untuk identifikasi, wali/kontak yang relevan, kelas/angkatan, serta hubungan ke riwayat status. | Query dan tindakan dibatasi ke tenant aktif; penambahan data anak sensitif memerlukan tujuan, dasar, dan keputusan field yang jelas; koreksi tidak menghapus riwayat perubahan yang perlu dipertahankan. |
| SIS-02 | P0 | Perubahan status santri dilakukan melalui alur domain yang menulis status terkini dan riwayat secara atomik. | Perubahan yang gagal tidak meninggalkan status tanpa riwayat; status tidak dapat diubah lewat field edit umum; tindakan sensitif memerlukan izin dan menyimpan pelaku, tanggal, serta alasan yang diwajibkan. |
| SIS-03 | P0 | Hasil penerimaan PPDB hanya membuat/mengaitkan santri melalui registrasi ulang yang memenuhi syarat. | Handoff dapat diulang tanpa santri ganda; calon, keputusan, dan santri tetap dapat ditelusuri; data/riwayat tenant lain tidak terbaca atau berubah. |
| SIS-04 | P0 | Kelulusan terfinal mengubah status santri dan membentuk rekam alumni tanpa menggandakan hasil. | Kelulusan/alumni idempoten dan atomik; penempatan kelas ditutup sesuai alur; rekam serta riwayat santri tetap tersedia bagi peran yang berhak. |
| SIS-05 | P1, validasi pilot tertunda | Pengabdian santri dicatat sebagai penugasan layanan terpisah yang tertaut ke Santri, dengan peran/tugas, unit, periode, dan status penugasan. Rekam berulang/rotasi didukung; akhir tugas tidak otomatis mengubah status utama Santri. | Tidak memakai tabel Khidmah pegawai sebagai data santri; riwayat penugasan tidak terhapus saat Santri keluar dari fase layanan atau menjadi alumni. Kewenangan approval/koreksi, pembimbing, perpanjangan, penutupan, dan aturan tiap lembaga harus divalidasi sebelum pilot. |

Catatan keputusan SIS-05 (21 Desember 2026): pemilik produk menjelaskan bahwa pengabdian umumnya masa tugas layanan sekitar satu tahun tanpa pembelajaran akademik, dengan tugas seperti pengajar, pengurus, atau pengasuh; sebagian pondok merotasi penugasan. Karena kebiasaan antarpondok belum dipastikan, irisan implementasi lokal memakai periode fleksibel dan tidak memaksakan durasi, jumlah, atau urutan rotasi universal. Ini mencatat arah model untuk branch/demonstrasi lokal, bukan persetujuan pilot atau kebijakan approval seragam.

### 7.6 Situs publik tenant / CMS

| ID | Prioritas | Persyaratan | Kriteria penerimaan |
|---|---|---|---|
| CMS-01 | P0 | Admin tenant dapat mengelola profil dasar: nama, logo, alamat publik, kontak, deskripsi, dan tautan resmi. | Pengguna melihat hasil preview sebelum terbit; data privat tidak otomatis ditampilkan pada halaman publik. |
| CMS-02 | P0 | Admin dapat membuat/mengubah halaman dan konten publik melalui draf, preview, dan publikasi. | Perubahan draf tidak langsung terlihat publik; publikasi menunjukkan ringkasan perubahan dan dapat dipulihkan ke versi sebelumnya atau dibatalkan lewat tindakan yang jelas. |
| CMS-03 | P0 | Halaman publik responsif, cepat dimuat, aman, memiliki metadata dasar, dan navigasi mudah. | Halaman dapat diakses tanpa login; rute admin tetap terlindungi; konten antartenant tidak tertukar. |
| CMS-04 | P1 | CMS menyediakan blok/templat yang menjaga konsistensi visual tanpa meminta pengguna memahami desain web. | Pengguna dapat mengganti urutan/isi blok yang diizinkan, melihat hasil langsung, dan kembali ke templat awal. |
| CMS-05 | P1 | Persetujuan komentar atau konten kiriman publik dapat diatur tenant. | Konten pengunjung tidak otomatis tampil bila moderasi aktif; penanggung jawab dan status moderasi terlihat. |
| CMS-06 | P2 | Tenant dapat memakai situs eksternal dan menyambungkan modul melalui metode integrasi yang disetujui. | Sistem memisahkan kepemilikan konten, domain, kredensial API, dan kewenangan publikasi; perubahan dicatat dan dapat dicabut. |

### 7.7 Donasi/kontribusi platform

| ID | Prioritas | Persyaratan | Kriteria penerimaan |
|---|---|---|---|
| DON-01 | P0 | Sistem memisahkan kontribusi sukarela dari kewajiban pembayaran layanan, paket, atau kontrak. | Tidak ada status tenant yang otomatis turun/nonaktif karena belum berdonasi; halaman dan pesan secara eksplisit menyatakan sifat sukarela bila itulah model yang diputuskan. |
| DON-02 | P0 | Permintaan kontribusi platform menyebut sifat sukarela, tujuan, penerima, periode, rekening bank resmi, logo bank, tanggal, dan petunjuk transfer manual. | Pengguna bisa memastikan penerima dan rekening sebelum transfer; layar tidak menyebut jumlah sebagai utang atau syarat mengakses layanan. |
| DON-03 | P0 | Kontribusi manual memiliki referensi, nominal yang benar-benar dikonfirmasi, tanggal/metode, bukti pemeriksaan dan tanda terima sesuai kebijakan. | Status permintaan terpisah dari uang diterima; hanya petugas berwenang yang mengonfirmasi mutasi; riwayat pembuat/pemeriksa/koreksi/pengembalian tidak hilang. |
| DON-04 | P0 | Sebelum kampanye publik atau pembayaran elektronik diaktifkan, klasifikasi hukum, pihak penerima, izin yang berlaku, pencatatan dan komunikasi publik ditinjau. | Keputusan terdokumentasi dan disetujui pemilik produk serta penasihat yang kompeten; kampanye publik/pembayaran elektronik tidak ditayangkan sampai keputusan ada. |
| DON-05 | P0 | Kontribusi untuk Pesantren.online dipisahkan dari tagihan layanan dan dari donasi/zakat/infak/kampanye yang dikelola tenant. | Penerima, rekening, izin, catatan, laporan, dan pengguna yang berwenang dapat dibedakan; tenant tidak pernah mengakses rekening atau catatan kontribusi tenant lain. |
| DON-06 | P0 | Permintaan kontribusi dapat dibuat oleh operator dan melalui penjadwalan yang disetujui; pembuatan permintaan tidak mencatat pembayaran dan tidak memicu tindakan penagihan wajib. | Pengulangan per organisasi/periode tidak menggandakan permintaan; tidak ada pengurangan paket atau penonaktifan layanan akibat belum memberi kontribusi. |

### 7.8 Alur kerja lintas modul dan kesiapan pilot

Persyaratan berikut berlaku sebagai **aturan desain dan penerimaan untuk katalog/modul**, bukan komitmen membangun seluruh 65 alur dalam MVP platform.

| ID | Prioritas | Persyaratan | Kriteria penerimaan |
|---|---|---|---|
| WFL-01 | P0 | Setiap modul mencantumkan pemilik proses, petugas pelaksana/pemeriksa, unit dan periode mandat, hasil akhir, prasyarat, serta batas kewenangan. | Demo menunjukkan siapa yang boleh mengajukan, menyetujui, melaksanakan, melihat, dan mengoreksi; pergantian petugas menyimpan tanggal efektif dan riwayat pelaku. |
| WFL-02 | P0 | Status proses membedakan permintaan, persetujuan/penolakan, pelaksanaan fisik, penerimaan/konfirmasi, rekonsiliasi, pembatalan, dan koreksi sesuai jenis alur. | Satu izin, pembayaran, barang, atau kegiatan dapat ditelusuri dari pemicu sampai penutupan; status tidak meloncat hanya karena pesan terkirim atau tombol ditekan. |
| WFL-03 | P0 | Data memiliki ID stabil dan relasi eksplisit untuk tenant, unit, orang/keanggotaan, peran, periode, transaksi, bukti, dan versi yang relevan. | Akun multi-peran tetap dibatasi per unit/periode; contoh duplikat, mutasi unit, serta koreksi dapat ditelusuri tanpa mencocokkan nama saja. |
| WFL-04 | P0 | Persetujuan sensitif dan koreksi keuangan mengikuti pemisahan tugas yang realistis; jika tim kecil membuat pemisahan mustahil, alur menandai pemeriksaan susulan dan tidak menyamarkannya sebagai kontrol ganda. | Pengaju tidak dapat melakukan persetujuan yang diwajibkan oleh kebijakan; pengecualian darurat menyimpan pemberi mandat, alasan, waktu, dan pemeriksa susulan. |
| WFL-05 | P1 | Modul untuk pekerjaan lapangan menjelaskan perilaku saat jaringan lemah/putus, penggunaan catatan cadangan, pengiriman ulang, dan konflik dua petugas. | Setiap entri memiliki ID unik; kirim ulang tidak menggandakan transaksi; status “tersimpan” hanya ditampilkan setelah server mengonfirmasi; konflik memiliki pemilik tindak lanjut. |
| WFL-06 | P1 | Setiap modul menjelaskan ekspor, retensi, pemulihan, dan jalan keluar sebelum data produksi dipakai. | Ekspor memuat ID relasi, periode/status/versi dan daftar lampiran yang diizinkan; sampel dapat dibuka ulang dan dicocokkan setelah dipindahkan. |
| PIL-01 | P0 | Sebelum pilot, pemilik proses menyetujui satu alur nyata, peran, sumber kebenaran, baseline, pengecualian, jalur cadangan, indikator, dan kondisi berhenti. | Rencana mencatat volume kasus dan hasil yang akan dibandingkan; keputusan lanjut/revisi/hentikan dibuat bersama pemilik proses setelah sedikitnya dua siklus yang sebanding bila alur memungkinkan. |
| PIL-02 | P0 | Demo dan uji penerimaan mencakup alur normal serta pengecualian yang berisiko, memakai data rekaan atau data yang sudah disamarkan. | Uji mencakup sekurangnya akses tanpa hak, staf pengganti, koneksi gagal/pengiriman ulang, perubahan/cancel, bukti ganda, dan pemulihan sesuai modul. |
| PIL-03 | P1 | Katalog menampilkan tingkat kelengkapan kebutuhan sebagai status spesifikasi, bukan skor adopsi atau klaim kesiapan produksi. | Status “terinci/sebagian/perlu validasi” disertai kekurangan yang diketahui, pemilik keputusan, dan bukti uji yang masih dibutuhkan. |

Kandidat tenant pilot awal adalah **Asy-Syifaa Wal Mahmuudiyyah**. Kandidat ini belum menjadi tenant aktif, belum menjadi bukti produksi, dan belum boleh ditampilkan sebagai studi kasus sampai scope, izin, pemilik proses, data uji, baseline, dan kondisi berhenti disepakati bersama.

### 7.9 Layanan pertama dan ketahanan operasi

| ID | Prioritas | Persyaratan | Kriteria penerimaan |
|---|---|---|---|
| OPS-01 | P0 usulan | Pilot layanan pertama menyediakan siklus jadwal, presensi dan rekap yang terkait tenant, unit, petugas, serta periode. | Perubahan satu sesi tidak mengubah seri; sesi batal berbeda dari presensi kosong; petugas dapat mencatat dari ponsel; kirim ulang memakai ID operasi yang sama dan tidak menggandakan catatan. |
| OPS-02 | P0 sebelum data produksi | Setiap tenant memiliki ekspor, pencadangan, pemulihan dan penutupan yang dapat diperiksa tanpa merusak data tenant lain. | Sampel ekspor terbuka dan jumlah relasi/lampiran cocok; simulasi pemulihan terpisah lulus; retensi, RPO/RTO dan prosedur penutupan disetujui sebelum rilis. |
| TEN-07 | P0 usulan | Keanggotaan pengguna dibatasi menurut tenant, unit, peran dan masa mandat, termasuk akun dengan penugasan ganda. | Pengguna memilih konteks yang sah; pencabutan memutus akses terkait pada permintaan berikutnya; riwayat pelaku dan tindakan tetap dapat diaudit. |

## 8. Persyaratan nonfungsional

### Keamanan dan isolasi tenant

- Hak akses platform, staf support, admin tenant, editor konten, dan publik harus dibedakan menurut tugas dan data yang diperlukan.
- Akses memakai prinsip **deny by default** dan **least privilege**; semua permintaan ke data tenant menjalani pemeriksaan izin, bukan hanya penyembunyian tombol.
- Data tenant terikat pada konteks tenant yang terverifikasi di server. Pencarian, ekspor, lampiran, notifikasi, cache, dan pekerjaan latar belakang mengikuti batas yang sama.
- Tindakan sensitif (ubah domain/status/modul, mengirim pengumuman, akses dukungan, verifikasi kontribusi) menyimpan siapa, kapan, perubahan apa, dan konteks yang cukup.
- Ruang tenant mewakili satu mandat data yang dapat dijelaskan. Unit di bawah tenant hanya dipakai bila mandatnya sama; badan independen dipisah. Akses lintas tenant memerlukan persetujuan dengan lingkup, masa berlaku, tujuan, audit, dan pencabutan.
- Hak akses ditentukan menurut peran, unit, hubungan ke objek, dan periode penugasan; dukungan teknis tidak otomatis memberi hak menyetujui transaksi atau membaca isi data pelanggan.
- Rahasia, token, data kontak nonpublik, atau data santri tidak boleh masuk ke log atau materi publik tanpa kebutuhan dan kebijakan yang disetujui.

### Privasi dan data santri

Produk perlu menentukan peran pengendali/pemroses data dan tujuan pemrosesan per fitur. PRD ini mencatat kebutuhan telaah khusus untuk data anak serta persetujuan orang tua dan/atau wali menurut rujukan yang digunakan; ini bukan kesimpulan hukum untuk seluruh jenis data atau alur. Riset terbaru juga mencatat perubahan aturan/pelaporan pada 2025–2026. Karena itu, pemilik fitur dan penasihat kompeten harus memeriksa sumber mutakhir untuk satuan, versi, kegiatan dan tanggal peluncuran. Pengumpulan data dibatasi pada tujuan yang dijelaskan, memiliki aturan retensi/hak subjek data, serta kanal permintaan koreksi/penghapusan sesuai kebijakan dan aturan yang berlaku.

### Aksesibilitas dan kemudahan

- Target pengalaman produk adalah WCAG 2.2 AA untuk alur inti. Kriteria target interaksi pointer minimal SC 2.5.8: 24×24 CSS px dengan pengecualian sesuai standar; 44×44 px adalah kriteria terpisah tingkat AAA.
- Semua tugas umum dapat dilakukan tanpa drag-only, memiliki fokus keyboard yang terlihat, label form, kontras memadai, serta pesan validasi yang terhubung ke field.
- Hindari dasbor yang bergantung pada warna saja atau visualisasi rumit. Status disertai teks dan tindakan.
- Uji tugas dengan operator pesantren memakai ponsel, termasuk kondisi jaringan lemah dan kemampuan digital yang beragam.
- Tabel desktop menggunakan kolom prioritas, paginasi/filter yang sesuai volume, dan cara membuka detail. Tabel mobile berubah menjadi susunan kartu atau detail per baris; tidak boleh memotong aksi/status penting atau menyembunyikan akses ke nilai kolom.

### Kinerja, keandalan, dan operasi

- Target kinerja, ketersediaan, pencadangan, pemulihan, dan masa retensi ditetapkan setelah kapasitas host serta kebutuhan pemulihan disurvei. Jangan mengiklankan SLA sebelum disepakati dan dibuktikan.
- Operasi kritis (publikasi situs, perubahan domain, pengiriman pengumuman, dan perubahan modul) harus memberi status sukses/gagal yang dapat dipahami dan tidak menggandakan dampak ketika dicoba ulang.
- Ekspor atau impor data yang memengaruhi banyak santri memerlukan validasi, pratinjau jumlah/perubahan, pencadangan atau rencana pemulihan, serta pemilik keputusan.
- Halaman daftar memakai pencarian/filter/paginasi di server bila volumenya dapat membesar; aset visual dan skrip hanya dimuat saat diperlukan. Angka target respons ditetapkan setelah baseline perangkat, jaringan, dan hosting; riset dokumen tidak membuktikan target performa.

## 9. Batas lingkup

### Termasuk dalam PRD

- Situs utama Pesantren.online.
- Pengelolaan identitas, alamat, kontak, domain, status, komunikasi, support, monitoring layanan, dan modul tenant.
- CMS situs publik tenant dan alur draf-preview-publikasi.
- Pemisahan konsep dan izin antara platform pusat dan tenant.
- Pemisahan catatan kontribusi sukarela dari tagihan layanan.
- Katalog 38 modul dan 65 alur sebagai backlog bertahap dengan prasyarat, pemilik proses, bukti, kesiapan spesifikasi, dan keputusan prioritas per jenis lembaga; tidak seluruh katalog termasuk MVP.
- Aturan penerimaan lintas modul dan metode pilot berbasis satu alur terukur.

### Tidak otomatis termasuk dalam tahap pertama

- Penulisan ulang seluruh modul operasional pesantren (akademik, PPDB, keuangan santri, wali, dan sebagainya).
- Payment gateway, penggalangan publik, klaim keringanan pajak, atau penetapan izin donasi sebelum klasifikasi hukum disetujui.
- Pemantauan aktivitas santri atau isi data operasional sebagai ukuran “tenant aktif”.
- Integrasi otomatis dengan semua website pihak ketiga atau migrasi seluruh tenant tanpa inventaris dan rencana cutover.
- Klaim SLA, kepatuhan sertifikasi, maupun target bisnis numerik tanpa baseline.

## 10. Tahapan produk

| Tahap | Fokus | Keluar jika |
|---|---|---|
| 0. Keputusan website | Positioning pesantren-first, CTA, halaman minimum, status modul, model demo, dan batas klaim komersial/operasional. | Owner menyetujui copy, batas demo, status produk, dan keputusan yang masih TBD. |
| 1. Website resmi | Beranda, konsultasi, legal, blog/SEO, accessibility, performa dasar, dan konten trust. | Pengunjung memahami produk dan menyelesaikan jalur konsultasi pada browser yang didukung; tidak ada klaim yang belum terbukti. |
| 2. Demo publik | **Ditunda**; tidak ada development step pada tahap central-first ini. | Keputusan pembukaan, data sintetis, reset, akses, dan dukungan disetujui terpisah. |
| 3. Panel admin pusat | Lead, konten, tenant registry, domain, katalog/aktivasi modul, support, audit, dan monitoring terukur. | Staf berwenang menyelesaikan tugas pusat tanpa akses tenant yang salah; bukti lokal/staging dicatat terpisah. |
| 4. Fondasi tenant dan modul | Website tenant, role, domain, draf-preview-terbit, satu modul/alur terpilih, ekspor, dan pemulihan. | Tenant sintetis lulus isolasi, publikasi, ekspor, pemulihan, dan uji pengecualian. |
| 5. Pilot Asy-Syifaa | Eksekusi website/sistem/aplikasi dan satu alur yang disepakati bersama Asy-Syifaa Wal Mahmuudiyyah. | Mitra menyetujui scope, pemilik proses, baseline, data uji, indikator, dan kondisi berhenti; hasil pilot direview. |
| 6. Perluasan dan operasi | Modul tambahan, tenant lain, monitoring uptime, backup/restore, SLA, dan model komersial. | Setiap perluasan memiliki bukti teknis, keputusan legal/komersial, pemilik support, dan kriteria penerimaan. |

Pemetaan ke dokumen atau PRD terdahulu hanya berfungsi sebagai konteks historis. Urutan aktif dan acceptance mengikuti tabel di atas serta ID pada PRD ini. `docs/product/PRD.md` tidak menjadi sumber requirement untuk website, panel admin pusat, modul platform, atau tenant/mitra. Kontribusi, pembayaran, dan integrasi berisiko hanya dipertimbangkan setelah keputusan penerima, akad/ketentuan, klasifikasi, privasi, dan operasi disetujui.

## 11. Metrik dan evaluasi

Semua target angka tetap **TBD** hingga baseline diambil. Hindari mengoptimalkan jumlah modul aktif jika hal itu membuat pesantren mengaktifkan fitur yang belum siap.

- **Keberhasilan setup:** persentase pesantren uji yang menyelesaikan profil, alamat/kontak, dan situs awal.
- **Waktu menuju manfaat:** waktu dari akun dibuat sampai situs tenant dapat dilihat publik dan informasi kontak terverifikasi.
- **Beban bantuan:** tiket atau intervensi staf yang diperlukan per onboarding dan per tugas edit konten.
- **Keberhasilan tugas:** tingkat keberhasilan tanpa bantuan untuk mengubah kontak, membuat draf, preview dan publikasi.
- **Kejelasan modul:** apakah admin mampu menjelaskan fungsi, prasyarat, dan dampak modul sebelum mengaktifkannya.
- **Kualitas dukungan:** waktu respons pertama dan waktu penyelesaian per prioritas, dihitung hanya setelah jam layanan dan kapasitas disetujui.
- **Keandalan komunikasi:** pengumuman terkirim, gagal, dibaca; persentase komunikasi penting yang memiliki tindakan/konteks lengkap.
- **Keamanan:** insiden akses lintas tenant, akses tanpa izin, perubahan tanpa audit, dan waktu perbaikan.
- **Kualitas publikasi:** validasi tautan, kontak, performa halaman, aksesibilitas tugas inti, serta jumlah pembatalan/pemulihan publikasi.
- **Kontribusi:** jumlah dan nominal hanya dipantau bila model donasi disetujui; jangan digunakan sebagai ukuran kelayakan atau loyalitas tenant tanpa persetujuan eksplisit.
- **Hasil pilot alur:** ketepatan status/serah terima, waktu kerja semua peran, input ulang, selisih, tindak lanjut terlambat, pemakaian petugas pengganti, dan keberhasilan ekspor/pemulihan; catat volume dan pembilang/penyebut.
- **Kesiapan modul:** kebutuhan yang masih sebagian, prasyarat belum tersedia, pengecualian belum diuji, dan hasil keputusan lanjut/revisi/hentikan.

## 12. Risiko dan mitigasi

| Risiko | Dampak | Mitigasi produk |
|---|---|---|
| Kompleksitas lama dipindahkan ke UI baru tanpa mengubah alur kerja. | Antarmuka lebih rapi, tetapi onboarding tetap terasa berat. | Uji prototype dan tugas nyata; ukur intervensi bantuan, bukan hanya kepuasan umum. |
| “Donasi” dipakai sebagai nama invoice wajib. | Kebingungan, hilang kepercayaan, potensi masalah hukum/akuntansi. | Pisahkan model dan tampilan dari kewajiban langganan; tinjauan penasihat dan keputusan penerima dana sebelum transaksi. |
| Indikator monitoring disalahartikan sebagai kondisi pesantren. | Pelabelan tenant keliru atau rasa diawasi. | Definisikan metrik layanan dan sumber; tampilkan waktu serta batas interpretasi; hindari data santri sebagai sinyal rutin. |
| Kebocoran data lintas tenant melalui resource, API, ekspor, cache atau notifikasi. | Dampak privasi dan kepercayaan serius. | Otorisasi server-side menyeluruh, isolasi tenant, audit, dan pengujian negatif pada setiap jalur data. |
| Pemrosesan data anak tanpa dasar/izin yang jelas. | Risiko privasi, kepatuhan, dan kepercayaan wali. | Minimalisasi data, tujuan transparan, persetujuan orang tua/wali sesuai aturan, retensi, dan tinjauan hukum. |
| Domain/DNS rumit bagi staf pesantren. | Tenant terhambat sebelum situs tampil. | Jalur subdomain otomatis sebagai default; status verifikasi dan langkah DNS sederhana; bantuan support saat gagal. |
| Modul diaktifkan sebelum data dan petugas siap. | Sistem tampak gagal meski masalahnya kesiapan proses. | Prasyarat, checklist kesiapan, aktivasi bertahap, dan contoh data aman. |
| Dukungan memiliki ekspektasi waktu yang tidak didukung kapasitas. | Komplain dan beban tim. | Publikasikan jam layanan dan SLA hanya setelah kapasitas, hari libur, prioritas, serta eskalasi disetujui. |
| Perubahan situs tenant langsung terlihat tanpa pemeriksaan. | Kesalahan publikasi atau informasi keliru. | Draf, preview, konfirmasi ringkasan, audit revisi, dan pemulihan versi. |
| Seluruh katalog 38 modul/65 alur dibaca sebagai komitmen MVP. | Ruang lingkup, biaya, dan beban dukungan membesar sebelum kebutuhan terbukti. | Pertahankan katalog sebagai backlog; pilih satu alur untuk pilot, nilai build/buy/integrate dan biaya siklus hidup, lalu perluas dengan keputusan pemilik proses. |
| Model rekening/dana sosial platform disamakan dengan dana yang dihimpun tenant. | Kebingungan penerima, pencatatan, tanggung jawab, atau izin. | Pisahkan konteks, rekening, hak akses, laporan dan persetujuan; tinjau badan penerima dan aturan sebelum kampanye publik/pembayaran elektronik. |

## 13. Catatan implementasi redesign

Catatan pada bagian ini adalah bukti implementasi lokal dan keputusan historis yang sudah pernah dicatat. Catatan tersebut tidak mengubah urutan aktif pada §0.5, §2.6, dan §10. Jika catatan lama berbeda dengan keputusan scope terbaru, keputusan terbaru berlaku; kode lokal juga tidak menjadi bukti staging atau production.

Irisan implementasi awal dan kelanjutan pada branch redesign memperbaiki beranda platform, ringkasan superadmin, mode sederhana tenant, informasi kontak internal tenant, penemuan menu website, serta katalog modul. Tiket dukungan SUP-01/SUP-02 sekarang memiliki formulir tenant, antrean operator, balasan dan catatan internal terpisah, status/prioritas/penugasan, audit, serta lampiran privat terbatas; catatan internal tidak dikirim ke halaman tenant. Pengumuman dalam aplikasi COM-01/COM-02 memiliki pratinjau dan konfirmasi audiens, inbox/arsip per admin tenant, periode berlaku, serta urgensi yang tidak dapat diarsipkan. Untuk COM-03/COM-04, Pusat Notifikasi kini mencatat delivery inbox, WhatsApp, dan push opt-in per penerima dengan status terantre/terkirim/gagal/tidak terkonfigurasi/dilewati; pembacaan hanya dihitung untuk inbox. Retry hanya membuka kembali delivery gagal yang dapat diidentifikasi dan tidak menggandakan delivery yang sudah sukses; nomor WhatsApp manual sekali pakai tidak diulang. Email belum menjadi kanal yang ditawarkan. Pemeriksaan kesiapan teknis menggunakan `TenantHealthCheck` yang sudah ada dan dijalankan atas permintaan operator; ini bukan monitoring kontinu atau metrik keaktifan pengguna.

Kelanjutan tahap pusat pada 16 Desember 2026 menambahkan masa berlaku broadcast COM-01 yang diteruskan ke inbox; delivery antrean dan retry berhenti setelah kedaluwarsa, sementara pesan eksternal yang sudah terkirim tidak dapat ditarik. Konfirmasi terbit sekarang menampilkan audiens, isi, prioritas, kanal, dan masa berlaku. Wizard TEN-04 menyimpan PIC opsional secara terpisah dari email admin awal, dan ringkasan TEN-05 menampilkan riwayat audit pusat yang disanitasi serta dibatasi ke tenant dan domain terkait. Command `domain:verify` untuk TEN-03 memeriksa TXT DNS saja; kompatibilitas `.well-known` pada service lama tidak menjadi jalur penerimaan verifikasi panel. Audit browser lokal Playwright untuk halaman publik dan login pada desktop/ponsel dilakukan; detail dan batasnya dicatat di bawah. Audit WCAG 2.2 AA formal, pengiriman konsultasi WEB-02, dan tugas WEB-04 menyeluruh masih terbuka. Pekerjaan ini tetap mencakup website dan panel pusat; demo publik WEB-05 serta modul operasional tenant tetap ditunda sesuai §0.5.

Catatan historis branch lokal menyebut kontribusi platform sebagai sukarela, manual melalui rekening bank yang dikonfigurasi, dan tidak memengaruhi status layanan. Catatan itu bukan keputusan komersial final untuk website versi 0.4; scope aktif tetap tidak menampilkan pembayaran, penagihan, atau kontribusi. Jika model kontribusi dipilih kemudian, badan penerima, dasar penghimpunan, akad/ketentuan, tata kelola dana, serta kebijakan komplain/pengembalian harus diputuskan dan ditinjau terlebih dahulu. Catatan kontribusi platform tidak boleh bercampur dengan zakat/infak/donasi milik tenant.

Builder website lama tetap tidak menjadi bukti kapabilitas v2. Fondasi CMS v2 kini memiliki editor profil publik, unggah logo privat tenant, alamat/kontak/tautan publik, draf, preview yang terikat sesi dan versi, publikasi berkonfirmasi, audit, riwayat, serta pemulihan ke revisi sebelumnya. Halaman profil publik `/s/{slug}` hanya memuat snapshot yang diterbitkan dan hanya tersedia bila organisasi siap, layanan aktif, serta modul identitas tersedia dan diaktifkan. Tes fitur lokal PostgreSQL mencakup draf privat, token preview basi/di luar sesi, publikasi/pemulihan, logo, dan isolasi dua tenant.

Kapabilitas ini **belum memenuhi CMS-02/03 secara penuh**: editor halaman teks sederhana dengan draf, pratinjau, penerbitan, riwayat, pemulihan, dan tautan navigasi tersedia lokal, tetapi CMS belum menyediakan builder blok/templat atau artikel/galeri. Pemisahan domain publik dan login, verifikasi DNS TXT per tujuan, serta pembatasan rute host publik kini tersedia pada kode lokal; bukti otomatis G57 masih stale/unbound, sementara DNS publik, sertifikat TLS, dan penerimaan staging belum diverifikasi. Snapshot profil, halaman, dan navigasi publik kini di-cache per organisasi dengan TTL maksimal 60 detik serta invalidasi saat publikasi/pemulihan; uji lokal membuktikan isolasi kunci dan kesegaran setelah perubahan, bukan peningkatan LCP/p95 yang terukur. Pemeriksaan aksesibilitas formal, benchmark performa, backup/pemulihan file media, dan pengujian staging juga belum dilakukan. Data profil publik harus dipilih secara eksplisit; tidak ada alamat email admin atau data tenant privat yang disalin otomatis. Jangan menyamakan kode lokal dengan kesiapan produksi atau memakai perilaku aplikasi lama sebagai bukti penerimaan v2.

Tiket dukungan dasar kini memiliki percakapan internal/publik, penugasan, status/prioritas, audit dan lampiran privat terbatas. Aplikasi lokal mengirim lampiran ke ClamAV privat melalui `zINSTREAM`; hanya hasil bersih yang boleh disimpan, dan unggahan ditolak jika scanner tidak tersedia atau mendeteksi berkas. Implementasi fail-closed lulus tes terarah lokal, tetapi daemon, signature, dan pemisahan jaringan belum diuji di staging. Kebijakan retensi, SLA, dan eskalasi otomatis juga belum disetujui atau tersedia. Pusat Notifikasi lintas kanal COM-03/COM-04 tersedia lokal untuk inbox, WhatsApp, dan push opt-in dengan pencatatan status serta retry aman; bukti gateway, consent operasional, provider push, dan staging belum diverifikasi. Riwayat dan pemulihan CMS berlaku untuk profil publik dan halaman teks sederhana; builder blok dan konten CMS lain belum tersedia.

Migrasi tiket dukungan dan pengumuman ditambahkan ke repo serta dieksekusi pada database PostgreSQL uji oleh suite lokal; belum dijalankan pada staging atau produksi. Perubahan ini belum dideploy ke Hostinger dan perlu diuji terhadap basis data serta tenant uji di staging sebelum rilis. Keberadaan kode di branch bukan bukti fitur telah berjalan di lingkungan produksi.

Irisan superadmin yang diselaraskan dengan PRD menampilkan draf, penyiapan yang menunggu atau berlangsung, penyiapan gagal, layanan ditangguhkan, dan domain kanonis yang belum diverifikasi dari registri pusat. Setiap status mengarah ke daftar organisasi dengan filter yang sesuai; ringkasan organisasi/domain hanya tersedia bagi operator dengan izin `organizations.view` dan tidak membaca koneksi/data tenant. Untuk domain kanonis kini tersedia tantangan TXT DNS tujuh hari yang token mentahnya hanya ditampilkan sementara kepada operator, sementara hash disimpan di registry pusat. Tantangan dapat diputar; keberhasilan dan penerbitannya dicatat tanpa token mentah. Sesuai keputusan pemilik, tenant dan akun admin boleh disiapkan melalui subdomain platform terkelola sebelum verifikasi domain khusus. Domain khusus yang belum terverifikasi tetap ditolak untuk login dan situs publik serta tidak menerima undangan admin. Registry membedakan tujuan website publik dan sistem/login, sedangkan detail tenant menampilkan status verifikasi, pemilik tindak lanjut, instruksi, serta health label bersumber dari pemeriksaan platform tanpa mengirim token mentah. Pemeriksaan TXT lokal memakai resolver palsu, bukan bukti domain nyata telah terkonfigurasi; DNS, sertifikat, dan ketersediaan website belum dipantau kontinu. Karena itu TEN-03 terpenuhi sebagian: model tujuan dan guard rute tersedia, tetapi verifikasi operasional dan monitoring berkelanjutan tetap terbuka. Operator berizin tiket juga melihat jumlah tiket belum selesai dengan tautan antrean; jumlah itu bukan SLA atau deteksi insiden teknis otomatis. Ini mendukung hasil O2 dan TEN-03/TEN-05 secara terbatas; status teknis tetap hasil pemeriksaan operator, bukan pemantauan kontinu. Antrean tiket tenant (SUP-01/SUP-02), kotak masuk pengumuman (COM-01/COM-02), dan ringkasan delivery broadcast (COM-03/COM-04) tersedia pada branch lokal; status delivery tidak menggantikan monitoring berkelanjutan.

Pemeriksaan lokal 29 November 2026: suite Laravel v2 pada PostgreSQL dan SQLite masing-masing menghasilkan 59 tes lulus/507 assertion, dengan satu tes integrasi khusus driver lain dilewati sesuai konfigurasi. Tes domain terarah lulus 3 tes/21 assertion. Pint, build Vite produksi, pemeriksaan dokumentasi, dan pemeriksaan diff lulus. Verifikasi TXT memakai resolver palsu; DNS publik dan staging tidak diubah. Ini hanya membuktikan pemeriksaan lokal. Pendaftaran mandiri dan pemeriksaan mandat, jadwal–presensi, ekspor tenant, serta simulasi cadangan/pemulihan masih belum terbukti tersedia. COM-03/COM-04 kini memiliki kontrak lokal untuk status delivery dan retry aman, tetapi belum diverifikasi melalui provider eksternal, consent operasional, staging, atau produksi. CMS profil belum melalui audit WCAG, benchmark performa, uji staging, atau uji restore file media. Lampiran dukungan belum dipindai antivirus dan tidak boleh dipakai untuk data sensitif. Karena sasaran pilot dan rilis publik pada usulan PRD v1.0 historis belum lulus demonstrasi serta keputusan pemilik produk belum lengkap, bukti tersebut tidak dapat dipakai sebagai readiness saat ini. Belum ada deployment atau uji staging yang diverifikasi.

Catatan versi awal untuk `WEB-01`/`WEB-02`: pemilih domain publik hanya mengarahkan ke domain kanonis terverifikasi milik lembaga berstatus siap dan aktif, dengan pembatasan percobaan serta pesan gagal umum. Landing dan formulir pada versi tersebut memisahkan CTA demo dari konsultasi; formulir hanya menyiapkan draf WhatsApp dan belum menyimpan permohonan. Keputusan scope §0.5 tanggal 16 Desember 2026 menggantikan perilaku demo itu: CTA/jalur demo publik ditunda. Kontrak konsultasi saat ini memakai `POST /daftar`, validasi persetujuan dan data minimum, pencatatan lead idempoten, serta nomor referensi untuk tindak lanjut lewat WhatsApp atau email; lead masuk ke antrean panel pusat dengan aksi khusus superadmin. Bukti browser untuk alur ini dan audit tampilan `WEB-04` masih belum tersedia pada checkout ini.

### Pembaruan implementasi lokal — 30 November 2026

Katalog modul tenant sekarang menampilkan fungsi, pengguna utama, prasyarat, dan kesiapan dari metadata katalog. Untuk modul yang tersedia dan tenant yang sudah siap, admin dapat mengirim permintaan aktivasi melalui tiket dukungan yang sudah diisi konteks; modul yang belum didukung atau belum dibuka platform menyediakan jalur pertanyaan kesiapan. Tiket hanya meminta tinjauan operator, bukan persetujuan atau aktivasi otomatis. Pemeriksaan server tetap menolak aktivasi yang tidak memenuhi status platform, implementasi, atau kesiapan tenant. Ini memberi bukti lokal untuk sebagian MOD-01/MOD-02, tetapi belum membuktikan kelengkapan spesifikasi tiap modul, aturan dependensi yang disetujui, dampak aktivasi yang dipahami pengguna, atau penerimaan di staging; P0 tersebut tidak dinyatakan selesai.

Pembaruan lokal 30 November 2026: 67 dari 71 gate Unlazy terpenuhi. G62–G64 lulus, termasuk guard runtime produksi, queue/cache, serta suite SQLite penuh pascahardening. G66 lulus audit Composer 2.11.3 atas composer.lock; G67–G71 lulus untuk pemeriksaan workflow CI, Pint, build aset, dokumen, dan audit npm produksi. Suite PostgreSQL G65 belum terverifikasi karena proses PHP/Artisan menerima identitas Windows atau sandbox saat autentikasi walau konfigurasi aplikasi menunjukkan akun postgres; tes fitur belum berjalan. Tes CMS-03 terarah yang tercatat berjumlah 9 tes/198 assertion untuk cache, metadata canonical dan Open Graph/Twitter, escape konten, navigasi publik, reflow mobile, dan tanpa skrip eksternal. Tiga tes tambahan memastikan header host/skema hanya dipercaya dari proxy yang dikonfigurasi dan rentang proxy wildcard ditolak. Baseline aksesibilitas statis landing G55 lulus: fokus terlihat, kontras angka langkah 5,14:1, dan target interaktif utama sekurangnya 24 CSS px. G34–G36 masih terbuka: cakupan P0 belum disetujui, keputusan pilot/tata kelola/retensi/RPO/RTO dan kapasitas dukungan masih TBD, serta penerimaan staging belum dibuktikan. Bukti ini berlaku lokal saja; G55 bukan audit WCAG browser/pembaca layar, CMS belum diuji keyboard/zoom di browser, dan tes cache bukan benchmark LCP/p95. Tidak ada perubahan staging atau produksi. Image container v2 memiliki Dockerfile dan pemeriksaan build CI tanpa push, tetapi build/runtime image belum diverifikasi karena Docker tidak tersedia lokal dan staging belum disetujui.

### Pembaruan implementasi lokal — 7 Desember 2026

Form konsultasi pusat kini menyimpan permohonan pada `platform_institution_leads` dengan `idempotency_key` unik dan nomor referensi. Setelah konfirmasi, pengunjung mendapat kanal tindak lanjut WhatsApp dan email yang membawa nomor referensi tersebut. Dispatcher central/tenant untuk `POST /daftar` dan halaman register sudah diverifikasi runtime melalui 4 test/18 assertion; pengiriman eksternal, browser, dan staging tetap belum diverifikasi.

Homepage pusat kini menampilkan empat contoh ruang kerja dengan nama dan fungsi singkat, lalu mengarahkan pengunjung ke katalog modul lengkap. Ini menutup gap copy langsung pada WEB-01; daftar modul dan routing runtime tetap perlu diverifikasi di browser.

Permukaan publik pusat dengan target `main#main` kini memakai `skip-link` global dan `tabindex="-1"`, termasuk halaman eksplorasi, tentang, kontak, blog, serta layout legal. Ini menutup gap jalur fokus statis WEB-04; audit browser, pembaca layar, dan target pointer belum dilakukan.

Tautan navigasi header dan footer pusat yang bukan ikon kini memiliki tinggi minimum 24px, selaras dengan target pointer WEB-04; verifikasi ukuran nyata di browser masih belum dilakukan.

Audit tenant menemukan tautan menu desktop dan footer pada tema bawaan, serta tautan kontak/footer Alba Kids, masih mengikuti tinggi teks. Tautan tersebut kini memakai `inline-flex min-h-6 items-center`, sehingga target minimum 24 CSS px tercermin pada kontrak komponen. Ukuran box model dan perilaku reflow tetap perlu diverifikasi di browser.

### Pembaruan implementasi lokal — 16–18 Desember 2026

Pada 16 Desember, beberapa halaman informasi terpisah dan halaman status publik ditambahkan sebagai eksperimen untuk `WEB-01`, `WEB-03`, dan `WEB-04`. Perubahan itu disupersede pada 17 Desember: route `/cara-kerja`, `/untuk-lembaga`, `/layanan`, `/status-layanan`, `/bantuan`, `/aksesibilitas`, `/peta-situs`, dan `/platform/peta-situs` dipensiunkan agar sesuai dengan website live. Topik yang tetap diperlukan dapat dijelaskan sebagai bagian dari halaman aktif; halaman status publik tetap opsional menurut `WEB-03` dan belum diekspos. Kolom/izin persetujuan status publik yang sudah ada di panel tidak membuktikan adanya endpoint publik dan perlu ditinjau bersama owner sebelum diaktifkan.

Katalog publik dan detail modul memakai label `Roadmap — perlu validasi`, menjelaskan pengguna utama serta prasyarat, dan tidak menyebut ruang kerja siap produksi atau siap pilot. Sitemap pusat tidak mencantumkan halaman yang dipensiunkan; sitemap tenant tetap mempertahankan konten tenantnya sendiri dan tidak mencampur URL pusat. Alias `/privasi` dan `/ketentuan` diarahkan ke dokumen legal canonical. Homepage, halaman platform, eksplorasi, dan detail modul memakai JSON-LD `Organization`, `WebSite`, dan `WebPage` dari partial bersama; schema hanya berisi identitas publik dan tidak menambahkan klaim kesiapan, harga, uptime, atau data tenant. CTA utama tetap “Konsultasikan kebutuhan”; eksplorasi menjadi tautan sekunder.

Penyederhanaan lanjutan `WEB-02`: formulir konsultasi pusat hanya meminta identitas lembaga, narahubung, email, kebutuhan, persetujuan pemrosesan untuk meninjau dan menindaklanjuti, serta WhatsApp dan kabupaten/kota opsional. Alamat rinci, koordinat perangkat, jumlah unit, dan kata sandi dihapus dari tahap konsultasi; kata sandi dibuat pada tautan aktivasi setelah penerimaan (`TEN-04`). Password hash baru hanya diteruskan saat provisioning dan dikosongkan dari lead setelah aktivasi. Detail panel pusat tidak lagi mengirim koordinat atau jumlah unit ke browser. Migration membuat WhatsApp dan lokasi nullable; kolom legacy dipertahankan. Kontrak test yang relevan diperbarui tetapi belum dijalankan setelah perubahan ini; masa retensi lead dan pemurnian password hash lama tetap perlu keputusan owner.

Boundary tenant dan penyaringan status publik diuji pada `PublicPlatformLeadTest` (10 tes/69 assertion), model pengumuman pada `PlatformCommunicationModelsTest` (6 tes/16 assertion), kontrak statis landing/SEO/structured data/CTA/alternatif media serta scope pusat pada `PublicLandingAccessibilityContractTest` (101 assertion), blog publik terbit/preview pada `CentralBlogPublicTest` (2 tes/18 assertion), counter analitik tanpa PII pada `PlatformTrafficMetricsTest` (2 tes/14 assertion), dan pagar reset demo pada `DemoResetCommandTest` (2 tes/6 assertion). Sitemap tenant pada `CmsLandingPageTest` (1 tes/8 assertion) tetap lulus. Setelah itu, jalur publik konsultasi diputus dari provisioning dan CTA demo; kontrak terkait diperbarui dan belum dijalankan ulang. PHP lint dan `git diff --check` lulus secara lokal; audit pembaca layar/perangkat nyata, staging, DNS, dan produksi belum diverifikasi.

Smoke test Playwright lokal melalui skill `webapp-testing` memeriksa homepage, katalog, status layanan, blog, detail modul, dan register pada viewport desktop 1280×900 serta mobile 390×844. Kedua viewport lulus HTTP, satu `main`, tidak ada horizontal overflow setelah perbaikan footer mobile, skip-link dapat difokuskan melalui keyboard, canonical tunggal, JSON-LD yang memuat `Organization`/`WebSite`/`WebPage`, CTA utama yang konsisten, serta `networkidle` tanpa timeout setelah video 31,9 MB diubah dari `preload="metadata"` menjadi `preload="none"`. Video homepage memiliki ringkasan teks terikat melalui `aria-describedby` dan alternatif yang dapat dibuka; smoke terarah desktop/mobile memverifikasi alternatif tersebut. Pemilik produk memutuskan video pengantar beranda tidak memerlukan transkrip penuh; ringkasan ini tetap disediakan. Audit pointer terarah pada halaman yang sama menemukan seluruh kontrol yang terlihat berukuran minimal 24 CSS px pada kedua viewport. Karena database lokal mengarah ke host PostgreSQL `postgres` yang tidak dapat di-resolve, status dan indeks blog memakai empty state fail-closed; feature test dengan PostgreSQL pengujian tetap memverifikasi data normal. Ini belum menggantikan audit pembaca layar/perangkat nyata atau verifikasi staging/produksi.

Kode kontrak demo `WEB-05`/`PIL-02` yang sudah ada dipertahankan tetapi dibekukan dari scope pembukaan publik: picker demo, `php artisan demo:reset`, auto-login, provisioning, dan handoff chat lintas-origin tetap fail-closed serta belum menjadi bukti kesiapan publik. Pengembangan lokal SIS untuk target tenant demo kini berlangsung pada branch `codex/central-admin-sis-mvp`, dengan data sintetis dan regresi terarah; pekerjaan lokal ini tidak membuka akses demo, mengaktifkan auto-login, atau mengubah DNS. Knowledge resmi Live Chat menyatakan demo publik ditunda dan mengarahkan pengunjung ke konsultasi; migration pusat memperbarui sumber bawaan yang masih dikelola sistem dan tidak menimpa revisi operator. Flag handoff chat default tertutup dan server menolak tujuan demo selama belum disetujui. Perintah reset hanya menerima tenant ID `demo`, membutuhkan konfirmasi eksplisit (atau `--force` untuk maintenance window), dan belum dijalankan pada database lokal, staging, atau produksi. Keputusan membuka `demo.pesantren.online` dibuat terpisah setelah website/panel, data sintetis, reset, batasan demo, serta `WEB-05`/`PIL-02` tervalidasi dan pembukaan disetujui.

Bukti runtime `CMS-02` yang terarah kini mencakup draf, preview signed yang hanya dapat dibuka pada tenant pemilik, publikasi, snapshot riwayat, restore sebagai draf, dan isolasi tenant pada `CmsWebsiteBuilderRuntimeTest` (1 tes/18 assertion); ringkasan perubahan sebelum publikasi pada `CmsPublishSummaryContractTest` lulus 1 tes/5 assertion. Tiga test editor Livewire lain belum dapat dijalankan karena database tenant PostgreSQL terpisah belum dibuat oleh environment lokal, bukan karena assertion fitur gagal. Audit keyboard/zoom, performa browser, media restore, staging, dan produksi tetap terbuka; bukti ini tidak menyatakan CMS siap rilis.

`CMS-05` memiliki alur moderasi komentar artikel tenant: setting `komentar.moderasi_dulu` default pra-moderasi, komentar baru berstatus `pending`, hanya `approved` yang tampil publik, dan resource Filament `Moderasi Komentar` membatasi setuju/tolak pada izin `moderasi_komentar` serta mencatat moderator/waktu. Jalur web dan API juga menolak tamu atau pengguna tanpa izin, menjaga isolasi host tenant, dan meng-escape body saat render. `CommentFlowTest` dan `KomentarApiTest` lulus gabungan 12 tes/40 assertion, termasuk mode pasca-moderasi dan payload HTML mentah. Runtime Filament, audit pengguna nyata, spam/abuse policy, staging, dan produksi belum diverifikasi; karena itu CMS-05 terbukti secara lokal, bukan kesiapan operasional penuh.

Audit acceptance panel pusat lokal dijalankan ulang untuk `TEN-01`–`TEN-05`, `MOD-01`–`MOD-04`, dan `SUP-01`–`SUP-04`: `PlatformAccessUiTest`, `PlatformCustomerServiceUiTest`, `PlatformCommunicationPostgresTest`, `PlatformDomainWebsiteTest`, `PlatformDomainMonitoringTest`, `PlatformIncidentsUiTest`, `ModuleCatalogStatusContractTest`, `ModuleActivationImpactContractTest`, dan `PlatformExportIsolationTest` lulus 21 tes/166 assertion. Bukti ini mencakup pemisahan izin, komunikasi tenant, status domain/monitoring, insiden, prasyarat modul, dan isolasi ekspor pada database pengujian PostgreSQL; tidak membuktikan staging, DNS publik, atau kesiapan operasional produksi.

Irisan lanjutan `SUP-02` pada 18 Desember mencatat status awal dan transisi tiket pusat beserta waktu serta ID/nama pelaku yang aman untuk ditampilkan; migrasi memberi penanda status dasar bagi tiket lama karena riwayat transisi sebelum pemasangan fitur tidak tersedia. Detail tiket pusat menampilkan urutan riwayat, sementara perubahan berulang ke status yang sama tidak menambah transisi. Jalur operator, tenant, dan otomasi insiden memakai aturan waktu status yang sama. Perubahan ini baru berupa kode lokal; tidak ada test, server lokal, staging, atau produksi yang dijalankan untuk irisan ini.

Audit read-only `WEB-05` di `demo.pesantren.online` pada 18 Desember menemukan landing demo dapat diindeks dan menampilkan donasi publik, meski demo belum melewati gerbang pembukaan dan `DON-04` belum disetujui. Koreksi sempit menandai landing/artikel demo `noindex,nofollow`, mengosongkan sitemap demo, menyembunyikan tautan donasi di landing, dan menolak halaman serta kiriman donasi hanya untuk tenant demo. Ini membatasi paparan demo yang sudah live; bukan tanda demo siap dibuka atau modulnya sudah diterima. Audit juga menemukan `public/robots.txt` statis menutupi route host-aware dan metadata `noindex` landing belum terkirim sebelum JavaScript berjalan. Koreksi rilis menghapus file statis, mengirim `X-Robots-Tag: noindex, nofollow` untuk respons host demo, mempertahankan izin crawl agar bot membaca header tersebut, menghilangkan sitemap hanya dari robots demo, dan tetap mengumumkan sitemap pusat. Regresi untuk host demo dan pusat ditambahkan; CI commit ini dan verifikasi live masih menunggu.

Hardening akses daftar staf pusat dan peran mengikuti prinsip least privilege pada §7.2 dan §9: panel pusat hanya menampilkan serta mengubah peran/izin `web`, penyimpanan peran pengguna mempertahankan assignment guard lain, dan izin yang didelegasikan harus ber-guard `web` serta dimiliki operator. Regresi menolak delegasi izin bernama sama dari guard lain; seluruh regresi ditambahkan tetapi belum dijalankan, dan perilaku ini belum diverifikasi di panel live.

Validasi editor registry tenant diperketat untuk `TEN-03`: subdomain, domain website publik, dan domain sistem/login dinormalisasi ke huruf kecil dan wajib berbeda, sehingga satu hostname tidak dapat menimpa tujuan domain lain. Aturan ini diterapkan pada endpoint Theme 1, form Filament, `tenant:create`, dan wizard instalasi; input domain wizard juga dinormalisasi sebelum pengecekan duplikasi. Ringkasan detail tenant kini menampilkan tujuan domain, status verifikasi, pemilik tindak lanjut, health label, sumber pemeriksaan, dan instruksi verifikasi tanpa mengirim token mentah ke payload. Regresi `PlatformTenantsTest` lulus 7 tes/101 assertion, termasuk nilai domain yang sama dengan perbedaan kapitalisasi dan pengujian anti-kebocoran token; regresi command terarah lulus 1 tes/3 assertion dan `PlatformTenantInstallationUiTest` lulus 5 tes/39 assertion. Suite command penuh masih memiliki dua kegagalan environment saat provisioning mencoba `CREATE DATABASE` dalam transaksi PostgreSQL (`SQLSTATE[25001]`). Ini hanya mencegah konflik pemetaan lokal dan memperjelas tindak lanjut operator; verifikasi kepemilikan TXT, DNS publik, sertifikat, dan pencabutan domain masih memerlukan pemeriksaan operasional.

Wizard instalasi tenant untuk `TEN-04` kini menyimpan draft terikat sesi dan identitas operator, termasuk langkah terakhir dan field setup yang sudah diisi; tombol “Simpan & lanjutkan” tidak membuat tenant atau database setengah jadi, dan saat operator kembali wizard memulihkan draft tersebut. Validasi final serta provisioning tetap dijalankan hanya pada tindakan instalasi. `PlatformTenantInstallationUiTest` lulus 5 tes/39 assertion. Draft lokal belum menjadi bukti alur multi-operator, staging, atau kebijakan retensi sesi.

Ringkasan detail tenant diperluas untuk `TEN-05`: tab “Ringkasan” menyatukan lifecycle, aktivitas teknis yang terdefinisi, status verifikasi dan health domain, modul aktif, tiket support, pengumuman penting yang benar-benar terlihat tenant, serta langkah tindak lanjut yang tertaut ke permukaan sumber. Query tetap memakai relasi tenant dan scope pengumuman per tenant; regresi `PlatformTenantsTest` lulus 7 tes/101 assertion dengan tiket dan pengumuman tenant lain sebagai kontrol isolasi. Ini belum mencakup audit pengguna nyata atau bukti staging.

Pembaruan lokal `MOD-02`/`MOD-03`: kartu aktivasi Theme 1 kini menampilkan dampak, prasyarat dependensi, dan langkah setup yang berasal dari registry `ModuleSetupMap` sebelum operator menyimpan perubahan. Sinkronisasi memblokir modul yang diminta bila dependensi wajib belum aktif atau belum diminta bersama, mempertahankan state yang sudah aktif, serta memberi peringatan yang menyebut modul dan prasyarat yang kurang; audit aktivasi tetap dipertahankan. `PlatformTenantModuleActivationUiTest` lulus 5 tes/46 assertion. Ini membuktikan kontrak dependensi lokal, bukan persetujuan paket produk, kesiapan setiap modul, atau penerimaan staging.

Irisan `MOD-04` kini menyediakan Katalog Modul pusat untuk superadmin: status `released`, `pilot`, `development`, `planned`, dan `unsupported`, versi, catatan ketersediaan, prasyarat dari `ModuleSetupMap`, serta daftar tenant yang saat ini mengaktifkan modul. Perubahan status/versi memerlukan konfirmasi server `TERAPKAN`, mencatat before/after dan jumlah tenant terdampak pada audit, dan tidak mengubah `tenant_modules` secara otomatis; modul inti tidak dapat diturunkan dari status tersedia. `PlatformModuleCatalogUiTest` lulus 6 tes/32 assertion, termasuk pagar status pilot untuk tenant nyata versus sandbox, sedangkan regresi aktivasi tenant dan kontrak ModuleSetupMap lulus 14 tes/81 assertion. Dependensi masih bersumber dari registry kode dan belum diedit dari UI; penerimaan owner, staging, dan dampak operasional produksi tetap terbuka.

Penyempurnaan lokal `MOD-01`/`MOD-04` (16 Desember 2026): sebelum menerapkan, panel kini menampilkan pratinjau status dan versi sebelum/sesudah serta tenant aktif terdampak (maksimal 50 nama ditampilkan; total dicatat ulang saat simpan). Form dikunci selama pratinjau, dengan pilihan kembali mengedit atau konfirmasi eksplisit. Perubahan registry dan catatan audit berjalan dalam satu transaksi koneksi pusat dengan baris registry dikunci, sehingga kegagalan audit membatalkan perubahan katalog. PHP lint, kompilasi parser/template Vue, dan pemeriksaan whitespace lulus; suite tes tidak dijalankan untuk irisan ini. Browser panel setelah login, tes integrasi transaksi, staging, dan produksi belum diverifikasi.

Pembaruan katalog untuk `MOD-01`/`MOD-06` menampilkan fungsi modul, pengguna utama, kelengkapan spesifikasi, profil dukungan, dan keputusan delivery pada Katalog Modul pusat. Metadata yang belum disepakati secara eksplisit diberi label `Sebagian`, `Perlu validasi`, atau `Belum ditetapkan`, serta mencantumkan tiga kekurangan yang perlu diputuskan; tidak ada status tersebut yang membuka aktivasi atau mengubah tenant. `PusatModul` tenant memakai sumber metadata bahasa yang sama agar penjelasan fungsi/pengguna tidak berbeda antara panel pusat dan tenant. `PlatformModuleCatalogUiTest` tetap lulus 6 tes/32 assertion. Pemilik proses, profil dukungan, detail peran/ekspor/retensi/pemulihan, dan keputusan build/buy/integrate masih memerlukan keputusan produk sebelum modul dapat diklaim siap pilot/produksi.

Untuk irisan `MOD-05`/`CMS-06`, endpoint headless read-only memakai API key yang di-hash di registry pusat, mencocokkan key dengan konteks domain tenant, dan langsung menolak key yang dicabut. Middleware kini meneruskan prefix publik key ke limiter sehingga kuota dapat dipisahkan per integrasi, sementara plaintext tidak masuk attribute request, log, atau kunci limiter. Pembuatan dan pencabutan key dari panel tenant dicatat sebagai audit dengan label/prefix saja; kredensial tidak pernah dicatat. Regresi `TenantApiKeyMiddlewareTest` membuktikan prefix aman diteruskan dan key tenant A ditolak pada tenant B. Kontrak domain/CORS/rate-limit tetap terdokumentasi di `docs/integrations/INTEGRASI-API.md`; plugin client, review pemilik domain, staging, dan produksi masih belum diverifikasi.

Pembaruan lokal panel pusat untuk audit `TEN-01`, `TEN-03`, `MOD-04`, dan `SUP-04`: halaman baca-saja `/platform/audit` tersedia bagi superadmin platform untuk meninjau tindakan pusat, pelaku, objek, dan waktu dengan filter aksi, pencarian, rentang tanggal, serta paginasi. Query hanya menyertakan `audit_logs` dengan `tenant_id` kosong; jejak tenant tetap berada pada database/konteks tenant masing-masing. IP, user agent, dan metadata mentah tidak dikirim ke browser. Pemeriksaan otorisasi runtime, isolasi data melalui database uji, dan tampilan browser belum dijalankan setelah perubahan ini.


Irisan `WFL-04` pada mesin persetujuan pusat kini menolak keputusan oleh pemohon yang sama, memeriksa kembali konteks tenant saat keputusan dibuat, dan mengunci request dalam transaksi agar dua keputusan bersaing tidak menimpa status satu sama lain. Resource Filament dan PWA pimpinan juga menyembunyikan/menolak aksi self-approval; pembatasan role approver tetap berlaku pada kedua permukaan. Regresi terarah `ApprovalEngineTest` lulus 3 tes/7 assertion untuk self-approval, keputusan normal, dan keputusan ganda. Ini memenuhi pagar server-side pemisahan pemohon–penyetuju pada jalur approval yang ada, tetapi pengecualian darurat, mandat berbatas waktu, unit, serta pemeriksaan susulan masih belum dimodelkan dan tetap memerlukan keputusan alur/pilot.

Irisan website pusat untuk `WEB-01`/`MOD-01` memisahkan bagian “Untuk siapa” (konteks jenis lembaga) dari cuplikan “Roadmap modul”; setiap contoh modul diberi status “Roadmap — perlu validasi” dan diarahkan ke katalog. Pada registry pusat `TEN-01`, nama resmi tetap menjadi identitas administrasi sementara nama publik opsional dipakai untuk tampilan daftar/detail dan wizard instalasi. Editor tenant menampilkan nilai sebelum/sesudah dan meminta konfirmasi sebelum menyimpan perubahan; perubahan domain juga menjelaskan dampak rute lama/verifikasi baru. Pembuatan tenant meminta konfirmasi atas ID/domain, provisioning database, dan password awal yang tampil satu kali. Perubahan profil, domain, audit, dan riwayat disimpan dalam satu transaksi pusat. Slug fallback tanpa titik dipetakan ke suffix platform; validasi menolak hostname fallback di luar domain platform. Untuk `TEN-03`, detail tenant pusat menyediakan penerbitan, pemeriksaan TXT, dan rotasi challenge domain kustom; rotasi menghapus status verifikasi sampai bukti TXT baru cocok, tindakan dibatasi ke superadmin serta tenant/domain terkait, dan token tidak dimasukkan ke URL atau audit. Ledger pusat kini menampilkan status DNS, sertifikat HTTPS, dan kondisi endpoint sebagai indikator terpisah berdasarkan bukti pemeriksaan terakhir; status yang belum memiliki sample dinyatakan belum diperiksa. Route halaman status publik dipensiunkan pada 17 Desember karena publikasi status tetap opsional menurut WEB-03; pengelolaan status layanan di Panel Admin Pusat tetap merupakan permukaan berbeda. PHP lint untuk berkas backend terkait dan `git diff --check` lulus. Audit Playwright berbasis source lokal pada 16 Desember 2026 memeriksa `/`, `/daftar`, `/kontak`, `/jelajahi-platform`, `/modul/ppdb`, dan `/platform/login` pada 1440×900 serta 390×844: respons 200, tanpa page error atau overflow, gambar berhasil dimuat, semua field konsultasi berlabel, fokus keyboard terlihat, dan audit target sentuh beranda tidak menemukan kontrol di bawah 24px. Dua halaman katalog juga memiliki `main` dan skip link serta tidak memuat tautan demo. Sesudah temuan, `/daftar` menjaga panel chat tetap tersembunyi dan menempatkan tombol chat setelah formulir. Knowledge pusat diperbarui untuk menunda demo dan handoff chat lintas-origin default tertutup; migration hanya memperbarui sumber knowledge bawaan yang masih berstatus approved dan dikelola sistem. Pemeriksaan langsung live 18 Desember 2026 untuk `WEB-02`/`WEB-04`: `/daftar` berjudul “Konsultasikan kebutuhan”; semua field yang tampak memiliki label, field wajib tertandai, dan panel chat memiliki atribut `hidden`, computed display `none`, serta tidak memiliki client rects. Browser console tidak melaporkan error atau warning. Formulir tidak dikirim, jadi idempotensi lead, penyimpanan data, dan notifikasi belum diverifikasi. Audit WCAG formal, tes Panel Pusat setelah login, staging, DNS tenant, serta pengaruh migration pada database produksi tetap belum diverifikasi.

Verifikasi live lanjutan `WEB-02` pada 18 Desember 2026 sesudah pemeriksaan awal: satu POST memakai identitas sintetis bertanda `[UJI CODEX]` dan email domain contoh; halaman menampilkan `Permohonan diterima` beserta nomor referensi, tanpa error/warning console. Ini membuktikan respons konfirmasi aplikasi untuk satu pengiriman, bukan audit database atau notifikasi. Pengiriman ulang dengan kunci idempotensi sama sengaja tidak dilakukan; pemilik menyatakan catatan tersebut hanya data uji dan meminta penghapusan, bukan arsip konsultasi rutin. Keberadaan record tersimpan dan penghapusannya belum diverifikasi melalui database production. Formulir live tidak memakai data lembaga atau kontak nyata.

Form konsultasi yang berlaku meminta nama dan jenis lembaga, nama kontak, email, uraian kebutuhan, persetujuan, dan kunci idempotensi; WhatsApp serta lokasi bersifat opsional. Aplikasi menetapkan sumber `website`, membuat nomor referensi `PO-…`, dan memberi status awal `new` beserta timestamp. Catatan verifikasi lokal tidak menyimpan nilai persis payload `[UJI CODEX]`; yang diketahui hanya identitas sintetis bertanda dan email domain contoh. Database produksi tidak diperiksa, sehingga nilai tersimpan dan status record belum dikonfirmasi.

Irisan `WFL-05`/`OPS-01` pada presensi PWA Guru kini menerima UUID `client_ref` sebagai ID operasi batch, menyimpannya pada setiap baris presensi, mempertahankan ID selama retry jaringan, dan membuat ID baru setelah penyimpanan berhasil. Server menolak pemakaian ID yang sama untuk tanggal atau rombel berbeda; jalur legacy tetap boleh tanpa ID dan tidak menghapus korelasi yang sudah ada. Presensi PWA juga menyimpan relasi nullable ke `jadwal_pelajaran_id`, sehingga jurnal menghitung hadir dari sesi yang sama tanpa memutus baris lama. Jurnal KBM kini membedakan status `batal` dari `kosong`, dan rekap tidak menghitung hadir untuk sesi yang dibatalkan. Regresi tambahan di `PwaGuruF1Test` lulus 1 tes/4 assertion, `PwaGuruF2Test` lulus 1 tes/10 assertion, dan jalur service legacy `AkademikKpiTest` lulus 1 tes/4 assertion; build Vite lulus 864 modul. Ini menambah jejak sesi, retry, pagar konflik, dan status sesi batal, tetapi antrean offline penuh, penyelesaian konflik dua petugas, dan rekap pilot masih belum menjadi kontrak selesai.

Irisan `TEN-07`/`WFL-01`/`WFL-03` kini memakai `Employee`–`PenugasanPegawai` sebagai sumber konteks kerja server-side: tenant, unit (`Lembaga`), jabatan, tanggal mulai/selesai, dan status unit/jabatan aktif diverifikasi ulang pada setiap request. Akun dengan lebih dari satu penugasan efektif diarahkan ke picker `/konteks`; pilihan hanya menerima ID milik akun dan tenant yang sedang aktif. Middleware diterapkan pada panel tenant dan permukaan staf/PWA; penugasan yang akan datang belum efektif, penugasan yang berakhir menghentikan akses berikutnya, dan akun lama tanpa riwayat penugasan tetap kompatibel. Daftar sesi `/guru` dan detail presensi GET/POST sekarang menyaring kelas sesuai unit konteks; assignment lintas unit (`lembaga_id` NULL) tetap dapat melihat semua unit. Daftar/grid nilai PWA Guru dan daftar/detail rekap wali kelas kini memakai penyaring unit yang sama; URL langsung ke kelas dari unit lain ditolak server-side, sedangkan assignment lintas-unit tetap tidak dibatasi. `PenugasanPegawaiObserver` tidak memberi role turunan sebelum tanggal mulai, lalu resolver menyinkronkan mapping role yang terdaftar saat konteks efektif dipakai. Untuk memperkuat jejak `WFL-03`/`OPS-01`, presensi dan jurnal KBM baru dari PWA menyimpan `penugasan_id`; presensi PWA juga menyimpan `jadwal_pelajaran_id` nullable sebagai jejak sesi, dan hitung hadir jurnal memakai sesi yang sama, sementara pemanggil lama dan baris legacy tetap dapat dibaca tanpa relasi baru. `TenantWorkContextTest` lulus 7 tes/27 assertion untuk tanggal, pilihan dan penyimpanan picker, revokasi, penyaringan unit pada daftar sesi, nilai, dan rekap wali kelas, serta role masa depan; regresi PWA Guru lama lulus 1 tes/5 assertion, dua regresi observer payroll yang terarah lulus 2 tes/9 assertion, dan regresi jurnal+presensi dengan assignment serta jadwal lulus 1 tes/10 assertion. Arti “periode” pada konteks belum ditetapkan—belum ada filter periode akademik mandiri—dan aksi modul lain belum diklaim selesai.

Pembaruan lokal `COM-03`/`COM-04`: Pusat Notifikasi kini menyajikan jumlah delivery yang dibuat, masih terantre, terkirim, gagal, serta pembacaan inbox per broadcast; operator dapat meminta retry untuk delivery gagal yang memiliki penerima tersimpan. Pesan kategori teknis memiliki field terpisah untuk dampak, tindakan tenant, dan kanal bantuan; catatan perubahan internal pada jadwal pemeliharaan tidak disalin ke inbox. Retry mengunci baris gagal, mempertahankan satu baris delivery, dan melewati nomor WhatsApp manual yang memang tidak disimpan untuk pengulangan. `PlatformBroadcastTest` dan `PlatformNotificationsUiTest` lulus 14 tes/141 assertion, sementara `PlatformMaintenanceDeliveryTest` lulus 8 tes/33 assertion untuk copy konteks teknis, pemisahan catatan internal, retry, isolasi audience, status delivery/read, dan URL retry. Kanal WhatsApp dan push tetap fail-closed berdasarkan consent/configuration dan belum diuji terhadap gateway/provider nyata. Ini memenuhi irisan kontrak lokal COM-03/COM-04, bukan bukti SLA, provider delivery, atau staging/production.

Pembaruan lokal `SUP-03`: `PlatformOperationsSnapshot` kini menambahkan sinyal `Delivery notifikasi` ke pemeriksaan dashboard, dengan sumber tabel, waktu pengukuran, status antrean/gagal, dan tautan ke daftar broadcast terbit untuk tindak lanjut. Sinyal ini hanya membaca kegagalan delivery platform dan tidak menginfer keaktifan pesantren dari data santri. `PlatformMetricsTest` penuh lulus 16 tes/78 assertion, dan pemeriksaan dashboard terarah lulus 7 tes/65 assertion; endpoint, heartbeat, domain health, dan insiden tetap memiliki batas verifikasi lokal yang sama.

Pembaruan lokal `SUP-04`: insiden pusat kini memiliki relasi opsional ke `platform_announcements` selain relasi kasus dukungan yang sudah ada. Reminder HTTPS yang dibuat oleh domain monitoring dibawa ke insiden terkait, dan operator dapat menautkan/melepas pengumuman draf atau terbit secara manual; endpoint hanya menerima pengumuman global atau yang menarget tenant insiden, lalu mencatat perubahan pada audit. Ledger memperlihatkan tenant terdampak, status komunikasi, dan tiket tindak lanjut tanpa membuka data tenant lain. Regresi insiden/UI lulus 6 tes/52 assertion; suite domain monitoring yang mencakup pembukaan insiden dan pengikatan reminder lulus 5 tes/29 assertion. Provider, staging, dan operasi produksi tetap belum diverifikasi.

Setelah perubahan panel, `npm run build` kembali lulus dengan 864 modul tertransformasi, dan `php artisan view:cache` lulus. `git diff --check` tidak menemukan whitespace error; peringatan yang tersisa hanya normalisasi CRLF pada berkas lain yang sudah dirty.

## 14. Pertanyaan keputusan terbuka

1. Asy-Syifaa Wal Mahmuudiyyah adalah kandidat pilot awal; siapa pemilik proses, penanggung jawab, dan pemberi persetujuan yang akan mengesahkan scope pilot?
2. Siapa berwenang membuat tenant, menunjuk admin pertama, dan memvalidasi unit serta mandat data?
3. Apakah model setelah demo berupa SaaS berbayar, akses gratis dengan kontribusi infrastruktur yang benar-benar sukarela, atau kombinasi yang memiliki batas jelas? Jika ada biaya layanan kontraktual, bagaimana kontrak dan status layanan dikelola tanpa menyebutnya donasi?
4. Siapa badan hukum penerima dukungan sukarela platform; dokumen, pembatasan penggunaan, komplain, pengembalian, dan pelaporan apa yang perlu dipublikasikan?
5. Apakah perencanaan permintaan berkala perlu batas frekuensi, persetujuan penerima, dan pilihan berhenti/mengabaikan permintaan?
6. Setelah website dan demo, apakah alur pilot Asy-Syifaa dimulai dari website tenant, sistem internal, aplikasi, atau satu alur operasional tertentu? Rekomendasi riset untuk pesantren bermukim tetap menjadi kandidat, bukan keputusan.
7. Sinyal operasional mana yang akan masuk monitoring, siapa menindaklanjuti, dan kapan data cukup untuk mengukur klaim 24/7 atau uptime 99%?
8. Kanal komunikasi tenant apa yang benar-benar tersedia; bagaimana persetujuan, biaya, bukti pengiriman, dan jalur cadangan dicatat?
9. Bagaimana domain publik, login, dan integrasi eksternal dipetakan; siapa mengonfirmasi kepemilikan dan pencabutan akses?
10. **Dijawab 19 Desember 2026:** gunakan kebijakan akses dukungan yang fleksibel menurut kelas data dan kontrak tenant. Konten yang dikirim sebagai bagian dari tiket hanya boleh dibaca petugas yang ditugaskan pada kasus itu, dengan alasan, batas waktu, dan audit; kontrak tenant dapat mewajibkan persetujuan eksplisit tenant per kasus/lampiran. Data operasional tenant di luar tiket default-deny dan memerlukan persetujuan admin tenant untuk cakupan objek tertentu. Pengecualian darurat tetap nonaktif sampai SOP dan pemisahan persetujuannya disetujui. Baseline tiket memakai grant konten terpisah maksimal 30 menit yang terikat ke sesi melalui HMAC ID sesi, step-up password + TOTP, dan audit. Policy dapat diatur per tenant dari editor pusat; perubahan policy mencabut grant konten aktif untuk tenant itu. `tenant_approval_required` memblokir konten sampai consent flow tersedia. Grant tidak memberi hak mengubah data operasional tenant; balasan adalah mutasi terpisah pada percakapan dukungan pusat yang dibatasi ke tiket dan diaudit. Approval per kasus/lampiran, pemberitahuan tenant, dan akses data di luar tiket belum tersedia.
11. Berapa jam layanan, penanggung jawab, prioritas, dan eskalasi yang realistis sebelum SLA dipublikasikan?
12. Format ekspor, masa retensi/cadangan, dan masa transisi apa yang disepakati ketika tenant berhenti?

### Keputusan yang memerlukan konfirmasi pemilik produk

PRD v1.0 mengusulkan donasi wajib sebagai syarat layanan, kebijakan keterlambatan yang dapat memengaruhi akses, serta konfigurasi nominal/rumus dan masa tenggang. Ini bertentangan dengan keputusan pemilik produk sebelumnya: kontribusi bersifat sukarela dan layanan tetap berjalan. Keputusan lama tetap menjadi baseline; sebelum mengubah DON-01, DON-02 atau DON-06, pemilik produk harus secara eksplisit menyetujui model baru, penerima yang sah, ketentuan, pemeriksaan rekening, mekanisme keberatan/pengembalian, dan dampak bagi lembaga.

PRD v1.0 juga memilih jadwal–presensi sebagai alur layanan pertama, sementara riset sebelumnya merekomendasikan izin keluar sampai kembali terkonfirmasi untuk konteks pesantren bermukim. Pilihan pilot membutuhkan persetujuan lembaga mitra dan pemilik proses. Sampai itu ada, keduanya adalah kandidat, bukan komitmen implementasi.

### Keputusan pemilik produk untuk website pusat

- Pemeriksaan GET baca-saja menemukan `/v3` masih merespons HTTP 200. Pemilik memilih memensiunkannya dengan redirect permanen ke `/`; source lokal sudah diarahkan dan menunggu rilis.
- Gunakan aset maskot yang sudah live di `public/assets/brand/mascot-<key>.png`. Salinan PNG/SVG maskot pengembangan yang tidak dipakai situs dihapus; `/brand` memakai manifest path ke aset live.
- Arsipkan data konsultasi pusat dalam batch bulanan dan hapus saat berumur satu tahun dari `created_at`. Tujuan, format, enkripsi, akses arsip, dan penanganan lead yang sudah terhubung ke tenant perlu ditetapkan sebelum purge otomatis diaktifkan.
- Catatan uji `[UJI CODEX]` dikecualikan dari arsip konsultasi rutin dan harus dihapus sebagai data uji; status penghapusan production belum diverifikasi.
- Video pengantar beranda tidak memerlukan transkrip penuh. Ringkasan teks yang ada tetap menjadi ringkasan, bukan transkrip.

## 15. Rencana validasi sebelum implementasi

1. Wawancarai pemilik proses, pelaksana, pemeriksa, petugas pengganti, admin, dan support untuk profil lembaga yang dipilih; minta peragaan kasus nyata dengan data disamarkan.
2. Catat kondisi awal untuk sekurangnya dua siklus yang sebanding bila frekuensi alur memungkinkan: volume, waktu kerja, input ulang, selisih, kasus gagal, dan beban petugas lain.
3. Uji tugas onboarding/situs serta satu alur kerja terpilih. Sertakan penolakan/pembatalan, penggantian petugas, izin tidak ada, bukti ganda, koneksi terputus, perbaikan dan ekspor.
4. Tampilkan pembilang dan penyebut untuk sampel kecil; sepakati ambang sebelum pilot; jangan mengklaim dampak atau penghematan nasional dari satu lembaga.
5. Tetapkan satu sumber kebenaran dan prosedur cadangan bernomor untuk gangguan. Jangan menjalankan dua sistem operasional tanpa kejelasan mana yang dipakai mengambil keputusan.
6. Tetapkan kriteria berhenti: akses salah, status kritis tak terkonfirmasi, data hilang, selisih yang tak dapat ditelusuri, atau beban kerja yang berpindah tanpa manfaat.
7. Tinjau privasi data anak, peran pemroses/pengendali, kegiatan pengumpulan dana dan kewajiban izin dengan pihak kompeten sebelum pemakaian produksi sesuai risiko fitur.
8. Pemilik proses memilih lanjut, revisi, atau hentikan; implementasi produksi baru direncanakan setelah skenario, izin, model data, biaya siklus hidup, ekspor dan pemulihan disetujui.

## 16. Riset dan sumber

### Riset adopsi sistem pesantren

- Studi E-Santren (2024), mixed-method dengan kuesioner dan focus group, melaporkan persepsi peserta tentang efisiensi administrasi, akurasi, pemantauan, dan kepatuhan. Abstrak yang tersedia tidak mencantumkan ukuran sampel; hasil dipakai sebagai indikasi untuk diuji, bukan generalisasi. [Rekam ilmiah ITS](https://scholar.its.ac.id/en/publications/enhancing-administrative-efficiency-in-pondok-pesantren-exploring/)
- Studi kasus SISANTRI (tesis, 2025) di satu pesantren mengidentifikasi komitmen pimpinan, sosialisasi/pelatihan, kesiapan infrastruktur, dan evaluasi berkelanjutan sebagai faktor adopsi; migrasi data, keterbatasan infrastruktur, dan ketidakbiasaan staf/wali sebagai hambatan. Ini hanya satu studi kasus. [Repositori UIMSYA](https://repository.uimsya.ac.id/id/eprint/1651/)

### Aksesibilitas, otorisasi, privasi, dan kontribusi

- W3C WCAG 2.2 menetapkan target pointer minimum 24×24 CSS px pada SC 2.5.8 dengan pengecualian tertentu; 44×44 px adalah kriteria enhanced tingkat AAA yang berbeda. [Rekomendasi WCAG 2.2](https://www.w3.org/TR/WCAG22/)
- OWASP menganjurkan default deny, validasi izin pada setiap permintaan, dan least privilege. Ini menjadi dasar persyaratan produk; implementasi tetap harus dirancang sesuai model multi-tenant repo. [OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html)
- UU 27/2022 tentang Pelindungan Data Pribadi, Pasal 25, mengatur perlakuan khusus terhadap pemrosesan data anak dan persetujuan orang tua/wali. Pasal lain mengatur tujuan, dasar, transparansi, hak dan kewajiban; penentuan penerapan terhadap tiap fitur memerlukan tinjauan hukum. [JDIH Komdigi — UU 27/2022](https://jdih.komdigi.go.id/produk_hukum/view/id/832/t/undangundang%2Bnomor%2B27%2Btahun%2B2022)
- Permensos 8/2024 berstatus berlaku dan mengubah beberapa ketentuan Permensos 8/2021 mengenai penyelenggaraan pengumpulan uang atau barang. Sumber ini menandai perlunya tinjauan sebelum membuat alur pengumpulan; PRD tidak menyimpulkan izin tertentu otomatis berlaku untuk semua bentuk kontribusi. [JDIH BPK — Permensos 8/2024](https://peraturan.bpk.go.id/Details/311984/permensos-no-8-tahun-2024)
- PP 29/1980 tercatat pada basis data peraturan BPK sebagai pelaksanaan UU pengumpulan sumbangan. Relevansi dan aturan mutakhir untuk model yang dipilih harus ditelaah oleh penasihat hukum. [JDIH BPK — PP 29/1980](https://peraturan.bpk.go.id/Details/66625/pp-no-29-tahun-1980)

---

## Lampiran A — Peta sumber lokal

- Struktur domain dan route publik: [`routes/web.php`](../../routes/web.php#L51-L64)
- Surface panel pusat Theme 1: [`PlatformDashboardController.php`](../../app/Http/Controllers/Platform/PlatformDashboardController.php), [`PlatformAppLayout.vue`](../../resources/js/Layouts/PlatformAppLayout.vue), [`resources/js/Pages/Platform`](../../resources/js/Pages/Platform), serta [`AdminPanelProvider.php`](../../app/Providers/Filament/AdminPanelProvider.php) untuk bridge auth/tenant
- Model dan resource tenant: [`Tenant.php`](../../app/Models/Tenant.php), [`TenantResource.php`](../../app/Filament/Resources/Tenants/TenantResource.php)
- Pengaturan modul platform: [`PusatModul.php`](../../app/Filament/Pages/PusatModul.php), [`AktivasiModulTenant.php`](../../app/Filament/Pages/AktivasiModulTenant.php), [`ModuleService.php`](../../app/Services/ModuleService.php), [`tenant_modules.php`](../../config/tenant_modules.php)
- Website tenant: [`WebsiteBuilder.php`](../../Modules/CMS/app/Filament/Pages/WebsiteBuilder.php), [`TenantLandingPageController.php`](../../Modules/CMS/app/Http/Controllers/TenantLandingPageController.php), [`TenantWebsiteService.php`](../../Modules/CMS/app/Services/TenantWebsiteService.php)
- Dokumen konteks onboarding dan integrasi: [`PANDUAN-ONBOARDING-TENANT.md`](../onboarding/PANDUAN-ONBOARDING-TENANT.md), [`PLAN-INTEGRASI-WEBSITE.md`](../integrations/PLAN-INTEGRASI-WEBSITE.md)
- Peta Graphify terkurasi: artefak historis `GRAPH_REPORT.md` dan `graph.html` tidak tersedia pada checkout aktif; buka source aktual sebelum mengambil keputusan implementasi.

Pembaruan kode lokal TEN-03 pada 18 Desember 2026: wizard instalasi menolak domain khusus yang sama dengan subdomain otomatis, dan tautan panel admin awal memakai subdomain platform terkelola. Domain website/panel khusus yang baru ditambahkan ditandai sebagai menunggu verifikasi TXT, dengan instruksi melanjutkan verifikasi dari Detail Mitra. Keputusan pemilik mengizinkan tenant dan akun admin disiapkan lewat subdomain platform selama domain khusus terkunci dari login dan situs publik. Registry pusat dan command provisioning kini menggunakan identitas admin bawaan yang tidak memakai host custom pending; detail tenant menampilkan URL login subdomain terkelola. Regresi provisioning dan guard publik ditambahkan, tetapi belum dijalankan lokal atau di live; perubahan branch ini belum dirilis maupun diverifikasi di produksi.

Pembaruan kode lokal TEN-07/WFL-01/WFL-03 pada 18 Desember 2026: pengelola non-superadmin hanya dapat menetapkan izin pusat yang memang dimilikinya melalui role custom; role bawaan/tenant dan akun superadmin tidak dapat diubah melalui manajemen akses pusat. Regresi eskalasi role dan akun ditambahkan tetapi tidak dijalankan; perubahan belum dirilis maupun diverifikasi pada panel live.

Pembaruan kode lokal BLOG-02/ISO-01 pada 18 Desember 2026: aksi tambah, ubah, dan hapus pengguna/peran pusat kini dicatat oleh actor dan subject di ledger pusat dalam transaksi yang sama. Metadata hanya menyimpan slug peran/izin dan nama field yang berubah; nilai identitas atau kredensial tidak disimpan. Regresi untuk keenam aksi ditambahkan; CI dan verifikasi Panel Admin live masih menunggu.

## Lampiran B — Ketentuan makna istilah

- **Tenant:** satu organisasi pesantren/yayasan yang ruang data dan penggunanya dibatasi.
- **Ruang kerja platform:** area superadmin/internal Pesantren.online.
- **Ruang kerja tenant:** area staf pesantren untuk mengelola konfigurasi yang diizinkan, modul, dan situs publik.
- **Situs publik tenant:** halaman yang dapat dibuka tanpa login dan dikelola tenant.
- **Kontribusi/donasi platform:** dukungan sukarela kepada penerima yang harus disebutkan; bukan invoice kewajiban layanan.
- **Monitoring layanan:** status teknis yang dapat diverifikasi seperti domain, aplikasi, antrean, atau insiden. Istilah “aktif” harus didefinisikan terpisah sebelum dipakai sebagai label tenant.

## Lampiran C — Matriks penelusuran riset ke PRD

| Temuan/rekomendasi riset | Sumber utama | Persyaratan/keputusan PRD | Status dan batas |
|---|---|---|---|
| Empat profil utama memiliki pemilik kerja, objek, dan ritme berbeda; skala bukan sekadar jumlah santri. | PDF hlm. 3–7; Riset Markdown §A–B; Dokumentasi §5 | §4 pengguna; MOD-01/03; Tahap 0/4 | Perlu validasi wawancara per calon tenant; jangan membuat persona universal. |
| Pilih satu serah-terima nyata sebagai pilot; untuk pesantren bermukim kandidatnya izin keluar sampai kembali terkonfirmasi. | PDF hlm. 3, 31–33; Riset Markdown §E; Dokumentasi §7 | PIL-01/02; Tahap 0/3; keputusan terbuka 1 dan 6 | Rekomendasi, belum ada lokasi/mitra/pemilik proses yang menyetujuinya. |
| Mandat tenant/unit, peran ganda, periode kewenangan, serah terima, dan pemisahan lintas organisasi perlu eksplisit. | PDF hlm. 4–5, 39, 107; Dokumentasi §1, §3, §10 | Ringkasan; WFL-01/03; NFR keamanan dan isolasi | Prinsip arsitektur produk; struktur final divalidasi dengan pemilik data. |
| Persetujuan dibedakan dari peristiwa nyata, penerimaan, koreksi, dan rekonsiliasi; status komunikasi bukan status proses. | PDF hlm. 3, 31–33; Riset Markdown lampiran “Empat aturan proses”; Dokumentasi §7–10 | Prinsip 9; WFL-02/04; PIL-02 | Rancangan uji; status ditetapkan per alur, bukan satu state machine generik. |
| Data memerlukan ID stabil, hubungan/keanggotaan bertanggal, jejak perubahan, ekspor, dan jalan keluar. | PDF hlm. 39, 129; Riset Markdown lampiran “Spesifikasi minimum”; Dokumentasi §6, §10 | WFL-03/06; NFR isolasi dan impor/ekspor | Kriteria minimum; field, retensi, dan bentuk arsip ditentukan per modul/kontrak. |
| Koneksi lemah, perangkat bersama, pengiriman ulang, konflik data, dan pengurus berganti perlu diuji. | PDF hlm. 31–33; Riset Markdown lampiran “Spesifikasi minimum”; Dokumentasi §10 | WFL-05/06; NFR kinerja/keandalan; PIL-02 | Mode luring penuh bukan komitmen MVP; perilaku cadangan dipilih per alur. |
| Katalog luas berisi 38 modul, 65 alur, dan 68 kelompok kebutuhan; sebagian kebutuhan belum terinci. | PDF sampul, hlm. 2, 107, 121; Riset Markdown §lampiran teknis | MOD-01/03/04; §9; Tahap 4; PIL-03 | Backlog, bukan scope MVP atau bukti permintaan pasar; status spesifikasi perlu ditampilkan. |
| Gunakan sistem khusus/yang sudah ada bila menyelesaikan kebutuhan dengan biaya dan bukti memadai; bangun untuk celah berulang yang punya pemilik dan anggaran pemeliharaan. | Riset Markdown §D–E dan “Penggunaan aplikasi”; PDF §prioritas/pengadaan | MOD-05; Tahap 4; Risiko §12 | Rekomendasi pengadaan; versi, tarif, akses akun dan uji vendor perlu diperiksa ulang. |
| Dana untuk tujuan berbeda memerlukan penerima, arus, kewenangan, pembukuan, dan laporan yang dapat dibedakan. | PDF hlm. 3–4; Dokumentasi §8; Riset Markdown §I | DON-04/05/06; WFL-04; keputusan terbuka 3–5 | Kontribusi platform sukarela/manual adalah keputusan pemilik; izin dan badan penerima belum disimpulkan PRD. |
| Publikasi, data anak, kesehatan/konseling, keuangan, dan bantuan sensitif perlu pembatasan serta pemeriksaan khusus. | Dokumentasi §9; Riset Markdown §G/I; PDF daftar rujukan P12/P21/P22 dan lainnya | NFR privasi/keamanan; SUP-01/04; PIL-02 | Verifikasi aturan mutakhir dan SOP lembaga sebelum mengaktifkan modul sensitif. |
| Ukur sebelum/sesudah, tampilkan sampel kecil secara jujur, sertakan beban semua petugas, dan tetapkan kondisi berhenti. | PDF hlm. 31–33, 129; Riset Markdown §E–F | PIL-01/02; §11 metrik; §15 validasi | Ambang riset adalah usulan; pemilik proses menyetujui ambang lokal sebelum pilot. |

### Backlog modul menurut kesiapan

1. **Fondasi bersama:** identitas, unit, keanggotaan/peran, kalender, formulir/permintaan, persetujuan, dokumen, komunikasi, audit, laporan, ekspor, dan pemulihan.
2. **Kandidat pesantren:** penerimaan santri, penempatan, izin/gerbang, kegiatan/asrama, halaqah/tahfiz, kesehatan terbatas, pembayaran jika dipungut, dan portal wali.
3. **Kandidat sekolah/madrasah:** siswa/kelas, penerimaan, jadwal/kehadiran, penilaian/rapor, perpustakaan, serta referensi dan pelaporan sistem resmi per satuan.
4. **Kandidat yayasan:** anggaran/persetujuan, pengadaan/penerimaan barang, kas-bank, aset, laporan lintas unit sesuai mandat, serta dana sosial terikat.
5. **Kandidat majelis/KBIHU dan tambahan:** agenda/kajian, relawan, pelaporan, bimbingan/manasik, perjalanan, wakaf, perlindungan anak, koperasi/pasar komunitas. Semua memerlukan pemilik proses, kewenangan, kebutuhan, dan biaya yang dikonfirmasi sebelum prioritas pembangunan.

Status katalog memakai **terinci / sebagian / perlu validasi / tidak relevan untuk profil dasar**. Status bukan skor penggunaan, kelulusan hukum, atau kesiapan produksi. Setiap modul menautkan alur, pengguna, prasyarat, risiko, sumber, keputusan build/buy/integrate, kriteria demo, dan bukti uji.
