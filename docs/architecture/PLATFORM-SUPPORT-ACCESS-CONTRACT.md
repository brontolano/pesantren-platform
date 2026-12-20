# Kontrak akses dukungan tenant

Status: baseline diagnostik dan policy tiket per tenant, 19 Desember 2026  
Persyaratan terkait: `SUP-02`, `SUP-03`, `SUP-04`, `ISO-01`

## Prinsip desain

Tidak ada satu daftar data atau durasi JIT universal yang ditentukan untuk semua produk SaaS, PaaS, dan IaaS. Baseline ini mengambil kontrol yang berulang pada praktik penyedia cloud: least privilege, alasan bisnis terkait kasus, akses sementara, pembatasan peran/sumber daya, audit, dan persetujuan tenant sebelum staf penyedia membuka konten tenant. Ini adalah keputusan desain produk, bukan klaim sertifikasi atau kepatuhan.

- [NIST SP 800-53 Rev. 5, AC-6](https://nvlpubs.nist.gov/nistpubs/SpecialPublications/NIST.SP.800-53r5.pdf) menetapkan least privilege untuk akses yang diperlukan bagi tugas.
- [Google Cloud Privileged Access Management](https://docs.cloud.google.com/docs/security/privileged-access-management) menerapkan alasan, peran, akses sementara, pencatatan, dan persetujuan berlapis untuk akses istimewa.
- [Google Cloud Access Approval](https://docs.cloud.google.com/assured-workloads/access-approval/docs/overview) memberi kontrol persetujuan pelanggan atas akses personel Google ke Customer Data, beserta riwayat permintaan.
- [Microsoft service engineer access control](https://learn.microsoft.com/en-us/compliance/assurance/assurance-microsoft-365-service-engineer-access-control) mengikat permintaan pada kasus, sumber daya, peran, justifikasi, masa akses, persetujuan internal, dan bila Customer Lockbox dipakai, persetujuan admin tenant.
- [AWS operator access](https://aws.amazon.com/trust-center/operator-access/) menyatakan staf support tidak memiliki akses ke data pelanggan; peran khusus untuk support terdokumentasi, dapat dinonaktifkan pelanggan, dan dicatat.

## Scope JIT yang disetujui

Superadmin dapat mengaktifkan sendiri grant diagnostik untuk satu tenant jika memilih tiket tenant berstatus terbuka/menunggu, menulis alasan teknis, dan mengautentikasi ulang dengan kata sandi saat ini. Bukti step-up berlaku lima menit. Grant hanya baca, satu grant aktif per operator dan sesi browser, maksimal 30 menit, dapat diakhiri operator, dan berakhir saat batas waktu atau tiket tidak lagi memenuhi syarat. DB hanya menyimpan HMAC ID sesi, bukan ID sesi mentah. Grant ini tidak memberi izin lintas panel yang sebelumnya tidak dimiliki operator.

Grant `diagnostics_read_only` hanya boleh menampilkan:

- identitas operasional tenant berupa ID, nama tampilan, dan status;
- nama domain tenant, jenis/verifikasi domain, status DNS/HTTPS, masa berlaku sertifikat, dan waktu pemeriksaan terakhir;
- kuota, total ukuran media/disk/database, persentase pemakaian, sumber, dan waktu ukur; tanpa daftar file, path, atau isi;
- jumlah delivery 30 hari menurut kanal dan status, serta waktu terakhir; tanpa ID penerima, alamat tujuan, atau isi pesan;
- jumlah tiket per status dan jumlah insiden aktif; tanpa ringkasan, percakapan, balasan, catatan internal, atau lampiran;
- nama modul aktif dan waktu aktivasi;
- status antrean hanya jika kelak tersedia sumber ukur agregat per tenant. Saat ini status antrean harus tetap “Belum ada data”.

Alasan, token sesi, password, kode MFA/recovery, API key, secret, private key, cookie, alamat IP, dan payload mentah tidak boleh dimasukkan ke metadata audit. Alasan grant terenkripsi dan tidak dikirim ke audit event.

## Dilarang pada grant diagnostik

Grant diagnostik tidak membuka atau mengekspor data santri, pegawai, wali, kontak, kesehatan, konseling, keuangan, maupun data pribadi lainnya; konten file/upload/backup; isi tiket atau percakapan; penerima atau isi notifikasi; isi antrean dan log mentah; prompt, jawaban, atau knowledge AI tenant; konfigurasi rahasia; dan kredensial. Alasan akses tidak boleh berisi data pribadi atau rahasia.

## Akses konten tenant

Keputusan baseline pemilik produk (19 Desember 2026): policy akses dukungan dapat dipilih menurut kelas data dan kontrak/klasifikasi tenant. Gunakan pemisahan berikut sebagai baseline SaaS/PaaS/IaaS, bukan klaim sertifikasi atau kewajiban hukum universal:

| Mode policy | Batas yang direkomendasikan |
|---|---|
| `case_assigned_audited` | Baseline untuk uraian/lampiran yang tenant kirim dan riwayat percakapan terkait: hanya petugas platform yang ditugaskan ke kasus itu; hak baca konten tenant, alasan terkait tiket, grant konten terpisah maksimal 30 menit dan terikat sesi browser, autentikasi ulang dengan kata sandi saat ini, dan audit setiap baca/unduh. Balasan operator adalah aksi terpisah pada tiket pusat. Policy ini tidak membuka kasus lain atau data operasional tenant di luar tiket. |
| `tenant_approval_required` | Tenant dapat mewajibkan persetujuan eksplisit admin untuk membuka kasus atau lampiran tertentu. Grant tetap terikat pada operator, tenant, tiket/objek, tindakan baca, dan waktu. Gunakan sebagai policy kontrak untuk tenant/kelas data yang memerlukan kontrol pelanggan lebih ketat. |
| `tenant_data_approval_required` | Default-deny untuk data operasional tenant di luar tiket yang tenant kirim sendiri, misalnya rekam modul, dokumen, cadangan, prompt/knowledge AI, atau log mentah. Perlu persetujuan admin tenant per cakupan objek dan grant terpisah. |
| `emergency_break_glass` | Tetap nonaktif. Pengaktifan di masa depan memerlukan keputusan pemilik produk/legal dan SOP: nomor insiden, alasan, persetujuan petugas kedua yang bukan pemohon, batas waktu lebih pendek, notifikasi tenant, dan audit yang dapat ditinjau. |
| `legacy_superadmin` | Menggambarkan perilaku saat ini untuk perencanaan transisi saja; bukan mode target dan tidak boleh dipilih untuk tenant baru. |

Policy dipilih di tingkat tenant/kontrak dan ditegakkan server-side. Metadata antrean serta diagnostik `diagnostics_read_only` tetap terpisah. Mode konten tidak boleh otomatis memberi hak ekspor, perubahan data, impersonasi, atau akses AI/tenant lain. Download lampiran adalah aksi terpisah yang dicatat; tenant dengan policy lebih ketat dapat mewajibkan persetujuan per lampiran. Batas berikut berlaku pada semua mode:

1. Batasi operator pada petugas yang ditugaskan, ticket/objek tertentu, dan tindakan minimum; tolak scope umum seperti “semua data tenant”.
2. Wajibkan alasan dukungan yang tidak memuat data pribadi/rahasia, autentikasi ulang dengan kata sandi saat ini untuk grant konten, dan grant baca-saja paling lama 30 menit.
3. Hormati policy kontrak tenant. Jika mode memerlukan persetujuan, jangan kirim konten sampai persetujuan admin tenant untuk kasus/objek spesifik tersedia dan masih berlaku.
4. Catat pemohon, pemberi persetujuan bila ada, operator, tenant, tiket/objek, mulai/akhir, dan tindakan tanpa menyalin isi data. Alasan disimpan terenkripsi pada grant dan tidak disalin sebagai plaintext ke metadata audit. Sediakan pencabutan segera dan hentikan grant saat tiket ditutup.
5. Tetapkan retensi audit, pemberitahuan tenant, dan SOP darurat sebelum membuka akses konten di produksi.

Desain mengikuti pola yang berulang pada dokumentasi AWS, Google Cloud, dan Microsoft: akses tanpa hak berdiri, scope minimum berbasis kasus, justifikasi, waktu terbatas, persetujuan pelanggan untuk konten yang memerlukan kontrol ekstra, dan jejak audit. Model `case_assigned_audited` mengakui konteks bahwa tenant sendiri mengirim data untuk kasus dukungan; policy kontrak dapat menaikkan kontrol menjadi persetujuan tenant. Ini keputusan produk yang fleksibel, bukan klaim bahwa semua penyedia atau standar mewajibkan satu mode yang sama. Jangan menganggap grant diagnostik saat ini sebagai izin konten.

## Keadaan implementasi

`PlatformSupportAccessService` menyediakan scope tetap `diagnostics_read_only` dan `ticket_content_read_only`, serta membaca policy isi tiket dari metadata pusat tenant. Tenant lama dan tenant baru memakai `case_assigned_audited` kecuali kebijakan kontraknya diubah lewat editor mitra pusat. Perubahan profil tenant melewati step-up; perubahan policy mengakhiri grant konten aktif pada tenant tersebut dan mencatat pencabutan. Nilai tidak dikenal diperlakukan sebagai `tenant_approval_required` (fail-closed). Policy persetujuan saat ini menolak grant dan tidak menampilkan konten sampai consent flow admin tenant tersedia; aplikasi belum mendukung approval per kasus atau per lampiran. Event aktivasi, tampilan diagnostik, dan pengakhiran mencatat kode scope. Halaman diagnostik hanya mengirim metrik pada allowlist.

Route Theme 1 `/platform/support-desk` mengirim metadata antrean saja; pencarian antrean tidak lagi memakai subjek. Detail uraian/balasan/catatan/lampiran hanya dikirim bila operator yang ditugaskan memiliki grant `ticket_content_read_only` aktif untuk tiket yang sama. Grant terikat pada satu operator, sesi browser, tenant, dan tiket; meminta alasan dan step-up dengan kata sandi saat ini; berlaku maksimal 30 menit, dapat diakhiri dari shell, dan berakhir saat tiket ditutup atau penugasan berubah. ID sesi hanya disimpan sebagai HMAC; sesi browser lain tidak dapat memakai grant tersebut. Membuka halaman dari sesi lain tidak mengakhiri grant yang masih sah. Aktivasi baru dari sesi lain dapat mengganti grant lama setelah step-up dan setelah tiket target lolos validasi server; permintaan dengan tiket tidak valid tidak mencabut grant lama. Grant ini hanya membuka konten tiket dan tidak memberi hak mengubah data operasional tenant. Aksi reply adalah mutasi terpisah pada percakapan dukungan milik platform, dibatasi ke tiket yang sama, dan diaudit tanpa menyalin isi balasan. Endpoint reply dan unduhan lampiran memvalidasi ulang grant di server. Ringkasan Dashboard/TenantDetail tidak memuat subjek atau model tiket. Bridge Filament `SupportDesk` tidak didaftarkan pada panel pusat; halaman itu ditemukan oleh panel tenant, tetapi `canAccess()` mensyaratkan panel `admin`, sehingga tenant ditolak. Bila bridge kelak dibuka pada panel pusat, ia wajib memakai guard konten dan kebijakan aksi yang sama. Event `support_access.ticket_content_viewed`/`support_access.ticket_content_used` serta event support mencatat ID dan tindakan tanpa isi; unduhan yang lolos otorisasi dicatat `support.attachment.downloaded`. Alasan grant tersimpan terenkripsi pada baris grant; metadata audit hanya merujuk grant dan tindakan, tanpa alasan plaintext. Perubahan tiket dan balasan diaudit dalam transaksi pusat. Gagal menulis audit menghentikan response yang memuat konten atau membatalkan mutasi tiket.

Kasus pusat/tamu dengan `tenant_id = null` tetap hanya menampilkan metadata sampai grant yang terikat pada tiket tanpa tenant tersedia; UI menyebut batas tersebut secara eksplisit.

Pemilik memilih baseline Q10 di atas dan meminta policy fleksibel menurut standar SaaS/PaaS/IaaS. `case_assigned_audited` menjadi default; editor mitra pusat dapat menetapkan `tenant_approval_required`, yang saat ini memblokir isi tiket sepenuhnya sampai consent flow admin tenant tersedia. Approval per kasus/lampiran, notifikasi tenant, dan akses data di luar tiket belum tersedia. Jangan menganggap grant diagnostik sebagai izin konten, jangan mengklaim consent flow aktif, dan jangan mengklaim semua variasi kontrak telah dikonfigurasi.

Source-only; belum diverifikasi melalui test, build, atau runtime.
