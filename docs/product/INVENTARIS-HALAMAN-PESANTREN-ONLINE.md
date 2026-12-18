# Inventaris Halaman Pesantren.online

Dokumen ini menyimpan inventaris internal halaman publik dan Panel Admin Pusat; dokumen ini bukan halaman atau menu aplikasi.

Halaman HTML `/peta-situs`, `/platform/peta-situs`, dan halaman informasi terpisah `/cara-kerja`, `/untuk-lembaga`, `/layanan`, `/status-layanan`, `/bantuan`, serta `/aksesibilitas` sudah dipensiunkan. Endpoint teknis `/sitemap.xml` dikelola terpisah. Mockup lama di `assets/peta-situs-pesantren-online.png` adalah arsip desain, bukan tangkapan layar atau rute aktif.

## Website resmi

```text
.
├── Beranda (/)
├── Mulai
│   ├── Jelajahi platform (/jelajahi-platform)
│   ├── Konsultasi (/daftar)
│   └── Kontak (/kontak)
├── Katalog modul · roadmap
│   ├── Inti Sistem (/core)
│   ├── Kesantrian (/kesantrian)
│   ├── Keuangan (/modul/keuangan)
│   ├── Notifikasi WA (/modul/notifikasi)
│   ├── Website & CMS (/cms)
│   ├── PPDB (/modul/ppdb)
│   ├── Portal Wali (/portal_wali)
│   ├── Buku Besar (/ledger)
│   ├── Pajak (/modul/pajak)
│   ├── Payroll (/payroll)
│   ├── Pembiayaan (/pembiayaan)
│   ├── Pengadaan (/pengadaan)
│   ├── Akademik (/akademik)
│   ├── Asrama (/asrama)
│   ├── Tahfidz (/tahfidz)
│   ├── Kesehatan & Konseling (/kesehatan)
│   ├── Kegiatan & Perizinan (/kegiatan)
│   ├── Mutu / SYAMIL (/mutu)
│   ├── CRM & Penawaran (/crm)
│   ├── Koperasi / POS (/koperasi)
│   ├── File Storage (/file_storage)
│   └── AI Khadim Digital (/ai)
├── Tentang & kebijakan
│   ├── Tentang pesantren.online (/tentang)
│   ├── Keamanan & privasi (/keamanan-privasi)
│   ├── Ketentuan penggunaan (/syarat-layanan)
│   ├── Kebijakan privasi (/kebijakan-privasi)
│   ├── Kebijakan cookie (/cookie-policy)
│   └── Panduan brand (/brand)
└── Artikel
    ├── Blog (/blog)
    └── Artikel terbit (/blog/{slug})
```

Contoh alur dan sasaran pengguna dapat menjadi bagian dari halaman aktif; daftar ini tidak menghidupkan kembali route halaman yang dipensiunkan. Alias katalog `/modul/{key}` untuk slug tanpa benturan route tenant mengarah dengan status 301 ke `/{key}`. Keuangan, Notifikasi WA, PPDB, dan Pajak tetap memakai `/modul/{key}` sebagai URL kanonis agar route tenant tidak tertimpa; sitemap dan tautan internal hanya memuat URL kanonis. Entri katalog modul tetap berstatus **“Roadmap · perlu validasi”**.

## Panel Admin Pusat

```text
/platform
├── Beranda (/platform)
├── Operasional
│   ├── Mitra (/platform/tenants)
│   ├── Katalog Modul (/platform/katalog-modul)
│   ├── Pendaftaran (/platform/platform-institution-leads)
│   ├── Domain & Website (/platform/domain-website)
│   ├── Tiket Sistem (/platform/support-desk)
│   ├── Pendampingan (/platform/platform-visit-schedules)
│   ├── Server (/platform/server)
│   ├── AI (/platform/ai-platform)
│   ├── Knowledge Resmi (/platform/knowledge-resmi)
│   ├── Log Gangguan (/platform/log-gangguan)
│   └── Log Audit (/platform/audit)
├── Komunikasi
│   ├── Customer Service (/platform/central-chat-conversations)
│   └── Pusat Notifikasi (/platform/platform-broadcasts)
├── Konten
│   └── Blog Pusat (/platform/central-articles)
└── Akses
    ├── Pengguna Pusat (/platform/users)
    └── Peran & Izin (/platform/roles)
```

Navigasi panel tetap mengikuti izin akun. Inventaris ini bukan menu atau rute panel.
