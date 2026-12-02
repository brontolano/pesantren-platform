# Dokumentasi Pesantren.online v2

> **ATURAN AKTIF (3 Desember 2026):** Dokumen ini adalah referensi pengembangan. Production memakai satu project `pesantren-platform`; jangan mengikuti instruksi staging/cutover historis sebagai perintah deployment. Lihat [deployment topology](operations/deployment-topology.md).

Dokumentasi ini menjelaskan fondasi SaaS dan paket UI yang sebelumnya dikembangkan di `apps/platform-v2`. Landing page production sekarang berada di root application `resources/views/landing.blade.php`.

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
| Riwayat cutover v2 (arsip, tidak operasional) | [Cutover produksi](operations/production-cutover.md) |
| Pencadangan, pemulihan, dan rollback | [Prosedur pemulihan](operations/backup-restore-rollback.md) |
| Dukungan operator dan tenant | [Tiket dukungan](operations/support-tickets.md) |
| Peta modul, halaman, dan dependensi kode | [Peta Graphify](architecture/graphify.md) |
| Cara kerja Loop Engineering lokal | [Panduan Loop](operations/loop-engineering.md) |

## Status kesiapan

**Yang aktif:** landing page, `/platform/login`, dashboard, health check `/up`, dan TLS disajikan oleh root app dalam `pesantren-platform`. Tenant Asy-Syifaa tetap berada pada stack yang sama dengan isolasi data masing-masing.

**Batas rilis saat ini:** pakai data sintetis untuk uji. Password SMTP belum tersedia sehingga undangan dan pemulihan lewat email belum berfungsi. Backup yang tersedia dari Hostinger mendahului rilis; backup/restore database dan file v2 belum dijadwalkan atau diuji. Penghapusan otomatis satu tahun setelah layanan berhenti belum dibangun. Nilai RPO/RTO belum ditetapkan, penerima serta tata kelola kontribusi masih perlu disahkan, dan owner perlu menyelesaikan MFA serta uji penerimaan.

Project lama, domain tenant, volume, n8n, WAHA, dan layanan lain tetap berjalan. Database v2 baru dimulai kosong; tidak ada data produksi lama yang dipindahkan. Jangan masukkan data santri atau data lembaga nyata sebelum backup eksternal dan pemulihan teruji, SMTP aktif, MFA owner, serta kebijakan retensi operasional tersedia.

## Batas fase

- Data pusat dan tenant harus tetap terpisah dari aplikasi lama.
- Panel platform tidak membaca data santri.
- Kontribusi platform bersifat sukarela dan tidak boleh menghentikan layanan tenant.
- Modul yang belum dirilis harus ditolak oleh server meski tautan atau antarmuka terlihat.
- Gunakan data sintetis untuk pengembangan, dokumentasi, dan uji coba awal.
