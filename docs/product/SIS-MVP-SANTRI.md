# Modul Sistem Informasi Santri (SIS) — MVP

| Atribut | Nilai |
|---|---|
| Status | Draft discovery; irisan MVP lokal sudah diimplementasikan dan diverifikasi sebagian |
| Keputusan scope | Pengembangan pada branch untuk target `demo.pesantren.online`; demo publik, data nyata, dan deploy production tetap tertutup |
| Requirement | SIS-01–SIS-05; lintas modul WFL-01–WFL-06, PIL-01/PIL-02, TEN-01 |
| Tanggal riset dan pembaruan | 20–21 Desember 2026 |

## Tujuan

Menyatukan pekerjaan penerimaan hingga pengelolaan riwayat santri dalam satu alur yang dapat ditelusuri: calon dari PPDB, keputusan penerimaan, registrasi ulang, rekam santri, perubahan status, kelulusan, lalu alumni. Dokumen ini memetakan apa yang sudah ada di repository, celah yang perlu dikerjakan, dan keputusan yang belum boleh diasumsikan.

SIS bukan nama modul terpisah pada katalog aktivasi saat ini. Kapabilitasnya tersebar pada **PPDB**, **Kesantrian**, dan **Akademik**. UI “Pengabdian” santri dan tabel Khidmah pegawai juga ditemukan. Repository memiliki `PengurusSantri` untuk jabatan/qism santri dengan periode dan flag aktif; record itu dipakai sebagai gerbang fitur App Santri pengurus. `PenugasanPengabdianSantri` kini menjadi rekam umum terpisah untuk tugas pengajar, pengurus, pengasuh, atau layanan lain.

## Batas modul dan alur kerja

| Tahap | Pemilik kapabilitas | Input | Hasil/output | Status atau pengecualian |
|---|---|---|---|---|
| Penerimaan | PPDB | Aplikasi calon, dokumen, hasil seleksi | Keputusan calon; yang memenuhi syarat dapat menjalani registrasi ulang | Keputusan lulus/tidak lulus berbeda dari santri aktif |
| Registrasi ulang | PPDB → Kesantrian | Calon berstatus yang memenuhi syarat dan data registrasi | Rekam santri baru atau tautan ke rekam yang sudah ada | Harus idempoten: pengulangan tidak membuat santri ganda |
| Pengelolaan santri | Kesantrian | Identitas, keluarga/wali, kelas, angkatan, data operasional yang diperlukan | Rekam santri tenant dan riwayat perubahan | Status yang terlihat di model: `aktif`, `cuti`, `lulus`, `keluar`, `dikeluarkan` |
| Akademik dan kelulusan | Akademik → Kesantrian/Alumni | Keputusan kelulusan final dan periode | Setelah approval: status `lulus`, catatan alumni, penutupan penempatan kelas | `KelulusanService::prosesLulus()` mengajukan permintaan idempoten; status/alumni belum berubah saat menunggu |
| Pengabdian santri | Kesantrian ↔ unit pondok | Peran/tugas, unit opsional, Santri, rentang tanggal, flag aktif | Banyak rekam penugasan berperiode yang tertaut ke satu Santri | `PenugasanPengabdianSantri` v1 mendukung rotasi tanpa durasi baku dan tidak mengubah status utama. Persetujuan, pembimbing, dan kebijakan setelah masa tugas perlu keputusan |
| Kegiatan santri | Kegiatan | Kegiatan dan presensi per santri | Jadwal/riwayat hadir, izin, sakit, alpha | Data ini bukan bukti bahwa santri memiliki penugasan pengabdian |

```mermaid
flowchart LR
  A[Calon santri / PPDB] --> B{Keputusan penerimaan}
  B -->|Tidak diterima| C[Riwayat calon]
  B -->|Diterima dan registrasi ulang| D[Rekam santri aktif]
  D --> E[Ajukan perubahan status]
  E -->|Aturan dan role tenant disetujui| F[Status + riwayat diterapkan]
  D --> H[Rekam penugasan pengabdian berperiode]
  H -. tanpa transisi status Santri otomatis .-> D
  F -->|Lulus| G[Rekam alumni]
```

### Temuan pada kode saat ini

- `Modules\PPDB\Services\PpdbReregistrationService` mengunci calon, memeriksa status yang memenuhi syarat, membuat/mengaitkan santri, dan menyimpan `santri_id` dalam transaksi.
- `Modules\Kesantrian\Models\Santri` memiliki relasi `statusHistory()` ke `StatusSantri` dan menerapkan tenant scope.
- Form edit umum `SantriResource` tidak menerima perubahan status. Aksi status, mutasi keluar, dan kelulusan membuat permintaan; status dan riwayat baru diterapkan oleh layanan setelah approval sesuai aturan tenant.
- `SantriService::create()` membuat status awal dan riwayat bersama. `update()` menolak perubahan status; metode legacy `ubahStatus()`/`luluskan()` kini menolak pemanggilan langsung agar perubahan status memakai `SantriStatusChangeService`.
- Status awal pada `SantriService::create()` hanya menerima `aktif`, `cuti`, `keluar`, atau `dikeluarkan`. Status `lulus` harus melalui alur kelulusan yang membuat catatan Alumni dalam transaksi yang sama; import juga menolak baris `Alumni` agar tidak tercipta rekam santri tanpa alumni. Panel impor mensyaratkan tenant aktif dan `manage_santri`, lalu memeriksa ulang izin di server. Namun import masih dapat membuat rekam awal `cuti`, `keluar`, atau `dikeluarkan`; kode belum membedakan bootstrap/backfill status historis dari impor operasional baru, sehingga kebijakan dan metadata status awal hasil impor perlu ditetapkan.
- `Modules\Akademik\Services\KelulusanService::prosesLulus()` kini mengajukan approval bagi keputusan akademik final. Setelah disetujui, layanan status membentuk Alumni, riwayat status, dan perubahan status dalam transaksi yang sama.
- `Modules\Payroll\Models\Khidmah` merujuk `employee_id` dan berada dalam domain payroll pegawai. PWA `/pengabdian` santri membaca data `Kegiatan`/`PresensiKegiatan`, terpisah dari `PenugasanPengabdianSantri` yang menyimpan riwayat tugas layanan umum.
- `SantriImportService` kini mempertahankan nilai `pengabdian` agar validasi menolak pemetaan yang belum memiliki model/status kanonis; nilai itu tidak lagi diterjemahkan menjadi `lulus`.

### Status implementasi lokal 20 Desember 2026

- Pembuatan santri dan status awal, perubahan status dan riwayat, serta kelulusan dan catatan alumni dibuat atomik. Form umum tidak dapat mengubah status, dan aksi aktif↔cuti menulis alasan, pelaku, dan durasi cuti.
- Tes lokal `SantriLifecycleMvpTest` lulus (4 tes, 20 assertion): rollback pembuatan santri bila status awal gagal, rollback perubahan status bila riwayat gagal, riwayat cuti/reaktivasi, rollback bila pencatatan alumni gagal, kelulusan idempoten, dan penolakan status `lulus` melalui jalur generik.
- Tes unit `SantriImportStatusTest` lulus (1 tes, 2 assertion): `pengabdian` tetap tidak dipetakan ke `lulus`.
- `SantriImportCommandTest` lulus (4 tes, 16 assertion): pemetaan data impor tetap membedakan `pengabdian` dari `lulus`, menolak alumni pada jalur impor umum, dan mempertahankan pemetaan legacy yang diuji. Ini belum menentukan kebijakan status awal nonaktif untuk semua sumber impor.
- Regresi terpilih Kesantrian/PPDB/MFA lulus (4 tes, 18 assertion), termasuk kelulusan legacy, handoff PPDB yang idempoten, konfigurasi login pusat tanpa MFA, dan step-up kata sandi.
- Suite penuh `KesantrianTest` lulus (10 tes, 27 assertion), termasuk pemisahan data Santri dan Kelas antar-tenant. Tes handoff PPDB lintas-tenant lulus (1 tes, 1 assertion); tes ekspor CSV/cetak tagihan yang membawa data santri lulus (1 tes, 6 assertion) dan tidak mengeluarkan data tenant lain.
- Tes penuh `PrivasiFotoPutriPortalTest` lulus (12 tes, 47 assertion). Cakupan terpilih membuktikan izin foto bersama mengikuti seluruh santri terkait; file orphan, mutasi, handwriting, enrollment, dokumen dan disiplin harus terhubung ke rekam yang sesuai; akses file sama-path terisolasi antar-tenant.
- Ekspor penuh data Santri dan aksi kredensial/status/mutasi memerlukan otorisasi aksi server `manage_santri`; aksi proses kelulusan dan penerbitan nomor syahadah memerlukan `manage_alumni`. Tes role terbaru membedakan peran baca dan pengelola untuk aksi sensitif.
- Ekspor EMIS kategori santri memuat NIK/KK serta tunggakan; route-nya kini meminta `manage_santri` dan `view_keuangan`/`manage_keuangan` bersama-sama. Role baca Santri saja atau Keuangan saja ditolak.
- `SantriExportAccessTest` lulus (2 tes / 17 assertion): ekspor per kelas hanya berisi data tenant aktif dan menolak kelas yang hanya ada di tenant lain; ekspor EMIS ditolak tanpa gabungan izin dan diterima dengan izin yang diperlukan.
- Endpoint cetak syahadah dan ijazah mengikuti izin resource Alumni (`view_alumni`/`manage_alumni`); izin baca Santri saja tidak memberi akses ke dokumen Alumni.
- Regresi PPDB, repositori dokumen, sertifikasi pegawai, dan kelulusan lulus (18 tes, 66 assertion). Fixture tenant terkait kini memakai domain uji eksplisit `*.pesantren.online`, sesuai middleware domain tenant.
- Temuan tes memperbaiki pemanggilan `Santri::urlFotoAman()` yang sebelumnya belum tersedia dan menghasilkan 500 pada layar gerbang. Fixture route tenant kini menggunakan subdomain platform uji agar pemeriksaan middleware domain berjalan sesuai kontrak.
- Akses langsung pada kasus foto dan file yang disebut di atas sudah diuji, tetapi akses ke semua resource SIS, semua jenis lampiran, serta seluruh kombinasi tenant/peran belum diaudit menyeluruh.
- Perubahan berada di branch lokal pengembangan. Tidak ada demo publik, data nyata, perubahan DNS, atau deploy.

## Kandidat batas data

Gunakan model yang sudah ada jika memenuhi kebutuhan. Rancangan konseptual berikut tidak mengusulkan database atau aplikasi terpisah.

```mermaid
erDiagram
  TENANT ||--o{ CALON_SANTRI : memiliki
  TENANT ||--o{ SANTRI : memiliki
  CALON_SANTRI o|--o| SANTRI : registrasi_ulang_membuat_atau_mengaitkan
  SANTRI ||--o{ STATUS_SANTRI : memiliki_riwayat
  SANTRI ||--o| ALUMNI : menjadi
  SANTRI ||--o{ PENUGASAN_PENGABDIAN : "opsional, rekam tugas layanan berulang"
```

**Prinsip data MVP:** simpan data minimum untuk identitas, proses, komunikasi wali yang diperlukan, kelas/angkatan, dan keluaran yang benar-benar dipakai. NIK/KK, kesehatan, biometrik, dan field sensitif tidak ditambahkan hanya karena ada di sistem lain. Tentukan kebutuhan, tujuan, peran yang boleh melihat, retensi, koreksi, dan persetujuan wali sebelum menambahkannya. Semua query, file, antrean, cache, notifikasi, ekspor, dan audit harus tetap berada di tenant yang benar.

## Kriteria penerimaan MVP

1. PPDB hanya menyerahkan calon santri melalui status registrasi ulang yang eligible; retry harus mengembalikan rekam yang sama. Kode handoff dan tes idempotensi terpilih sudah diverifikasi.
2. Permintaan status tidak mengubah status atau riwayat sebelum disetujui. Aturan approval tenant-scoped harus cocok dengan satu transisi dan hanya role penyetuju terkait yang boleh memutus; bila aturan belum ada, permintaan ditolak. Saat disetujui, status dan riwayat diterapkan bersama dengan pelaku pemohon, tanggal, dan alasan. Resource `Aturan Persetujuan` tersedia di panel tenant untuk pemegang `kelola_approval`; akses admin lembaga, penolakan role tanpa izin, serta pemuatan record dalam batas tenant sudah diuji.
3. Form edit data santri tidak mengubah status secara langsung. Sudah diterapkan; jalur tindakan yang tersedia dan otorisasi server tetap harus diuji untuk semua status.
4. Keputusan kelulusan final menjadi permintaan approval; status, catatan alumni, dan penempatan baru berubah setelah approval. Permintaan yang sama tidak digandakan saat masih menunggu.
5. Query Santri/Kelas, handoff PPDB, ekspor terpilih, route resource SIS P0 yang terdaftar, beberapa jenis lampiran, dan replay URL signed PPDB lintas tenant sudah diuji pada tenant sintetis. Cakupan tenant/peran tetap terpilih; seluruh kombinasi role belum dibuktikan.
6. Import tidak menyamakan pengabdian dengan lulus. Sudah diverifikasi oleh tes unit; import yang belum dipetakan tetap ditolak oleh validasi.
7. Demo hanya memakai data sintetis dan belum dipublikasikan atau dideploy. Batas ini tetap berlaku.
8. Pengabdian dicatat sebagai tugas layanan, terpisah dari pembelajaran akademik dan status utama. Model v1 mendukung beberapa rekam per Santri dengan peran, unit, tanggal mulai/selesai, dan flag aktif; tidak ada durasi atau jumlah rotasi baku. Persetujuan perubahan, pembimbing, perpanjangan, dan kebijakan sesudah periode perlu validasi.
9. Santri non-mukim termasuk master SIS. Status mukim dan penempatan/okupansi Asrama adalah data berbeda.
10. Kewenangan persetujuan perubahan status, koreksi, dan pembatalan ditetapkan per lembaga oleh superadmin lembaga; platform tidak mengunci satu pejabat/role yang sama untuk semua tenant.

## To-do implementasi

### P0 — irisan SIS lokal

- [x] Buat santri dan riwayat status awal secara transaksional di `SantriService`.
- [x] Buat perubahan status dan riwayat dalam satu transaksi; simpan alasan, tanggal, pelaku, dan durasi cuti bila ada.
- [x] Tutup jalur legacy yang dapat langsung meluluskan; `KelulusanService::prosesLulus()` mengajukan approval untuk keputusan akademik final dan mencegah permintaan ganda saat masih menunggu.
- [x] Hapus kemampuan mengubah status lewat form edit umum dan sediakan aksi aktif↔cuti yang mencatat riwayat.
- [x] Verifikasi handoff PPDB→registrasi ulang→santri dan pengulangan/idempotensi pada tes layanan terpilih.
- [x] Verifikasi query Santri/Kelas, handoff registrasi ulang PPDB, dan ekspor terpilih terhadap kebocoran antar-tenant.
- [x] Tambahkan otorisasi server pada ekspor penuh Santri dan aksi sensitif status/kredensial/mutasi serta aksi kelulusan/alumni; uji peran baca dan kelola.
- [x] Tambahkan otorisasi aksi server untuk Edit/Delete bawaan pada Santri, Kelas, dan resource PPDB; uji pemanggilan langsung role baca pada Santri, Kelas, calon PPDB, dan dokumen calon.
- [x] Tambahkan otorisasi server pada aksi verifikasi, sanksi, penyelesaian, dan pembatalan catatan kedisiplinan; uji request langsung dengan role baca.
- [x] Uji ekspor per kelas terhadap tenant lain dan lindungi ekspor EMIS gabungan PII/keuangan dengan izin lintas-domain yang diperlukan.
- [x] Selaraskan izin route cetak syahadah/ijazah dengan permission Alumni dan uji akses HTTP tenant.
- [x] Uji akses langsung halaman/resource SIS P0 yang aktif: Calon Santri, Dokumen, Tagihan, Gelombang, Hasil Ujian, Paket Soal, Attempt, Laporan PPDB, Santri, Kelas, Penempatan Kelas, dan Alumni.
- [x] Uji isolasi tenant pada dokumen/bukti PPDB, replay URL signed PPDB dari tenant lain, foto dengan path sama, serta enrollment, handwriting, mutasi, dokumen, dan bukti disiplin yang dilayani `/_tenant-storage`; uji akses tanpa record/izin tetap ditolak.
- [x] Jalankan ulang tes terarah `PrivasiFotoPutriPortalTest::test_berkas_santri_dan_disiplin_memerlukan_record_serta_izin_domain`; izin SIS dan record status yang cocok membuka lampiran terkait, sedangkan file mutasi yatim menghasilkan 404 (**1 tes / 11 assertion**).
- [x] Pisahkan pemetaan import `pengabdian` dari `lulus`; validasi menolak nilai yang belum dipetakan.
- [x] Uji aksi import dan template Santri untuk role baca: keduanya tersembunyi dan tidak dapat dipasang lewat panggilan Livewire langsung.
- [x] Tolak status awal `lulus` pada pembuatan santri generik dan tolak import `Alumni`; kelulusan hanya lewat jalur yang mencatat Alumni secara atomik.
- [x] Uji bahwa metode status/kelulusan legacy `SantriService` tidak dapat menulis status langsung; `SantriLifecycleMvpTest::test_legacy_status_and_graduation_methods_cannot_bypass_approval` lulus (**1 tes / 7 assertion**).
- [x] Tambahkan rekam penugasan pengabdian berulang per Santri dengan periode fleksibel, isolasi tenant, izin lihat/kelola, tanpa perubahan otomatis pada status utama, serta penolakan route edit langsung lintas tenant.
- [ ] Validasi semua transisi, peran pemberi persetujuan, koreksi, dan pengecualian bersama pemilik proses/pilot.
- [ ] Putuskan apakah impor dari panel boleh membuat status awal `cuti`/`keluar`/`dikeluarkan` untuk backfill historis. Jika diizinkan, tetapkan sumber, tanggal berlaku, alasan, pelaku/batch, dan cara membedakannya dari perubahan status operasional yang wajib melalui approval.

### P1 — setelah keputusan pemilik produk

- [x] Konfirmasi cakupan master mencakup santri non-mukim; `santri.is_mukim` dan penempatan/okupansi Asrama diperlakukan sebagai fakta terpisah.
- [x] Konfirmasi karakter pengabdian: masa tugas layanan, umumnya satu tahun, tidak mengikuti pembelajaran akademik, dengan peran seperti pengajar, pengurus, atau pengasuh.
- [x] Tetapkan kewenangan approval sebagai konfigurasi masing-masing lembaga oleh superadmin lembaga.
- [x] Implementasikan konfigurasi approval tenant-scoped per transisi status; pemeriksaan tenant, role, penolakan self-approval, dan kegagalan tertutup saat aturan belum ada dilakukan di server.
- [x] Uji akses resource `Aturan Persetujuan`: admin lembaga dapat mengelola aturan tenant aktif, pengguna tanpa `kelola_approval` ditolak, dan ID tenant lain tidak memuat isi aturan dari database tenant tersebut.
- [x] Tambahkan pembatalan permintaan status yang masih menunggu oleh pemohon atau pengelola approval tenant; status Santri tetap tidak berubah.
- [ ] Validasi apakah koreksi/pembatalan perubahan yang sudah disetujui memerlukan approval tersendiri dan tetapkan haknya per lembaga; saat ini koreksi status yang telah diterapkan dan pembatalan pasca-persetujuan belum tersedia.
- [ ] Validasi matriks transisi dan role penyetuju bersama pemilik proses/pilot. Aturan demo masih harus dikonfigurasi di tenant sebelum workflow dapat dipakai.
- [ ] Bedakan kebijakan bootstrap status via import dari transisi status live; layanan impor saat ini menerima status awal nonaktif tertentu setelah otorisasi import, sementara `lulus`/`alumni` dan `pengabdian` ditolak.
- [ ] Validasi aturan persetujuan/koreksi penugasan, pembimbing, perpanjangan, penutupan periode, dokumen, dan kebutuhan perubahan status Santri setelah masa pengabdian.
- [ ] Tentukan apakah satu Santri boleh memiliki beberapa penugasan aktif dengan periode yang tumpang tindih, serta aturan arsip/retensi lampiran permintaan mutasi yang ditolak atau dibatalkan. Implementasi v1 belum membatasi tumpang tindih dan lampiran yang tidak terhubung ke status final tidak bisa dibuka melalui route tenant, tetapi berkasnya tetap tersimpan.
- [ ] Tentukan data minimum, hak akses wali/santri/petugas, retensi, dan format ekspor.
- [ ] Rencanakan integrasi SIS dengan portal wali, akademik, keuangan, asrama, kegiatan, dan notifikasi hanya pada alur yang telah disepakati.

## Pembaruan otorisasi aksi Edit/Delete — 20 Desember 2026

- Tes request langsung membuktikan aksi `DeleteAction` bawaan Filament dapat menghapus calon PPDB meski pengguna hanya memiliki `view_ppdb`; otorisasi resource saja tidak membatasi aksi tersebut.
- Aksi Edit/Delete bawaan pada resource Santri, Kelas, Alumni, dan Jenis Pelanggaran kini meminta izin pengelola masing-masing. Aksi Edit/Delete pada resource PPDB diberi izin `manage_ppdb`, termasuk aksi hapus di halaman edit.
- Tes langsung role baca mencakup Edit/Delete Santri, Kelas, Alumni, Jenis Pelanggaran, calon PPDB, dan dokumen calon. Suite `PpdbMutationActionsAccessTest`, `KelasResourceAccessTest`, dan `SantriImportUiTest` lulus **7 tes / 72 assertion**; `AlumniResourceAccessTest` dan `JenisPelanggaranResourceAccessTest` lulus **5 tes / 39 assertion**.
- `php -l` pada seluruh berkas PHP yang berubah serta `git diff --check` lulus. Tes belum mencakup setiap resource PPDB secara langsung; audit seluruh halaman/resource SIS dan isolasi tenant untuk semua lampiran tetap terbuka.
- Validasi seluruh transisi/peran persetujuan bersama pemilik proses serta keputusan model pengabdian masih terbuka. Tidak ada deploy, DNS, demo publik, atau penggunaan data santri nyata.

## Pembaruan aksi Catatan Kedisiplinan — 20 Desember 2026

- Audit menemukan empat aksi perubahan pada `PelanggaranSantriResource` hanya memeriksa izin melalui `visible()`. Service domain menjaga transisi dan larangan verifikasi diri sendiri, tetapi tidak mengecek izin role.
- Aksi `verifikasi`, `catatSanksi`, `selesaikan`, dan `batalkan` kini mewajibkan `manage_kedisiplinan` pada server.
- `PelanggaranSantriResourceAccessTest` lulus **1 tes / 9 assertion**. User sintetis dengan `view_kedisiplinan` tidak dapat memasang aksi secara langsung; status empat catatan tidak berubah dan tidak ada sanksi baru.
- `php -l` pada resource dan test serta `git diff --check` lulus. Akses langsung seluruh resource SIS, seluruh format lampiran, dan kombinasi tenant/peran belum diaudit menyeluruh; keputusan workflow pengabdian dan validasi pilot tetap terbuka.
- Tidak ada deploy, perubahan DNS, demo publik, atau penggunaan data santri nyata.

## Riset eksternal dan penerapannya

- [KMA Nomor 83 Tahun 2022 — Pengelolaan Data Pendidikan pada Kementerian Agama](https://jdih.kemenag.go.id/yzxkthpo/regulation/2022kmagama083.pdf): menetapkan pengelola EMIS untuk madrasah, pesantren, dan satuan pendidikan keagamaan; lampirannya menugaskan pimpinan/lembaga mengisi, melengkapi, memutakhirkan, serta mengirim data secara berkala sekurang-kurangnya sekali per semester. Implikasi produk: petakan pemilik field, kelengkapan, periode, dan bentuk ekspor. Ini bukan bukti adanya API/integrasi otomatis dari Pesantren.online atau alasan untuk memasukkan semua atribut EMIS ke form harian.
- [PMA Nomor 7 Tahun 2026 tentang Satu Data Kementerian Agama — status JDIH BPK](https://peraturan.bpk.go.id/Details/352875/peraturan-menag-no-7-tahun-2026) dan [naskah resmi](https://peraturan.bpk.go.id/Download/416719/permenag-no-7-tahun-2026.pdf): tercatat berlaku sejak 1 April 2026 dan mencabut PMA Nomor 1 Tahun 2023. Kerangkanya mencakup standar, metadata, interoperabilitas, data referensi/induk, pelindungan data pribadi, serta data pendidikan/pesantren. Implikasi rancangan SIS: pertahankan ID stabil, definisi field yang konsisten, metadata sumber/periode, dan format ekspor yang dapat dipertukarkan. Ini rujukan tata kelola; bukan mandat agar semua field regulasi masuk ke form harian atau bukti integrasi EMIS otomatis.
- [UU Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi — JDIH Komdigi](https://jdih.komdigi.go.id/produk_hukum/view/id/832/t/undangundang%2Bnomor%2B27%2Btahun%2B2022) dan [status peraturan di JDIH BPK](https://peraturan.bpk.go.id/Details/229798/uu-no-27-tahun-2022): UU tercatat berlaku; Pasal 25 mengatur pemrosesan data pribadi anak secara khusus dan persetujuan orang tua/wali, sedangkan Pasal 27–30 mencakup pembatasan dan tujuan pemrosesan, akurasi/verifikasi, serta koreksi. Implikasi produk: inventaris data anak, wali, akses, tujuan, koreksi, retensi, dan bukti persetujuan sebelum menetapkan field/fitur. Ini catatan desain untuk ditinjau pemilik data dan penasihat hukum, bukan kesimpulan bahwa implementasi saat ini telah patuh.
- [Frappe Education — Student Applicant](https://docs.frappe.io/education/student-applicant), [Program Enrollment](https://docs.frappe.io/education/program-enrollment), [Student](https://docs.frappe.io/education/student), dan [Guardian](https://docs.frappe.io/education/guardian): contoh pemisahan aplikasi calon, persetujuan/penolakan, enrollment program/term, master student, data keluar, dan relasi wali jamak. Pada Frappe, enrollment dari calon yang disetujui membuat Student dan mengubah status calon menjadi Admitted; status itu dikunci kecuali Student dihapus. Adaptasi lokal yang berguna adalah pemisahan tahap dan kontrak handoff. Jangan salin aturan penguncian tersebut; MVP lokal memakai registrasi ulang idempoten dan riwayat domain untuk mempertahankan koreksi/jejak.
- [OpenEMIS Admissions](https://www.openemis.org/products/admissions/), [OpenEMIS School](https://www.openemis.org/products), dan [OpenEMIS Core](https://www.openemis.org/products/core): contoh portal admissions yang mengelola aplikasi dan status enrollment secara terpisah dari data operasional sekolah/core. Implikasi untuk rancangan modular: PPDB menangani keputusan penerimaan, Kesantrian menjadi rekam santri, dan Akademik memiliki enrollment/kelas sesuai kepemilikan data; sistem ini tetap satu platform multi-tenant dan bukan salinan arsitektur OpenEMIS.

Pencocokan terhadap repository: alur calon→registrasi ulang→Santri, pembentukan Alumni, dan pemisahan akademik/asrama/kegiatan sudah memiliki pemilik kode yang berbeda. `PengurusSantri` menyimpan qism, label jabatan, periode, dan flag aktif; gerbang akses App Santri memeriksa masa jabatan yang berlaku. `PenugasanPengabdianSantri` terpisah dan mencatat peran, unit, rentang waktu, serta flag aktif untuk tugas layanan umum. Model v1 tidak menentukan persetujuan penugasan, pembimbing, atau akibat berakhirnya tugas. Prinsip Satu Data memberi alasan untuk mendefinisikan metadata, kode referensi, dan riwayat longitudinal sebelum merancang ekspor; tidak mengubah batas tenant atau sumber kebenaran tiap modul. Pola program/enrollment dari sumber pembanding tidak menentukan status atau kebijakan pengabdian di Pesantren.online. Semua sumber di atas memberi pola dan konteks, bukan spesifikasi universal, persetujuan pilot, bukti integrasi, atau sertifikasi kepatuhan.

Riset ini tidak membuktikan kebutuhan universal pesantren, kepatuhan hukum sistem, kesiapan integrasi pemerintah, atau persetujuan pilot. Validasi alur dan kebijakan data tetap diperlukan sebelum tenant nyata memakai modul.

## Pembaruan riset Satu Data Kementerian Agama — 21 Desember 2026

- Rujukan riset ditambah dengan PMA Nomor 7 Tahun 2026 yang pada JDIH BPK tercatat berlaku dan mencabut PMA Nomor 1 Tahun 2023. Ringkasan dampak desain dan sumber primer ditambahkan pada bagian [Riset eksternal dan penerapannya](#riset-eksternal-dan-penerapannya).
- Untuk MVP, implikasi yang dapat ditindaklanjuti adalah ID stabil, definisi field dan metadata yang jelas, konsistensi data referensi, serta format ekspor yang dapat dipertukarkan. Belum ada klaim bahwa platform telah terintegrasi dengan EMIS atau memenuhi seluruh kewajiban hukum.
- Keputusan pengabdian, validasi alur oleh pemilik proses/pilot, dan audit menyeluruh resource/lampiran SIS tetap terbuka.

## Pembaruan riset dan akses route kedisiplinan — 21 Desember 2026

- Riset diperluas ke sumber resmi KMA/EMIS dan UU PDP serta dokumentasi Frappe Education dan OpenEMIS. Hasil pemetaan dan batas klaim dicatat pada bagian [Riset eksternal dan penerapannya](#riset-eksternal-dan-penerapannya): pemisahan calon/enrollment/santri/wali, pemutakhiran data pendidikan, dan perlindungan data anak.
- `JenisPelanggaranResourceAccessTest` membuktikan role `view_kedisiplinan` dapat membuka daftar tetapi ditolak dari route create/edit; role `manage_kedisiplinan` dapat membuka ketiga route. `PelanggaranSantriResourceAccessTest` membuktikan role baca dapat membuka daftar/detail tetapi ditolak dari create; pengelola dapat membuka create.
- Dua suite tersebut lulus **6 tes / 40 assertion** lewat `.\scripts\test-local.ps1`. Database uji sudah dibersihkan oleh wrapper; tidak ada data santri nyata.
- Ini mencakup route yang diuji saja. Audit semua resource SIS, lampiran, dan semua kombinasi tenant/peran masih terbuka. Bentuk model pengabdian dan validasi alur oleh pemilik proses/pilot juga belum diputuskan.
- Tidak ada deploy, perubahan DNS, atau pembukaan demo publik.

## Pembaruan otorisasi route PPDB — 21 Desember 2026

- `CalonSantriPolicy` kini menerima permission PPDB `view_ppdb`/`manage_ppdb` untuk staf; izin `view_santri`/`manage_santri` yang lama tetap didukung. Role hanya-baca tetap tidak boleh membuat, mengubah, atau menghapus calon.
- Tes HTTP pada host tenant menolak role `view_ppdb` dari route create/edit Calon Santri dan Dokumen Calon. Dalam sesi baru, role `panitia_ppdb` memperoleh HTTP 200 pada route daftar Calon Santri, Dokumen PPDB, Tagihan PPDB, serta route create/edit dua resource pertama.
- `PpdbMutationActionsAccessTest` lulus **4 tes / 66 assertion** lewat `scripts/test-local.ps1`; wrapper berakhir dengan exit code 0 dan membersihkan database khusus pengujian. PHP lint dan `git diff --check` juga lulus.
- Bukti ini mencakup route yang disebut dan aturan policy terkait. Audit seluruh resource PPDB/SIS, lampiran, serta kombinasi tenant/peran tetap terbuka; keputusan pengabdian dan validasi workflow/pilot juga belum selesai. Tidak ada deploy, perubahan DNS, atau data santri nyata.

## Pembaruan otorisasi aksi SIS — 20 Desember 2026

- Ekspor penuh data Santri serta aksi kredensial, perubahan status, dan mutasi keluar memerlukan otorisasi aksi server `manage_santri`. Aksi proses kelulusan dan penerbitan nomor syahadah memerlukan `manage_alumni`.
- `SantriImportUiTest` dan `AlumniResourceAccessTest` lulus bersama (6 tes, 39 assertion); tes role membedakan peran baca dan pengelola. `SantriLifecycleMvpTest` lulus (4 tes, 20 assertion) setelah jalur generik menolak status `lulus` tanpa record alumni.
- `php -l` untuk delapan berkas yang berubah dan `git diff --check` lulus. Akses langsung semua halaman/resource SIS, seluruh jenis lampiran, dan semua kombinasi tenant/peran belum diaudit menyeluruh.
- Validasi workflow pemilik proses/pilot serta keputusan model pengabdian tetap terbuka. Tidak ada deploy, perubahan DNS, demo publik, atau penggunaan data santri nyata.

## Pembaruan izin cetak Alumni — 20 Desember 2026

- Route cetak syahadah/ijazah semula memeriksa `view_santri`, padahal resource Alumni mengizinkan `view_alumni`/`manage_alumni`. Controller kini memakai izin yang sama dengan resource, sehingga role Alumni yang sah dapat mencetak dan role Santri saja tidak memperoleh akses dokumen alumni.
- `AlumniResourceAccessTest` lulus **4 tes / 22 assertion**. Tes HTTP tenant memverifikasi akses syahadah/ijazah dengan `view_alumni` dan redirect ke dasbor saat hanya memiliki `view_santri`. Redirect tersebut mengikuti penanganan 403 yang sudah ada untuk halaman `/admin/*`.
- `php -l` pada controller, resource page, dan tes serta `git diff --check` lulus. Audit semua resource SIS, semua lampiran, dan seluruh kombinasi tenant/peran tetap terbuka.

## Pembaruan batas ekspor Santri dan EMIS — 20 Desember 2026

- Ekspor CSV per kelas tetap tersedia bagi role `view_santri` dan memakai query tenant aktif. Tes memakai kelas tenant B dengan ID yang berbeda, memastikan ID tersebut tidak dapat dipakai untuk membaca data kelas B melalui tenant A.
- Ekspor EMIS santri menggabungkan NIK/KK dengan status tunggakan. Route kini mewajibkan `manage_santri` sekaligus `view_keuangan` atau `manage_keuangan`; izin dari salah satu domain saja tidak cukup.
- `SantriExportAccessTest` lulus **2 tes / 17 assertion**, termasuk penolakan role baca Santri saja, penolakan role Keuangan saja, dan keberhasilan role dengan kedua izin. Test juga memastikan ekspor kelas tenant A tidak memuat identitas atau nomor wali tenant B.
- `php -l` untuk controller dan test serta `git diff --check` lulus. Matriks akses semua resource SIS/lampiran serta validasi workflow/pilot oleh pemilik proses tetap terbuka.

## Pembaruan izin berkas PPDB — 20 Desember 2026

- Audit langsung menemukan panitia dengan izin `manage_ppdb` dapat membuka resource dokumen, tetapi endpoint file hanya mengizinkan `manage_santri` atau pemilik pendaftaran. Ini membuat pratinjau/unduhan panitia PPDB gagal.
- `PpdbFileController` kini mengizinkan `view_ppdb`/`manage_ppdb` untuk membaca dokumen dan bukti; peserta tetap hanya dapat mengakses berkas pendaftaran sendiri. Izin `manage_santri` saja tidak lagi memberi akses ke file PPDB.
- `PpdbFileSecurityTest` lulus **5 tes / 9 assertion**: akses pemilik, penolakan penyusup, akses viewer/pengelola PPDB, penolakan role Santri saja, URL signed palsu, orphan, dan akses dokumen dari tenant lain.
- `php -l` pada controller dan tes serta `git diff --check` lulus. Audit seluruh resource SIS, seluruh format lampiran, dan semua kombinasi tenant/peran masih terbuka; validasi alur/pilot dan keputusan model pengabdian tetap menunggu pemilik proses.
- Tidak ada deploy, perubahan DNS, demo publik, atau penggunaan data santri nyata.

## Pembaruan otorisasi aksi dan route tagihan PPDB — 20 Desember 2026

- Aksi keputusan calon santri, verifikasi dokumen, verifikasi pembayaran, notifikasi PPDB, dan penilaian esai kini memiliki izin aksi server `manage_ppdb`. Uji langsung membuktikan role `view_ppdb` tidak dapat memasang aksi keputusan calon, verifikasi dokumen, atau konfirmasi pembayaran.
- Audit menemukan `TagihanPpdbResource` sudah didefinisikan dan dipakai oleh profil panel ringkas, tetapi belum terdaftar pada panel tenant umum. Resource kini dimasukkan ke daftar panel umum agar route indeks tagihan tersedia.
- `PpdbMutationActionsAccessTest` lulus **1 tes / 6 assertion**, termasuk pemeriksaan bahwa aksi tidak terpasang dan status calon, dokumen, serta tagihan tidak berubah untuk role baca.
- Otorisasi aksi notifikasi/penilaian dan seluruh matriks role/tenant PPDB belum diuji satu per satu. Audit langsung semua resource SIS dan lampiran juga tetap terbuka; validasi alur/pilot serta keputusan model pengabdian masih menunggu pemilik proses.
- `php -l` pada seluruh berkas PHP yang berubah dan `git diff --check` lulus. Tidak ada deploy, perubahan DNS, demo publik, atau penggunaan data santri nyata.

## Pembaruan otorisasi resource Kelas — 20 Desember 2026

- Audit resource Kelas menemukan hak hapus standar tidak dibatasi eksplisit oleh `KelasResource`, sementara role `view_akademik` boleh membuka daftar. Resource kini membatasi hapus kelas ke `manage_akademik` atau `manage_santri`, sama dengan hak buat/edit.
- Aksi server “Terapkan Template Kesetaraan” kini memakai otorisasi yang sama dengan operasi buat kelas. Role baca tidak dapat memasang aksi itu melalui request Livewire langsung.
- `KelasResourceAccessTest` lulus **2 tes / 9 assertion**: role baca dapat melihat resource tetapi tidak dapat buat/edit/hapus atau memasang aksi template; pengelola akademik dapat mengelola kelas.
- Query kelas tetap memakai query resource dan model tenant yang ada. Tes ini menguji izin kelas, bukan seluruh akses langsung per halaman, lampiran, atau kombinasi tenant/peran; audit luas itu masih terbuka.
- `php -l` pada resource, halaman, dan test serta `git diff --check` lulus. Tidak ada deploy, perubahan DNS, demo publik, atau data santri nyata.

## Pembaruan tes direct action Santri — 20 Desember 2026

- `SantriImportUiTest` kini mencoba memanggil langsung aksi ekspor penuh, kirim kredensial, ubah status, dan mutasi keluar ketika hanya memiliki `view_santri`. Keempat aksi ditolak di sisi server; uji tetap memeriksa visibilitas UI untuk role baca dan pengelola.
- `SantriImportUiTest` lulus **4 tes / 27 assertion**. Ini memperkuat bukti untuk aksi sensitif Santri, tetapi belum membuktikan semua halaman/resource, ekspor per kelas/EMIS, file, atau matriks tenant/peran.
- `php -l` pada test dan `git diff --check` lulus. Validasi workflow/pilot serta keputusan model pengabdian tetap menunggu pemilik proses.

## Pembaruan tes direct action Alumni — 20 Desember 2026

- Tes akses role `view_alumni` kini memanggil langsung server action proses kelulusan dan terbitkan syahadah. Keduanya tidak terpasang untuk role baca; pembatas tidak bergantung pada `visible()`.
- `AlumniResourceAccessTest` lulus **4 tes / 24 assertion**, mencakup izin resource, dua action langsung, serta akses route cetak syahadah/ijazah. Pengelola Alumni tetap dapat melihat action pengelolaan.
- Akses semua halaman/resource dan matriks tenant/peran tetap belum diaudit menyeluruh. Validasi workflow/pilot dan keputusan model pengabdian tetap memerlukan pemilik proses.

## Pembaruan akses route Penempatan Kelas — 20 Desember 2026

- Route indeks Penempatan Kelas diuji lewat host tenant. Role `view_santri` yang membuka URL secara langsung dialihkan kembali ke dasbor; role `manage_santri` mendapat halaman 200.
- `PenempatanKelasResourceAccessTest` lulus **2 tes / 7 assertion**. Akses resource dan route sesuai keputusan lokal bahwa penempatan hanya dikelola oleh pengelola Santri.
- Uji ini belum mencakup direct record lintas tenant atau seluruh kombinasi role/halaman; audit penuh SIS dan lampiran tetap terbuka.

## Pembaruan isolasi data Penempatan Kelas — 20 Desember 2026

- `KesantrianTest` kini menguji query `PenempatanKelas` beserta relasi santri dan kelas pada dua tenant. Masing-masing tenant hanya mendapat satu penempatan dan relasi yang dimiliki tenantnya sendiri.
- Tes terarah `test_penempatan_tenant_a_tidak_terlihat_di_tenant_b` lulus **1 tes / 6 assertion** menggunakan database tenant uji.
- Bukti ini memperluas pemeriksaan isolasi query ke data penempatan kelas. Ini belum mengaudit semua halaman/resource SIS, direct record lintas tenant pada setiap resource, seluruh lampiran, atau seluruh kombinasi role/tenant.
- Keputusan model pengabdian santri serta validasi alur oleh pemilik proses/pilot tetap terbuka. Tidak ada deploy, DNS, demo publik, atau penggunaan data santri nyata.

## Pembaruan akses halaman Santri — 20 Desember 2026

- Tes HTTP langsung untuk resource Santri menemukan halaman detail mengembalikan 500 karena infolist memakai namespace `Filament\Infolists\Components\Section` yang tidak ada pada dependensi terpasang. Resource kini memakai `Filament\Schemas\Components\Section`, sesuai schema infolist.
- Role `view_santri` dapat membuka daftar dan detail, tetapi tidak dapat membuka route create/edit secara langsung. Role `manage_santri` dapat membuka create/edit.
- `SantriResourceAccessTest` lulus **2 tes / 20 assertion**. Tes ini memperbaiki dan menutup satu jalur 500 yang teramati; audit semua halaman/resource SIS, lampiran, dan matriks tenant/peran tetap belum selesai.
- Tidak ada deploy, DNS, demo publik, atau penggunaan data santri nyata.

## Pembaruan route Kelas dan Alumni — 20 Desember 2026

- `KelasResourceAccessTest` menguji akses HTTP langsung: role baca Akademik dapat membuka daftar Kelas tetapi ditolak dari create/edit; pengelola dapat membuka create/edit. Tes lulus **2 tes / 21 assertion**.
- `AlumniResourceAccessTest` menguji daftar dan edit Alumni secara langsung: role `view_alumni` dapat membaca daftar tetapi ditolak dari edit, sedangkan pengelola dapat membuka edit. Tes beserta aksi kelulusan/syahadah dan route cetak lulus **4 tes / 31 assertion**.
- Tes ini memverifikasi route yang diuji dan bukan seluruh resource SIS, lampiran, atau kombinasi tenant/peran. Keputusan model pengabdian serta validasi alur oleh pemilik proses/pilot tetap terbuka.

## Pembaruan route inti PPDB — 20 Desember 2026

- `PpdbMutationActionsAccessTest` kini membuka route daftar Calon Santri, dokumen calon, dan tagihan langsung pada host tenant sebagai role `view_ppdb`.
- Ketiga route merespons HTTP 200; suite lulus **1 tes / 12 assertion**, termasuk bukti bahwa role baca tidak dapat menjalankan aksi mutasi luluskan calon, verifikasi dokumen, atau konfirmasi pembayaran.
- Pemeriksaan ini memastikan route indeks inti tersedia bagi role baca PPDB. Audit route/aksi lain di PPDB dan seluruh resource SIS belum selesai.

## Pembaruan route create Penempatan Kelas — 20 Desember 2026

- `PenempatanKelasResourceAccessTest` kini menguji daftar dan form create secara langsung. Role baca Santri ditolak dari kedua route; role `manage_santri` dapat membuka keduanya.
- Suite lulus **2 tes / 14 assertion**. Form create juga berhasil dirender dengan database tenant uji.
- Pemeriksaan ini melengkapi cakupan route Penempatan Kelas yang diuji; audit seluruh resource, lampiran, dan matriks role/tenant belum selesai.

## Pembaruan aksi hapus Kelas — 20 Desember 2026

- `KelasResourceAccessTest` kini memanggil langsung aksi hapus tabel sebagai role `view_akademik`; server tidak memasang aksi tersebut. Aksi template kesetaraan untuk role baca tetap ditolak.
- Suite lulus **2 tes / 22 assertion**, termasuk route daftar/create/edit Kelas dan akses pengelola.
- Pemeriksaan ini mencakup aksi hapus dan template yang diuji, bukan setiap aksi/resource Akademik atau seluruh matriks role/tenant.

## Pembaruan audit route SIS dan lampiran — 21 Desember 2026

- Uji route langsung kini mencakup resource SIS P0 yang terdaftar di panel tenant: PPDB (Calon Santri, Dokumen, Tagihan, Gelombang, Hasil Ujian, Paket Soal, Attempt, dan Laporan), Santri, Kelas, Penempatan Kelas, serta Alumni. Role baca hanya dapat membuka halaman baca yang diizinkan; role pengelola dapat membuka formulir yang tersedia. Aksi mutasi yang dicakup tes sebelumnya tetap memerlukan izin server.
- `JadwalUjianResource` dan `SoalUjianResource` ada sebagai class tetapi tidak didaftarkan di panel tenant aktif. Jadwal dikelola melalui halaman khusus `/ppdb-panitia/jadwal-ujian` dalam route group `can:manage_ppdb`; `PpdbPanitiaModulTest` sudah menguji akses ditolak tanpa izin, akses halaman, dan penyimpanan jadwal. Resource soal lama tidak dihitung sebagai halaman SIS aktif; pemakaian ulangnya perlu keputusan scope.
- `PpdbMutationActionsAccessTest` penuh lulus **6 tes / 112 assertion**. `PpdbFileSecurityTest` penuh lulus **6 tes / 10 assertion**, termasuk dokumen dan bukti tagihan tenant lain yang ditolak. `PrivasiFotoPutriPortalTest` penuh lulus **13 tes / 52 assertion** (sekitar 24m 52s), termasuk path enrollment, handwriting, mutasi, dokumen, dan disiplin yang ada pada disk tenant B tanpa record tenant B.
- Bukti ini memakai tenant/database sintetis dan membuktikan URL signed PPDB tenant A bekerja pada tenant A tetapi ditolak pada host tenant B. Seluruh kombinasi role belum dicakup. Validasi transisi, peran persetujuan, koreksi, dan pengecualian oleh pemilik proses/pilot tetap terbuka.
- `php -l` pada berkas tes yang berubah dan `git diff --check` lulus. Tidak ada deploy, perubahan DNS, demo publik, atau data santri nyata.

## Pembaruan replay URL signed PPDB lintas tenant — 21 Desember 2026

- `PpdbFileSecurityTest::test_signed_doc_valid_tenant_a_tidak_dapat_dipakai_di_tenant_b` membuat URL signed sah pada host tenant A, membuktikan unduhan pada host A berhasil, lalu mengubah host menjadi tenant B dan memastikan server menolak request dengan HTTP 403.
- Tes terarah lulus **1 tes / 2 assertion** melalui `scripts/test-local.ps1`; wrapper berakhir dengan exit code 0 dan membersihkan database uji. Bukti ini menutup pemeriksaan replay signed URL yang sebelumnya terbuka; matriks seluruh role × tenant tetap belum lengkap.
- Tidak memakai data santri nyata dan tidak melakukan deploy, perubahan DNS, atau pembukaan demo publik.

## Pembaruan integritas status awal dan import Alumni — 21 Desember 2026

- Audit menemukan jalur `SantriService::create()` dapat menerima `status=lulus` tanpa menjalankan proses pembentukan Alumni. Sekarang layanan menolak status awal di luar `aktif`, `cuti`, `keluar`, dan `dikeluarkan`; kelulusan tetap harus melalui alur resmi yang mengikat status, riwayat, dan Alumni secara atomik.
- `SantriImportService` tidak lagi menerima `lulus`. Nilai legacy `Alumni` yang dinormalisasi menjadi `lulus` sekarang masuk laporan validasi gagal dan tidak membuat rekam Santri tanpa Alumni.
- Tes regresi lifecycle dan import lulus **2 tes / 10 assertion** melalui `scripts/test-local.ps1` dengan exit code 0. Fixture import juga dipindah dari `RefreshDatabase` ke database tenant uji bersama supaya tidak mencoba `CREATE DATABASE` di dalam transaksi PostgreSQL.
- Perubahan ini memperkuat SIS-04. Audit seluruh kombinasi role × tenant, validasi persetujuan oleh pemilik proses/pilot, dan keputusan model pengabdian tetap terbuka. Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## Pembaruan riset pola SIS dan santri non-mukim — 21 Desember 2026

- Dokumentasi resmi [Frappe Education Student Applicant](https://docs.frappe.io/education/student-applicant) memisahkan status aplikasi Applied/Approved/Rejected dari proses Enroll yang membentuk Student dan melanjutkan ke Program Enrollment. [Program Enrollment](https://docs.frappe.io/education/program-enrollment) adalah rekam terpisah per program/periode. Ini mendukung batas PPDB → Kesantrian → Akademik; mekanisme lokal tetap perlu mendukung retry idempoten dan koreksi tanpa menghapus master santri.
- [OpenEMIS Core Features v3.90.0](https://www.openemis.org/wp-content/uploads/2023/07/OpenEMIS_Core_Features_en.pdf) dan dokumentasi resminya menunjukkan alur pencarian kemungkinan record sebelum menambah siswa, pengaitan wali, serta lifecycle transfer/withdrawal. Panduan [transfer antar-institusi](https://support.openemis.org/core/en/transferring-students/) memakai status pending dan persetujuan penerima. Karena Pesantren.online memisahkan data per tenant, contoh itu menjadi bahan untuk kontrak mutasi/handoff; bukan izin berbagi record lintas tenant secara langsung.
- Artikel [Kemenag Kota Malang, 6 Februari 2026](https://kemenag.malangkota.go.id/berita/pemutakhiran-data-emis-jadi-fondasi-penguatan-program-pesantren-ramah-anak) menyampaikan konteks program Pesantren Ramah Anak bahwa santri yang tidak bermukim tetap perlu terdata sebagai santri. Ini pernyataan kontekstual pada kegiatan/pilot tersebut, bukan aturan universal untuk semua pesantren. Implikasi discovery: tanyakan cakupan santri non-mukim dan pisahkan status keanggotaan Santri dari okupansi/penempatan Asrama.
- Catatan ini tidak menambah scope implementasi secara otomatis. Keputusan cakupan non-mukim, model pengabdian, dan workflow persetujuan tetap perlu pemilik proses/pilot; tidak ada klaim integrasi EMIS otomatis atau kesesuaian universal dari sumber pembanding.

## Pembaruan route record SIS lintas tenant — 21 Desember 2026

- `SantriExportAccessTest::test_direct_sis_record_routes_reject_other_tenants_record_ids` memakai pengelola tenant A yang memiliki izin Santri, Akademik, dan Alumni. Route detail Santri, edit Kelas, dan edit Alumni masing-masing diminta dengan ID rekam sintetis tenant B; ketiganya mengembalikan HTTP 404.
- Suite penuh `SantriExportAccessTest` lulus **3 tes / 23 assertion** melalui `scripts/test-local.ps1`; wrapper selesai dengan exit code 0 dan membersihkan database uji. Suite juga mencakup ekspor kelas tenant-scoped dan gabungan izin ekspor EMIS.
- Bukti ini menambah pemeriksaan route record untuk tiga resource SIS. Ini bukan audit menyeluruh seluruh kombinasi role × tenant, resource, atau lampiran; keputusan workflow, model pengabdian, dan validasi pemilik proses/pilot tetap terbuka.
- Pemeriksaan PHP lint dan `git diff --check` lulus. Tes hanya memakai tenant dan data sintetis; tidak ada deploy, perubahan DNS, demo publik, atau data santri nyata.

## Keputusan pemilik produk tentang SIS — 21 Desember 2026

- Santri non-mukim tetap masuk master SIS. Implementasi lokal sudah memiliki penanda `santri.is_mukim`; okupansi berada pada histori/record `PenempatanAsrama`, jadi informasi ini tidak dijadikan status keanggotaan.
- Pengabdian adalah masa tugas layanan di pondok yang biasanya satu tahun, bukan masa mengikuti pembelajaran akademik. Contoh tugas yang disebut pemilik produk: pengajar, pengurus, dan pengasuh; sebagian pondok dapat merotasi penugasan. Model `PengurusSantri` tetap khusus jabatan/qism; `PenugasanPengabdianSantri` menyediakan rekam umum berulang tanpa periode/frekuensi rotasi baku. Status utama hanya `aktif`, `cuti`, `lulus`, `keluar`, dan `dikeluarkan`; penyelesaian tugas tidak mengubah status utama otomatis. Approval penugasan dan aturan akhir periode tetap menunggu kebijakan lembaga.
- Superadmin pada tiap lembaga menentukan kewenangan persetujuan status, koreksi, dan pembatalan sesuai aturan pondok. Implementasi approval status per transisi yang dijelaskan pada bagian terbaru sudah tersedia; alur koreksi/pembatalan setelah keputusan diterapkan masih menjadi backlog.
- Keputusan produk ini menutup pertanyaan discovery tentang cakupan non-mukim dan siapa yang mengatur kewenangan. Model minimum penugasan pengabdian sudah tersedia; aturan approval penugasan dan koreksi status yang sudah disetujui masih memerlukan rincian. Ini tidak menyatakan seluruh penerimaan MVP sudah lulus.

## Pembaruan akses langsung record PPDB lintas tenant — 21 Desember 2026

- `PpdbResourceTest::test_direct_calon_santri_edit_route_rejects_another_tenants_record_id` meminta route Edit dengan ID CalonSantri tenant B menggunakan pengelola PPDB tenant A; response menolak request dengan HTTP 404.
- Suite `PpdbResourceTest` lulus **5 tes / 26 assertion** melalui `scripts/test-local.ps1`, wrapper exit code 0 dan membersihkan role database test.
- Ini menambah satu bukti route langsung untuk record PPDB. Audit keseluruhan role × tenant tetap belum lengkap; tidak ada data santri nyata atau deploy.

## Implementasi workflow perubahan status santri — 21 Desember 2026 — SIS-02/SIS-04/WFL-01/TEN-01

- Penambahan model permintaan status menyimpan status asal/tujuan, alasan, tanggal, pengusul, dan data kelulusan/mutasi. Permintaan terikat tenant dan memakai mesin approval yang sudah ada; status master dan riwayat tetap sama selama menunggu.
- Superadmin/pengelola approval tenant dapat mengatur role penyetuju untuk tiap transisi yang valid. Layanan memerlukan aturan aktif yang cocok persis dengan kode transisi; jika tidak ada, permintaan gagal tertutup. Role penyetuju lintas tenant dan pengusul sendiri tidak dapat memutus permintaan.
- Setelah disetujui, layanan mengunci permintaan dan rekam Santri, memeriksa status asal, lalu menulis perubahan status, riwayat, catatan Alumni bila lulus, dan penutupan penempatan kelas dalam satu transaksi. Status yang sudah berubah menyebabkan permintaan ditolak otomatis.
- Jalur pengajuan, approval, penolakan, dan pembatalan mengunci Santri → permintaan → record approval dalam urutan yang sama untuk menghindari deadlock saat tindakan serentak.
- UI Santri memakai aksi permintaan, bukan edit status langsung. Keputusan mutasi keluar menunggu approval; lampiran dan penempatan baru diterapkan pada persetujuan. Pembatalan permintaan yang masih menunggu saat ini dibatasi pada pemohon atau pengelola approval tenant.
- `KelulusanService::prosesLulus()` kini menjadi pengaju approval untuk keputusan akademik final. Metode layanan legacy langsung yang dapat mengubah status telah ditutup, dan model Santri menolak update status langsung melalui Eloquent.
- Santri pengabdian belum menjadi status atau model penugasan. Keterangan pemilik produk—umumnya satu tahun, tugas pelayanan seperti pengajar/pengurus/pengasuh, tanpa pembelajaran akademik—sudah dicatat; penempatan tugas, perpanjangan, akhir masa tugas, dan status sesudahnya tetap perlu keputusan.
- `SantriLifecycleMvpTest` penuh lulus **9 tes / 50 assertion**, termasuk pemanggilan service langsung oleh penyetuju tenant B terhadap approval tenant A yang ditolak dan tidak mengubah status Santri maupun approval. Wrapper `scripts/test-local.ps1` berakhir dengan exit code 0 dan membersihkan role/database uji.
- Koreksi atau pembatalan setelah status disetujui belum diimplementasikan. Bukti ini menguji satu lintasan approval lintas tenant, bukan validasi matriks role × tenant penuh; uji visual UI juga belum dilakukan.

## Verifikasi fitur jabatan pengurus dan PWA Pengabdian — 21 Desember 2026

- `PengurusSantri` menyimpan jabatan/qism, label, periode, dan flag aktif serta dipakai sebagai gerbang akses App Santri pengurus. `Wp21PengurusSantriTest` memastikan penugasan aktif boleh masuk, sedangkan periode lewat/nonaktif ditolak; fitur ini belum menjadi rekam umum pengabdian pengajar/pengasuh.
- Sebagian pondok dapat merotasi penugasan. Rancangan umum perlu mendukung beberapa rekam berperiode pada satu Santri, tanpa mengunci masa satu tahun atau membatasi jumlah penugasan. Keputusan frekuensi/urutan, status utama setelah tugas berakhir, dan approval untuk perubahan penugasan masih terbuka.
- `Wp21PengurusSantriTest` lulus **5 tes / 10 assertion** dan `PengabdianModulTest` lulus **3 tes / 36 assertion** melalui `scripts/test-local.ps1`. Fixture tes memakai subdomain platform sintetis `*.pesantren.online`, sesuai guard domain; tidak ada perubahan middleware aplikasi.
- Tes ini memverifikasi route/fitur yang disebut, bukan siklus pengabdian umum yang belum dibangun. Tidak ada data santri nyata, deploy, DNS, atau demo publik.

## Implementasi model penugasan pengabdian — 21 Desember 2026 — SIS-01/WFL-01/TEN-01

- Menambahkan tabel dan model `PenugasanPengabdianSantri`, relasi dari `Santri`, serta resource Filament tenant untuk daftar, tambah, dan ubah penugasan. Kolom tugas/peran dan unit berupa teks fleksibel agar tidak menetapkan taksonomi atau pola rotasi yang belum disepakati.
- Satu Santri dapat memiliki beberapa rekam dengan tanggal mulai/selesai, flag aktif per penugasan, dan pembuat/pengubah. Tanggal selesai tidak boleh mendahului tanggal mulai. Akhir periode atau perubahan flag penugasan tidak mengubah status utama Santri.
- Semua query dibatasi tenant. Simpanan mensyaratkan tenant aktif dan Santri dalam tenant aktif; pengguna dengan `view_santri` dapat melihat, sedangkan `manage_santri` dapat membuat/mengubah. UI tidak menyediakan hard delete.
- `PenugasanPengabdianSantriTest` penuh lulus **6 tes / 34 assertion**, mencakup beberapa periode rotasi, tanggal invalid, batas tenant, izin lihat/kelola, render route, submit form create/edit melalui Livewire, larangan hard delete, serta route edit langsung dengan ID penugasan tenant lain yang ditolak HTTP 404.
- Kebijakan approval/perubahan, pembimbing, penutupan/perpanjangan penugasan, pemetaan jabatan/qism lama, dan pilihan status setelah pengabdian masih terbuka. Tidak ada deploy, DNS, demo publik, atau data santri nyata.

## Regresi lintas alur PPDB dan SIS — 21 Desember 2026

- Suite gabungan `PpdbReregistrationServiceTest`, `SantriLifecycleMvpTest`, dan `SantriExportAccessTest` lulus **20 tes / 95 assertion** melalui `scripts/test-local.ps1`.
- Cakupan yang diuji meliputi handoff PPDB→Santri, approval dan transaksi status/alumni, serta ekspor dan isolasi tenant. Ini bukan validasi seluruh matriks role × tenant atau persetujuan workflow/pilot.
- Tes memakai data sintetis dan database test khusus; tidak ada deploy, DNS, demo publik, atau data santri nyata.

## Verifikasi aksi import Santri dan fixture modul — 21 Desember 2026 — SIS-01/TEN-01

- `SantriImportUiTest` kini memeriksa bahwa role `view_santri` tidak melihat atau dapat memasang aksi import maupun unduh template melalui panggilan Livewire langsung. Tidak ada rekam Santri yang dibuat oleh percobaan tersebut.
- Fixture `ImportTemplateDownloadTest` kini menyiapkan registry pusat dan aktivasi modul Kesehatan untuk tenant sintetis; ini membuat tes template dan modal Obat berjalan pada kondisi yang benar-benar memenuhi gerbang modul.
- `SantriImportUiTest`, `ImportTemplateDownloadTest`, dan `AsramaImportUiTest` lulus bersama: **9 tes / 46 assertion**, wrapper `scripts/test-local.ps1` exit code 0. PHP lint kedua tes serta `git diff --check` juga lulus.
- Hasil ini membuktikan akses import Santri yang diuji, bukan semua import/resource atau kombinasi peran × tenant. Keputusan bootstrap status awal nonaktif, validasi workflow/pilot, dan pemeriksaan menyeluruh tetap terbuka. Tidak ada deploy, DNS, demo publik, atau data santri nyata.
