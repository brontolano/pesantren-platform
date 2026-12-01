<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Pesantren.online membantu tim pesantren mengelola layanan digital dalam ruang kerja yang tertata dan terpisah.">
    <meta name="theme-color" content="#123c35">
    <title>Pesantren.online — Ruang kerja digital untuk pesantren</title>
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
            <a href="#kontribusi">Kontribusi</a>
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
                <h1 id="home-title">Teknologi yang membantu pesantren <em>bertumbuh.</em></h1>
                <p class="platform-home__intro">Satu ruang kerja untuk mengelola layanan digital lembaga, merawat website, dan menjaga setiap pesantren tetap memiliki ruangnya sendiri.</p>
                <div class="platform-home__hero-actions">
                    <a class="platform-home__primary" href="{{ route('tenant-access.create') }}">Masuk ke ruang pesantren <span aria-hidden="true">→</span></a>
                    <a class="platform-home__secondary" href="#layanan">Kenali platform</a>
                </div>
                <div class="platform-home__trust"><span class="platform-home__trust-icon"><x-pesantren-ui::icon name="shield-check" /></span><span><strong>Ruang lembaga terpisah</strong><small>Akses mengikuti akun dan lembaga masing-masing.</small></span></div>
            </div>

            <div class="platform-home__visual" aria-label="Ilustrasi ruang kerja dengan data contoh">
                <div class="platform-home__visual-glow"></div>
                <div class="platform-home__visual-arch"><x-pesantren-ui::icon name="mosque" /></div>
                <div class="platform-home__workspace">
                    <div class="platform-home__workspace-top"><span class="platform-home__workspace-brand"><x-pesantren-ui::icon name="mosque" size="sm" /> Tampilan contoh</span><span class="platform-home__workspace-avatar">A</span></div>
                    <div class="platform-home__workspace-greeting"><span>Assalamu’alaikum</span><strong>Selamat datang kembali</strong><small>Pondok Pesantren Al-Hikmah</small></div>
                    <div class="platform-home__workspace-stats"><div><span class="platform-home__stat-icon"><x-pesantren-ui::icon name="globe" size="sm" /></span><span><small>Domain utama</small><strong>alhikmah.id</strong></span><b>Aktif</b></div><div><span class="platform-home__stat-icon platform-home__stat-icon--mint"><x-pesantren-ui::icon name="activity" size="sm" /></span><span><small>Status layanan</small><strong>Berjalan baik</strong></span><i></i></div></div>
                    <div class="platform-home__workspace-foot"><span class="platform-home__mini-avatars"><i>U</i><i>P</i><i>+</i></span><span>Ruang kerja khusus lembaga</span><x-pesantren-ui::icon name="arrow-right" size="sm" /></div>
                </div>
                <div class="platform-home__floating-note"><span><x-pesantren-ui::icon name="check-circle" /></span><div><strong>Data tetap terpisah</strong><small>Setiap lembaga, ruangnya sendiri</small></div></div>
                <span class="platform-home__visual-caption">Satu platform, ruang kerja khusus untuk tiap lembaga</span>
            </div>
            <div class="platform-home__hero-stamp" aria-hidden="true"><span>BERSAMA</span><x-pesantren-ui::icon name="mosque" /><span>PESANTREN</span></div>
        </section>

        <section class="platform-home__values" aria-label="Prinsip Pesantren.online">
            <div><span class="platform-home__value-number">01</span><span><strong>Berangkat dari kebutuhan lembaga</strong><small>Alur kerja disusun untuk membantu tim pesantren.</small></span></div>
            <div><span class="platform-home__value-number">02</span><span><strong>Ruang kerja yang terpisah</strong><small>Setiap lembaga memiliki akses dan ruang data sendiri.</small></span></div>
            <div><span class="platform-home__value-number">03</span><span><strong>Dikembangkan bersama</strong><small>Masukan lembaga menjadi arah perbaikan platform.</small></span></div>
        </section>

        <section class="platform-home__services" id="layanan" aria-labelledby="services-title">
            <div class="platform-home__section-heading"><p class="platform-home__eyebrow">DIBUAT UNTUK KERJA SEHARI-HARI</p><h2 id="services-title">Satu tempat untuk merawat layanan digital lembaga.</h2><p>Tim dapat mengelola identitas, website, layanan, dan komunikasi tanpa kehilangan konteks lembaganya.</p></div>
            <div class="platform-home__service-grid">
                <article class="platform-home__service-card"><span class="platform-home__service-icon"><x-pesantren-ui::icon name="globe" /></span><p class="platform-home__service-index">01 / WEBSITE</p><h3>Website dan domain</h3><p>Kelola informasi publik lembaga dan lihat domain yang terhubung ke ruang kerja.</p><a href="{{ route('tenant-access.create') }}">Buka ruang pesantren <span aria-hidden="true">→</span></a></article>
                <article class="platform-home__service-card platform-home__service-card--featured"><span class="platform-home__service-icon"><x-pesantren-ui::icon name="dashboard" /></span><p class="platform-home__service-index">02 / OPERASIONAL</p><h3>Ringkasan layanan</h3><p>Pantau status layanan dan aktivitas penting dalam satu dashboard yang mudah dipahami.</p><a href="{{ route('tenant-access.create') }}">Masuk ke dashboard <span aria-hidden="true">→</span></a></article>
                <article class="platform-home__service-card"><span class="platform-home__service-icon"><x-pesantren-ui::icon name="inbox" /></span><p class="platform-home__service-index">03 / DUKUNGAN</p><h3>Komunikasi terarah</h3><p>Catat pertanyaan dan tindak lanjut bersama tim support dalam ruang kerja lembaga.</p><a href="{{ route('tenant-access.create') }}">Lihat jalur dukungan <span aria-hidden="true">→</span></a></article>
            </div>
        </section>

        <section class="platform-home__workflow" id="cara-kerja" aria-labelledby="workflow-title">
            <div class="platform-home__workflow-copy"><p class="platform-home__eyebrow">BERTAHAP DAN TERJAGA</p><h2 id="workflow-title">Mulai dari ruang yang jelas.</h2><p>Setiap lembaga dibantu melalui proses aktivasi, pemeriksaan domain, dan penyiapan akses. Tim platform menangani perubahan teknis bersama penanggung jawab lembaga.</p><a href="{{ route('tenant-access.create') }}">Masuk ke ruang lembaga <span aria-hidden="true">→</span></a></div>
            <ol class="platform-home__steps"><li><span>01</span><div><strong>Kenali kebutuhan</strong><small>Tim memahami lembaga dan layanan yang diperlukan.</small></div></li><li><span>02</span><div><strong>Siapkan ruang kerja</strong><small>Akses, domain, dan layanan disiapkan dengan pemeriksaan.</small></div></li><li><span>03</span><div><strong>Kelola bersama</strong><small>Admin lembaga dan tim support melanjutkan perawatan.</small></div></li></ol>
        </section>

        <section class="platform-home__contribution" id="kontribusi" aria-labelledby="contribution-title"><span class="platform-home__contribution-mark"><x-pesantren-ui::icon name="heart" /></span><div><p class="platform-home__eyebrow">GERAK BERSAMA</p><h2 id="contribution-title">Kontribusi sukarela untuk keberlanjutan platform.</h2><p>Kontribusi dapat membantu kebutuhan infrastruktur, sumber daya manusia, dan pengembangan Pesantren.online. Kontribusi bersifat sukarela dan tidak menentukan akses layanan.</p></div><span class="platform-home__contribution-note">Sukarela<br><strong>tanpa syarat layanan</strong></span></section>
    </main>

    <footer class="platform-home__footer"><a class="platform-home__brand" href="{{ route('home') }}"><span class="platform-home__brand-mark"><x-pesantren-ui::icon name="mosque" /></span><span>pesantren<span>.online</span></span></a><p>Teknologi yang tumbuh bersama lembaga.</p><div><a href="{{ route('tenant-access.create') }}">Masuk pesantren</a><a href="{{ route('platform.login') }}">Masuk tim</a></div><small>© {{ now()->year }} Pesantren.online</small></footer>
</body>
</html>
