<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Jelajahi ruang kerja digital pesantren.online untuk membantu lembaga menata pekerjaan dan mengembangkan layanan.">
    <meta name="theme-color" content="#102d26">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="Jelajahi platform · pesantren.online">
    <meta property="og:description" content="Jelajahi ruang kerja digital pesantren.online untuk membantu lembaga menata pekerjaan dan mengembangkan layanan.">
    <meta property="og:image" content="{{ asset('images/landing/hero-workspace-social.jpg') }}">
    @include('partials.public-structured-data', ['name' => 'Jelajahi platform · pesantren.online', 'description' => 'Jelajahi ruang kerja digital pesantren.online untuk membantu lembaga menata pekerjaan dan mengembangkan layanan.', 'url' => url()->current()])
    @include('partials.favicon')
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
        .explore-art picture { position:relative; z-index:1; display:block; width:100%; }
        .explore-art:before { content:""; position:absolute; inset:8% -3% -5% 3%; background:var(--explore-cream); transform:rotate(2deg); z-index:0; }
        .explore-art img { position:relative; z-index:1; display:block; width:100%; height:auto; border:1px solid #12342b; box-shadow:12px 12px 0 var(--explore-gold); }
        .explore-art figcaption { margin-top:18px; color:var(--explore-muted); font-size:11px; }
        .explore-section { padding:100px 0; border-top:1px solid var(--explore-line); }
        .explore-section-heading { display:flex; justify-content:space-between; align-items:end; gap:40px; margin-bottom:44px; }
        .explore-section h2 { max-width:680px; margin:0; font:700 clamp(38px,5vw,68px)/.98 var(--display); letter-spacing:-.065em; }
        .explore-section-heading > p { max-width:330px; margin:0; color:var(--explore-muted); font-size:14px; }
        .explore-catalog-note { margin:0 0 24px; padding:14px 16px; border-left:3px solid var(--explore-gold); background:#f4f0e7; color:var(--explore-muted); font-size:12px; line-height:1.6; }
        .explore-controls { display:grid; grid-template-columns:minmax(230px,.7fr) 1.3fr; gap:18px 28px; align-items:center; margin-bottom:42px; padding:16px; border:1px solid var(--explore-line); border-radius:18px; background:#f4f0e7; }
        .explore-search { display:flex; align-items:center; gap:10px; min-height:44px; padding:0 14px; border:1px solid var(--explore-line); border-radius:12px; background:#fffdf8; color:var(--explore-green); }
        .explore-search input { width:100%; min-height:24px; box-sizing:border-box; border:0; outline:0; background:transparent; color:var(--explore-ink); font:inherit; font-size:13px; }
        .explore-search:focus-within { border-color:var(--explore-green); box-shadow:0 0 0 3px #087a5820; }
        .explore-filters { display:flex; flex-wrap:wrap; gap:8px; }
        .explore-filters button { border:1px solid var(--explore-line); border-radius:999px; padding:9px 12px; background:#fffdf8; color:var(--explore-muted); cursor:pointer; font:700 11px var(--body); transition:background .2s ease,color .2s ease,transform .2s ease; }
        .explore-filters button:hover { transform:translateY(-2px); color:var(--explore-green); }
        .explore-filters button.is-active { border-color:var(--explore-green); background:var(--explore-green); color:#fffdf6; }
        .explore-result { grid-column:1 / -1; margin:0; color:var(--explore-muted); font-size:11px; }
        .explore-group[hidden], .explore-module-card[hidden] { display:none; }
        .explore-group-title { margin:0 0 16px; padding:0 0 10px; border-bottom:1px solid var(--explore-line); color:var(--explore-deep); font:800 13px/1.2 var(--display); letter-spacing:.06em; text-transform:uppercase; }
        .explore-module-grid { display:grid; grid-template-columns:minmax(0,1fr); gap:32px; }
        .explore-group { min-width:0; }
        .explore-app-grid { display:grid; grid-template-columns:repeat(6,minmax(0,1fr)); gap:18px; }
        .explore-module-card { position:relative; min-height:190px; padding:18px 12px 16px; background:#fffdf8; border:1px solid var(--explore-line); border-radius:20px; text-align:center; transition:transform .2s ease, box-shadow .2s ease, border-color .2s ease; }
        .explore-module-card:hover, .explore-module-card:focus-within { transform:translateY(-5px); border-color:var(--explore-green); box-shadow:8px 8px 0 var(--explore-gold); }
        .explore-module-index { color:var(--explore-gold); font:700 12px var(--body); }
        .explore-module-icon { display:grid; place-items:center; width:112px; height:112px; margin:12px auto 14px; padding:0; border-radius:0; background:transparent; }
        .explore-module-icon picture { display:block; width:100%; height:100%; }
        .explore-module-icon img { display:block; width:100%; height:100%; object-fit:contain; }
        .explore-module-card h3, .explore-module-card h4 { margin:0; font:700 15px/1.15 var(--display); letter-spacing:-.025em; }
        .explore-module-card p { margin:8px 0 0; color:var(--explore-muted); font-size:12px; line-height:1.45; }
        .explore-module-status { display:inline-block; margin-top:10px; padding:3px 8px; border-radius:999px; background:var(--explore-cream); color:var(--explore-deep); font-size:9px; font-weight:800; letter-spacing:.04em; text-transform:uppercase; }
        .explore-module-card a { display:inline-flex; min-height:24px; align-items:center; margin-top:9px; color:var(--explore-green); font-size:10px; font-weight:800; }
        .explore-module-index { display:block; text-align:left; }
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
        @media (max-width:1100px) { .explore-app-grid{grid-template-columns:repeat(4,minmax(0,1fr))} }
        @media (max-width:1000px) { .explore-app-grid{grid-template-columns:repeat(3,minmax(0,1fr))} }
        @media (max-width:800px) { .explore-wrap{width:min(100% - 40px,600px)} .explore-nav-links{display:none} .explore-hero{grid-template-columns:1fr; gap:42px; padding:56px 0 72px} .explore-hero h1{font-size:clamp(48px,14vw,76px)} .explore-section{padding:72px 0} .explore-section-heading,.explore-cta{display:block} .explore-section-heading>p,.explore-cta p{margin-top:20px} .explore-controls{grid-template-columns:1fr; gap:12px; margin-bottom:28px}.explore-result{grid-column:auto}.explore-app-grid,.explore-process{grid-template-columns:repeat(2,minmax(0,1fr))} .explore-module-card{min-height:180px} .explore-footer-inner{display:block}.explore-footer-inner span{display:block;margin-top:10px} }
        @media (max-width:480px) { .explore-app-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.explore-module-card{min-height:170px;padding:14px;border-radius:18px}.explore-module-icon{width:84px;height:84px}.explore-module-card h3,.explore-module-card h4{font-size:14px}.explore-module-card a{font-size:10px} }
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
            <figure class="explore-art"><img src="{{ asset('images/landing/hero-workspace-collaboration.jpg') }}" alt="Ilustrasi pendidik dan pengelola bekerja bersama dalam ruang kerja digital" width="1672" height="941" fetchpriority="high"><figcaption>Ilustrasi ruang kerja digital pesantren.online.</figcaption></figure>
        </section>
        <section class="explore-section" id="ruang" aria-labelledby="ruang-title">
            <div class="explore-section-heading"><div><p class="explore-kicker">RUANG YANG BISA TUMBUH</p><h2 id="ruang-title">Mulai dari kebutuhan yang <em>paling nyata.</em></h2></div><p>Setiap lembaga punya ritme yang berbeda. Pilih ruang yang membantu pekerjaan hari ini, lalu kembangkan saat dibutuhkan.</p></div>
            <p class="explore-catalog-note" role="note"><strong>Status katalog:</strong> ruang di halaman ini adalah roadmap. “Roadmap — perlu validasi” bukan janji siap produksi atau siap pilot; kesiapan membutuhkan pemilik proses, data uji, dukungan, ekspor, dan bukti penerimaan.</p>
            <div class="explore-controls" aria-label="Filter ruang kerja">
                <label class="explore-search"><i class="ti ti-search" aria-hidden="true"></i><span class="sr-only">Cari modul</span><input id="explore-search" type="search" placeholder="Cari modul atau pekerjaan…" autocomplete="off"></label>
                <div class="explore-filters" role="group" aria-label="Filter kategori">
                    <button class="is-active" type="button" data-explore-filter="all" aria-pressed="true">Semua</button>
                    <button type="button" data-explore-filter="Inti & Fondasi" aria-pressed="false">Inti</button>
                    <button type="button" data-explore-filter="Publik & Relasi" aria-pressed="false">Publik</button>
                    <button type="button" data-explore-filter="Pendidikan & Mutu" aria-pressed="false">Pendidikan</button>
                    <button type="button" data-explore-filter="Kesantrian & Asrama" aria-pressed="false">Kesantrian</button>
                    <button type="button" data-explore-filter="Keuangan & Akuntansi" aria-pressed="false">Keuangan</button>
                    <button type="button" data-explore-filter="Logistik & Usaha" aria-pressed="false">Logistik</button>
                </div>
                <p class="explore-result" id="explore-result" aria-live="polite">22 ruang kerja dalam katalog</p>
            </div>
            <div class="explore-module-grid">
                @php $exploreGroups = [['Inti & Fondasi', [['core','Inti Sistem','Fondasi akses dan kerja lintas unit'],['kesantrian','Kesantrian','Data dan layanan santri'],['keuangan','Keuangan','Pencatatan amanah'],['notifikasi','Notifikasi WA','Informasi yang sampai'],['cms','Website & CMS','Wajah publik lembaga']]], ['Publik & Relasi', [['ppdb','PPDB','Penerimaan peserta didik'],['portal_wali','Portal Wali','Jembatan lembaga dan keluarga'],['crm','CRM & Penawaran','Relasi mitra dan donatur']]], ['Pendidikan & Mutu', [['akademik','Akademik','Ruang belajar yang terarah'],['tahfidz','Tahfidz','Setoran dan murojaah'],['mutu','Mutu / SYAMIL','Kebiasaan mutu berbasis data']]], ['Kesantrian & Asrama', [['asrama','Asrama','Kehidupan asrama'],['kesehatan','Kesehatan & Konseling','Layanan kesehatan'],['kegiatan','Kegiatan & Perizinan','Agenda dan perizinan']]], ['Keuangan & Akuntansi', [['ledger','Buku Besar','Akuntansi yang tertelusur'],['pajak','Pajak','Kepatuhan administratif'],['payroll','Payroll','Penggajian tim'],['pembiayaan','Pembiayaan','Rencana cicilan']]], ['Logistik & Usaha', [['pengadaan','Pengadaan','Kebutuhan barang'],['koperasi','Koperasi / POS','Unit usaha'],['file_storage','File Storage','Arsip lembaga'],['ai','AI Khadim Digital','Bantuan digital ber-governance']]]]; @endphp
                @php($moduleIndex = 0)
                @foreach($exploreGroups as [$groupLabel, $items])
                    <div class="explore-group" data-explore-group="{{ $groupLabel }}"><h3 class="explore-group-title">{{ $groupLabel }}</h3><div class="explore-app-grid">
                    @foreach($items as [$slug, $label, $description])
                        @php($moduleIndex++)
                        <article class="explore-module-card"><span class="explore-module-index">{{ str_pad($moduleIndex, 2, '0', STR_PAD_LEFT) }}</span><div class="explore-module-icon"><picture><source srcset="{{ asset('assets/brand/icons/ekosistem/modules-transparent-v2/'.str_replace('_', '-', $slug).'.webp') }}" type="image/webp"><img src="{{ asset('assets/brand/icons/ekosistem/modules-transparent-v2/'.str_replace('_', '-', $slug).'.png') }}" alt="" aria-hidden="true" loading="lazy" decoding="async" width="224" height="224"></picture></div><h4>{{ $label }}</h4><span class="explore-module-status">Roadmap — perlu validasi</span><p>{{ $description }}</p><a href="{{ route('public.module.'.$slug) }}">Lihat ruang kerja <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a></article>
                    @endforeach
                    </div></div>
                @endforeach
            </div>
        </section>
        <section class="explore-section" id="cara-kerja" aria-labelledby="cara-title">
            <div class="explore-section-heading"><div><p class="explore-kicker">CARA MEMULAI</p><h2 id="cara-title">Tidak perlu <em>sekaligus.</em></h2></div><p>Platform mengikuti kesiapan lembaga, bukan sebaliknya.</p></div>
            <div class="explore-process"><article class="explore-step"><span class="explore-process-icon"><i class="ti ti-compass" aria-hidden="true"></i> 01</span><h3>Kenali konteks</h3><p>Ceritakan siapa yang dilayani dan pekerjaan apa yang ingin ditata.</p></article><article class="explore-step"><span class="explore-process-icon"><i class="ti ti-adjustments" aria-hidden="true"></i> 02</span><h3>Pilih prioritas</h3><p>Mulai dari ruang yang paling terasa manfaatnya bagi tim.</p></article><article class="explore-step"><span class="explore-process-icon"><i class="ti ti-route" aria-hidden="true"></i> 03</span><h3>Tumbuh terarah</h3><p>Tambahkan modul ketika kebiasaan kerja dan kebutuhan sudah siap.</p></article></div>
        </section>
        <section class="explore-cta" id="mulai" aria-labelledby="mulai-title"><div><p class="explore-kicker">LANGKAH BERIKUTNYA</p><h2 id="mulai-title">Bangun ruang yang membuat lembaga bekerja lebih <em>tenang.</em></h2></div><div><p>Percakapan awal membantu kami memahami kebutuhan lembaga sebelum menentukan arah.</p><a class="explore-button" href="{{ route('public.register') }}">Konsultasikan kebutuhan <span aria-hidden="true">↗</span></a></div></section>
    </div>
</main>
@include('partials.public-footer')
</body>
<script>
(() => {
    const search = document.querySelector('#explore-search');
    const result = document.querySelector('#explore-result');
    const groups = [...document.querySelectorAll('[data-explore-group]')];
    const buttons = [...document.querySelectorAll('[data-explore-filter]')];
    const cards = () => groups.flatMap(group => [...group.querySelectorAll('.explore-module-card')]);
    let active = 'all';
    const render = () => {
        const query = (search?.value || '').trim().toLowerCase();
        let visible = 0;
        groups.forEach(group => {
            const matchesGroup = active === 'all' || group.dataset.exploreGroup === active;
            let groupVisible = 0;
            group.querySelectorAll('.explore-module-card').forEach(card => {
                const matchesQuery = !query || card.textContent.toLowerCase().includes(query);
                const show = matchesGroup && matchesQuery;
                card.hidden = !show;
                if (show) groupVisible++;
            });
            group.hidden = groupVisible === 0;
            visible += groupVisible;
        });
        if (result) result.textContent = `${visible} ruang kerja dalam katalog`;
    };
    search?.addEventListener('input', render);
    buttons.forEach(button => button.addEventListener('click', () => {
        active = button.dataset.exploreFilter;
        buttons.forEach(item => {
            const isActive = item === button;
            item.classList.toggle('is-active', isActive);
            item.setAttribute('aria-pressed', String(isActive));
        });
        render();
    }));
})();
</script>
</html>
