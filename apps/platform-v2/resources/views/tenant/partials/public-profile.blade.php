<main class="site-main">
    <section class="site-hero" aria-labelledby="site-title">
        <div class="site-hero__pattern" aria-hidden="true"></div>
        <div class="site-container site-hero__content">
            @if($logoUrl)<img class="site-logo" src="{{ $logoUrl }}" alt="Logo {{ $profile['public_name'] ?? $organization->name }}">@else<span class="site-mark" aria-hidden="true"><x-pesantren-ui::icon name="mosque" size="lg" /></span>@endif
            <p class="site-kicker">Profil resmi pesantren</p>
            <h1 id="site-title">{{ $profile['public_name'] ?? $organization->name }}</h1>
            @if(!empty($profile['description']))<p class="site-description">{{ $profile['description'] }}</p>@endif
        </div>
    </section>
    <section class="site-container site-details" aria-label="Informasi pesantren">
        @if(!empty($profile['address']))<article class="site-card"><span class="site-card__label">Alamat</span><p>{{ $profile['address'] }}</p></article>@endif
        @if(!empty($profile['email']))<article class="site-card"><span class="site-card__label">Email</span><p><a href="mailto:{{ $profile['email'] }}">{{ $profile['email'] }}</a></p></article>@endif
        @if(!empty($profile['phone']))<article class="site-card"><span class="site-card__label">Telepon</span><p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $profile['phone']) }}">{{ $profile['phone'] }}</a></p></article>@endif
    </section>
    @if(!empty($pages))<nav class="site-container site-page-nav" aria-label="Halaman situs"><strong>Halaman pesantren</strong><div>@foreach($pages as $navigationPage)<a href="{{ $navigationPage['url'] }}">{{ $navigationPage['title'] }}</a>@endforeach</div></nav>@endif
    @if(!empty($profile['links']))
        <section class="site-container site-links"><h2>Temukan kami</h2><div>@foreach($profile['links'] as $link)<a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer">{{ $link['label'] }} <span aria-hidden="true">↗</span></a>@endforeach</div></section>
    @endif
    <footer class="site-footer"><div class="site-container">{{ $profile['public_name'] ?? $organization->name }} <span>·</span> Situs resmi pesantren</div></footer>
</main>
