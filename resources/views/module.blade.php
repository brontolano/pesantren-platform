@php
    $modules = [
        'resepsionis' => ['label' => 'Resepsionis', 'eyebrow' => 'Pintu pertama lembaga', 'title' => 'Sambut setiap kebutuhan dengan tenang.', 'description' => 'Kelola pendaftaran, layanan awal, dan arahkan setiap tamu ke ruang yang tepat.', 'detail' => 'Resepsionis menyatukan meja depan, pencatatan tamu, permintaan layanan, dan tindak lanjut agar setiap interaksi terasa tertata.', 'features' => ['Pencatatan tamu dan kebutuhan', 'Rujukan layanan ke tim terkait', 'Riwayat interaksi yang mudah dicari'], 'next' => 'kesantrian'],
        'kesantrian' => ['label' => 'Kesantrian', 'eyebrow' => 'Ruang tumbuh santri', 'title' => 'Data santri yang lebih terarah.', 'description' => 'Bangun layanan kesantrian yang rapi, hangat, dan mudah dipantau bersama.', 'detail' => 'Kesantrian membantu tim mengelola profil, status, layanan, dan perkembangan santri dari data yang sama dan terjaga.', 'features' => ['Profil dan status santri', 'Layanan wali dan pembinaan', 'Catatan perkembangan terpusat'], 'next' => 'sdm'],
        'sdm' => ['label' => 'SDM', 'eyebrow' => 'Orang di balik gerak lembaga', 'title' => 'Tim yang tumbuh bersama.', 'description' => 'Susun peran, perkembangan, dan koordinasi SDM dalam satu ruang kerja.', 'detail' => 'SDM memberi gambaran utuh tentang orang-orang yang menjalankan pesantren, dari data personal hingga pembagian peran dan pengembangan.', 'features' => ['Data pegawai dan peran', 'Dokumen dan riwayat kerja', 'Koordinasi serta evaluasi tim'], 'next' => 'sarpras'],
        'sarpras' => ['label' => 'Sarpras', 'eyebrow' => 'Ruang dan fasilitas', 'title' => 'Rawat ruang agar kerja tetap berjalan.', 'description' => 'Catat aset, kebutuhan, dan pemeliharaan fasilitas dengan lebih mudah.', 'detail' => 'Sarpras membuat aset, ruang, pengadaan, dan pemeliharaan lebih mudah dilacak sehingga kebutuhan lembaga tidak terlewat.', 'features' => ['Inventaris aset dan ruang', 'Permintaan kebutuhan', 'Jadwal pemeliharaan'], 'next' => 'komunikasi'],
        'komunikasi' => ['label' => 'Komunikasi', 'eyebrow' => 'Terhubung setiap hari', 'title' => 'Pesan yang sampai pada waktunya.', 'description' => 'Jaga aliran informasi antara lembaga, santri, wali, dan komunitas.', 'detail' => 'Komunikasi membantu lembaga menyampaikan informasi penting melalui alur yang jelas, terdokumentasi, dan mudah dipantau.', 'features' => ['Pengumuman terarah', 'Riwayat pesan dan respons', 'Informasi untuk wali dan komunitas'], 'next' => 'administrasi'],
        'administrasi' => ['label' => 'Administrasi', 'eyebrow' => 'Kerja yang tertata', 'title' => 'Kurangi pekerjaan yang berulang.', 'description' => 'Satukan alur dokumen, layanan, dan pekerjaan harian dalam satu sistem.', 'detail' => 'Administrasi merapikan pekerjaan rutin, dokumen, dan alur persetujuan agar tim dapat bekerja konsisten tanpa kehilangan konteks.', 'features' => ['Dokumen dan arsip terpusat', 'Alur tugas dan persetujuan', 'Pelacakan pekerjaan harian'], 'next' => 'akademik'],
        'akademik' => ['label' => 'Akademik', 'eyebrow' => 'Belajar dengan arah', 'title' => 'Ruang belajar yang lebih fokus.', 'description' => 'Kelola kurikulum, jadwal, guru, dan perkembangan pembelajaran secara menyeluruh.', 'detail' => 'Akademik menyatukan perencanaan belajar dan pelaksanaan kelas agar guru, pengelola, dan wali melihat perkembangan dengan arah yang sama.', 'features' => ['Jadwal dan pembagian kelas', 'Kurikulum serta pengajar', 'Catatan hasil belajar'], 'next' => 'keuangan'],
        'keuangan' => ['label' => 'Keuangan', 'eyebrow' => 'Amanah yang transparan', 'title' => 'Keuangan yang mudah dipahami.', 'description' => 'Buat pencatatan, perencanaan, dan laporan keuangan lebih tertib.', 'detail' => 'Keuangan membantu lembaga mencatat transaksi, merencanakan kebutuhan, dan menyusun laporan yang dapat dipertanggungjawabkan.', 'features' => ['Pencatatan pemasukan dan pengeluaran', 'Anggaran dan perencanaan', 'Laporan yang mudah ditinjau'], 'next' => 'pusat-kendali'],
        'pusat-kendali' => ['label' => 'Pusat Kendali', 'eyebrow' => 'Gambaran besar lembaga', 'title' => 'Putuskan dengan pandangan yang utuh.', 'description' => 'Lihat hal-hal penting yang sedang bergerak dan tentukan langkah berikutnya.', 'detail' => 'Pusat Kendali menyajikan ringkasan lintas modul agar pimpinan memahami kondisi lembaga dan memilih prioritas dengan lebih cepat.', 'features' => ['Ringkasan aktivitas lembaga', 'Indikator lintas modul', 'Prioritas dan tindak lanjut'], 'next' => 'resepsionis'],
    ];
    $catalogModules = [
        'core' => ['label' => 'Inti Sistem', 'group' => 'Inti & Fondasi'], 'kesantrian' => ['label' => 'Kesantrian', 'group' => 'Inti & Fondasi'], 'keuangan' => ['label' => 'Keuangan', 'group' => 'Inti & Fondasi'], 'notifikasi' => ['label' => 'Notifikasi WA', 'group' => 'Inti & Fondasi'], 'cms' => ['label' => 'Website & CMS', 'group' => 'Inti & Fondasi'], 'ppdb' => ['label' => 'PPDB', 'group' => 'Publik & Relasi'], 'portal_wali' => ['label' => 'Portal Wali', 'group' => 'Publik & Relasi'], 'ledger' => ['label' => 'Buku Besar', 'group' => 'Keuangan & Akuntansi'], 'pajak' => ['label' => 'Pajak', 'group' => 'Keuangan & Akuntansi'], 'payroll' => ['label' => 'Payroll', 'group' => 'Keuangan & Akuntansi'], 'pembiayaan' => ['label' => 'Pembiayaan', 'group' => 'Keuangan & Akuntansi'], 'pengadaan' => ['label' => 'Pengadaan', 'group' => 'Logistik & Usaha'], 'akademik' => ['label' => 'Akademik', 'group' => 'Pendidikan & Mutu'], 'asrama' => ['label' => 'Asrama', 'group' => 'Kesantrian & Asrama'], 'tahfidz' => ['label' => 'Tahfidz', 'group' => 'Pendidikan & Mutu'], 'kesehatan' => ['label' => 'Kesehatan & Konseling', 'group' => 'Kesantrian & Asrama'], 'kegiatan' => ['label' => 'Kegiatan & Perizinan', 'group' => 'Kesantrian & Asrama'], 'mutu' => ['label' => 'Mutu / SYAMIL', 'group' => 'Pendidikan & Mutu'], 'crm' => ['label' => 'CRM & Penawaran', 'group' => 'Publik & Relasi'], 'koperasi' => ['label' => 'Koperasi / POS', 'group' => 'Logistik & Usaha'], 'file_storage' => ['label' => 'File Storage', 'group' => 'Logistik & Usaha'], 'ai' => ['label' => 'AI Khadim Digital', 'group' => 'Logistik & Usaha'],
    ];
    foreach ($catalogModules as $key => $item) {
        $modules[$key] ??= ['label' => $item['label'], 'eyebrow' => $item['group'], 'title' => $item['label'].' yang mengikuti kesiapan lembaga.', 'description' => 'Ruang kerja '.$item['label'].' untuk membantu lembaga menata pekerjaan sesuai kebutuhan.', 'detail' => $item['label'].' menjadi bagian dari ekosistem modular pesantren.online yang dapat diaktifkan bertahap sesuai konteks lembaga.', 'features' => ['Alur kerja yang lebih terarah', 'Data tersusun dalam satu ruang', 'Dapat dikembangkan sesuai kebutuhan'], 'next' => 'core'];
    }
    $catalogDetails = [
        'core' => ['title' => 'Satu fondasi untuk kerja lembaga yang tertata.', 'description' => 'Kelola identitas lembaga, akses pengguna, struktur unit, dan pengaturan dasar dari satu fondasi yang aman.', 'detail' => 'Inti Sistem menjadi titik awal ekosistem: ia menyatukan identitas lembaga, peran pengguna, struktur kerja, dan aturan akses agar setiap modul bekerja dalam konteks yang sama.', 'features' => ['Identitas dan struktur unit lembaga', 'Peran, akses, dan ruang kerja pengguna', 'Pengaturan dasar yang menjadi fondasi modul lain']],
        'kesantrian' => ['title' => 'Data santri yang terarah dan siap dilayani.', 'description' => 'Satukan profil, status, layanan, dan riwayat pembinaan santri agar tim bekerja dengan konteks yang lengkap.', 'detail' => 'Kesantrian membantu lembaga menjaga perjalanan santri sejak terdaftar, dibina, dilayani, hingga menyelesaikan masa belajar dengan data yang tertib dan mudah ditelusuri.', 'features' => ['Biodata dan status santri', 'Layanan wali dan pembinaan', 'Riwayat perkembangan yang terpusat']],
        'keuangan' => ['title' => 'Keuangan yang mudah dipahami dan dipertanggungjawabkan.', 'description' => 'Catat transaksi, susun anggaran, dan siapkan laporan yang membantu pengurus menjaga amanah.', 'detail' => 'Keuangan memberi tim satu tempat untuk mencatat arus kas dan melihat kondisi dana secara berkala tanpa kehilangan hubungan antara transaksi, program, dan unit lembaga.', 'features' => ['Pemasukan dan pengeluaran', 'Anggaran dan rencana kebutuhan', 'Laporan yang siap ditinjau']],
        'notifikasi' => ['title' => 'Informasi penting sampai pada waktunya.', 'description' => 'Atur pengiriman pesan yang relevan kepada wali, santri, pengurus, dan komunitas melalui alur yang terdokumentasi.', 'detail' => 'Notifikasi WA membantu lembaga memilih penerima, menjaga templat pesan, dan menelusuri komunikasi penting agar informasi tidak tercecer di antara banyak kanal.', 'features' => ['Pesan terarah berdasarkan penerima', 'Templat dan jadwal pengiriman', 'Riwayat status komunikasi']],
        'cms' => ['title' => 'Wajah publik lembaga yang mudah dikelola.', 'description' => 'Terbitkan informasi, program, berita, dan layanan lembaga tanpa bergantung pada proses teknis yang rumit.', 'detail' => 'Website & CMS mengubah pekerjaan publikasi menjadi alur yang jelas: tulis, tinjau, terbitkan, dan perbarui informasi lembaga dari satu ruang.', 'features' => ['Halaman profil dan layanan', 'Artikel, berita, dan pengumuman', 'Alur konten yang konsisten']],
        'ppdb' => ['title' => 'Penerimaan peserta didik yang lebih tertata.', 'description' => 'Kelola pendaftaran, seleksi, komunikasi, dan tindak lanjut calon peserta didik dalam satu alur.', 'detail' => 'PPDB membantu panitia mengurangi pekerjaan berulang dengan formulir, status pendaftar, pemeriksaan berkas, dan komunikasi yang tersusun sejak awal.', 'features' => ['Formulir dan data pendaftar', 'Tahapan seleksi dan status', 'Komunikasi calon peserta didik']],
        'portal_wali' => ['title' => 'Jembatan informasi lembaga dan keluarga.', 'description' => 'Berikan akses informasi yang relevan kepada wali tanpa membuka data yang tidak semestinya.', 'detail' => 'Portal Wali menghadirkan pengalaman layanan yang lebih tenang bagi keluarga: informasi santri, agenda, pengumuman, dan komunikasi berada dalam konteks yang tepat.', 'features' => ['Informasi santri dan agenda', 'Pengumuman untuk wali', 'Akses berbasis peran']],
        'ledger' => ['title' => 'Buku besar yang dapat ditelusuri.', 'description' => 'Susun pencatatan akuntansi dengan jejak yang jelas dari transaksi hingga laporan.', 'detail' => 'Buku Besar memberi kerangka akuntansi untuk mengelompokkan transaksi, meninjau saldo, dan menyiapkan informasi keuangan yang lebih konsisten.', 'features' => ['Akun dan jurnal transaksi', 'Saldo dan periode laporan', 'Jejak pencatatan yang jelas']],
        'pajak' => ['title' => 'Administrasi pajak yang lebih siap.', 'description' => 'Bantu tim menata data, jadwal, dan dokumen pajak agar kewajiban administratif tidak terlewat.', 'detail' => 'Pajak menjadi ruang kerja untuk mengumpulkan data pendukung dan menjaga kalender kewajiban pajak tetap terlihat oleh pihak yang bertanggung jawab.', 'features' => ['Data pendukung pajak', 'Kalender dan pengingat kewajiban', 'Arsip dokumen administratif']],
        'payroll' => ['title' => 'Penggajian tim yang tertib.', 'description' => 'Siapkan proses penggajian yang konsisten dengan data pegawai, komponen upah, dan riwayat pembayaran.', 'detail' => 'Payroll membantu lembaga mengurangi pekerjaan manual dalam menghitung dan mencatat penggajian dengan aturan yang dapat ditinjau ulang.', 'features' => ['Data pegawai dan komponen upah', 'Periode dan riwayat pembayaran', 'Ringkasan penggajian']],
        'pembiayaan' => ['title' => 'Rencana pembiayaan yang lebih jelas.', 'description' => 'Kelola cicilan, jadwal pembayaran, dan status pembiayaan dengan informasi yang mudah dipantau.', 'detail' => 'Pembiayaan membantu lembaga menjaga hubungan antara rencana pembayaran, penerimaan, dan tindak lanjut agar keputusan keuangan lebih terukur.', 'features' => ['Rencana dan jadwal cicilan', 'Status pembayaran', 'Riwayat dan tindak lanjut']],
        'pengadaan' => ['title' => 'Kebutuhan barang mengikuti prioritas.', 'description' => 'Tata permintaan, persetujuan, pembelian, dan penerimaan barang dalam satu alur kerja.', 'detail' => 'Pengadaan membuat kebutuhan unit lebih mudah dibandingkan, disetujui, dan dilacak sampai barang diterima sehingga belanja lembaga lebih terarah.', 'features' => ['Permintaan kebutuhan unit', 'Persetujuan dan prioritas', 'Riwayat pembelian dan penerimaan']],
        'akademik' => ['title' => 'Ruang belajar yang memiliki arah.', 'description' => 'Kelola jadwal, kelas, pengajar, kurikulum, dan catatan hasil belajar dengan konteks yang sama.', 'detail' => 'Akademik menyatukan perencanaan dan pelaksanaan pembelajaran agar pengelola, guru, santri, dan wali melihat perkembangan dengan arah yang selaras.', 'features' => ['Kelas, jadwal, dan pengajar', 'Kurikulum dan materi', 'Catatan hasil belajar']],
        'asrama' => ['title' => 'Kehidupan asrama yang lebih terarah.', 'description' => 'Catat kamar, penempatan, izin, dan kebutuhan penghuni asrama dalam satu ruang kerja.', 'detail' => 'Asrama membantu pengurus memahami kondisi hunian dan pergerakan santri tanpa bergantung pada catatan terpisah yang mudah tertinggal.', 'features' => ['Kamar dan penempatan santri', 'Perizinan dan kepulangan', 'Catatan kebutuhan asrama']],
        'tahfidz' => ['title' => 'Setoran dan murojaah yang terpantau.', 'description' => 'Bantu pembina melihat ritme hafalan, setoran, dan perkembangan santri secara bertahap.', 'detail' => 'Tahfidz memberi ruang bagi pembina untuk mencatat setoran, mengamati konsistensi, dan menyusun tindak lanjut pembinaan hafalan.', 'features' => ['Target dan capaian hafalan', 'Setoran dan murojaah', 'Catatan pembinaan santri']],
        'kesehatan' => ['title' => 'Layanan kesehatan hadir dengan konteks.', 'description' => 'Catat kunjungan, keluhan, tindak lanjut, dan kebutuhan konseling secara aman dan terarah.', 'detail' => 'Kesehatan & Konseling membantu tim menjaga riwayat layanan yang diperlukan tanpa menghilangkan batas akses terhadap informasi sensitif.', 'features' => ['Kunjungan dan keluhan', 'Tindak lanjut layanan', 'Akses data berbasis peran']],
        'kegiatan' => ['title' => 'Agenda dan perizinan bergerak dalam satu alur.', 'description' => 'Rencanakan kegiatan, kelola peserta, dan pantau perizinan tanpa memecah informasi di banyak tempat.', 'detail' => 'Kegiatan & Perizinan memberi lembaga cara yang lebih tertib untuk mengumumkan agenda, mengumpulkan izin, dan melihat status pelaksanaan.', 'features' => ['Agenda dan penanggung jawab', 'Pendaftaran dan peserta', 'Perizinan dan status kegiatan']],
        'mutu' => ['title' => 'Kebiasaan mutu tumbuh dari data yang rapi.', 'description' => 'Bantu tim menata evaluasi, temuan, dan tindak lanjut sebagai kebiasaan perbaikan yang berkelanjutan.', 'detail' => 'Mutu / SYAMIL mengubah evaluasi menjadi siklus kerja yang dapat dilihat: rencanakan, ukur, temukan gap, tindak lanjuti, dan tinjau kembali.', 'features' => ['Indikator dan evaluasi', 'Temuan dan rencana perbaikan', 'Tindak lanjut yang terdokumentasi']],
        'crm' => ['title' => 'Relasi donatur, jemaah, dan mitra tetap terawat.', 'description' => 'Kelola profil relasi, komunikasi, program, dan tindak lanjut dengan pendekatan yang lebih manusiawi.', 'detail' => 'CRM & Penawaran membantu lembaga mengingat konteks hubungan dan menjaga komunikasi tetap relevan tanpa memperlakukan relasi sekadar daftar kontak.', 'features' => ['Profil relasi dan riwayat', 'Program dan penawaran', 'Tindak lanjut komunikasi']],
        'koperasi' => ['title' => 'Unit usaha bertumbuh dengan catatan yang rapi.', 'description' => 'Kelola produk, transaksi, stok, dan laporan unit usaha lembaga secara bertahap.', 'detail' => 'Koperasi / POS membantu unit usaha pesantren bekerja lebih tertib dari pencatatan barang hingga ringkasan penjualan dan kebutuhan stok.', 'features' => ['Produk dan persediaan', 'Transaksi penjualan', 'Ringkasan unit usaha']],
        'file_storage' => ['title' => 'Arsip lembaga tersusun dan mudah dicari.', 'description' => 'Simpan dokumen dengan struktur, akses, dan konteks yang membantu tim menemukan berkas saat dibutuhkan.', 'detail' => 'File Storage menjadi rumah arsip digital lembaga dengan pengelompokan, batas akses, dan kebiasaan penamaan yang lebih konsisten.', 'features' => ['Folder dan metadata dokumen', 'Akses berbasis peran', 'Pencarian arsip yang terarah']],
        'ai' => ['title' => 'Asisten digital yang tetap berada dalam kendali lembaga.', 'description' => 'Gunakan bantuan AI untuk merangkum, menyusun, dan menemukan informasi dengan tata kelola yang jelas.', 'detail' => 'AI Khadim Digital dirancang sebagai pendamping kerja: membantu tugas yang berulang dan mempercepat pemahaman tanpa menggantikan keputusan pengurus.', 'features' => ['Bantuan menyusun dan merangkum', 'Pencarian konteks kerja', 'Tata kelola penggunaan AI']],
    ];
    foreach ($catalogDetails as $key => $detail) {
        $modules[$key] = array_merge($modules[$key], $detail);
    }
    // Nama aset mengikuti slug halaman agar mudah diaudit dan dipelihara.
    $mascotPose = 'mascot-'.$slug.'.png';
    $modules = array_intersect_key($modules, $catalogModules);
    $catalogKeys = array_keys($catalogModules);
    foreach ($catalogKeys as $catalogIndex => $catalogKey) {
        $modules[$catalogKey]['next'] = $catalogKeys[($catalogIndex + 1) % count($catalogKeys)];
    }
    $module = $modules[$slug];
    $moduleAudience = [
        'core' => 'Pimpinan, admin utama, dan pengelola akses lembaga.', 'kesantrian' => 'Pengasuh, musyrif, wali kelas, dan layanan santri.', 'keuangan' => 'Bendahara, pengurus unit, dan pimpinan lembaga.', 'notifikasi' => 'Admin komunikasi, wali, santri, dan komunitas.', 'cms' => 'Tim humas, sekretariat, dan pengelola website.', 'ppdb' => 'Panitia penerimaan, calon peserta didik, dan wali.', 'portal_wali' => 'Wali santri dan petugas layanan keluarga.', 'ledger' => 'Bendahara dan penanggung jawab pembukuan.', 'pajak' => 'Admin keuangan dan penanggung jawab kepatuhan.', 'payroll' => 'Pengelola SDM, bendahara, dan pimpinan.', 'pembiayaan' => 'Bendahara, wali, dan pengelola program pembiayaan.', 'pengadaan' => 'Unit pemohon, pejabat persetujuan, dan logistik.', 'akademik' => 'Kepala madrasah, guru, wali kelas, dan santri.', 'asrama' => 'Pengurus asrama, musyrif, dan wali santri.', 'tahfidz' => 'Pembina tahfidz, pengajar, dan santri.', 'kesehatan' => 'Petugas kesehatan, konselor, dan pengasuh.', 'kegiatan' => 'Panitia kegiatan, pembina, santri, dan wali.', 'mutu' => 'Pimpinan, tim mutu, dan penanggung jawab program.', 'crm' => 'Pengelola relasi, donatur, mitra, dan komunitas.', 'koperasi' => 'Pengelola unit usaha, kasir, dan pengurus koperasi.', 'file_storage' => 'Sekretariat, admin, dan seluruh pemilik dokumen.', 'ai' => 'Pimpinan, admin, dan tim yang membutuhkan pendamping kerja.',
    ][$slug] ?? 'Pengelola lembaga dan tim yang terkait dengan modul ini.';
    $moduleOutcome = [
        'core' => 'Struktur lembaga, pengguna, dan izin menjadi fondasi yang konsisten.', 'kesantrian' => 'Riwayat layanan dan perkembangan santri lebih mudah ditelusuri.', 'keuangan' => 'Arus dana dan laporan dapat ditinjau dengan konteks yang jelas.', 'notifikasi' => 'Informasi penting tercatat, terarah, dan sampai kepada penerima yang tepat.', 'cms' => 'Informasi publik lembaga lebih terjaga, mutakhir, dan mudah ditemukan.', 'ppdb' => 'Status calon peserta didik terlihat dari pendaftaran sampai tindak lanjut.', 'portal_wali' => 'Wali menerima informasi yang relevan tanpa membuka data berlebih.', 'ledger' => 'Jurnal dan saldo memiliki jejak pencatatan yang rapi.', 'pajak' => 'Dokumen dan tenggat administratif lebih mudah dikendalikan.', 'payroll' => 'Penggajian berjalan konsisten dengan riwayat yang dapat diperiksa.', 'pembiayaan' => 'Jadwal, pembayaran, dan tindak lanjut pembiayaan lebih terukur.', 'pengadaan' => 'Kebutuhan barang dapat diprioritaskan dan dilacak sampai diterima.', 'akademik' => 'Rencana belajar, pelaksanaan kelas, dan hasil belajar berada dalam satu konteks.', 'asrama' => 'Penempatan, izin, dan kebutuhan penghuni asrama tidak tercecer.', 'tahfidz' => 'Target, setoran, dan pembinaan hafalan terlihat bertahap.', 'kesehatan' => 'Layanan kesehatan dan konseling tercatat dengan batas akses yang tepat.', 'kegiatan' => 'Agenda, peserta, dan perizinan bergerak dalam satu alur.', 'mutu' => 'Temuan dan perbaikan dapat ditinjau sebagai siklus yang berkelanjutan.', 'crm' => 'Relasi dan tindak lanjut tetap memiliki konteks, bukan sekadar daftar kontak.', 'koperasi' => 'Stok, transaksi, dan ringkasan unit usaha lebih mudah dipantau.', 'file_storage' => 'Dokumen tersimpan dengan struktur, metadata, dan akses yang jelas.', 'ai' => 'Pekerjaan berulang lebih cepat disiapkan dengan kendali manusia tetap utama.',
    ][$slug] ?? 'Pekerjaan modul menjadi lebih tertata dan mudah ditinjau.';
    $moduleArticle = [
        'core' => ['problem' => 'Banyak lembaga memulai dengan data pengguna, unit, dan izin yang tersebar. Inti Sistem menyatukan fondasi tersebut sebelum pekerjaan operasional dibagi ke modul lain.', 'flow' => ['Tetapkan identitas dan unit lembaga.', 'Buat peran serta ruang kerja pengguna.', 'Atur izin sesuai tanggung jawab.', 'Tinjau akses sebelum modul lain diaktifkan.']],
        'kesantrian' => ['problem' => 'Data santri sering berpindah antara buku, spreadsheet, dan percakapan pribadi. Kesantrian membuat riwayat layanan tetap berada dalam satu konteks yang dapat dipertanggungjawabkan.', 'flow' => ['Daftarkan profil dan status santri.', 'Catat layanan, pembinaan, dan perubahan penting.', 'Bagikan informasi yang memang dibutuhkan wali atau pengasuh.', 'Tinjau riwayat untuk menentukan pendampingan berikutnya.']],
        'keuangan' => ['problem' => 'Pencatatan kas yang terlambat membuat pengurus sulit melihat kondisi dana sebenarnya. Keuangan menghubungkan transaksi, anggaran, dan laporan agar keputusan tidak hanya berdasarkan perkiraan.', 'flow' => ['Tetapkan periode dan pos kebutuhan.', 'Catat pemasukan serta pengeluaran dengan bukti.', 'Periksa saldo dan realisasi anggaran.', 'Susun laporan untuk tinjauan pengurus.']],
        'notifikasi' => ['problem' => 'Informasi penting mudah tenggelam ketika dikirim dari banyak nomor dan grup. Notifikasi WA memberi alur komunikasi yang terarah, terdokumentasi, dan tetap menghormati konteks penerima.', 'flow' => ['Pilih segmen penerima dan tujuan pesan.', 'Gunakan templat yang sudah ditinjau.', 'Kirim atau jadwalkan pesan pada waktu yang tepat.', 'Pantau status dan tindak lanjuti pesan yang gagal.']],
        'cms' => ['problem' => 'Informasi publik yang tidak terbarui dapat membuat calon wali dan mitra kehilangan kepercayaan. Website & CMS membantu tim mengelola isi secara konsisten tanpa menunggu pekerjaan teknis setiap saat.', 'flow' => ['Susun halaman, berita, atau program.', 'Tinjau isi dan status publikasi.', 'Terbitkan ke kanal publik lembaga.', 'Perbarui informasi ketika program atau layanan berubah.']],
        'ppdb' => ['problem' => 'Panitia sering mengulang pemeriksaan data dan menjawab pertanyaan yang sama karena status pendaftar tidak terlihat bersama. PPDB merapikan perjalanan calon peserta didik dari formulir sampai keputusan.', 'flow' => ['Buka formulir dan periode penerimaan.', 'Periksa data serta berkas calon peserta didik.', 'Pindahkan pendaftar melalui tahapan seleksi.', 'Kirim keputusan dan catat tindak lanjut.']],
        'portal_wali' => ['problem' => 'Wali membutuhkan informasi yang jelas, tetapi lembaga tetap harus menjaga batas akses. Portal Wali menyediakan jembatan layanan yang relevan tanpa membuka data milik pihak lain.', 'flow' => ['Hubungkan wali dengan santri yang tepat.', 'Tampilkan agenda, pengumuman, atau status layanan.', 'Sediakan kanal tindak lanjut yang terarah.', 'Audit akses dan informasi yang terlihat.']],
        'ledger' => ['problem' => 'Laporan keuangan sulit dipercaya ketika transaksi tidak memiliki akun dan jejak yang konsisten. Buku Besar memberi struktur pembukuan yang dapat ditelusuri dari jurnal sampai ringkasan.', 'flow' => ['Susun bagan akun dan periode.', 'Catat jurnal dari transaksi yang sah.', 'Periksa saldo dan koreksi dengan jejak.', 'Tutup periode dan baca laporan.']],
        'pajak' => ['problem' => 'Kewajiban administratif dapat terlewat ketika dokumen dan tenggat tersimpan di tempat berbeda. Pajak membantu tim menjaga daftar kewajiban tetap terlihat tanpa menggantikan penilaian profesional.', 'flow' => ['Tentukan jenis kewajiban dan periode.', 'Kumpulkan data serta dokumen pendukung.', 'Periksa tenggat dan penanggung jawab.', 'Simpan bukti pelaporan atau tindak lanjut.']],
        'payroll' => ['problem' => 'Penggajian manual rentan salah ketika komponen upah dan perubahan pegawai tidak tercatat seragam. Payroll membuat proses berulang lebih konsisten dan mudah diperiksa.', 'flow' => ['Tetapkan data pegawai dan komponen upah.', 'Pilih periode penggajian.', 'Periksa perhitungan dan pengecualian.', 'Catat pembayaran serta riwayatnya.']],
        'pembiayaan' => ['problem' => 'Jadwal cicilan dan pembayaran sering terpisah dari catatan penerimaan. Pembiayaan membantu pengurus melihat komitmen, status, dan tindak lanjut dalam satu alur.', 'flow' => ['Buat rencana pembiayaan dan jadwal.', 'Catat pembayaran yang diterima.', 'Tandai keterlambatan atau perubahan.', 'Tinjau saldo dan rencana berikutnya.']],
        'pengadaan' => ['problem' => 'Belanja yang tidak melalui alur permintaan dan persetujuan menyulitkan lembaga mengendalikan prioritas. Pengadaan membuat kebutuhan unit terlacak sampai barang diterima.', 'flow' => ['Unit mengajukan kebutuhan dan alasan.', 'Penanggung jawab memeriksa prioritas serta anggaran.', 'Pesanan dibuat dan dipantau.', 'Barang diterima lalu dicatat.']],
        'akademik' => ['problem' => 'Jadwal, kelas, pengajar, dan hasil belajar yang terpisah membuat pendampingan santri kehilangan arah. Akademik menyatukan perencanaan belajar dengan catatan pelaksanaannya.', 'flow' => ['Tetapkan tahun, kelas, dan kurikulum.', 'Susun jadwal serta penanggung jawab pembelajaran.', 'Catat kehadiran atau hasil belajar.', 'Gunakan rekap untuk tindak lanjut pembelajaran.']],
        'asrama' => ['problem' => 'Perubahan kamar, izin, dan kebutuhan penghuni sulit dipantau bila hanya mengandalkan catatan jaga. Asrama memberi pengurus pandangan yang lebih tertib atas kehidupan hunian.', 'flow' => ['Siapkan blok, kamar, dan kapasitas.', 'Tempatkan santri sesuai aturan lembaga.', 'Catat izin, kepulangan, atau kebutuhan.', 'Tinjau kondisi hunian bersama pengasuh.']],
        'tahfidz' => ['problem' => 'Target hafalan akan sulit dibina jika setoran dan murojaah hanya diingat secara lisan. Tahfidz membantu pembina melihat ritme perkembangan tanpa menghilangkan peran talaqqi dan bimbingan langsung.', 'flow' => ['Tetapkan halaqah dan target santri.', 'Catat setoran serta hasil murojaah.', 'Berikan catatan pembinaan yang spesifik.', 'Tinjau capaian untuk menetapkan target berikutnya.']],
        'kesehatan' => ['problem' => 'Riwayat keluhan dan tindak lanjut kesehatan perlu dicatat dengan hati-hati serta dibatasi kepada petugas yang berwenang. Modul ini membantu layanan tetap berkesinambungan tanpa mengorbankan privasi.', 'flow' => ['Catat kunjungan dan kebutuhan layanan.', 'Tentukan tindak lanjut oleh petugas terkait.', 'Simpan catatan sesuai batas akses.', 'Tinjau kasus yang memerlukan pendampingan lanjutan.']],
        'kegiatan' => ['problem' => 'Agenda, peserta, dan perizinan mudah tidak sinkron ketika dikelola oleh panitia yang berbeda. Kegiatan & Perizinan membuat seluruh pihak melihat status yang sama.', 'flow' => ['Buat agenda dan penanggung jawab.', 'Buka pendaftaran atau daftar peserta.', 'Kelola izin dan perubahan status.', 'Catat pelaksanaan serta evaluasi.']],
        'mutu' => ['problem' => 'Evaluasi sering berhenti sebagai dokumen, bukan kebiasaan perbaikan. Mutu / SYAMIL membantu lembaga menghubungkan indikator, temuan, keputusan, dan tindak lanjut.', 'flow' => ['Tetapkan indikator dan periode evaluasi.', 'Kumpulkan bukti serta temuan.', 'Susun rencana perbaikan dengan pemilik tugas.', 'Tinjau kemajuan dan ulangi siklus.']],
        'crm' => ['problem' => 'Hubungan dengan donatur, jemaah, dan mitra kehilangan konteks ketika hanya disimpan sebagai daftar kontak. CRM & Penawaran membantu tim merawat relasi secara relevan dan beretika.', 'flow' => ['Bangun profil dan konteks relasi.', 'Catat interaksi atau kebutuhan yang disepakati.', 'Tawarkan program yang relevan.', 'Jadwalkan tindak lanjut dan tinjau hasilnya.']],
        'koperasi' => ['problem' => 'Unit usaha pesantren membutuhkan catatan stok dan transaksi yang sederhana tetapi dapat dipercaya. Koperasi / POS membantu kasir dan pengurus melihat operasi harian tanpa memisahkan data penjualan dari persediaan.', 'flow' => ['Daftarkan produk, harga, dan stok awal.', 'Catat transaksi penjualan.', 'Periksa perubahan stok dan kas.', 'Tinjau ringkasan untuk keputusan unit usaha.']],
        'file_storage' => ['problem' => 'Arsip digital cepat menjadi sulit dicari ketika nama, folder, dan hak akses tidak disepakati. File Storage membangun kebiasaan dokumentasi yang rapi sejak berkas dibuat.', 'flow' => ['Tetapkan struktur folder dan metadata.', 'Unggah dokumen pada konteks yang tepat.', 'Atur siapa yang boleh melihat atau mengubah.', 'Cari, gunakan, dan arsipkan versi dokumen dengan jejak.']],
        'ai' => ['problem' => 'AI dapat mempercepat pekerjaan, tetapi jawaban yang tidak diperiksa atau data yang terlalu sensitif dapat menimbulkan risiko. AI Khadim Digital menempatkan bantuan otomatis di bawah kendali manusia dan tata kelola lembaga.', 'flow' => ['Pilih tugas yang aman untuk dibantu.', 'Berikan konteks secukupnya tanpa data berlebihan.', 'Tinjau hasil dan koreksi sebelum digunakan.', 'Catat keputusan manusia serta batas penggunaan.']],
    ][$slug] ?? ['problem' => 'Modul ini membantu lembaga mengubah pekerjaan yang tersebar menjadi alur yang lebih tertib, dapat ditinjau, dan sesuai tanggung jawab.', 'flow' => ['Siapkan konteks lembaga.', 'Jalankan proses utama.', 'Periksa hasil dan status.', 'Tentukan tindak lanjut.']];
    $moduleDeps = collect(\App\Support\ModuleSetupMap::deps($slug))
        ->map(fn (string $key): string => $catalogModules[$key]['label'] ?? $key)
        ->values()
        ->all();
    $modulePrerequisite = $moduleDeps !== []
        ? 'Membutuhkan '.implode(', ', $moduleDeps).'. Pastikan struktur unit dan peran pengguna sudah disiapkan.'
        : 'Mulai dari Inti Sistem dan siapkan data dasar lembaga sesuai alur kerja modul.';
    $moduleRelatedKeys = array_values(array_unique(array_merge(
        \App\Support\ModuleSetupMap::deps($slug),
        [$module['next']]
    )));
    $previous = array_search($slug, array_keys($modules), true);
    $moduleKeysForNavigation = array_keys($modules);
    $previousSlug = $previous === 0 ? $moduleKeysForNavigation[count($moduleKeysForNavigation) - 1] : $moduleKeysForNavigation[$previous - 1];
    $moduleKeys = array_keys($modules);
    $moduleIcons = ['resepsionis' => 'door-enter', 'kesantrian' => 'users', 'sdm' => 'users-group', 'sarpras' => 'building-warehouse', 'komunikasi' => 'message-circle', 'administrasi' => 'file-description', 'akademik' => 'school', 'keuangan' => 'wallet', 'pusat-kendali' => 'dashboard'];
    foreach (array_keys($catalogModules) as $catalogKey) {
        $moduleIcons[$catalogKey] ??= 'apps';
    }
    $moduleIndex = array_search($slug, $moduleKeys, true);
    $progress = (($moduleIndex + 1) / count($moduleKeys)) * 100;
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $module['description'] }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $module['label'] }} · pesantren.online">
    <meta property="og:description" content="{{ $module['description'] }}">
    <title>{{ $module['label'] }} · pesantren.online</title>
    @include('partials.public-structured-data', ['name' => $module['label'].' · pesantren.online', 'description' => $module['description'], 'url' => url()->current()])
    @include('partials.favicon')
    @vite(['resources/css/public-home.css'])
    <style>
        .module-body{opacity:1}.module-page{min-height:100svh;background:#102d26;color:#f7f1e7;display:grid;grid-template-columns:minmax(320px,.82fr) minmax(0,1.18fr);overflow:hidden}
        .module-copy{display:flex;flex-direction:column;justify-content:center;padding:clamp(40px,8vw,120px) clamp(28px,7vw,110px);position:relative;z-index:2;background:transparent;text-shadow:0 2px 18px #071a14aa}.module-brand{position:absolute;top:28px;left:clamp(28px,7vw,110px);color:#f7f1e7;text-decoration:none;font-weight:800;letter-spacing:-.04em}.module-brand span{color:#d9a52e}
        .module-copy .eyebrow{color:#d9a52e;margin-bottom:22px}.module-copy h1{max-width:590px;margin:0;font:700 clamp(46px,5.5vw,84px)/.94 var(--display);letter-spacing:-.06em}.module-copy h1 em{color:#d9a52e;font-style:italic}.module-copy p:not(.eyebrow){max-width:460px;color:#f7f1e7cc;margin:28px 0;font-size:17px}.module-status{font-size:11px!important;letter-spacing:.14em;text-transform:uppercase;color:#f7f1e7!important}.module-actions{display:flex;align-items:center;gap:18px;flex-wrap:wrap;margin-top:22px}.module-actions a{display:inline-flex;align-items:center;min-height:46px;padding:0 18px;font-size:12px;font-weight:800}.module-actions .primary{background:#d9a52e;color:#102d26}.module-actions .secondary{border:1px solid #f7f1e766;color:#f7f1e7}.module-art{min-height:100svh;position:relative;background:#eadfce}.module-art img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center}.module-art:after{content:'';position:absolute;inset:0;background:linear-gradient(90deg,#102d26 0%,#102d2670 9%,transparent 30%),linear-gradient(0deg,#102d2630,transparent 40%);pointer-events:none}.module-nav{position:absolute;left:clamp(28px,7vw,110px);bottom:32px;z-index:3;display:flex;gap:14px}.module-nav a{color:#f7f1e7cc;font-size:12px;text-decoration:none}.module-nav a:hover{color:#d9a52e}@media(max-width:800px){.module-page{display:block}.module-copy{min-height:58svh;padding:100px 24px 42px;background:linear-gradient(0deg,#102d26 74%,#102d2600)}.module-copy h1{font-size:clamp(44px,12vw,70px)}.module-copy p:not(.eyebrow){font-size:15px}.module-art{height:52svh;min-height:0}.module-art:after{background:linear-gradient(0deg,#102d2690,transparent 48%)}}
    </style>
    <style>
        /* Keep module covers at the same native ratio as the building map. */
        .module-copy { background: transparent !important; }
        .module-art:after { background: linear-gradient(90deg, #102d2620, transparent 28%) !important; }
        .module-copy { background: linear-gradient(90deg, #102d26c7 0%, #102d266b 62%, transparent 100%) !important; }
        .module-copy h1 { max-width: 500px; font-size: clamp(42px, 4.8vw, 70px); line-height: .98; }
        .module-copy p:not(.eyebrow) { max-width: 390px; margin: 24px 0; font-size: 16px; line-height: 1.55; color: #fffdf5e8; }
        .module-actions { display: none; }
        .module-nav { bottom: 24px; }
        .module-sections { background: #f7f1e7; color: #102d26; }
        .module-switcher, .module-detail { max-width: 1180px; margin: 0 auto; padding: clamp(34px, 6vw, 76px) clamp(24px, 5vw, 72px); }
        .module-switcher { display:grid; grid-template-columns:repeat(6,minmax(0,1fr)); gap:10px; border-bottom:1px solid #102d2620; }
        .module-switcher a { min-height:44px; display:flex; align-items:center; justify-content:center; padding:10px 12px; color:#102d2699; background:#fffdf8; font-size:12px; line-height:1.2; text-align:center; text-decoration:none; border:1px solid #102d2620; border-radius:12px; transition:background .2s ease,color .2s ease,border-color .2s ease,transform .2s ease; }
        .module-switcher a[aria-current="page"] { color:#f7f1e7; border-color:#102d26; background:#102d26; box-shadow:0 8px 18px #102d2620; }
        .module-switcher a:hover { color:#102d26; border-color:#d9a52e; background:#d9a52e33; transform:translateY(-1px); }
        .module-detail { max-width:900px; display:block; margin:0 auto; padding-top:clamp(52px,8vw,100px); padding-bottom:clamp(72px,10vw,132px); }
        .module-detail-article { max-width:820px; margin:0 auto; }
        .module-detail-heading { display:flex; align-items:center; gap:16px; margin-bottom:34px; padding-bottom:22px; border-bottom:1px solid #102d2620; }
        .module-detail-heading .eyebrow { margin:0 0 6px; color:#087a58; }
        .module-detail-kicker { margin:0 !important; color:#102d2666 !important; font-size:10px !important; font-weight:800; letter-spacing:.15em; line-height:1.2 !important; }
        .module-icon { width:64px; height:64px; flex:0 0 64px; display:grid; place-items:center; background:#102d26; color:#d9a52e; font-size:28px; border-radius:16px; }
        .module-detail-copy { min-width:0; }
        .module-detail h2 { max-width:820px; margin:0 0 24px; font:700 clamp(32px,4.5vw,62px)/1.02 var(--display); letter-spacing:-.055em; }
        .module-detail p { max-width: 650px; color: #102d26b3; font-size: 17px; line-height: 1.7; }
        .module-detail-lead { max-width:760px; margin:0 0 26px; color:#102d26d9 !important; font-size:20px !important; line-height:1.45 !important; }
        .module-detail-prose { max-width:760px !important; margin:0 0 30px; color:#102d26c7 !important; font-size:17px !important; line-height:1.75 !important; }
        .module-detail-meta { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; max-width:760px; margin-top:28px; }
        .module-detail-meta article { padding:18px; border:1px solid #102d2620; background:#fffdf8; }
        .module-detail-meta span { display:block; margin-bottom:9px; color:#087a58; font-size:10px; font-weight:800; letter-spacing:.14em; text-transform:uppercase; }
        .module-detail-meta strong { display:block; color:#102d26; font-size:13px; line-height:1.45; }
        .module-detail-prerequisite { max-width:760px; margin-top:12px; padding:15px 18px; background:#e7f0e9; border-left:3px solid #087a58; }
        .module-detail-prerequisite span { display:block; margin-bottom:6px; color:#087a58; font-size:10px; font-weight:800; letter-spacing:.14em; text-transform:uppercase; }
        .module-detail-prerequisite strong { color:#102d26; font-size:13px; line-height:1.45; }
        .module-features { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-top: 30px; padding: 0; list-style: none; }
        .module-features li { padding: 18px; border-top: 2px solid #d9a52e; color: #102d26; font-size: 14px; font-weight: 700; }
        .module-detail-bottom { display:grid; grid-template-columns:minmax(0,1.15fr) minmax(220px,.85fr); gap:42px; margin-top:64px; padding-top:34px; border-top:1px solid #102d2620; }
        .module-related-list { display:grid; gap:8px; margin:0; padding:0; list-style:none; }
        .module-related-list li a { display:flex; align-items:baseline; justify-content:space-between; gap:16px; padding:13px 0; color:#102d26; text-decoration:none; border-bottom:1px solid #102d2618; }
        .module-related-list strong { font-size:14px; }
        .module-related-list span { color:#087a58; font-size:11px; }
        .module-detail-note { align-self:start; padding:20px; background:#e7f0e9; }
        .module-detail-note p:last-child { margin:0; color:#102d26c7; font-size:14px; line-height:1.65; }
        .module-article-section { max-width:760px; margin:52px 0 0; }
        .module-article-section h3 { margin:0 0 14px; color:#102d26; font:700 clamp(24px,3vw,34px)/1.08 var(--display); letter-spacing:-.035em; }
        .module-article-section p { max-width:none; margin:0 0 16px; }
        .module-article-section p:last-child { margin-bottom:0; }
        .module-article-list { display:grid; gap:10px; margin:0; padding-left:22px; color:#102d26c7; font-size:16px; line-height:1.65; }
        .module-article-list li::marker { color:#087a58; font-weight:800; }
        @media(max-width:800px){ .module-detail{padding-top:40px;padding-bottom:72px}.module-detail-heading{margin-bottom:26px}.module-detail h2{font-size:clamp(30px,9vw,48px)}.module-detail-meta{grid-template-columns:1fr}.module-features{grid-template-columns:1fr}.module-detail-bottom{grid-template-columns:1fr;gap:28px;margin-top:46px}.module-switcher{grid-template-columns:repeat(2,minmax(0,1fr));padding-block:24px;gap:8px}.module-switcher a{min-height:42px;padding-inline:8px;font-size:11px} }
        .module-page { position: relative; display: block; min-height: 0; }
        .module-copy { position: absolute; inset: 0 auto 0 0; width: 52%; min-height: 0; }
        .module-art { width: 100%; aspect-ratio: 1939 / 811; min-height: 0; margin: 0; }
        .module-catalog-art { display:grid; place-items:center; width:100%; height:100%; min-height:420px; background:#f4eee2; }
        .module-catalog-art img { width:min(42vw,420px); height:min(42vw,420px); object-fit:contain; }
        @media (max-width: 800px) {
            .module-copy { position: relative; inset: auto; width: 100%; min-height: 58svh; }
            .module-art { aspect-ratio: 1939 / 811; height: auto; min-height: 0; }
            .module-catalog-art { min-height:52svh; }
            .module-catalog-art img { width:min(64vw,320px); height:min(64vw,320px); }
        }
        .module-cover-art { position:relative; min-height:clamp(480px, 62vw, 760px); aspect-ratio:auto; overflow:visible; background:#102d26; }
        .module-cover-bg { position:absolute; inset:0; background-position:center; background-size:cover; transform:scale(1.02); filter:saturate(.78) contrast(.94); }
        .module-cover-overlay { position:absolute; inset:0; background:linear-gradient(90deg,#102d26e8 0%,#102d26b8 28%,#102d2645 62%,#102d2610 100%),linear-gradient(0deg,#102d26b0 0%,transparent 42%); }
        .module-hero-visual { position:absolute; z-index:2; top:50%; right:0; width:50%; aspect-ratio:3 / 2; transform:translateY(-50%); padding:clamp(22px, 3vw, 44px); box-sizing:border-box; display:flex; align-items:center; justify-content:center; overflow:visible; }
        .module-hero-mascot { position:relative; display:block; width:100%; height:auto !important; max-width:100%; max-height:100%; aspect-ratio:auto; object-fit:contain; object-position:center; transform:scale(.88); transform-origin:center; overflow:visible; filter:drop-shadow(0 22px 28px #071a1470); }
        .module-hero-visual { pointer-events:none; }
        .module-detail-label { margin:0 0 16px; color:#087a58; font-size:11px; font-weight:800; letter-spacing:.16em; }
        .module-infographic { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-top:14px; }
        .module-infographic article { padding:20px 16px; border-top:2px solid #d9a52e; background:#fffdf8; }
        .module-infographic span { color:#087a58; font:800 24px/1 var(--display); }
        .module-infographic p { margin:22px 0 0; color:#102d26c7; font-size:13px; line-height:1.55; }
        .module-inti-sistem .module-cover-overlay, .module-core .module-cover-overlay { background:linear-gradient(90deg,#102d26ed 0%,#075b56b8 45%,#d9a52e20 100%),linear-gradient(0deg,#102d26b0,transparent 50%); }
        .module-kesantrian .module-cover-overlay, .module-asrama .module-cover-overlay, .module-tahfidz .module-cover-overlay { background:linear-gradient(90deg,#102d26ee 0%,#145b5aab 48%,#087a5830 100%),linear-gradient(0deg,#102d26b0,transparent 50%); }
        .module-keuangan .module-cover-overlay, .module-ledger .module-cover-overlay, .module-pajak .module-cover-overlay, .module-payroll .module-cover-overlay, .module-pembiayaan .module-cover-overlay { background:linear-gradient(90deg,#102d26ee 0%,#244d42b8 48%,#d9a52e38 100%),linear-gradient(0deg,#102d26b0,transparent 50%); }
        .module-akademik .module-cover-overlay, .module-mutu .module-cover-overlay, .module-file-storage .module-cover-overlay { background:linear-gradient(90deg,#102d26ee 0%,#345d55b8 48%,#e8f3ef2e 100%),linear-gradient(0deg,#102d26b0,transparent 50%); }
        .module-ppdb .module-cover-overlay, .module-portal-wali .module-cover-overlay, .module-crm .module-cover-overlay, .module-notifikasi .module-cover-overlay { background:linear-gradient(90deg,#102d26ee 0%,#075b56b8 48%,#d9a52e30 100%),linear-gradient(0deg,#102d26b0,transparent 50%); }
        .module-pengadaan .module-cover-overlay, .module-koperasi .module-cover-overlay, .module-kegiatan .module-cover-overlay, .module-kesehatan .module-cover-overlay, .module-ai .module-cover-overlay, .module-cms .module-cover-overlay { background:linear-gradient(90deg,#102d26ee 0%,#194b43b8 48%,#d9a52e28 100%),linear-gradient(0deg,#102d26b0,transparent 50%); }
        .module-cta { display:grid; grid-template-columns:minmax(0,1fr) auto; align-items:end; gap:40px; padding:clamp(70px,9vw,120px) max(24px,calc((100% - 1180px)/2)); background:#075b56; color:#f7f1e7; }
        .module-cta h2 { max-width:760px; margin:10px 0 14px; font:700 clamp(38px,5vw,68px)/.96 var(--display); letter-spacing:-.055em; }
        .module-cta h2 em { color:#d9a52e; }
        .module-cta p:last-child { max-width:620px; margin:0; color:#d5e4da; font-size:16px; line-height:1.6; }
        .module-cta-button { display:inline-flex; align-items:center; gap:8px; padding:15px 20px; background:#f7f1e7; color:#102d26; font-size:12px; font-weight:800; white-space:nowrap; }
        @media(max-width:800px){ .module-cover-art{min-height:680px;overflow:visible}.module-cover-overlay{background:linear-gradient(0deg,#102d26ee 0%,#102d266e 48%,#102d2630 100%)}.module-hero-visual{top:auto;right:0;bottom:0;width:100%;aspect-ratio:3 / 2;transform:none;padding:12px 18px 20px}.module-hero-mascot{transform:scale(.9)}.module-infographic{grid-template-columns:repeat(2,1fr);gap:10px}.module-cta{grid-template-columns:1fr;gap:28px}.module-cta-button{width:max-content} }
        @media(max-width:520px){ .module-infographic{grid-template-columns:1fr} }
    </style>
</head>
<body class="site-home module-body module-{{ str_replace('_', '-', $slug) }}" data-module-page data-module-slug="{{ $slug }}">
<a class="skip-link" href="#main">Lewati ke isi utama</a>
@include('partials.public-header')
<main id="main" class="module-page" tabindex="-1">
    <section class="module-copy" aria-labelledby="module-title">
        <p class="eyebrow"><i class="ti ti-{{ $moduleIcons[$slug] }}" aria-hidden="true"></i> {{ $module['eyebrow'] }}</p>
        <p class="module-status">Roadmap — perlu validasi</p>
        <h1 id="module-title">{{ $module['title'] }}</h1>
        <p>{{ $module['description'] }}</p>
        <div class="module-actions" aria-label="Navigasi modul">
            <a class="primary module-transition-link" href="{{ route('public.module.'.$module['next']) }}">Lanjut ke {{ $modules[$module['next']]['label'] }} <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
            <a class="secondary module-transition-link" href="{{ route('public.module.'.$previousSlug) }}"><i class="ti ti-arrow-left" aria-hidden="true"></i> {{ $modules[$previousSlug]['label'] }}</a>
        </div>
    </section>
    <figure class="module-art module-cover-art">
        <div class="module-cover-bg" role="img" aria-label="Cover ruang kerja {{ $module['label'] }}" style="background-image:url('{{ asset('images/landing/modules/'.$slug.'.png') }}')"></div>
        <div class="module-cover-overlay" aria-hidden="true"></div>
        <div class="module-hero-visual" aria-label="Maskot pendamping {{ $module['label'] }}">
            <img class="module-hero-mascot" src="{{ asset('assets/brand/'.$mascotPose) }}" alt="Maskot khadim digital pesantren.online" width="100%" height="100%">
        </div>
        <figcaption class="sr-only">{{ $module['label'] }}</figcaption>
    </figure>
    <nav class="module-nav" aria-label="Progres modul"><span class="module-progress" aria-label="Modul {{ $moduleIndex + 1 }} dari {{ count($moduleKeys) }}"><span style="width: {{ $progress }}%"></span></span><span class="module-counter">{{ str_pad($moduleIndex + 1, 2, '0', STR_PAD_LEFT) }} / {{ str_pad(count($moduleKeys), 2, '0', STR_PAD_LEFT) }}</span></nav>
</main>
<section class="module-sections" aria-label="Informasi {{ $module['label'] }}">
    <nav class="module-switcher" aria-label="Modul lain">
        @foreach($moduleKeys as $key)
            <a href="{{ route('public.module.'.$key) }}" @if($key === $slug) aria-current="page" @endif>{{ $modules[$key]['label'] }}</a>
        @endforeach
    </nav>
    <article class="module-detail" aria-labelledby="module-detail-title">
        <div class="module-detail-article">
            <header class="module-detail-heading">
                <div class="module-icon"><i class="ti ti-{{ $moduleIcons[$slug] }}" aria-hidden="true"></i></div>
                <div><p class="eyebrow">{{ $module['label'] }}</p><p class="module-detail-kicker">GAMBARAN RUANG KERJA</p></div>
            </header>
            <h2 id="module-detail-title">{{ $module['detail'] }}</h2>
            <p class="module-detail-lead">{{ $module['description'] }}</p>
            <p class="module-detail-label">MENGAPA MODUL INI PENTING</p>
            <p class="module-detail-prose">{{ $moduleArticle['problem'] }}</p>
            <section class="module-article-section" aria-labelledby="module-role-title">
                <h3 id="module-role-title">Apa yang dikerjakan {{ $module['label'] }}?</h3>
                <p>{{ $module['detail'] }}</p>
                <p>Ruang kerja ini membantu {{ strtolower($moduleAudience) }} membagi pekerjaan dengan jelas. Data awal disiapkan oleh petugas yang berwenang, diperiksa oleh penanggung jawab, lalu digunakan sebagai dasar layanan dan keputusan lembaga.</p>
            </section>
            <div class="module-detail-meta">
                <article><span>Digunakan oleh</span><strong>{{ $moduleAudience }}</strong></article>
                <article><span>Output utama</span><strong>{{ $moduleOutcome }}</strong></article>
            </div>
            <div class="module-detail-prerequisite"><span>Prasyarat kesiapan</span><strong>{{ $modulePrerequisite }}</strong></div>
            <section class="module-article-section" aria-labelledby="module-readiness-title">
                <h3 id="module-readiness-title">Apa yang perlu disiapkan?</h3>
                <p>{{ $modulePrerequisite }} Pastikan nama unit, periode kerja, pemilik proses, dan aturan akses sudah disepakati sebelum data dimasukkan. Dengan begitu, perubahan status dapat ditelusuri dan tidak bergantung pada satu orang saja.</p>
            </section>
            <p class="module-detail-label module-flow-heading">CARA KERJA DI LEMBAGA</p>
            <div class="module-infographic" aria-label="Alur kerja {{ $module['label'] }}">
                @foreach($moduleArticle['flow'] as $flowIndex => $flowStep)
                    <article><span>{{ str_pad($flowIndex + 1, 2, '0', STR_PAD_LEFT) }}</span><p>{{ $flowStep }}</p></article>
                @endforeach
            </div>
            <p class="module-detail-label module-feature-heading">KEMAMPUAN UTAMA</p>
            <ul class="module-features">
                @foreach($module['features'] as $feature)<li>{{ $feature }}</li>@endforeach
            </ul>
            <section class="module-article-section" aria-labelledby="module-output-title">
                <h3 id="module-output-title">Hasil yang dapat diperiksa</h3>
                <p>{{ $moduleOutcome }} Hasil tersebut sebaiknya ditinjau pada ritme yang disepakati lembaga, bukan hanya ketika ada masalah. Rekap, status, dan riwayat memberi pengurus bahan untuk menentukan tindak lanjut yang dapat dijelaskan kepada tim terkait.</p>
            </section>
            <section class="module-article-section" aria-labelledby="module-safety-title">
                <h3 id="module-safety-title">Batas akses dan keamanan data</h3>
                <p>Setiap pengguna hanya perlu melihat data yang mendukung tugasnya. Admin mengatur peran, petugas memperbarui data sesuai kewenangan, dan pimpinan meninjau hasil tanpa mengambil alih seluruh pekerjaan operasional. Untuk data santri, kesehatan, keuangan, dan komunikasi keluarga, gunakan akses berbasis peran serta hindari membagikan salinan ke kanal pribadi.</p>
            </section>
            <section class="module-article-section" aria-labelledby="module-faq-title">
                <h3 id="module-faq-title">Bagaimana memulai {{ $module['label'] }}?</h3>
                <p>Mulai dari satu proses yang paling sering dikerjakan dan pilih seorang pemilik proses. Siapkan data awal, uji alur dengan beberapa pengguna, periksa hasilnya, lalu perluas pemakaian setelah tim memahami tanggung jawab dan batas akses masing-masing.</p>
            </section>
            <div class="module-detail-bottom">
                <div>
                    <p class="module-detail-label">MODUL TERKAIT</p>
                    <p class="module-detail-prose">{{ $module['label'] }} tidak berdiri sendiri. Hubungkan dengan ruang kerja berikut untuk menjaga aliran data dan tanggung jawab tetap jelas.</p>
                    <ul class="module-related-list">
                        @foreach($moduleRelatedKeys as $relatedKey)
                            @if(isset($modules[$relatedKey]))
                                <li><a href="{{ route('public.module.'.$relatedKey) }}"><strong>{{ $modules[$relatedKey]['label'] }}</strong><span>Lihat hubungan kerja dan kesiapan modul →</span></a></li>
                            @endif
                        @endforeach
                    </ul>
                </div>
                <div class="module-detail-note">
                    <p class="module-detail-label">CATATAN PENERAPAN</p>
                    <p>Mulai dari satu alur yang paling sering dikerjakan. Tetapkan siapa yang menyiapkan data, siapa yang memeriksa, dan siapa yang menerima hasil. Perluas ruang kerja setelah kebiasaan dasar berjalan konsisten.</p>
                </div>
            </div>
        </div>
    </article>
</section>
<section class="module-cta" aria-labelledby="module-cta-title">
    <div>
        <p class="eyebrow">SIAP MENATA {{ strtoupper($module['label']) }}?</p>
        <h2 id="module-cta-title">Mulai dari pekerjaan yang paling <em>dekat.</em></h2>
        <p>Bahas ruang kerja yang sesuai kebutuhan lembaga, lalu rencanakan langkah berikutnya saat tim sudah siap.</p>
    </div>
    <a class="module-cta-button" href="{{ route('public.register') }}">Konsultasikan kebutuhan <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
</section>
@include('partials.public-footer')
<script>
(() => { document.querySelectorAll('a[href]').forEach((a)=>a.addEventListener('click',(e)=>{if(e.metaKey||e.ctrlKey||e.shiftKey||e.altKey||a.target==='_blank')return;}))})();
</script>
</body>
</html>
