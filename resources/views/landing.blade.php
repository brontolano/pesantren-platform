@php
    $preloadImages = [
        asset('images/landing/00-image-map.png'),
        asset('assets/brand/pesantren-online-logo-primary.png'),
    ];
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="pesantren.online membantu pesantren dan lembaga Islam serta sosial menata pekerjaan, mengelola layanan, dan mengembangkan sistem digital.">
    <meta name="theme-color" content="#102d26">
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:title" content="pesantren.online · Pendamping digitalisasi pesantren">
    <meta property="og:description" content="Pendamping digital untuk pesantren dan lembaga Islam serta sosial yang terus bertumbuh.">
    <meta property="og:image" content="{{ asset('assets/landing/hero-product.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('assets/brand/pesantren-online-icon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/brand/pesantren-online-icon.png') }}">
    <title>pesantren.online · Pendamping digitalisasi pesantren</title>
    @vite(['resources/css/app.css', 'resources/css/public-home.css', 'resources/js/public-home.js'])
</head>
<body class="site-home">
<a class="skip-link" href="#konten">Lewati ke isi utama</a>
<div class="site-loader" role="status" aria-label="Memuat Pesantren.online" data-preload-images="{{ json_encode($preloadImages, JSON_HEX_APOS | JSON_HEX_QUOT) }}">
    <div class="site-loader-content">
        <img src="{{ asset('assets/brand/pesantren-online-icon.png') }}" alt="Pesantren.online" width="256" height="256">
        <div class="site-loader-progress" aria-hidden="true"><span></span></div>
        <span class="sr-only">Memuat ruang kerja…</span>
    </div>
</div>
<main id="konten" class="full-map-page" tabindex="-1">
<section class="full-building-map landing-hero" id="peta-ruang" aria-labelledby="building-map-title">
    <h1 id="building-map-title" class="sr-only">Ruang kerja digital pesantren.online</h1>
    <div class="full-map-viewport" aria-label="Ruang kerja digital pesantren.online">
        <img class="full-map-art full-map-video full-map-image-map" src="{{ asset('images/landing/00-image-map.png') }}" alt="Ilustrasi ruang kerja digital pesantren.online">
        <div class="landing-hero-content">
            <p class="eyebrow">Platform pesantren.online</p>
            <p class="hero-status"><i class="ti ti-clock-check" aria-hidden="true"></i> Siaga 24/7</p>
            <h2>Pesantren<br><em>lebih terfokus.</em></h2>
            <p>Pendamping digital untuk menata pekerjaan, mengelola layanan, dan bertumbuh sesuai kebutuhan lembaga.</p>
            <a class="button button-dark module-transition-link" href="{{ route('public.platform.explore') }}">Jelajahi Platform <span aria-hidden="true"><i class="ti ti-arrow-up-right"></i></span></a>
        </div>
    </div>
</section>
<section class="landing-start" id="cara-kerja" aria-labelledby="start-title">
    <div class="landing-start-heading">
        <div>
            <p class="eyebrow">CARA MEMULAI</p>
            <h2 id="start-title">Mulai dari yang <em>paling penting.</em></h2>
        </div>
        <p>Pesantren.online membantu pesantren dan lembaga Islam serta sosial bergerak bertahap, dari kebutuhan yang paling penting menuju sistem kerja yang lebih tertata.</p>
    </div>
    <div class="landing-start-steps">
        <article class="landing-start-step">
            <span><i class="ti ti-map" aria-hidden="true"></i> 01</span>
            <h3>Petakan kebutuhan</h3>
            <p>Tentukan pekerjaan lembaga yang paling perlu dibuat lebih fokus dan teratur.</p>
        </article>
        <article class="landing-start-step">
            <span><i class="ti ti-layout-grid" aria-hidden="true"></i> 02</span>
            <h3>Pilih ruang kerja</h3>
            <p>Gunakan modul yang sesuai untuk menyederhanakan operasional dan menyatukan tim.</p>
        </article>
        <article class="landing-start-step">
            <span><i class="ti ti-trending-up" aria-hidden="true"></i> 03</span>
            <h3>Tumbuh bersama</h3>
            <p>Perluas penggunaan platform saat kebiasaan kerja dan kebutuhan lembaga berkembang.</p>
        </article>
    </div>
</section>
<section class="landing-story" id="tentang" aria-labelledby="story-title">
    <div class="landing-story-media">
        <video controls preload="metadata" playsinline poster="{{ asset('images/landing/cover-video.jpg') }}">
            <source src="{{ asset('images/landing/Introduction Pesantren Online.mp4') }}" type="video/mp4">
            Browser Anda tidak mendukung pemutaran video.
        </video>
    </div>
    <div class="landing-story-heading">
        <p class="eyebrow">PENDAMPING DIGITAL LEMBAGA</p>
        <h2 id="story-title">Mulai dari pekerjaan yang <em>paling penting.</em></h2>
        <p>Pesantren.online membantu lembaga memilih ruang kerja, mengatur akses, mengelola layanan, dan mengembangkan modul sesuai tahap pertumbuhan.</p>
    </div>
</section>

<section class="landing-module" id="modul" aria-labelledby="module-title">
    <div class="landing-module-heading">
        <p class="eyebrow">MODUL</p>
        <h2 id="module-title">Solusi untuk pekerjaan <em>lembaga.</em></h2>
        <p>Modul operasional dirancang untuk membantu unit lembaga menyelesaikan pekerjaan tertentu. Modul dapat dipasang dan dikembangkan sesuai kebutuhan.</p>
    </div>
    @php
        $landingModules = [
            ['label' => 'Resepsionis', 'thumbnail' => 'resepsionis.png', 'solution' => 'Pintu pertama lembaga', 'benefit' => 'Sambut tamu, catat kebutuhan, dan arahkan layanan dengan lebih teratur.', 'slug' => 'resepsionis'],
            ['label' => 'Kesantrian', 'thumbnail' => 'kesantrian.png', 'solution' => 'Ruang tumbuh santri', 'benefit' => 'Kelola data, layanan, dan perkembangan santri dalam satu ruang kerja.', 'slug' => 'kesantrian'],
            ['label' => 'SDM', 'thumbnail' => 'sdm.png', 'solution' => 'Orang di balik gerak lembaga', 'benefit' => 'Selaraskan peran, koordinasi, dan perkembangan tim pesantren.', 'slug' => 'sdm'],
            ['label' => 'Sarpras', 'thumbnail' => 'sarpras.png', 'solution' => 'Ruang dan fasilitas', 'benefit' => 'Pantau aset, kebutuhan, dan pemeliharaan fasilitas dengan mudah.', 'slug' => 'sarpras'],
            ['label' => 'Komunikasi', 'thumbnail' => 'komunikasi.png', 'solution' => 'Terhubung setiap hari', 'benefit' => 'Jaga informasi antara lembaga, santri, wali, dan komunitas tetap sampai.', 'slug' => 'komunikasi'],
            ['label' => 'Administrasi', 'thumbnail' => 'administrasi.png', 'solution' => 'Kerja yang tertata', 'benefit' => 'Kurangi pekerjaan berulang dan satukan alur dokumen harian.', 'slug' => 'administrasi'],
            ['label' => 'Akademik', 'thumbnail' => 'akademik.png', 'solution' => 'Belajar dengan arah', 'benefit' => 'Kelola jadwal, guru, kurikulum, dan perkembangan pembelajaran.', 'slug' => 'akademik'],
            ['label' => 'Keuangan', 'thumbnail' => 'keuangan.png', 'solution' => 'Amanah yang transparan', 'benefit' => 'Buat pencatatan, perencanaan, dan laporan keuangan lebih tertib.', 'slug' => 'keuangan'],
            ['label' => 'Pusat Kendali', 'thumbnail' => 'pusat-kendali.png', 'solution' => 'Gambaran besar lembaga', 'benefit' => 'Lihat hal penting yang bergerak dan tentukan langkah berikutnya.', 'slug' => 'pusat-kendali'],
        ];
    @endphp
    <div class="landing-module-grid">
        @foreach ($landingModules as $module)
            <article class="landing-module-card">
                <div class="landing-module-thumbnail">
                    <img src="{{ asset('images/landing/thumbnail-modules/'.$module['thumbnail']) }}" alt="Ilustrasi modul {{ $module['label'] }}" loading="lazy" width="256" height="256">
                </div>
                <h3>{{ $module['label'] }}</h3>
                <p class="landing-module-solution">{{ $module['solution'] }}</p>
                <p>{{ $module['benefit'] }}</p>
                <a href="{{ url('/'.$module['slug']) }}">Lihat solusi <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
            </article>
        @endforeach
    </div>
</section>

<section class="landing-cta" aria-labelledby="landing-cta-title">
    <div>
        <p class="eyebrow">SIAP MULAI?</p>
        <h2 id="landing-cta-title">Ceritakan kebutuhan <em>lembaga Anda.</em></h2>
        <p>Kami membantu memetakan pekerjaan, kebutuhan modul, dan langkah digital yang sesuai untuk dimulai.</p>
    </div>
    <a class="button button-dark" href="{{ route('public.contact') }}">Hubungi kami <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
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
                    <p>{{ $article->excerpt ?: \Illuminate\Support\Str::limit($article->content, 150) }}</p>
                    <a class="landing-blog-read" href="{{ route('public.blog.show', $article->slug) }}">Baca artikel <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
                </article>
            @endforeach
        </div>
    @endif
</section>
</main>

@include('partials.public-footer')

</body></html>
