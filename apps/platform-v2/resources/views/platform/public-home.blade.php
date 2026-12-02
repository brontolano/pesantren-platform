<!doctype html>
<html lang="id" data-theme="dhuha">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Jejak ilmu dari masa Rasulullah ﷺ hingga pesantren Jawa Barat hari ini, disertai ruang digital untuk website, domain, dan kerja tim lembaga.">
    <meta name="theme-color" content="#12231b">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ route('home') }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="Pesantren.online">
    <meta property="og:title" content="Jejak ilmu, pesantren melangkah | Pesantren.online">
    <meta property="og:description" content="Sebuah perjalanan visual dari tradisi belajar Islam hingga ruang digital pesantren masa kini.">
    <meta property="og:url" content="{{ route('home') }}">
    <meta property="og:image" content="{{ asset('assets/chronicle/asset-00.webp') }}">
    <meta property="og:image:alt" content="Ilustrasi generatif yang merangkai pesantren, manuskrip, dan ruang digital">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Jejak ilmu, pesantren melangkah | Pesantren.online">
    <meta name="twitter:description" content="Sebuah perjalanan visual dari tradisi belajar Islam hingga ruang digital pesantren masa kini.">
    <meta name="twitter:image" content="{{ asset('assets/chronicle/asset-00.webp') }}">
    <title>Jejak ilmu, pesantren melangkah | Pesantren.online</title>
    <link rel="preload" as="image" href="{{ asset('assets/chronicle/asset-00.webp') }}" fetchpriority="high">

    <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@graph": [
                {
                    "@@type": "Organization",
                    "@@id": "{{ route('home') }}#organization",
                    "name": "Pesantren.online",
                    "url": "{{ route('home') }}",
                    "description": "Ruang digital untuk membantu pesantren menata website, domain, pekerjaan tim, dan dukungan lembaga.",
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
                        { "@@type": "Question", "name": "Apa itu Pesantren.online?", "acceptedAnswer": { "@@type": "Answer", "text": "Pesantren.online menyiapkan ruang digital untuk membantu lembaga mengelola website dan domain, menata pekerjaan tim, serta berkoordinasi dengan dukungan platform." } },
                        { "@@type": "Question", "name": "Apakah sejarah penyebaran Islam di Nusantara memiliki satu jalur saja?", "acceptedAnswer": { "@@type": "Answer", "text": "Tidak. Sejarahnya berlangsung bertahap dan beragam, melibatkan jaringan maritim, ulama, masyarakat, kerajaan, serta interaksi budaya yang berbeda di setiap wilayah." } },
                        { "@@type": "Question", "name": "Apakah cerita pengelola pesantren akan diterbitkan otomatis?", "acceptedAnswer": { "@@type": "Answer", "text": "Tidak. Setiap kiriman ditinjau dan izin terpisah diminta sebelum nama, kutipan, atau gambar diterbitkan." } },
                        { "@@type": "Question", "name": "Bagaimana cara masuk ke ruang pesantren?", "acceptedAnswer": { "@@type": "Answer", "text": "Pilih Masuk pesantren dan gunakan domain serta akun resmi yang diberikan administrator lembaga." } }
                    ]
                }
            ]
        }
    </script>
    @vite(['resources/css/app.css', 'resources/css/public-home.css', 'resources/js/app.js', 'resources/js/public-home.js'])
</head>
<body class="po-landing">
    <a class="po-skip-link" href="#konten">Lewati ke cerita utama</a>

    <header class="po-nav" data-site-nav>
        <a class="po-brand" href="{{ route('home') }}" aria-label="Pesantren.online, beranda">
            <span class="po-brand__mark" aria-hidden="true"><i data-lucide="book-open"></i></span>
            <span>pesantren<span>.online</span></span>
        </a>
        <nav class="po-nav__links" aria-label="Jelajahi halaman">
            <a href="#kronik">Kronik</a><a href="#ruang-digital">Ruang digital</a><a href="#suara-pesantren">Suara pesantren</a>
        </nav>
        <div class="po-nav__actions">

            <a class="po-nav__team" href="{{ route('platform.login') }}">Masuk tim</a>
            <a class="po-nav__login" href="{{ route('tenant-access.create') }}">Masuk pesantren <span aria-hidden="true">↗</span></a>
        </div>
        <details class="po-mobile-nav"><summary aria-label="Buka navigasi"><span></span><span></span></summary><nav aria-label="Navigasi halaman"><a href="#kronik">Kronik</a><a href="#ruang-digital">Ruang digital</a><a href="#suara-pesantren">Suara pesantren</a><a href="{{ route('platform.login') }}">Masuk tim</a></nav></details>
    </header>

    <nav class="sanad-rail" aria-label="Progres kronik"><a href="#bab-ilmu" aria-label="Bab 1: Amanah"><span>01</span></a><a href="#bab-sahabat" aria-label="Bab 2: Jejaring"><span>02</span></a><a href="#bab-khilafah" aria-label="Bab 3: Cakrawala"><span>03</span></a><a href="#bab-nusantara" aria-label="Bab 4: Nusantara"><span>04</span></a><a href="#bab-kerajaan" aria-label="Bab 5: Pesisir"><span>05</span></a><a href="#bab-priangan" aria-label="Bab 6: Priangan"><span>06</span></a><a href="#bab-kini" aria-label="Bab 7: Masa kini"><span>07</span></a><a href="#ruang-digital" aria-label="Ruang digital"><i data-lucide="layout-dashboard"></i></a></nav><main id="konten">
        <section class="po-hero" id="top" aria-labelledby="hero-title">
            <picture><source srcset="{{ asset('assets/chronicle/asset-00.avif') }}" type="image/avif"><img class="po-hero__art" src="{{ asset('assets/chronicle/asset-00.webp') }}" alt="Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu." width="1672" height="941" fetchpriority="high" decoding="async"></picture><details class="ai-disclosure"><summary>Ilustrasi AI</summary><p>Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu.</p></details>
            <div class="po-hero__shade" aria-hidden="true"></div>
            <div class="po-hero__copy">
                <p class="po-kicker"><span></span> SEBUAH KRONIK · ILMU YANG TERUS BERJALAN</p>
                <h1 id="hero-title">Dari majelis ilmu, menuju <em>masa depan pesantren.</em></h1>
                <p class="po-hero__lead">Zaman berubah. Ikhtiar menjaga ilmu, adab, dan kehidupan pesantren terus menemukan jalannya.</p>
                <div class="po-hero__actions"><a class="po-button" href="#kronik">Mulai perjalanan <span aria-hidden="true">↓</span></a><a class="po-text-link" href="{{ route('tenant-access.create') }}">Masuk pesantren <span aria-hidden="true">↗</span></a></div>
                <p class="po-hero__annotation">Dari masa Rasulullah ﷺ · melintasi Nusantara · menuju pesantren masa kini</p>
            </div>
            <div class="po-hero__deck" aria-label="Kartu pembuka kronik"><a class="po-card po-card--one po-tilt" href="#bab-ilmu" data-tilt><picture><source srcset="{{ asset('assets/chronicle/asset-01.avif') }}" type="image/avif"><img class="" src="{{ asset('assets/chronicle/asset-01.webp') }}" alt="Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu." width="768" height="1024" loading="lazy" decoding="async"></picture><span class="fan-ai">Ilustrasi AI</span><span class="po-card__edition">KRONIK · 01</span><span class="po-card__title">Amanah</span><span class="po-card__foot">BUKA BAB INI ↗</span></a><a class="po-card po-card--two po-tilt" href="#bab-nusantara" data-tilt><picture><source srcset="{{ asset('assets/chronicle/asset-04.avif') }}" type="image/avif"><img class="" src="{{ asset('assets/chronicle/asset-04.webp') }}" alt="Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu." width="768" height="1024" loading="lazy" decoding="async"></picture><span class="fan-ai">Ilustrasi AI</span><span class="po-card__edition">KRONIK · 04</span><span class="po-card__title">Nusantara</span><span class="po-card__foot">BUKA BAB INI ↗</span></a><a class="po-card po-card--three po-tilt" href="#bab-priangan" data-tilt><picture><source srcset="{{ asset('assets/chronicle/asset-06.avif') }}" type="image/avif"><img class="" src="{{ asset('assets/chronicle/asset-06.webp') }}" alt="Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu." width="768" height="1024" loading="lazy" decoding="async"></picture><span class="fan-ai">Ilustrasi AI</span><span class="po-card__edition">KRONIK · 06</span><span class="po-card__title">Priangan</span><span class="po-card__foot">BUKA BAB INI ↗</span></a></div><p class="po-hero__art-note">Karya ilustrasi generatif · bukan foto dokumentasi sejarah atau lembaga tertentu</p>
            <a class="po-scroll-cue" href="#prolog" aria-label="Gulir untuk membaca kronik"><span></span> GULIR UNTUK MENYUSURI</a>
        </section>

        <section class="po-prologue" id="prolog" aria-labelledby="prologue-title">
            <p class="po-kicker po-kicker--gold">SEBUAH PERJALANAN PANJANG</p>
            <h2 id="prologue-title" class="po-reveal">Ilmu tidak berhenti pada satu masa.<br><em>Ia hidup dalam orang-orang yang menjaganya.</em></h2>
            <p class="po-prologue__body po-reveal">Dari pengajaran Nabi ﷺ dan para sahabat, pusat-pusat belajar di berbagai peradaban, jalur perjumpaan Nusantara, hingga ruang pendidikan pesantren hari ini. Setiap zaman memberi bentuk baru pada ikhtiar belajar.</p>
            <div class="po-era-line" aria-label="Garis waktu ringkas perjalanan pendidikan Islam">
                <a href="#bab-ilmu"><span>01</span><b>Rasulullah ﷺ</b><small>amanah ilmu</small></a>
                <a href="#bab-sahabat"><span>02</span><b>Para sahabat</b><small>transmisi & teladan</small></a>
                <a href="#bab-khilafah"><span>03</span><b>Pusat keilmuan</b><small>ragam institusi</small></a>
                <a href="#bab-nusantara"><span>04</span><b>Nusantara</b><small>jalur perjumpaan</small></a>
                <a href="#bab-kerajaan"><span>05</span><b>Jawa pesisir</b><small>Cirebon & Banten</small></a>
                <a href="#bab-priangan"><span>06</span><b>Priangan</b><small>jejaring pesantren</small></a>
                <a href="#bab-kini"><span>07</span><b>Masa kini</b><small>tradisi melangkah</small></a>
            </div>
        </section>

        <section class="po-chronicle" id="kronik" aria-label="Bab-bab kronik perjalanan ilmu">
            <article class="po-chapter" id="bab-ilmu" aria-labelledby="bab-ilmu-title">
                <div class="po-chapter__copy po-reveal">
                    <p class="po-chapter__index"><span>01</span> · AWAL AMANAH</p>
                    <h2 id="bab-ilmu-title">Ilmu hidup melalui <em>teladan.</em></h2>
                    <p>Nabi Muhammad ﷺ membimbing umat lewat wahyu, pengajaran, dan contoh kehidupan. Setelah beliau, para sahabat menjaga dan meneruskan ajaran itu kepada generasi berikutnya.</p>
                    <p class="po-chapter__aside">Kronik ini menghormati tradisi Islam: tidak menampilkan sosok Nabi atau sahabat sebagai ilustrasi.</p>
                    <a class="po-chapter__source" href="https://knowledge.uchicago.edu/record/5472" target="_blank" rel="noopener">Jejak sumber tentang transmisi lisan dan tulisan <span aria-hidden="true">↗</span></a>
                <div class="term-explorer" aria-label="Jelajahi konteks"><details><summary>Halaqah</summary><p>Lingkaran belajar yang mempertemukan guru dan murid.</p></details><details><summary>Sanad</summary><p>Rangkaian transmisi ilmu yang menghubungkan penerima dengan para pengajarnya.</p></details></div></div>
                <figure class="chronicle-card" data-card><div class="chronicle-card__inner"><div class="chronicle-card__front"><picture><source srcset="{{ asset('assets/chronicle/asset-01.avif') }}" type="image/avif"><img class="" src="{{ asset('assets/chronicle/asset-01.webp') }}" alt="Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu." width="768" height="1024" loading="lazy" decoding="async"></picture><details class="ai-disclosure"><summary>Ilustrasi AI</summary><p>Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu.</p></details><span class="chronicle-card__number">١</span><figcaption><small>Awal pengajaran Islam</small><strong>Amanah</strong></figcaption><button type="button" class="card-flip" aria-expanded="false">Lihat sumber &amp; catatan <i data-lucide="rotate-ccw"></i></button></div><div class="chronicle-card__back" inert><p class="po-kicker">CATATAN KRONIK · 01</p><h3>Amanah</h3><p>Kronik ini menghormati tradisi Islam: tidak menampilkan sosok Nabi atau sahabat sebagai ilustrasi.</p><a class="po-chapter__source" href="https://knowledge.uchicago.edu/record/5472" target="_blank" rel="noopener">Jejak sumber tentang transmisi lisan dan tulisan <span aria-hidden="true">↗</span></a><p class="card-disclosure">Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu.</p><button type="button" class="card-return">Kembali ke ilustrasi <i data-lucide="rotate-ccw"></i></button></div></div></figure>
            </article>

            <article class="po-chapter po-chapter--reverse" id="bab-sahabat" aria-labelledby="bab-sahabat-title">
                <div class="po-chapter__copy po-reveal">
                    <p class="po-chapter__index"><span>02</span> · GENERASI PENERUS</p>
                    <h2 id="bab-sahabat-title">Dari majelis, tumbuh <em>jaringan belajar.</em></h2>
                    <p>Para sahabat mengajarkan bacaan dan pengetahuan yang mereka terima. Dalam rentang sejarah sesudahnya, majelis, halaqah, maktab, dan madrasah berkembang dengan bentuk yang berbeda-beda menurut tempat dan zamannya.</p>
                    <p class="po-chapter__aside">Peradaban Islam tidak memiliki satu model pendidikan yang seragam; tradisi belajar berubah dan bertemu dengan lingkungan di setiap wilayah.</p>
                    <a class="po-chapter__source" href="https://unesdoc.unesco.org/ark:/48223/pf0000120455" target="_blank" rel="noopener">Baca kajian UNESCO tentang pendidikan dan ilmu <span aria-hidden="true">↗</span></a>
                <div class="term-explorer" aria-label="Jelajahi konteks"><details><summary>Maktab</summary><p>Tempat pengajaran dasar; bentuk dan perannya berbeda menurut zaman dan wilayah.</p></details></div></div>
                <figure class="chronicle-card" data-card><div class="chronicle-card__inner"><div class="chronicle-card__front"><picture><source srcset="{{ asset('assets/chronicle/asset-02.avif') }}" type="image/avif"><img class="" src="{{ asset('assets/chronicle/asset-02.webp') }}" alt="Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu." width="768" height="1024" loading="lazy" decoding="async"></picture><details class="ai-disclosure"><summary>Ilustrasi AI</summary><p>Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu.</p></details><span class="chronicle-card__number">٢</span><figcaption><small>Transmisi antargenerasi</small><strong>Jejaring</strong></figcaption><button type="button" class="card-flip" aria-expanded="false">Lihat sumber &amp; catatan <i data-lucide="rotate-ccw"></i></button></div><div class="chronicle-card__back" inert><p class="po-kicker">CATATAN KRONIK · 02</p><h3>Jejaring</h3><p>Peradaban Islam tidak memiliki satu model pendidikan yang seragam; tradisi belajar berubah dan bertemu dengan lingkungan di setiap wilayah.</p><a class="po-chapter__source" href="https://unesdoc.unesco.org/ark:/48223/pf0000120455" target="_blank" rel="noopener">Baca kajian UNESCO tentang pendidikan dan ilmu <span aria-hidden="true">↗</span></a><p class="card-disclosure">Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu.</p><button type="button" class="card-return">Kembali ke ilustrasi <i data-lucide="rotate-ccw"></i></button></div></div></figure>
            </article>

            <article class="po-chapter" id="bab-khilafah" aria-labelledby="bab-khilafah-title">
                <div class="po-chapter__copy po-reveal">
                    <p class="po-chapter__index"><span>03</span> · PERADABAN & PUSAT ILMU</p>
                    <h2 id="bab-khilafah-title">Banyak pusat. Banyak <em>jalur pengetahuan.</em></h2>
                    <p>Pada masa kekhalifahan yang silih berganti, pusat-pusat ilmu tumbuh di berbagai kota. Pengajaran agama, bahasa, filsafat, kedokteran, matematika, dan ilmu alam berjumpa dengan tradisi intelektual lintas bahasa dan kawasan.</p>
                    <p class="po-chapter__aside">Kisah peradaban ini lebih luas daripada satu dinasti atau satu masa yang kerap disebut “zaman keemasan”.</p>
                    <a class="po-chapter__source" href="https://en.unesco.org/silkroad/sites/default/files/knowledge-bank-article/vol_IVb%20silk%20road_the%20development%20of%20education%2C%20maktab%2C%20madrasa%2C%20science%20and%20pedagogy.pdf" target="_blank" rel="noopener">Baca tentang maktab, madrasah, sains, dan pedagogi <span aria-hidden="true">↗</span></a>
                <div class="term-explorer" aria-label="Jelajahi konteks"><details><summary>Madrasah</summary><p>Lembaga pendidikan yang berkembang dengan beragam kurikulum dan tradisi lokal.</p></details></div></div>
                <figure class="chronicle-card" data-card><div class="chronicle-card__inner"><div class="chronicle-card__front"><picture><source srcset="{{ asset('assets/chronicle/asset-03.avif') }}" type="image/avif"><img class="" src="{{ asset('assets/chronicle/asset-03.webp') }}" alt="Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu." width="768" height="1024" loading="lazy" decoding="async"></picture><details class="ai-disclosure"><summary>Ilustrasi AI</summary><p>Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu.</p></details><span class="chronicle-card__number">٣</span><figcaption><small>Pusat ilmu lintas kawasan</small><strong>Cakrawala</strong></figcaption><button type="button" class="card-flip" aria-expanded="false">Lihat sumber &amp; catatan <i data-lucide="rotate-ccw"></i></button></div><div class="chronicle-card__back" inert><p class="po-kicker">CATATAN KRONIK · 03</p><h3>Cakrawala</h3><p>Kisah peradaban ini lebih luas daripada satu dinasti atau satu masa yang kerap disebut “zaman keemasan”.</p><a class="po-chapter__source" href="https://en.unesco.org/silkroad/sites/default/files/knowledge-bank-article/vol_IVb%20silk%20road_the%20development%20of%20education%2C%20maktab%2C%20madrasa%2C%20science%20and%20pedagogy.pdf" target="_blank" rel="noopener">Baca tentang maktab, madrasah, sains, dan pedagogi <span aria-hidden="true">↗</span></a><p class="card-disclosure">Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu.</p><button type="button" class="card-return">Kembali ke ilustrasi <i data-lucide="rotate-ccw"></i></button></div></div></figure>
            </article>

            <article class="po-chapter po-chapter--reverse" id="bab-nusantara" aria-labelledby="bab-nusantara-title">
                <div class="po-chapter__copy po-reveal">
                    <p class="po-chapter__index"><span>04</span> · NUSANTARA BERJUMPA</p>
                    <h2 id="bab-nusantara-title">Islam datang melalui <em>perjalanan manusia.</em></h2>
                    <p>Di Asia Tenggara, jaringan maritim mempertemukan masyarakat pesisir dengan saudagar dan ulama dari berbagai kawasan. Dalam rentang berabad-abad, ajaran Islam berinteraksi dengan bahasa, adat, seni, dan kehidupan politik setempat.</p>
                    <p class="po-chapter__aside">Bukan satu tanggal, satu tokoh, atau satu cara: prosesnya bertahap dan beragam. Budaya lokal tidak otomatis menjadi ajaran agama; keduanya saling berjumpa, ditafsirkan, dan kadang diperdebatkan.</p>
                    <a class="po-chapter__source" href="https://academic.oup.com/edited-volume/61799/chapter-abstract/546324177" target="_blank" rel="noopener">Baca kajian tentang Islam di Asia Tenggara hingga 1800 <span aria-hidden="true">↗</span></a>
                <div class="term-explorer" aria-label="Jelajahi konteks"><details><summary>Jalur Maritim</summary><p>Pelabuhan menjadi tempat perjumpaan saudagar, ulama, bahasa, dan masyarakat pesisir.</p></details></div></div>
                <figure class="chronicle-card" data-card><div class="chronicle-card__inner"><div class="chronicle-card__front"><picture><source srcset="{{ asset('assets/chronicle/asset-04.avif') }}" type="image/avif"><img class="" src="{{ asset('assets/chronicle/asset-04.webp') }}" alt="Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu." width="768" height="1024" loading="lazy" decoding="async"></picture><details class="ai-disclosure"><summary>Ilustrasi AI</summary><p>Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu.</p></details><span class="chronicle-card__number">٤</span><figcaption><small>Jalur maritim Nusantara</small><strong>Nusantara</strong></figcaption><button type="button" class="card-flip" aria-expanded="false">Lihat sumber &amp; catatan <i data-lucide="rotate-ccw"></i></button></div><div class="chronicle-card__back" inert><p class="po-kicker">CATATAN KRONIK · 04</p><h3>Nusantara</h3><p>Bukan satu tanggal, satu tokoh, atau satu cara: prosesnya bertahap dan beragam. Budaya lokal tidak otomatis menjadi ajaran agama; keduanya saling berjumpa, ditafsirkan, dan kadang diperdebatkan.</p><a class="po-chapter__source" href="https://academic.oup.com/edited-volume/61799/chapter-abstract/546324177" target="_blank" rel="noopener">Baca kajian tentang Islam di Asia Tenggara hingga 1800 <span aria-hidden="true">↗</span></a><p class="card-disclosure">Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu.</p><button type="button" class="card-return">Kembali ke ilustrasi <i data-lucide="rotate-ccw"></i></button></div></div></figure>
            </article>

            <article class="po-chapter" id="bab-kerajaan" aria-labelledby="bab-kerajaan-title">
                <div class="po-chapter__copy po-reveal">
                    <p class="po-chapter__index"><span>05</span> · KERAJAAN PESISIR JAWA</p>
                    <h2 id="bab-kerajaan-title">Cirebon dan Banten, <em>bab yang tumbuh di pesisir.</em></h2>
                    <p>Di pantai utara Jawa Barat, Cirebon dan Banten berkembang sebagai pusat perdagangan dan kekuasaan Islam. Kajian sejarah Cirebon abad ke-16 membahas hubungan kepemimpinan, dakwah, perdagangan, dan kebudayaan dalam pembentukan kehidupan masyarakat setempat.</p>
                    <p class="po-chapter__aside">Setiap wilayah punya perjalanan sendiri. Adat setempat tidak otomatis menjadi ajaran agama; masyarakat menafsirkan, merawat, dan kadang memperdebatkan praktik dari generasi ke generasi.</p>
                    <a class="po-chapter__source" href="https://ejournal.upi.edu/index.php/historia/article/view/90876" target="_blank" rel="noopener">Baca kajian sejarah Cirebon abad ke-16 <span aria-hidden="true">↗</span></a>
                    <a class="po-chapter__source" href="https://www.jstage.jst.go.jp/article/jaabe/2/1/2_1_183/_article/-char/ja" target="_blank" rel="noopener">Baca kajian kota pesisir Banten dan Cirebon <span aria-hidden="true">↗</span></a>
                <div class="term-explorer" aria-label="Jelajahi konteks"><details><summary>Cirebon</summary><p>Lingkungan masjid, keraton, dan alun-alun memperlihatkan hubungan ruang keagamaan dan masyarakat.</p></details><details><summary>Banten Lama</summary><p>Atap bertingkat dan menara menjadi bagian khas lanskap arsitektur Banten.</p></details></div></div>
                <figure class="chronicle-card" data-card><div class="chronicle-card__inner"><div class="chronicle-card__front"><picture><source srcset="{{ asset('assets/chronicle/asset-05.avif') }}" type="image/avif"><img class="" src="{{ asset('assets/chronicle/asset-05.webp') }}" alt="Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu." width="768" height="1024" loading="lazy" decoding="async"></picture><details class="ai-disclosure"><summary>Ilustrasi AI</summary><p>Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu.</p></details><span class="chronicle-card__number">٥</span><figcaption><small>Cirebon · Banten</small><strong>Pesisir</strong></figcaption><button type="button" class="card-flip" aria-expanded="false">Lihat sumber &amp; catatan <i data-lucide="rotate-ccw"></i></button></div><div class="chronicle-card__back" inert><p class="po-kicker">CATATAN KRONIK · 05</p><h3>Pesisir</h3><p>Setiap wilayah punya perjalanan sendiri. Adat setempat tidak otomatis menjadi ajaran agama; masyarakat menafsirkan, merawat, dan kadang memperdebatkan praktik dari generasi ke generasi.</p><a class="po-chapter__source" href="https://ejournal.upi.edu/index.php/historia/article/view/90876" target="_blank" rel="noopener">Baca kajian sejarah Cirebon abad ke-16 <span aria-hidden="true">↗</span></a><p class="card-disclosure">Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu.</p><button type="button" class="card-return">Kembali ke ilustrasi <i data-lucide="rotate-ccw"></i></button></div></div></figure>
            </article>

            <article class="po-chapter po-chapter--reverse" id="bab-priangan" aria-labelledby="bab-priangan-title">
                <div class="po-chapter__copy po-reveal">
                    <p class="po-chapter__index"><span>06</span> · JAWA BARAT & PRIANGAN</p>
                    <h2 id="bab-priangan-title">Dari guru ke murid, <em>ilmu berakar.</em></h2>
                    <p>Di Priangan, perjalanan pendidikan pesantren dibentuk oleh hubungan keilmuan dan sosial yang saling terhubung. Kajian sejarah Jawa Barat periode 1800–1945 mencatat jaringan guru-murid, kekerabatan, afiliasi keagamaan, dan cita-cita bersama antarpesantren.</p>
                    <p class="po-chapter__aside">Warisan ini tidak berhenti sebagai nostalgia. Ia terus dirawat oleh pesantren yang mengajar, berdakwah, dan hadir di tengah masyarakat.</p>
                    <a class="po-chapter__source" href="https://journal.uinsgd.ac.id/index.php/ijni/article/view/30" target="_blank" rel="noopener">Baca penelitian jaringan pesantren Priangan 1800–1945 <span aria-hidden="true">↗</span></a>
                <div class="term-explorer" aria-label="Jelajahi konteks"><details><summary>Saung Kobong & Tajug</summary><p>Ruang tinggal dan ruang ibadah menjadi bagian kehidupan belajar bersama.</p></details><details><summary>Ngalogat & Aksara Pegon</summary><p>Pemaknaan kitab dalam bahasa setempat membantu pembacaan dan pengajaran.</p></details><details><summary>Jejaring Guru–Murid</summary><p>Kajian Priangan 1800–1945 mencatat hubungan ilmu, kekerabatan, dan masyarakat.</p></details></div></div>
                <figure class="chronicle-card" data-card><div class="chronicle-card__inner"><div class="chronicle-card__front"><picture><source srcset="{{ asset('assets/chronicle/asset-06.avif') }}" type="image/avif"><img class="" src="{{ asset('assets/chronicle/asset-06.webp') }}" alt="Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu." width="768" height="1024" loading="lazy" decoding="async"></picture><details class="ai-disclosure"><summary>Ilustrasi AI</summary><p>Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu.</p></details><span class="chronicle-card__number">٦</span><figcaption><small>Priangan · 1800–1945</small><strong>Priangan</strong></figcaption><button type="button" class="card-flip" aria-expanded="false">Lihat sumber &amp; catatan <i data-lucide="rotate-ccw"></i></button></div><div class="chronicle-card__back" inert><p class="po-kicker">CATATAN KRONIK · 06</p><h3>Priangan</h3><p>Warisan ini tidak berhenti sebagai nostalgia. Ia terus dirawat oleh pesantren yang mengajar, berdakwah, dan hadir di tengah masyarakat.</p><a class="po-chapter__source" href="https://journal.uinsgd.ac.id/index.php/ijni/article/view/30" target="_blank" rel="noopener">Baca penelitian jaringan pesantren Priangan 1800–1945 <span aria-hidden="true">↗</span></a><p class="card-disclosure">Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu.</p><button type="button" class="card-return">Kembali ke ilustrasi <i data-lucide="rotate-ccw"></i></button></div></div></figure>
            </article>
        </section>

        <section class="po-transition po-chapter" id="bab-kini" aria-labelledby="transition-title"><div class="po-chapter__copy">
            <p class="po-kicker po-kicker--gold">BAB BERIKUTNYA · HARI INI</p>
            <h2 class="po-reveal" id="transition-title">Menjaga tradisi.<br><em>Menata ikhtiar baru.</em></h2>
            <p class="po-transition__copy po-reveal">Pendidikan pesantren diakui sebagai bagian dari sistem pendidikan nasional dengan kekhasan yang perlu dijaga. Banyak pesantren merawat kekhasan pendidikan sambil merespons kebutuhan zaman. Pemerintah juga mendorong ruang belajar sains dan teknologi bagi santri, dengan pendekatan yang tetap berakar pada nilai pesantren. Pesantren.online menyiapkan ruang digital untuk website, domain, pekerjaan tim, dan koordinasi dukungan.</p>
            <a class="po-chapter__source" href="https://peraturan.bpk.go.id/Details/122743/uu-no-18-tahun-2019" target="_blank" rel="noopener">Baca UU Nomor 18 Tahun 2019 tentang Pesantren <span aria-hidden="true">↗</span></a>
            <a class="po-chapter__source" href="https://kemenag.go.id/nasional/wamenag-sebut-stem-bagian-palajaran-agama-harus-dipelajari-santri-4YqKC" target="_blank" rel="noopener">Baca pandangan Kementerian Agama tentang STEM di pesantren <span aria-hidden="true">↗</span></a>
        </div><figure class="chronicle-card" data-card><div class="chronicle-card__inner"><div class="chronicle-card__front"><picture><source srcset="{{ asset('assets/chronicle/asset-07.avif') }}" type="image/avif"><img class="" src="{{ asset('assets/chronicle/asset-07.webp') }}" alt="Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu." width="768" height="1024" loading="lazy" decoding="async"></picture><details class="ai-disclosure"><summary>Ilustrasi AI</summary><p>Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu.</p></details><span class="chronicle-card__number">٧</span><figcaption><small>HARI INI · MASA DEPAN</small><strong>Ikhtiar baru</strong></figcaption><button type="button" class="card-flip" aria-expanded="false">Lihat sumber &amp; catatan</button></div><div class="chronicle-card__back" inert><h3>Tradisi yang terus hidup</h3><p>Pendidikan pesantren memiliki kekhasan yang diakui dalam UU Nomor 18 Tahun 2019. Teknologi hadir untuk mendukung pekerjaan lembaga.</p><a href="https://peraturan.bpk.go.id/Details/122743/uu-no-18-tahun-2019">UU tentang Pesantren ↗</a><p>Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu.</p><button type="button" class="card-return">Kembali ke ilustrasi</button></div></div></figure></section>

        <section class="po-services" id="ruang-digital" aria-labelledby="services-title">
            <div class="po-section-head po-reveal">
                <p class="po-kicker">PESANTREN.ONLINE · RUANG DIGITAL</p>
                <h2 id="services-title">Dari kisah panjang itu, lahir <em>ikhtiar masa kini.</em></h2>
                <p>Ruang digital yang disusun untuk kebutuhan lembaga, staf, dan tim pendamping, bertahap sesuai kesiapan setiap pesantren.</p>
            </div>
<div class="feature-walk"><div class="feature-steps" role="tablist" aria-label="Pratinjau layanan">
<button role="tab" id="feature-tab-0" aria-controls="feature-0" aria-selected="true" data-feature="0"><small>01 / WEBSITE &amp; DOMAIN</small><strong>Wajah lembaga, milik Anda.</strong><span>Profil, kabar, dan kegiatan dalam satu alamat resmi.</span></button>
<button role="tab" id="feature-tab-1" aria-controls="feature-1" aria-selected="false" data-feature="1" tabindex="-1"><small>02 / RUANG KERJA LEMBAGA</small><strong>Ikhtiar tim lebih tertata.</strong><span>Akses dan pekerjaan digital dalam ruang lembaga sendiri.</span></button>
<button role="tab" id="feature-tab-2" aria-controls="feature-2" aria-selected="false" data-feature="2" tabindex="-1"><small>03 / DUKUNGAN &amp; PENDAMPINGAN</small><strong>Ada teman untuk melangkah.</strong><span>Mulai percakapan tentang kebutuhan dan kendala tim.</span></button></div>
<div class="feature-preview"><p class="preview-label">MELIHAT KE DALAM · SIMULASI ANTARMUKA</p>
<section id="feature-0" role="tabpanel" aria-labelledby="feature-tab-0"><div class="preview-browser"><i data-lucide="lock-keyhole"></i> domain resmi lembaga</div><div class="preview-site"><small>PROFIL PESANTREN · CONTOH</small><h3>Tempat ilmu tumbuh.<br>Tempat adab dirawat.</h3><p>Kenali pendidikan, kehidupan pondok, dan kabar terbaru dari lembaga.</p><details><summary>Lihat contoh kabar</summary><p>Catatan kegiatan belajar dan pengabdian masyarakat, ditulis oleh tim lembaga.</p></details></div><a class="po-button" href="{{ route('tenant-access.create') }}">Masuk pesantren ↗</a></section>
<section id="feature-1" role="tabpanel" aria-labelledby="feature-tab-1" hidden><div class="preview-browser"><i data-lucide="layout-dashboard"></i> Ruang kerja · Contoh tampilan</div><h3>Selamat datang, tim pengelola.</h3><div class="preview-task"><i data-lucide="globe"></i><span>Website lembaga<small>Tinjau profil dan kabar</small></span></div><div class="preview-task"><i data-lucide="users"></i><span>Akses tim<small>Atur peran pengelola</small></span></div><div class="preview-task"><i data-lucide="shield-check"></i><span>Ruang lembaga<small>Data dikelola dalam konteks lembaga</small></span></div><a class="po-button" href="{{ route('tenant-access.create') }}">Buka ruang lembaga ↗</a></section>
<section id="feature-2" role="tabpanel" aria-labelledby="feature-tab-2" hidden><div class="preview-browser"><i data-lucide="messages-square"></i> Pendampingan · Simulasi percakapan</div><p class="preview-message">Kami ingin menata website dan akses tim. Dari mana sebaiknya mulai?</p><p class="preview-message reply">Mari petakan kebutuhan lembaga terlebih dahulu, kemudian sepakati langkah dan jadwal pendampingan.</p><a class="po-button" href="#suara-pesantren">Ceritakan kebutuhan Anda ↗</a></section></div></div>
        </section>

        <section class="po-community" id="suara-pesantren" aria-labelledby="community-title">
            <div class="po-community__copy po-reveal">
                <p class="po-kicker po-kicker--gold">KARTU BERIKUTNYA · SUARA PESANTREN</p>
                <h2 id="community-title">Cerita berikutnya<br><em>milik Anda.</em></h2>
                <p>Bagikan pengalaman pengelola: apa yang sedang ditata, cara tim bekerja, atau dukungan apa yang paling dibutuhkan. Suara nyata membantu kami memahami kebutuhan lembaga dengan lebih baik.</p>
                <button class="po-button" type="button" data-story-open>Bagikan kisah pengelola <i data-lucide="pen-line"></i></button><noscript><a href="mailto:admin@pesantren.online">Kirim cerita melalui email</a></noscript>
                <p class="po-community__privacy">Jangan kirim data pribadi santri. Nama, kutipan, atau foto hanya diterbitkan setelah izin terpisah disetujui.</p>
            </div>
            <aside class="po-ugc-card po-tilt po-reveal" data-tilt aria-label="Ruang untuk cerita pesantren">
                <div class="po-ugc-card__top"><span>ARSIP CERITA PESANTREN</span><span>EDISI PERTAMA</span></div>
                <div class="po-ugc-card__empty"><picture><source srcset="{{ asset('assets/chronicle/asset-08.avif') }}" type="image/avif"><img class="" src="{{ asset('assets/chronicle/asset-08.webp') }}" alt="Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu." width="768" height="1024" loading="lazy" decoding="async"></picture><details class="ai-disclosure"><summary>Ilustrasi AI</summary><p>Ilustrasi artistik generatif — bukan foto dokumentasi sejarah atau kesaksian lembaga pesantren tertentu.</p></details><span class="po-ugc-card__seal" aria-hidden="true">۞</span><p>LEMBAR PERTAMA MENANTI SUARA PESANTREN ANDA</p><h3>Arsip ikhtiar ini<br>dimulai bersama.</h3><span>KISAH NYATA · IZIN TERLEBIH DAHULU</span></div>
                <p class="po-ugc-card__note">Ilustrasi di halaman ini dibuat dengan AI. Bukan kiriman pengguna, foto santri, atau kesaksian lembaga.</p>
            </aside>
        </section>

        <section class="po-giving" id="ikhtiar-bersama" aria-labelledby="giving-title">
            <span class="po-giving__ornament" aria-hidden="true">۞</span>
            <div><p class="po-kicker">IKHTIAR BERSAMA</p><h2 id="giving-title">Dukungan sukarela menjaga ruang ini bertumbuh.</h2><p>Kontribusi produktif dapat membantu kebutuhan infrastruktur, sumber daya manusia, dan pengembangan platform. Kontribusi tidak wajib dan tidak menentukan akses layanan.</p></div>
            <span class="po-giving__label">SUKARELA<br><b>TANPA SYARAT AKSES</b></span>
        </section>

        <section class="po-sources" aria-labelledby="sources-title">
            <details>
                <summary id="sources-title">Catatan sejarah dan bacaan lanjutan <span aria-hidden="true">+</span></summary>
                <p>Narasi ini adalah ringkasan pengantar, bukan satu-satunya tafsir sejarah. Proses islamisasi dan perkembangan pendidikan berbeda menurut tempat, sumber, dan periode. Ilustrasi visual bersifat imajinatif, bukan rekonstruksi peristiwa.</p>
                <div class="reference-filters" aria-label="Filter referensi"><button type="button" data-reference="all" aria-pressed="true">Semua</button><button type="button" data-reference="awal" aria-pressed="false">Pusat ilmu</button><button type="button" data-reference="nusantara" aria-pressed="false">Nusantara</button><button type="button" data-reference="kini" aria-pressed="false">Masa kini</button></div><ul>
                    <li><a href="https://knowledge.uchicago.edu/record/5472" target="_blank" rel="noopener">University of Chicago, transmisi Al-Qur’an pada masa Nabi</a></li>
                    <li><a href="https://unesdoc.unesco.org/ark:/48223/pf0000120455" target="_blank" rel="noopener">UNESCO, sejarah pendidikan, maktab, madrasah, sains, dan pedagogi</a></li>
                    <li><a href="https://academic.oup.com/edited-volume/61799/chapter-abstract/546324177" target="_blank" rel="noopener">Oxford Academic, Islam di Asia Tenggara hingga sekitar 1800</a></li>
                    <li><a href="https://mei.nus.edu.sg/publication/insight-55-the-spread-of-islam-in-southeast-asia-c-1275-c-1625/" target="_blank" rel="noopener">NUS Middle East Institute, proses penyebaran Islam di Asia Tenggara</a></li>
                    <li><a href="https://journal.uinsgd.ac.id/index.php/ijni/article/view/30" target="_blank" rel="noopener">UIN Sunan Gunung Djati, jaringan pesantren di Priangan, 1800–1945</a></li>
                    <li><a href="https://jlka.kemenag.go.id/lektur/article/view/602" target="_blank" rel="noopener">Kementerian Agama, tinjauan jaringan pesantren di Jawa Barat</a></li>
                    <li><a href="https://peraturan.bpk.go.id/Details/122743/uu-no-18-tahun-2019" target="_blank" rel="noopener">JDIH BPK, Undang-Undang Nomor 18 Tahun 2019 tentang Pesantren</a></li>
                    <li><a href="https://kemenag.go.id/nasional/wamenag-sebut-stem-bagian-palajaran-agama-harus-dipelajari-santri-4YqKC" target="_blank" rel="noopener">Kementerian Agama, pandangan tentang STEM dan pendidikan santri</a></li>
                </ul>
            </details>
        </section>

        <section class="po-faq" id="pertanyaan" aria-labelledby="faq-title">
            <div class="po-faq__intro"><p class="po-kicker">PERTANYAAN YANG SERING MUNCUL</p><h2 id="faq-title">Sebelum membuka bab berikutnya.</h2></div>
            <div class="po-faq__list">
                <details><summary>Apa itu Pesantren.online?</summary><p>Pesantren.online menyiapkan ruang digital untuk membantu lembaga mengelola website dan domain, menata pekerjaan tim, serta berkoordinasi dengan dukungan platform.</p></details>
                <details><summary>Apakah sejarah masuknya Islam ke Nusantara memiliki satu versi?</summary><p>Tidak. Kajian sejarah membahas proses yang panjang dan beragam. Jaringan maritim, ulama, masyarakat, kerajaan, serta interaksi budaya memiliki peran berbeda di berbagai wilayah.</p></details>
                <details><summary>Apakah cerita pengelola akan langsung ditampilkan di situs?</summary><p>Tidak. Kiriman ditinjau terlebih dahulu. Izin terpisah diminta sebelum nama, kutipan, atau gambar diterbitkan. Hindari mengirim data pribadi santri.</p></details>
                <details><summary>Apakah kontribusi sukarela menjadi syarat layanan?</summary><p>Tidak. Kontribusi sukarela tidak wajib dan tidak menentukan akses pesantren ke layanan platform.</p></details>
                <details><summary>Bagaimana admin pesantren masuk?</summary><p>Pilih “Masuk pesantren”, lalu gunakan domain resmi dan akun yang diberikan administrator lembaga.</p></details>
            </div>
        </section>

        <section class="po-closing" aria-labelledby="closing-title">
            <p class="po-kicker po-kicker--gold">BAB YANG SEDANG DITULIS</p>
            <h2 id="closing-title">Masa depan pesantren<br>ditulis bersama.</h2>
            <p>Kenali ruang lembaga Anda atau lanjutkan percakapan bersama tim Pesantren.online.</p>
            <div><a class="po-button" href="{{ route('tenant-access.create') }}">Masuk pesantren <span aria-hidden="true">↗</span></a><a class="po-text-link" href="{{ route('platform.login') }}">Masuk tim <span aria-hidden="true">↗</span></a></div>
        </section>
    </main>

    <footer class="po-footer">
        <a class="po-brand" href="{{ route('home') }}" aria-label="Pesantren.online, beranda"><span class="po-brand__mark" aria-hidden="true"><i data-lucide="book-open"></i></span><span>pesantren<span>.online</span></span></a>
        <p>Tradisi ilmu, ikhtiar bersama.</p>
        <nav aria-label="Akses"><a href="{{ route('tenant-access.create') }}">Masuk pesantren</a><a href="{{ route('platform.login') }}">Masuk tim</a><a href="#kronik">Kembali ke kronik ↑</a></nav>
        <small>© {{ now()->year }} Pesantren.online</small>
    </footer>
<dialog class="story-dialog" aria-labelledby="story-title"><button type="button" class="story-close" aria-label="Tutup formulir"><i data-lucide="x"></i></button><p class="po-kicker">ARSIP CERITA · EDISI PERDANA</p><h2 id="story-title">Setiap ikhtiar layak dicatat.</h2><div class="story-layout"><form id="story-form"><label>Nama lembaga<input name="institution" required maxlength="120" autocomplete="organization"></label><label>Kabupaten / kota<input name="city" required maxlength="100" autocomplete="address-level2"></label><label>Apa yang sedang ditata?<input name="focus" required maxlength="160"></label><label>Cerita / masukan<textarea name="story" required maxlength="1800" rows="5"></textarea></label><label>Kontak (opsional)<input name="contact" maxlength="120"></label><label class="story-consent"><input name="consent" type="checkbox"> Saya bersedia dihubungi untuk membahas izin publikasi secara terpisah.</label><p class="privacy-notice">Jangan sertakan data pribadi santri.</p><p>Formulir ini menyiapkan draf email. Cerita baru dikirim setelah Anda menekan Kirim di aplikasi email. Tidak disimpan di browser atau server.</p><button type="submit" class="po-button">Siapkan draf email <i data-lucide="arrow-up-right"></i></button><p id="story-status" role="status"></p><a id="story-mail" hidden>Buka aplikasi email untuk mengirim</a></form><aside class="story-preview"><small>PRATINJAU PRIBADI · BELUM DIPUBLIKASIKAN</small><blockquote id="preview-quote">Tuliskan ikhtiar kecil yang sedang tumbuh di lembaga Anda.</blockquote><strong id="preview-institution">Nama lembaga Anda</strong><p id="preview-city">Kabupaten / kota</p><small>Publikasi memerlukan peninjauan dan izin terpisah.</small></aside></div></dialog>
</body>
</html>
