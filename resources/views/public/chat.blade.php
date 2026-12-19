<!doctype html>
<html lang="id">
<head>
    @include('partials.favicon')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chat AI | pesantren.online</title>
    <meta name="description" content="Tanyakan layanan, modul, atau konsultasi melalui chat AI pesantren.online.">
    <meta name="robots" content="{{ config('ai.central_chat.enabled', false) ? 'index, follow' : 'noindex, nofollow' }}">
    <link rel="canonical" href="{{ route('public.chat.central.full') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ route('public.chat.central.full') }}">
    <meta property="og:title" content="Chat AI | pesantren.online">
    <meta property="og:description" content="Tanyakan layanan, modul, atau konsultasi melalui chat AI pesantren.online.">
    <meta property="og:image" content="{{ asset('images/landing/hero-workspace-social.jpg') }}">
    @include('partials.public-structured-data', ['name' => 'Chat AI · pesantren.online', 'description' => 'Tanyakan layanan, modul, atau konsultasi melalui chat AI pesantren.online.', 'url' => route('public.chat.central.full')])
    @vite(['resources/css/public-home.css'])
    <style>
        .central-chat-page{width:min(900px,calc(100% - 32px));margin:0 auto;padding:4rem 0 5rem}
        .central-chat-page header{margin-bottom:1.5rem}
        .central-chat-page h1{margin:.35rem 0 .75rem;font-size:clamp(2rem,5vw,3.4rem);line-height:1.05}
        .central-chat-page .lead{max-width:680px;color:#52665e;line-height:1.65}
        .central-chat-page .central-chat{margin-top:2rem}
        .central-chat-full-note{margin-top:1rem;color:#52665e;font-size:.85rem}
        .central-chat-full-note a{color:#087653;font-weight:700}
    </style>
</head>
<body>
    <a class="skip-link" href="#main">Lewati ke isi utama</a>
    @include('partials.public-header', ['renderCentralChat' => false])
    <main id="main" class="central-chat-page" tabindex="-1">
        <header>
            <p class="eyebrow">Layanan pelanggan pesantren.online</p>
            <h1>Live Chat AI</h1>
            <p class="lead">Tanyakan manfaat platform, rekomendasi modul, atau langkah pendaftaran. Percakapan tetap tersimpan saat Anda berpindah dari bubble chat ke halaman penuh.</p>
        </header>
        @if (config('ai.central_chat.enabled', false))
            @include('partials.central-chat', ['centralChatFullPage' => true])
        @else
            <p class="notice" role="status">Live Chat AI sedang disiapkan. Silakan gunakan halaman <a href="{{ route('public.contact') }}">kontak</a> untuk menghubungi tim pesantren.online.</p>
        @endif
        <p class="central-chat-full-note">Jangan kirim data santri, kata sandi, atau rahasia lembaga melalui chat.</p>
    </main>
    @include('partials.public-footer')
</body>
</html>
