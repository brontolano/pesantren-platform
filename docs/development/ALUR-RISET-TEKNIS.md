# Alur Riset Teknis dan Pencarian Kode

Panduan untuk memakai Context7, Exa, dan `gh-grep` saat mengembangkan Pesantren.online. Ketiganya membantu menemukan referensi; sumber kebenaran implementasi tetap PRD, blueprint arsitektur, dependency lockfile, dan kode pada branch proyek yang sedang dikerjakan.

## Pilih alat sesuai pekerjaan

| Kebutuhan | Alat | Cara pakai |
| --- | --- | --- |
| Memastikan API, konfigurasi, atau perilaku versi library/framework | Context7 | Resolve nama library, lalu query satu konsep. Ambil versi dari `composer.lock`, `package-lock.json`, atau manifest terkait. |
| Mencari referensi eksternal terkini atau menemukan halaman resmi | Exa | Mulai dengan `web_search_exa`, utamakan dokumentasi resmi, lalu baca URL yang relevan dengan `web_fetch_exa`. |
| Membandingkan pola kode di repositori GitHub | `gh-grep` | Batasi owner dan repository, lalu beri `--include` yang sempit. Gunakan `--url` untuk membuka baris hasil. |
| Mencari di checkout lokal, termasuk perubahan belum commit | `rg` | Gunakan `rg`/`rg --files`; `gh-grep` membaca kode di GitHub dan tidak menggantikan pencarian lokal. |

## Urutan kerja

1. Periksa `git status`, baca requirement PRD yang terkait, lalu lihat pola lokal pada controller, service, model, permission, modul, dan test yang akan disentuh.
2. Jika pekerjaan bergantung pada API dependency, gunakan Context7 sebelum mengubah kode: panggil `resolve-library-id` dengan nama resmi dan tujuan yang spesifik; pilih ID yang paling cocok; lalu panggil `query-docs` untuk satu konsep dengan versi dari lockfile. Jika nama tool/library tidak ditemukan, catat keterbatasannya dan cari dokumentasi primer melalui Exa.
3. Gunakan Exa saat memerlukan fakta eksternal, dokumentasi yang mungkin berubah, atau perbandingan lintas sumber. Bedakan hasil pencarian dari isi halaman yang sudah dibaca dan tautkan sumber primer pada catatan riset.
4. Gunakan `gh-grep` hanya untuk pola lintas repositori atau branch/ref yang tersedia di GitHub. Cocokkan hasil dengan kode lokal sebelum mengambil keputusan.
5. Catat kesimpulan, file yang menjadi bukti, requirement ID bila ada, pemeriksaan yang dijalankan, serta hal yang masih belum terverifikasi.

## Menyiapkan dan menjalankan `gh-grep`

`gh-grep` adalah ekstensi GitHub CLI untuk mencari baris kode melalui GitHub API. Pasang hanya jika belum tersedia di mesin kerja:

```sh
gh extension install k1LoW/gh-grep
```

Batasi pencarian ke repository dan jalur yang diperlukan. Ganti placeholder owner dan nama repository sesuai remote GitHub proyek:

```sh
gh grep 'TenantContext' --include='app/**' --owner YOUR_GITHUB_OWNER --repo YOUR_REPOSITORY --url
gh grep 'tenant_id' --include='Modules/**' --owner YOUR_GITHUB_OWNER --repo YOUR_REPOSITORY --branch main
```

Pencarian `gh-grep` dapat lambat karena pemindaian dilakukan melalui GitHub API. Hasilnya juga dapat berbeda dari checkout lokal, terutama untuk perubahan yang belum tersedia pada ref GitHub. Untuk pola yang tersedia, lihat `--help` pada versi terpasang dan README resmi.

## Integrasi router profil agent

Skill proyek `pesantren-agent-routing` mencari profil di `.codex/agents/` berdasarkan nama, slug, deskripsi, atau topik, lalu memuat instruksi TOML terpilih. Profil kanonis Orchestrator pada workspace ini bernama `Agents Orchestrator`, berslug `agents-orchestrator`, dan tersimpan di `.codex/agents/agents-orchestrator.toml`. Deskripsi profil mengarahkan Orchestrator ke `AGENTS.md` dan panduan ini untuk aturan Context7, Exa, `gh-grep`, dan `rg`.

Direktori `.codex/` dikecualikan oleh Git pada proyek ini, sehingga profil lokal tidak otomatis tersedia di clone lain. Aturan bersama tetap dicatat di `AGENTS.md` dan dokumen ini; router harus meneruskannya saat profil dimuat.

Pemuatan profil memberi konteks instruksi kepada assistant yang sedang bekerja. Itu sendiri tidak membuat proses subagent terpisah. Klaim delegasi hanya dibuat jika mekanisme subagent host benar-benar digunakan.

## Batas data dan keputusan

- Jangan mengirim secret, kredensial, data santri, isi tiket sensitif, atau potongan data produksi ke Context7, Exa, prompt pencarian, atau GitHub.
- Jangan menganggap pola dari repositori lain cocok untuk tenancy Pesantren.online. Pastikan konteks tenant, otorisasi server, koneksi database, cache, queue, file, notifikasi, dan ekspor tetap benar di kode proyek.
- Hasil Context7 dan Exa menjadi bahan verifikasi. Periksa kembali keputusan terhadap dokumentasi resmi versi yang digunakan dan source code lokal.
- Riset eksternal tidak mengubah keputusan owner, requirement terbuka, atau batas release. Catat pertanyaan yang masih memerlukan keputusan.

## Referensi primer

- [Context7 overview](https://context7.com/docs/overview) dan [daftar klien MCP](https://context7.com/docs/resources/all-clients)
- [Exa MCP](https://exa.ai/docs/get-started/exa-mcp), [search best practices](https://exa.ai/docs/search/best-practices), dan [assistant search/fetch tools](https://exa.ai/docs/integrations/tool-calling/assistant-tools)
- [`k1LoW/gh-grep` README dan dokumentasi penggunaan](https://github.com/k1LoW/gh-grep)
