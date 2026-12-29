<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Pesantren Online membantu pesantren dan lembaga Islam menata data, tugas, dan kabar dalam satu tempat.">
    <meta name="theme-color" content="#102d26">
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:title" content="pesantren.online · Platform digital untuk pesantren dan lembaga Islam">
    <meta property="og:description" content="Pendamping digital dengan ruang kerja modular dan isolasi data per lembaga yang bertumbuh sesuai kesiapan.">
    <meta property="og:image" content="{{ asset('images/hero-workspace-social.jpg') }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" type="image/png" href="{{ asset('logo/logo-icon.png') }}">
    <title>Pesantren Online · Kerja rapi. Layanan berarti.</title>
    @include('partials.public-structured-data', ['name' => 'pesantren.online · Platform digital untuk pesantren dan lembaga Islam', 'description' => 'Pendamping digital dengan ruang kerja modular dan isolasi data per lembaga yang bertumbuh sesuai kesiapan.', 'url' => url('/')])
    @vite(['resources/css/app.css', 'resources/css/template-reference.css', 'resources/js/public-home.js'])
</head>
<body>
<a class="skip-link" href="#konten">Lewati ke isi utama</a>
<main id="konten" class="home-shell" tabindex="-1">
    <header class="home-nav">
        <a class="home-nav-brand" href="#beranda">
            <img src="{{ asset('logo/logo-primary.png') }}" alt="Pesantren Online" width="180" height="45">
        </a>
        <nav aria-label="Navigasi utama">
            <a href="#beranda">Beranda</a>
            <a href="#manfaat">Manfaat</a>
            <a href="#konteks">Untuk siapa</a>
            <a href="#cara">Cara mulai</a>
            <a href="#faq">Tanya jawab</a>
        </nav>
        <div class="home-nav-actions">
            <a class="home-nav-login" href="{{ route('login') }}">Masuk</a>
            <a class="home-nav-register" href="{{ route('public.register') }}">Daftar</a>
        </div>
    </header>

    <section id="beranda" class="home-hero home-hero-image">
        <div class="home-hero-copy">
            <span class="sh-badge">Platform untuk lembaga Islam</span>
            <h1>Kerja rapi.<br><em>Layanan berarti.</em></h1>
            <p>Satukan data, tugas, dan kabar lembaga dalam satu tempat yang mudah dipakai bersama.</p>
            <div class="hero-buttons">
                <a class="sh-button sh-button-primary" href="{{ route('public.register') }}">
                    Ceritakan kebutuhan Anda <span aria-hidden="true">↗</span>
                </a>
                <a class="sh-button sh-button-outline" href="#manfaat">Lihat cara kerjanya ↓</a>
            </div>
        </div>
    </section>

    <section id="manfaat" class="home-section benefits">
        <div class="section-heading benefits-heading">
            <span class="sh-badge sh-badge-muted">Kenapa Pesantren Online</span>
            <h2>Kerja pengurus<br><em>jadi lebih ringan.</em></h2>
            <p id="landing-video-summary">Data lebih rapi, tugas lebih jelas, dan kabar lebih mudah dibagikan.</p>
        </div>
        <div class="benefit-video sh-card">
            <video controls playsinline preload="none" aria-label="Pengenalan Pesantren Online"
                   aria-describedby="landing-video-summary" poster="{{ asset('images/landing/pesantren-online-video-thumbnail.png') }}">
                <source src="{{ asset('images/landing/Introduction Pesantren Online.mp4') }}" type="video/mp4">
                <a href="{{ asset('images/landing/Introduction Pesantren Online.mp4') }}">Buka video pengenalan</a>
            </video>
        </div>
        <div class="benefit-grid">
            @foreach ([
                ['Kerja lebih rapi', 'Data santri, jadwal, dan tugas pengurus tersimpan di satu tempat.'],
                ['Kabar lebih mudah sampai', 'Informasi lembaga dapat dibagikan kepada wali, santri, pengurus, dan jamaah.'],
                ['Mulai sedikit demi sedikit', 'Pilih kebutuhan penting, lalu tambah bagian lain saat sudah siap.'],
            ] as [$title, $description])
                <article class="sh-card benefit-card">
                    <span class="card-number">0{{ $loop->iteration }}</span>
                    <h3>{{ $title }}</h3>
                    <p>{{ $description }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section id="konteks" class="home-section context-section">
        <div class="section-heading">
            <span class="sh-badge sh-badge-muted">Untuk siapa</span>
            <h2>Satu fondasi untuk<br><em>banyak ikhtiar.</em></h2>
            <p>Setiap lembaga punya cara melayani yang berbeda. Pesantren Online membantu menata pekerjaan tanpa menghapus kekhasan lembaga.</p>
        </div>
        <div class="context-grid">
            @foreach ([
                ['pesantren.png', 'Pesantren', 'Santri, asrama, akademik, pengasuhan, dan komunikasi wali.'],
                ['madrasah-sekolah.png', 'Madrasah & sekolah', 'Kelas, presensi, rapor, penerimaan siswa, dan kabar orang tua.'],
                ['yayasan-lazis.png', 'Yayasan & LAZIS', 'Program sosial, donasi, penyaluran, dan laporan pengurus.'],
                ['majelis-taklim-komunitas.png', 'Majelis & komunitas', 'Agenda kajian, pendaftaran, relasi jamaah, dan pengumuman.'],
                ['kbihu.png', 'KBIHU', 'Pendataan jamaah, bimbingan, dokumen, dan jadwal perjalanan.'],
                ['dkm-masjid.png', 'DKM Masjid', 'Kabar kegiatan, jadwal imam, layanan jamaah, dan publikasi.'],
                ['rumah-tahfidz-tpq.png', 'Rumah tahfidz', 'Target setoran, murojaah, perkembangan, dan komunikasi wali.'],
                ['panti-asuhan-lksa.png', 'Panti asuhan', 'Profil anak asuh, kebutuhan harian, dan laporan donatur.'],
                ['nazhir-wakaf-bmt.png', 'Nazhir wakaf', 'Dokumentasi aset, program, amanah, dan relasi mitra.'],
                ['klinik-kesehatan.png', 'Klinik kesehatan', 'Pencatatan layanan dasar dengan akses yang terbatas dan jelas.'],
                ['koperasi-usaha.png', 'Koperasi & usaha', 'Stok barang, transaksi, penanggung jawab, dan rekap unit.'],
                ['perpustakaan-literasi.png', 'Perpustakaan', 'Katalog arsip, peminjaman, koleksi, dan literasi publik.'],
            ] as [$icon, $label, $description])
                <a class="sh-card context-card" href="{{ route('public.platform.explore') }}#ruang">
                    <img src="{{ asset('images/icon-lembaga/'.$icon) }}" alt="" width="66" height="66" loading="lazy">
                    <div><h3>{{ $label }}</h3><p>{{ $description }}</p></div>
                    <span aria-hidden="true">↗</span>
                </a>
            @endforeach
        </div>
    </section>

    <section id="cara" class="process-section">
        <div class="home-section process-layout">
            <div class="section-heading">
                <span class="sh-badge sh-badge-light">Cara mulai</span>
                <h2>Mulai sekarang.<br><em>Rapikan bertahap.</em></h2>
                <p>Tidak perlu mengubah semuanya sekaligus. Pilih satu pekerjaan yang ingin dibuat lebih mudah.</p>
            </div>
            <div class="process-list">
                @foreach ([
                    ['Pilih pekerjaan yang ingin dirapikan', 'Ceritakan pekerjaan yang paling banyak menyita waktu.'],
                    ['Atur tempat dan tugasnya', 'Susun bagian lembaga dan tugas agar semua orang tahu perannya.'],
                    ['Tambah saat sudah siap', 'Mulai dari yang dibutuhkan, lalu tambahkan bagian lain.'],
                ] as [$title, $description])
                    <article>
                        <span>0{{ $loop->iteration }}</span>
                        <div><h3>{{ $title }}</h3><p>{{ $description }}</p></div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section id="faq" class="home-section faq-section">
        <div class="section-heading">
            <span class="sh-badge sh-badge-muted">Pertanyaan umum</span>
            <h2>Yang biasanya<br><em>ditanyakan.</em></h2>
        </div>
        <div class="faq-list">
            <details class="sh-card">
                <summary>Apakah harus langsung memakai semua fitur?</summary>
                <p>Tidak. Mulai dari kebutuhan paling penting, lalu tambahkan fitur saat tim sudah siap.</p>
            </details>
            <details class="sh-card">
                <summary>Bagaimana jika pengurus belum terbiasa dengan teknologi?</summary>
                <p>Kami mulai dari pekerjaan sehari-hari dengan panduan sederhana.</p>
            </details>
            <details class="sh-card">
                <summary>Siapa yang bisa melihat data lembaga?</summary>
                <p>Pengelola mengatur akses sesuai tugas masing-masing. Data tiap lembaga dipisahkan.</p>
            </details>
        </div>
    </section>

    <section class="landing-blog" aria-labelledby="landing-blog-title">
        <div class="landing-blog-heading">
            <div>
                <p class="eyebrow">CATATAN TERBARU</p>
                <h2 id="landing-blog-title">Dari ruang <em>pesantren.</em></h2>
            </div>
            <a href="{{ route('public.blog.index') }}">Lihat semua artikel <span aria-hidden="true">↗</span></a>
        </div>
        @if ($landingArticles->isEmpty())
            <p class="landing-blog-empty">Belum ada artikel terbaru.</p>
        @else
            <div class="landing-blog-grid">
                @foreach ($landingArticles as $article)
                    <article class="landing-blog-card">
                        <p class="landing-blog-meta">{{ $article->published_at?->translatedFormat('d F Y') }}</p>
                        <h3><a href="{{ route('public.blog.show', $article->slug) }}">{{ $article->title }}</a></h3>
                        <p>{{ $article->excerpt ?: \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish(strip_tags($article->content)), 150) }}</p>
                        <a class="landing-blog-read" href="{{ route('public.blog.show', $article->slug) }}">Baca artikel <span aria-hidden="true">↗</span></a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section id="kontak" class="contact-section">
        <div>
            <span class="sh-badge sh-badge-dark">Langkah pertama</span>
            <h2>Ceritakan kebutuhan Anda.<br><em>Kami bantu mulai.</em></h2>
            <p>Kirim gambaran singkat tanpa data santri. Tim kami membantu memetakan prioritas awal.</p>
        </div>
        <a class="sh-button sh-button-white" href="{{ route('public.register') }}">Mulai percakapan ↗</a>
    </section>

    <footer class="reference-footer">
        <div class="reference-footer-main">
            <div class="reference-footer-brand">
                <img src="{{ asset('logo/logo-icon.png') }}" alt="Pesantren Online" width="58" height="58">
                <p>Platform dan pendamping digital untuk pesantren serta lembaga Islam dan sosial.</p>
                <a href="mailto:admin@pesantren.online">admin@pesantren.online</a>
            </div>
            <div class="reference-footer-links">
                <div>
                    <a href="{{ route('public.platform.explore') }}">Platform</a>
                    <a href="{{ route('public.security') }}">Keamanan &amp; privasi</a>
                    <a href="#kontak">Konsultasikan kebutuhan</a>
                </div>
                <div>
                    <a href="#konteks">Untuk siapa</a>
                    <a href="#cara">Cara mulai</a>
                    <a href="#faq">Tanya jawab</a>
                </div>
            </div>
        </div>
        <div class="reference-footer-bottom">
            <small>© {{ date('Y') }} pesantren.online. Semua hak dilindungi.</small>
            <div>
                <a href="{{ route('legal.terms') }}">Ketentuan</a>
                <a href="{{ route('legal.privacy') }}">Privasi</a>
            </div>
        </div>
    </footer>
</main>
@include('partials.central-chat')
</body>
</html>
