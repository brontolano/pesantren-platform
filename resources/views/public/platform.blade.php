@php
    $titles = ['home' => 'Website resmi platform', 'platform' => 'Platform digital untuk lembaga', 'keamanan' => 'Keamanan dan privasi', 'kontak' => 'Hubungi pesantren.online', 'tentang' => 'Tentang pesantren.online', 'privasi' => 'Kebijakan privasi', 'ketentuan' => 'Ketentuan penggunaan'];
    $title = $titles[$page] ?? $titles['home'];
@endphp
<!doctype html>
<html lang="id">
<head>
    @include('partials.favicon')
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · pesantren.online</title>
    <meta name="description" content="pesantren.online membantu pesantren dan lembaga Islam serta sosial menata pekerjaan dan mengembangkan layanan digital.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $title }} · pesantren.online">
    <meta property="og:description" content="pesantren.online membantu pesantren dan lembaga Islam serta sosial menata pekerjaan dan mengembangkan layanan digital.">
    @include('partials.public-structured-data', ['name' => $title.' · pesantren.online', 'description' => 'pesantren.online membantu pesantren dan lembaga Islam serta sosial menata pekerjaan dan mengembangkan layanan digital.', 'url' => url()->current()])
    @vite(['resources/css/public-home.css'])
    <style>
        .platform-page{width:min(1120px,calc(100% - 32px));margin:auto;padding:clamp(54px,8vw,104px) 0 80px}.platform-hero{max-width:820px}.platform-kicker{color:var(--gold);font:800 .78rem/1 var(--body);letter-spacing:.1em;text-transform:uppercase}.platform-hero h1{max-width:820px;margin:22px 0;font:700 clamp(2.6rem,6.4vw,5.4rem)/1 var(--display);letter-spacing:-.045em}.platform-hero p{max-width:700px;color:var(--muted);font-size:clamp(1.05rem,2vw,1.25rem)}.platform-actions{display:flex;flex-wrap:wrap;gap:14px;margin-top:28px}.platform-button{display:inline-flex;align-items:center;gap:9px;padding:14px 18px;border-radius:10px;background:var(--emerald);color:#fff;text-decoration:none;font-weight:800}.platform-button.secondary{background:var(--cream);color:var(--ink)}.platform-section{padding:54px 0;border-top:1px solid var(--line);margin-top:64px}.platform-section h2{margin:0 0 12px;font:700 clamp(1.7rem,3.4vw,2.5rem)/1.12 var(--display);letter-spacing:-.035em}.platform-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px;margin-top:28px}.platform-card{padding:26px;border-radius:20px;background:#fff;border:1px solid var(--line);box-shadow:0 12px 35px rgba(16,42,34,.05)}.platform-card h2,.platform-card h3{margin:0 0 10px;font:700 1.2rem/1.2 var(--display)}.platform-card p{margin:0;color:var(--muted)}.platform-card .ti{display:block;margin-bottom:20px;color:var(--emerald);font-size:2rem}.platform-status{display:inline-block;margin-bottom:12px;padding:5px 10px;border-radius:999px;border:1px solid var(--emerald);color:var(--emerald);font-size:.75rem;font-weight:700}.platform-faq details{padding:18px 0;border-bottom:1px solid var(--line)}.platform-faq summary{cursor:pointer;font-weight:700}.platform-notice{padding:18px 20px;border-radius:12px;border-left:4px solid var(--gold);background:var(--cream);color:var(--ink)}.platform-notice a{color:var(--emerald);font-weight:700}@media(max-width:760px){.platform-grid{grid-template-columns:1fr}.platform-page{padding-top:52px}.platform-section{margin-top:48px}}
    </style>
</head>
<body class="site-public">
    <a class="skip-link" href="#main">Lewati ke isi utama</a>
    @include('partials.public-header')
    <main id="main" class="platform-page" tabindex="-1">
        @if($page === 'home')
            <section class="platform-hero"><p class="platform-kicker">Website resmi pesantren.online</p><h1>Pendamping digital untuk lembaga yang terus bertumbuh.</h1><p>pesantren.online membantu lembaga memahami kebutuhan, menyiapkan situs publik, membangun ruang kerja pengelola, dan mengembangkan modul operasional secara bertahap.</p><div class="platform-actions"><a class="platform-button" href="{{ route('public.register') }}">Konsultasikan kebutuhan <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a><a class="platform-button secondary" href="{{ route('public.platform.explore') }}">Jelajahi modul</a></div></section><section class="platform-section"><h2>Tiga lapisan ekosistem</h2><div class="platform-grid"><article class="platform-card"><i class="ti ti-world" aria-hidden="true"></i><h3>Situs publik lembaga</h3><p>Website atau aplikasi resmi lembaga yang dapat dikelola di platform atau diintegrasikan dengan domain yang sudah dimiliki.</p></article><article class="platform-card"><i class="ti ti-layout-dashboard" aria-hidden="true"></i><h3>Ruang kerja pengelola</h3><p>Kumpulan modul untuk staf dan pengurus dengan akses yang mengikuti tugas serta kewenangan.</p></article><article class="platform-card"><i class="ti ti-shield-lock" aria-hidden="true"></i><h3>Fondasi multi-tenant</h3><p>Lapisan isolasi data, domain, peran, dan audit yang dikelola agar setiap lembaga tetap memiliki ruangnya sendiri.</p></article></div></section><section class="platform-section"><div class="platform-notice"><span class="platform-status">Roadmap — perlu validasi</span><br>Sebagian modul pada katalog masih berada pada tahap validasi bersama pemilik proses dan belum dinyatakan siap produksi.</div></section>
        @elseif($page === 'platform')
            <section class="platform-hero"><p class="platform-kicker">Platform</p><h1>Satu fondasi, setiap lembaga tetap memiliki ruangnya.</h1><p>pesantren.online membantu lembaga mengelola layanan dengan akses yang jelas dan batas data yang terjaga.</p><div class="platform-actions"><a class="platform-button" href="{{ route('public.register') }}">Konsultasikan kebutuhan <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a><a class="platform-button secondary" href="{{ route('public.platform.explore') }}">Jelajahi katalog modul</a></div></section><section class="platform-section"><div class="platform-notice"><span class="platform-status">Roadmap — perlu validasi</span><br>Aktivasi modul dilakukan bertahap setelah prasyarat data, peran, dan kriteria penerimaan disepakati.</div></section>
        @elseif($page === 'keamanan')
            <section class="platform-hero"><p class="platform-kicker">Keamanan dan privasi</p><h1>Kepercayaan dibangun dari batas yang dapat diperiksa.</h1><p>pesantren.online menata akses, konteks tenant, dan publikasi secara bertahap. Halaman ini menjelaskan prinsip arsitektur yang diterapkan; bukan klaim sertifikasi eksternal, angka uptime, atau jaminan operasional yang belum diverifikasi.</p><div class="platform-actions"><a class="platform-button" href="{{ route('public.register') }}">Konsultasikan kebutuhan <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a><a class="platform-button secondary" href="{{ route('legal.privacy') }}">Baca kebijakan privasi</a></div></section>
            <section class="platform-section">
                <h2>Prinsip arsitektur dan perlindungan</h2>
                <div class="platform-grid">
                    <article class="platform-card"><i class="ti ti-shield-lock" aria-hidden="true"></i><h3>Batas tenant eksplisit</h3><p>Data, file, cache, notifikasi, dan pekerjaan latar belakang harus mengikuti konteks tenant atau pusat yang sah.</p></article>
                    <article class="platform-card"><i class="ti ti-user-check" aria-hidden="true"></i><h3>Akses seperlunya</h3><p>Peran dan izin diperiksa di server untuk halaman, query, ekspor, dan lampiran. Menyembunyikan tombol bukan pengganti otorisasi.</p></article>
                    <article class="platform-card"><i class="ti ti-eye-check" aria-hidden="true"></i><h3>Publikasi terkendali</h3><p>Domain situs publik dipisahkan dari ruang kerja pengelola, dan perubahan penting melewati alur tinjauan.</p></article>
                    <article class="platform-card"><i class="ti ti-lock-check" aria-hidden="true"></i><h3>Data minimum</h3><p>Konsultasi awal dimulai dari kebutuhan lembaga. Data santri tidak diperlukan untuk menjelajahi situs pusat atau mengajukan diskusi.</p></article>
                    <article class="platform-card"><i class="ti ti-robot" aria-hidden="true"></i><h3>Tata kelola AI</h3><p>Knowledge resmi platform, internal lembaga, dan publik dipisahkan. Bantuan otomatis tetap memerlukan kendali manusia.</p></article>
                    <article class="platform-card"><i class="ti ti-file-analytics" aria-hidden="true"></i><h3>Status jujur</h3><p>Katalog modul berstatus <strong>Roadmap — perlu validasi</strong> sampai pemilik proses, data uji, dan bukti penerimaan selesai.</p></article>
                </div>
            </section>
            <section class="platform-section"><div class="platform-notice">Menemukan masalah keamanan atau privasi? <a href="{{ route('public.contact') }}">Hubungi tim</a> dengan ringkasan yang tidak memuat rahasia, kata sandi, atau data santri.</div></section>
        @else
            <section class="platform-hero"><p class="platform-kicker">{{ $title }}</p><h1>{{ $title }}</h1><div class="platform-notice">Konten ini memerlukan tinjauan pemilik produk sebelum publikasi.</div></section>
        @endif
    </main>
    @include('partials.public-footer')
</body>
</html>
