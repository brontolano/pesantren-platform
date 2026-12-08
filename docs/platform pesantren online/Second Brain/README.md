# Second Brain pesantren.online

Second Brain ini menyatukan catatan kerja, keputusan produk, referensi teknis, dan dokumentasi operasional `pesantren.online`. Gunakan alur C.O.D.E. untuk mengubah catatan mentah menjadi pengetahuan yang bisa dipakai.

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
