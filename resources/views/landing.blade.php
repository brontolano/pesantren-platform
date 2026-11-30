<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Konsultasikan kebutuhan layanan digital pesantren. Tinjau ruang kerja, dukungan, dan status modul sebelum memulai.">
    <meta name="theme-color" content="#f7f5ef">
    <meta property="og:title" content="Layanan Digital Pesantren | Pesantren.online">
    <meta property="og:description" content="Konsultasikan kebutuhan layanan digital pesantren dan tinjau status modul sebelum memulai.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://pesantren.online">
    <link rel="canonical" href="https://pesantren.online">
    <title>Layanan Digital Pesantren | Pesantren.online</title>
    <style>
        :root {
            --po-brand: #123c35;
            --po-brand-hover: #0b302a;
            --po-brand-soft: #dde9df;
            --po-ink: #1f2d46;
            --po-text: #263447;
            --po-muted: #536274;
            --po-border: #d7dfd8;
            --po-surface: #fffefa;
            --po-canvas: #f7f5ef;
            --po-cream: #f1ecdf;
            --po-gold: #b99a55;
            --po-jade: #2f6b5b;
            --po-font: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            --po-shadow: 0 20px 48px -34px rgba(31, 45, 70, .34);
        }

        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; scroll-padding-top: 92px; }
        body { margin: 0; color: var(--po-text); background: var(--po-canvas); font: 400 16px/1.65 var(--po-font); -webkit-font-smoothing: antialiased; }
        a { color: inherit; text-decoration: none; }
        a:hover { color: var(--po-brand); }
        a:focus-visible, summary:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible { outline: 3px solid var(--po-jade); outline-offset: 3px; border-radius: 8px; }
        img, svg { display: block; }
        .container { width: min(1120px, calc(100% - 40px)); margin-inline: auto; }
        .skip-link { position: fixed; z-index: 100; top: 10px; left: 10px; transform: translateY(-160%); padding: 10px 16px; color: #fff; background: var(--po-ink); border-radius: 8px; }
        .skip-link:focus { transform: translateY(0); color: #fff; }

        .site-header { position: sticky; z-index: 20; top: 0; border-bottom: 1px solid var(--po-border); background: rgba(255, 254, 250, .96); }
        .nav { min-height: 74px; display: flex; align-items: center; justify-content: space-between; gap: 24px; }
        .brand { display: inline-flex; align-items: center; gap: 10px; color: var(--po-ink); font-size: 18px; font-weight: 800; letter-spacing: -.045em; white-space: nowrap; }
        .brand-mark { width: 38px; height: 38px; display: grid; place-items: center; flex: 0 0 auto; color: var(--po-brand); }
        .brand-mark svg { width: 38px; height: 38px; }
        .brand-dot { color: var(--po-gold); }
        .nav-links, .nav-actions { display: flex; align-items: center; gap: 22px; }
        .nav-links a { color: var(--po-ink); font-size: 13px; font-weight: 650; }
        .nav-links a:hover { color: var(--po-brand); }
        .nav-actions { gap: 9px; }
        .mobile-label { display: none; }
        .mobile-menu { display: none; position: relative; }
        .mobile-menu summary { cursor: pointer; list-style: none; padding: 10px 12px; border: 1px solid var(--po-border); border-radius: 10px; color: var(--po-ink); font-weight: 700; }
        .mobile-menu summary::-webkit-details-marker { display: none; }
        .mobile-menu nav { position: absolute; top: calc(100% + 8px); right: 0; width: min(280px, calc(100vw - 40px)); display: grid; gap: 4px; padding: 10px; border: 1px solid var(--po-border); border-radius: 14px; background: var(--po-surface); box-shadow: var(--po-shadow); }
        .mobile-menu nav a { padding: 11px 12px; border-radius: 8px; font-size: 14px; font-weight: 600; }
        .mobile-menu nav a:hover { background: var(--po-brand-soft); }

        .button { min-height: 46px; display: inline-flex; justify-content: center; align-items: center; gap: 9px; padding: 11px 18px; border: 1px solid transparent; border-radius: 10px; font-size: 14px; font-weight: 700; line-height: 1.2; transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease, transform 160ms ease; cursor: pointer; }
        .button:hover { transform: translateY(-1px); }
        .button-primary { color: #fff; background: var(--po-brand); }
        .button-primary:hover { color: #fff; background: var(--po-brand-hover); }
        .button-secondary { border-color: var(--po-border); color: var(--po-ink); background: var(--po-surface); }
        .button-secondary:hover { border-color: var(--po-brand); color: var(--po-brand); }
        .button-white { color: var(--po-ink); background: var(--po-surface); }
        .button-white:hover { color: var(--po-brand); background: var(--po-canvas); }

        .hero { padding: 20px 0 20px; background: var(--po-canvas); }
        .hero-panel { position: relative; min-height: 390px; display: grid; grid-template-columns: minmax(0, .94fr) minmax(0, 1.06fr); align-items: stretch; overflow: hidden; border: 1px solid rgba(18,60,53,.1); border-radius: 18px; background: var(--po-cream); box-shadow: var(--po-shadow); }
        .hero-photo { position: relative; z-index: 0; grid-column: 2; grid-row: 1; min-width: 0; min-height: 390px; overflow: hidden; margin: 0; background: var(--po-brand-soft); }
        .hero-photo::after { position: absolute; z-index: 1; inset: 0; background: linear-gradient(90deg, rgba(241,236,223,.68) 0%, rgba(241,236,223,.24) 18%, rgba(241,236,223,0) 48%); content: ''; pointer-events: none; }
        .hero-photo img { position: absolute; z-index: 0; inset: 0; display: block; width: 100%; height: 100%; object-fit: cover; object-position: 50% 48%; }
        .hero-content { position: relative; z-index: 1; grid-column: 1; grid-row: 1; align-self: center; width: auto; padding: clamp(30px, 4.4vw, 58px) 0 clamp(30px, 4.4vw, 58px) clamp(26px, 3.2vw, 48px); }
        .eyebrow { display: inline-flex; align-items: center; gap: 9px; color: var(--po-brand); font-size: 12px; font-weight: 800; letter-spacing: .09em; text-transform: uppercase; }
        .eyebrow::before { width: 22px; height: 2px; background: var(--po-gold); content: ''; }
        h1, h2, h3, p { margin-top: 0; }
        h1, h2, h3 { color: var(--po-ink); letter-spacing: -.04em; }
        h1 { max-width: 465px; margin: 17px 0 14px; font-size: clamp(36px, 4.2vw, 52px); font-weight: 800; line-height: 1.07; }
        h1 span { color: var(--po-brand); }
        .hero-copy { max-width: 410px; margin: 0; color: #334154; font-size: clamp(15px, 1.35vw, 17px); line-height: 1.55; }
        .hero-actions { display: flex; flex-wrap: wrap; gap: 11px; margin-top: 24px; }
        .hero-login { margin: 14px 0 0; color: var(--po-muted); font-size: 13px; }
        .hero-login a { color: var(--po-brand); font-weight: 750; text-decoration: underline; text-decoration-color: rgba(18,60,53,.35); text-underline-offset: 3px; }
        .hero-note { display: none; }
        .photo-caption { position: absolute; z-index: 2; right: 18px; bottom: 18px; display: inline-flex; align-items: center; gap: 8px; padding: 8px 11px; border: 1px solid rgba(255,255,255,.35); border-radius: 999px; color: #fff; background: rgba(18,60,53,.88); font-size: 11px; font-weight: 700; letter-spacing: .02em; }
        .photo-caption svg { width: 15px; height: 15px; color: #e5d19b; }
        .flow-strip { position: relative; z-index: 1; display: grid; grid-template-columns: minmax(145px, .8fr) repeat(3, minmax(0, 1fr)); align-items: center; gap: 14px; margin: -1px 18px 0; padding: 17px 22px; border: 1px solid rgba(18,60,53,.05); border-radius: 14px; background: #eef0df; box-shadow: 0 12px 24px -22px rgba(31,45,70,.35); }
        .flow-intro { padding-right: 18px; border-right: 1px solid rgba(18,60,53,.18); }
        .flow-intro p { margin: 0; color: var(--po-muted); font-size: 12px; font-weight: 700; }
        .flow-intro h2 { margin: 1px 0 0; color: var(--po-ink); font-size: 20px; line-height: 1.2; }
        .flow-step { min-width: 0; display: grid; grid-template-columns: 30px 25px minmax(0,1fr); align-items: center; gap: 8px; }
        .flow-number { width: 24px; height: 24px; display: grid; place-items: center; border-radius: 50%; color: var(--po-ink); background: var(--po-gold); font-size: 11px; font-weight: 800; }
        .flow-icon { width: 26px; height: 26px; color: var(--po-brand); }
        .flow-step h3 { margin: 0; color: var(--po-ink); font-size: 12px; line-height: 1.3; letter-spacing: -.01em; }
        .flow-arrow { display: none; }

        .section { padding: 78px 0; }
        .section-soft { background: var(--po-canvas); }
        .section-warm { background: var(--po-cream); }
        .section-features { padding-top: 24px; }
        .section-features .section-heading { max-width: none; margin: 0 0 26px; text-align: left; }
        .section-features .section-heading .eyebrow { justify-content: flex-start; }
        .section-features .section-heading h2 { margin-top: 11px; font-size: clamp(25px, 3vw, 34px); }
        .section-features .section-heading > p { max-width: 610px; margin: 0; }
        .section-heading { max-width: 720px; margin: 0 auto 30px; text-align: center; }
        .section-heading .eyebrow { justify-content: center; }
        h2 { margin: 14px 0 12px; font-size: clamp(29px, 3.7vw, 42px); line-height: 1.2; font-weight: 800; }
        .section-heading > p { max-width: 610px; margin: 0 auto; color: var(--po-muted); }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
        .feature-card { padding: 23px; border: 1px solid var(--po-border); border-radius: 14px; background: var(--po-surface); box-shadow: 0 5px 18px -16px rgba(31,45,70,.24); }
        .feature-mark { width: 42px; height: 42px; display: grid; place-items: center; margin-bottom: 19px; border-radius: 12px; background: var(--po-brand-soft); color: var(--po-brand); }
        .feature-card h3 { margin: 0 0 8px; font-size: 17px; letter-spacing: -.02em; }
        .feature-card p { margin: 0; color: var(--po-muted); font-size: 14px; }

        .two-spaces { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        .space-card { min-height: 230px; display: flex; flex-direction: column; align-items: flex-start; padding: 26px; border: 1px solid var(--po-border); border-radius: 16px; background: var(--po-surface); }
        .space-card.dark { border-color: var(--po-brand); color: #e7eee9; background: var(--po-brand); }
        .space-tag { display: inline-flex; align-items: center; gap: 7px; padding: 6px 10px; border: 1px solid var(--po-border); border-radius: 999px; color: var(--po-muted); font-size: 11px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
        .space-card.dark .space-tag { border-color: rgba(255,255,255,.28); color: #e7eee9; }
        .space-card h3 { margin: 18px 0 8px; font-size: 21px; }
        .space-card.dark h3 { color: #fff; }
        .space-card p { max-width: 460px; margin: 0; color: var(--po-muted); font-size: 14px; }
        .space-card.dark p { color: #e0e9e3; }

        .steps { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px; counter-reset: onboarding; }
        .step { position: relative; padding: 0 20px 0 0; }
        .step::before { counter-increment: onboarding; content: '0' counter(onboarding); display: block; margin-bottom: 18px; color: var(--po-brand); font-size: 14px; font-weight: 800; letter-spacing: .08em; }
        .step h3 { margin-bottom: 8px; font-size: 18px; }
        .step p { margin: 0; color: var(--po-muted); font-size: 14px; }
        .section-action { display: flex; justify-content: center; margin-top: 30px; }

        .faq { max-width: 810px; margin-inline: auto; border-top: 1px solid var(--po-border); }
        .faq details { border-bottom: 1px solid var(--po-border); }
        .faq summary { min-height: 58px; display: flex; align-items: center; justify-content: space-between; gap: 18px; padding: 14px 2px; color: var(--po-ink); font-size: 15px; font-weight: 700; cursor: pointer; list-style: none; }
        .faq summary::-webkit-details-marker { display: none; }
        .faq summary::after { width: 24px; height: 24px; display: grid; place-items: center; border: 1px solid var(--po-border); border-radius: 50%; color: var(--po-brand); content: '+'; font-size: 17px; line-height: 1; }
        .faq details[open] summary::after { content: '−'; }
        .faq details p { max-width: 710px; margin: 0; padding: 0 0 18px; color: var(--po-muted); font-size: 14px; }

        .final-cta { padding: 62px 0; color: #fff; background: var(--po-brand); }
        .cta-inner { display: flex; align-items: center; justify-content: space-between; gap: 30px; }
        .final-cta h2 { max-width: 620px; margin: 0 0 9px; color: #fff; font-size: clamp(26px, 3.5vw, 38px); }
        .final-cta p { max-width: 600px; margin: 0; color: #cbd5e1; }
        .cta-actions { display: flex; flex: 0 0 auto; flex-wrap: wrap; gap: 10px; }
        .button-outline-light { border-color: #64748b; color: #fff; background: transparent; }
        .button-outline-light:hover { border-color: #fff; color: #fff; background: rgba(255,255,255,.08); }
        .consultation-layout { display: grid; grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr); align-items: start; gap: clamp(28px, 5vw, 64px); }
        .consultation-copy { max-width: 450px; }
        .consultation-copy h2 { margin-bottom: 12px; }
        .consultation-copy p { margin-bottom: 16px; }
        .consultation-privacy { color: #d9e4dd !important; font-size: 13px; }
        .consultation-card { padding: clamp(20px, 3vw, 30px); border: 1px solid rgba(255,255,255,.18); border-radius: 16px; color: var(--po-text); background: var(--po-surface); box-shadow: var(--po-shadow); }
        .consultation-fields { display: grid; gap: 17px; }
        .consultation-field { display: grid; gap: 7px; }
        .consultation-field label { color: var(--po-ink); font-size: 13px; font-weight: 750; }
        .consultation-field input, .consultation-field select, .consultation-field textarea { width: 100%; min-height: 46px; padding: 11px 13px; border: 1px solid var(--po-border); border-radius: 9px; color: var(--po-ink); background: #fff; font: inherit; font-size: 14px; }
        .consultation-field textarea { min-height: 112px; resize: vertical; }
        .consultation-field input:focus-visible, .consultation-field select:focus-visible, .consultation-field textarea:focus-visible { outline: 3px solid #2f6b5b; outline-offset: 2px; }
        .consultation-hint { margin: 0; color: var(--po-muted); font-size: 12px; line-height: 1.55; }
        .consultation-card .consultation-hint { color: var(--po-muted); }
        .consultation-actions { display: grid; gap: 11px; margin-top: 20px; }
        .consultation-actions .button { width: 100%; }
        .consultation-actions .button:disabled { cursor: wait; opacity: .7; transform: none; }
        .consultation-status { min-height: 1.5em; margin: 0; color: var(--po-brand); font-size: 13px; font-weight: 650; }
        .consultation-card .consultation-status { color: var(--po-brand); }
        .consultation-fallback { color: var(--po-brand); font-size: 13px; font-weight: 700; text-decoration: underline; text-underline-offset: 3px; }
        [hidden] { display: none !important; }

        footer { padding: 42px 0 24px; background: #0b302a; color: #e0e9e3; }
        .footer-top { display: grid; grid-template-columns: 1.5fr 1fr 1fr; gap: 30px; padding-bottom: 28px; border-bottom: 1px solid rgba(255,255,255,.18); }
        .footer-brand .brand { color: #fff; }
        .footer-brand p { max-width: 370px; margin: 14px 0 0; color: #c3d0c8; font-size: 13px; }
        .footer-col h3 { margin: 0 0 12px; color: #fff; font-size: 12px; letter-spacing: .06em; text-transform: uppercase; }
        .footer-col a { display: block; width: fit-content; margin: 8px 0; color: #e0e9e3; font-size: 13px; }
        .footer-col a:hover, .footer-bottom a:hover { color: #f0dcaa; }
        .footer-bottom { display: flex; justify-content: space-between; gap: 12px; padding-top: 18px; color: #c3d0c8; font-size: 12px; }
        .footer-bottom a { color: #f0dcaa; }

        @media (max-width: 900px) {
            .nav-links { display: none; }
            .mobile-menu { display: block; }
            .hero-panel { min-height: 360px; }
            .hero-photo { left: auto; min-height: 360px; }
            .hero-photo img { min-height: 0; }
            .hero-content { width: 56%; }
            h1 { font-size: clamp(36px, 5vw, 46px); }
            .flow-strip { grid-template-columns: minmax(120px, .72fr) repeat(3, minmax(0, 1fr)); gap: 8px; margin-inline: 12px; padding: 15px; }
            .flow-step { grid-template-columns: 25px 22px minmax(0,1fr); gap: 6px; }
            .flow-icon { width: 22px; height: 22px; }
            .flow-step h3 { font-size: 11px; }
            .grid-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .cta-inner { align-items: flex-start; flex-direction: column; }
            .consultation-layout { grid-template-columns: 1fr; gap: 26px; }
        }
        @media (max-width: 620px) {
            .container { width: min(100% - 32px, 1120px); }
            .nav { min-height: 64px; gap: 7px; }
            .brand { font-size: 15px; gap: 7px; }
            .brand-mark, .brand-mark svg { width: 34px; height: 34px; }
            .nav-actions { gap: 5px; }
            .nav-actions .button { min-height: 38px; padding: 8px 9px; font-size: 11px; }
            .nav-actions .button-primary { display: none; }
            .nav-actions .desktop-label { display: none; }
            .nav-actions .mobile-label { display: inline; }
            .mobile-menu summary { padding: 8px 9px; font-size: 11px; }
            .hero { padding: 14px 0 18px; }
            .hero-panel { display: flex; min-height: 0; flex-direction: column; align-items: stretch; border-radius: 14px; }
            .hero-content { order: 1; width: 100%; padding: 25px 21px 23px; }
            .hero-photo { position: relative; z-index: 0; inset: auto; order: 2; width: 100%; min-height: 0; aspect-ratio: 1.5; }
            .hero-photo img { min-height: 0; }
            .hero-photo::after { background: linear-gradient(0deg, rgba(18,60,53,.2), transparent 48%); }
            .photo-caption { right: 10px; bottom: 10px; padding: 7px 9px; font-size: 10px; }
            h1 { max-width: 450px; margin: 14px 0 12px; font-size: clamp(32px, 9vw, 42px); line-height: 1.08; }
            .hero-copy { max-width: 480px; font-size: 14px; }
            .hero-actions .button { flex: 1 1 auto; }
            .hero-actions .button { min-height: 43px; padding: 10px 12px; font-size: 12px; }
            .hero-login { font-size: 12px; }
            .flow-strip { grid-template-columns: 1fr; gap: 12px; margin: -1px 8px 0; padding: 15px 17px; border-radius: 12px; }
            .flow-intro { padding: 0 0 10px; border-right: 0; border-bottom: 1px solid rgba(18,60,53,.16); }
            .flow-intro h2 { font-size: 18px; }
            .flow-step { grid-template-columns: 25px 26px minmax(0,1fr); gap: 10px; }
            .flow-step h3 { font-size: 13px; }
            .section { padding: 56px 0; }
            .section-features { padding-top: 14px; }
            .grid-3, .two-spaces, .steps { grid-template-columns: 1fr; }
            .feature-card { padding: 20px; }
            .space-card { min-height: 0; }
            .steps { gap: 25px; }
            .step { padding-right: 0; }
            .cta-actions { width: 100%; }
            .cta-actions .button { flex: 1 1 160px; }
            .footer-top { grid-template-columns: 1fr 1fr; gap: 24px 18px; }
            .footer-brand { grid-column: 1 / -1; }
            .footer-bottom { flex-direction: column; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; animation-duration: .01ms !important; animation-iteration-count: 1 !important; }
        }
    </style>
</head>
<body>
<a class="skip-link" href="#main">Lewati ke isi utama</a>

@php
    $demo = 'https://demo.pesantren.online';
    $platformBase = filled(config('app.platform_v2_url'))
        ? rtrim((string) config('app.platform_v2_url'), '/')
        : url('/');
    $platformLogin = $platformBase.'/platform/login';
    $customerLogin = $platformBase.'/pelanggan/masuk';
    $wa = 'https://wa.me/6285572711197?text=' . rawurlencode('Assalamu’alaikum, saya ingin berkonsultasi tentang layanan digital Pesantren.online.');
@endphp

<header class="site-header">
    <div class="container nav">
        <a class="brand" href="/" aria-label="Pesantren.online, beranda">
            <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5 33V19a15 15 0 0 1 30 0v14" stroke="#B99A55" stroke-width="2.6" stroke-linecap="round"/><path d="M9 32V18.5a11 11 0 0 1 22 0V32" stroke="#B99A55" stroke-width="1.5"/><path d="M12 21.5c3.2-.9 5.8-.3 8 1.5v9c-2.2-1.8-4.8-2.4-8-1.5v-9Zm16 0c-3.2-.9-5.8-.3-8 1.5v9c2.2-1.8 4.8-2.4 8-1.5v-9Z" fill="#123C35" stroke="#123C35" stroke-width="1.2" stroke-linejoin="round"/><path d="M20 23v8.8" stroke="#B99A55" stroke-width="1.2"/></svg></span>
            <span>Pesantren<span class="brand-dot">.</span>online</span>
        </a>
        <nav class="nav-links" aria-label="Navigasi utama">
            <a href="#main">Beranda</a>
            <a href="#layanan">Layanan</a>
            <a href="{{ $demo }}" target="_blank" rel="noopener noreferrer">Demo</a>
            <a href="#kontak">Konsultasi</a>
        </nav>
        <details class="mobile-menu">
            <summary aria-label="Buka menu">Menu</summary>
            <nav aria-label="Navigasi ponsel">
                <a href="#main">Beranda</a>
                <a href="#layanan">Layanan</a>
                <a href="{{ $demo }}" target="_blank" rel="noopener noreferrer">Demo</a>
                <a href="#cara-kerja">Cara kerja</a>
                <a href="#pertanyaan">Pertanyaan</a>
                <a href="#kontak">Konsultasi</a>
            </nav>
        </details>
        <div class="nav-actions">
            <a class="button button-secondary" href="{{ $customerLogin }}" aria-label="Masuk sebagai pelanggan">Masuk Pelanggan</a>
            <a class="button button-primary" href="#form-konsultasi">Konsultasikan kebutuhan</a>
        </div>
    </div>
</header>

<main id="main">
    <section class="hero">
        <div class="container">
            <div class="hero-panel">
                <figure class="hero-photo">
                    <img src="{{ asset('images/landing/pesantren-campus.webp') }}" alt="Santri berjalan menuju ruang belajar di lingkungan pesantren" width="1536" height="1024" fetchpriority="high" decoding="async">
                    <figcaption class="photo-caption"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 20h16M6 20V9l6-4 6 4v11M9 12h.01M15 12h.01M9 16h.01M15 16h.01"/></svg>Lingkungan belajar pesantren</figcaption>
                </figure>
                <div class="hero-content">
                <span class="eyebrow">Teknologi untuk pesantren</span>
                <h1>Siapkan layanan digital pesantren secara bertahap.</h1>
                <p class="hero-copy">Ceritakan proses yang ingin dirapikan. Kami jelaskan langkah awal serta modul yang sudah tersedia dan yang masih disiapkan.</p>
                <div class="hero-actions">
                    <a class="button button-primary" href="#form-konsultasi">Konsultasikan kebutuhan <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a>
                    <a class="button button-secondary" href="{{ $demo }}" target="_blank" rel="noopener noreferrer">Lihat demo</a>
                </div>
                <p class="hero-login">Sudah menjadi operator? <a href="{{ $platformLogin }}">Masuk ke Konsol Superadmin</a></p>
                </div>
            </div>

            <aside class="flow-strip" id="langkah" aria-label="Tahapan awal penggunaan layanan">
                <div class="flow-intro"><p>Tahap awal</p><h2>3 langkah persiapan</h2></div>
                <div class="flow-step"><span class="flow-number">1</span><svg class="flow-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="7" r="3.5"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/></svg><h3>Diskusikan kebutuhan</h3></div>
                <span class="flow-arrow" aria-hidden="true">›</span>
                <div class="flow-step"><span class="flow-number">2</span><svg class="flow-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M7 3h8l4 4v14H5V3h2Z"/><path d="M14 3v5h5M8 13h8M8 17h8"/></svg><h3>Periksa kesiapan layanan</h3></div>
                <span class="flow-arrow" aria-hidden="true">›</span>
                <div class="flow-step"><span class="flow-number">3</span><svg class="flow-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.6 2.6L16.5 9"/></svg><h3>Rencanakan onboarding</h3></div>
            </aside>
        </div>
    </section>

    <section class="section section-features" id="layanan">
        <div class="container">
            <div class="section-heading">
                <span class="eyebrow">Satu ruang layanan</span>
                <h2>Rapikan pekerjaan yang paling penting dahulu.</h2>
                <p>Mulai dari layanan yang dibutuhkan. Bagian lain dapat menyusul setelah alur dan penanggung jawabnya siap.</p>
            </div>
            <div class="grid-3">
                <article class="feature-card">
                    <span class="feature-mark" aria-hidden="true"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 20h16M6 20V8l6-4 6 4v12M9 11h.01M15 11h.01M9 15h.01M15 15h.01M11 20v-3h2v3"/></svg></span>
                    <h3>Situs publik pesantren</h3>
                    <p>Setelah penyiapan selesai dan modul identitas aktif, pengelola dapat menayangkan profil publik serta halaman informasi sederhana. Fitur halaman berbasis blok, artikel, dan galeri belum tersedia. Domain khusus perlu dibahas dan diverifikasi sebelum publikasi.</p>
                </article>
                <article class="feature-card">
                    <span class="feature-mark" aria-hidden="true"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 4h8l3 3v13H5V4h3ZM8 10h8M8 14h8M8 17h5"/></svg></span>
                    <h3>Ruang kerja dan dukungan</h3>
                    <p>Admin pesantren dapat melihat identitas lembaga, membaca informasi platform, dan menghubungi tim dukungan melalui ruang kerja v2.</p>
                </article>
                <article class="feature-card">
                    <span class="feature-mark" aria-hidden="true"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5h16v12H8l-4 3V5Z"/><path d="M8 9h8M8 13h5"/></svg></span>
                    <h3>Modul operasional</h3>
                    <p>PPDB, administrasi akademik, dan Portal Orang Tua belum tersedia di fondasi v2. Status modul dijelaskan sebelum onboarding.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section section-soft">
        <div class="container">
            <div class="section-heading">
                <span class="eyebrow">Dua ruang yang berbeda</span>
                <h2>Wajah publik dan ruang kerja tidak dicampur.</h2>
                <p>Pengunjung mendapatkan informasi resmi. Pengelola masuk ke area khusus untuk mengatur layanan pesantren.</p>
            </div>
            <div class="two-spaces">
                <article class="space-card">
                    <span class="space-tag">Terbuka untuk umum</span>
                    <h3>Situs publik pesantren</h3>
                    <p>Di ruang kerja yang siap, pengelola dapat mengubah draf profil dan halaman informasi sederhana, lalu meninjau sebelum publikasi. Domain publik perlu konfigurasi DNS dan sertifikat TLS sebelum digunakan.</p>
                </article>
                <article class="space-card dark">
                    <span class="space-tag">Untuk pengelola</span>
                    <h3>Ruang kerja pesantren</h3>
                    <p>Admin yang diundang dapat melihat identitas lembaga, informasi platform, dan dukungan. Modul operasional mengikuti status ketersediaannya.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section section-warm" id="cara-kerja">
        <div class="container">
            <div class="section-heading">
                <span class="eyebrow">Cara memulai</span>
                <h2>Tidak harus beres semuanya sekaligus.</h2>
                <p>Mulai dengan percakapan yang sederhana. Kita petakan proses pesantren sebelum menentukan konfigurasi.</p>
            </div>
            <div class="steps">
                <article class="step"><h3>Ceritakan kebutuhan lembaga</h3><p>Sampaikan proses yang ingin dibantu dan siapa penanggung jawabnya.</p></article>
                <article class="step"><h3>Tinjau ketersediaan layanan</h3><p>Kami jelaskan modul yang tersedia, yang sedang disiapkan, serta kebutuhan data dan domain.</p></article>
                <article class="step"><h3>Sepakati onboarding</h3><p>Setelah kesiapan dan mandat dikonfirmasi, admin menerima undangan untuk masuk ke ruang kerja.</p></article>
            </div>
            <div class="section-action"><a class="button button-primary" href="#form-konsultasi">Konsultasikan kebutuhan</a></div>
        </div>
    </section>

    <section class="section" id="pertanyaan">
        <div class="container">
            <div class="section-heading">
                <span class="eyebrow">Pertanyaan umum</span>
                <h2>Hal yang perlu diketahui sebelum mulai.</h2>
            </div>
            <div class="faq">
                <details><summary>Apakah pesantren harus memakai semua modul?</summary><p>Tidak. Modul dapat ditinjau dan diaktifkan bertahap. Mulailah dari pekerjaan dan kemampuan tim yang paling siap.</p></details>
                <details><summary>Bagaimana jika pondok sudah memiliki website?</summary><p>Ceritakan pengelolaan dan domain yang digunakan. Cara melanjutkan atau menghubungkan layanan akan dibahas berdasarkan kondisi situs saat ini.</p></details>
                <details><summary>Apakah kami harus memahami DNS dan konfigurasi server?</summary><p>Anda tidak perlu mempelajari istilah teknis sebelum berdiskusi. Kami akan menjelaskan langkah yang diperlukan untuk kondisi pesantren Anda.</p></details>
                <details><summary>Bagaimana mengetahui biaya dan dukungan yang tersedia?</summary><p>Hubungi tim Pesantren.online untuk membahas kebutuhan, model layanan, dukungan, dan biaya yang berlaku sebelum memutuskan.</p></details>
            </div>
        </div>
    </section>

    <section class="final-cta" id="kontak">
        <div class="container consultation-layout">
            <div class="consultation-copy">
                <h2>Mulai dari satu kebutuhan yang ingin diringankan.</h2>
                <p>Ceritakan kebutuhan pesantren secara singkat. Pesantren.online akan menindaklanjuti melalui WhatsApp.</p>
                <p class="consultation-privacy">Isi formulir ini tidak disimpan di situs. Jangan sertakan data santri atau informasi rahasia.</p>
                <p class="consultation-privacy">Pesan baru terkirim setelah Anda menekan tombol Kirim di WhatsApp.</p>
            </div>
            <div class="consultation-card" id="form-konsultasi" role="form" aria-labelledby="consultation-title">
                <h3 id="consultation-title">Formulir konsultasi</h3>
                <div class="consultation-fields">
                    <div class="consultation-field">
                        <label for="consultation-organization">Nama pesantren atau lembaga</label>
                        <input id="consultation-organization" name="organization" type="text" maxlength="120" autocomplete="organization" required>
                    </div>
                    <div class="consultation-field">
                        <label for="consultation-topic">Kebutuhan yang ingin dibahas</label>
                        <select id="consultation-topic" name="topic" required>
                            <option value="">Pilih kebutuhan</option>
                            <option value="Profil dan situs lembaga">Profil dan situs lembaga</option>
                            <option value="Kesiapan memulai dan akun">Kesiapan memulai dan akun</option>
                            <option value="Kebutuhan pengelolaan pesantren">Kebutuhan pengelolaan pesantren</option>
                            <option value="Pertanyaan lain">Pertanyaan lain</option>
                        </select>
                    </div>
                    <div class="consultation-field">
                        <label for="consultation-details">Keterangan singkat <span>(opsional)</span></label>
                        <textarea id="consultation-details" name="details" maxlength="600" aria-describedby="consultation-hint"></textarea>
                        <p class="consultation-hint" id="consultation-hint">Jangan masukkan nama, nomor induk, atau data pribadi santri.</p>
                    </div>
                </div>
                <div class="consultation-actions">
                    <button class="button button-primary" type="button" id="consultation-submit">Siapkan pesan WhatsApp</button>
                    <p class="consultation-status" id="consultation-status" aria-live="polite"></p>
                    <a class="consultation-fallback" id="consultation-fallback" href="{{ $wa }}" target="_blank" rel="noopener noreferrer" hidden>Buka WhatsApp jika tab tidak terbuka</a>
                    <p class="consultation-hint">WhatsApp akan menampilkan draf pesan untuk Anda periksa sebelum dikirim.</p>
                </div>
            </div>
        </div>
    </section>
</main>

<footer>
    <div class="container">
        <div class="footer-top">
            <div class="footer-brand">
                <a class="brand" href="/" aria-label="Pesantren.online, beranda"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5 33V19a15 15 0 0 1 30 0v14" stroke="#B99A55" stroke-width="2.6" stroke-linecap="round"/><path d="M9 32V18.5a11 11 0 0 1 22 0V32" stroke="#B99A55" stroke-width="1.5"/><path d="M12 21.5c3.2-.9 5.8-.3 8 1.5v9c-2.2-1.8-4.8-2.4-8-1.5v-9Zm16 0c-3.2-.9-5.8-.3-8 1.5v9c2.2-1.8 4.8-2.4 8-1.5v-9Z" fill="#123C35" stroke="#123C35" stroke-width="1.2" stroke-linejoin="round"/><path d="M20 23v8.8" stroke="#B99A55" stroke-width="1.2"/></svg></span><span>Pesantren<span class="brand-dot">.</span>online</span></a>
                <p>Teknologi untuk membantu pesantren mengelola layanan digital dengan langkah yang sesuai kebutuhan.</p>
            </div>
            <div class="footer-col"><h3>Produk</h3><a href="#layanan">Layanan</a><a href="#cara-kerja">Cara kerja</a><a href="{{ $demo }}" target="_blank" rel="noopener noreferrer">Demo</a><a href="{{ $platformLogin }}">Konsol Superadmin</a></div>
            <div class="footer-col"><h3>Informasi</h3><a href="/kontak">Kontak</a><a href="{{ route('legal.privacy') }}">Kebijakan privasi</a><a href="{{ route('legal.terms') }}">Syarat layanan</a><a href="{{ route('legal.disclaimer') }}">Disclaimer</a></div>
        </div>
        <div class="footer-bottom">
            <span>Pesantren.online &copy; {{ date('Y') }} <a href="https://brontolano.com" target="_blank" rel="noopener noreferrer">PT Rojo Bronto Lano</a></span>
            <span>Assalamu'alaikum warahmatullah</span>
        </div>
    </div>
</footer>
<script src="/js/consultation-handoff.js" defer></script>
</body>
</html>
