<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tentang Pesantren.online</title>
    <meta name="description" content="Mengenal Pesantren.online, platform digital untuk membantu pesantren bertumbuh dengan terarah.">
    @vite(['resources/css/public-home.css'])
    <style>
        .about-page{max-width:1120px;margin:auto;padding:clamp(52px,8vw,104px) 20px 80px}.about-hero{max-width:820px}.about-kicker{display:flex;align-items:center;gap:12px;color:var(--gold);font-weight:800;letter-spacing:.1em;text-transform:uppercase;font-size:.78rem}.about-kicker i{font-size:2rem;color:var(--emerald)}.about-hero h1{font-family:var(--display);font-size:clamp(2.8rem,7vw,6.4rem);line-height:.98;letter-spacing:-.045em;margin:22px 0}.about-hero p{font-size:clamp(1.1rem,2vw,1.35rem);color:var(--muted);max-width:680px}.about-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px;margin-top:58px}.about-card{background:#fff;border:1px solid var(--line);border-radius:20px;padding:26px;box-shadow:0 12px 35px rgba(16,42,34,.05)}.about-card i{font-size:2.25rem;color:var(--emerald)}.about-card h2{font-family:var(--display);font-size:1.2rem;margin:18px 0 8px}.about-card p{margin:0;color:var(--muted)}.about-cta{margin-top:70px;padding:32px;border-radius:24px;background:var(--cream);display:flex;align-items:center;justify-content:space-between;gap:22px}.about-cta h2{font-family:var(--display);margin:0;font-size:clamp(1.6rem,3vw,2.4rem)}.about-cta p{margin:8px 0 0;color:var(--muted)}.about-button{display:inline-flex;align-items:center;gap:10px;background:var(--emerald);color:#fff;padding:14px 18px;border-radius:10px;text-decoration:none;font-weight:800;white-space:nowrap}.about-button i{font-size:1.2rem}@media(max-width:760px){.about-grid{grid-template-columns:1fr}.about-cta{display:block}.about-button{margin-top:20px}}
    </style>
</head>
<body>
    <a class="skip-link" href="#main">Lewati ke isi utama</a>
    @include('partials.public-header')
    <main id="main" class="about-page" tabindex="-1">
        <section class="about-hero">
            <div class="about-kicker"><i class="ti ti-sparkles" aria-hidden="true"></i><span>Tentang Pesantren.online</span></div>
            <h1>Teknologi yang tumbuh bersama tradisi.</h1>
            <p>Pesantren.online membantu pesantren dan lembaga pendidikan menata informasi, operasional, dan kolaborasi dalam ruang digital yang tenang, aman, dan sesuai kesiapan.</p>
        </section>
        <section class="about-grid" aria-label="Prinsip Pesantren.online">
            <article class="about-card"><i class="ti ti-compass" aria-hidden="true"></i><h2>Berangkat dari kebutuhan</h2><p>Setiap lembaga memiliki konteks. Kami memulai dari masalah nyata, lalu menyusun langkah yang bisa dipertanggungjawabkan.</p></article>
            <article class="about-card"><i class="ti ti-shield-check" aria-hidden="true"></i><h2>Data tetap terjaga</h2><p>Ruang kerja lembaga dirancang terpisah, dengan akses berbasis peran dan kebiasaan kerja yang jelas.</p></article>
            <article class="about-card"><i class="ti ti-route" aria-hidden="true"></i><h2>Tumbuh bertahap</h2><p>Mulai dari fondasi yang penting, ukur hasilnya, lalu aktifkan modul ketika tim benar-benar siap.</p></article>
        </section>
        <section class="about-cta"><div><h2>Punya kebutuhan yang ingin dibahas?</h2><p>Tim kami siap mendengar konteks lembaga Anda.</p></div><a class="about-button" href="{{ route('public.contact') }}">Hubungi kami <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a></section>
    </main>
    @include('partials.public-footer')
</body>
</html>
