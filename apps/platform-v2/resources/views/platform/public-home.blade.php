<!doctype html>
<html lang="id" data-theme="dhuha">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Setiap pesantren punya cerita dan kebutuhan digital yang berbeda. Kenali cara Pesantren.online menata website, ruang kerja, dan dukungan bersama lembaga.">
    <meta name="theme-color" content="#182820">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ route('home') }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="Pesantren.online">
    <meta property="og:title" content="Setiap pesantren punya cerita | Pesantren.online">
    <meta property="og:description" content="Cerita dan kebutuhan pesantren menjadi awal ruang digital yang tumbuh bersama.">
    <meta property="og:url" content="{{ route('home') }}">
    <meta property="og:image" content="{{ asset('images/landing/pesantren-campus.webp') }}">
    <meta property="og:image:alt" content="Ilustrasi suasana belajar di lingkungan pesantren">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Setiap pesantren punya cerita | Pesantren.online">
    <meta name="twitter:description" content="Cerita dan kebutuhan pesantren menjadi awal ruang digital yang tumbuh bersama.">
    <meta name="twitter:image" content="{{ asset('images/landing/pesantren-campus.webp') }}">
    <title>Setiap pesantren punya cerita | Pesantren.online</title>
    <link rel="preload" as="image" href="{{ asset('images/landing/pesantren-campus.webp') }}" fetchpriority="high">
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
                    "description": "Pesantren.online membantu pesantren menata website, ruang kerja staf, dan dukungan digital sesuai kebutuhan lembaga.",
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

        <nav class="platform-home__nav" aria-label="Jelajahi Pesantren.online">
            <a href="#story-map-title">Gagasan</a>
            <a href="#ruang-kerja">Layanan</a>
            <a href="#perjalanan">Perjalanan</a>
            <a href="#cerita">Cerita</a>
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
            <nav aria-label="Jelajahi Pesantren.online">
                <a href="#story-map-title">Gagasan</a>
                <a href="#ruang-kerja">Layanan</a>
                <a href="#perjalanan">Perjalanan</a>
                <a href="#cerita">Cerita</a>
                <a href="{{ route('platform.login') }}">Masuk tim</a>
            </nav>
        </details>
    </header>

    <main id="konten">
        <section class="platform-home__hero" aria-labelledby="home-title">
            <div class="platform-home__hero-art" aria-hidden="true">
                <img src="{{ asset('images/landing/pesantren-campus.webp') }}" alt="" width="1536" height="1024" fetchpriority="high" decoding="async">
            </div>
            <div class="platform-home__hero-copy">
                <p class="platform-home__eyebrow"><span class="platform-home__eyebrow-rule"></span> RUANG DIGITAL · BAB 01</p>
                <h1 id="home-title"><span>Setiap pesantren</span><span>punya <em>cerita.</em></span></h1>
                <p class="platform-home__intro">Dari website yang mengenalkan lembaga, hingga ruang kerja untuk urusan sehari-hari—mulai dari kebutuhan yang paling terasa.</p>
                <div class="platform-home__hero-actions">
                    <a class="platform-home__primary" href="#perjalanan">Ikuti perjalanannya <span aria-hidden="true">↘</span></a>
                    <a class="platform-home__secondary" href="{{ route('tenant-access.create') }}">Masuk pesantren <span aria-hidden="true">↗</span></a>
                </div>
                <div class="platform-home__hero-note"><span class="platform-home__note-index">DARI LEMBAGA</span><span>Setiap perjalanan dimulai dari kebutuhan nyata.</span></div>
            </div>

            <div class="platform-home__card-stack" role="group" aria-label="Tiga bagian cerita layanan Pesantren.online">
                <article class="platform-home__story-card platform-home__story-card--site">
                    <span class="platform-home__story-card-index">01 · SITUS</span>
                    <svg viewBox="0 0 48 48" fill="none" aria-hidden="true"><rect x="6" y="8" width="36" height="31" rx="2"/><path d="M6 16h36M12 12h.01M16 12h.01M21 12h.01M13 23h12v10H13zM29 24h8M29 29h8M29 34h5"/></svg>
                    <h2>Dikenal</h2>
                    <p>Informasi lembaga hadir di ruang publik.</p>
                </article>
                <article class="platform-home__story-card platform-home__story-card--workspace">
                    <span class="platform-home__story-card-index">02 · RUANG LEMBAGA</span>
                    <svg viewBox="0 0 48 48" fill="none" aria-hidden="true"><rect x="7" y="7" width="34" height="34" rx="2"/><path d="M17 7v34M23 16h12M23 22h8M23 29h12M23 35h8"/></svg>
                    <h2>Dikelola</h2>
                    <p>Urusan digital tertata untuk tim.</p>
                </article>
                <article class="platform-home__story-card platform-home__story-card--community">
                    <span class="platform-home__story-card-index">03 · CERITA</span>
                    <svg viewBox="0 0 48 48" fill="none" aria-hidden="true"><path d="M7 10h34v24H22l-9 6v-6H7V10Z"/><path d="M15 19h18M15 25h12"/></svg>
                    <h2>Tumbuh</h2>
                    <p>Masukan menjadi bagian perjalanan.</p>
                </article>
            </div>

            <p class="platform-home__hero-caption">Ilustrasi suasana pesantren · Karya visual, bukan dokumentasi lembaga tertentu</p>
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

        <section class="platform-home__ugc" id="cerita" aria-labelledby="ugc-title">
            <div class="platform-home__ugc-copy">
                <p class="platform-home__eyebrow">SUARA PESANTREN · BAB 03</p>
                <h2 id="ugc-title">Cerita pesantren dimulai dari sini.</h2>
                <p>Kami sedang mengumpulkan pengalaman nyata dari pengelola pesantren: hal yang ingin dirapikan, langkah yang membantu, dan bagian yang masih perlu dibenahi.</p>
                <a class="platform-home__primary" href="mailto:admin@pesantren.online?subject=Cerita%20untuk%20Pesantren.online&amp;body=Nama%20lembaga%3A%0A%0AApa%20yang%20ingin%20ditata%3A%0A%0ACerita%20atau%20masukan%3A%0A%0AKontak%20yang%20bisa%20dihubungi%20%28opsional%29%3A%0A%0ASaya%20bersedia%20dihubungi%20untuk%20membahas%20izin%20publikasi%3A%20Ya%2FTidak">Kirim cerita Anda <span aria-hidden="true">↗</span></a>
            </div>
            <div class="platform-home__ugc-card">
                <div class="platform-home__ugc-card-top"><span>RUANG CERITA PESANTREN</span><span>KISAH PERTAMA DITUNGGU</span></div>
                <p class="platform-home__ugc-question">Apa yang ingin lebih tertata di pesantren Anda?</p>
                <ul>
                    <li><span>01</span>Website dan informasi lembaga</li>
                    <li><span>02</span>Aktivitas dan kebutuhan tim</li>
                    <li><span>03</span>Dukungan untuk urusan digital</li>
                </ul>
                <p class="platform-home__ugc-note">Belum ada kiriman cerita yang ditampilkan. Setiap kisah ditinjau, lalu izin terpisah diminta sebelum nama, kutipan, atau foto diterbitkan. Jangan sertakan data pribadi santri.</p>
            </div>
        </section>

        <section class="platform-home__contribution" id="kontribusi" aria-labelledby="contribution-title">
            <span class="platform-home__contribution-index">CATATAN<br>04</span>
            <div>
                <p class="platform-home__eyebrow">IKHTIAR BERSAMA</p>
                <h2 id="contribution-title">Menjaga ruang digital ini terus bertumbuh.</h2>
                <p>Kontribusi sukarela dapat membantu kebutuhan infrastruktur, sumber daya manusia, dan pengembangan Pesantren.online. Kontribusi tidak wajib dan tidak menentukan akses layanan.</p>
            </div>
            <span class="platform-home__contribution-seal" aria-label="Sukarela, tidak memengaruhi akses"><b>وَتَعَاوَنُوا</b><small>SUKARELA<br>TANPA SYARAT AKSES</small></span>
        </section>

        <section class="platform-home__faq" id="pertanyaan" aria-labelledby="faq-title">
            <div class="platform-home__faq-heading"><p class="platform-home__eyebrow">TANYA JAWAB · 05</p><h2 id="faq-title">Beberapa hal sebelum memulai.</h2><p>Jawaban ringkas tentang ruang kerja digital Pesantren.online.</p></div>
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
