<footer class="site-footer landing-footer" id="kontak">
    <div class="landing-footer-main">
        <div class="landing-footer-brand">
            <a class="landing-footer-logo" href="{{ route('home') }}" aria-label="pesantren.online, kembali ke beranda">
                <img src="{{ asset('assets/brand/pesantren-online-icon-192.png') }}" alt="" aria-hidden="true" width="44" height="44" loading="lazy">
                <span class="landing-footer-wordmark" aria-hidden="true">pesantren.online</span>
            </a>
            <p class="landing-footer-tagline">Platform dan pendamping digital untuk pesantren serta lembaga Islam dan sosial.</p>
            <p class="landing-footer-contact"><a href="mailto:admin@brontolano.com">admin@brontolano.com</a></p>
        </div>
        <div class="landing-footer-columns">
            <nav class="landing-footer-nav" aria-label="Navigasi platform">
                <a href="{{ route('public.platform.explore') }}">Platform</a>
                <a href="{{ route('public.security') }}">Keamanan &amp; privasi</a>
                <a href="{{ route('public.register') }}">Konsultasikan kebutuhan</a>
                <a href="{{ route('login') }}">Masuk pengelola</a>
            </nav>
            <nav class="landing-footer-nav" aria-label="Navigasi footer">
                <a href="{{ route('public.about') }}">Tentang</a>
                <a href="{{ route('public.blog.index') }}">Blog</a>
                <a href="{{ route('public.contact') }}">Hubungi kami</a>
                <a href="{{ route('brand.guidelines') }}">Panduan brand</a>
            </nav>
        </div>
        <div class="landing-footer-social" aria-label="Media sosial">
            <a class="social-link" href="https://www.instagram.com/pesantren.online/" target="_blank" rel="noreferrer" aria-label="Instagram"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" class="social-dot"/></svg></a>
            <a class="social-link" href="https://www.linkedin.com/company/pesantren-online/" target="_blank" rel="noreferrer" aria-label="LinkedIn"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9v9M6 6.5v.01M10 18v-5a3 3 0 0 1 6 0v5M10 9v9"/></svg></a>
        </div>
    </div>
    <div class="landing-footer-bottom">
        <small>© {{ date('Y') }} pesantren.online. Semua hak dilindungi.</small>
        <nav class="landing-footer-legal" aria-label="Tautan legal">
            <a href="{{ route('legal.terms') }}">Ketentuan</a>
            <a href="{{ route('legal.privacy') }}">Privasi</a>
            <a href="{{ route('legal.cookies') }}">Cookie</a>
        </nav>
    </div>
</footer>
