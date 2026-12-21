# Kontrak autentikasi operator platform

Status: kebijakan operator pusat password-only, source-only

Cakupan: login pusat `/platform/login` dan permukaan operator `/platform`  
Persyaratan terkait: `ISO-01`, `TEN-04`

## Keadaan saat ini

- Semua akun operator pusat (`tenant_id = null`), baik yang sudah terdaftar maupun yang baru dibuat, masuk ke `/platform` memakai email dan kata sandi. Panel pusat tidak mendaftarkan provider MFA dan tidak mewajibkan TOTP, OTP email, atau recovery code. Kelas autentikasi faktor lama masih ada di source, tetapi tidak didaftarkan oleh panel aktif.
- Pemulihan kata sandi lewat tautan email aktif melalui `passwordReset()` Filament dan broker Laravel `users`. Token memakai tabel `password_reset_tokens`, berlaku 60 menit, dan permintaan token dibatasi satu kali per 60 detik. Halaman permintaan dan penggantian kata sandi memeriksa akses ke panel pusat, sehingga akun tenant tidak dapat memakai alur reset panel pusat. Pengiriman email aktual belum diverifikasi di runtime.
- Aksi sensitif meminta kata sandi saat ini sebagai step-up. Bukti terikat pada operator, sesi, dan sidik jari HMAC kata sandi, berlaku 5 menit, serta gugur setelah perubahan kata sandi. Percobaan dibatasi lima kali per menit per operator dan alamat IP; akses baru diberikan setelah event keberhasilan dicatat ke audit.
- Provider WebAuthn/passkey dan pemulihan berbasis recovery code belum diterapkan atau disetujui sebagai kebijakan login operator pusat.
- Gerbang server pada rute Theme 1 `/platform` mencakup perubahan user/peran, tenant dan domain, provisioning tenant, grant JIT, pencabutan sesi operator, aktivasi modul, penerimaan/penolakan/resend pendaftaran, lifecycle broadcast/pemeliharaan, ekspor audit, pengumuman insiden, konfigurasi/health provider AI, approval/revoke knowledge, lifecycle publikasi artikel pusat, serta konfigurasi media. Otorisasi aplikasi yang ada tetap berlaku; step-up tidak menggantikan RBAC. Aksi yang ditahan tidak dieksekusi otomatis setelah verifikasi dan harus dikirim ulang oleh operator.
- `AdminPanelProvider` memakai path `/platform` dan mengaktifkan login, reset kata sandi, profil, serta verifikasi perubahan email. `PlatformEditProfile` memakai validasi kata sandi saat ini bawaan Filament ketika email atau kata sandi berubah, lalu mencatat perubahan kredensial tanpa nilai email/kata sandi. Ini verifikasi pada request profil yang sama; bukan bukti step-up lima menit.
- Batas idle 30 menit, absolut 8 jam, pemeriksaan revoke, dan registry sesi kini berjalan pada route `/platform/*` serta endpoint Livewire update/upload di host pusat untuk akun pusat. Aksi Filament Livewire sebelumnya lolos dari pemeriksaan karena middleware hanya mencocokkan path `/platform`; route publik lain tetap di luar cakupan middleware sesi operator. Host tenant tidak memakai kebijakan sesi operator pusat. Runtime dan perilaku request Livewire belum diuji.
- Akses JIT tetap menjadi grant terpisah: aktivasi mandiri superadmin dengan tiket dan alasan wajib, scope `diagnostics_read_only`, satu tenant, sesi browser yang terikat via HMAC ID sesi, dan masa berlaku maksimal 30 menit. Isi tiket, pesan, lampiran, file, data pribadi tenant, log mentah, konten AI tenant, dan rahasia berada di luar scope diagnostik.
- Isi, balasan, dan lampiran tiket pada `/platform/support-desk` memakai grant `ticket_content_read_only` terpisah dari grant diagnostik. Metadata antrean tidak memuat subjek; detail, balasan, dan lampiran hanya dikirim kepada petugas yang ditugaskan dengan grant satu tiket/sesi browser, alasan, step-up kata sandi saat ini, maksimal 30 menit, dan audit. ID sesi disimpan sebagai HMAC, bukan nilai mentah; sesi lain tidak dapat memakai atau mengakhiri grant yang masih sah hanya dengan membuka halaman. Grant membatasi akses konten tenant dan tidak membuka data operasional tenant; reply adalah mutasi terpisah pada percakapan dukungan pusat, tetap terikat pada tiket dan diaudit tanpa isi. Endpoint reply/attachment mengulang pemeriksaan grant. Baseline Q10 `case_assigned_audited` diterapkan seragam karena konfigurasi kontrak `tenant_approval_required`, alur consent/admin approval, dan akses data tenant di luar tiket belum tersedia; kontrak yang mensyaratkan approval belum dapat ditegakkan. Emergency break-glass tetap nonaktif.

## Pemeriksaan sumber dan batas verifikasi

- Route `/platform/*` berada di grup `auth.session` dan tiap route operasional yang ditinjau juga memakai `auth`. Controller pusat menerapkan pemeriksaan tenant pusat, peran, dan capability; middleware `platform.step-up` dipakai pada subset mutasi berisiko tinggi yang didefinisikan di route. Step-up tidak menggantikan pemeriksaan izin.
- Pencabutan sesi operator, pengaitan insiden, akhir grant dukungan, transisi `new → processing`, accept/reject pendaftaran, permintaan resend aktivasi, siklus artikel pusat, perubahan kuota/alt text media, dan operasi percakapan pusat kini membungkus perubahan serta event audit dalam transaksi pusat. Penerbitan token aktivasi dan audit token juga satu transaksi pusat. Jadwal, konfirmasi, pembatalan pusat, laporan, dan tiket tindak lanjut kunjungan memakai transaksi pusat; aksi pusat menulis `AuditLogger`, sementara permintaan/pembatalan tenant dan lifecycle lain tercatat pada `change_history` jadwal. Laporan hanya dapat dibuat dari status `scheduled`, dan tiket tindak lanjut hanya satu kali setelah status `completed`. Draft, perubahan, publikasi, penarikan, dan permintaan retry broadcast serta transisi status pemeliharaan kini mencatat audit bersama perubahan database dalam transaksi pusat. Submit/reject/revoke knowledge memakai transaksi pusat bersama baris audit khusus knowledge. Untuk event umum, ini mengasumsikan koneksi default `AuditLogger` sama dengan koneksi pusat yang dikonfigurasi. Bukti ini hanya dari source; runtime belum diuji.
- Efek eksternal belum seluruhnya atomik: email aktivasi/penolakan dikirim di luar transaksi pusat dan tidak memiliki durable outbox; hasil akhir email aktivasi dicatat pada token, sedangkan kegagalan email penolakan dicatat di audit. Provisioning membuat database tenant terpisah dan memerlukan pola kompensasi. Job broadcast dan pemeliharaan dikirim setelah commit; broadcast mencatat kegagalan dispatch dan menyediakan retry, tetapi belum ada durable outbox universal, terutama untuk event perubahan/pembatalan/pemulihan pemeliharaan. Upload/retry media juga melibatkan storage/scanner. Tenant/domain, provisioning lintas database, hasil email eksternal, enqueue event pemeliharaan, serta upload/retry media belum dapat dinyatakan fail-closed menyeluruh dari bukti source saat ini.
- `SecurityHeaders` terhubung untuk `/platform/*` dan memasang `Content-Security-Policy-Report-Only`; endpoint `/api/security/csp-report` menerima laporan terbatas. `resources/views/app.blade.php` masih memiliki inline script/style untuk bootstrap tema, pendaftaran service worker tenant, dan tombol tema mengambang. Inventaris penuh belum dibuat dan laporan CSP belum diperiksa melalui browser. Langkah berikutnya adalah inventaris tiap blok/atribut inline pada semua varian halaman pusat, memetakan laporan yang dihasilkan, memindahkan kode ke aset lokal atau menambahkan nonce yang konsisten, lalu tetap mengamati report-only sebelum mempertimbangkan enforcement.

## Model akses konten dukungan — SUP-01/SUP-02, keputusan PRD Q10

### Temuan audit sebelum hardening

Catatan berikut merekam kondisi source sebelum irisan grant konten 19 Desember 2026, bukan deskripsi perilaku saat ini:

- `/platform/support-desk` sebelumnya mengirim uraian, balasan, catatan internal, serta metadata dan URL lampiran tiket terpilih kepada setiap superadmin pusat.
- `/support/attachments/{id}` sebelumnya mengizinkan superadmin pusat mengunduh lampiran tiket mana pun setelah memastikan tenant metadata cocok dengan tenant pada tiket. Staf tenant tetap dibatasi ke tenant aktif yang cocok.
- Grant JIT diagnostik sebelumnya tidak terhubung dengan izin baca konten tiket.

PRD Dashboard §6 mensyaratkan izin server-side untuk baca/tulis serta lampiran/ekspor. PRD Redesign `SUP-01` membatasi tampilan tenant pada kasusnya sendiri dan `SUP-02` memberi tim platform alur pengelolaan kasus. Pemilik menjawab Q10 pada 19 Desember 2026 dengan baseline fleksibel menurut kelas data/kontrak: konten kasus hanya bagi operator yang ditugaskan, akses baca-saja bertiket dan ter-audit; kontrak boleh mewajibkan persetujuan tenant; data tenant di luar tiket memerlukan persetujuan per cakupan; akses darurat tetap nonaktif.

### Rekomendasi fleksibel yang sejalan dengan praktik cloud

Benchmark publik menunjukkan pemisahan antara kasus dukungan dan customer data: AWS menyatakan pembuatan support case tidak otomatis memberi akses ke data akun dan akses bantuan tertentu dibatasi pada metadata serta dapat dilihat melalui CloudTrail ([AWS Support case security](https://docs.aws.amazon.com/awssupport/latest/user/security-for-support-cases.html), [AWS Support service-linked role](https://docs.aws.amazon.com/awssupport/latest/user/using-service-linked-roles.html)). Google menyediakan persetujuan eksplisit dan log transparansi yang dapat menghubungkan tiket, alasan, resource, dan tindakan ([Access Approval and Access Transparency](https://cloud.google.com/security/products/access-transparency?hl=en), [Access Transparency logs](https://docs.cloud.google.com/assured-workloads/access-transparency/docs/overview)). Microsoft Customer Lockbox meminta persetujuan organisasi untuk akses konten, mencantumkan nomor permintaan, cakupan layanan serta perkiraan durasi, dan mencatat tindakan engineer ([Customer Lockbox requests](https://learn.microsoft.com/en-us/purview/customer-lockbox-requests)).

Gunakan batas kebijakan yang dapat dipilih menurut klasifikasi tenant/kontrak, dengan semua evaluasi tetap dilakukan server-side:

| Kelas akses | Rancangan kebijakan |
|---|---|
| Metadata antrean dan diagnostik layanan | Izin dukungan platform sesuai peran; diagnostik lintas tenant hanya lewat grant `diagnostics_read_only` yang sudah dibatasi satu tenant, satu tiket, alasan, operator, dan 30 menit. Jangan masukkan data pribadi, konten, atau log mentah. |
| Isi tiket dan lampiran yang dikirim tenant | Baseline `case_assigned_audited` ditegakkan pada panel pusat: operator yang ditugaskan, tiket/sesi browser terkait, alasan, baca-saja, grant konten terpisah maksimal 30 menit, autentikasi ulang dengan kata sandi saat ini, dan audit tiap baca/unduh. Policy kontrak dapat mensyaratkan persetujuan admin tenant per kasus/lampiran, tetapi alur persetujuannya belum ada. Grant diagnostik tidak memberi izin konten. |
| Data operasional tenant di luar tiket | Default-deny; persetujuan admin tenant untuk objek/cakupan tertentu, akses baca minimum, masa berlaku singkat, notifikasi tenant, dan audit setiap objek/tindakan. |
| Pengecualian darurat | Nonaktif menurut baseline Q10. Jika kelak diaktifkan, pisahkan dari akses rutin, wajibkan nomor insiden dan alasan, persetujuan petugas kedua yang bukan pemohon, batas waktu lebih pendek, notifikasi tenant, dan audit yang dapat ditinjau. |

Q10 telah memilih baseline kebijakan. Enforcement grant konten per tiket dan guard lampiran tersedia pada panel pusat; konfigurasi policy kontrak/tenant, consent flow dan notifikasi tenant, serta akses data di luar tiket belum tersedia. Catat variasi kontrak tersebut sebagai gap; rancangan configurable bukan bukti bahwa semua mode telah dapat dipilih. Alasan grant tersimpan terenkripsi pada baris grant dan tidak ditulis sebagai plaintext ke metadata audit.

Penyimpanan artikel pusat memakai route `PATCH` yang sama untuk draf dan perubahan status. Middleware kondisional `platform.article-publication-step-up` hanya meminta bukti step-up saat draf dipindah ke terbit/terjadwal atau artikel terjadwal diubah/dibatalkan; simpan draf biasa dan perubahan draf pada artikel yang sudah terbit tidak memerlukan step-up. Aksi terbit, batal jadwal, dan tarik publikasi tetap melewati `platform.step-up` secara langsung.

## Kontrak provider WebAuthn (proposal masa depan)

Bagian ini belum diterapkan atau disetujui sebagai kebijakan login operator. Jika pemilik kelak memilih passkey, provider harus terintegrasi sebagai `MultiFactorAuthenticationProvider` pada panel pusat. Gunakan library server WebAuthn yang dipelihara dan dikunci versinya di `composer.lock`; jangan membuat validasi kriptografi sendiri. Pengguna tetap memakai model, guard, sesi, otorisasi, dan audit pusat yang sama.

### Pendaftaran dan verifikasi

- Buat challenge acak kriptografis minimal 32 byte, kaitkan dengan operator dan sesi yang sedang login, beri masa berlaku singkat, dan hapus setelah satu kali berhasil atau gagal.
- Pendaftaran dan login hanya diterima dari origin HTTPS pusat yang dikonfigurasi secara eksplisit. Jangan membentuk daftar origin dari `Host`, tenant, atau custom domain.
- Verifikasi `clientDataJSON.type`, challenge, origin, `rpIdHash`, tanda tangan, user-presence, dan user-verification. Minta `userVerification=required`; tolak challenge berulang, credential dicabut, signature invalid, dan origin yang tidak dikenal.
- Ikuti aturan WebAuthn untuk signature counter dan credential yang dapat disinkronkan. Jangan menolak passkey tersinkron hanya karena counter tidak bertambah bila library menandainya sebagai backup-eligible.
- Terapkan rate limit pada percobaan login, pendaftaran, penghapusan credential, dan penggunaan recovery code.

### Penyimpanan credential

Simpan hanya pada database pusat dan ikat setiap credential ke `operator_id`: credential ID unik, public key, counter dan status backup yang diperlukan verifier, transport, label perangkat dari operator, waktu dibuat/dipakai terakhir, dan waktu pencabutan. Private key tetap berada pada authenticator. Jangan menyimpan data biometrik, attestation yang tidak dibutuhkan, atau data santri.

### Pengelolaan dan pemulihan

- Sebelum mendaftarkan atau mencabut passkey, minta autentikasi ulang dengan kata sandi saat ini. Operasi passkey belum tersedia dan tetap memerlukan implementasi serta tinjauan khusus saat ditambahkan. Recovery code tidak menjadi bagian dari kebijakan login operator pusat saat ini.
- Jika recovery codes kelak dipilih sebagai bagian dari desain passkey, tampilkan satu kali saat dibuat, simpan hash kode sekali pakai, dan audit penerbitan/pemakaian/pencabutan tanpa mencatat nilai kode.
- Jangan membuat bypass pemulihan yang membolehkan seorang superadmin melewati faktor akun lain. Pemulihan manual harus melalui prosedur independen dan audit yang disetujui pemilik produk.

## Batas origin pusat

Login produksi saat ini berada pada origin `https://pesantren.online/platform`. Jika memakai RP ID `pesantren.online`, credential secara teknis tercakup oleh domain tersebut dan subdomain-nya, sementara server tetap harus menolak origin selain origin pusat yang persis. Jangan mengaktifkan related origins atau menerima origin tenant/custom domain. Sebelum peluncuran passkey, tinjau apakah origin autentikasi pusat perlu dipindah ke host khusus agar ruang lingkup credential terpisah dari situs tenant.

Kontrak ini mengikuti pengikatan origin, RP ID, challenge, user verification, dan validasi assertion pada [W3C WebAuthn Level 3](https://www.w3.org/TR/webauthn-3/). NIST menyebut WebAuthn sebagai contoh autentikasi tahan phishing melalui verifier-name binding dan mengharuskan verifier AAL2 menyediakan opsi tahan phishing ([SP 800-63B-4](https://pages.nist.gov/800-63-4/sp800-63b.html)). Kebijakan email dan kata sandi saat ini tidak memakai WebAuthn dan tidak dapat disebut tahan phishing atau setara AAL2.

## Gerbang sebelum provider passkey diaktifkan

1. Jika passkey kelak dipilih, tetapkan perannya terhadap login email/kata sandi; tautan reset email tetap menjadi pemulihan kata sandi sampai pemilik memutuskan perubahan.
2. Tetapkan pemulihan akun bila passkey tidak dapat digunakan. Jangan menambah recovery code tanpa keputusan terpisah.
3. Pilih library server, masa hidup challenge, batas percobaan, dan host/RP ID resmi.
4. Buktikan pendaftaran, login, pencabutan, penolakan origin/challenge yang salah, pemulihan kata sandi, serta isolasi tenant pada lingkungan verifikasi yang disetujui.

Dokumen ini adalah kontrak rancangan. Provider WebAuthn belum dibuat, dependensi belum ditambahkan, migrasi database belum dijalankan, dan tidak ada tes/build/browser/runtime check yang dijalankan sesuai instruksi pemilik.
