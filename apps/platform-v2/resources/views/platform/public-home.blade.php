<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Pesantren.online membantu pesantren mengelola website, domain, status layanan, dan dukungan dari ruang kerja digital lembaga.">
    <meta name="theme-color" content="#123c35">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ route('home') }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="Pesantren.online">
    <meta property="og:title" content="Pesantren.online | Ruang kerja digital untuk pesantren">
    <meta property="og:description" content="Kelola website, domain, status layanan, dan dukungan dari ruang kerja digital lembaga.">
    <meta property="og:url" content="{{ route('home') }}">
    <meta property="og:image" content="{{ asset('images/landing/pesantren-campus.webp') }}">
    <meta property="og:image:alt" content="Suasana halaman pesantren dengan pepohonan rindang dan santri menuju bangunan belajar">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Pesantren.online | Ruang kerja digital untuk pesantren">
    <meta name="twitter:description" content="Kelola website, domain, status layanan, dan dukungan dari ruang kerja digital lembaga.">
    <meta name="twitter:image" content="{{ asset('images/landing/pesantren-campus.webp') }}">
    <title>Pesantren.online | Ruang kerja digital untuk pesantren</title>
    <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@graph": [
                {
                    "@@type": "Organization",
                    "@@id": "{{ route('home') }}#organization",
                    "name": "Pesantren.online",
                    "url": "{{ route('home') }}",
                    "description": "Platform untuk membantu pesantren mengelola website, domain, status layanan, dan komunikasi dukungan.",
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
                <h1 id="home-title">Satu ruang kerja untuk urusan digital <em>pesantren.</em></h1>
                <p class="platform-home__intro">Kelola website, domain, status layanan, dan komunikasi dengan tim dukungan dari ruang kerja khusus lembaga.</p>
                <div class="platform-home__hero-actions">
                    <a class="platform-home__primary" href="#layanan">Lihat layanan <span aria-hidden="true">→</span></a>
                    <a class="platform-home__secondary" href="{{ route('tenant-access.create') }}">Masuk pesantren</a>
                </div>
                <div class="platform-home__trust"><span class="platform-home__trust-icon"><x-pesantren-ui::icon name="shield-check" /></span><span><strong>Ruang kerja tiap lembaga terpisah</strong><small>Akses mengikuti akun dan pesantren masing-masing.</small></span></div>
            </div>

            <div class="platform-home__visual">
                <figure class="platform-home__campus-photo">
                    <img src="{{ asset('images/landing/pesantren-campus.webp') }}" alt="Suasana halaman pesantren dengan pepohonan rindang dan santri berjalan menuju bangunan belajar" width="1536" height="1024" fetchpriority="high" decoding="async">
                    <figcaption><span class="platform-home__photo-mark"><x-pesantren-ui::icon name="mosque" /></span><span><strong>Suasana belajar di pesantren</strong><small>Teknologi mendukung pengelolaan lembaga</small></span></figcaption>
                </figure>
                <div class="platform-home__floating-note"><span><x-pesantren-ui::icon name="shield-check" /></span><div><strong>Ruang lembaga terpisah</strong><small>Pengelolaan sesuai akses masing-masing</small></div></div>
                <span class="platform-home__visual-index" aria-hidden="true">PESANTREN · 01</span>
            </div>
        </section>

        <section class="platform-home__values" aria-label="Prinsip Pesantren.online">
            <div><span class="platform-home__value-number">01</span><span><strong>Sesuai kebutuhan lembaga</strong><small>Layanan ditata menurut kebutuhan pesantren.</small></span></div>
            <div><span class="platform-home__value-number">02</span><span><strong>Akses tiap lembaga terpisah</strong><small>Admin masuk ke ruang kerja pesantrennya.</small></span></div>
            <div><span class="platform-home__value-number">03</span><span><strong>Dibangun bersama pengguna</strong><small>Masukan tim pesantren menjadi bahan perbaikan.</small></span></div>
        </section>

        <section class="platform-home__services" id="layanan" aria-labelledby="services-title">
            <div class="platform-home__section-heading">
                <p class="platform-home__eyebrow">LAYANAN DIGITAL LEMBAGA</p>
                <h2 id="services-title">Kelola kebutuhan digital dari satu ruang kerja.</h2>
                <p>Lihat pengelolaan website, domain, status layanan, dan jalur dukungan pesantren.</p>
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
                    <p>Lihat ringkasan layanan dan aktivitas penting dari dashboard lembaga.</p>
                </article>
                <article class="platform-home__service-card">
                    <span class="platform-home__service-index">03 <span>DUKUNGAN</span></span>
                    <span class="platform-home__service-icon"><x-pesantren-ui::icon name="inbox" /></span>
                    <h3>Komunikasi dukungan</h3>
                    <p>Sampaikan pertanyaan dan ikuti tindak lanjut lewat tiket dukungan di dashboard.</p>
                </article>
            </div>
            <a class="platform-home__services-link" href="#layanan">Lihat layanan <span aria-hidden="true">→</span></a>
        </section>

        <section class="platform-home__workflow" id="cara-kerja" aria-labelledby="workflow-title">
            <div class="platform-home__workflow-copy">
                <p class="platform-home__eyebrow">MULAI SECARA BERTAHAP</p>
                <h2 id="workflow-title">Mulai dari kebutuhan pesantren.</h2>
                <p>Tim platform menyiapkan ruang kerja dan akses bersama penanggung jawab lembaga.</p>
            </div>
            <ol class="platform-home__steps">
                <li><span>01</span><div><strong>Kenali kebutuhan</strong><small>Pilih layanan digital yang akan dikelola.</small></div></li>
                <li><span>02</span><div><strong>Siapkan akses</strong><small>Tim menyiapkan ruang kerja dan memeriksa domain lembaga.</small></div></li>
                <li><span>03</span><div><strong>Kelola bersama</strong><small>Admin pesantren mengelola website dan dukungan dari dashboard.</small></div></li>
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
                <details><summary>Apa itu Pesantren.online?</summary><p>Pesantren.online membantu pesantren mengelola website, domain, status layanan, dan komunikasi dukungan melalui ruang kerja lembaga.</p></details>
                <details><summary>Apakah donasi menentukan akses layanan?</summary><p>Tidak. Donasi bersifat sukarela dan tidak menjadi syarat untuk menggunakan layanan platform.</p></details>
                <details><summary>Bagaimana admin pesantren masuk?</summary><p>Pilih “Masuk pesantren”, lalu masukkan domain resmi yang diberikan administrator lembaga.</p></details>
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