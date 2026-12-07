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
    <meta name="description" content="Pesantren.online membantu lembaga Islam membangun kehadiran publik dan menata kerja bersama dalam satu ruang digital.">
    <meta name="theme-color" content="#102d26">
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:title" content="Pesantren.online — Ruang kerja lembaga Islam">
    <meta property="og:description" content="Fondasi digital untuk pesantren, yayasan, dan komunitas Islam.">
    <meta property="og:image" content="{{ asset('assets/landing/hero-product.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('assets/brand/pesantren-online-icon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/brand/pesantren-online-icon.png') }}">
    <title>Pesantren.online — Ruang kerja lembaga Islam</title>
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
    <h1 id="building-map-title" class="sr-only">Peta Platform Pesantren.Online</h1>
    <div class="full-map-viewport" aria-label="Peta platform Pesantren.Online">
        <img class="full-map-art full-map-video full-map-image-map" src="{{ asset('images/landing/00-image-map.png') }}" alt="Peta gedung modul Pesantren.Online">
        <div class="landing-hero-content">
            <p class="eyebrow">Platform pesantren.online</p>
            <p class="hero-status"><i class="ti ti-clock-check" aria-hidden="true"></i> Siaga 24/7</p>
            <h2>Pesantren<br><em>lebih terfokus.</em></h2>
            <p>Fondasi digital untuk mengelola, bertumbuh, dan hadir bersama.</p>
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
        <p>Pesantren.online membantu lembaga bergerak bertahap: dari fokus kerja, menuju digitalisasi yang rapi dan kolaboratif.</p>
    </div>
    <div class="landing-start-steps">
        <article class="landing-start-step">
            <span><i class="ti ti-map" aria-hidden="true"></i> 01</span>
            <h3>Petakan kebutuhan</h3>
            <p>Tentukan pekerjaan pesantren yang paling perlu dibuat lebih fokus dan teratur.</p>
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
<section class="landing-modules" id="ruang-kerja" aria-labelledby="modules-title">
    <div class="landing-modules-heading">
        <div>
            <p class="eyebrow">RUANG KERJA</p>
            <h2 id="modules-title">Pilih ruang yang membantu pekerjaan <em>hari ini.</em></h2>
        </div>
        <p>Mulai dari kebutuhan yang paling terasa di lembaga, lalu tambahkan modul saat tim siap.</p>
    </div>
    <div class="landing-module-grid">
        <article class="landing-module-card">
            <span class="landing-module-index">01</span>
            <i class="ti ti-door-enter" aria-hidden="true"></i>
            <h3>Resepsionis</h3>
            <p>Pintu pertama untuk setiap kebutuhan.</p>
        </article>
        <article class="landing-module-card">
            <span class="landing-module-index">02</span>
            <i class="ti ti-users" aria-hidden="true"></i>
            <h3>Kesantrian</h3>
            <p>Data santri yang lebih terarah.</p>
        </article>
        <article class="landing-module-card">
            <span class="landing-module-index">03</span>
            <i class="ti ti-users-group" aria-hidden="true"></i>
            <h3>SDM</h3>
            <p>Peran dan perkembangan tim dalam satu ruang.</p>
        </article>
        <article class="landing-module-card">
            <span class="landing-module-index">04</span>
            <i class="ti ti-dashboard" aria-hidden="true"></i>
            <h3>Pusat Kendali</h3>
            <p>Lihat gerak lembaga secara utuh.</p>
        </article>
    </div>
    <p class="landing-modules-cta">
        <a class="button button-dark module-transition-link" href="{{ route('public.platform.explore') }}">Jelajahi semua ruang <span aria-hidden="true"><i class="ti ti-arrow-up-right"></i></span></a>
    </p>
</section>
<section class="landing-story" id="tentang" aria-labelledby="story-title">
    <div class="landing-story-media">
        <video controls preload="metadata" playsinline poster="{{ asset('images/landing/cover-video.jpg') }}">
            <source src="{{ asset('images/landing/Introduction Pesantren Online.mp4') }}" type="video/mp4">
            Browser Anda tidak mendukung pemutaran video.
        </video>
    </div>
    <div class="landing-story-heading">
        <p class="eyebrow">DIGITALISASI PESANTREN</p>
        <h2 id="story-title">Tingkatkan efisiensi <em>pesantren.</em></h2>
        <p>Solusi digitalisasi pesantren.online dirancang untuk menyederhanakan operasional dan meningkatkan kolaborasi.</p>
    </div>
</section>
</main>

@include('partials.public-footer')

</body></html>
