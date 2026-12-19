<!doctype html>
<html lang="id">
<head>
    @include('partials.favicon')
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kontak · pesantren.online</title>
    <meta name="description" content="Hubungi tim pesantren.online untuk konsultasi, pendampingan, dukungan, atau janji temu.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ route('public.contact') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ route('public.contact') }}">
    <meta property="og:title" content="Kontak · pesantren.online">
    <meta property="og:description" content="Hubungi tim pesantren.online untuk konsultasi, pendampingan, dukungan, atau janji temu.">
    @include('partials.public-structured-data', ['name' => 'Kontak · pesantren.online', 'description' => 'Hubungi tim pesantren.online untuk konsultasi, pendampingan, dukungan, atau janji temu.', 'url' => route('public.contact')])
    @vite(['resources/css/public-home.css'])
    <style>
        .contact-page { max-width: 1120px; margin: auto; padding: clamp(52px, 8vw, 104px) 20px 80px; }
        .contact-hero { max-width: 800px; }
        .contact-kicker { display: flex; align-items: center; gap: 12px; color: var(--gold); font-weight: 800; letter-spacing: .1em; text-transform: uppercase; font-size: .78rem; }
        .contact-kicker i { font-size: 2rem; color: var(--emerald); }
        .contact-hero h1 { font-family: var(--display); font-size: clamp(2.6rem, 6.4vw, 5.4rem); line-height: 1; letter-spacing: -.045em; margin: 22px 0; }
        .contact-hero p { font-size: clamp(1.08rem, 2vw, 1.3rem); color: var(--muted); max-width: 680px; }
        .contact-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 28px; }
        .contact-button { display: inline-flex; align-items: center; gap: 10px; background: var(--emerald); color: #fff; padding: 14px 18px; border-radius: 10px; text-decoration: none; font-weight: 800; }
        .contact-button.secondary { background: var(--cream); color: var(--ink); }
        .contact-button i { font-size: 1.25rem; }
        .contact-layout { display: grid; grid-template-columns: minmax(0, .85fr) minmax(0, 1.15fr); gap: 24px; margin-top: 64px; }
        .contact-info { display: grid; gap: 16px; }
        .contact-card { background: #fff; border: 1px solid var(--line); border-radius: 20px; padding: 24px; }
        .contact-card i { font-size: 2.1rem; color: var(--emerald); }
        .contact-card h2 { font-family: var(--display); font-size: 1.1rem; margin: 15px 0 6px; }
        .contact-card p { margin: 0; color: var(--muted); }
        .contact-card a { color: var(--emerald); font-weight: 700; }
        .map-card { background: var(--ink); border-radius: 24px; padding: 12px; overflow: hidden; min-height: 420px; }
        .map-card iframe { display: block; width: 100%; height: 396px; border: 0; border-radius: 16px; }
        .map-caption { display: flex; justify-content: space-between; gap: 16px; align-items: center; color: #fff; padding: 14px 8px 4px; }
        .map-caption small { color: #c7d8ce; }
        .map-caption a { color: var(--soft-gold); font-weight: 700; }
        @media (max-width: 800px) { .contact-layout { grid-template-columns: 1fr; } .map-card { min-height: 360px; } .map-card iframe { height: 320px; } }
    </style>
</head>
<body>
    <a class="skip-link" href="#main">Lewati ke isi utama</a>
    @include('partials.public-header')
    <main id="main" class="contact-page" tabindex="-1">
        <section class="contact-hero">
            <div class="contact-kicker"><i class="ti ti-message-circle" aria-hidden="true"></i><span>Kontak pesantren.online</span></div>
            <h1>Ceritakan kebutuhan lembaga Anda.</h1>
            <p>Untuk calon lembaga, gunakan formulir konsultasi atau WhatsApp. Untuk lembaga terdaftar, tim menerima tiket dukungan, WhatsApp, atau janji temu.</p>
            <div class="contact-actions"><a class="contact-button" href="{{ route('public.register') }}">Konsultasikan kebutuhan <i class="ti ti-clipboard-text" aria-hidden="true"></i></a><a class="contact-button secondary" href="https://wa.me/628557271197" target="_blank" rel="noopener">Chat via WhatsApp <i class="ti ti-brand-whatsapp" aria-hidden="true"></i></a><a class="contact-button secondary" href="mailto:admin@brontolano.com">Kirim email <i class="ti ti-mail" aria-hidden="true"></i></a></div>
        </section>
        <section class="contact-layout" aria-label="Kanal kontak">
            <div class="contact-info">
                <article class="contact-card"><i class="ti ti-mail" aria-hidden="true"></i><h2>Email</h2><p><a href="mailto:admin@brontolano.com">admin@brontolano.com</a></p></article>
                <article class="contact-card"><i class="ti ti-brand-whatsapp" aria-hidden="true"></i><h2>WhatsApp</h2><p><a href="https://wa.me/628557271197" target="_blank" rel="noopener">+62 855-7271-197</a></p></article>
            </div>
            <div class="map-card"><iframe title="Peta lokasi Pesantren.online" src="https://www.google.com/maps?q=Pesantren.online&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe><div class="map-caption"><small>Lokasi dan petunjuk arah</small><a href="https://share.google/Z2tWZIdp6XLGVYUVR" target="_blank" rel="noopener">Buka di Google Maps ↗</a></div></div>
        </section>
    </main>
    @include('partials.public-footer')
</body>
</html>
