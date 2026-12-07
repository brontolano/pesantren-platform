# Task plan — Project MVP Pesantren.online

## Goal

Memperbarui PRD baru menjadi prioritas MVP untuk situs resmi, dashboard pusat kendali SaaS, CMS blog pusat, situs tenant berbasis tema, dan konektor PPDB/SPMB. Membuat Kanban Sites read-only untuk memantau progres serta catatan lokal yang dapat dipakai Agents Orchestrator.

## Phases

| Phase | Status | Deliverable |
|---|---|---|
| 1. Audit konteks | complete | PRD, blueprint, kode CMS, Filament, tenant, PPDB/SPMB diperiksa |
| 2. PRD MVP | complete | scope, batas, arsitektur, roadmap, todo, metrik ditambahkan |
| 3. Catatan proyek lokal | complete | findings dan progress untuk handoff |
| 4. Kanban Sites | blocked | Site private berhasil dibuat, tetapi source workflow gagal menyiapkan repository sebelum versi disimpan |
| 5. Verifikasi akhir | complete | ID, akses, versi, blocker, dan keterbatasan dicatat |
| 6. Hardening konektor PPDB | complete | Guard domain publik pada endpoint pendaftaran headless dan bukti isolasi host |
| 7. Guard dependency aktivasi modul | complete | MOD-02 menolak dependency hilang/terkunci secara all-or-nothing |
| 8. Kontrak konsultasi pusat | complete | WEB-02 memiliki konfirmasi kanal lanjut dan retry idempoten race-safe |
| 9. Batas publik PPDB Inertia | complete | Controller form, submit, dan tracking memakai guard domain tenant terverifikasi |
| 10. Kontrak publik blog pusat | complete | Regresi draf/terbit/preview dan penolakan host tenant ditulis |
| 11. Batas aksi aktivasi modul | complete | Aksi Livewire tanpa permission ditolak 403 tanpa menulis aktivasi tenant |
| 12. Status verifikasi domain | complete | TenantResource menampilkan tipe/status domain dan instruksi verifikasi tenant-scoped |
| 13. Publikasi pengumuman platform | complete | COM-01 memiliki pratinjau target/isi dan aksi publikasi terkonfirmasi |
| 14. Ketahanan inbox pesan mendesak | complete | COM-02 menjaga pesan mendesak tetap terlihat dan tenant-scoped |
| 15. Lampiran tiket dukungan | complete | SUP-01 menerima satu file privat yang tervalidasi dan tenant-scoped |
| 16. Klasifikasi kasus dukungan | complete | SUP-02 memungkinkan operator mengubah kategori dengan status/prioritas |
| 17. Assignment kasus dukungan | complete | SUP-02 membatasi penanggung jawab ke superadmin platform dan mempertahankan tenant ownership |
| 18. Reset template CMS | complete | CMS-04 menyediakan reset draf terkonfirmasi tanpa mengubah publikasi atau riwayat |
| 19. Identitas tenant dan audit | complete | TEN-01 memberi konfirmasi create/edit dan audit perubahan identitas/domain tanpa rahasia |
| 20. Alamat korespondensi tenant | complete | TEN-02 menyelaraskan key `contact_address` dengan fallback data legacy dan batas alamat publik |
| 21. Audit dan rotasi domain | complete | TEN-03 dapat memutar challenge, membatalkan verifikasi lama, dan mencatat transisi domain/status tanpa token |
| 22. Bukti akses registry tenant | complete | Fixture TenantResourceTest sesuai batas superadmin platform dan akses staf tenant tetap ditolak |
| 23. Batas editor identitas CMS | complete | WebsiteIdentity legacy hanya tersedia untuk website custom; builder tetap memakai draf/preview/publikasi |
| 24. Jalur keyboard landing | complete | WEB-04 memiliki skip link dan target fokus konten utama dengan regresi statis |
| 25. Penanggung jawab onboarding tenant | complete | TEN-04 menyimpan staf tenant penanggung jawab setup, memvalidasi scope server-side, dan menampilkannya di Pusat Setup |
| 26. Enforcement domain login tenant | complete | TEN-03 menolak login/launcher/panel pada domain custom belum terverifikasi dan tenant nonaktif; runtime boundary lulus 3 test/9 assertion |
| 27. Akses keyboard landing tenant | complete | CMS-03/WEB-04 menambahkan skip link dan target fokus untuk tema standar serta AlbaKids |
| 28. Akses preview draf tenant | complete | CMS-02 menegakkan signed URL, sesi, tenant ownership, staf tenant, dan permission sebelum membaca draf |
| 29. Tautan lokasi publik CMS | complete | CMS-01 meneruskan `maps_url` secara aman ke landing tenant dengan validasi protokol dan relasi eksternal |
| 30. Keamanan URL CTA tenant | complete | CMS-03 menormalisasi target CTA editor-controlled dan menolak scheme berbahaya sebelum render publik |
| 31. Dampak aktivasi modul tenant | complete | MOD-02 menampilkan dampak, dependency, dan sisa setup sebelum aksi pemasangan |
| 32. Ringkasan publikasi CMS | complete | CMS-02 merangkum perubahan draf terhadap versi publik sebelum konfirmasi terbit |
| 33. Status katalog modul | complete | MOD-01 membedakan modul tersedia, perlu dilengkapi, aktif, dan belum didukung tanpa membuka pemasangan terkunci |
| 34. Tautan resmi profil tenant | complete | CMS-01 menyediakan field tautan resmi tenant, allowlist HTTP(S), payload publik, dan render pada tema standar serta AlbaKids |
| 35. Akses keyboard halaman pendaftaran | complete | WEB-04 menerapkan skip link dan target fokus pada `/daftar` pusat dengan regresi kontrak yang diperluas |
| 36. Modul pada homepage pusat | complete | WEB-01 menampilkan nama, fungsi, dan CTA modul langsung pada landing utama |
| 37. Akses keyboard permukaan pusat | complete | WEB-04 menyamakan skip link dan target fokus pada halaman platform, eksplorasi, tentang, kontak, blog, dan layout legal |
| 38. Ukuran target navigasi pusat | complete | WEB-04 memberi tinggi minimum 24px pada tautan navigasi header/footer non-ikon |
| 39. Ukuran target navigasi tenant | complete | CMS-03/WEB-04 memberi tinggi minimum 24px pada tautan menu dan footer tema tenant bawaan |

## Next Step

Jalur MVP lokal sudah siap dicoba melalui `scripts/start-local.ps1` pada `http://127.0.0.1:8088`; endpoint dasar dan smoke 15 route lulus. Gate rilis eksternal tetap terpisah dan belum dibuktikan: executable Docker untuk config/health production, akses staging/Hostinger untuk health HTTP, serta keputusan source/commit bila Kanban Site harus memiliki versi tersimpan. Audit read-only GitHub mengonfirmasi `brontolano/pesantren-platform` dan HEAD `49b694966f6b9bd002913f050a5146e6dbff2067`; `origin/main` masih sama, sementara perubahan MVP belum di-commit. Tidak ada commit, push, atau deploy dalam scope saat ini.

## Acceptance gates

- PRD memiliki scope MVP dan batas eksplisit.
- Roadmap memiliki fase, requirement ID, dan gerbang selesai.
- To-do list dapat dipakai sebagai backlog.
- Catatan lokal menyebut keputusan, status, dan risiko.
- Kanban Site dibuat untuk melihat progress, log, dan backlog.
- Endpoint PPDB headless menolak host central, asing, domain sistem, custom domain yang belum diverifikasi, dan tenant nonaktif sebelum menyimpan data.
- Pemasangan modul tenant menolak dependency yang tidak terdaftar atau terkunci sebelum menulis `tenant_modules`.
- Form konsultasi pusat mengembalikan referensi stabil untuk key idempotensi yang sama dan menyediakan kanal tindak lanjut kontekstual.
- Form PPDB Inertia menolak domain website yang belum diverifikasi dan domain sistem sebelum render, validasi, insert, notifikasi, atau tracking.
- Blog pusat hanya mempublikasikan artikel yang sudah terbit; preview draf dibatasi superadmin dan host tenant ditolak.
- Aksi `PusatModul::pasang()` menolak staf tenant tanpa `manage_modules` sebelum menulis `tenant_modules`.
- TenantResource menampilkan status domain dan memverifikasi domain yang dipilih melalui relasi tenant, dengan instruksi TXT/`.well-known` saat bukti belum ditemukan.
- Pengumuman platform menampilkan target/isi sebelum publikasi; perubahan status hanya melalui aksi terkonfirmasi yang menjaga target `all` atau tenant tertentu.
- Inbox tenant mempertahankan pengumuman `mendesak` di folder utama dan menolak arsip melalui guard server-side tanpa melewati scope tenant.
- Tiket dukungan tenant dapat menyimpan satu lampiran privat dengan allowlist MIME/ukuran, metadata tenant+tiket, dan endpoint unduh berotorisasi.
- SupportDesk dapat memperbarui kategori, status, dan prioritas kasus melalui validasi server-side tanpa mengubah `tenant_id`.
- SupportDesk dapat menetapkan penanggung jawab hanya dari superadmin platform yang tervalidasi server-side tanpa mengubah `tenant_id`.
- Website Builder dapat mengembalikan draf ke tujuh section template awal dengan tema tenant yang valid tanpa mengubah versi terbit atau riwayat.
- Create/edit tenant meminta konfirmasi dan mencatat `tenant.created`/`tenant.updated` dengan snapshot terbatas tanpa password atau token verifikasi.
- Editor tenant memakai `contact_address` untuk alamat korespondensi internal dan tidak mencampurnya dengan alamat publik CMS.
- Verifikasi domain dapat memutar challenge, menghapus status verifikasi lama, dan mencatat hasil tanpa menyimpan token pada audit.
- Pusat Modul menampilkan modul `locked` sebagai belum didukung secara read-only, sementara modul yang dapat dipasang diberi label status yang jelas.
- Website Builder menyediakan tautan resmi kosong-by-default; hanya URL HTTP(S) yang lolos ke landing tenant dan schema `sameAs`.
- Halaman `/daftar` pusat memiliki jalur skip keyboard menuju konten utama yang dapat difokuskan.
- Homepage pusat menampilkan beberapa modul bernama, fungsi singkat, dan CTA menuju katalog ruang kerja lengkap.
- Permukaan publik pusat yang memiliki `<main id="main">` memakai skip link global dan `tabindex="-1"` pada target konten.
- Tautan navigasi header/footer pusat non-ikon memiliki target minimum 24px dengan focus-visible yang tetap terlihat.
