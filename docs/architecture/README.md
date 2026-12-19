# Dokumentasi Arsitektur

Status: acuan teknis aktif per 8 Desember 2026.

Folder ini menjelaskan batas sistem, struktur codebase, serta variasi kustomisasi tenant.

Dokumen:

- [Blueprint arsitektur](BLUEPRINT-ARSITEKTUR.md)
- [Struktur folder](STRUKTUR-FOLDER.md)
- [Inventaris kustomisasi tenant](INVENTARIS-KUSTOMISASI-TENANT.md)
- [Kontrak autentikasi operator platform](PLATFORM-AUTHENTICATION-CONTRACT.md) (rancangan teknis source-only, 19 Desember 2026)
- [Kontrak akses dukungan tenant](PLATFORM-SUPPORT-ACCESS-CONTRACT.md) (baseline diagnostik dan policy tiket per tenant, 19 Desember 2026)

Blueprint menjadi acuan ketika ada perbedaan dengan dokumentasi pendukung. Perubahan harus tetap menjaga isolasi tenant, registry platform, dan pola Laravel yang sudah ada.
