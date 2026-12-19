# Kontrak autentikasi operator platform

Status: rancangan teknis source-only, 19 Desember 2026  
Cakupan: login pusat `/platform/login` dan permukaan operator `/platform`  
Persyaratan terkait: `ISO-01`, `TEN-04`

## Keadaan saat ini

- Panel pusat menggunakan guard `auth.defaults.guard` dan mewajibkan sekurangnya satu provider MFA Filament.
- Email OTP dipertahankan untuk kompatibilitas akun yang sudah terdaftar. Menurut [NIST SP 800-63B-4 §3.1.3](https://pages.nist.gov/800-63-4/sp800-63b.html), email tidak boleh menjadi autentikator out-of-band.
- Filament `v5.6.6` kini menyediakan TOTP dan recovery code sekali pakai. TOTP menjadi pilihan challenge pertama; email tetap fallback sementara. Credential secret dan recovery codes disimpan terenkripsi oleh cast bawaan Filament.
- Provider WebAuthn/passkey belum tersedia di `composer.lock` maupun konfigurasi panel. TOTP tidak memberi ketahanan phishing.
- Pemilik menyetujui step-up untuk aksi sensitif dengan kata sandi saat ini + TOTP aplikasi; bukti terikat pada sesi dan operator, berlaku 5 menit, serta terikat pada sidik jari HMAC kata sandi dan secret TOTP saat autentikasi ulang. Perubahan kata sandi, penonaktifan TOTP, atau rotasi secret membatalkan bukti pada request berikutnya. Kode TOTP yang sama tidak dapat dipakai ulang. Email OTP dan recovery code tidak diterima sebagai faktor step-up. Percobaan dibatasi lima kali per menit per operator dan alamat IP; keberhasilan dicatat ke audit sebelum akses diberikan.
- Verifier memakai parameter 30 detik dengan toleransi satu langkah dan menolak replay sukses. Ini mengikuti rekomendasi [RFC 6238 §5.2](https://datatracker.ietf.org/doc/rfc6238/) tentang jendela validasi dan penggunaan kode satu kali; [OWASP MFA Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Multifactor_Authentication_Cheat_Sheet.html#totp-seeds-and-validation-window) juga menyarankan seed terenkripsi serta pembaruan atomik untuk menolak replay paralel. Secret disimpan dengan encrypted cast Filament.
- Gerbang server pada rute Theme 1 `/platform` mencakup perubahan user/peran, tenant dan domain, provisioning tenant, grant JIT, pencabutan sesi operator, aktivasi modul, penerimaan/penolakan/resend pendaftaran, lifecycle broadcast/pemeliharaan, ekspor audit, pengumuman insiden, konfigurasi/health provider AI, approval/revoke knowledge, lifecycle publikasi artikel pusat, serta konfigurasi media. Otorisasi aplikasi yang ada tetap berlaku; step-up tidak menggantikan RBAC. Aksi yang ditahan tidak dieksekusi otomatis setelah verifikasi dan harus dikirim ulang oleh operator.
- `AdminPanelProvider` memakai path `/platform`, tetapi tidak mendaftarkan resource atau page bisnis Filament. Route Filament yang masih aktif dari provider ini meliputi login, reset kata sandi, profil, dan MFA wajib. `PlatformEditProfile` mempertahankan form Filament, meminta kata sandi saat ini dan TOTP sekali-pakai ketika email/kata sandi berubah, serta tetap memverifikasi alamat email baru. Permintaan perubahan kredensial dicatat di audit dalam transaksi tanpa nilai email/password; limiter dibersihkan setelah pencatatan berhasil. Bukti untuk penyimpanan profil ini diverifikasi langsung pada request yang sama, bukan bukti sesi step-up lima menit. Provider pusat memakai `PlatformAppAuthentication` dengan jendela TOTP satu langkah dan menghasilkan secret Base32 32 karakter untuk enrollment baru; secret 16 karakter lama tetap dapat diverifikasi. Pemeriksaan replay serial memakai `Cache::lock` berbasis operator dan secret saat guard terautentikasi; pada challenge login sebelum guard terisi, lock memakai scope secret yang diberikan oleh komponen challenge. Keduanya menyertakan kode OTP yang telah di-hash ke nama lock sebelum menjalankan verifier Filament; ini mencegah dua request paralel menerima kode yang sama bila cache runtime menyediakan lock bersama. Source `config/cache.php` default-nya Redis, tetapi nilai deployment tidak dibaca dan jaminan lintas instance belum dibuktikan. Email OTP pusat disimpan sebagai hash berumur pendek dalam cache per session dan dikonsumsi di bawah lock atomik; rate limit kegagalan terikat operator+IP. Regenerasi recovery code dan penonaktifan TOTP meminta kata sandi + TOTP sekali-pakai dengan pencegahan replay, rate limit, audit fail-closed dalam transaksi, dan pemeriksaan operator pusat. Penonaktifan TOTP hanya tersedia jika faktor email aktif agar MFA tidak menjadi kosong. Enrollment TOTP meminta kata sandi saat ini dan, jika faktor email telah aktif, email OTP baru; kode TOTP baru diverifikasi anti-replay sebelum secret disimpan. Argumen setup terenkripsi terikat pada operator dan berakhir setelah 10 menit. Recovery code baru tetap hanya ditampilkan setelah transaksi simpan/audit berhasil. Pengelolaan faktor email kini meminta password + email OTP saat menyiapkan faktor pertama; bila TOTP sudah aktif, penyiapan email juga meminta TOTP segar. Penonaktifan email meminta password + TOTP dan hanya tersedia bila TOTP tetap aktif. Event setup/disable factor dan penerbitan recovery code dicatat secara fail-closed dalam transaksi tanpa merekam kode/secret. Status email MFA dikeluarkan dari daftar atribut mass-assignable User agar perubahan memakai jalur eksplisit provider, termasuk pada panel tenant. Pemulihan jika seluruh faktor hilang tetap memerlukan prosedur manual independen yang belum disepakati.
- Batas idle 30 menit, absolut 8 jam, pemeriksaan revoke, dan registry sesi kini berjalan pada route `/platform/*` serta endpoint Livewire update/upload di host pusat untuk akun pusat. Aksi Filament Livewire sebelumnya lolos dari pemeriksaan karena middleware hanya mencocokkan path `/platform`; route publik lain tetap di luar cakupan middleware sesi operator. Host tenant tidak memakai kebijakan sesi operator pusat. Runtime dan perilaku request Livewire belum diuji.
- Akses JIT tetap menjadi grant terpisah: aktivasi mandiri superadmin dengan tiket dan alasan wajib, scope `diagnostics_read_only`, satu tenant, sesi browser yang terikat via HMAC ID sesi, dan masa berlaku maksimal 30 menit. Isi tiket, pesan, lampiran, file, data pribadi tenant, log mentah, konten AI tenant, dan rahasia berada di luar scope diagnostik.
- Isi, balasan, dan lampiran tiket pada `/platform/support-desk` memakai grant `ticket_content_read_only` terpisah dari grant diagnostik. Metadata antrean tidak memuat subjek; detail, balasan, dan lampiran hanya dikirim kepada petugas yang ditugaskan dengan grant satu tiket/sesi browser, alasan, step-up password + TOTP, maksimal 30 menit, dan audit. ID sesi disimpan sebagai HMAC, bukan nilai mentah; sesi lain tidak dapat memakai atau mengakhiri grant yang masih sah hanya dengan membuka halaman. Grant membatasi akses konten tenant dan tidak membuka data operasional tenant; reply adalah mutasi terpisah pada percakapan dukungan pusat, tetap terikat pada tiket dan diaudit tanpa isi. Endpoint reply/attachment mengulang pemeriksaan grant. Baseline Q10 `case_assigned_audited` diterapkan seragam karena konfigurasi kontrak `tenant_approval_required`, alur consent/admin approval, dan akses data tenant di luar tiket belum tersedia; kontrak yang mensyaratkan approval belum dapat ditegakkan. Emergency break-glass tetap nonaktif.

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
| Isi tiket dan lampiran yang dikirim tenant | Baseline `case_assigned_audited` ditegakkan pada panel pusat: operator yang ditugaskan, tiket/sesi browser terkait, alasan, baca-saja, grant konten terpisah maksimal 30 menit, autentikasi ulang kuat, dan audit tiap baca/unduh. Policy kontrak dapat mensyaratkan persetujuan admin tenant per kasus/lampiran, tetapi alur persetujuannya belum ada. Grant diagnostik tidak memberi izin konten. |
| Data operasional tenant di luar tiket | Default-deny; persetujuan admin tenant untuk objek/cakupan tertentu, akses baca minimum, masa berlaku singkat, notifikasi tenant, dan audit setiap objek/tindakan. |
| Pengecualian darurat | Nonaktif menurut baseline Q10. Jika kelak diaktifkan, pisahkan dari akses rutin, wajibkan nomor insiden dan alasan, persetujuan petugas kedua yang bukan pemohon, batas waktu lebih pendek, notifikasi tenant, dan audit yang dapat ditinjau. |

Q10 telah memilih baseline kebijakan. Enforcement grant konten per tiket dan guard lampiran tersedia pada panel pusat; konfigurasi policy kontrak/tenant, consent flow dan notifikasi tenant, serta akses data di luar tiket belum tersedia. Catat variasi kontrak tersebut sebagai gap; rancangan configurable bukan bukti bahwa semua mode telah dapat dipilih. Alasan grant tersimpan terenkripsi pada baris grant dan tidak ditulis sebagai plaintext ke metadata audit.

Penyimpanan artikel pusat memakai route `PATCH` yang sama untuk draf dan perubahan status. Middleware kondisional `platform.article-publication-step-up` hanya meminta bukti step-up saat draf dipindah ke terbit/terjadwal atau artikel terjadwal diubah/dibatalkan; simpan draf biasa dan perubahan draf pada artikel yang sudah terbit tidak memerlukan step-up. Aksi terbit, batal jadwal, dan tarik publikasi tetap melewati `platform.step-up` secara langsung.

## Kontrak provider WebAuthn

Provider passkey berikutnya harus terintegrasi sebagai `MultiFactorAuthenticationProvider` pada panel pusat. Gunakan library server WebAuthn yang dipelihara dan dikunci versinya di `composer.lock`; jangan membuat validasi kriptografi sendiri. Pengguna tetap memakai model, guard, sesi, otorisasi, dan audit pusat yang sama.

### Pendaftaran dan verifikasi

- Buat challenge acak kriptografis minimal 32 byte, kaitkan dengan operator dan sesi yang sedang login, beri masa berlaku singkat, dan hapus setelah satu kali berhasil atau gagal.
- Pendaftaran dan login hanya diterima dari origin HTTPS pusat yang dikonfigurasi secara eksplisit. Jangan membentuk daftar origin dari `Host`, tenant, atau custom domain.
- Verifikasi `clientDataJSON.type`, challenge, origin, `rpIdHash`, tanda tangan, user-presence, dan user-verification. Minta `userVerification=required`; tolak challenge berulang, credential dicabut, signature invalid, dan origin yang tidak dikenal.
- Ikuti aturan WebAuthn untuk signature counter dan credential yang dapat disinkronkan. Jangan menolak passkey tersinkron hanya karena counter tidak bertambah bila library menandainya sebagai backup-eligible.
- Terapkan rate limit pada percobaan login, pendaftaran, penghapusan credential, dan penggunaan recovery code.

### Penyimpanan credential

Simpan hanya pada database pusat dan ikat setiap credential ke `operator_id`: credential ID unik, public key, counter dan status backup yang diperlukan verifier, transport, label perangkat dari operator, waktu dibuat/dipakai terakhir, dan waktu pencabutan. Private key tetap berada pada authenticator. Jangan menyimpan data biometrik, attestation yang tidak dibutuhkan, atau data santri.

### Pengelolaan dan pemulihan

- Sebelum mendaftarkan atau mencabut passkey, menonaktifkan TOTP/email, atau mengganti recovery codes, minta autentikasi ulang dengan faktor yang sudah aktif. Kebijakan step-up saat ini adalah kata sandi + TOTP, 5 menit; operasi passkey belum tersedia dan tetap memerlukan implementasi serta tinjauan khusus saat ditambahkan.
- Tampilkan recovery codes satu kali saat dibuat, simpan hash kode sekali pakai, dan audit penerbitan/pemakaian/pencabutan tanpa mencatat nilai kode.
- Jangan membuat bypass pemulihan yang membolehkan seorang superadmin melewati faktor akun lain. Pemulihan manual harus melalui prosedur independen dan audit yang disetujui pemilik produk.

## Batas origin pusat

Login produksi saat ini berada pada origin `https://pesantren.online/platform`. Jika memakai RP ID `pesantren.online`, credential secara teknis tercakup oleh domain tersebut dan subdomain-nya, sementara server tetap harus menolak origin selain origin pusat yang persis. Jangan mengaktifkan related origins atau menerima origin tenant/custom domain. Sebelum peluncuran passkey, tinjau apakah origin autentikasi pusat perlu dipindah ke host khusus agar ruang lingkup credential terpisah dari situs tenant.

Kontrak ini mengikuti pengikatan origin, RP ID, challenge, user verification, dan validasi assertion pada [W3C WebAuthn Level 3](https://www.w3.org/TR/webauthn-3/). NIST menyebut WebAuthn sebagai contoh autentikasi tahan phishing melalui verifier-name binding dan mengharuskan verifier AAL2 menyediakan opsi tahan phishing ([SP 800-63B-4](https://pages.nist.gov/800-63-4/sp800-63b.html)). Implementasi TOTP/email saat ini belum cukup untuk mengklaim AAL2.

## Gerbang sebelum provider diwajibkan

1. Tetapkan kebijakan langkah migrasi email dan kapan fallback email dihentikan.
2. Tetapkan pemulihan akun bila passkey dan recovery codes hilang.
3. Pilih library server, masa hidup challenge, batas percobaan, dan host/RP ID resmi.
4. Buktikan pendaftaran, login, penggunaan recovery code, pencabutan, penolakan origin/challenge yang salah, serta isolasi tenant pada lingkungan verifikasi yang disetujui.

Dokumen ini adalah kontrak rancangan. Provider WebAuthn belum dibuat, dependensi belum ditambahkan, migrasi database belum dijalankan, dan tidak ada tes/build/browser/runtime check yang dijalankan sesuai instruksi pemilik.
