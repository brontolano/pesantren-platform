<!doctype html>
<html lang="id">
<head>
    @include('partials.favicon')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panduan brand — pesantren.online</title>
    @vite(['resources/css/public-home.css'])
    @php
        $moduleManifestPath = public_path('assets/brand/icons/modules/manifest.json');
        $moduleManifest = is_file($moduleManifestPath)
            ? (json_decode(file_get_contents($moduleManifestPath), true) ?: [])
            : [];
        $moduleMascots = collect($moduleManifest)
            ->filter(fn (array $item): bool => ! empty($item['key'])
                && is_file(public_path('assets/brand/icons/modules/'.$item['key'].'.png')))
            ->values();

        $iconManifestPath = public_path('assets/brand/icons/300/manifest.json');
        $iconManifest = is_file($iconManifestPath)
            ? (json_decode(file_get_contents($iconManifestPath), true) ?: [])
            : [];
        $catalogNames = [];
        $catalogPath = public_path('assets/brand/icons/300/katalog.csv');
        if (is_file($catalogPath) && ($catalogHandle = fopen($catalogPath, 'rb')) !== false) {
            $headers = fgetcsv($catalogHandle);
            while (($row = fgetcsv($catalogHandle)) !== false) {
                if (! is_array($headers) || count($headers) !== count($row)) {
                    continue;
                }

                $catalogItem = array_combine($headers, $row);
                $catalogKey = $catalogItem['png_256'] ?? null;
                if ($catalogKey) {
                    $catalogNames[$catalogKey] = $catalogItem['nama'] ?? $catalogKey;
                }
            }
            fclose($catalogHandle);
        }

        $themeLabels = [
            'ruang-pesantren' => 'Ruang pesantren',
            'platform-tenant' => 'Platform dan tenant',
            'operasional-layanan' => 'Operasional dan layanan',
            'komunitas-komunikasi' => 'Komunitas dan komunikasi',
            'akademik-tahfiz' => 'Akademik dan tahfiz',
            'kehidupan-asrama' => 'Kehidupan asrama',
        ];
        $themeIcons = collect($iconManifest['icons'] ?? [])
            ->filter(fn (array $icon): bool => ! empty($icon['theme']) && ! empty($icon['slug']))
            ->groupBy('theme')
            ->map(fn ($icons) => $icons->take(6));
    @endphp
</head>
<body class="site-public">
@include('partials.public-header')
<main class="brand-page"><article class="brand-document brand-document--full">
    <header class="brand-hero">
        <p class="brand-eyebrow">Identitas pesantren.online</p>
        <h1>Panduan brand untuk komunikasi yang utuh.</h1>
        <p>Logo, warna, maskot, ikon, dan suara brand dalam satu rujukan. Jelas untuk dipakai tim produk, desain, konten, dan mitra.</p>
        <nav class="brand-toc" aria-label="Daftar isi panduan brand">
            <a href="#logo">Logo</a><a href="#warna">Warna</a><a href="#maskot">Maskot</a><a href="#ikon">Ikon</a><a href="#panduan">Dokumen</a>
        </nav>
    </header>
    <section class="brand-section" id="logo">
    <p class="brand-section-number">01 / Identitas utama</p>
    <h2>Logo</h2>
    <div class="grid">
        <div class="card"><div class="logo-card light"><img src="{{ asset('assets/brand/pesantren-online-logo-primary.png') }}" alt="Logo utama pesantren.online"></div><p>Logo utama untuk latar terang.</p></div>
        <div class="card"><div class="logo-card"><img src="{{ asset('assets/brand/pesantren-online-logo-reverse.png') }}" alt="Logo reverse pesantren.online"></div><p>Logo reverse untuk latar gelap.</p></div>
        <div class="card"><div class="logo-card light"><img src="{{ asset('assets/brand/pesantren-online-logo-mono-black.png') }}" alt="Logo monokrom pesantren.online"></div><p>Logo monokrom untuk cetak satu warna.</p></div>
    </div>
    <h2>Aturan penggunaan</h2>
    <ul><li>Jaga clear space minimal setinggi titik pada “.Online”.</li><li>Ukuran minimum logo horizontal digital: 160 px.</li><li>Jangan stretch, rotate, recolor, outline, glow, crop, atau menggambar ulang logo.</li></ul>
    </section>
    <section class="brand-section" id="warna">
    <p class="brand-section-number">02 / Sistem visual</p>
    <h2>Palet warna</h2>
    <div class="grid">@foreach ([['Emerald','#087A58'],['Deep Teal','#064C4A'],['Knowledge Gold','#D9A52E'],['Soft Gold','#F3D98B'],['Warm Ivory','#FFF9EF'],['Ink Navy','#102B3A'],['Sky Teal','#48C8B0'],['Mist','#E8F3EF']] as [$name, $hex])<div class="card"><div class="swatch" style="background:{{ $hex }}"></div><strong>{{ $name }}</strong><code>{{ $hex }}</code></div>@endforeach</div>
    <h2>Tipografi dan suara</h2>
    <p><strong>Plus Jakarta Sans</strong> untuk UI dan heading. <strong>Noto Sans</strong> untuk teks panjang. Tulis dalam bahasa Indonesia yang jelas, hangat, tenang, dan membantu.</p>
    </section>
    <section class="brand-section" id="maskot">
    <p class="brand-section-number">03 / Karakter produk</p>
    <h2>Maskot modul</h2>
    <p>Maskot resmi dipakai sebelum dokumentasi icon. Key harus mengikuti registry modul.</p>
    <div class="module-mascot-grid module-mascot-grid--featured">
        @foreach ([
            ['key' => 'khadim', 'label' => 'Maskot utama'],
            ['key' => 'core', 'label' => 'Core'],
            ['key' => 'akademik', 'label' => 'Akademik'],
            ['key' => 'kesantrian', 'label' => 'Kesantrian'],
            ['key' => 'keuangan', 'label' => 'Keuangan'],
            ['key' => 'ai', 'label' => 'AI'],
        ] as $mascot)
            <figure class="module-mascot-card">
                <div class="module-mascot-art">
                    <img src="{{ asset('assets/brand/mascot-'.$mascot['key'].'.png') }}" alt="Maskot {{ $mascot['label'] }}" loading="lazy">
                </div>
                <figcaption>
                    <h4>{{ $mascot['label'] }}</h4>
                    <code>{{ $mascot['key'] }}</code>
                </figcaption>
            </figure>
        @endforeach
    </div>

    </section>
    <section class="brand-section" id="ikon">
    <p class="brand-section-number">04 / Sistem ikon</p>
    <h2>Asset siap reuse</h2>
    <p>Aset produksi tersedia sebagai PNG dengan nama dan jalur yang stabil. Gunakan manifest atau katalog saat memilih ikon agar label dan tema tetap konsisten.</p>
    <h3>Paket ikon tematik</h3>
    <p>Paket ini memuat 300 ikon dalam enam tema. Contoh berikut memakai file PNG produksi dari katalog canonical.</p>
    <div class="icon-theme-list">
        @foreach ($themeLabels as $themeKey => $themeLabel)
            @php
                $icons = $themeIcons->get($themeKey, collect());
            @endphp
            @if ($icons->isNotEmpty())
                <section class="icon-theme" aria-labelledby="icon-theme-{{ $themeKey }}">
                    <div class="icon-theme-heading">
                        <div>
                            <p class="icon-theme-kicker">Tema ikon</p>
                            <h3 id="icon-theme-{{ $themeKey }}">{{ $themeLabel }}</h3>
                        </div>
                        <span>{{ $icons->count() }} contoh dari 50 ikon</span>
                    </div>
                    <div class="icon-grid">
                        @foreach ($icons as $icon)
                            @php
                                $iconPath = 'assets/brand/icons/300/png/256/'.$icon['theme'].'/'.$icon['slug'].'.png';
                                $catalogKey = 'png/256/'.$icon['theme'].'/'.$icon['slug'].'.png';
                                $catalogName = $catalogNames[$catalogKey] ?? ucwords(str_replace('-', ' ', $icon['slug']));
                            @endphp
                            <figure class="icon-tile">
                                <div class="icon-tile-art">
                                    <img src="{{ asset($iconPath) }}" alt="{{ $catalogName }}" loading="lazy">
                                </div>
                                <figcaption>
                                    <h4>{{ $catalogName }}</h4>
                                    <code>{{ $icon['slug'] }}</code>
                                    <a href="{{ asset($iconPath) }}" target="_blank" rel="noopener">Lihat PNG</a>
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach
    </div>
    <div class="icon-downloads">
        <a href="{{ asset('assets/brand/icons/300/manifest.json') }}" target="_blank" rel="noopener">Buka manifest JSON</a>
        <a href="{{ asset('assets/brand/icons/300/katalog.csv') }}" target="_blank" rel="noopener">Buka katalog CSV</a>
    </div>
    </section>

    <section class="brand-section" id="panduan">
    <p class="brand-section-number">05 / Dokumentasi lengkap</p>
    <h2>Dokumen panduan</h2>
    <div class="brand-docs-grid">
        <a class="brand-doc-card" href="{{ asset('docs/brand/BRAND_GUIDELINES.md') }}"><strong>Brand Guidelines</strong><span>Logo, warna, tipografi, suara brand, dan penerapan digital.</span></a>
        <a class="brand-doc-card" href="{{ asset('docs/brand/BRAND-ICON-SYSTEM.md') }}"><strong>Icon System</strong><span>Aturan SVG, PNG, aksesibilitas, dan reuse icon.</span></a>
        <a class="brand-doc-card" href="{{ asset('docs/brand/BRAND-MODULE-MASCOTS.md') }}"><strong>Module Mascots</strong><span>Pemetaan key, format, dan aturan maskot modul.</span></a>
        <a class="brand-doc-card" href="{{ asset('docs/brand/BRAND_PORTAL.md') }}"><strong>Brand Portal</strong><span>Peta asset dan checklist handoff.</span></a>
    </div>
    </section>

    <section class="brand-section" id="tabler">
    <h2>Tabler Icons</h2>
    <p>Gunakan <a href="https://github.com/tabler/tabler-icons" rel="noreferrer">Tabler Icons</a> untuk ikon UI umum. Paket ini berlisensi MIT dan di-load melalui `@tabler/icons-webfont`; gunakan class <code>ti ti-*</code> agar ikon konsisten, ringan, dan mudah dipakai ulang.</p>
    <div class="brand-tabler-demo"><i class="ti ti-school brand-tabler-icon" aria-hidden="true"></i><i class="ti ti-book brand-tabler-icon" aria-hidden="true"></i><i class="ti ti-message brand-tabler-icon" aria-hidden="true"></i><code>&lt;i class=&quot;ti ti-school&quot;&gt;&lt;/i&gt;</code></div>
    <h3>Preview</h3>
    <p>Preview disimpan di asset lokal agar dokumentasi tetap dapat dibaca tanpa mengambil gambar dari GitHub.</p>
    <div class="brand-tabler-previews">
        <figure class="card"><figcaption><strong>Outline version</strong> (5525 icons)</figcaption><img src="{{ asset('assets/brand/tabler/icons-outline.png') }}" alt="Preview Tabler Icons outline" loading="lazy"></figure>
        <figure class="card"><figcaption><strong>Filled version</strong> (1373 icons)</figcaption><img src="{{ asset('assets/brand/tabler/icons-filled.png') }}" alt="Preview Tabler Icons filled" loading="lazy"></figure>
    </div>
    </section>
</article></main>
@include('partials.public-footer')
</body>
</html>
