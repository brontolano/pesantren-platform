# PRD — Perancangan Ulang Pesantren.online

| Atribut | Nilai |
|---|---|
| Produk | pesantren.online — platform dan pendamping digital untuk pesantren serta lembaga Islam dan sosial |
| Versi | 0.4 — urutan website pusat, panel admin pusat, dan modular tenant |
| Tanggal | 2026-12-16 |
| Status | Draf aktif; website pusat dan panel admin pusat menjadi fokus tahap ini, demo ditunda, dan modul tenant/mitra dikembangkan kemudian bersama pemilik produk |
| Pemilik produk | Hamdan / tim Pesantren.online |
| Cakupan | Situs pusat, ruang kerja superadmin, modul platform, ruang kerja tenant dan situs publik tenant |
| Baseline repo | Aplikasi lama: `main` pada `cf87b257dc99663ea34714e85d340b3795de7960`; platform Laravel v2: `apps/platform-v2` ditinjau 29 November 2026, belum dianggap tervalidasi produksi |

> PRD ini menjadi dokumen produk baru yang fokus pada Pesantren.online. Dokumen ini melengkapi, bukan menggantikan, [`docs/product/PRD.md`](PRD.md), yang membahas platform operasional Asy-Syifaa. PRD ini menjelaskan kebutuhan dan hasil yang diinginkan. Keputusan teknis rinci dibuat setelah alur prioritas tervalidasi.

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

### 0.5 Urutan pembangunan saat ini — 16 Desember 2026

Fokus tahap ini adalah **website pusat Pesantren.online** dan **Panel admin pusat** untuk `https://pesantren.online`. Panel mengelola pendaftaran mitra, konten, registry tenant, domain, katalog dan status modul, komunikasi, dukungan, audit, serta kondisi layanan. Peta kebutuhan PRD untuk irisan ini: `WEB-01`–`WEB-04`, `TEN-01`, `TEN-03`–`TEN-05`, `MOD-01`, `MOD-04`, `COM-01`, `COM-03`–`COM-04`, dan `SUP-02`–`SUP-04`; penyebutan ID menandai area kerja, bukan klaim bahwa seluruh acceptance telah dipenuhi.

`WEB-05` serta pengembangan dan pembukaan `demo.pesantren.online` ditunda. Modul operasional tenant/mitra akan dirancang dan dikembangkan bersama pemilik produk pada tahap berikutnya. Katalog pusat boleh menampilkan status dan prasyarat sebagai fondasi, tanpa menganggap modul-modul tersebut telah disetujui untuk dikembangkan atau dirilis.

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
| Host pusat dan host tenant sudah dibedakan pada rute root; tenant tipe sistem menuju alur login, tipe lain menampilkan landing tenant. | [`routes/web.php`](../routes/web.php#L51-L64) | Ini fakta alur kode, bukan bukti pengalaman pengguna sudah sederhana atau konsisten. |
| Panel platform telah mendaftarkan resource tenant, invoice, aktivasi modul, dan halaman platform lain. | [`app/Providers/Filament/AdminPanelProvider.php`](../app/Providers/Filament/AdminPanelProvider.php#L55-L96) | Pendaftaran resource tidak membuktikan semua kebutuhan support/monitoring telah terpenuhi. |
| Pengelolaan tenant punya resource khusus. | [`app/Filament/Resources/Tenants/TenantResource.php`](../app/Filament/Resources/Tenants/TenantResource.php) dan [`app/Models/Tenant.php`](../app/Models/Tenant.php) | Struktur field perlu dipetakan kembali terhadap informasi tenant yang benar-benar dibutuhkan. |
| Modul dikelola melalui pusat modul, aktivasi tenant, service, dan konfigurasi tersendiri. | [`app/Filament/Pages/PusatModul.php`](../app/Filament/Pages/PusatModul.php), [`app/Filament/Pages/AktivasiModulTenant.php`](../app/Filament/Pages/AktivasiModulTenant.php), [`app/Services/ModuleService.php`](../app/Services/ModuleService.php), [`config/tenant_modules.php`](../config/tenant_modules.php) | Perlu validasi dengan pengguna apakah pembagian dan istilah modul masuk akal. |
| Tenant telah memiliki builder situs dan konten CMS seperti profil, artikel, galeri, serta komentar. | [`Modules/CMS/app/Filament/Pages/WebsiteBuilder.php`](../Modules/CMS/app/Filament/Pages/WebsiteBuilder.php), [`Modules/CMS/app/Http/Controllers/TenantLandingPageController.php`](../Modules/CMS/app/Http/Controllers/TenantLandingPageController.php), [`Modules/CMS/app/Services/TenantWebsiteService.php`](../Modules/CMS/app/Services/TenantWebsiteService.php) | Keberadaan CMS tidak menjamin editor mudah dipakai atau mendukung semua kebutuhan publik. |
| Sudah ada konsep integrasi situs eksternal dengan layanan platform melalui subdomain, embed, atau API. | [`docs/integrations/PLAN-INTEGRASI-WEBSITE.md`](../integrations/PLAN-INTEGRASI-WEBSITE.md) | Dokumen itu berstatus perencanaan; jangan menganggap semua pola sudah tersedia di produksi. |
| Panduan onboarding yang ada melibatkan pembuatan tenant, pengaturan domain/modul, DNS, kredensial, branding, dan input data. | [`docs/onboarding/PANDUAN-ONBOARDING-TENANT.md`](../onboarding/PANDUAN-ONBOARDING-TENANT.md) | Panduan adalah bukti beban langkah yang direncanakan, bukan pengukuran lama onboarding aktual. |
| Invoice platform dan pengaturan notifikasi tersedia sebagai permukaan yang berbeda dari pengumuman dukungan lintas tenant. | [`PlatformInvoiceResource.php`](../app/Filament/Resources/Billing/PlatformInvoiceResource.php), [`PengaturanNotifikasi.php`](../app/Filament/Pages/PengaturanNotifikasi.php) | Donasi dan pengumuman resmi membutuhkan model dan alur produk yang ditetapkan, bukan sekadar mengganti label. |

Fakta di atas menjelaskan aplikasi lama yang memakai Filament dan menjadi baseline eksplorasi awal; ini bukan sumber kebenaran untuk status UI Laravel v2.

### 2.1.1 Fakta implementasi Laravel v2 yang ditinjau

| Observasi kode | Bukti | Batas makna |
|---|---|---|
| Platform v2 memakai rute/controller dan Blade view terpisah untuk ruang `/platform` dan ruang tenant. | [`routes/web.php`](../apps/platform-v2/routes/web.php), [`PlatformConsoleController.php`](../apps/platform-v2/app/Http/Controllers/Platform/PlatformConsoleController.php), [`TenantConsoleController.php`](../apps/platform-v2/app/Http/Controllers/Tenant/TenantConsoleController.php) | Bentuk kode tidak membuktikan navigasi atau alur sudah lolos uji pengguna. |
| Tindakan platform diikat ke middleware permission per rute; kode juga memisahkan role/permission, MFA, dan audit platform. | [`EnsurePlatformPermission.php`](../apps/platform-v2/app/Http/Middleware/EnsurePlatformPermission.php), [`PlatformRole.php`](../apps/platform-v2/app/Auth/PlatformRole.php), [`PlatformMfaController.php`](../apps/platform-v2/app/Http/Controllers/Platform/PlatformMfaController.php), [`PlatformAudit.php`](../apps/platform-v2/app/Support/PlatformAudit.php) | Implementasi tetap perlu uji negative-access, konfigurasi, migrasi, dan tenant lintas konteks sebelum produksi. |
| V2 memiliki editor profil publik tenant dan editor halaman teks sederhana dengan draf/preview/publikasi, riwayat revisi, pemulihan, serta halaman publik berbasis slug. Domain login dan situs publik dipisahkan, diverifikasi secara independen, dan diarahkan ke rute sesuai tujuannya. Metadata canonical dan sosial dirender dari URL yang dipakai pengunjung. | [`TenantSiteController.php`](../apps/platform-v2/app/Http/Controllers/Tenant/TenantSiteController.php), [`TenantSitePageController.php`](../apps/platform-v2/app/Http/Controllers/Tenant/TenantSitePageController.php), [`PublicTenantSiteController.php`](../apps/platform-v2/app/Http/Controllers/Tenant/PublicTenantSiteController.php), [`TenantDomainVerificationTest.php`](../apps/platform-v2/tests/Feature/TenantDomainVerificationTest.php), [`TenantWebsiteTest.php`](../apps/platform-v2/tests/Feature/TenantWebsiteTest.php), [`TenantWebsitePagesTest.php`](../apps/platform-v2/tests/Feature/TenantWebsitePagesTest.php) | Snapshot publik disimpan pada cache per tenant selama maksimal 60 detik dan dibersihkan setelah publikasi/pemulihan; tes lokal historis memeriksa isolasi cache dan kesegaran konten, bukan manfaat performa kuantitatif. Tes domain kustom dan metadata situs lulus secara lokal melalui gate G56–G59; ini tidak membuktikan DNS publik atau staging. Implementasi halaman masih editor teks sederhana; builder halaman/artikel/galeri, blok, dan templat belum tersedia. DNS publik, sertifikat TLS, audit aksesibilitas formal pada browser/pembaca layar, benchmark performa, dan staging belum diverifikasi. Baseline statis landing G55 tidak membuktikan kesesuaian WCAG penuh. CMS aplikasi lama tidak menjadi bukti kapabilitas v2. |
| Permintaan kontribusi punya jalur bank manual, pelaporan transfer tenant, dan konfirmasi nominal oleh operator berbeda dari pembuat permintaan; tes fitur lokal memeriksa pemisahan nominal, idempotensi periode, dan layanan tetap aktif. | [`PlatformDonationController.php`](../apps/platform-v2/app/Http/Controllers/Platform/PlatformDonationController.php), [`TenantDonationController.php`](../apps/platform-v2/app/Http/Controllers/Tenant/TenantDonationController.php), [`DonationRequest.php`](../apps/platform-v2/app/Models/DonationRequest.php), [`PlatformDonationTest.php`](../apps/platform-v2/tests/Feature/PlatformDonationTest.php) | Tidak ada bukti integrasi pembayaran otomatis; penerima/tata kelola/tanda terima masih TBD; kode lokal bukan bukti kesiapan produksi. |
| Pemeriksaan kesehatan tenant dipicu oleh operator; permintaan dukungan dan status layanan tersedia sebagai permukaan berbeda. | [`PlatformConsoleController.php`](../apps/platform-v2/app/Http/Controllers/Platform/PlatformConsoleController.php) dan halaman `resources/views/platform` | Bukan monitoring kontinu, SLA, atau sinyal aktivitas santri. Definisi dan kapasitas support masih perlu persetujuan. |

Status implementasi per kelompok ID, batas fitur lokal, dan kebutuhan serah terima pemilik dirinci pada [crosswalk PRD–implementasi v2](v2/product/prd-implementation-crosswalk.md).

### 2.2 Temuan Graphify

Graphify terarah memetakan kode `apps/platform-v2` dan `packages/pesantren-design-system`: 1.186 node dan 2.798 tautan mentah. Laporan klaster memuat 136 komunitas dan 2.763 sisi sesudah pembentukan graph. Pemeriksaan tidak menemukan ujung relasi yang hilang; empat *self-loop* tercatat. Cara membuat ulang, batas cakupan, serta keterbatasan ekstraksi Blade/CSS didokumentasikan di [peta Graphify v2](v2/architecture/graphify.md); hasil lokal tersimpan di `graphify-out/v2-scoped/` dan tidak masuk Git.

Temuan tersebut **bukan penilaian kualitas produk atau bukti dampak bisnis**. Ekstraksi memakai `--code-only`, sehingga panduan, stylesheet CSS, dan sebagian templat Blade tidak dipetakan secara semantik. Graphify hanya alat navigasi; perilaku aktual tetap diperiksa pada source, hasil verifikasi, dan lingkungan yang sesuai. Graph lama yang mencampur kode v2 dengan modul legacy tidak dipakai sebagai dasar temuan di atas.

### 2.3 Inferensi dan asumsi produk

- **Inferensi:** onboarding yang mengharuskan pesantren memahami tenant, paket, toggle modul, DNS, branding, dan data sejak awal kemungkinan menambah hambatan. Ini diturunkan dari urutan pada panduan, bukan hasil uji pengguna.
- **Asumsi untuk rancangan:** setiap pesantren memerlukan satu catatan identitas tenant yang menjadi sumber kebenaran bagi kontak, alamat, domain, status layanan, dan pemilik akun.
- **Keputusan pemilik produk yang sudah diberikan:** kontribusi kepada platform bersifat sukarela; layanan tetap berjalan saat kontribusi belum diberikan; pencatatan dilakukan melalui rekening bank Indonesia yang dikonfigurasi dan dikonfirmasi manual; permintaan dapat dibuat satu per satu maupun melalui proses berkala. Keputusan ini tidak berlaku untuk dana milik tenant, donasi publik tenant, atau kewajiban kontraktual lain.
- **Belum diputuskan:** badan penerima hukum, izin/ketentuan penghimpunan yang relevan, perlakuan pengembalian, dan bentuk tanda terima. Keputusan tersebut harus ditelaah sebelum publikasi/pengumpulan diperluas.
- **Belum diketahui:** apakah ada biaya layanan wajib yang terpisah dari dukungan sukarela pada masa depan. PRD tidak boleh menggabungkan dua konsep tersebut.
- **Belum diketahui:** definisi “monitoring aktif” yang diinginkan, sumber sinyalnya, siapa yang merespons, dan target waktunya.

### 2.4 Sintesis riset terbaru


Tiga bahan yang diberikan pemilik produk ditelaah: [Dokumentasi_Lengkap_Pesantren_Online.md](../_dokumen/Dokumentasi_Lengkap_Pesantren_Online.md) (versi 1.1, 29 November 2026), [Riset_Sistem_Lembaga_Islam_Indonesia.md](../_dokumen/Riset_Sistem_Lembaga_Islam_Indonesia.md), dan [Laporan_Final_Sistem_Lembaga_Islam_Indonesia_2026-11-29.pdf](../_dokumen/Laporan_Final_Sistem_Lembaga_Islam_Indonesia_2026-11-29.pdf). PDF adalah konsolidasi terbaru dan memperluas Markdown riset: 65 alur, 38 modul, 68 kelompok kebutuhan asal (35 umum, 21 perjalanan/dana sosial, 12 pasar komunitas; 54 terinci dan 14 sebagian), serta 143 entri rujukan dengan 140 URL unik. Angka ini menggambarkan isi laporan, bukan jumlah lembaga yang membutuhkan fitur, tingkat adopsi, atau komitmen pembangunan.

Riset menyarankan produk dimulai dari satu alur dengan pemilik proses, kejadian nyata, pengecualian, keluaran, dan hasil yang dapat diperiksa. Peran, unit, periode kewenangan, status persetujuan, kejadian pelaksanaan, penerimaan, dan rekonsiliasi perlu dibedakan. Inti bersama yang layak diuji adalah identitas dan hubungan orang, unit/peran, permintaan/persetujuan, komunikasi, arsip, audit, ekspor, dan alih petugas. Modul pendidikan, asrama, dana sosial, perjalanan, wakaf, perpustakaan, dan ekonomi komunitas menjadi katalog kandidat yang diaktifkan sesuai mandat serta kesiapan.

Status bukti: sumber tertulis, SOP lokal, studi kasus, dan dokumentasi vendor mendukung pemetaan kebutuhan tertentu. Prioritas, skenario, urutan kerja, serta kriteria manfaat adalah rekomendasi untuk diuji. Laporan menyatakan belum melakukan wawancara baru, observasi kerja, uji akun lembaga, pengukuran biaya lapangan, atau survei adopsi nasional. Aturan yang berubah dan koneksi ke sistem pemerintah harus diperiksa kembali untuk jenis lembaga, versi, dan tanggal penerapan.

### 2.5 Penyelarasan dengan usulan PRD v1.0

Dokumen [`_dokumen/PRD_Pesantren_Online.md`](../_dokumen/PRD_Pesantren_Online.md) bertanggal 29 November 2026 dan berstatus **usulan untuk persetujuan pemilik produk**. Dokumen itu menjadi arahan terbaru untuk perjalanan rilis: fondasi dua lembaga, layanan jadwal–presensi, dukungan, operasi dan pemulihan, lalu pilot terbatas. Pemetaan berikut menyelaraskan kebutuhan tanpa menghapus ID PRD ini atau mengubah usulan menjadi kebijakan yang telah disetujui.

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

## 2.6 Project MVP — situs resmi dan pusat kendali platform

Bagian ini menetapkan irisan pembangunan pertama. MVP memprioritaskan pengalaman resmi pesantren.online dan dashboard internal sebagai pusat kendali SaaS. Kode lama, panel lama, dan rute lama menjadi bahan evaluasi. Tim boleh merapikan atau mengganti bagian tersebut bila hasilnya lebih jelas, lebih aman, dan lebih mudah diuji. Kompatibilitas hanya dipertahankan untuk data atau tautan yang memang sudah dipakai.

### Sasaran MVP

1. Pengunjung memahami Pesantren.online dari situs pusat dan dapat menemukan jalur konsultasi atau masuk.
2. Tim platform dapat masuk ke dashboard pusat dan mengelola tenant, modul, pengumuman, dukungan, serta blog pusat dari satu tempat.
3. Blog pusat memiliki draf, pratinjau, publikasi, unpublikasi, metadata dasar, media sampul, dan audit pelaku.
4. Tenant dapat menyiapkan situs publik berbasis tema dengan identitas, halaman, artikel, galeri, dan pratinjau.
5. Situs tenant dapat menampilkan status dan tautan PPDB/SPMB yang berasal dari modul tenant, tanpa menyalin data calon santri ke CMS.
6. Modul lain dapat didaftarkan, diaktifkan, dan ditampilkan melalui kontrak modul yang sama.

### Batas MVP

MVP mencakup situs pusat, login dan dashboard tim platform, registry tenant, katalog/aktivasi modul, CMS blog pusat, CMS situs tenant berbasis tema, domain publik terverifikasi, serta konektor read-only atau tautan aman ke PPDB/SPMB. MVP belum mencakup seluruh modul operasional, page builder bebas, tema tanpa kontrak, pembayaran, donasi, analitik perilaku santri, atau integrasi eksternal tanpa pemilik proses dan keputusan keamanan.

### Permukaan produk

| Permukaan | Pengguna | Isi MVP |
|---|---|---|
| Situs pusat | Pengunjung | Beranda, cara kerja, modul, keamanan, kontak, blog, dan status publik yang disetujui |
| Dashboard platform | Tim Pesantren.online | Ringkasan, tenant, domain, modul, blog pusat, komunikasi, dukungan, audit, dan pengaturan |
| Ruang kerja tenant | Admin/pengelola pesantren | Checklist setup, identitas, tema, editor situs, pratinjau, publikasi, modul aktif, dan PPDB/SPMB |
| Situs publik tenant | Pengunjung pesantren | Halaman terbit, artikel, galeri, navigasi tema, dan CTA pendaftaran |
| PPDB/SPMB | Calon murid dan panitia | Formulir publik, akun peserta, dokumen, status, dan proses panitia sesuai modul |

### Arsitektur MVP

Laravel menjadi sumber kebenaran akun, tenant, domain, izin, aktivasi modul, CMS, dan PPDB/SPMB. `/platform` memakai shell Theme 1 custom berbasis Inertia/Vue dan controller Laravel sebagai surface operasional pusat. Filament dipertahankan hanya untuk auth/profile/password reset pusat yang belum dimigrasikan dan panel tenant yang masih terisolasi; resource/page/widget operasional pusat lama bukan kontrak UI. Situs pusat dan situs tenant dirender oleh aplikasi yang sama dengan konteks host dan tenant yang eksplisit. Konten publik hanya berasal dari versi terbit. Modul lain berkomunikasi melalui kontrak aktivasi, rute, layanan, event, atau API internal yang memiliki tenant context.

Setiap resource tenant wajib memakai tenant context di query, policy, binding, file, cache, job, notifikasi, dan ekspor. tenant_id pada data konten menjadi batas server. UI boleh menyembunyikan menu, tetapi server tetap memeriksa izin pada setiap permintaan. Domain publik, domain login, dan domain integrasi dicatat sebagai tujuan terpisah dengan status verifikasi sendiri.

### Roadmap MVP

| Fase | Hasil | ID utama | Gerbang selesai |
|---|---|---|---|
| 0. Keputusan dan fondasi | scope pilot, peran, domain, model konten, kontrak tema/modul, definisi publikasi | TEN-03, TEN-07, MOD-01, CMS-01 | keputusan owner tercatat, tenant pilot dan pemilik proses disepakati |
| 1. Situs pusat dan akses tim | navigasi publik, tombol masuk, panel pusat, akun staf, izin, MFA, audit | WEB-01, WEB-02, WEB-04 | staf yang tepat dapat masuk, akun tenant tidak dapat masuk panel pusat |
| 2. Dashboard pusat dan CMS blog | ringkasan kendali, registry tenant, katalog modul, artikel pusat draf-preview-terbit | WEB-03, TEN-01, TEN-05, MOD-02, CMS-02 | satu artikel terbit di /blog dan hanya versi terbit terlihat publik |
| 3. Situs tenant berbasis tema | identitas, tema bawaan, satu tema alternatif, editor blok terarah, pratinjau, riwayat/pemulihan | CMS-01–CMS-04, CMS-03 | tenant A tidak melihat data tenant B dan perubahan tema tidak mengubah konten |
| 4. Konektor PPDB/SPMB | kontrak status pendaftaran, CTA, rute publik, portal peserta, aktivasi modul | MOD-05, CMS-06 | kiriman uji tercatat pada tenant/gelombang yang benar |
| 5. Pilot dan hardening | uji tugas, akses negatif, backup/restore, aksesibilitas, performa, staging, runbook | SUP-03, WFL-06, PIL-01, PIL-02 | owner menerima demo dan bukti uji untuk pilot |

Fase dapat berjalan tumpang tindih setelah kontrak fondasi disepakati. Setiap fase menghasilkan demo kecil yang dapat ditinjau, bukan klaim kesiapan produksi.

### To-do list MVP

- [ ] Menetapkan tenant pilot, pemilik proses, penulis blog, dan penerbit blog.
- [ ] Menetapkan peran platform_admin, platform_editor, platform_publisher, tenant_admin, dan tenant_editor.
- [ ] Menetapkan peta domain publik, domain login, domain integrasi, dan status verifikasinya.
- [ ] Menetapkan model konten blog pusat dan konten tenant, termasuk slug, status, versi, media, SEO, dan audit.
- [ ] Menetapkan kontrak tema dan daftar tema MVP.
- [ ] Menetapkan kontrak modul dan status tersedia, perlu persiapan, aktif, ditangguhkan, dan belum didukung.
- [ ] Menyusun ulang rute dashboard dan rute publik agar tidak tumpang tindih.
- [ ] Membangun login panel pusat, pemulihan akun, MFA sesuai kebijakan, dan pemeriksaan akses.
- [ ] Membangun dashboard ringkasan platform dan registry tenant.
- [ ] Membangun CMS Blog pusat dan halaman publik blog.
- [ ] Membangun editor identitas dan tema tenant.
- [ ] Membangun editor halaman/blok terarah, pratinjau bertoken, publikasi, unpublikasi, dan pemulihan.
- [ ] Memastikan query, media, cache, job, ekspor, dan notifikasi CMS tenant scoped.
- [ ] Membuat konektor status PPDB/SPMB dan CTA pendaftaran per tenant.
- [ ] Menulis tes isolasi tenant, izin panel, draf/publikasi, tema, domain, dan PPDB.
- [ ] Menjalankan uji browser untuk keyboard, ponsel, error, empty state, dan metadata publik.
- [ ] Menyiapkan staging, seed tenant sintetis, backup/restore, dan runbook pilot.
- [ ] Melakukan demo dengan tenant pilot dan mencatat keputusan lanjut, revisi, atau berhenti.

### Metrik MVP

Metrik awal adalah waktu menyelesaikan login sampai artikel terbit, waktu setup situs tenant sampai pratinjau, keberhasilan edit-preview-publish, jumlah percobaan akses lintas tenant yang ditolak, keberhasilan CTA sampai formulir PPDB, serta error publikasi. Metrik tidak boleh disimpulkan dari isi atau aktivitas data santri. Target ditetapkan setelah uji tugas pertama.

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

Tujuan: membuat produk mudah dipahami dan membuka jalur awal yang jelas. Halaman minimum: Beranda, Cara Kerja, Fitur/Modul, Untuk Siapa, Keamanan dan privasi, Bantuan/FAQ, Hubungi/ajukan demo, serta status layanan jika produk memilih mempublikasikannya.

Ajakan utama harus tunggal dan konsisten, misalnya “Konsultasikan kebutuhan pesantren” atau “Mulai setup”. Situs tidak boleh mengklaim fitur, harga, kepatuhan, uptime, atau kisah pelanggan yang belum terverifikasi.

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

### 7.2 Tenant dan onboarding superadmin

| ID | Prioritas | Persyaratan | Kriteria penerimaan |
|---|---|---|---|
| TEN-01 | P0 | Superadmin dapat membuat dan memperbarui identitas tenant: nama resmi/publik, pengenal, status, penanggung jawab, dan kontak utama. | Field wajib/opsional jelas; validasi mencegah identifier bentrok; perubahan menampilkan konfirmasi dan tercatat dalam audit. |
| TEN-02 | P0 | Superadmin dapat mengelola alamat tenant dengan tujuan alamat yang jelas (korespondensi/lokasi utama bila perlu). | Alamat dapat disimpan/diubah; format dan label tidak ambigu; tenant lain tidak dapat membaca atau mengubahnya. |
| TEN-03 | P0 | Domain situs publik dan domain sistem/login dibedakan dan status verifikasinya terlihat. | Setiap domain menampilkan nilai, tujuan, status verifikasi, instruksi dan pemilik tindak lanjut. Kepemilikan dibuktikan dengan tantangan TXT DNS yang dapat diputar dan diaudit; domain yang belum lolos tidak menerima login, situs publik, setup tenant, atau undangan admin. Perubahan domain dicatat. DNS dan sertifikat tetap memiliki status terpisah. |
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
| MOD-01 | P0 | Katalog menjelaskan fungsi modul dengan istilah pesantren, siapa pengguna utamanya, data/prasyarat, dan kesiapan. | Pengguna dapat membedakan modul yang tersedia, perlu persiapan, aktif, dan belum didukung; label tidak hanya berupa nama teknis. |
| MOD-02 | P0 | Admin tenant dapat meminta atau mengaktifkan modul yang diizinkan kebijakan platform. | Dampak dan prasyarat ditampilkan sebelum tindakan; sistem mencegah aktivasi jika persyaratan wajib belum ada serta menerangkan alasannya. |
| MOD-03 | P1 | Ada rekomendasi urutan aktivasi berdasar kesiapan, bukan kewajiban mengaktifkan semua modul ketika setup awal. | Pesantren dapat menyelesaikan setup dasar dan situs publik walau modul operasional lain belum diaktifkan. |
| MOD-04 | P1 | Superadmin mengelola status katalog, dependensi, versi/ketersediaan, dan tenant yang terdampak. | Perubahan status modul menghasilkan daftar tenant terdampak dan memerlukan konfirmasi/audit sebelum diterapkan. |
| MOD-05 | P2 | Integrasi modul dengan situs eksternal melalui subdomain, embed, atau API disediakan per kebutuhan dan tahap. | Token, domain yang diizinkan, batas laju, hak akses tenant, dan dokumentasi telah ditetapkan serta diperiksa sebelum integrasi dibuka. |
| MOD-06 | P1 | Katalog mencatat kelengkapan spesifikasi, dukungan per profil, prasyarat data/peran, dan keputusan build/buy/integrate untuk setiap modul. | Modul “sebagian/perlu validasi” tidak ditampilkan sebagai siap produksi; alasan memilih membangun fungsi khusus dibanding alat yang ada dapat ditelusuri. |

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
| 0. Keputusan dan validasi | Pilih satu lembaga uji dan satu titik serah terima; wawancarai pemilik proses serta pengganti; petakan baseline, data, kewenangan, pengecualian, biaya dan kondisi berhenti. | Pemilik proses menyetujui peta alur dan pengukuran; risiko hukum/operasi serta bukti yang belum ada tercatat. |
| 1. Fondasi platform | Situs pusat, ruang superadmin, identitas tenant/unit, peran-periode, audit, dukungan, konfigurasi tenant dan pemisahan status kontribusi. | Setup dasar dapat dijalankan dengan batas akses yang dapat diuji dan status/aksi berikutnya dipahami tenant. |
| 2. Situs dan onboarding tenant | Profil publik, editor dasar, draf-preview-terbit, domain, bantuan kontekstual, serta jalur alternatif untuk pengguna yang tidak memakai aplikasi. | Tenant uji menyelesaikan tugas standar; domain dan konten publik dapat diverifikasi tanpa memperlihatkan data privat. |
| 3. Pilot satu modul/alur | Bangun atau hubungkan satu alur yang dipilih dari masalah terukur; uji peran, pengecualian, jaringan lemah, ekspor dan pemulihan. | Dua siklus yang sebanding atau alasan sampel tidak memadai telah dievaluasi; pemilik proses memilih lanjut, revisi, atau berhenti. |
| 4. Perluasan modul | Prioritaskan katalog menurut kebutuhan lokal, mandat, kesiapan data, biaya siklus hidup, dan kemampuan petugas pengganti. | Tiap modul memiliki pemilik, kriteria penerimaan, dukungan, ekspor, dan bukti uji yang disepakati. |
| 5. Kontribusi sosial dan integrasi berisiko | Perluas kontribusi sukarela platform atau fitur penggalangan milik tenant setelah penerima, izin, tata kelola, rekonsiliasi, privasi, dan komplain ditinjau. | Alur platform dan tenant terpisah, penerima dan tanggung jawab tertulis, pencatatan manual terbukti; transaksi elektronik hanya setelah tinjauan tersendiri. |

Pemetaan ke tahapan usulan PRD v1.0: A — Fondasi mencakup tahap 0–1 dan TEN-01–TEN-04; B — Layanan pertama mencakup OPS-01, CMS, komunikasi dan dukungan dasar; C — Donasi dan operasi mencakup DON, OPS-02 serta WFL-04/WFL-06; D — Pilot terbatas hanya dimulai setelah gerbang A–C yang disetujui lulus; E — Perluasan mengikuti tahap 4. Urutan C sebelum D hanya berlaku setelah kebijakan penerima, akad, nominal/rumus, rekening dan pemeriksaan disetujui. Jika keputusan tersebut belum ada, PRD v1.0 belum memenuhi gerbang pilot D; yang dapat dilakukan hanya uji internal dengan data sintetis.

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

Irisan implementasi awal dan kelanjutan pada branch redesign memperbaiki beranda platform, ringkasan superadmin, mode sederhana tenant, informasi kontak internal tenant, penemuan menu website, serta katalog modul. Tiket dukungan SUP-01/SUP-02 sekarang memiliki formulir tenant, antrean operator, balasan dan catatan internal terpisah, status/prioritas/penugasan, audit, serta lampiran privat terbatas; catatan internal tidak dikirim ke halaman tenant. Pengumuman dalam aplikasi COM-01/COM-02 memiliki pratinjau dan konfirmasi audiens, inbox/arsip per admin tenant, periode berlaku, serta urgensi yang tidak dapat diarsipkan. COM-03/COM-04 untuk status kanal email/WhatsApp belum tersedia. Pemeriksaan kesiapan teknis menggunakan `TenantHealthCheck` yang sudah ada dan dijalankan atas permintaan operator; ini bukan monitoring kontinu atau metrik keaktifan pengguna.

Kontribusi platform ditetapkan sebagai sukarela, manual melalui rekening bank yang dikonfigurasi, dan tidak memengaruhi status layanan. Branch lokal v2 memiliki alur permintaan, pengaturan rekening/logo, dan konfirmasi manual; ini bukan integrasi pembayaran otomatis atau bukti kesiapan produksi. Badan penerima, dasar penghimpunan, tata kelola dana, serta kebijakan komplain/pengembalian masih perlu keputusan dan tinjauan. Catatan kontribusi platform tidak boleh bercampur dengan zakat/infak/donasi milik tenant.

Builder website lama tetap tidak menjadi bukti kapabilitas v2. Fondasi CMS v2 kini memiliki editor profil publik, unggah logo privat tenant, alamat/kontak/tautan publik, draf, preview yang terikat sesi dan versi, publikasi berkonfirmasi, audit, riwayat, serta pemulihan ke revisi sebelumnya. Halaman profil publik `/s/{slug}` hanya memuat snapshot yang diterbitkan dan hanya tersedia bila organisasi siap, layanan aktif, serta modul identitas tersedia dan diaktifkan. Tes fitur lokal PostgreSQL mencakup draf privat, token preview basi/di luar sesi, publikasi/pemulihan, logo, dan isolasi dua tenant.

Kapabilitas ini **belum memenuhi CMS-02/03 secara penuh**: editor halaman teks sederhana dengan draf, pratinjau, penerbitan, riwayat, pemulihan, dan tautan navigasi tersedia lokal, tetapi CMS belum menyediakan builder blok/templat atau artikel/galeri. Pemisahan domain publik dan login, verifikasi DNS TXT per tujuan, serta pembatasan rute host publik kini tersedia pada kode lokal; bukti otomatis G57 masih stale/unbound, sementara DNS publik, sertifikat TLS, dan penerimaan staging belum diverifikasi. Snapshot profil, halaman, dan navigasi publik kini di-cache per organisasi dengan TTL maksimal 60 detik serta invalidasi saat publikasi/pemulihan; uji lokal membuktikan isolasi kunci dan kesegaran setelah perubahan, bukan peningkatan LCP/p95 yang terukur. Pemeriksaan aksesibilitas formal, benchmark performa, backup/pemulihan file media, dan pengujian staging juga belum dilakukan. Data profil publik harus dipilih secara eksplisit; tidak ada alamat email admin atau data tenant privat yang disalin otomatis. Jangan menyamakan kode lokal dengan kesiapan produksi atau memakai perilaku aplikasi lama sebagai bukti penerimaan v2.

Tiket dukungan dasar kini memiliki percakapan internal/publik, penugasan, status/prioritas, audit dan lampiran privat terbatas. Aplikasi lokal mengirim lampiran ke ClamAV privat melalui `zINSTREAM`; hanya hasil bersih yang boleh disimpan, dan unggahan ditolak jika scanner tidak tersedia atau mendeteksi berkas. Implementasi fail-closed lulus tes terarah lokal, tetapi daemon, signature, dan pemisahan jaringan belum diuji di staging. Kebijakan retensi, SLA, dan eskalasi otomatis juga belum disetujui atau tersedia. Pengumuman lintas kanal email/WhatsApp beserta status kirim COM-03/COM-04 belum tersedia. Riwayat dan pemulihan CMS berlaku untuk profil publik dan halaman teks sederhana; builder blok dan konten CMS lain belum tersedia.

Migrasi tiket dukungan dan pengumuman ditambahkan ke repo serta dieksekusi pada database PostgreSQL uji oleh suite lokal; belum dijalankan pada staging atau produksi. Perubahan ini belum dideploy ke Hostinger dan perlu diuji terhadap basis data serta tenant uji di staging sebelum rilis. Keberadaan kode di branch bukan bukti fitur telah berjalan di lingkungan produksi.

Irisan superadmin yang diselaraskan dengan PRD menampilkan draf, penyiapan yang menunggu atau berlangsung, penyiapan gagal, layanan ditangguhkan, dan domain kanonis yang belum diverifikasi dari registri pusat. Setiap status mengarah ke daftar organisasi dengan filter yang sesuai; ringkasan organisasi/domain hanya tersedia bagi operator dengan izin `organizations.view` dan tidak membaca koneksi/data tenant. Untuk domain kanonis kini tersedia tantangan TXT DNS tujuh hari yang token mentahnya hanya ditampilkan sementara kepada operator, sementara hash disimpan di registry pusat. Tantangan dapat diputar; keberhasilan dan penerbitannya dicatat tanpa token mentah. Setup tenant, undangan admin, login, dan situs publik menolak domain yang belum terverifikasi. Pemeriksaan TXT lokal memakai resolver palsu, bukan bukti domain nyata telah terkonfigurasi. Model domain v2 masih belum membedakan domain situs publik dari domain login, memantau DNS/sertifikat setelah verifikasi, atau memeriksa ketersediaan website; karena itu TEN-03 baru terpenuhi sebagian. Operator berizin tiket juga melihat jumlah tiket belum selesai dengan tautan antrean; jumlah itu bukan SLA atau deteksi insiden teknis otomatis. Ini mendukung hasil O2 dan TEN-03/TEN-05 secara terbatas; status teknis tetap hasil pemeriksaan operator, bukan pemantauan kontinu. Antrean tiket tenant (SUP-01/SUP-02) serta kotak masuk pengumuman (COM-01/COM-02) tersedia pada branch lokal. Status pengiriman lintas kanal COM-03/COM-04 dan monitoring berkelanjutan tetap belum ada.

Pemeriksaan lokal 29 November 2026: suite Laravel v2 pada PostgreSQL dan SQLite masing-masing menghasilkan 59 tes lulus/507 assertion, dengan satu tes integrasi khusus driver lain dilewati sesuai konfigurasi. Tes domain terarah lulus 3 tes/21 assertion. Pint, build Vite produksi, pemeriksaan dokumentasi, dan pemeriksaan diff lulus. Verifikasi TXT memakai resolver palsu; DNS publik dan staging tidak diubah. Ini hanya membuktikan pemeriksaan lokal. Pendaftaran mandiri dan pemeriksaan mandat, jadwal–presensi, ekspor tenant, serta simulasi cadangan/pemulihan masih belum terbukti tersedia. COM-03/COM-04 untuk pengiriman lintas kanal juga belum ada. CMS profil belum melalui audit WCAG, benchmark performa, uji staging, atau uji restore file media. Lampiran dukungan belum dipindai antivirus dan tidak boleh dipakai untuk data sensitif. Karena kebutuhan P0 sumber PRD v1.0 tersebut belum lulus demonstrasi dan keputusan pemilik produk belum lengkap, sasaran pilot dan rilis publik pada PRD itu **belum terpenuhi**. Belum ada deployment atau uji staging yang diverifikasi.

Irisan akses pelanggan publik menambahkan pemilih domain v2 yang hanya mengarahkan ke domain kanonis terverifikasi milik lembaga berstatus siap dan aktif, dengan pembatasan percobaan serta pesan gagal umum. Landing utama membedakan demo, konsultasi, masuk pelanggan, dan masuk operator. Formulir konsultasi meminta nama lembaga dan topik, lalu menyiapkan draf pesan kontekstual ke WhatsApp; input tidak dikirim atau disimpan di server. Pengunjung diberi tahu bahwa pesan baru terkirim setelah menekan Kirim di WhatsApp. Situs tidak dapat membuktikan pesan eksternal terkirim atau memastikan tindak lanjut diterima, sehingga WEB-02 baru terpenuhi sebagian. Pendaftaran tetap berupa konsultasi; belum ada permohonan yang tercatat, pilihan layanan tersimpan, atau versi persetujuan, sehingga F01/F02 belum lulus.

### Pembaruan implementasi lokal — 30 November 2026

Katalog modul tenant sekarang menampilkan fungsi, pengguna utama, prasyarat, dan kesiapan dari metadata katalog. Untuk modul yang tersedia dan tenant yang sudah siap, admin dapat mengirim permintaan aktivasi melalui tiket dukungan yang sudah diisi konteks; modul yang belum didukung atau belum dibuka platform menyediakan jalur pertanyaan kesiapan. Tiket hanya meminta tinjauan operator, bukan persetujuan atau aktivasi otomatis. Pemeriksaan server tetap menolak aktivasi yang tidak memenuhi status platform, implementasi, atau kesiapan tenant. Ini memberi bukti lokal untuk sebagian MOD-01/MOD-02, tetapi belum membuktikan kelengkapan spesifikasi tiap modul, aturan dependensi yang disetujui, dampak aktivasi yang dipahami pengguna, atau penerimaan di staging; P0 tersebut tidak dinyatakan selesai.

Pembaruan lokal 30 November 2026: 67 dari 71 gate Unlazy terpenuhi. G62–G64 lulus, termasuk guard runtime produksi, queue/cache, serta suite SQLite penuh pascahardening. G66 lulus audit Composer 2.11.3 atas composer.lock; G67–G71 lulus untuk pemeriksaan workflow CI, Pint, build aset, dokumen, dan audit npm produksi. Suite PostgreSQL G65 belum terverifikasi karena proses PHP/Artisan menerima identitas Windows atau sandbox saat autentikasi walau konfigurasi aplikasi menunjukkan akun postgres; tes fitur belum berjalan. Tes CMS-03 terarah yang tercatat berjumlah 9 tes/198 assertion untuk cache, metadata canonical dan Open Graph/Twitter, escape konten, navigasi publik, reflow mobile, dan tanpa skrip eksternal. Tiga tes tambahan memastikan header host/skema hanya dipercaya dari proxy yang dikonfigurasi dan rentang proxy wildcard ditolak. Baseline aksesibilitas statis landing G55 lulus: fokus terlihat, kontras angka langkah 5,14:1, dan target interaktif utama sekurangnya 24 CSS px. G34–G36 masih terbuka: cakupan P0 belum disetujui, keputusan pilot/tata kelola/retensi/RPO/RTO dan kapasitas dukungan masih TBD, serta penerimaan staging belum dibuktikan. Bukti ini berlaku lokal saja; G55 bukan audit WCAG browser/pembaca layar, CMS belum diuji keyboard/zoom di browser, dan tes cache bukan benchmark LCP/p95. Tidak ada perubahan staging atau produksi. Image container v2 memiliki Dockerfile dan pemeriksaan build CI tanpa push, tetapi build/runtime image belum diverifikasi karena Docker tidak tersedia lokal dan staging belum disetujui.

### Pembaruan implementasi lokal — 7 Desember 2026

Form konsultasi pusat kini menyimpan permohonan pada `platform_institution_leads` dengan `idempotency_key` unik dan nomor referensi. Setelah konfirmasi, pengunjung mendapat kanal tindak lanjut WhatsApp dan email yang membawa nomor referensi tersebut. Dispatcher central/tenant untuk `POST /daftar` dan halaman register sudah diverifikasi runtime melalui 4 test/18 assertion; pengiriman eksternal, browser, dan staging tetap belum diverifikasi.

Homepage pusat kini menampilkan empat contoh ruang kerja dengan nama dan fungsi singkat, lalu mengarahkan pengunjung ke katalog modul lengkap. Ini menutup gap copy langsung pada WEB-01; daftar modul dan routing runtime tetap perlu diverifikasi di browser.

Permukaan publik pusat dengan target `main#main` kini memakai `skip-link` global dan `tabindex="-1"`, termasuk halaman eksplorasi, tentang, kontak, blog, serta layout legal. Ini menutup gap jalur fokus statis WEB-04; audit browser, pembaca layar, dan target pointer belum dilakukan.

Tautan navigasi header dan footer pusat yang bukan ikon kini memiliki tinggi minimum 24px, selaras dengan target pointer WEB-04; verifikasi ukuran nyata di browser masih belum dilakukan.

Audit tenant menemukan tautan menu desktop dan footer pada tema bawaan, serta tautan kontak/footer Alba Kids, masih mengikuti tinggi teks. Tautan tersebut kini memakai `inline-flex min-h-6 items-center`, sehingga target minimum 24 CSS px tercermin pada kontrak komponen. Ukuran box model dan perilaku reflow tetap perlu diverifikasi di browser.

## 14. Pertanyaan keputusan terbuka

1. Siapa lembaga uji pertama dan pemilik proses yang bersedia? Apakah konteksnya pesantren bermukim, sekolah/madrasah, yayasan, atau majelis?
2. Siapa berwenang membuat tenant, menunjuk admin pertama, dan memvalidasi unit serta mandat data?
3. Apakah akan ada biaya layanan kontraktual terpisah dari kontribusi sukarela platform? Jika ya, bagaimana kontrak dan status layanan dikelola tanpa menyebutnya donasi?
4. Siapa badan hukum penerima dukungan sukarela platform; dokumen, pembatasan penggunaan, komplain, pengembalian, dan pelaporan apa yang perlu dipublikasikan?
5. Apakah perencanaan permintaan berkala perlu batas frekuensi, persetujuan penerima, dan pilihan berhenti/mengabaikan permintaan?
6. Alur mana yang menjadi pilot pertama? Rekomendasi riset untuk pesantren bermukim adalah izin keluar sampai kembali terkonfirmasi, tetapi keputusan final menunggu mitra pilot; sekolah, yayasan, atau majelis memiliki alternatif masing-masing.
7. Sinyal operasional mana yang akan masuk monitoring, siapa menindaklanjuti, dan bagaimana membedakan kesehatan teknis dari aktivitas/keadaan santri?
8. Kanal komunikasi tenant apa yang benar-benar tersedia; bagaimana persetujuan, biaya, bukti pengiriman, dan jalur cadangan dicatat?
9. Bagaimana domain publik, login, dan integrasi eksternal dipetakan; siapa mengonfirmasi kepemilikan dan pencabutan akses?
10. Apa batas akses dukungan tanpa izin tenant dan prosedur darurat yang dapat diaudit?
11. Berapa jam layanan, penanggung jawab, prioritas, dan eskalasi yang realistis sebelum SLA dipublikasikan?
12. Format ekspor, masa retensi/cadangan, dan masa transisi apa yang disepakati ketika tenant berhenti?

### Keputusan yang memerlukan konfirmasi pemilik produk

PRD v1.0 mengusulkan donasi wajib sebagai syarat layanan, kebijakan keterlambatan yang dapat memengaruhi akses, serta konfigurasi nominal/rumus dan masa tenggang. Ini bertentangan dengan keputusan pemilik produk sebelumnya: kontribusi bersifat sukarela dan layanan tetap berjalan. Keputusan lama tetap menjadi baseline; sebelum mengubah DON-01, DON-02 atau DON-06, pemilik produk harus secara eksplisit menyetujui model baru, penerima yang sah, ketentuan, pemeriksaan rekening, mekanisme keberatan/pengembalian, dan dampak bagi lembaga.

PRD v1.0 juga memilih jadwal–presensi sebagai alur layanan pertama, sementara riset sebelumnya merekomendasikan izin keluar sampai kembali terkonfirmasi untuk konteks pesantren bermukim. Pilihan pilot membutuhkan persetujuan lembaga mitra dan pemilik proses. Sampai itu ada, keduanya adalah kandidat, bukan komitmen implementasi.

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

- Struktur domain dan route publik: [`routes/web.php`](../routes/web.php#L51-L64)
- Surface panel pusat Theme 1: [`PlatformDashboardController.php`](../../app/Http/Controllers/Platform/PlatformDashboardController.php), [`PlatformAppLayout.vue`](../../resources/js/Layouts/PlatformAppLayout.vue), [`resources/js/Pages/Platform`](../../resources/js/Pages/Platform), serta [`AdminPanelProvider.php`](../../app/Providers/Filament/AdminPanelProvider.php) untuk bridge auth/tenant
- Model dan resource tenant: [`Tenant.php`](../app/Models/Tenant.php), [`TenantResource.php`](../app/Filament/Resources/Tenants/TenantResource.php)
- Pengaturan modul platform: [`PusatModul.php`](../app/Filament/Pages/PusatModul.php), [`AktivasiModulTenant.php`](../app/Filament/Pages/AktivasiModulTenant.php), [`ModuleService.php`](../app/Services/ModuleService.php), [`tenant_modules.php`](../config/tenant_modules.php)
- Website tenant: [`WebsiteBuilder.php`](../Modules/CMS/app/Filament/Pages/WebsiteBuilder.php), [`TenantLandingPageController.php`](../Modules/CMS/app/Http/Controllers/TenantLandingPageController.php), [`TenantWebsiteService.php`](../Modules/CMS/app/Services/TenantWebsiteService.php)
- Dokumen konteks onboarding dan integrasi: [`PANDUAN-ONBOARDING-TENANT.md`](../onboarding/PANDUAN-ONBOARDING-TENANT.md), [`PLAN-INTEGRASI-WEBSITE.md`](../integrations/PLAN-INTEGRASI-WEBSITE.md)
- Peta Graphify terkurasi: [GRAPH_REPORT.md](../.unlazy/prd-pesantren-online-20261127/corpus/graphify-out/GRAPH_REPORT.md) dan [graph.html](../.unlazy/prd-pesantren-online-20261127/corpus/graphify-out/graph.html)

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
