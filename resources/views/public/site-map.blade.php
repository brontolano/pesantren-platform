<!doctype html>
<html lang="id">
<head>
    @include('partials.favicon')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Peta Situs · pesantren.online</title>
    <meta name="description" content="Peta halaman website resmi pesantren.online, termasuk layanan, informasi, artikel, dan katalog roadmap modul.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ route('public.site-map') }}">
    @include('partials.public-structured-data', ['name' => 'Peta Situs · pesantren.online', 'description' => 'Peta halaman website resmi pesantren.online.', 'url' => route('public.site-map')])
    @vite(['resources/css/public-home.css'])
    <style>
        .site-map-page{width:min(1120px,calc(100% - 32px));margin:auto;padding:clamp(54px,8vw,104px) 0 80px}
        .site-map-hero{max-width:780px;margin-bottom:42px}
        .site-map-hero h1{margin:16px 0;font:700 clamp(2.6rem,7vw,5rem)/1 var(--display);letter-spacing:-.05em}
        .site-map-hero p:not(.site-map-kicker){max-width:680px;color:var(--muted);font-size:1.05rem}
        .site-map-kicker{color:var(--gold);font-size:.78rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
        .site-map-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
        .site-map-group{padding:24px;background:#fff;border:1px solid var(--line);border-radius:18px;box-shadow:0 12px 35px rgba(16,42,34,.04)}
        .site-map-group h2{margin:0 0 14px;font:700 1.35rem/1.2 var(--display)}
        .site-map-group-intro{margin:-6px 0 12px;color:var(--muted);font-size:.88rem}
        .site-map-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px 12px;margin:0;padding:0;list-style:none}
        .site-map-list a{display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:44px;padding:8px 2px;border-bottom:1px solid var(--line);color:var(--ink);font-size:.92rem;text-decoration:none}
        .site-map-list a:hover,.site-map-list a:focus-visible{color:var(--emerald);text-decoration:underline;text-underline-offset:3px}
        .site-map-list a:focus-visible{outline:2px solid var(--emerald);outline-offset:2px}
        .site-map-note{flex:0 0 auto;color:var(--muted);font-size:.69rem;text-align:right}
        @media(max-width:760px){.site-map-page{padding-top:48px}.site-map-grid{grid-template-columns:1fr}.site-map-group{padding:20px}.site-map-list{grid-template-columns:1fr}}
    </style>
</head>
<body class="site-public">
    <a class="skip-link" href="#main">Lewati ke isi utama</a>
    @include('partials.public-header')
    <main id="main" class="site-map-page" tabindex="-1">
        <header class="site-map-hero">
            <p class="site-map-kicker">Website resmi</p>
            <h1>Peta situs</h1>
            <p>Temukan halaman pesantren.online berdasarkan topiknya. Katalog modul menunjukkan roadmap yang masih perlu divalidasi.</p>
        </header>
        <div class="site-map-grid" aria-label="Peta halaman website resmi">
            @foreach ($groups as $group)
                <section class="site-map-group" aria-labelledby="site-map-group-{{ $loop->index }}">
                    <h2 id="site-map-group-{{ $loop->index }}">{{ $group['label'] }}</h2>
                    @if ($group['label'] === 'Katalog modul · roadmap')
                        <p class="site-map-group-intro">Contoh arah pengembangan, bukan pernyataan modul siap digunakan.</p>
                    @endif
                    <ul class="site-map-list">
                        @foreach ($group['items'] as $item)
                            <li>
                                <a href="{{ $item['href'] }}">
                                    <span>{{ $item['label'] }}</span>
                                    @if (! empty($item['note']))
                                        <span class="site-map-note">{{ $item['note'] }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </main>
    @include('partials.public-footer')
</body>
</html>
