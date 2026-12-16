@php
    $preloadImages = [
        asset('images/landing/00-image-map.png'),
        asset('assets/brand/pesantren-online-logo-primary.png'),
    ];
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="pesantren.online membantu pesantren dan lembaga Islam serta sosial menata pekerjaan, mengelola layanan, dan mengembangkan sistem digital.">
    <meta name="theme-color" content="#102d26">
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:title" content="pesantren.online · Pendamping digitalisasi pesantren">
    <meta property="og:description" content="Pendamping digital untuk pesantren dan lembaga Islam serta sosial yang terus bertumbuh.">
    <meta property="og:image" content="{{ asset('assets/landing/hero-product.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('assets/brand/pesantren-online-icon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/brand/pesantren-online-icon.png') }}">
    <title>pesantren.online · Pendamping digitalisasi pesantren</title>
    @include('partials.public-structured-data', ['name' => 'pesantren.online · Pendamping digitalisasi pesantren', 'description' => 'Pendamping digital untuk pesantren dan lembaga Islam serta sosial yang terus bertumbuh.', 'url' => url('/')])
    @vite(['resources/css/app.css', 'resources/css/public-home.css', 'resources/js/public-home.js'])
</head>
<body class="site-home">
<a class="skip-link" href="#konten">Lewati ke isi utama</a>
<div class="site-loader" role="status" aria-label="Memuat Pesantren.online" data-preload-images="{{ json_encode($preloadImages, JSON_HEX_APOS | JSON_HEX_QUOT) }}">
    <div class="site-loader-content">
        <img src="{{ asset('assets/brand/pesantren-online-icon.png') }}" alt="Pesantren.online" width="256" height="256">
        <div class="site-loader-progress" aria-hidden="true"><span></span></div>
        <span class="sr-only">Memuat ruang kerja…</span>
    </div>
</div>
<main id="konten" class="full-map-page" tabindex="-1">
<section class="full-building-map landing-hero" id="peta-ruang" aria-labelledby="building-map-title">
    <h1 id="building-map-title" class="sr-only">Ruang kerja digital pesantren.online</h1>
    <div class="full-map-viewport" aria-label="Ruang kerja digital pesantren.online">
        <img class="full-map-art full-map-video full-map-image-map" src="{{ asset('images/landing/00-image-map.png') }}" alt="Ilustrasi ruang kerja digital pesantren.online">
        <div class="landing-hero-content">
            <p class="eyebrow">Platform pesantren.online</p>
            <p class="hero-status"><i class="ti ti-route" aria-hidden="true"></i> Bertumbuh sesuai kesiapan</p>
            <h2>Pesantren<br><em>lebih terfokus.</em></h2>
            <p>Pendamping digital untuk menata pekerjaan, mengelola layanan, dan bertumbuh sesuai kebutuhan lembaga.</p>
            <a class="button button-dark module-transition-link" href="{{ route('public.register') }}">Konsultasikan kebutuhan <span aria-hidden="true"><i class="ti ti-arrow-up-right"></i></span></a>
        </div>
    </div>
</section>
<section class="landing-start" id="cara-kerja" aria-labelledby="start-title">
    <div class="landing-start-heading">
        <div>
            <p class="eyebrow">CARA MEMULAI</p>
            <h2 id="start-title">Mulai dari yang <em>paling penting.</em></h2>
        </div>
        <p>Pesantren.online membantu pesantren dan lembaga Islam serta sosial bergerak bertahap, dari kebutuhan yang paling penting menuju sistem kerja yang lebih tertata.</p>
    </div>
    <div class="landing-start-steps">
        <article class="landing-start-step">
            <span><i class="ti ti-map" aria-hidden="true"></i> 01</span>
            <h3>Petakan kebutuhan</h3>
            <p>Tentukan pekerjaan lembaga yang paling perlu dibuat lebih fokus dan teratur.</p>
        </article>
        <article class="landing-start-step">
            <span><i class="ti ti-layout-grid" aria-hidden="true"></i> 02</span>
            <h3>Pilih ruang kerja</h3>
            <p>Gunakan modul yang sesuai untuk menyederhanakan operasional dan menyatukan tim.</p>
        </article>
        <article class="landing-start-step">
            <span><i class="ti ti-trending-up" aria-hidden="true"></i> 03</span>
            <h3>Tumbuh bersama</h3>
            <p>Perluas penggunaan platform saat kebiasaan kerja dan kebutuhan lembaga berkembang.</p>
        </article>
    </div>
</section>
<section class="landing-story" id="tentang" aria-labelledby="story-title">
    <div class="landing-story-media">
        <video controls preload="none" playsinline poster="{{ asset('images/landing/cover-video.jpg') }}" aria-describedby="landing-video-summary">
            <source src="{{ asset('images/landing/Introduction Pesantren Online.mp4') }}" type="video/mp4">
            Browser Anda tidak mendukung pemutaran video.
        </video>
        <p id="landing-video-summary" class="sr-only">Video pengantar memperkenalkan pesantren.online sebagai pendamping digital untuk lembaga. Pesantren dapat mulai dengan memahami kebutuhan, menyiapkan situs publik dan ruang kerja pengelola, lalu menambahkan modul secara bertahap sesuai kesiapan.</p>
        <details class="landing-video-alternative">
            <summary>Baca ringkasan video</summary>
            <p>Pesantren.online mendampingi lembaga memahami kebutuhan, menyiapkan situs publik dan ruang kerja pengelola, kemudian menambahkan kemampuan sesuai kesiapan lembaga. Video ini adalah pengantar produk; status modul dan kesiapan penggunaan perlu dibahas melalui konsultasi.</p>
        </details>
    </div>
    <div class="landing-story-heading">
        <p class="eyebrow">PENDAMPING DIGITAL LEMBAGA</p>
        <h2 id="story-title">Mulai dari pekerjaan yang <em>paling penting.</em></h2>
        <p>Pesantren.online membantu lembaga memilih ruang kerja, mengatur akses, mengelola layanan, dan mengembangkan modul sesuai tahap pertumbuhan.</p>
    </div>
</section>

<section class="landing-module" id="modul" aria-labelledby="module-title">
    <div class="landing-module-heading">
        <p class="eyebrow">UNTUK SIAPA</p>
        <h2 id="module-title">Berangkat dari konteks <em>lembaga.</em></h2>
        <p>Pesantren menjadi fokus utama. Lembaga lain dengan kebutuhan serupa dapat memetakan pekerjaan bersama tim sebelum menentukan ruang kerja yang sesuai.</p>
    </div>
    @php
        $landingGroups = [
            ['label' => 'Pesantren', 'slug' => 'pesantren', 'icon' => 'pesantren.png'],
            ['label' => 'Madrasah & Sekolah', 'slug' => 'madrasah-sekolah', 'icon' => 'madrasah-sekolah.png'],
            ['label' => 'Yayasan & LAZIS', 'slug' => 'yayasan-lazis', 'icon' => 'yayasan-lazis.png'],
            ['label' => 'Majelis Taklim & Komunitas', 'slug' => 'majelis-taklim-komunitas', 'icon' => 'majelis-taklim-komunitas.png'],
            ['label' => 'KBIHU', 'slug' => 'kbihu', 'icon' => 'kbihu.png'],
            ['label' => 'DKM Masjid', 'slug' => 'dkm-masjid', 'icon' => 'dkm-masjid.png'],
            ['label' => 'Rumah Tahfidz & TPQ', 'slug' => 'rumah-tahfidz-tpq', 'icon' => 'rumah-tahfidz-tpq.png'],
            ['label' => 'Panti Asuhan & LKSA', 'slug' => 'panti-asuhan-lksa', 'icon' => 'panti-asuhan-lksa.png'],
            ['label' => 'Nazhir Wakaf & BMT', 'slug' => 'nazhir-wakaf-bmt', 'icon' => 'nazhir-wakaf-bmt.png'],
            ['label' => 'Klinik & Kesehatan', 'slug' => 'klinik-kesehatan', 'icon' => 'klinik-kesehatan.png'],
            ['label' => 'Koperasi & Usaha', 'slug' => 'koperasi-usaha', 'icon' => 'koperasi-usaha.png'],
            ['label' => 'Perpustakaan & Literasi', 'slug' => 'perpustakaan-literasi', 'icon' => 'perpustakaan-literasi.png'],
        ];
        $landingCatalog = [
            'core' => ['label' => 'Inti Sistem', 'benefit' => 'Fondasi akses, pengaturan, dan kerja lintas unit.'], 'kesantrian' => ['label' => 'Kesantrian', 'benefit' => 'Data dan layanan santri dalam satu ruang.'], 'keuangan' => ['label' => 'Keuangan', 'benefit' => 'Pencatatan amanah yang mudah ditinjau.'], 'notifikasi' => ['label' => 'Notifikasi WA', 'benefit' => 'Informasi penting sampai pada waktunya.'], 'cms' => ['label' => 'Website & CMS', 'benefit' => 'Wajah publik lembaga yang mudah dikelola.'], 'ppdb' => ['label' => 'PPDB', 'benefit' => 'Penerimaan peserta didik yang lebih tertata.'], 'portal_wali' => ['label' => 'Portal Wali', 'benefit' => 'Jembatan informasi lembaga dan keluarga.'], 'crm' => ['label' => 'CRM & Penawaran', 'benefit' => 'Relasi donatur, jemaah, dan mitra terawat.'], 'akademik' => ['label' => 'Akademik', 'benefit' => 'Ruang belajar yang memiliki arah.'], 'tahfidz' => ['label' => 'Tahfidz', 'benefit' => 'Setoran dan murojaah lebih terpantau.'], 'mutu' => ['label' => 'Mutu / SYAMIL', 'benefit' => 'Kebiasaan mutu tumbuh dari data yang rapi.'], 'asrama' => ['label' => 'Asrama', 'benefit' => 'Kehidupan asrama dan perizinan lebih terarah.'], 'kesehatan' => ['label' => 'Kesehatan & Konseling', 'benefit' => 'Layanan kesehatan hadir dengan konteks.'], 'kegiatan' => ['label' => 'Kegiatan & Perizinan', 'benefit' => 'Agenda dan izin bergerak dalam satu alur.'], 'ledger' => ['label' => 'Buku Besar', 'benefit' => 'Akuntansi yang dapat ditelusuri.'], 'pajak' => ['label' => 'Pajak', 'benefit' => 'Kepatuhan administratif lebih siap.'], 'payroll' => ['label' => 'Payroll', 'benefit' => 'Penggajian tim tercatat dengan tertib.'], 'pembiayaan' => ['label' => 'Pembiayaan', 'benefit' => 'Rencana cicilan dan pembiayaan lebih jelas.'], 'pengadaan' => ['label' => 'Pengadaan', 'benefit' => 'Kebutuhan barang mengikuti prioritas.'], 'koperasi' => ['label' => 'Koperasi / POS', 'benefit' => 'Unit usaha bertumbuh dengan catatan yang rapi.'], 'file_storage' => ['label' => 'File Storage', 'benefit' => 'Arsip lembaga tersusun dan mudah dicari.'], 'ai' => ['label' => 'AI Khadim Digital', 'benefit' => 'Bantuan digital dengan tata kelola yang jelas.'],
        ];
    @endphp
    <div class="landing-module-bento">
        @foreach ($landingGroups as $groupIndex => $group)
            <article class="landing-module-bento-card landing-module-bento-card--{{ $groupIndex + 1 }}">
                <div class="landing-module-bento-copy">
                    <span class="landing-module-bento-index">{{ str_pad($groupIndex + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3>{{ $group['label'] }}</h3>
                    <p>{{ $group['label'] }} untuk kebutuhan operasional lembaga.</p>
                </div>
                <div class="landing-module-bento-icons">
                    <a href="{{ url('/jelajahi-platform#ruang') }}" title="{{ $group['label'] }}">
                        <img src="{{ asset('assets/brand/icons/ekosistem/institutions-transparent/'.$group['icon']) }}" alt="Ikon {{ $group['label'] }}" loading="lazy" width="220" height="220">
                        <span>{{ $group['label'] }}</span>
                    </a>
                </div>
                <a class="landing-module-bento-link" href="{{ url('/jelajahi-platform#ruang') }}">Lihat ruangnya <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
            </article>
        @endforeach
        <article class="landing-module-bento-wide">
            <div>
                <p class="eyebrow">SATU FONDASI, BANYAK KONTEKS</p>
                <h3>Satu sistem untuk pesantren, yayasan, majelis, dan lembaga layanan umat.</h3>
                <p>Mulai dari pekerjaan yang paling dekat. Tambahkan ruang kerja ketika lembaga sudah siap.</p>
            </div>
            <div class="landing-module-bento-mascot">
                <img src="{{ asset('assets/brand/mascot-khadim.png') }}" alt="Maskot pendamping digital pesantren" loading="lazy" width="520" height="520">
            </div>
        </article>
    </div>

    <section class="landing-module-preview" aria-labelledby="landing-module-preview-title">
        <div class="landing-module-preview-heading">
            <div><p class="eyebrow">ROADMAP MODUL</p><h3 id="landing-module-preview-title">Ruang kerja yang dapat direncanakan bertahap.</h3></div>
            <p>Contoh di bawah adalah gambaran arah produk. Statusnya masih perlu divalidasi dan bukan janji siap produksi atau siap pilot.</p>
        </div>
        <div class="landing-module-preview-grid">
            @foreach (array_slice($landingCatalog, 0, 6, true) as $slug => $module)
                <a class="landing-module-preview-card" href="{{ url('/modul/'.$slug) }}">
                    <span>{{ $module['label'] }}</span>
                    <strong>Roadmap — perlu validasi</strong>
                    <small>{{ $module['benefit'] }}</small>
                </a>
            @endforeach
        </div>
        <a class="landing-module-preview-link" href="{{ url('/jelajahi-platform#ruang') }}">Lihat katalog roadmap <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
    </section>
</section>

<section class="landing-cta" aria-labelledby="landing-cta-title">
    <div class="landing-cta-copy">
        <p class="eyebrow">LANGKAH PERTAMA</p>
        <h2 id="landing-cta-title">Mulai dari pekerjaan yang paling <em>dekat.</em></h2>
        <p>Ceritakan kondisi lembaga Anda. Kami bantu menemukan ruang kerja dan urutan langkah yang paling masuk akal untuk dimulai.</p>
    </div>
    <div class="landing-cta-action">
        <span class="landing-cta-action-label">Butuh teman memetakan kebutuhan?</span>
        <a class="button button-dark" href="{{ route('public.register') }}">Konsultasikan kebutuhan <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
    </div>
</section>

<section class="landing-blog" aria-labelledby="landing-blog-title">
    <div class="landing-blog-heading">
        <div>
            <p class="eyebrow">CATATAN TERBARU</p>
            <h2 id="landing-blog-title">Dari ruang <em>pesantren.</em></h2>
        </div>
        <a href="{{ route('public.blog.index') }}">Lihat semua artikel <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
    </div>
    @if ($landingArticles->isEmpty())
        <p class="landing-blog-empty">Belum ada artikel terbaru.</p>
    @else
        <div class="landing-blog-grid">
            @foreach ($landingArticles as $article)
                <article class="landing-blog-card">
                    <p class="landing-blog-meta">{{ $article->published_at?->translatedFormat('d F Y') }}</p>
                    <h3><a href="{{ route('public.blog.show', $article->slug) }}">{{ $article->title }}</a></h3>
                    <p>{{ $article->excerpt ?: \Illuminate\Support\Str::limit($article->content, 150) }}</p>
                    <a class="landing-blog-read" href="{{ route('public.blog.show', $article->slug) }}">Baca artikel <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
                </article>
            @endforeach
        </div>
    @endif
</section>
</main>

@include('partials.public-footer')
@include('partials.central-chat')

</body></html>
