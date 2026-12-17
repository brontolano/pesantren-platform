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
        .platform-page{width:min(1120px,calc(100% - 32px));margin:auto;padding:clamp(54px,8vw,104px) 0 80px}.platform-hero{max-width:820px}.platform-kicker{color:var(--gold);font:700 .78rem/1 var(--body);letter-spacing:.1em;text-transform:uppercase}.platform-hero h1{max-width:820px;margin:22px 0;font:700 clamp(2.8rem,7vw,6.2rem)/.98 var(--display);letter-spacing:-.055em}.platform-hero p{max-width:700px;color:var(--muted);font-size:clamp(1.05rem,2vw,1.3rem)}.platform-actions{display:flex;flex-wrap:wrap;gap:14px;margin-top:28px}.platform-button{display:inline-flex;align-items:center;gap:9px;padding:14px 18px;background:var(--emerald);color:#fff;text-decoration:none;font-weight:700}.platform-button.secondary{background:var(--cream);color:var(--ink)}.platform-section{padding:54px 0;border-top:1px solid var(--line);margin-top:70px}.platform-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-top:28px}.platform-card{padding:24px;background:color-mix(in srgb,#fff 78%,var(--cream));border:1px solid var(--line)}.platform-card h2,.platform-card h3{margin:0 0 10px;font:700 1.25rem/1.15 var(--display)}.platform-card p{margin:0;color:var(--muted)}.platform-card .ti{display:block;margin-bottom:28px;color:var(--emerald);font-size:2rem}.platform-status{display:inline-block;margin-bottom:12px;padding:5px 9px;border:1px solid var(--emerald);color:var(--emerald);font-size:.75rem;font-weight:700}.platform-faq details{padding:18px 0;border-bottom:1px solid var(--line)}.platform-faq summary{cursor:pointer;font-weight:700}.platform-notice{padding:16px;border-left:4px solid var(--gold);background:var(--cream);color:var(--ink)}@media(max-width:760px){.platform-grid{grid-template-columns:1fr}.platform-page{padding-top:52px}.platform-section{margin-top:48px}}
    </style>
</head>
<body class="site-public">
    <a class="skip-link" href="#main">Lewati ke isi utama</a>
    @include('partials.public-header')
    <main id="main" class="platform-page" tabindex="-1">
        @if($page === 'home')
            <section class="platform-hero"><p class="platform-kicker">Website resmi pesantren.online</p><h1>Pendamping digital untuk lembaga yang terus bertumbuh.</h1><p>Pesantren.online membantu lembaga memahami kebutuhan, menyiapkan situs publik, membangun ruang kerja pengelola, dan mengembangkan modul operasional secara bertahap.</p><div class="platform-actions"><a class="platform-button" href="{{ route('public.register') }}">Konsultasikan kebutuhan <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a><a class="platform-button secondary" href="{{ route('public.platform.explore') }}">Jelajahi modul</a></div></section><section class="platform-section"><h2>Mulai dari kebutuhan yang jelas</h2><div class="platform-grid"><article class="platform-card"><i class="ti ti-world" aria-hidden="true"></i><h3>Situs publik lembaga</h3><p>Website atau aplikasi resmi lembaga yang dapat dikelola di platform atau diintegrasikan dengan sistem yang sudah ada.</p></article><article class="platform-card"><i class="ti ti-layout-dashboard" aria-hidden="true"></i><h3>Ruang kerja pengelola</h3><p>Kumpulan modul untuk staf dan pengurus dengan akses yang mengikuti tugas serta kewenangan.</p></article><article class="platform-card"><i class="ti ti-puzzle" aria-hidden="true"></i><h3>Modul operasional</h3><p>Aplikasi khusus untuk membantu unit lembaga menyelesaikan pekerjaan tertentu dan berkembang sesuai kebutuhan.</p></article></div></section>
        @elseif($page === 'platform')
            <section class="platform-hero"><p class="platform-kicker">Platform</p><h1>Satu fondasi, setiap lembaga tetap memiliki ruangnya.</h1><p>Pesantren.online membantu lembaga mengelola layanan dengan akses yang jelas dan batas data yang terjaga.</p></section>
        @elseif($page === 'tentang')
            <section class="platform-hero"><p class="platform-kicker">Tentang kami</p><h1>Pendamping digital untuk pekerjaan lembaga yang nyata.</h1><p>Pesantren.online membantu lembaga menata informasi, layanan, dan kolaborasi melalui situs publik, ruang kerja pengelola, dan modul operasional yang berkembang bertahap.</p></section><section class="platform-section"><h2>Prinsip kami</h2><div class="platform-grid"><article class="platform-card"><h3>Berangkat dari kebutuhan</h3><p>Setiap lembaga memiliki konteks. Kami memulai dari pekerjaan nyata dan solusi yang dapat digunakan.</p></article><article class="platform-card"><h3>Kendali tetap di lembaga</h3><p>Lembaga mengatur pengguna, akses, privasi, dan modul sesuai kewenangannya.</p></article><article class="platform-card"><h3>Tumbuh bertahap</h3><p>Platform mengikuti perkembangan kegiatan lembaga, bukan memaksa semua perubahan sekaligus.</p></article></div></section>
        @elseif($page === 'kontak')
            <section class="platform-hero"><p class="platform-kicker">Kontak</p><h1>Ceritakan kebutuhan lembaga Anda.</h1><p>Hubungi tim pesantren.online untuk konsultasi, pendampingan, dukungan, atau janji temu.</p><div class="platform-actions"><a class="platform-button" href="https://wa.me/6285572711197" target="_blank" rel="noopener">Chat via WhatsApp <i class="ti ti-brand-whatsapp" aria-hidden="true"></i></a><a class="platform-button secondary" href="mailto:admin@brontolano.com">Kirim email</a></div></section>
        @elseif($page === 'keamanan')
            <section class="platform-hero"><p class="platform-kicker">Keamanan dan privasi</p><h1>Kepercayaan dibangun dari batas yang dapat diperiksa.</h1><p>Pesantren.online menata akses, konteks tenant, dan publikasi secara bertahap. Halaman ini menjelaskan prinsip kerja saat ini; bukan klaim sertifikasi, kepatuhan hukum, atau jaminan operasional yang belum diverifikasi.</p></section><section class="platform-section"><div class="platform-grid"><article class="platform-card"><i class="ti ti-shield-lock" aria-hidden="true"></i><h3>Batas tenant</h3><p>Data, file, cache, notifikasi, dan pekerjaan latar belakang harus mengikuti konteks tenant atau pusat yang sah.</p></article><article class="platform-card"><i class="ti ti-user-check" aria-hidden="true"></i><h3>Akses seperlunya</h3><p>Peran dan izin diperiksa di server. Menyembunyikan tombol bukan pengganti otorisasi.</p></article><article class="platform-card"><i class="ti ti-eye-check" aria-hidden="true"></i><h3>Publikasi terkendali</h3><p>Konten publik dipisahkan dari ruang kerja pengelola dan perubahan penting perlu dapat ditinjau.</p></article><article class="platform-card"><i class="ti ti-lock-check" aria-hidden="true"></i><h3>Data minimum</h3><p>Konsultasi dimulai dari kebutuhan yang relevan. Data santri tidak diperlukan untuk menjelajahi website pusat.</p></article></div></section><section class="platform-section"><div class="platform-notice">Menemukan masalah keamanan atau privasi? <a href="{{ route('public.contact') }}">Hubungi tim</a> dengan ringkasan yang tidak memuat rahasia atau data santri.</div></section>
        @else
            <section class="platform-hero"><p class="platform-kicker">{{ $title }}</p><h1>{{ $title }}</h1><div class="platform-notice">Konten ini memerlukan tinjauan pemilik produk sebelum publikasi.</div></section>
        @endif
    </main>
    @include('partials.public-footer')
</body>
</html>
