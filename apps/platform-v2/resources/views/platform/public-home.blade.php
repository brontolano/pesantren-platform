<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Pesantren.online adalah platform layanan digital untuk membantu pesantren mengelola website, domain, dan komunikasi layanan dalam ruang kerja lembaga.">
    <meta name="theme-color" content="#123c35">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ route('home') }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="Pesantren.online">
    <meta property="og:title" content="Pesantren.online | Platform digital untuk pesantren">
    <meta property="og:description" content="Kelola website, domain, dan komunikasi layanan pesantren dalam ruang kerja lembaga.">
    <meta property="og:url" content="{{ route('home') }}">
    <meta property="og:image" content="{{ asset('images/landing/pesantren-campus.webp') }}">
    <meta property="og:image:alt" content="Suasana halaman pesantren dengan pepohonan rindang dan santri menuju bangunan belajar">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Pesantren.online | Platform digital untuk pesantren">
    <meta name="twitter:description" content="Kelola website, domain, dan komunikasi layanan pesantren dalam ruang kerja lembaga.">
    <meta name="twitter:image" content="{{ asset('images/landing/pesantren-campus.webp') }}">
    <title>Pesantren.online | Platform digital untuk pesantren</title>
    <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@graph": [
                {
                    "@@type": "Organization",
                    "@@id": "{{ route('home') }}#organization",
                    "name": "Pesantren.online",
                    "url": "{{ route('home') }}",
                    "description": "Platform layanan digital untuk membantu pesantren mengelola website, domain, dan komunikasi layanan.",
                    "areaServed": {
                        "@@type": "Country",
                        "name": "Indonesia"
                    }
                },
                {
                    "@@type": "WebSite",
                    "@@id": "{{ route('home') }}#website",
                    "url": "{{ route('home') }}",
                    "name": "Pesantren.online",
                    "inLanguage": "id-ID",
                    "publisher": {
                        "@@id": "{{ route('home') }}#organization"
                    }
                }
            ]
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head><body class="platform-home">
    <a class="pu-skip-link" href="#konten">Lewati ke konten utama</a>
    <header class="platform-home__header">
        <a class="platform-home__brand" href="{{ route('home') }}" aria-label="Pesantren.online, beranda">
            <span class="platform-home__brand-mark"><x-pesantren-ui::icon name="mosque" /></span>
            <span>pesantren<span>.online</span></span>
        </a>
        <nav class="platform-home__nav" aria-label="Navigasi utama">
            <a href="#layanan">Layanan</a>
            <a href="#cara-kerja">Cara kerja</a>
            <a href="#pertanyaan">Pertanyaan</a>
        </nav>
        <div class="platform-home__actions">
            <a class="platform-home__team-link" href="{{ route('platform.login') }}">Masuk tim</a>
            <a class="platform-home__login" href="{{ route('tenant-access.create') }}">Masuk pesantren <span aria-hidden="true">↗</span></a>
        </div>
    </header>

    <main id="konten">
        <section class="platform-home__hero" aria-labelledby="home-title">
            <div class="platform-home__hero-copy">
                <p class="platform-home__eyebrow"><span></span> RUANG DIGITAL UNTUK PESANTREN</p>
                <h1 id="home-title">Ruang digital untuk pesantren yang terus <em>bertumbuh.</em></h1>
                <p class="platform-home__intro">Pesantren.online membantu lembaga mengelola website, domain, dan komunikasi layanan dalam ruang kerja yang tertata untuk setiap pesantren.</p>
                <div class="platform-home__hero-actions">
                    <a class="platform-home__primary" href="{{ route('tenant-access.create') }}">Masuk ke ruang pesantren <span aria-hidden="true">→</span></a>
                    <a class="platform-home__secondary" href="#layanan">Jelajahi layanan</a>
                </div>
                <div class="platform-home__trust"><span class="platform-home__trust-icon"><x-pesantren-ui::icon name="shield-check" /></span><span><strong>Ruang kerja sesuai lembaga</strong><small>Akses mengikuti akun dan lembaga masing-masing.</small></span></div>
            </div>

            <div class="platform-home__visual">
                <figure class="platform-home__campus-photo">
                    <img src="{{ asset('images/landing/pesantren-campus.webp') }}" alt="Suasana halaman pesantren dengan pepohonan rindang dan santri berjalan menuju bangunan belajar" width="1536" height="1024" fetchpriority="high" decoding="async">
                    <figcaption><span class="platform-home__photo-mark"><x-pesantren-ui::icon name="mosque" /></span><span><strong>Tumbuh bersama pesantren</strong><small>Teknologi yang merawat ruang belajar</small></span></figcaption>
                </figure>
                <div class="platform-home__floating-note"><span><x-pesantren-ui::icon name="shield-check" /></span><div><strong>Ruang lembaga terpisah</strong><small>Pengelolaan sesuai akses masing-masing</small></div></div>
                <span class="platform-home__visual-index" aria-hidden="true">PESANTREN · 01</span>
            </div>
        </section>

        <section class="platform-home__values" aria-label="Prinsip Pesantren.online">
            <div><span class="platform-home__value-number">01</span><span><strong>Berangkat dari kebutuhan</strong><small>Alur kerja berangkat dari kebutuhan lembaga.</small></span></div>
            <div><span class="platform-home__value-number">02</span><span><strong>Ruang kerja lembaga</strong><small>Akses dikelola sesuai akun pesantren.</small></span></div>
            <div><span class="platform-home__value-number">03</span><span><strong>Dibangun bersama</strong><small>Masukan lembaga menjadi arah perbaikan.</small></span></div>
        </section>

        <section class="platform-home__services" id="layanan" aria-labelledby="services-title">
            <div class="platform-home__section-heading">
                <p class="platform-home__eyebrow">LAYANAN DIGITAL LEMBAGA</p>
                <h2 id="services-title">Hal penting untuk mengelola kehadiran digital pesantren.</h2>
                <p>Satu ruang kerja untuk melihat layanan yang digunakan dan melanjutkan pengelolaan bersama tim lembaga.</p>
            </div>
            <div class="platform-home__service-grid">
                <article class="platform-home__service-card">
                    <span class="platform-home__service-index">01 <span>WEBSITE</span></span>
                    <span class="platform-home__service-icon"><x-pesantren-ui::icon name="globe" /></span>
                    <h3>Website dan domain</h3>
                    <p>Kelola informasi publik lembaga dan lihat domain yang terhubung ke ruang kerja.</p>
                </article>
                <article class="platform-home__service-card platform-home__service-card--featured">
                    <span class="platform-home__service-index">02 <span>OPERASIONAL</span></span>
                    <span class="platform-home__service-icon"><x-pesantren-ui::icon name="dashboard" /></span>
                    <h3>Ringkasan layanan</h3>
                    <p>Lihat status layanan dan aktivitas penting dari dashboard lembaga.</p>
                </article>
                <article class="platform-home__service-card">
                    <span class="platform-home__service-index">03 <span>DUKUNGAN</span></span>
                    <span class="platform-home__service-icon"><x-pesantren-ui::icon name="inbox" /></span>
                    <h3>Komunikasi dukungan</h3>
                    <p>Catat pertanyaan dan tindak lanjut bersama tim dukungan platform.</p>
                </article>
            </div>
            <a class="platform-home__services-link" href="{{ route('tenant-access.create') }}">Masuk ke ruang pesantren <span aria-hidden="true">→</span></a>
        </section>

        <section class="platform-home__workflow" id="cara-kerja" aria-labelledby="workflow-title">
            <div class="platform-home__workflow-copy">
                <p class="platform-home__eyebrow">MULAI SECARA BERTAHAP</p>
                <h2 id="workflow-title">Dari kebutuhan lembaga ke ruang kerja yang siap digunakan.</h2>
                <p>Tim platform membantu menyiapkan layanan dan akses bersama penanggung jawab pesantren.</p>
            </div>
            <ol class="platform-home__steps">
                <li><span>01</span><div><strong>Kenali kebutuhan</strong><small>Tentukan layanan digital yang dibutuhkan lembaga.</small></div></li>
                <li><span>02</span><div><strong>Siapkan ruang kerja</strong><small>Tim menyiapkan akses, layanan, dan domain lembaga.</small></div></li>
                <li><span>03</span><div><strong>Kelola bersama</strong><small>Admin lembaga mengelola layanan dari ruang kerjanya.</small></div></li>
            </ol>
        </section>

        <section class="platform-home__contribution" id="kontribusi" aria-labelledby="contribution-title">
            <span class="platform-home__contribution-mark"><x-pesantren-ui::icon name="heart" /></span>
            <div><p class="platform-home__eyebrow">DUKUNGAN SUKARELA</p><h2 id="contribution-title">Bantu layanan ini terus hadir untuk pesantren.</h2><p>Dukungan sukarela dapat membantu kebutuhan infrastruktur, sumber daya manusia, dan pengembangan Pesantren.online. Donasi tidak wajib dan tidak menentukan akses layanan.</p></div>
            <a class="platform-home__contribution-link" href="#pertanyaan">Baca penjelasan <span aria-hidden="true">→</span></a>
        </section>

        <section class="platform-home__faq" id="pertanyaan" aria-labelledby="faq-title">
            <div class="platform-home__faq-heading"><p class="platform-home__eyebrow">INFORMASI SINGKAT</p><h2 id="faq-title">Pertanyaan yang sering diajukan</h2></div>
            <div class="platform-home__faq-list">
                <details><summary>Apa itu Pesantren.online?</summary><p>Pesantren.online adalah platform layanan digital untuk membantu pesantren mengelola website, domain, dan komunikasi layanan melalui ruang kerja lembaga.</p></details>
                <details><summary>Apakah donasi menentukan akses layanan?</summary><p>Tidak. Donasi bersifat sukarela dan tidak menjadi syarat untuk menggunakan layanan platform.</p></details>
                <details><summary>Bagaimana admin pesantren masuk?</summary><p>Gunakan tombol “Masuk pesantren” untuk membuka akses ruang lembaga. Tim platform membantu menyiapkan akun dan layanan pesantren.</p></details>
            </div>
        </section>
    </main>

    <footer class="platform-home__footer">
        <a class="platform-home__brand" href="{{ route('home') }}" aria-label="Pesantren.online, beranda"><span class="platform-home__brand-mark"><x-pesantren-ui::icon name="mosque" /></span><span>pesantren<span>.online</span></span></a>
        <p>Teknologi yang tumbuh bersama lembaga.</p>
        <div><a href="{{ route('tenant-access.create') }}">Masuk pesantren</a><a href="{{ route('platform.login') }}">Masuk tim</a></div>
        <small>© {{ now()->year }} Pesantren.online</small>
    </footer>
</body>
</html>