<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="pesantren.online adalah platform dan pendamping digital untuk pesantren serta lembaga Islam dan sosial menata layanan publik, ruang kerja pengelola, dan modul operasional secara bertahap.">
    <meta name="theme-color" content="#102d26">
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:title" content="pesantren.online · Platform digital untuk pesantren dan lembaga Islam">
    <meta property="og:description" content="Pendamping digital dengan ruang kerja modular dan isolasi data per lembaga yang bertumbuh sesuai kesiapan.">
    <meta property="og:image" content="{{ asset('images/landing/hero-workspace-social.jpg') }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('assets/brand/pesantren-online-icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/brand/pesantren-online-icon-180.png') }}">
    <title>pesantren.online · Platform digital untuk pesantren dan lembaga Islam</title>
    @include('partials.public-structured-data', ['name' => 'pesantren.online · Platform digital untuk pesantren dan lembaga Islam', 'description' => 'Pendamping digital dengan ruang kerja modular dan isolasi data per lembaga yang bertumbuh sesuai kesiapan.', 'url' => url('/')])
    @vite(['resources/css/app.css', 'resources/css/public-home.css', 'resources/js/public-home.js'])
</head>
<body class="site-home">
<a class="skip-link" href="#konten">Lewati ke isi utama</a>
@include('partials.public-header', ['renderCentralChat' => false])
<main id="konten" class="full-map-page" tabindex="-1">
<section class="full-building-map landing-hero" id="peta-ruang" aria-labelledby="building-map-title">
    <div class="full-map-viewport" aria-label="Ruang kerja digital pesantren.online">
        <img class="full-map-art full-map-video full-map-image-map" src="{{ asset('images/landing/hero-workspace-collaboration.jpg') }}" alt="Ilustrasi pendidik dan pengelola bekerja bersama dalam ruang kerja digital" width="1672" height="941" fetchpriority="high">
        <div class="landing-hero-content">
            <p class="eyebrow">Platform pesantren.online</p>
            <p class="hero-status"><i class="ti ti-route" aria-hidden="true"></i> Bertumbuh sesuai kesiapan</p>
            <h1 id="building-map-title">Pesantren<br><em>lebih terfokus.</em></h1>
            <p>Platform modular untuk menata situs publik, ruang kerja pengelola, dan layanan lembaga dari satu fondasi dengan batas data terisolasi.</p>
            <div class="landing-hero-actions">
                <a class="button button-dark module-transition-link" href="{{ route('public.register') }}">Konsultasikan kebutuhan <span aria-hidden="true"><i class="ti ti-arrow-up-right"></i></span></a>
                <a class="button landing-hero-secondary" href="{{ route('public.platform.explore') }}">Lihat peta platform</a>
            </div>
        </div>
    </div>
</section>
<section class="landing-architecture" id="arsitektur" aria-labelledby="architecture-title">
    <div class="landing-architecture-heading">
        <div>
            <p class="eyebrow">ARSITEKTUR EKOSISTEM</p>
            <h2 id="architecture-title">Tiga lapisan dalam satu <em>fondasi.</em></h2>
        </div>
        <p>Lembaga memakai layanan lewat browser atau domain sendiri tanpa mengelola server. Di baliknya, setiap tenant tetap memiliki ruang kerja, akses, dan batas data yang terpisah.</p>
    </div>
    <div class="landing-architecture-grid">
        <article class="landing-architecture-card">
            <span class="landing-architecture-kicker"><i class="ti ti-world" aria-hidden="true"></i> Lapisan 01 · Publik</span>
            <h3>Situs publik lembaga</h3>
            <p>Wajah resmi lembaga untuk profil, berita, program, dan informasi pendaftaran. Dapat dikelola di platform atau dihubungkan ke domain sendiri.</p>
        </article>
        <article class="landing-architecture-card">
            <span class="landing-architecture-kicker"><i class="ti ti-layout-dashboard" aria-hidden="true"></i> Lapisan 02 · Aplikasi</span>
            <h3>Ruang kerja modular</h3>
            <p>Modul diaktifkan mengikuti kebutuhan unit dan kesiapan tim. Pengurus hanya melihat menu sesuai peran dan kewenangannya.</p>
        </article>
        <article class="landing-architecture-card">
            <span class="landing-architecture-kicker"><i class="ti ti-shield-lock" aria-hidden="true"></i> Lapisan 03 · Fondasi</span>
            <h3>Isolasi multi-tenant</h3>
            <p>Satu platform bersama mengelola domain, izin server-side, file, antrean, dan audit dengan konteks tenant yang eksplisit.</p>
        </article>
    </div>
    <div class="landing-architecture-foot">
        <p>Catatan keterbukaan: prinsip keamanan dan pemisahan data dijelaskan tanpa klaim sertifikasi atau angka uptime yang belum terukur.</p>
        <a href="{{ route('public.security') }}">Baca prinsip keamanan &amp; privasi <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
    </div>
</section>
<section class="landing-start" id="cara-kerja" aria-labelledby="start-title">
    <div class="landing-start-heading">
        <div>
            <p class="eyebrow">CARA MEMULAI</p>
            <h2 id="start-title">Tiga langkah <em>terukur.</em></h2>
        </div>
        <p>Pendampingan berjalan bertahap agar staf dan pengurus tidak dipaksa mengganti seluruh kebiasaan kerja dalam satu waktu.</p>
    </div>
    <div class="landing-start-steps">
        <article class="landing-start-step">
            <span><i class="ti ti-map" aria-hidden="true"></i> 01</span>
            <h3>Petakan kebutuhan</h3>
            <p>Diskusikan pekerjaan yang paling menyita waktu dan tentukan penanggung jawabnya di lembaga Anda.</p>
        </article>
        <article class="landing-start-step">
            <span><i class="ti ti-layout-grid" aria-hidden="true"></i> 02</span>
            <h3>Siapkan ruang awal</h3>
            <p>Atur domain, struktur unit, dan peran pengguna, lalu petakan ruang kerja yang sesuai dengan kesiapan tim.</p>
        </article>
        <article class="landing-start-step">
            <span><i class="ti ti-trending-up" aria-hidden="true"></i> 03</span>
            <h3>Perluas sesuai ritme</h3>
            <p>Evaluasi pemakaian secara berkala sebelum menambahkan modul untuk unit kerja berikutnya.</p>
        </article>
    </div>
</section>
<section class="landing-story" id="tentang" aria-labelledby="story-title">
    <div class="landing-story-media">
        <video controls preload="none" playsinline poster="{{ asset('images/landing/hero-workspace-social.jpg') }}" aria-describedby="landing-video-summary">
            <source src="{{ asset('images/landing/Introduction Pesantren Online.mp4') }}" type="video/mp4">
            Browser Anda tidak mendukung pemutaran video.
        </video>
        <p id="landing-video-summary" class="sr-only">Video pengantar memperkenalkan pesantren.online sebagai pendamping digital untuk lembaga. Pesantren dapat mulai dengan memahami kebutuhan, menyiapkan situs publik dan ruang kerja pengelola, lalu menambahkan modul secara bertahap sesuai kesiapan.</p>
        <details class="landing-video-alternative">
            <summary>Baca ringkasan video</summary>
            <p>pesantren.online mendampingi lembaga memahami kebutuhan, menyiapkan situs publik dan ruang kerja pengelola, kemudian menambahkan kemampuan sesuai kesiapan lembaga. Video ini adalah pengantar produk; status modul dan kesiapan penggunaan perlu dibahas melalui konsultasi.</p>
        </details>
    </div>
    <div class="landing-story-heading">
        <p class="eyebrow">PENGANTAR PRODUK</p>
        <h2 id="story-title">Teknologi yang mengikuti <em>ritme pondok.</em></h2>
        <p>Tonton gambaran singkat cara pesantren.online menyatukan komunikasi publik, ruang kerja pengelola, dan pengembangan modul tanpa memaksa perubahan sekaligus.</p>
    </div>
</section>

<section class="landing-module" id="modul" aria-labelledby="module-title">
    <div class="landing-module-heading">
        <p class="eyebrow">UNTUK SIAPA</p>
        <h2 id="module-title">Berangkat dari konteks <em>lembaga.</em></h2>
        <p>Pesantren menjadi fokus utama. Lembaga Islam dan sosial lain dengan pola kerja serupa dapat memetakan ruang kerjanya bersama tim sebelum menentukan modul prioritas.</p>
    </div>
    @php
        $landingGroups = [
            ['label' => 'Pesantren', 'slug' => 'pesantren', 'icon' => 'pesantren.png', 'desc' => 'Administrasi santri, asrama, akademik, dan komunikasi wali.'],
            ['label' => 'Madrasah & Sekolah', 'slug' => 'madrasah-sekolah', 'icon' => 'madrasah-sekolah.png', 'desc' => 'Penjadwalan kelas, presensi, rapor, dan penerimaan siswa.'],
            ['label' => 'Yayasan & LAZIS', 'slug' => 'yayasan-lazis', 'icon' => 'yayasan-lazis.png', 'desc' => 'Koordinasi multi-unit, program amanah, dan laporan pengurus.'],
            ['label' => 'Majelis Taklim & Komunitas', 'slug' => 'majelis-taklim-komunitas', 'icon' => 'majelis-taklim-komunitas.png', 'desc' => 'Agenda kajian, pendaftaran peserta, dan informasi jemaah.'],
            ['label' => 'KBIHU', 'slug' => 'kbihu', 'icon' => 'kbihu.png', 'desc' => 'Pendataan jemaah, dokumen bimbingan, dan jadwal manasik.'],
            ['label' => 'DKM Masjid', 'slug' => 'dkm-masjid', 'icon' => 'dkm-masjid.png', 'desc' => 'Kabar kegiatan, jadwal imam, dan publikasi layanan masjid.'],
            ['label' => 'Rumah Tahfidz & TPQ', 'slug' => 'rumah-tahfidz-tpq', 'icon' => 'rumah-tahfidz-tpq.png', 'desc' => 'Target setoran, murojaah, dan catatan perkembangan santri.'],
            ['label' => 'Panti Asuhan & LKSA', 'slug' => 'panti-asuhan-lksa', 'icon' => 'panti-asuhan-lksa.png', 'desc' => 'Profil anak asuh, pencatatan kebutuhan, dan laporan donatur.'],
            ['label' => 'Nazhir Wakaf & BMT', 'slug' => 'nazhir-wakaf-bmt', 'icon' => 'nazhir-wakaf-bmt.png', 'desc' => 'Dokumentasi aset amanah, program, dan relasi mitra.'],
            ['label' => 'Klinik & Kesehatan', 'slug' => 'klinik-kesehatan', 'icon' => 'klinik-kesehatan.png', 'desc' => 'Pencatatan layanan dasar dengan akses data terbatas.'],
            ['label' => 'Koperasi & Usaha', 'slug' => 'koperasi-usaha', 'icon' => 'koperasi-usaha.png', 'desc' => 'Stok barang, transaksi harian, dan rekap unit usaha.'],
            ['label' => 'Perpustakaan & Literasi', 'slug' => 'perpustakaan-literasi', 'icon' => 'perpustakaan-literasi.png', 'desc' => 'Katalog arsip, peminjaman, dan konten literasi publik.'],
        ];
    @endphp
    <div class="landing-module-bento">
        @foreach ($landingGroups as $groupIndex => $group)
            <article class="landing-module-bento-card landing-module-bento-card--{{ $groupIndex + 1 }}">
                <div class="landing-module-bento-icons">
                    <a href="{{ url('/jelajahi-platform#ruang') }}">
                        <picture>
                            <source srcset="{{ asset('assets/brand/icons/ekosistem/institutions-transparent/'.pathinfo($group['icon'], PATHINFO_FILENAME).'.webp') }}" type="image/webp">
                            <img src="{{ asset('assets/brand/icons/ekosistem/institutions-transparent/'.$group['icon']) }}" alt="" aria-hidden="true" loading="lazy" width="440" height="440">
                        </picture>
                        <span>{{ $group['label'] }}</span>
                        <small>{{ $group['desc'] }}</small>
                    </a>
                </div>
            </article>
        @endforeach
        <article class="landing-module-bento-wide">
            <div>
                <p class="eyebrow">SATU FONDASI, BANYAK KONTEKS</p>
                <h3>Satu ekosistem yang bisa tumbuh dari satu kebutuhan awal.</h3>
                <p>Mulai dari situs publik atau layanan utama yang paling dekat dengan tim Anda. Modul tambahan menunggu kesiapan data dan penanggung jawabnya.</p>
            </div>
            <div class="landing-module-bento-mascot">
                <img src="{{ asset('assets/brand/mascot-khadim.png') }}" alt="Maskot pendamping digital pesantren" loading="lazy" width="520" height="520">
            </div>
        </article>
    </div>
</section>

<section class="landing-faq" id="faq" aria-labelledby="faq-title">
    <div class="landing-faq-heading">
        <p class="eyebrow">PERTANYAAN UMUM</p>
        <h2 id="faq-title">Hal yang biasa ditanyakan <em>pengurus.</em></h2>
        <p>Jawaban singkat dan apa adanya agar tim Anda dapat menilai kecocokan sebelum menjadwalkan diskusi.</p>
    </div>
    <div class="landing-faq-list">
        <details>
            <summary>Apakah lembaga harus langsung mengaktifkan semua modul?</summary>
            <p>Tidak. Lembaga dapat mulai dari kebutuhan yang paling mendesak, lalu memperluas modul setelah alur kerja dan penanggung jawabnya siap.</p>
        </details>
        <details>
            <summary>Apakah sudah tersedia halaman harga atau demo publik mandiri?</summary>
            <p>Model biaya dan demo publik mandiri belum dibuka. Diskusi kebutuhan saat ini dilakukan lewat konsultasi agar cakupan awal sesuai dengan kondisi lembaga Anda.</p>
        </details>
        <details>
            <summary>Bagaimana keamanan dan pemisahan data antarlembaga dijaga?</summary>
            <p>Setiap tenant dirancang dengan konteks data, file, cache, dan izin server-side terpisah. Penjelasan batas keamanan yang aktif tersedia di halaman <a href="{{ route('public.security') }}">Keamanan dan privasi</a>.</p>
        </details>
        <details>
            <summary>Apakah situs publik dapat memakai domain resmi milik lembaga sendiri?</summary>
            <p>Ya, arsitektur domain mendukung subdomain lembaga maupun custom domain terverifikasi yang dipisahkan dari halaman login ruang kerja pengelola.</p>
        </details>
    </div>
</section>

<section class="landing-cta" aria-labelledby="landing-cta-title">
    <div class="landing-cta-copy">
        <p class="eyebrow">LANGKAH PERTAMA</p>
        <h2 id="landing-cta-title">Ceritakan kebutuhan <em>lembaga Anda.</em></h2>
        <p>Kirim gambaran singkat tanpa menyertakan data santri. Tim kami membantu memetakan prioritas awal dan urutan penerapannya.</p>
    </div>
    <div class="landing-cta-action">
        <span class="landing-cta-action-label">Siap mulai berdiskusi?</span>
        <a class="button button-dark" href="{{ route('public.register') }}">Konsultasikan kebutuhan <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
    </div>
</section>

<section class="landing-blog" aria-labelledby="landing-blog-title">
    <div class="landing-blog-heading">
        <div>
            <p class="eyebrow">CATATAN TERBARU</p>
            <h2 id="landing-blog-title">Dari ruang <em>pesantren.</em></h2>
        </div>
        <a href="{{ route('public.blog.index') }}">Lihat semua artikel <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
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
                    <a class="landing-blog-read" href="{{ route('public.blog.show', $article->slug) }}">Baca artikel <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
                </article>
            @endforeach
        </div>
    @endif
</section>
</main>

@include('partials.public-footer')
@include('partials.central-chat')

</body></html>
