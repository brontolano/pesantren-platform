@php
    $floors = [
        [
            'Penerimaan', '#ffbd79', 'Ikuti alur calon santri dari pendaftaran sampai pengumuman seleksi.',
            [
                ['PPDB', 'Panitia memeriksa berkas dan mencatat hasil seleksi.', 0],
                ['Perkenalan', 'Calon pengguna melihat cara kerja platform di meja resepsionis.', -70],
                ['CMS', 'Pengelola situs menerbitkan profil, kabar, dan informasi pendaftaran.', 70],
            ],
        ],
        [
            'Kurikulum', '#f2ce83', 'Lihat bagaimana pengajar menyiapkan jadwal dan memantau pembelajaran.',
            [
                ['Akademik', 'Pengajar menyusun jadwal, mencatat presensi, dan mengisi nilai.', -70],
                ['Tahfidz', 'Pembimbing mencatat setoran hafalan dan menentukan target berikutnya.', 70],
            ],
        ],
        [
            'Santri', '#53dec2', 'Kenali ruang yang dipakai pengurus untuk mendampingi santri.',
            [
                ['Kesantrian', 'Staf tata usaha memperbarui profil dan riwayat santri.', -70],
                ['Kesehatan', 'Petugas UKS mencatat kunjungan, obat, dan rujukan.', 0],
                ['Kegiatan', 'Pembina menyusun agenda dan mencatat peserta kegiatan.', 70],
            ],
        ],
        [
            'Ustadz', '#96b7ff', 'Lihat pembagian tugas pengajar dan pekerjaan tim administrasi.',
            [
                ['Kepegawaian inti', 'Admin menata akun, peran, serta akses pengurus dan pengajar.', -70],
                ['Payroll', 'Staf kepegawaian menyiapkan penggajian dan slip.', 70],
            ],
        ],
        [
            'Keuangan', '#7ce5fa', 'Ikuti pekerjaan bendahara dari tagihan sampai laporan.',
            [
                ['Keuangan', 'Bendahara memeriksa tagihan dan mencatat pembayaran.', -125],
                ['Ledger', 'Akuntan memeriksa jurnal dan buku besar.', -65],
                ['Pajak', 'Petugas menyiapkan catatan dan laporan pajak.', 0],
                ['Pengadaan', 'Tim pengadaan meninjau permintaan dan mencatat penerimaan barang.', 65],
                ['Pembiayaan', 'Staf memantau pengajuan dan jadwal pembayaran pembiayaan.', 125],
            ],
        ],
        [
            'Asrama', '#c1a9fa', 'Lihat pekerjaan musyrif dalam mendampingi santri di asrama.',
            [
                ['Asrama', 'Musyrif mengatur penempatan kamar, kapasitas, dan presensi asrama.', 0],
            ],
        ],
        [
            'Command Center', '#56f5da', 'Intip pekerjaan tim platform dan ringkasan layanan pesantren.',
            [
                ['Mutu', 'Tim mutu meninjau temuan dan memantau tindak lanjut.', -70],
                ['Notifikasi', 'Operator menyiapkan pengumuman dan memeriksa status pengiriman.', 0],
                ['AI', 'Pengurus memakai Khadim Digital sebagai pendamping tugas.', 70],
            ],
        ],
    ];
@endphp

<section class="building-hero" aria-labelledby="building-title">
    <div class="building-hero__copy">
<p class="building-hero__label"><span aria-hidden="true"></span> RUANG DIGITAL UNTUK LEMBAGA ISLAM</p>
         <h1 id="building-title">Kerja lembaga lebih tertata, tanpa kehilangan cara yang dipercaya.</h1>
         <p>Jelajahi ruang digital untuk website lembaga, pekerjaan pengurus, layanan wali, dan modul yang dapat diaktifkan sesuai kesiapan.</p>
         <div class="building-hero__highlights" aria-label="Keunggulan Pesantren.online">
             <span><i data-lucide="check-circle-2" aria-hidden="true"></i> Mulai dari kebutuhan utama</span>
             <span><i data-lucide="smartphone" aria-hidden="true"></i> Nyaman dari HP</span>
             <span><i data-lucide="shield-check" aria-hidden="true"></i> Akses sesuai peran</span>
         </div>
<div class="building-hero__actions">
             <a class="building-start" href="#tur-gedung">Jelajahi ruang <span aria-hidden="true">↓</span></a>
             <a class="building-hero__secondary" href="#mulai">Ceritakan kebutuhan <span aria-hidden="true">↗</span></a>
         </div>
         <div class="building-hero__proof" aria-label="Ringkasan manfaat">
             <div><strong>1 ruang</strong><span>untuk kerja lembaga</span></div>
             <div><strong>bertahap</strong><span>sesuai kesiapan</span></div>
             <div><strong>terarah</strong><span>dengan pendampingan</span></div>
         </div>
    </div>
    <img
        class="building-hero__render"
        src="{{ asset('assets/landing/gedung-pesantren.webp') }}"
        alt="Render isometrik gedung Pesantren.online dengan tujuh lantai, lift kaca, dan papan nama di atap."
        width="450"
        height="504"
        fetchpriority="high"
    >
</section>

<section id="tur-gedung" class="building-tour" data-building-tour aria-label="Tur gedung Pesantren.online">
    <div class="building-stage">
        <nav class="building-floors" aria-label="Pilih lantai">
            @foreach ($floors as $index => [$name, $accent])
                <a href="#lantai-{{ $index + 1 }}" data-floor-link="{{ $index }}">
                    <span>{{ $index + 1 }}</span>{{ $name }}
                </a>
            @endforeach
        </nav>
        <div class="building-view">
            <img src="{{ asset('assets/landing/gedung-pesantren.webp') }}" alt=""
                aria-hidden="true" width="450" height="504" loading="lazy">
            <canvas hidden tabindex="0" data-building-canvas aria-label="Tampilan gedung interaktif"
                aria-describedby="building-controls-help"></canvas>
        </div>
        <div hidden class="building-controls" data-building-controls>
            <button type="button" data-build-action="left" aria-label="Putar ke kiri">←</button>
            <button type="button" data-build-action="reset">Seluruh gedung</button>
            <button type="button" data-build-action="right" aria-label="Putar ke kanan">→</button>
            <button type="button" data-build-action="pause" aria-pressed="false">Jeda animasi</button>
        </div>
        <p id="building-controls-help" class="building-help">Pilih lantai, lalu buka kartu modul untuk melihat kegiatannya.</p>
    </div>

    <div class="building-chapters">
        @foreach ($floors as $index => [$name, $accent, $description, $modules])
            <section class="building-chapter" id="lantai-{{ $index + 1 }}" data-building-floor
                data-name="{{ $name }}" data-accent="{{ $accent }}" style="--floor-accent: {{ $accent }}">
                <div class="building-room-card">
                    <p class="building-chapter__level">Lantai {{ $index + 1 }}</p>
                    <h2>{{ $name }}</h2>
                    <p>{{ $description }}</p>
                    <div class="building-modules">
                        @foreach ($modules as [$module, $activity, $position])
                            <details data-building-room="{{ $position }}">
                                <summary>{{ $module }}</summary>
                                <p>{{ $activity }}</p>
                            </details>
                        @endforeach
                    </div>
                </div>
            </section>
        @endforeach
    </div>
</section>
