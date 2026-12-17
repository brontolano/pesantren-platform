# Inventaris Halaman Pesantren.online

Dokumen ini menyimpan inventaris internal halaman publik dan Panel Admin Pusat; dokumen ini bukan halaman atau menu aplikasi.

Halaman HTML `/peta-situs` dan `/platform/peta-situs` sudah dihapus. Endpoint teknis `/sitemap.xml` dikelola terpisah.

## Website resmi

```text
.
├── Beranda (/)
├── Mulai
│   ├── Jelajahi platform (/jelajahi-platform)
│   ├── Konsultasi (/daftar)
│   └── Kontak (/kontak)
├── Katalog modul · roadmap
│   ├── Inti Sistem (/modul/core)
│   ├── Kesantrian (/modul/kesantrian)
│   ├── Keuangan (/modul/keuangan)
│   ├── Notifikasi WA (/modul/notifikasi)
│   ├── Website & CMS (/modul/cms)
│   ├── PPDB (/modul/ppdb)
│   ├── Portal Wali (/modul/portal_wali)
│   ├── Buku Besar (/modul/ledger)
│   ├── Pajak (/modul/pajak)
│   ├── Payroll (/modul/payroll)
│   ├── Pembiayaan (/modul/pembiayaan)
│   ├── Pengadaan (/modul/pengadaan)
│   ├── Akademik (/modul/akademik)
│   ├── Asrama (/modul/asrama)
│   ├── Tahfidz (/modul/tahfidz)
│   ├── Kesehatan & Konseling (/modul/kesehatan)
│   ├── Kegiatan & Perizinan (/modul/kegiatan)
│   ├── Mutu / SYAMIL (/modul/mutu)
│   ├── CRM & Penawaran (/modul/crm)
│   ├── Koperasi / POS (/modul/koperasi)
│   ├── File Storage (/modul/file_storage)
│   └── AI Khadim Digital (/modul/ai)
├── Tentang & kebijakan
│   ├── Tentang pesantren.online (/tentang)
│   ├── Keamanan & privasi (/keamanan-privasi)
│   ├── Ketentuan penggunaan (/syarat-layanan)
│   ├── Kebijakan privasi (/kebijakan-privasi)
│   ├── Kebijakan cookie (/cookie-policy)
│   └── Panduan brand (/brand)
└── Artikel
│   ├── Blog (/blog)
│   └── Artikel terbit (/blog/{slug})
```

Semua entri katalog modul diberi keterangan **“Roadmap · perlu validasi”** agar tidak dianggap sebagai klaim kesiapan produksi.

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

Navigasi panel tetap mengikuti filter izin akun. Setiap pengguna hanya melihat tautan yang tersedia untuk perannya.

## Catatan inventaris

Daftar ini adalah referensi struktur, bukan halaman hidup atau menu. Cocokkan setiap rute dengan implementasi sebelum menggunakannya sebagai daftar penerimaan.
