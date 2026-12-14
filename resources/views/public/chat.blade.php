<!doctype html>
<html lang="id">
<head>
    @include('partials.favicon')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Live Chat AI — Pesantren.online</title>
    <meta name="description" content="Tanya tentang layanan dan ruang kerja Pesantren.online melalui Live Chat AI.">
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
            <p class="eyebrow">Customer Service Pesantren.online</p>
            <h1>Live Chat AI</h1>
            <p class="lead">Tanyakan manfaat platform, rekomendasi modul, atau langkah pendaftaran. Percakapan tetap tersimpan saat Anda berpindah dari bubble chat ke halaman penuh.</p>
        </header>
        @if (config('ai.central_chat.enabled', false))
            @include('partials.central-chat', ['centralChatFullPage' => true])
        @else
            <p class="notice" role="status">Live Chat AI sedang disiapkan. Silakan gunakan halaman <a href="{{ route('public.contact') }}">kontak</a> untuk menghubungi tim Pesantren.online.</p>
        @endif
        <p class="central-chat-full-note">Jangan kirim data santri, kata sandi, atau rahasia lembaga melalui chat.</p>
    </main>
    @include('partials.public-footer')
</body>
</html>
