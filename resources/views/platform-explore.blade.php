<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Jelajahi ruang kerja digital pesantren.online untuk membantu lembaga menata pekerjaan dan mengembangkan layanan.">
    <meta name="theme-color" content="#102d26">
    <title>Jelajahi platform · pesantren.online</title>
    @vite(['resources/css/app.css', 'resources/css/public-home.css'])
    <style>
        :root { --explore-ink:#102b3a; --explore-deep:#064c4a; --explore-paper:#fff9ef; --explore-cream:#e8f3ef; --explore-gold:#d9a52e; --explore-green:#087a58; --explore-muted:#48606a; --explore-line:#cfe0da; }
        body.platform-explore { margin:0; background:var(--explore-paper); color:var(--explore-ink); font-family:var(--body); }
        .explore-wrap { width:min(1184px,calc(100% - 56px)); margin:auto; }
        .explore-nav { display:flex; align-items:center; gap:28px; min-height:76px; border-bottom:1px solid var(--explore-line); }
        .explore-brand { margin-right:auto; font:800 18px/1 var(--display); letter-spacing:-.05em; }
        .explore-brand span { color:var(--explore-green); }
        .explore-nav-links { display:flex; gap:24px; color:var(--explore-muted); font-size:12px; }
        .explore-nav-links a:hover { color:var(--explore-green); }
        .explore-nav-cta, .explore-button { display:inline-flex; align-items:center; justify-content:center; gap:10px; background:var(--explore-green); color:#fffdf6; padding:13px 18px; font-size:12px; font-weight:800; }
        .explore-hero { display:grid; grid-template-columns:minmax(0,.8fr) minmax(0,1.2fr); gap:56px; align-items:center; padding:74px 0 88px; }
        .explore-kicker { margin:0 0 18px; color:var(--explore-green); font-size:11px; font-weight:800; letter-spacing:.16em; }
        .explore-hero h1 { max-width:560px; margin:0; font:700 clamp(48px,6.4vw,88px)/.94 var(--display); letter-spacing:-.07em; }
        .explore-hero h1 em, .explore-section h2 em { color:var(--explore-green); font-style:italic; }
        .explore-lead { max-width:470px; margin:26px 0 30px; color:var(--explore-muted); font-size:17px; }
        .explore-hero-note { display:flex; gap:18px; flex-wrap:wrap; margin-top:32px; color:var(--explore-muted); font-size:11px; }
        .explore-hero-note b { color:var(--explore-gold); margin-right:5px; }
        .explore-art { position:relative; margin:0; }
        .explore-art:before { content:""; position:absolute; inset:8% -3% -5% 3%; background:var(--explore-cream); transform:rotate(2deg); z-index:0; }
        .explore-art img { position:relative; z-index:1; display:block; width:100%; height:auto; border:1px solid #12342b; box-shadow:12px 12px 0 var(--explore-gold); }
        .explore-art figcaption { margin-top:18px; color:var(--explore-muted); font-size:11px; }
        .explore-section { padding:100px 0; border-top:1px solid var(--explore-line); }
        .explore-section-heading { display:flex; justify-content:space-between; align-items:end; gap:40px; margin-bottom:44px; }
        .explore-section h2 { max-width:680px; margin:0; font:700 clamp(38px,5vw,68px)/.98 var(--display); letter-spacing:-.065em; }
        .explore-section-heading > p { max-width:330px; margin:0; color:var(--explore-muted); font-size:14px; }
        .explore-module-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; }
        .explore-module-card { min-height:220px; padding:24px; background:#fff9ef; border:1px solid var(--explore-line); transition:transform .2s ease, box-shadow .2s ease, border-color .2s ease; }
        .explore-module-card:hover { transform:translateY(-5px); border-color:var(--explore-green); box-shadow:8px 8px 0 var(--explore-gold); }
        .explore-module-index { color:var(--explore-gold); font:700 12px monospace; }
        .explore-module-card h3 { margin:44px 0 8px; font:700 26px/1 var(--display); letter-spacing:-.05em; }
        .explore-module-card p { max-width:240px; margin:0; color:var(--explore-muted); font-size:13px; }
        .explore-module-card a { display:inline-block; margin-top:22px; color:var(--explore-green); font-size:11px; font-weight:800; }
        .explore-process { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; }
        .explore-step { padding:28px; background:var(--explore-deep); color:var(--explore-paper); }
        .explore-step span { color:var(--explore-gold); font:700 34px var(--display); }
        .explore-step h3 { margin:30px 0 10px; font:700 25px/1 var(--display); }
        .explore-step p { margin:0; color:#f7f1e7bb; font-size:13px; }
        .explore-cta { display:flex; justify-content:space-between; align-items:end; gap:30px; padding:80px 0 110px; }
        .explore-cta h2 { max-width:720px; margin:0; font:700 clamp(42px,5.4vw,76px)/.95 var(--display); letter-spacing:-.065em; }
        .explore-cta p { max-width:330px; color:var(--explore-muted); font-size:14px; }
        .explore-footer { padding:26px 0 34px; border-top:1px solid var(--explore-line); color:var(--explore-muted); font-size:11px; }
        .explore-footer-inner { display:flex; justify-content:space-between; gap:24px; }
        .explore-footer a:hover { color:var(--explore-green); }
        @media (max-width:800px) { .explore-wrap{width:min(100% - 40px,600px)} .explore-nav-links{display:none} .explore-hero{grid-template-columns:1fr; gap:42px; padding:56px 0 72px} .explore-hero h1{font-size:clamp(48px,14vw,76px)} .explore-section{padding:72px 0} .explore-section-heading,.explore-cta{display:block} .explore-section-heading>p,.explore-cta p{margin-top:20px} .explore-module-grid,.explore-process{grid-template-columns:1fr} .explore-module-card{min-height:180px} .explore-module-card h3{margin-top:28px} .explore-footer-inner{display:block}.explore-footer-inner span{display:block;margin-top:10px} }
        @media (prefers-reduced-motion:reduce) { .explore-module-card{transition:none} }
    </style>
</head>
<body class="platform-explore">
<a class="skip-link" href="#main">Lewati ke isi utama</a>
@include('partials.public-header')
<main id="main" tabindex="-1">
    <div class="explore-wrap">
        <section class="explore-hero" aria-labelledby="explore-title">
            <div>
                <p class="explore-kicker">JELAJAHI PLATFORM</p>
                <h1 id="explore-title">Satu ruang untuk <em>gerak lembaga.</em></h1>
                <p class="explore-lead">Pesantren.online membantu pesantren dan lembaga Islam serta sosial memahami pekerjaan, menyiapkan ruang kerja, dan menambahkan kemampuan saat lembaga siap.</p>
                <a class="explore-button" href="#ruang">Lihat ruang kerja <span aria-hidden="true">↓</span></a>
                <div class="explore-hero-note"><span><b>01</b> Terarah</span><span><b>02</b> Bertahap</span><span><b>03</b> Terhubung</span></div>
            </div>
            <figure class="explore-art"><img src="{{ asset('images/landing/jelajahi-platform-interface.png') }}" alt="Ilustrasi ruang kerja digital pesantren.online" width="1672" height="941" fetchpriority="high"><figcaption>Gambaran ruang kerja digital pesantren.online.</figcaption></figure>
        </section>
        <section class="explore-section" id="ruang" aria-labelledby="ruang-title">
            <div class="explore-section-heading"><div><p class="explore-kicker">RUANG YANG BISA TUMBUH</p><h2 id="ruang-title">Mulai dari kebutuhan yang <em>paling nyata.</em></h2></div><p>Setiap lembaga punya ritme yang berbeda. Pilih ruang yang membantu pekerjaan hari ini, lalu kembangkan saat dibutuhkan.</p></div>
            <div class="explore-module-grid">
                @php $exploreModules = [['resepsionis','Resepsionis','Pintu pertama untuk setiap kebutuhan.','door-enter'],['kesantrian','Kesantrian','Data santri yang lebih terarah.','users'],['sdm','SDM','Peran dan perkembangan tim dalam satu ruang.','users-group'],['sarpras','Sarpras','Rawat aset dan fasilitas dengan tenang.','building-warehouse'],['komunikasi','Komunikasi','Jaga pesan tetap sampai pada waktunya.','message-circle'],['administrasi','Administrasi','Kurangi pekerjaan yang berulang.','file-description'],['akademik','Akademik','Ruang belajar yang lebih fokus.','school'],['keuangan','Keuangan','Amanah yang mudah dipahami.','wallet'],['pusat-kendali','Pusat Kendali','Lihat gerak lembaga secara utuh.','dashboard']]; @endphp
                @foreach($exploreModules as $index => [$slug, $label, $description, $icon])
                    <article class="explore-module-card"><span class="explore-module-index">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span><div class="explore-module-icon"><i class="ti ti-{{ $icon }}" aria-hidden="true"></i></div><h3>{{ $label }}</h3><p>{{ $description }}</p><a href="{{ url('/'.$slug) }}">Jelajahi ruang <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a></article>
                @endforeach
            </div>
        </section>
        <section class="explore-section" id="cara-kerja" aria-labelledby="cara-title">
            <div class="explore-section-heading"><div><p class="explore-kicker">CARA MEMULAI</p><h2 id="cara-title">Tidak perlu <em>sekaligus.</em></h2></div><p>Platform mengikuti kesiapan lembaga, bukan sebaliknya.</p></div>
            <div class="explore-process"><article class="explore-step"><span class="explore-process-icon"><i class="ti ti-compass" aria-hidden="true"></i> 01</span><h3>Kenali konteks</h3><p>Ceritakan siapa yang dilayani dan pekerjaan apa yang ingin ditata.</p></article><article class="explore-step"><span class="explore-process-icon"><i class="ti ti-adjustments" aria-hidden="true"></i> 02</span><h3>Pilih prioritas</h3><p>Mulai dari ruang yang paling terasa manfaatnya bagi tim.</p></article><article class="explore-step"><span class="explore-process-icon"><i class="ti ti-route" aria-hidden="true"></i> 03</span><h3>Tumbuh terarah</h3><p>Tambahkan modul ketika kebiasaan kerja dan kebutuhan sudah siap.</p></article></div>
        </section>
        <section class="explore-cta" id="mulai" aria-labelledby="mulai-title"><div><p class="explore-kicker">LANGKAH BERIKUTNYA</p><h2 id="mulai-title">Bangun ruang yang membuat lembaga bekerja lebih <em>tenang.</em></h2></div><div><p>Percakapan awal membantu kami memahami kebutuhan lembaga sebelum menentukan arah.</p><a class="explore-button" href="{{ route('public.register') }}">Mulai percakapan <span aria-hidden="true">↗</span></a></div></section>
    </div>
</main>
@include('partials.public-footer')
</body>
</html>
