<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Kelola website dan domain pesantren, pantau status layanan, serta hubungi tim dukungan dari ruang kerja digital yang terpisah untuk tiap lembaga.">
    <meta name="theme-color" content="#f7f5ef">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ route('home') }}">
    <link rel="preload" as="image" href="{{ asset('images/landing/pesantren-campus.webp') }}" fetchpriority="high">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="Pesantren.online">
    <meta property="og:title" content="Sistem Digital Pesantren | Pesantren.online">
    <meta property="og:description" content="Kelola website dan domain pesantren, pantau status layanan, serta hubungi tim dukungan dari ruang kerja lembaga.">
    <meta property="og:url" content="{{ route('home') }}">
    <meta property="og:image" content="{{ asset('images/landing/pesantren-campus.webp') }}">
    <meta property="og:image:alt" content="Suasana lingkungan pesantren dengan pepohonan rindang dan bangunan belajar">
    <meta property="og:image:type" content="image/webp">
    <meta property="og:image:width" content="1536">
    <meta property="og:image:height" content="1024">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Sistem Digital Pesantren | Pesantren.online">
    <meta name="twitter:description" content="Kelola website dan domain pesantren, pantau status layanan, serta hubungi tim dukungan dari ruang kerja lembaga.">
    <meta name="twitter:image" content="{{ asset('images/landing/pesantren-campus.webp') }}">
    <title>Sistem Digital Pesantren | Pesantren.online</title>
    <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@graph": [
                {
                    "@@type": "Organization",
                    "@@id": "{{ route('home') }}#organization",
                    "name": "Pesantren.online",
                    "url": "{{ route('home') }}",
                    "description": "Ruang kerja digital untuk mengelola website, domain, status layanan, dan dukungan pesantren.",
                    "areaServed": { "@@type": "Country", "name": "Indonesia" }
                },
                {
                    "@@type": "WebSite",
                    "@@id": "{{ route('home') }}#website",
                    "url": "{{ route('home') }}",
                    "name": "Pesantren.online",
                    "inLanguage": "id-ID",
                    "publisher": { "@@id": "{{ route('home') }}#organization" }
                },
                {
                    "@@type": "FAQPage",
                    "mainEntity": [
                        {
                            "@@type": "Question",
                            "name": "Apa itu Pesantren.online?",
                            "acceptedAnswer": { "@@type": "Answer", "text": "Pesantren.online adalah ruang kerja digital untuk membantu pesantren mengelola website, domain, status layanan, dan komunikasi dukungan." }
                        },
                        {
                            "@@type": "Question",
                            "name": "Apakah donasi menentukan akses layanan?",
                            "acceptedAnswer": { "@@type": "Answer", "text": "Tidak. Dukungan dana bersifat sukarela dan tidak menjadi syarat untuk menggunakan layanan platform." }
                        },
                        {
                            "@@type": "Question",
                            "name": "Bagaimana admin pesantren masuk?",
                            "acceptedAnswer": { "@@type": "Answer", "text": "Pilih Masuk pesantren, lalu gunakan domain resmi dan akun yang diberikan administrator lembaga." }
                        },
                        {
                            "@@type": "Question",
                            "name": "Apakah ruang kerja tiap lembaga terpisah?",
                            "acceptedAnswer": { "@@type": "Answer", "text": "Ya. Akses dan data tiap lembaga dikelola pada ruang tersendiri di bawah pengawasan platform." }
                        }
                    ]
                }
            ]
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="platform-home">
    <a class="pu-skip-link" href="#konten">Lewati ke konten utama</a>

    <header class="platform-home__header">
        <a class="platform-home__brand" href="{{ route('home') }}" aria-label="Pesantren.online, beranda">
            <span class="platform-home__brand-mark"><x-pesantren-ui::icon name="mosque" /></span>
            <span>pesantren<span>.online</span></span>
        </a>
        <nav class="platform-home__nav" aria-label="Navigasi utama">
            <a href="#layanan">Layanan</a>
            <a href="#cara-kerja">Cara kerja</a>
            <a href="#dukungan">Dukungan</a>
        </nav>
        <div class="platform-home__actions">
            <a class="platform-home__team-link" href="{{ route('platform.login') }}">Masuk tim</a>
            <a class="platform-home__login" href="{{ route('tenant-access.create') }}">Masuk pesantren <span aria-hidden="true">↗</span></a>
        </div>
    </header>

    <main id="konten">
        <section class="platform-home__hero" aria-labelledby="home-title">
            <img class="platform-home__hero-image" src="{{ asset('images/landing/pesantren-campus.webp') }}" alt="" aria-hidden="true" width="1536" height="1024" sizes="100vw" fetchpriority="high" decoding="async">
            <div class="platform-home__hero-copy">
                <p class="platform-home__eyebrow"><span></span> RUANG DIGITAL UNTUK PESANTREN</p>
                <h1 id="home-title">Urusan digital pesantren, tertata dalam satu ruang kerja.</h1>
                <p class="platform-home__intro">Kelola website dan domain, pantau status layanan, lalu hubungi tim dukungan dari ruang kerja lembaga.</p>
                <div class="platform-home__hero-actions">
                    <a class="platform-home__primary" href="#layanan">Jelajahi layanan <span aria-hidden="true">↘</span></a>
                    <a class="platform-home__secondary" href="{{ route('tenant-access.create') }}">Masuk pesantren <span aria-hidden="true">↗</span></a>
                </div>
                <p class="platform-home__hero-note"><span class="platform-home__hero-note-icon"><x-pesantren-ui::icon name="shield-check" /></span>Akses setiap lembaga dikelola secara terpisah.</p>
            </div>
            <p class="platform-home__hero-caption"><span>01</span> Teknologi yang tumbuh bersama lembaga.</p>
        </section>

        <section class="platform-home__values" aria-label="Prinsip layanan Pesantren.online">
            <div><span class="platform-home__value-number">01</span><span><strong>Berangkat dari kebutuhan</strong><small>Layanan disusun mengikuti kebutuhan lembaga.</small></span></div>
            <div><span class="platform-home__value-number">02</span><span><strong>Ruang kerja terpisah</strong><small>Akses dikelola sesuai akun dan pesantren.</small></span></div>
            <div><span class="platform-home__value-number">03</span><span><strong>Dikembangkan bersama</strong><small>Masukan pengguna menjadi bagian perbaikan.</small></span></div>
        </section>

        <section class="platform-home__services" id="layanan" aria-labelledby="services-title">
            <div class="platform-home__section-heading">
                <p class="platform-home__eyebrow">SATU RUANG, KEBUTUHAN TERHUBUNG</p>
                <div class="platform-home__section-heading-main">
                    <h2 id="services-title">Layanan pesantren lebih mudah dipantau.</h2>
                    <p>Informasi penting tersusun dalam ruang kerja yang dibuat untuk operasional lembaga.</p>
                </div>
            </div>

            <div class="platform-home__service-grid">
                <article class="platform-home__service-card platform-home__service-card--website">
                    <div class="platform-home__service-top"><span class="platform-home__service-index">01 / WEBSITE</span><span class="platform-home__service-icon"><x-pesantren-ui::icon name="globe" /></span></div>
                    <h3>Website dan domain</h3>
                    <p>Pantau domain publik pesantren dan lihat status koneksinya dari konsol lembaga.</p>
                    <span class="platform-home__service-arrow" aria-hidden="true">↗</span>
                </article>
                <article class="platform-home__service-card platform-home__service-card--status">
                    <div class="platform-home__service-top"><span class="platform-home__service-index">02 / OPERASIONAL</span><span class="platform-home__service-icon"><x-pesantren-ui::icon name="dashboard" /></span></div>
                    <h3>Status layanan</h3>
                    <p>Lihat ringkasan penyiapan, layanan aktif, dan aktivitas penting platform.</p>
                    <span class="platform-home__service-arrow" aria-hidden="true">↗</span>
                </article>
                <article class="platform-home__service-card platform-home__service-card--support">
                    <div class="platform-home__service-top"><span class="platform-home__service-index">03 / DUKUNGAN</span><span class="platform-home__service-icon"><x-pesantren-ui::icon name="inbox" /></span></div>
                    <h3>Komunikasi dukungan</h3>
                    <p>Sampaikan kendala dan ikuti tindak lanjut melalui tiket dukungan.</p>
                    <span class="platform-home__service-arrow" aria-hidden="true">↗</span>
                </article>
                <article class="platform-home__service-card platform-home__service-card--space">
                    <div class="platform-home__service-top"><span class="platform-home__service-index">04 / AKSES</span><span class="platform-home__service-icon"><x-pesantren-ui::icon name="shield-check" /></span></div>
                    <h3>Ruang khusus lembaga</h3>
                    <p>Setiap pesantren mengelola akun dan data pada ruang yang terpisah.</p>
                    <span class="platform-home__service-arrow" aria-hidden="true">↗</span>
                </article>
            </div>
        </section>

        <section class="platform-home__workflow" id="cara-kerja" aria-labelledby="workflow-title">
            <div class="platform-home__workflow-copy">
                <p class="platform-home__eyebrow">MULAI DARI LANGKAH YANG JELAS</p>
                <h2 id="workflow-title">Ruang kerja disiapkan bersama tim lembaga.</h2>
                <p>Proses dimulai dari kebutuhan pesantren, lalu ditata sesuai layanan dan akses yang disepakati.</p>
            </div>
            <ol class="platform-home__steps">
                <li><span>01</span><div><strong>Petakan kebutuhan</strong><small>Tentukan website, domain, atau dukungan yang diperlukan.</small></div></li>
                <li><span>02</span><div><strong>Siapkan ruang lembaga</strong><small>Tim membantu menata akses dan memeriksa domain.</small></div></li>
                <li><span>03</span><div><strong>Kelola dan beri masukan</strong><small>Pantau layanan, sampaikan kendala, dan ikuti perkembangannya.</small></div></li>
            </ol>
        </section>

        <section class="platform-home__contribution" id="dukungan" aria-labelledby="contribution-title">
            <span class="platform-home__contribution-mark"><x-pesantren-ui::icon name="heart" /></span>
            <div>
                <p class="platform-home__eyebrow">KONTRIBUSI SUKARELA</p>
                <h2 id="contribution-title">Dukungan untuk menjaga layanan terus bertumbuh.</h2>
                <p>Kontribusi sukarela dapat membantu kebutuhan infrastruktur, sumber daya manusia, dan pengembangan Pesantren.online. Kontribusi tidak wajib dan tidak menentukan akses layanan.</p>
            </div>
            <span class="platform-home__contribution-label">Tidak wajib<br>Tanpa pengaruh pada akses</span>
        </section>

        <section class="platform-home__faq" id="pertanyaan" aria-labelledby="faq-title">
            <div class="platform-home__faq-heading"><p class="platform-home__eyebrow">JAWABAN SINGKAT</p><h2 id="faq-title">Sebelum mulai menggunakan layanan.</h2></div>
            <div class="platform-home__faq-list">
                <details><summary>Apa itu Pesantren.online?</summary><p>Pesantren.online adalah ruang kerja digital untuk membantu pesantren mengelola website, domain, status layanan, dan komunikasi dukungan.</p></details>
                <details><summary>Apakah kontribusi menentukan akses layanan?</summary><p>Tidak. Kontribusi bersifat sukarela dan tidak menjadi syarat untuk menggunakan layanan platform.</p></details>
                <details><summary>Bagaimana admin pesantren masuk?</summary><p>Pilih “Masuk pesantren”, lalu gunakan domain resmi dan akun yang diberikan administrator lembaga.</p></details>
                <details><summary>Apakah ruang kerja tiap lembaga terpisah?</summary><p>Ya. Akses dan data tiap lembaga dikelola pada ruang tersendiri di bawah pengawasan platform.</p></details>
            </div>
        </section>
    </main>

    <footer class="platform-home__footer">
        <a class="platform-home__brand" href="{{ route('home') }}" aria-label="Pesantren.online, beranda"><span class="platform-home__brand-mark"><x-pesantren-ui::icon name="mosque" /></span><span>pesantren<span>.online</span></span></a>
        <p>Teknologi yang tumbuh bersama lembaga.</p>
        <nav aria-label="Tautan akses"><a href="{{ route('tenant-access.create') }}">Masuk pesantren</a><a href="{{ route('platform.login') }}">Masuk tim</a></nav>
        <small>© {{ now()->year }} Pesantren.online</small>
    </footer>
</body>
</html>

