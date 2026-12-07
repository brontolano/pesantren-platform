<header class="public-header">
    <div class="public-header-inner">
        <a class="public-brand" href="{{ route('home') }}" aria-label="Pesantren.Online, kembali ke beranda">
            <img src="{{ asset('assets/brand/pesantren-online-logo-primary.png') }}" alt="Pesantren.Online" width="180" height="auto">
        </a>
        <nav class="public-header-nav" aria-label="Navigasi utama">
            <a href="{{ route('home') }}#tentang">Tentang</a>
            <a href="{{ route('public.platform.explore') }}">Platform</a>
            <a href="{{ route('public.blog.index') }}">Blog</a>
            <a href="{{ route('public.contact') }}">Kontak</a>
        </nav>
        <a class="public-header-login" href="{{ route('login') }}">Masuk</a>
        <a class="public-header-cta" href="{{ route('public.register') }}">Daftarkan lembaga <span aria-hidden="true">↗</span></a>
    </div>
</header>
