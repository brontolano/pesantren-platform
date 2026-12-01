# Dokumentasi Pesantren.online v2

Dokumentasi ini menjelaskan fondasi SaaS v2 yang berada di `apps/platform-v2`. V2 masih divalidasi secara lokal; belum ada staging publik yang disetujui atau klaim kesiapan produksi.

## Mulai di sini

| Topik | Dokumen |
|---|---|
| Instalasi dan menjalankan v2 secara lokal | [Panduan instalasi](operations/installation.md) |
| Batas arsitektur dan pilihan tenancy | [ADR-001](architecture/ADR-001-stack-tenancy.md) |
| Paket UI Laravel, token, dan komponen | [Panduan sistem desain](design-system/guide.md) |
| Peran, izin, dan isolasi tenant | [Izin dan tenancy](product/permissions-and-tenancy.md) |
| Kemampuan, prioritas, dan pekerjaan berikutnya | [Roadmap produk](product/roadmap.md) |
| Pengujian lokal dan CI | [Verifikasi](testing/verification.md) |
| Persyaratan staging, deployment, dan batas rilis | [Panduan staging](operations/staging.md) |
| Manifest project produksi v2 dan langkah cutover yang dapat dibalik | [Cutover produksi](operations/production-cutover.md) |
| Pencadangan, pemulihan, dan rollback | [Prosedur pemulihan](operations/backup-restore-rollback.md) |
| Dukungan operator dan tenant | [Tiket dukungan](operations/support-tickets.md) |
| Peta modul, halaman, dan dependensi kode | [Peta Graphify](architecture/graphify.md) |
| Cara kerja Loop Engineering lokal | [Panduan Loop](operations/loop-engineering.md) |

## Status kesiapan

Pengembangan lokal belum membuktikan kesiapan operasi publik. Suite PostgreSQL lengkap belum lulus pada workstation; build dan runtime image produksi belum diverifikasi; staging publik, DNS/TLS, prosedur pemulihan, dan uji penerimaan pengguna belum tersedia.

Keputusan pemilik produk yang masih terbuka mencakup pesantren pilot, penerima serta tata kelola kontribusi sukarela, retensi data, RPO/RTO, SLA, dan kapasitas dukungan. Catat keputusan dan bukti penerimaan dalam dokumen produk/operasi setelah dikonfirmasi. Jangan gunakan ledger kerja lokal sebagai bukti rilis publik.

## Batas fase

- Data pusat dan tenant harus tetap terpisah dari aplikasi lama.
- Panel platform tidak membaca data santri.
- Kontribusi platform bersifat sukarela dan tidak boleh menghentikan layanan tenant.
- Modul yang belum dirilis harus ditolak oleh server meski tautan atau antarmuka terlihat.
- Gunakan data sintetis untuk pengembangan dan dokumentasi.
