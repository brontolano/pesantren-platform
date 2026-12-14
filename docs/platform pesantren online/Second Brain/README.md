# Second Brain pesantren.online

Second Brain ini menyatukan catatan kerja, keputusan produk, referensi teknis, dan dokumentasi operasional `pesantren.online`. Gunakan alur C.O.D.E. untuk mengubah catatan mentah menjadi pengetahuan yang bisa dipakai.

## Status saat ini — 14 Desember 2026

- Development lokal menggunakan Docker Desktop Windows dari `C:\Users\User\AppData\Local\Programs\DockerDesktop`.
- Stack utama yang diverifikasi adalah `app`, PostgreSQL, dan Redis; health check aplikasi tersedia di `http://localhost:8000/up`.
- `n8n` dan `WAHA` belum diaktifkan. Keduanya tetap berada di profile Compose `notifikasi` dan hanya dijalankan setelah konfigurasi integrasi lokal disiapkan.
- Dokumentasi operasional yang menjadi acuan: [[Resources/Documentation/operations/LOCAL-TESTING|LOCAL-TESTING]] dan [[Resources/Documentation/operations/DEPLOY-VPS|DEPLOY-VPS]].
- Pekerjaan fitur aktif tetap berada di repository dan tidak dipindahkan ke vault; vault menyimpan konteks, keputusan, dan runbook yang dibutuhkan untuk melanjutkan development.
- Ringkasan handoff teknis lintas tim ada di [TEAM-CONTEXT](../../../development/TEAM-CONTEXT.md); gunakan bersama PRD Dashboard saat memulai pekerjaan baru.

## Konteks produk aktif — 13 Desember 2026

Pesantren.online diposisikan sebagai **ekosistem digital terintegrasi untuk lembaga pendidikan, keagamaan, dan sosial**. Brand Pesantren.online adalah pendekatan awal dan konteks pilot, bukan batas arsitektur. Fondasi platform harus dapat melayani perluasan ke madrasah, sekolah, yayasan, masjid, majelis, komunitas, lembaga sosial, KBIHU, dan organisasi serupa setelah kebutuhan divalidasi.

Gunakan [PRD Redesign Pesantren.online](../../product/PRD-REDESIGN-PESANTREN-ONLINE.md) sebagai sumber kebenaran konteks strategi, dan [Keputusan owner](../../development/OWNER-DECISIONS.md) untuk keputusan normatif. Ringkasan untuk semua tim:

- Satu codebase dan registry tenant; ruang kerja, data, file, cache, antrean, notifikasi, AI knowledge, ekspor, dan audit harus tetap terisolasi.
- Brand publik mempertahankan nuansa hijau, krem, emas, hangat, humanis, ilustratif, dan maskot Khadim.
- Dashboard `/platform` adalah pusat kendali pekerjaan dan kondisi ekosistem, bukan sekadar kumpulan menu.
- Modul dikelompokkan berdasarkan area kerja dan diaktifkan bertahap sesuai kebutuhan serta kesiapan lembaga.
- AI membantu dalam lingkup izin dan knowledge yang benar; AI tidak menggantikan persetujuan, audit, atau keputusan manusia.
- Benchmark ekosistem SaaS seperti Mekari dipakai untuk mempelajari modularitas dan integrasi, bukan untuk menyalin identitas visual.
- Pilot Asy-Syifaa dan tenant lama yang aktif di VPS tidak boleh diganggu; acceptance awal memakai lokal, data sintetis, atau staging terisolasi.

Dokumen implementasi rinci tetap menjadi pekerjaan repository. Second Brain menyimpan konteks dan keputusan agar tim produk, desain, frontend, backend, AI, QA, dan operasi memulai dari pemahaman yang sama.

## Alur C.O.D.E.

### Capture

Tangkap ide, keputusan, pertanyaan, temuan, dan tugas segera setelah muncul. Catat konteks singkat, tanggal, sumber, serta tindakan berikutnya bila ada.

### Organize

Tempatkan catatan berdasarkan kegunaan aktifnya:

- [[Projects|Projects]]: pekerjaan dengan hasil dan tenggat yang jelas.
- [[Areas|Areas]]: tanggung jawab berkelanjutan yang perlu dijaga.
- [[Resources|Resources]]: referensi, konsep, pola, dan bahan yang mungkin dipakai kembali.
- [[Archive|Archive]]: proyek selesai, keputusan lama, atau catatan yang tidak lagi aktif.

### Distill

Ringkas setiap catatan menjadi keputusan, poin inti, risiko, dan langkah berikutnya. Hapus duplikasi setelah memastikan informasi penting sudah dipindahkan ke catatan yang tepat.

### Express

Gunakan catatan untuk mengambil keputusan, menulis dokumentasi, menyelesaikan pekerjaan, membuat fitur, atau membagikan pengetahuan kepada tim.

## Aturan penempatan

- Satu catatan memiliki satu rumah utama.
- Proyek aktif berada di `Projects`, meskipun berkaitan dengan area atau referensi lain.
- Pindahkan catatan ke `Archive` setelah proyek selesai atau keputusan tidak lagi berlaku.
- Hubungkan catatan dengan tautan Obsidian, bukan menyalin isi yang sama ke banyak tempat.
- Tandai keputusan resmi dan sumbernya agar tidak tertukar dengan ide sementara.

## Aturan sinkronisasi Google Drive

- Google Drive menjadi salinan kerja bersama dan cadangan dokumen; repository tetap menjadi sumber kebenaran untuk dokumentasi teknis proyek.
- Sinkronisasi terjadwal memeriksa perubahan dari Drive dan vault lokal.
- Perubahan Drive diunduh terlebih dahulu. Perubahan lokal yang tidak konflik kemudian diunggah.
- Konflik nama atau isi tidak boleh ditimpa otomatis. Tandai untuk ditinjau dan pertahankan kedua versi sampai keputusan dibuat.
- Jangan menyinkronkan `.env`, kredensial, log autentikasi, data santri, `node_modules`, atau artefak build.
- Setelah sinkronisasi, periksa bahwa struktur PARA dan folder kategori tetap utuh.

## Pemicu kerja

- **Saat catatan baru dibuat:** Capture, beri judul yang jelas, lalu tempatkan di PARA.
- **Saat tugas mulai dikerjakan:** pindahkan ke `Projects` dan tambahkan hasil yang diharapkan serta tenggat.
- **Saat pekerjaan selesai:** lakukan Distill, tautkan hasilnya, lalu pindahkan proyek ke `Archive` bila sudah tidak aktif.
- **Setiap jam:** jalankan pemeriksaan sinkronisasi Drive sesuai aturan konflik dan pengecualian di atas.
- **Sebelum rilis atau keputusan besar:** perbarui catatan sumber, lakukan Distill, dan pastikan tautan ke dokumen terkait tersedia.
