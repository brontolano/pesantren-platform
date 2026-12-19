# Rencana implementasi CMS Pesantren.online

Status usulan implementasi · 7 Desember 2026

## Hasil yang dituju

Tim Pesantren.online membuka tombol **Masuk** di situs pusat, masuk ke dashboard Filament, lalu mengelola artikel melalui modul **CMS Blog**. Blog memiliki daftar dan detail artikel publik, sementara halaman pemasaran menggunakan Blade yang sudah ada. Pengurus pesantren bekerja di panel tenant untuk mengelola profil, konten, dan tema situsnya. Saat penerimaan dibuka, tombol **Daftar** membawa calon murid ke alur PPDB/SPMB milik pesantren itu.

## Dasar PRD dan kondisi kode

| Lingkup | Acuan | Temuan pada checkout saat ini |
| --- | --- | --- |
| Situs dan panel pusat | WEB-01, WEB-04, PRD §6A–B. Blog dan login tim pusat mengikuti brief ini. | Panel dan autentikasi sudah terdaftar di [AdminPanelProvider](../../app/Providers/Filament/AdminPanelProvider.php). [User](../../app/Models/User.php) membatasi panel pusat ke superadmin tanpa tenant. [Rute web](../../routes/web.php) memisahkan dashboard privat `/platform` dari halaman informasi publik `/platform-info`, serta mengarahkan `/login` pusat ke `/platform/login`. |
| Publikasi situs tenant | TEN-03, CMS-01–03 | [WebsiteBuilder](../../Modules/CMS/app/Filament/Pages/WebsiteBuilder.php) memiliki blok, draf, pratinjau, penerbitan, pembatalan draf, serta riwayat versi terbit yang dapat dimuat kembali sebagai draf. Ada artikel, profil, dan galeri di modul CMS. `PublicTenantDomain` kini menjaga landing, artikel, sitemap, `/ppdb`, pendaftaran inline, donasi publik, widget embed, dokumen PPDB bertanda tangan, dan API CMS publik; DNS/TLS, runtime, serta perlindungan media tetap perlu dibuktikan terpisah. |
| Tema tenant | CMS-04 (P1) | [TenantLandingPageController](../../Modules/CMS/app/Http/Controllers/TenantLandingPageController.php) memilih komponen Inertia melalui [TenantCustomizationRegistry](../../app/Support/TenantCustomizationRegistry.php). [PublicWebsiteThemeRegistry](../../app/Support/PublicWebsiteThemeRegistry.php) kini mendaftarkan tema bawaan dan tema Alba Kids secara tenant-scoped; pilihan tema ikut draf, pratinjau, publikasi, riwayat, dan pemulihan. Tenant umum tetap memakai tema bawaan sampai alternatif berikutnya disetujui. |
| Aktivasi dan pendaftaran | MOD-01–02, CMS-03. MOD-05 dan CMS-06 menjadi acuan integrasi eksternal kelak. | [TenantWebsiteService](../../Modules/CMS/app/Services/TenantWebsiteService.php) sudah memiliki blok `ppdb_cta` dan pengaturan formulir inline. `/ppdb` didaftarkan melalui rute aplikasi dan jalur lokal modul; portal peserta ada di `/spmb/*`. [ModuleService](../../app/Services/ModuleService.php) menilai status dan kesiapan per tenant. [PusatModul](../../app/Filament/Pages/PusatModul.php) kini memvalidasi seluruh rantai dependency sebelum menulis aktivasi tenant. |

Acuan produk adalah [PRD Redesign](PRD-REDESIGN-PESANTREN-ONLINE.md), dengan batas arsitektur dari [Blueprint](../architecture/BLUEPRINT-ARSITEKTUR.md). Catatan v2 di PRD menjelaskan bukti historis. Rencana ini memakai aplikasi Laravel root. Kode pengembangan lama memberi gambaran tentang data, komponen, dan risiko migrasi. Pilih ulang struktur menu, UI login, rute, dan implementasi yang paling cocok untuk produk ini. Untuk setiap bagian lama, tentukan apakah perlu dipakai ulang, dirapikan, atau diganti berdasarkan nilai pakai dan bukti penggunaan. Versi dari `composer.lock` adalah Laravel 13.12.0, Filament 5.6.6, Stancl Tenancy 3.10.0, dan Spatie Permission 8.0.0.

## 1. Login tim pusat sampai artikel pertama terbit

1. **Pisahkan rute publik dan panel.** Usulkan `/platform` sebagai dashboard privat, `/platform/login` untuk autentikasi, dan `/jelajahi-platform` sebagai halaman pemasaran. Susun ulang rute yang tumpang tindih untuk menghasilkan alur ini. Periksa tautan, canonical, dan kebutuhan transisi untuk alamat yang sudah diakses publik. Batasi panel ke host pusat menurut pola aplikasi. Tombol **Masuk** pada header publik memakai named route login panel. Periksa juga alias `/login` pusat dan akses dari host tenant.
2. **Beri akses sesuai peran.** Gunakan autentikasi Laravel dan Filament. Pilih apakah panel terdaftar dirapikan atau konfigurasi panelnya disusun ulang setelah audit akses. Bentuk dashboard dan navigasi mengikuti modul yang memang dibutuhkan tim pusat. Tambahkan akses khusus staf CMS pusat dengan akun yang ditunjuk oleh admin platform, serta izin terpisah untuk menulis, melihat draf, dan menerbitkan. Audit semua resource, halaman, widget, unduhan, dan aksi dashboard pusat sebelum memperluas `canAccessPanel()`: cek policy untuk URL langsung dan request Livewire, termasuk resource tenant, tagihan, dan pengguna. Tentukan aturan MFA untuk staf editorial sesuai kebijakan akses tim.
3. **Bangun resource CMS Blog pusat.** Simpan artikel pusat pada koneksi dan tabel pusat dengan kepemilikan eksplisit. Daftarkan resource hanya di panel pusat. Gunakan kembali komponen editor dan sanitasi dari modul CMS sejauh perilakunya cocok. Data minimum meliputi judul, slug, ringkasan, isi, gambar sampul, dan waktu terbit. Pemutakhiran draf artikel yang sudah terbit mempertahankan versi publik sampai editor menerbitkan perubahan. Simpan pelaku dan waktu penerbitan; sediakan penarikan publikasi.
4. **Tampilkan artikel secara publik.** Usulkan `/blog` dan `/blog/{slug}` khusus host pusat dengan tampilan Blade yang mengikuti navigasi serta gaya situs. Query publik hanya membaca versi terbit dan menampilkan metadata serta canonical. Pratinjau dan sampul draf memerlukan sesi dan izin. Tampilkan daftar kosong, halaman 404, dan umpan balik validasi yang jelas.

**Kriteria penerimaan.** Staf membuka **Masuk**, masuk ke dashboard, menyimpan draf, melakukan pratinjau, dan menerbitkan sesuai izin. Pengunjung hanya dapat membaca versi terbit. Staf CMS tertolak saat membuka URL modul pusat yang tidak diberikan kepadanya. Uji dengan guest, editor, penerbit, superadmin, dan akun tenant serta dengan host pusat dan tenant. Uji navigasi keyboard dan tampilan ponsel.

## 2. Situs tenant dengan tema yang bisa diganti

1. Gunakan `WebsiteIdentity`, `WebsiteBuilder`, `WebsiteSetting`, `WebsiteSection`, serta resource artikel/galeri sebagai bahan evaluasi. Pilih model data dan komponen yang cocok dengan alur tema, draf, dan publikasi. Susun ulang editor bila alur lama menghambat pekerjaan pengurus. Gunakan data publik yang dipilih pengurus. Periksa view model Inertia, sitemap, render HTML, dan media agar query dan responsnya terbatas pada tenant serta versi terbit.
2. Daftarkan tema dengan ID yang diizinkan aplikasi. Tema menggunakan kontrak data yang sama untuk profil, navigasi, artikel, galeri, dan blok modul. Mulai dari tema bawaan dan satu tema alternatif. Tema khusus yang disediakan tim platform mengikuti kontrak yang sama. Inventarisasi tema khusus yang dipakai dan tentukan apakah perlu diadaptasi ke kontrak baru atau dijaga selama transisi.
3. Simpan pilihan tema dalam draf konfigurasi situs. Pakai pilihan itu pada pratinjau berizin; publikasi menerapkan tema dan konfigurasi situs secara konsisten. Simpan revisi konfigurasi dan sediakan pemulihan. Perubahan tema mempertahankan konten, slug, dan media. Untuk tenant yang sudah memakai situs, petakan tampilan lama ke tema yang sesuai dan verifikasi data sebelum transisi. Sediakan tema bawaan sebagai fallback.
4. Resolusi situs dan canonical mengikuti domain publik terverifikasi di registry, dengan pemisahan dari domain sistem/login sesuai TEN-03. Audit setiap jalur untuk domain belum terverifikasi dan tenant nonaktif. Kunci cache berdasarkan tenant dan versi publik, serta host bila URL canonical ikut dicache. Invalidasi saat publikasi atau pemulihan.

**Kriteria penerimaan.** Tenant A mencoba tema baru, mempratinjau, menerbitkan, dan memulihkan tema sebelumnya dengan konten tetap utuh. Tenant B tetap menampilkan situsnya sendiri. Periksa pratinjau, aset draf, domain salah, dua tenant dengan slug sama, akses langsung ke panel, serta tenant dengan tema custom.

## 3. Sambungan modular ke PPDB/SPMB

1. Pindahkan keputusan tujuan **Daftar** ke integrasi sisi server di batas CMS–PPDB. CMS menerima status dan tujuan yang aman dipublikasikan; PPDB menentukan rute pendaftaran kanonis dan kesiapan gelombang dari konteks tenant. Tema menampilkan tombol atau pesan sesuai status. Pakai registry dan aturan aktivasi yang sudah ada. Situs tetap dapat dipublikasikan saat PPDB belum aktif.
2. Usulkan `/pendaftaran` sebagai pintu masuk calon murid di situs publik tenant, dengan portal peserta pada domain yang ditetapkan di registry. Periksa alur `/ppdb`, `/daftar`, dan `/spmb/*` untuk memilih bagian pendaftaran dan aktivasi yang bisa dipakai. Pertahankan tautan yang digunakan lewat pengalihan atau jalur transisi sesuai jenis permintaan. CMS mengambil tujuan resmi dari modul sehingga perubahan rute cukup dilakukan di integrasinya. Untuk perubahan gelombang, periksa ulang kelayakan saat formulir dibuka dan dikirim. Pendaftar, aktivasi akun peserta, dokumen, dan hasil seleksi dikelola modul PPDB.
3. Uji dengan satu tenant dan satu gelombang sebelum memperluas pola ke tenant lain. Tambahkan integrasi situs eksternal lewat subdomain, embed, atau API ketika kebutuhan dan izin integrasinya disetujui. [Rencana integrasi website](../integrations/PLAN-INTEGRASI-WEBSITE.md)

**Kriteria penerimaan.** Saat aktif dan terbuka, tombol mengarah ke formulir yang benar dan satu kiriman uji tercatat pada tenant serta gelombang yang benar. Ketika modul mati, pendaftaran ditutup, atau domain salah, CMS menampilkan status yang sesuai dan PPDB menegakkan batas tersebut pada akses langsung dan pengiriman. Uji dua tenant dengan status berbeda dan alur khusus yang terkonfirmasi dipakai.

## Urutan kerja dan verifikasi

Mulai dari alur pusat sampai satu artikel terbit di host lokal. Setelah itu, uji perubahan tema pada dua tenant uji. Terakhir, sambungkan tombol pendaftaran untuk satu tenant dan satu gelombang. Semua langkah menggunakan aplikasi yang sama.

Gunakan [LOCAL-TESTING](../operations/LOCAL-TESTING.md) untuk memilih tes terarah. Baseline yang bisa diperluas mencakup `PanelSmokeTest`, `CmsWebsiteBuilderTest`, `CmsLandingPageTest`, `DomainVerificationTest`, dan tes modul/peserta PPDB. Tambahkan cakupan untuk benturan rute, izin staf CMS, draf artikel pusat, dan isolasi tema/pendaftaran sesuai irisan. Sebelum publikasi ulang artikel atau tema, periksa perilaku ketika dua editor mengubah draf yang sama agar perubahan tidak tertimpa tanpa pemberitahuan.

Keputusan produk sebelum masing-masing tahap meliputi siapa penulis dan penerbit blog, tema alternatif pertama, tenant pilot, dan aturan gelombang yang menentukan pendaftaran terbuka. Pilihan rute awal meliputi `/blog` untuk blog publik, `/platform` untuk dashboard pusat, dan `/pendaftaran` untuk pintu masuk PPDB/SPMB di situs tenant. Perlakukan nama rute publik dan urutan menu sebagai usulan yang bisa disesuaikan dengan alur pengguna.

Rencana ini disusun dari pemeriksaan statis PRD dan kode. Registrasi rute, login, publikasi, DNS/TLS, dan pengiriman formulir belum diuji pada runtime.

### Status WEB-01 — modul pada homepage

Landing pusat kini menampilkan empat contoh ruang kerja dengan nama dan fungsi singkat sebelum CTA ke `/jelajahi-platform`. Kontrak statis menjaga agar informasi modul tetap terlihat di halaman utama; audit browser dan responsif belum dijalankan.

### Status CMS-04

`PublicWebsiteThemeRegistry` mendaftarkan tema bawaan dan tema Alba Kids secara tenant-scoped. Pilihan tema kini ikut tersimpan dalam draf, pratinjau, publikasi, riwayat, dan pemulihan `WebsiteBuilder`. `WebsiteBuilder` juga menyediakan reset terkonfirmasi ke tujuh section template awal yang hanya menulis draf; konten terbit dan riwayat tetap dipertahankan. Tema alternatif untuk tenant umum tetap menunggu keputusan produk dan implementasi kontrak data yang sesuai.

### Status MOD-01

`PusatModul` kini memberi deskripsi dan pengguna utama untuk seluruh klasifikasi katalog yang dapat tampil, termasuk AI dan File Storage, serta menampilkan langkah/data wajib pada kartu modul. Status tersedia, perlu dilengkapi, aktif, dan terkunci tetap berasal dari `ModuleService`; aturan paket dan aktivasi tidak diubah pada slice ini. Modul development yang terkunci masih disembunyikan dan menjadi keputusan UX terpisah.

### Status MOD-02

`PusatModul` memeriksa seluruh rantai prasyarat sebelum menulis `tenant_modules`. Dependency yang tidak terdaftar atau terkunci membatalkan pemasangan secara utuh dan memberi alasan pada admin; kartu dan konfirmasi kini merangkum dampak tenant, dependency yang akan ikut dipasang, serta sisa langkah setup. Runtime panel/database belum diverifikasi.

### Status konektor PPDB/SPMB

Endpoint headless `POST /api/v1/spmb/register` dan controller publik PPDB Inertia kini memanggil `PublicTenantDomain` sebelum validasi payload, render form, tracking, atau penyimpanan, lalu memastikan konteks tenancy cocok dengan domain yang ditemukan. Host central/asing, domain sistem, tenant nonaktif, serta custom domain website yang belum diverifikasi ditolak sebelum data pendaftar atau notifikasi diproses. Kontrak payload, nomor pendaftaran, dan notifikasi WhatsApp tidak berubah. Pengujian database/runtime dan verifikasi domain nyata masih belum dijalankan.

### Status WEB-03

Blog pusat membatasi daftar/detail publik pada artikel berstatus `published` dengan `published_at` yang sudah lewat. Pratinjau draf memakai sesi superadmin dan host tenant ditolak; regresi tersebut dicatat di `tests/Feature/CentralBlogPublicTest.php`. Runtime database, staging, dan audit pengguna belum dijalankan.

### Status TEN-03

`TenantResource` kini merangkum tipe/status tiap domain dan menyediakan aksi verifikasi tenant-scoped yang memakai `DomainVerificationService`. Instruksi TXT dan `.well-known` hanya ditampilkan saat pemeriksaan belum berhasil; token tidak ditulis ke log atau source. DNS nyata, runtime Filament, dan staging belum dijalankan.

### Status COM-01

Pengumuman platform memiliki modal pratinjau target/isi dan aksi `Terbitkan` serta `Tarik terbitan` yang meminta konfirmasi. Form biasa mempertahankan status draf atau status terbit yang sudah ada, sehingga perubahan publikasi melewati aksi yang dapat diaudit. Ringkasan target membedakan semua pesantren dan tenant tertentu; runtime Filament dan inbox belum dijalankan.

### Status TEN-01

Create/edit tenant memiliki konfirmasi sebelum mutasi identitas atau pemetaan domain. Audit perubahan memakai snapshot terbatas dan tidak menyimpan password admin awal atau `verification_token`; `tenant_id` dan relasi domain tetap ditentukan dari konteks tenant platform. Runtime Filament/database belum dijalankan.

### Status TEN-04

Wizard `SetupPesantren` menyimpan penanggung jawab onboarding pada Setting tenant-scoped. Pilihan berasal dari staf tenant, divalidasi ulang saat persist, dan ditampilkan di hub `SetupUnit`; akun eksternal atau user di luar scope tidak dapat dipakai. Runtime panel/database/browser masih perlu diverifikasi.

### Status TEN-03 — enforcement login

`TenantLoginDomain` dipakai oleh `StaffLoginController`, `LauncherController`, dan middleware panel tenant. Domain custom website/sistem yang belum terverifikasi tidak lagi menjadi jalur auth/panel, sementara subdomain platform tetap berjalan sebagai domain yang dikelola platform. Runtime dan DNS nyata masih perlu diverifikasi.

### Status CMS-03 — akses keyboard tenant

`LandingPage.vue` dan `AlbaKidsLandingV2.vue` memiliki skip link dan target `<main>` yang dapat difokuskan tanpa mengubah kontrak data/tema. Contract suite PHPUnit lulus 12 test/115 assertion; verifikasi database, browser, pembaca layar, reflow, dan ukuran target interaksi masih terbuka.

Tema bawaan memberi tinggi minimum 24 CSS px pada tautan navigasi desktop dan footer melalui `inline-flex min-h-6 items-center`; tautan kontak/footer Alba Kids kini memiliki perlindungan setara. Ukuran nyata pada browser tetap perlu diverifikasi.

### Status WEB-04 — halaman pendaftaran pusat

Halaman `/daftar` pusat serta halaman platform, eksplorasi, tentang, kontak, blog, dan layout legal kini memakai skip link global menuju target `<main>` dengan `tabindex="-1"`. Regresi `PublicLandingAccessibilityContractTest` memeriksa seluruh permukaan pusat; audit browser/pembaca layar tetap perlu dilakukan.

Tautan navigasi header/footer pusat non-ikon memakai tinggi minimum 24px agar target pointer tidak bergantung pada tinggi teks default. Kontrak CSS ditambahkan; ukuran box model pada browser belum diverifikasi.

### Status CMS-02 — akses preview draf

Rute preview mempertahankan URL signed/private dan sekarang juga memakai `auth`; controller mencocokkan `tenant_id`, `isTenantStaff()`, serta `manage_tenant_settings` sebelum memuat payload draf. Runtime dan browser masih perlu diverifikasi.

### Status CMS-02 — ringkasan publikasi

Modal `Terbitkan Perubahan` membandingkan draf dengan payload terbit dan merangkum jumlah section yang berubah serta perubahan tema, kontak publik, dan SEO. Riwayat versi lama tetap disebut sebelum konfirmasi; runtime Livewire/database/browser belum dijalankan.

### Status CMS-01 — tautan lokasi publik

`maps_url` dari Website Builder sekarang masuk ke payload landing sebagai `mapsUrl` setelah allowlist `http`/`https`; UI menampilkan tautan lokasi eksternal dengan relasi aman. Regresi kontrak dan lint/static lokal perlu dipertahankan; runtime CMS/browser belum dijalankan.

### Status CMS-03 — keamanan URL CTA

Service landing memfilter target CTA editor-controlled sebelum dikirim ke Vue. Fallback mempertahankan `/ppdb` atau `#kontak`, sementara target aman yang didukung adalah path/hash internal, HTTP(S), `mailto`, dan `tel`; runtime browser dan test database belum dijalankan.

### Status MOD-01 — status katalog

Katalog Pusat Modul menampilkan empat keadaan yang relevan bagi admin tenant: tersedia untuk dipasang, perlu dilengkapi, aktif, dan belum didukung. Modul `locked` tidak lagi dibuang dari tampilan, tetapi disajikan sebagai kartu read-only tanpa aksi pemasangan. Runtime panel/database/browser masih perlu diverifikasi.

### Status CMS-01 — tautan resmi

Editor kontak Website Builder memiliki empat field tautan resmi yang dapat dikosongkan. `TenantWebsiteService` melakukan allowlist HTTP(S) sebelum membentuk `officialLinks` dan `schema.sameAs`; LandingPage dan AlbaKidsLandingV2 merender hanya payload tersebut dengan `noopener noreferrer`. Tidak ada migrasi karena data tetap berada pada JSON `contact` tenant-scoped.
