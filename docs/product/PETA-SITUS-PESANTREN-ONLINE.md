# Peta Situs Pesantren.online

Mockup ini memvisualisasikan peta situs website resmi dan Panel Admin Pusat. Ini adalah pratinjau desain, bukan tangkapan layar aplikasi.

![Mockup peta situs website resmi dan Panel Admin Pusat](assets/peta-situs-pesantren-online.png)

## Website resmi

Rute halaman: `/peta-situs` — hanya tersedia pada domain pusat.

```text
.
├── Beranda (/)
├── Mulai
│   ├── Cara kerja (/cara-kerja)
│   ├── Untuk lembaga (/untuk-lembaga)
│   ├── Jelajahi platform (/jelajahi-platform)
│   └── Konsultasi (/daftar)
├── Platform & layanan
│   ├── Layanan (/layanan)
│   ├── Status layanan (/status-layanan)
│   ├── Bantuan (/bantuan)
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
│   ├── Aksesibilitas (/aksesibilitas)
│   ├── Ketentuan penggunaan (/syarat-layanan)
│   ├── Kebijakan privasi (/kebijakan-privasi)
│   ├── Kebijakan cookie (/cookie-policy)
│   └── Panduan brand (/brand)
├── Artikel
│   ├── Blog (/blog)
│   └── Artikel terbit (/blog/{slug})
└── Peta situs (/peta-situs)
```

Semua entri katalog modul diberi keterangan **“Roadmap · perlu validasi”** agar tidak dianggap sebagai klaim kesiapan produksi.

## Panel Admin Pusat

Rute halaman: `/platform/peta-situs` — memerlukan autentikasi dan domain pusat.

```text
/platform
├── Beranda (/platform)
├── Peta Situs (/platform/peta-situs)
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

Peta panel mengikuti filter izin akun. Setiap pengguna hanya melihat tautan yang tersedia untuk perannya.

## Catatan mockup

Alamat panel yang tampak di bilah browser mockup hanya ilustrasi. Rute implementasi panel yang benar adalah `/platform/peta-situs`.

Irisan ini mendukung penemuan halaman pada `WEB-01` serta akses keyboard dan tata letak responsif pada `WEB-04` dalam `PRD-REDESIGN-PESANTREN-ONLINE.md`.
