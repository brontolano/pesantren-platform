<!doctype html>
<html lang="id" data-theme="dhuha">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Kenali cara Pesantren.online membantu pesantren menata website, ruang kerja staf, dan dukungan digital, selangkah demi selangkah bersama lembaga.">
    <meta name="theme-color" content="#f6f2e9">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ route('home') }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="Pesantren.online">
    <meta property="og:title" content="Ruang digital yang tumbuh bersama pesantren | Pesantren.online">
    <meta property="og:description" content="Dari website publik hingga ruang kerja staf, kenali langkah menata layanan digital bersama Pesantren.online.">
    <meta property="og:url" content="{{ route('home') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Ruang digital yang tumbuh bersama pesantren | Pesantren.online">
    <meta name="twitter:description" content="Dari website publik hingga ruang kerja staf, kenali langkah menata layanan digital bersama Pesantren.online.">
    <title>Ruang digital yang tumbuh bersama pesantren | Pesantren.online</title>
    <script>
        try {
            const savedTheme = localStorage.getItem('po-home-theme');
            if (savedTheme === 'dhuha' || savedTheme === 'tahajud') document.documentElement.dataset.theme = savedTheme;
        } catch (_) {}
    </script>
    <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@graph": [
                {
                    "@@type": "Organization",
                    "@@id": "{{ route('home') }}#organization",
                    "name": "Pesantren.online",
                    "url": "{{ route('home') }}",
                    "description": "Pesantren.online membantu lembaga menata website, ruang kerja staf, dan dukungan digital secara bertahap.",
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
                        { "@@type": "Question", "name": "Apa itu Pesantren.online?", "acceptedAnswer": { "@@type": "Answer", "text": "Pesantren.online membantu lembaga menata website, domain, ruang kerja staf, dan dukungan digital secara bertahap." } },
                        { "@@type": "Question", "name": "Apakah semua layanan harus dimulai sekaligus?", "acceptedAnswer": { "@@type": "Answer", "text": "Tidak. Penyiapan dimulai dari kebutuhan yang disepakati dan kesiapan lembaga." } },
                        { "@@type": "Question", "name": "Apakah kontribusi sukarela menentukan akses?", "acceptedAnswer": { "@@type": "Answer", "text": "Tidak. Kontribusi sukarela tidak wajib dan tidak menentukan akses layanan." } },
                        { "@@type": "Question", "name": "Bagaimana cara masuk ke ruang kerja?", "acceptedAnswer": { "@@type": "Answer", "text": "Pilih Masuk pesantren dan gunakan domain resmi serta akun yang diberikan administrator lembaga." } }
                    ]
                }
            ]
        }
    </script>
    @vite(['resources/css/app.css', 'resources/css/public-home.css', 'resources/js/app.js'])
</head>
<body class="platform-home">
    <a class="pu-skip-link" href="#konten">Lewati ke konten utama</a>

    <header class="platform-home__header">
        <a class="platform-home__brand" href="{{ route('home') }}" aria-label="Pesantren.online, beranda">
            <span class="platform-home__brand-mark" aria-hidden="true">
                <svg viewBox="0 0 40 40" fill="none"><path d="M6.5 9.5c5.8-.7 10.2 1 13.5 4.2v17c-3.3-3.2-7.7-4.9-13.5-4.2v-17Z"/><path d="M33.5 9.5c-5.8-.7-10.2 1-13.5 4.2v17c3.3-3.2 7.7-4.9 13.5-4.2v-17Z"/><path d="M10 14.3c3.4.1 6.1 1.1 8.2 2.7M10 19c3.4.1 6.1 1.1 8.2 2.7M30 14.3c-3.4.1-6.1 1.1-8.2 2.7M30 19c-3.4.1-6.1 1.1-8.2 2.7M13 31.5h14"/></svg>
            </span>
            <span>pesantren<span>.online</span></span>
        </a>

        <nav class="platform-home__nav" aria-label="Jelajahi cerita Pesantren.online">
            <a href="#story-map-title">Gagasan</a>
            <a href="#ruang-kerja">Layanan</a>
            <a href="#perjalanan">Perjalanan</a>
            <a href="#dukungan">Dukungan</a>
        </nav>

        <div class="platform-home__actions">
            <button class="platform-home__theme-toggle" type="button" data-theme-toggle aria-label="Ganti ke tema Tahajud" aria-pressed="false">
                <svg class="platform-home__theme-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3.5"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
                <span data-theme-label>Dhuha</span>
            </button>
            <a class="platform-home__team-link" href="{{ route('platform.login') }}">Masuk tim</a>
            <a class="platform-home__login" href="{{ route('tenant-access.create') }}">Masuk pesantren <span aria-hidden="true">↗</span></a>
        </div>

        <details class="platform-home__mobile-menu">
            <summary aria-label="Buka navigasi"><span></span><span></span></summary>
            <nav aria-label="Jelajahi cerita Pesantren.online">
                <a href="#story-map-title">Gagasan</a>
                <a href="#ruang-kerja">Layanan</a>
                <a href="#perjalanan">Perjalanan</a>
                <a href="#dukungan">Dukungan</a>
                <a href="{{ route('platform.login') }}">Masuk tim</a>
            </nav>
        </details>
    </header>

    <main id="konten">
        <section class="platform-home__hero" aria-labelledby="home-title">
            <div class="platform-home__hero-art" aria-hidden="true">
                <svg viewBox="0 0 1000 700" fill="none" preserveAspectRatio="xMidYMid slice">
                    <defs>
                        <linearGradient id="campus-sky" x1="500" y1="25" x2="500" y2="690" gradientUnits="userSpaceOnUse"><stop stop-color="#637668"/><stop offset=".62" stop-color="#344c3d"/><stop offset="1" stop-color="#17271f"/></linearGradient>
                        <linearGradient id="campus-light" x1="592" y1="160" x2="592" y2="640" gradientUnits="userSpaceOnUse"><stop stop-color="#d7b28c"/><stop offset="1" stop-color="#8c7660"/></linearGradient>
                        <pattern id="campus-grid" width="44" height="44" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><path d="M0 0h44M0 0v44" stroke="#f4e4c9" stroke-opacity=".11"/></pattern>
                    </defs>
                    <path fill="url(#campus-sky)" d="M0 0h1000v700H0z"/>
                    <path fill="url(#campus-grid)" d="M0 0h1000v700H0z"/>
                    <circle cx="764" cy="152" r="106" fill="#d4ab74" fill-opacity=".16"/>
                    <circle cx="764" cy="152" r="70" stroke="#ead1a9" stroke-opacity=".42"/>
                    <circle cx="764" cy="152" r="54" stroke="#ead1a9" stroke-opacity=".25"/>
                    <path d="M0 467c151-68 235-72 364-34 98 28 206 13 311-26 113-42 219-43 325 4v289H0V467Z" fill="#263b2e"/>
                    <path d="m326 294 260-122 285 122H326Z" fill="#293e31" stroke="#d7bc96" stroke-opacity=".72" stroke-width="3"/>
                    <path d="M370 295h455v249H370z" fill="url(#campus-light)"/>
                    <path d="M347 295h501v29H347z" fill="#4d5546"/>
                    <path d="M403 344h84v152h-84zM526 344h84v152h-84zM649 344h84v152h-84zM772 344h36v152h-36z" fill="#34483a" stroke="#dfc39c" stroke-opacity=".58" stroke-width="3"/>
                    <path d="M421 367h48m-48 15h48m-48 15h48m-48 15h48m-48 15h48M544 367h48m-48 15h48m-48 15h48m-48 15h48m-48 15h48M667 367h48m-48 15h48m-48 15h48m-48 15h48m-48 15h48" stroke="#d4b58c" stroke-opacity=".34" stroke-width="2"/>
                    <path d="M0 552c186-44 330-32 474 7 187 50 325 32 526-29v170H0V552Z" fill="#17271f"/>
                    <path d="M112 352c-42-55-60-112-49-168 30 50 49 102 49 168Zm0 0c-4-77 12-140 59-187-14 68-33 130-59 187Zm0 0c-39-50-79-83-130-99 38 46 80 80 130 99Z" fill="#667653"/>
                    <path d="M875 406c-24-53-24-105-1-156 18 49 26 100 1 156Zm0 0c9-70 37-123 91-158-28 55-59 109-91 158Zm0 0c-24-42-58-76-104-101 25 46 60 82 104 101Z" fill="#788363"/>
                    <path d="M80 583c105-22 168-20 253 0m338 8c115 17 188 9 266-13" stroke="#c5aa7e" stroke-opacity=".34" stroke-width="2"/>
                    <path d="M245 522v59m-28-24h56m-28-19-22 39m45-39-45 39M856 528v58m-26-24h52m-26-19-21 39m42-39-42 39" stroke="#d7bd95" stroke-opacity=".62" stroke-width="3"/>
                </svg>
            </div>
            <div class="platform-home__hero-copy">
                <p class="platform-home__eyebrow"><span class="platform-home__eyebrow-rule"></span> BAB 01 · RUANG DIGITAL PESANTREN</p>
                <h1 id="home-title">Urusan digital pesantren, tertata dalam satu ruang kerja.</h1>
                <p class="platform-home__intro">Setiap pesantren punya cara sendiri untuk tumbuh. Mulai dari informasi yang ingin dibagikan, akses staf yang perlu ditata, hingga domain yang perlu disiapkan. Satu langkah pada satu waktu.</p>
                <div class="platform-home__hero-actions">
                    <a class="platform-home__primary" href="#ruang-kerja">Jelajahi layanan <span aria-hidden="true">↘</span></a>
                    <a class="platform-home__secondary" href="{{ route('tenant-access.create') }}">Masuk pesantren <span aria-hidden="true">↗</span></a>
                </div>
                <div class="platform-home__hero-note"><span class="platform-home__note-index">NARASI 01</span><span>Dimulai dari yang paling dibutuhkan lembaga.</span></div>
            </div>

            <div class="platform-home__folio" role="img" aria-label="Pratinjau konsep ruang kerja Pesantren.online. Data hanya ilustrasi dan bukan layanan aktif.">
                <div class="platform-home__folio-caption"><span>MEJA LAYANAN</span><span>PRATINJAU KONSEP</span></div>
                <div class="platform-home__folio-rule"></div>
                <div class="platform-home__folio-grid">
                    <div class="platform-home__folio-sidebar">
                        <span class="platform-home__folio-symbol" aria-hidden="true"><svg viewBox="0 0 40 40" fill="none"><path d="M6.5 9.5c5.8-.7 10.2 1 13.5 4.2v17c-3.3-3.2-7.7-4.9-13.5-4.2v-17Z"/><path d="M33.5 9.5c-5.8-.7-10.2 1-13.5 4.2v17c3.3-3.2 7.7-4.9 13.5-4.2v-17Z"/></svg></span>
                        <span class="platform-home__folio-nav-item is-active"><i></i> Ringkasan</span>
                        <span class="platform-home__folio-nav-item"><i></i> Website</span>
                        <span class="platform-home__folio-nav-item"><i></i> Dukungan</span>
                        <span class="platform-home__folio-sidebar-note">RUANG LEMBAGA</span>
                    </div>
                    <div class="platform-home__folio-main">
                        <div class="platform-home__folio-greeting"><span>Ruang kerja lembaga</span><span class="platform-home__folio-avatar">L</span></div>
                        <h2>Assalamu’alaikum.</h2>
                        <p class="platform-home__folio-description">Ringkasan layanan digital lembaga Anda.</p>
                        <div class="platform-home__folio-status"><span class="platform-home__status-mark"></span><span><b>Website lembaga</b><small>Informasi domain dan status</small></span><span class="platform-home__folio-chevron">↗</span></div>
                        <div class="platform-home__folio-status"><span class="platform-home__status-mark platform-home__status-mark--muted"></span><span><b>Ruang dukungan</b><small>Komunikasi dengan tim bantuan</small></span><span class="platform-home__folio-chevron">↗</span></div>
                        <div class="platform-home__folio-footnote"><span>CONTOH TAMPILAN</span><span>Data ilustrasi, bukan layanan aktif</span></div>
                    </div>
                </div>
                <div class="platform-home__hero-float platform-home__hero-float--domain"><span class="platform-home__float-glyph" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="8.5"/><path d="M3.8 12h16.4M12 3.5c2.1 2.2 3.2 5 3.2 8.5s-1.1 6.3-3.2 8.5C9.9 18.3 8.8 15.5 8.8 12s1.1-6.3 3.2-8.5Z"/></svg></span><span><small>CONTOH AREA</small><b>Website &amp; domain</b></span></div>
                <div class="platform-home__hero-float platform-home__hero-float--support"><span class="platform-home__float-glyph" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 5.5h16v11H11l-5 3v-3H4v-11Z"/><path d="M8 10.5h.01M12 10.5h.01M16 10.5h.01"/></svg></span><span><small>JALUR KOMUNIKASI</small><b>Dukungan lembaga</b></span></div>
                <span class="platform-home__folio-stamp" aria-hidden="true">N<br>01</span>
            </div>

            <span class="platform-home__hero-marginalia" aria-hidden="true">سُهُولَةٌ<br><i>kemudahan</i></span>
        </section>

        <section class="platform-home__story-map" aria-labelledby="story-map-title">
            <div class="platform-home__story-intro">
                <p class="platform-home__eyebrow">SEBUAH PERJALANAN · 01</p>
                <h2 id="story-map-title">Dari dikenal publik hingga pekerjaan tim lebih tertata.</h2>
                <p>Situs publik mempertemukan lembaga dengan masyarakat. Ruang kerja staf membantu mengatur urusan digital. Jalur dukungan menghubungkan kebutuhan lembaga dengan tim platform.</p>
            </div>
            <div class="platform-home__story-flow" role="group" aria-label="Skema konsep: website publik, ruang kerja lembaga, dan dukungan">
                <article class="platform-home__story-node">
                    <span class="platform-home__story-number">01</span>
                    <div class="platform-home__story-drawing platform-home__story-drawing--public" aria-hidden="true"><svg viewBox="0 0 120 76" fill="none"><rect x="10" y="10" width="100" height="56" rx="1"/><path d="M10 22h100M20 17h.01M25 17h.01M30 17h.01M22 34h31v21H22zM62 36h34M62 43h27M62 50h30M22 60h74"/></svg></div>
                    <span class="platform-home__story-kicker">SITUS PUBLIK</span>
                    <h3>Dikenal</h3>
                    <p>Profil dan kabar lembaga punya tempat untuk dijangkau masyarakat.</p>
                </article>
                <span class="platform-home__story-connector" aria-hidden="true"><svg viewBox="0 0 80 20" fill="none"><path d="M2 10h72m-8-7 8 7-8 7"/></svg></span>
                <article class="platform-home__story-node">
                    <span class="platform-home__story-number">02</span>
                    <div class="platform-home__story-drawing platform-home__story-drawing--workspace" aria-hidden="true"><svg viewBox="0 0 120 76" fill="none"><rect x="12" y="9" width="96" height="58" rx="1"/><path d="M35 9v58M20 20h9M20 29h9M20 38h9M45 23h50M45 32h39M45 47h50M45 56h30"/></svg></div>
                    <span class="platform-home__story-kicker">RUANG LEMBAGA</span>
                    <h3>Dikelola</h3>
                    <p>Urusan digital dikelola melalui ruang kerja khusus bagi lembaga.</p>
                </article>
                <span class="platform-home__story-connector" aria-hidden="true"><svg viewBox="0 0 80 20" fill="none"><path d="M2 10h72m-8-7 8 7-8 7"/></svg></span>
                <article class="platform-home__story-node">
                    <span class="platform-home__story-number">03</span>
                    <div class="platform-home__story-drawing platform-home__story-drawing--support" aria-hidden="true"><svg viewBox="0 0 120 76" fill="none"><path d="M18 13h84v45H56L37 68V58H18V13Z"/><path d="M37 31h46M37 40h35"/></svg></div>
                    <span class="platform-home__story-kicker">TIM DUKUNGAN</span>
                    <h3>Didampingi</h3>
                    <p>Pertanyaan dan kendala dibahas bersama tim Pesantren.online.</p>
                </article>
            </div>
            <p class="platform-home__story-caption"><span>SKEMA KONSEP</span> Alur ini menggambarkan arah layanan, bukan status aktif setiap fitur.</p>
        </section>

        <section class="platform-home__services" id="ruang-kerja" aria-labelledby="services-title">
            <div class="platform-home__section-heading">
                <p class="platform-home__eyebrow">LEMBAR KERJA · 01</p>
                <div class="platform-home__section-heading-main">
                    <h2 id="services-title">Satu ruang untuk kebutuhan yang saling terhubung.</h2>
                    <p>Setiap bagian punya peran berbeda. Layanan disiapkan bertahap mengikuti kesiapan platform dan kebutuhan pesantren.</p>
                </div>
            </div>

            <div class="platform-home__service-grid">
                <article class="platform-home__service-card platform-home__service-card--website">
                    <div class="platform-home__service-top"><span>01 / SITUS &amp; DOMAIN</span><span class="platform-home__service-glyph" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="8.5"/><path d="M3.8 12h16.4M12 3.5c2.1 2.2 3.2 5 3.2 8.5s-1.1 6.3-3.2 8.5C9.9 18.3 8.8 15.5 8.8 12s1.1-6.3 3.2-8.5Z"/></svg></span></div>
                    <div class="platform-home__service-illustration platform-home__service-illustration--web" aria-hidden="true"><span class="platform-home__browser-dots"><i></i><i></i><i></i></span><span class="platform-home__browser-line"></span><span class="platform-home__browser-block"></span><span class="platform-home__browser-lines"></span></div>
                    <h3>Website dan domain</h3>
                    <p>Bagian ini dirancang untuk menata informasi situs, domain, dan perkembangan penyiapannya.</p>
                    <span class="platform-home__service-foot">SITUS PUBLIK · DAPAT DILIHAT UMUM</span>
                </article>
                <article class="platform-home__service-card platform-home__service-card--workspace">
                    <div class="platform-home__service-top"><span>02 / RUANG STAF</span><span class="platform-home__service-glyph" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="3.5" y="4" width="17" height="16" rx="1"/><path d="M8.5 4v16M3.5 9h5m0 5h-5m10-4h3m-3 4h3"/></svg></span></div>
                    <div class="platform-home__service-illustration platform-home__service-illustration--workspace" aria-hidden="true"><span></span><i></i><b></b></div>
                    <h3>Ruang kerja lembaga</h3>
                    <p>Ruang kerja dirancang agar akses staf dan urusan digital tiap lembaga tertata terpisah.</p>
                    <span class="platform-home__service-foot">AKSES TERBATAS · PERLU MASUK</span>
                </article>
                <article class="platform-home__service-card platform-home__service-card--support" id="dukungan">
                    <div class="platform-home__service-top"><span>03 / BANTUAN</span><span class="platform-home__service-glyph" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 5.5h16v11H11l-5 3v-3H4v-11Z"/><path d="M8 10.5h.01M12 10.5h.01M16 10.5h.01"/></svg></span></div>
                    <div class="platform-home__service-illustration platform-home__service-illustration--support" aria-hidden="true"><span></span><span></span><i></i></div>
                    <h3>Dukungan dan tindak lanjut</h3>
                    <p>Kebutuhan dan kendala dibahas melalui jalur dukungan yang disepakati bersama.</p>
                    <span class="platform-home__service-foot">JALUR DUKUNGAN · DISEPAKATI BERSAMA</span>
                </article>
            </div>
        </section>

        <section class="platform-home__journey" id="perjalanan" aria-labelledby="journey-title">
            <div class="platform-home__journey-heading">
                <p class="platform-home__eyebrow">GARIS PERJALANAN · 02</p>
                <h2 id="journey-title">Setiap perjalanan dimulai dari kebutuhan yang paling terasa.</h2>
                <p>Tak perlu menata semuanya sekaligus. Tentukan prioritas, siapkan ruangnya bersama, lalu lanjutkan sesuai kesiapan lembaga.</p>
            </div>
            <ol class="platform-home__steps">
                <li><span class="platform-home__step-index">01</span><div><span class="platform-home__step-kicker">MULA DARI CERITA</span><h3>Kenali yang dibutuhkan</h3><p>Ceritakan bagian yang ingin ditata lebih dulu, dari website hingga domain.</p></div></li>
                <li><span class="platform-home__step-index">02</span><div><span class="platform-home__step-kicker">SUSUN BERSAMA</span><h3>Siapkan ruang lembaga</h3><p>Urutan kerja dan akses dibahas bersama sesuai kesiapan lembaga.</p></div></li>
                <li><span class="platform-home__step-index">03</span><div><span class="platform-home__step-kicker">TUMBUH BERTAHAP</span><h3>Lanjutkan dengan masukan</h3><p>Sampaikan kebutuhan berikutnya agar pengembangan tetap dekat dengan kegiatan pesantren.</p></div></li>
            </ol>
        </section>

        <section class="platform-home__contribution" id="kontribusi" aria-labelledby="contribution-title">
            <span class="platform-home__contribution-index">CATATAN<br>03</span>
            <div>
                <p class="platform-home__eyebrow">IKHTIAR BERSAMA</p>
                <h2 id="contribution-title">Menjaga ruang digital ini terus bertumbuh.</h2>
                <p>Kontribusi sukarela dapat membantu kebutuhan infrastruktur, sumber daya manusia, dan pengembangan Pesantren.online. Kontribusi tidak wajib dan tidak menentukan akses layanan.</p>
            </div>
            <span class="platform-home__contribution-seal" aria-label="Sukarela, tidak memengaruhi akses"><b>وَتَعَاوَنُوا</b><small>SUKARELA<br>TANPA SYARAT AKSES</small></span>
        </section>

        <section class="platform-home__faq" id="pertanyaan" aria-labelledby="faq-title">
            <div class="platform-home__faq-heading"><p class="platform-home__eyebrow">TANYA JAWAB · 04</p><h2 id="faq-title">Beberapa hal sebelum memulai.</h2><p>Jawaban ringkas tentang ruang kerja digital Pesantren.online.</p></div>
            <div class="platform-home__faq-list">
                <details><summary>Apa itu Pesantren.online?</summary><p>Pesantren.online membantu lembaga menata website, domain, ruang kerja staf, dan dukungan digital secara bertahap.</p></details>
                <details><summary>Apakah semua layanan harus dimulai sekaligus?</summary><p>Tidak. Penyiapan dimulai dari kebutuhan yang disepakati dan kesiapan lembaga.</p></details>
                <details><summary>Apakah kontribusi sukarela menentukan akses layanan?</summary><p>Tidak. Kontribusi tidak wajib dan tidak menjadi syarat untuk menggunakan layanan platform.</p></details>
                <details><summary>Bagaimana admin pesantren masuk?</summary><p>Pilih “Masuk pesantren”, lalu gunakan domain resmi dan akun yang diberikan administrator lembaga.</p></details>
            </div>
        </section>

        <section class="platform-home__closing" aria-labelledby="closing-title">
            <span class="platform-home__closing-ornament" aria-hidden="true">۞</span>
            <p class="platform-home__eyebrow">LANGKAH BERIKUTNYA</p>
            <h2 id="closing-title">Ruang yang tertata dimulai dari percakapan.</h2>
            <p>Masuk ke ruang lembaga atau tim Pesantren.online untuk melanjutkan.</p>
            <div><a class="platform-home__primary" href="{{ route('tenant-access.create') }}">Masuk pesantren <span aria-hidden="true">↗</span></a><a class="platform-home__closing-secondary" href="{{ route('platform.login') }}">Masuk tim <span aria-hidden="true">↗</span></a></div>
        </section>
    </main>

    <footer class="platform-home__footer">
        <a class="platform-home__brand" href="{{ route('home') }}" aria-label="Pesantren.online, beranda"><span class="platform-home__brand-mark" aria-hidden="true"><svg viewBox="0 0 40 40" fill="none"><path d="M6.5 9.5c5.8-.7 10.2 1 13.5 4.2v17c-3.3-3.2-7.7-4.9-13.5-4.2v-17ZM33.5 9.5c-5.8-.7-10.2 1-13.5 4.2v17c3.3-3.2 7.7-4.9 13.5-4.2v-17Z"/></svg></span><span>pesantren<span>.online</span></span></a>
        <p>Ruang digital yang disusun bersama pesantren.</p>
        <nav aria-label="Tautan akses"><a href="{{ route('tenant-access.create') }}">Masuk pesantren</a><a href="{{ route('platform.login') }}">Masuk tim</a></nav>
        <small>© {{ now()->year }} Pesantren.online</small>
    </footer>
</body>
</html>
