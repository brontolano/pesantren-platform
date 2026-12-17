<header class="public-header">
    <div class="public-header-inner">
        <a class="public-brand" href="{{ route('home') }}" aria-label="pesantren.online, kembali ke beranda">
            <img src="{{ asset('assets/brand/pesantren-online-logo-primary.png') }}" alt="pesantren.online" width="180" height="auto">
        </a>
        <nav class="public-header-nav" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Beranda</a>
            <a href="{{ route('public.about') }}" @if (request()->routeIs('public.about')) aria-current="page" @endif>Tentang</a>
            <a href="{{ route('public.platform.explore') }}" @if (request()->routeIs('public.platform.explore', 'public.module.*')) aria-current="page" @endif>Platform</a>
            <a href="{{ route('public.blog.index') }}" @if (request()->routeIs('public.blog.index', 'public.blog.show')) aria-current="page" @endif>Blog</a>
            <a href="{{ route('public.contact') }}" @if (request()->routeIs('public.contact')) aria-current="page" @endif>Kontak</a>
        </nav>
        <a class="public-header-login" href="{{ route('login') }}">Masuk</a>
        <a class="public-header-cta" href="{{ route('public.register') }}">Konsultasikan kebutuhan <span aria-hidden="true">↗</span></a>
    </div>
</header>
@include('partials.central-chat', ['renderCentralChat' => $renderCentralChat ?? true])
