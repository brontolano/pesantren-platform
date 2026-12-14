# Riset panel admin SaaS untuk pesantren.online

Status: working brief · 14 Desember 2026
Pemilik keputusan: pemilik produk
Lingkup: ruang kerja pusat `/platform` dan prinsip yang dapat diturunkan ke ruang kerja tenant

## 1. Ringkasan eksekutif

Pesantren.online tidak perlu meniru satu produk tertentu. Arah yang paling tepat adalah **panel kendali operasional untuk lembaga**, dengan disiplin enterprise dan bahasa yang hangat:

- navigasi berdasarkan pekerjaan pengguna, bukan struktur teknis internal;
- beranda dimulai dari hal yang membutuhkan perhatian, dampak, dan tindakan berikutnya;
- tabel, antrean, filter, pencarian, detail samping, dan riwayat menjadi alat kerja utama;
- status selalu memuat arti, waktu, sumber bukti, dan aksi berikutnya;
- brand Pesantren.online tetap memakai logo utama pusat, sedangkan tenant dapat menggunakan identitas lembaganya pada konteks tenant;
- AI dan maskot menjadi pendamping kontekstual, bukan ornamen yang menghalangi data atau menggantikan keputusan manusia;
- pengalaman mobile dirancang sebagai alur kerja tersendiri, bukan desktop yang diperkecil.

Kesimpulan teknis pada saat riset awal adalah mempertahankan satu codebase Laravel dan menghindari rewrite Next.js. Keputusan owner pada 14 Desember 2026 kemudian menetapkan arah implementasi aktif: **panel pusat `/platform` dibangun dengan Laravel + Inertia + Vue dari blank**, sedangkan Filament dipertahankan hanya untuk panel tenant dan bridge auth/profile/password reset pusat yang belum dimigrasikan. Next.js tetap bukan pilihan default karena akan menduplikasi auth, permission, tenant context, audit, upload, dan kontrak data Laravel.

Riset ini adalah rekomendasi desain dan arsitektur. Ia belum menggantikan keputusan owner, acceptance PRD, atau persetujuan untuk mengubah navigasi produksi.

## 2. Cara riset dan batas kesimpulan

Riset membandingkan dokumentasi resmi dan design system dari produk/platform yang banyak dipakai untuk pekerjaan bisnis:

- Mekari sebagai pembanding ekosistem SaaS Indonesia dan integrasi lintas fungsi;
- Atlassian sebagai pembanding navigasi lintas produk, pencarian, dan empty state;
- Salesforce Lightning sebagai pembanding global shell, quick action, search, dan aksesibilitas;
- Shopify Polaris sebagai pembanding resource index, tabel, filter, saved view, dan responsif;
- Carbon sebagai pembanding tabel operasional dan state kosong/gagal;
- Material Design dan Fluent 2 sebagai pembanding responsive navigation;
- Intercom dan Linear sebagai pembanding inbox, command menu, assignment, pencarian, dan workspace.

Istilah “terbaik” di sini berarti pola yang terbukti berguna dan dapat dipindahkan ke konteks kita, bukan peringkat objektif seluruh produk SaaS. Visual, label, ikon, dan identitas produk lain tidak boleh disalin.

## 3. Temuan lintas produk

### 3.1 Shell yang matang punya tiga lapisan

Pola yang berulang adalah:

1. **Sidebar atau navigation rail** untuk area kerja utama.
2. **Top bar** untuk konteks, pencarian, tindakan cepat, notifikasi, dan akun.
3. **Ruang kerja utama** dengan breadcrumb, judul, filter, isi, dan detail.

Atlassian menjelaskan manfaat unified navigation: pengguna lebih mudah berpindah antar-area, tetap memahami lokasi, dan memperoleh akses yang konsisten terhadap search/create. Salesforce menempatkan skip links, global search, favorites, global actions, notifications, dan profile pada struktur global. Fluent menekankan bahwa urutan kategori yang konsisten meningkatkan prediktabilitas.

**Implikasi untuk `/platform`:** sidebar tetap dipertahankan, tetapi top bar perlu menjadi tempat pencarian lintas tenant/data, notifikasi, tindakan cepat, serta identitas konteks `Pusat`. Jangan membuat setiap halaman menemukan pola navigasinya sendiri.

### 3.2 Navigasi harus mengikuti pekerjaan

Navigation drawer cocok ketika tujuan berjumlah banyak, memiliki hierarki, dan perlu dikelompokkan. Material menyarankan tujuan yang sering dipakai ditempatkan lebih awal dan tujuan terkait dikelompokkan. Fluent menyarankan label pendek, jelas, sentence case, serta taksonomi yang konsisten lintas platform.

Intercom menunjukkan pola kerja berbasis inbox: pengguna masuk ke antrean, memfilter, mengambil alih, menjalankan aksi massal, lalu berpindah ke detail percakapan tanpa kehilangan konteks. Linear menggabungkan sidebar, search, recent items, favorites, dan command menu.

**Implikasi untuk `/platform`:** label seperti “AI Khadim Digital”, “Pusat Notifikasi”, dan “Customer Service” boleh tetap sebagai bahasa produk, tetapi kelompoknya harus menjawab “pekerjaan apa yang sedang dilakukan petugas?”. Struktur yang direkomendasikan ada pada bagian 6.

### 3.3 Beranda bukan galeri KPI

Produk operasional yang matang memakai beranda untuk mempercepat keputusan:

- apa yang perlu perhatian;
- siapa yang terdampak;
- berapa lama sudah berlangsung;
- siapa yang bertanggung jawab;
- tindakan apa yang aman dilakukan sekarang.

Angka ringkasan tetap berguna sebagai pintu masuk berfilter, bukan sebagai hiasan. Grafik hanya dipertahankan jika ada rentang waktu, satuan, sumber, waktu pembaruan, dan keputusan yang dibantu oleh grafik tersebut.

**Implikasi untuk dashboard yang sudah ada:** pertahankan fokus harian, gangguan, antrean, agenda, kesehatan layanan, AI, dan pintasan; urutkan dari pekerjaan mendesak ke analitik, bukan sebaliknya.

### 3.4 Resource index dan tabel adalah pusat pekerjaan

Shopify Polaris dan Carbon sama-sama memperlakukan tabel sebagai permukaan kerja, bukan sekadar output laporan. Pola yang terbukti penting:

- judul dan deskripsi singkat menjelaskan tujuan daftar;
- search, filter, sort, saved view, dan pagination berada dekat dengan tabel;
- batch action muncul setelah item dipilih;
- tabel tetap memiliki lebar dan keterbacaan yang cukup;
- detail panjang dibuka dalam halaman atau drawer, bukan dipadatkan ke semua kolom;
- pada layar kecil, tabel berubah menjadi list/card yang tetap mempertahankan informasi dan aksi penting.

Polaris secara eksplisit merekomendasikan state filter/search yang menjadi satu sumber kebenaran dengan query backend, reset pagination saat query berubah, serta pengujian loading, empty, error, wide, narrow, dan keyboard.

**Implikasi untuk modul:** Mitra, Pendaftaran, Tiket, Pendampingan, Blog, Media, Provider AI, Broadcast, dan Log Gangguan perlu memakai kontrak list yang seragam. Detail Mitra tetap tepat menggunakan drawer baca-saja karena tabel harus tetap terlihat.

### 3.5 Status harus terbaca tanpa warna

Status operasional bukan hanya warna hijau/kuning/merah. Setiap status penting sebaiknya mempunyai:

- label teks;
- tingkat dampak atau urgensi;
- waktu kejadian/pemeriksaan;
- sumber bukti;
- pemilik atau petugas;
- aksi berikutnya;
- riwayat perubahan bila status dapat berubah.

Atlassian membedakan numeric badge untuk hitungan dari lozenge/tag untuk status. Artinya status “Aktif”, “Dalam pemantauan”, “Perlu pemeriksaan manual”, dan “Tertunda” tidak boleh bergantung pada warna saja.

### 3.6 Empty, loading, error, dan permission adalah keadaan produk

Carbon membedakan setidaknya empat penyebab keadaan kosong: belum ada data, belum ada tindakan pengguna, hasil pencarian tidak cocok, serta error/permission/konfigurasi. Empty state harus menjelaskan penyebab dan memberi langkah pemulihan yang langsung.

Atlassian menyarankan judul singkat, deskripsi satu atau dua kalimat, dan satu atau dua CTA yang jelas. Untuk tabel kosong, header/footer kosong tidak seharusnya tetap dibaca sebagai tabel oleh screen reader.

**Kontrak yang perlu dipakai di seluruh panel:**

| Keadaan | Pesan minimum | Aksi yang diharapkan |
| --- | --- | --- |
| Memuat | Apa yang sedang dimuat | Tidak menampilkan angka palsu |
| Belum ada data | Data memang belum tersedia | Buat, siapkan, atau pelajari |
| Tidak ada hasil | Filter/query tidak menemukan kecocokan | Hapus filter atau ubah pencarian |
| Gagal | Apa yang gagal dan kapan | Coba lagi atau hubungi petugas |
| Tidak berwenang | Akses dibatasi dan alasannya bila aman | Kembali atau minta akses |
| Data lama | Waktu data terakhir dan keterbatasannya | Muat ulang atau buka detail |

### 3.7 Pencarian dan command menu mempercepat petugas berulang

Stripe mengelompokkan hasil Dashboard berdasarkan tipe resource. Linear menyediakan pencarian lintas issue, project, dan document serta shortcut untuk mempersempit hasil. Intercom memakai `Command-K` untuk aksi rutin seperti membalas, snooze, pindah inbox, assignment, dan batch action.

**Rekomendasi:** mulai dari global search yang terbatas dan aman:

- Mitra/lembaga;
- pendaftaran;
- tiket;
- percakapan;
- artikel pusat;
- domain.

Hasil wajib membawa tipe objek, tenant, status, dan izin yang berlaku. Command menu tahap pertama cukup memuat “Buat pendaftaran”, “Buat tiket”, “Buka antrean Chat”, “Buka tenant”, dan “Buat broadcast” sesuai permission. Jangan membuka pencarian bebas ke data tenant atau knowledge yang tidak berhak dilihat petugas.

### 3.8 Personalisasi harus membantu, bukan menghilangkan struktur

Atlassian dan Linear memperlihatkan nilai favorites, recent items, pinned views, atau home view yang dapat disesuaikan. Namun taksonomi inti, permission, dan navigasi wajib tetap stabil agar support dan handoff antarpetugas tidak kacau.

**Rekomendasi:** izinkan pin/favorite dan saved view pada tahap berikutnya; jangan izinkan pengguna mengubah arti status, permission, atau urutan severity.

## 4. Benchmark terarah

| Benchmark | Pola yang dipinjam | Yang tidak disalin | Relevansi |
| --- | --- | --- | --- |
| Mekari | Satu ekosistem yang menyatukan data, layanan, approval, analitik, dan integrasi dalam dashboard | Warna, copy, layout, atau klaim produknya | Menegaskan arah pesantren.online sebagai ekosistem terintegrasi, bukan kumpulan modul terpisah |
| Atlassian | Unified navigation, search/create, favorites, empty state yang singkat | Kepadatan dan bahasa developer-centric | Cocok untuk perpindahan kerja pusat dan onboarding petugas |
| Salesforce Lightning | Global search, quick action, notification, profile, skip link, struktur objek | Kompleksitas CRM dan istilah enterprise yang berlebihan | Cocok untuk shell platform dan aksesibilitas |
| Shopify Polaris | Resource index, filter/search/sort/saved view, tabel responsif dan batch action | Visual merchant/e-commerce | Cocok untuk Mitra, Pendaftaran, Tiket, Blog, dan Media |
| Carbon | Toolbar tabel, ruang data yang cukup, empty/error state yang terbedakan | Nuansa visual Carbon | Cocok untuk daftar operasional dan pelaporan |
| Material Design | Drawer permanen/rail/modal sesuai lebar layar dan hierarki tujuan | Mengganti identitas brand dengan Material default | Cocok untuk responsive sidebar |
| Fluent 2 | Label singkat, urutan konsisten, secondary action yang tetap aksesibel | Bentuk visual Microsoft | Cocok untuk taxonomy dan keyboard/alternative input |
| Intercom | Inbox, assignment, filter, batch action, command menu, panel detail | Meniru model support komersialnya | Cocok untuk Customer Service dan Live Chat AI |
| Linear | Search cepat, command menu, recents, favorites, keyboard-first workflow | Kepadatan dan bahasa issue tracking | Cocok untuk petugas pusat yang bekerja berulang |

## 5. Arah visual Pesantren.online

### 5.1 Identitas pusat dan tenant

- Panel pusat menggunakan logo utama Pesantren.online sebagai default.
- Panel tenant menggunakan logo lembaga bila tenant sudah mengatur identitasnya.
- Konteks harus selalu terlihat dalam top bar atau breadcrumb: `Pusat` atau nama lembaga aktif.
- Perubahan logo tenant tidak boleh mengubah logo pusat, domain, atau identitas tenant lain.
- Logo tenant perlu memiliki fallback ke logo utama atau simbol yang aman jika file tidak tersedia.
- Brand tenant adalah data konfigurasi; bukan fork tampilan dan bukan aplikasi terpisah.

Aturan ini selaras dengan `BRAND-CONTEXT.md`, `BRAND_GUIDELINES.md`, dan kebutuhan isolasi tenant pada PRD.

### 5.2 Karakter visual

Pertahankan token yang sudah ada:

- Emerald untuk aksi utama dan keadaan positif;
- Deep Teal untuk area navigasi dan fondasi brand;
- Knowledge Gold sebagai aksen dan penanda perhatian, bukan teks kecil;
- Warm Ivory sebagai permukaan hangat;
- Ink Navy untuk teks utama;
- Mist sebagai latar lembut dan pemisah area;
- Plus Jakarta Sans untuk keterbacaan.

Yang perlu ditingkatkan bukan menambah dekorasi, tetapi memperjelas hierarki, ruang baca, status, dan tindakan. Panel pusat boleh terasa hangat, tetapi tetap harus berperilaku seperti alat kerja yang bisa diaudit.

### 5.3 Maskot dan AI

Maskot Khadim sebaiknya:

- tampil sebagai affordance bantuan di permukaan publik dan alur yang relevan;
- tidak menutupi tabel, percakapan, tombol, atau status penting;
- berhenti bergerak atau mengecil saat mengganggu pembacaan;
- memiliki reduced-motion behavior;
- menyatakan scope knowledge dan status handoff dengan jelas;
- tidak menjadi satu-satunya penanda status AI.

Di panel operasional, maskot sebaiknya lebih tenang daripada di halaman publik. Identitas dan status AI dapat muncul dalam card atau assistant panel yang konsisten, sementara animasi bebas dipakai hanya ketika tidak mengganggu pekerjaan.

## 6. Usulan information architecture `/platform`

Usulan ini belum menggantikan keputusan owner. Dasarnya adalah pengelompokan berdasarkan pekerjaan petugas, bukan daftar resource teknis.

### Beranda

Ruang Kendali, fokus harian, gangguan, antrean, agenda, kondisi layanan, AI, dan pintasan.

### Lembaga dan onboarding

- Mitra
- Pendaftaran
- Aktivasi modul
- Domain dan Website

### Dukungan dan layanan

- Pendampingan
- Tiket Sistem
- Customer Service / Live Chat Pusat

### Konten dan komunikasi

- Blog Pusat
- Pustaka Media
- Pusat Notifikasi
- Pesan Broadcast
- Jadwal Pemeliharaan

### AI Khadim Digital

- AI Platform
- Provider AI Tenant
- Knowledge Resmi
- Statistik penggunaan/respons

### Keandalan platform

- Server
- Log Gangguan
- Pemeriksaan Domain & Website

### Pengaturan dan audit

- Pengguna dan role
- Identitas brand pusat
- Konfigurasi permission
- Audit log

Prinsip pengelompokan:

- maksimal satu tempat utama untuk satu pekerjaan;
- menu yang sering dipakai muncul lebih awal;
- halaman yang hanya dibutuhkan role tertentu tidak memenuhi sidebar role lain;
- istilah UI tetap ramah, sedangkan istilah teknis hanya muncul pada detail yang membutuhkan;
- menu tidak boleh memberi kesan bahwa operator support dapat melihat seluruh snapshot tenant jika permission-nya tidak mengizinkan.

## 7. Layout yang direkomendasikan

### Desktop

- Sidebar sekitar 260–288 px, dapat diciutkan menjadi rail;
- top bar tetap untuk konteks, search, quick action, notifikasi, dan profile;
- content area memiliki lebar baca yang nyaman;
- tabel tidak dipaksa masuk ke card sempit;
- detail kompleks memakai drawer atau split view dengan focus management.

Filament saat ini memakai lebar sidebar `18rem`, sehingga angka tersebut masih berada pada rentang yang masuk akal. Perubahan tidak perlu mengejar angka baru sebelum pengujian pada layar kerja aktual.

### Tablet

- sidebar dapat menjadi rail atau overlay;
- filter kompleks memakai drawer;
- tabel menjaga kolom kunci dan memindahkan metadata sekunder ke detail.

### Mobile

- sidebar menjadi modal/overlay;
- header hanya menyisakan konteks, menu, search, dan aksi utama;
- tabel berubah menjadi list/card dengan urutan informasi yang sama;
- drawer detail menjadi full-screen dengan tombol kembali;
- filter aktif terlihat sebagai chip dan mudah dihapus;
- aksi destruktif tidak disembunyikan di menu yang sulit dijangkau.

Material merekomendasikan pergantian drawer permanen, rail, dan modal mengikuti lebar layar; Fluent menggunakan overlay pada layar sempit; Polaris mendokumentasikan perubahan tabel menjadi list. Ketiganya mendukung pola ini.

## 8. Urutan konten beranda `/platform`

Urutan yang direkomendasikan:

1. **Header konteks:** Ruang Kendali, waktu pembaruan, profile, notifikasi, pencarian.
2. **Fokus hari ini:** gangguan mendesak, kasus menunggu, pendaftaran baru, kunjungan hari ini.
3. **Antrean aktif:** pekerjaan yang memerlukan petugas dengan owner, umur, prioritas, dan CTA.
4. **Kondisi mitra:** tabel satu baris per mitra, diurutkan dengan aturan PRD.
5. **Agenda:** kunjungan dan pemeliharaan minggu berjalan.
6. **Kesehatan layanan:** aplikasi, database, queue, storage, CPU/RAM, dengan waktu bukti.
7. **AI dan komunikasi:** token, provider, chat, broadcast/notifikasi yang perlu perhatian.
8. **Analitik:** kunjungan, permintaan aplikasi, bandwidth, dan statistik response pada rentang yang jelas.
9. **Pintasan:** delapan akses cepat tetap tersedia, tetapi ditempatkan setelah fokus kerja utama bila ruang layar terbatas.

Tujuannya bukan menghapus ringkasan atau pintasan PRD, melainkan menempatkannya setelah pertanyaan paling penting: “Apa yang perlu saya tangani sekarang?”

## 9. Kontrak komponen utama

### Page header

Memuat breadcrumb, judul sentence case, deskripsi singkat, konteks tenant/pusat, waktu pembaruan bila ada, serta satu primary action. Aksi sekunder berada di menu yang tetap dapat diakses keyboard dan context menu.

### Filter bar

Memuat search, filter prioritas, sort, saved view bila tersedia, reset, dan jumlah hasil. State filter tercermin di URL agar dapat dibagikan, di-refresh, dan dipulihkan.

### Operational table

Kolom primer menjawab identitas dan status. Kolom sekunder memuat bukti/waktu. Aksi utama berada di baris atau detail, bukan disebar ke setiap kolom. Bulk action hanya muncul setelah pemilihan.

### Detail drawer

Drawer baca-saja untuk inspeksi cepat; halaman detail untuk perubahan status atau form panjang. Drawer harus memiliki label, tombol tutup yang jelas, focus trap, focus return, mode mobile full-screen, dan tidak memutus posisi daftar.

### Status badge/lozenge

Gunakan teks dan ikon/shape tambahan; warna hanya mendukung makna. Numeric count memakai badge; severity/status memakai lozenge/tag atau komponen status.

### Timeline/audit

Tampilkan pelaku, waktu, perubahan, alasan, sumber, dan hasil. Jangan menggabungkan data pusat dan actor tenant tanpa label konteks.

### Form kerja

Kelompokkan field menurut pekerjaan, tampilkan helper text dan validasi dekat field, bedakan Simpan draf dan Terbitkan, serta tampilkan ringkasan dampak untuk status, broadcast, aktivasi modul, dan perubahan tenant.

## 10. Rekomendasi arsitektur: Filament, Vue/Inertia, atau Next.js

### Rekomendasi aktif setelah keputusan owner 14 Desember 2026

Gunakan kombinasi berikut:

- **Laravel + Inertia/Vue:** shell panel pusat, resource CRUD yang sudah dimigrasikan, permission server-side, policy, audit, form/table, koneksi pusat, route protection, dan seluruh surface operasional Theme 1;
- **Filament/Laravel:** panel tenant serta auth/profile/password reset pusat yang belum memiliki surface pengganti; class/resource lama pusat hanya bridge kompatibilitas;
- **Blade/Livewire:** alur legacy yang masih dipertahankan sebagai bridge, bukan basis shell pusat baru;
- **design tokens dan CSS bersama:** brand, responsive shell, table, status, empty/error, focus, dan motion.

### Mengapa bukan rewrite Next.js sekarang

Next.js mampu menghasilkan UI admin yang sangat baik, tetapi framework tidak otomatis menghasilkan UX yang lebih baik. Dalam proyek ini rewrite akan membawa biaya dan risiko:

- auth dan session harus disambungkan ulang;
- permission dan role dapat terduplikasi di client jika tidak disiplin;
- tenant context, central connection, audit, file, queue, notification, dan AI scope harus dibuat kontrak API baru;
- dua router dan dua sistem UI meningkatkan variasi state/error;
- deployment dan observability menjadi lebih kompleks;
- pekerjaan desain dapat tertunda oleh migrasi teknis.

Next.js layak dipertimbangkan kemudian bila ada keputusan eksplisit untuk memisahkan product surface, kebutuhan deployment independen, kontrak API yang stabil, tim frontend khusus, dan alasan performa/interaksi yang terukur. Itu harus menjadi ADR/keputusan arsitektur, bukan konsekuensi dari ketidakpuasan terhadap tema Filament.

### Batas perubahan tanpa rewrite aplikasi Laravel

- buat design system Theme 1 custom Pesantren.online untuk `/platform`;
- pertahankan fondasi permission/tenancy Laravel dan migrasikan surface pusat per alur;
- pakai CSS token, komponen Vue/Inertia, dan bridge Filament hanya pada area yang belum dimigrasikan;
- buat resource index, filter bar, drawer, command menu, dan empty states sebagai komponen bersama;
- ukur task completion, waktu menemukan tenant, waktu menemukan tiket, keyboard flow, mobile usability, dan error rate sebelum memilih migrasi.

## 11. Prioritas implementasi yang disarankan

### P0 — keputusan dan kontrak

- Tetapkan IA `/platform` berbasis kelompok kerja.
- Tetapkan kontrak shell pusat-versus-tenant dan logo fallback.
- Tetapkan kontrak status, severity, timestamp, source, owner, dan next action.
- Tetapkan kontrak loading/empty/error/permission.
- Tetapkan global search scope dan permission.
- Tetapkan mobile breakpoint dan drawer behavior.

### P1 — komponen yang paling berdampak

- Page header dan breadcrumb konsisten;
- filter bar + query URL;
- tabel resource responsif;
- detail drawer dengan keyboard/focus return;
- timeline/audit;
- saved view/pin untuk petugas;
- command menu tahap pertama;
- empty/error state library;
- assistant panel AI yang tidak menghalangi pekerjaan.

### P2 — optimasi pengalaman

- dashboard preset berdasarkan role;
- favorites dan recent items;
- bulk action lanjutan;
- personalisasi kepadatan tabel;
- shortcut keyboard yang terdokumentasi;
- analitik usability dan task completion.

## 12. Keputusan owner yang masih diperlukan

Riset ini menemukan beberapa hal yang sebaiknya diputuskan sebelum perubahan IA besar:

1. Apakah kelompok sidebar baru boleh menggantikan pengelompokan menu yang sekarang, dengan URL/resource tetap kompatibel?
2. Apakah top bar akan memiliki global search lintas tenant, atau search dimulai per modul?
3. Siapa yang boleh melihat dashboard lintas seluruh mitra: hanya `super_admin`, atau role pusat tertentu dengan capability terbatas?
4. Apakah role pusat membutuhkan preset tampilan berbeda untuk Admin platform, Customer Service, Editor Blog, dan Operator Infrastruktur?
5. Seberapa kuat maskot boleh tampil di panel pusat dibanding situs publik dan Live Chat?
6. Apakah keputusan brand tenant hanya mencakup logo, atau juga warna aksen, nama ruang kerja, favicon, dan domain publik?
7. Apakah Next.js benar-benar dibutuhkan karena kebutuhan produk yang terukur, atau hanya dipertimbangkan sebagai alternatif tema?

Selama belum ada jawaban untuk pertanyaan ini, implementasi aman adalah memperbaiki komponen bersama dan konsistensi shell tanpa memindahkan data, route, auth, atau tenant boundary.

## 13. Pemetaan terhadap PRD dan codebase

Riset ini mendukung, tetapi tidak mengubah, requirement berikut:

- `DASH-01`: dashboard pusat yang berorientasi kondisi, dampak, dan tindakan;
- `TEN-01` sampai `TEN-05`: identitas, konteks, domain, ringkasan, dan isolasi tenant;
- `SUP-01` sampai `SUP-05`: antrean dukungan, assignment, status, balasan, dan audit;
- `CMS-01` sampai `CMS-06`: editor, preview, publikasi, media, dan role editorial;
- `COM-01` sampai `COM-04`: preview, target, pengiriman, status kanal, dan audit;
- `ISO-01`: permission, koneksi pusat, file, cache, queue, knowledge, percakapan, tiket, laporan, dan ekspor.

Permukaan kode yang menjadi titik awal:

- `app/Providers/Filament/AdminPanelProvider.php`;
- `resources/css/filament/pesantren/theme.css`;
- `resources/views/filament/brand.blade.php`;
- `app/Filament/Widgets/PlatformOverview.php`;
- `resources/views/filament/widgets/platform-overview.blade.php`;
- resource/page di `app/Filament/Resources`, `app/Filament/Pages`, dan modul `Modules/`;
- `docs/product/PRD-REDESIGN-PESANTREN-ONLINE.md`;
- `docs/product/PRD-DASHBOARD-PLATFORM.md`;
- `docs/development/TEAM-CONTEXT.md`.

Tidak ada perubahan kode yang dilakukan sebagai bagian dari riset ini.

## 14. Sumber riset resmi

Diakses 14 Desember 2026:

- [Mekari — Product ecosystem](https://mekari.com/en/product/)
- [Atlassian — Navigation reference guide](https://support.atlassian.com/navigation/docs/navigation-reference-guide/)
- [Atlassian — Navigation system layout](https://atlassian.design/components/navigation-system/layout)
- [Atlassian — Empty state](https://atlassian.design/components/empty-state/)
- [Atlassian — Empty-state messages](https://atlassian.design/content/designing-messages/empty-state/)
- [Atlassian — Badge usage](https://atlassian.design/components/badge/usage)
- [Salesforce — Screen reader and page structure](https://help.salesforce.com/s/articleView?id=sf.accessibility_screen_reader.htm&language=en_US&type=5)
- [Shopify Polaris — Table web component](https://shopify.dev/docs/api/app-home/latest/web-components/layout-and-structure/table)
- [Shopify Polaris — Index table pattern](https://shopify.dev/docs/api/app-home/latest/patterns/compositions/index-table)
- [Shopify Polaris — Table/filter release notes](https://shopify.dev/changelog/posts/polaris-2-1-r-c-1)
- [Carbon — Data table guidelines](https://www.carbondesignsystem.com/building-blocks/core/components/data-table/guidelines)
- [Carbon — Empty states](https://www.carbondesignsystem.com/building-blocks/core/patterns/empty-states)
- [Material — Navigation drawer](https://m2.material.io/develop/flutter/components/navigation-drawer/)
- [Material — Navigation](https://m2.material.io/design/navigation/)
- [Fluent 2 — Nav usage](https://fluent2.microsoft.design/components/web/react/core/nav/usage)
- [Intercom — Get started with Inbox](https://www.intercom.com/help/en/articles/6274899-get-started-with-intercom-inbox)
- [Intercom — Inbox FAQs and keyboard shortcuts](https://www.intercom.com/help/en/articles/8838656-inbox-faqs)
- [Linear — Search](https://linear.app/docs/search)
- [Linear — Workspaces](https://linear.app/docs/workspaces)
- [Stripe — Dashboard search](https://docs.stripe.com/dashboard/search)
