<!doctype html>
<html lang="id">
<head>
    @include('partials.favicon')
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tentang · pesantren.online</title>
    <meta name="description" content="Mengenal pesantren.online, platform dan pendamping digital untuk pesantren serta lembaga Islam dan sosial.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ route('public.about') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ route('public.about') }}">
    <meta property="og:title" content="Tentang · pesantren.online">
    <meta property="og:description" content="Mengenal pesantren.online, platform dan pendamping digital untuk pesantren serta lembaga Islam dan sosial.">
    @include('partials.public-structured-data', ['name' => 'Tentang · pesantren.online', 'description' => 'Mengenal pesantren.online, platform dan pendamping digital untuk pesantren serta lembaga Islam dan sosial.', 'url' => route('public.about')])
    @vite(['resources/css/public-home.css'])
    <style>
        .about-page{max-width:1120px;margin:auto;padding:clamp(52px,8vw,104px) 20px 80px}.about-hero{max-width:820px}.about-kicker{display:flex;align-items:center;gap:12px;color:var(--gold);font-weight:800;letter-spacing:.1em;text-transform:uppercase;font-size:.78rem}.about-kicker i{font-size:2rem;color:var(--emerald)}.about-hero h1{font-family:var(--display);font-size:clamp(2.6rem,6.4vw,5.4rem);line-height:1;letter-spacing:-.045em;margin:22px 0}.about-hero p{font-size:clamp(1.08rem,2vw,1.3rem);color:var(--muted);max-width:680px}.about-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:26px}.about-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px;margin-top:58px}.about-card{background:#fff;border:1px solid var(--line);border-radius:20px;padding:26px;box-shadow:0 12px 35px rgba(16,42,34,.05)}.about-card i{font-size:2.25rem;color:var(--emerald)}.about-card h2{font-family:var(--display);font-size:1.2rem;margin:18px 0 8px}.about-card p{margin:0;color:var(--muted)}.about-cta{margin-top:70px;padding:32px;border-radius:24px;background:var(--cream);display:flex;align-items:center;justify-content:space-between;gap:22px}.about-cta h2{font-family:var(--display);margin:0;font-size:clamp(1.6rem,3vw,2.4rem)}.about-cta p{margin:8px 0 0;color:var(--muted)}.about-button{display:inline-flex;align-items:center;gap:10px;background:var(--emerald);color:#fff;padding:14px 18px;border-radius:10px;text-decoration:none;font-weight:800;white-space:nowrap}.about-button.secondary{background:var(--cream);color:var(--ink)}.about-button i{font-size:1.2rem}@media(max-width:760px){.about-grid{grid-template-columns:1fr}.about-cta{display:block}.about-button{margin-top:16px}}
    </style>
</head>
<body>
    <a class="skip-link" href="#main">Lewati ke isi utama</a>
    @include('partials.public-header')
    <main id="main" class="about-page" tabindex="-1">
        <section class="about-hero">
            <div class="about-kicker"><i class="ti ti-sparkles" aria-hidden="true"></i><span>Tentang pesantren.online</span></div>
            <h1>Pendamping digital untuk pekerjaan lembaga yang nyata.</h1>
            <p>pesantren.online membangun satu fondasi platform modular agar pesantren dan lembaga Islam serta sosial menata situs publik, ruang kerja pengelola, dan layanan operasional secara bertahap.</p>
            <div class="about-actions">
                <a class="about-button" href="{{ route('public.platform.explore') }}">Lihat peta platform <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
                <a class="about-button secondary" href="{{ route('public.security') }}">Prinsip keamanan &amp; privasi</a>
            </div>
        </section>
        <section class="about-grid" aria-label="Prinsip pesantren.online">
            <article class="about-card"><i class="ti ti-compass" aria-hidden="true"></i><h2>Berangkat dari kebutuhan</h2><p>Setiap lembaga memiliki konteks. Kami memulai dari masalah nyata, lalu menyusun urutan langkah yang dapat diuji tim.</p></article>
            <article class="about-card"><i class="ti ti-shield-check" aria-hidden="true"></i><h2>Kendali tetap di lembaga</h2><p>Lembaga mengatur pengguna, akses, privasi, dan modul sesuai kewenangannya di ruang kerja terisolasi.</p></article>
            <article class="about-card"><i class="ti ti-route" aria-hidden="true"></i><h2>Tumbuh bertahap</h2><p>Mulai dari fondasi yang penting, evaluasi hasilnya, lalu aktifkan modul baru saat tim sudah siap.</p></article>
        </section>
        <section class="about-cta"><div><h2>Punya kebutuhan yang ingin dibahas?</h2><p>Tim kami siap mendengar konteks lembaga Anda.</p></div><a class="about-button" href="{{ route('public.register') }}">Konsultasikan kebutuhan <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a></section>
    </main>
    @include('partials.public-footer')
</body>
</html>
