<!doctype html>
<html lang="id">
<head>
    @include('partials.favicon')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Blog · pesantren.online</title>
    <meta name="description" content="Catatan, pembaruan, dan wawasan dari pesantren.online.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ route('public.blog.index') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ route('public.blog.index') }}">
    <meta property="og:title" content="Blog · pesantren.online">
    <meta property="og:description" content="Catatan, pembaruan, dan wawasan dari pesantren.online.">
    <meta property="og:image" content="{{ asset('images/landing/hero-workspace-social.jpg') }}">
    @include('partials.public-structured-data', ['name' => 'Blog · pesantren.online', 'description' => 'Catatan, pembaruan, dan wawasan dari pesantren.online.', 'url' => route('public.blog.index')])
    @vite(['resources/css/public-home.css'])
    <style>
        .central-blog{width:min(1120px,calc(100% - 32px));margin:0 auto;padding:4rem 0 5rem}
        .central-blog-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:1rem;margin-top:2rem}
        .central-blog-card{border:1px solid #d8e4dc;border-radius:1rem;background:#fff;overflow:hidden}
        .central-blog-card-body{padding:1.4rem}
        .central-blog-cover{display:block;width:100%;aspect-ratio:16/9;object-fit:cover;background:#eef5ef}
        .central-blog-card h2{margin:.5rem 0;font-size:1.25rem}.central-blog-card p{color:#52665e}
        .central-blog-meta{color:#087a58;font-size:.8rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase}
        .central-blog-category{display:inline-flex;margin:0 0 .5rem;padding:.3rem .65rem;border:1px solid #d8e4dc;border-radius:999px;background:#f4faf6;color:#087a58;font-size:.78rem;font-weight:700}
        .central-blog-card a{color:inherit;text-decoration:none}.central-blog-card a:hover,.central-blog-card a:focus-visible{text-decoration:underline}
        .central-blog-filters{display:grid;grid-template-columns:minmax(0,1fr) minmax(12rem,.6fr) auto auto;align-items:end;gap:.75rem;margin:1.5rem 0 1.25rem;padding:1rem;border:1px solid #d8e4dc;border-radius:1rem;background:#f7faf8}
        .central-blog-control{display:grid;gap:.4rem;color:#18382c;font-size:.9rem;font-weight:650}
        .central-blog-control input,.central-blog-control select{width:100%;min-height:44px;border:1px solid #b9cfc1;border-radius:.65rem;background:#fff;padding:.65rem .75rem;color:#18382c;font:inherit}
        .central-blog-control input:focus-visible,.central-blog-control select:focus-visible,.central-blog-filter-button:focus-visible,.central-blog-reset:focus-visible{outline:3px solid #087a58;outline-offset:2px}
        .central-blog-filter-button{min-height:44px;border:1px solid #087a58;border-radius:.65rem;background:#087a58;padding:.65rem 1rem;color:#fff;font:inherit;font-weight:700;cursor:pointer}
        .central-blog-reset{display:inline-flex;min-height:44px;align-items:center;justify-content:center;padding:.5rem .25rem;color:#087a58;font-weight:700;text-underline-offset:3px}
        .central-blog-results{margin:0 0 1rem;color:#52665e}
        .central-blog-empty{margin-top:1.5rem;padding:1.5rem;border:1px solid #d8e4dc;border-radius:1rem;background:#f7faf8}
        .central-blog-empty h2{margin:0 0 .5rem;font-size:1.25rem}.central-blog-empty p{margin:.25rem 0;color:#52665e}
        .central-blog-empty a{display:inline-block;margin-top:.75rem;color:#087a58;font-weight:700;text-underline-offset:3px}
        .central-blog-pagination{margin-top:2rem}
        @media(max-width:700px){.central-blog-filters{grid-template-columns:1fr}.central-blog-filter-button,.central-blog-reset{width:100%}}
    </style>
</head>
<body>
    <a class="skip-link" href="#main">Lewati ke isi utama</a>
    @include('partials.public-header')
    <main id="main" class="central-blog" tabindex="-1">
        <p class="eyebrow">Catatan Pesantren.online</p>
        <h1>Blog pusat</h1>
        <p>Gagasan, pembaruan layanan, dan catatan tentang penataan kerja digital lembaga.</p>
        @if (! $articlesAvailable)
            <p class="notice" role="status">Blog sedang tidak dapat dimuat. Silakan coba lagi nanti.</p>
        @else
            <form class="central-blog-filters" method="get" action="{{ route('public.blog.index') }}" role="search" aria-label="Pencarian dan filter artikel">
                <label class="central-blog-control" for="blog-search">
                    <span>Cari artikel</span>
                    <input id="blog-search" type="search" name="q" value="{{ $search }}" maxlength="120" placeholder="Judul atau ringkasan">
                </label>
                <label class="central-blog-control" for="blog-category">
                    <span>Filter kategori</span>
                    <select id="blog-category" name="category">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $categoryOption)
                            <option value="{{ $categoryOption }}" @selected($category === $categoryOption)>{{ $categoryOption }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="central-blog-filter-button" type="submit">Cari artikel</button>
                @if ($search !== '' || $category !== '')
                    <a class="central-blog-reset" href="{{ route('public.blog.index') }}">Reset</a>
                @endif
            </form>

            @if ($search !== '' || $category !== '')
                <p class="central-blog-results" role="status" aria-live="polite">{{ $articles->total() }} artikel ditemukan.</p>
            @endif

            @if ($articles->isEmpty())
                <div class="central-blog-empty" role="status">
                    @if ($search !== '' || $category !== '')
                        <h2>Tidak ada artikel yang cocok</h2>
                        <p>Coba kata kunci atau kategori lain.</p>
                        <a href="{{ route('public.blog.index') }}">Hapus pencarian dan filter</a>
                    @else
                        <h2>Belum ada artikel yang diterbitkan</h2>
                    @endif
                </div>
            @else
                <div class="central-blog-grid">
                    @foreach ($articles as $article)
                        @php($publicCoverUrl = \App\Support\PublicBlogCover::url($article))
                        <article class="central-blog-card">
                            @if ($publicCoverUrl)
                                <a href="{{ route('public.blog.show', $article->slug) }}" aria-label="Baca {{ $article->title }}">
                                    <img class="central-blog-cover" src="{{ $publicCoverUrl }}" alt="{{ \App\Support\PublicBlogCover::alt($article) }}" loading="lazy">
                                </a>
                            @endif
                            <div class="central-blog-card-body">
                                @if (filled($article->category))
                                    <p class="central-blog-category">{{ $article->category }}</p>
                                @endif
                                <p class="central-blog-meta">{{ $article->published_at?->translatedFormat('d F Y') }}</p>
                                <h2><a href="{{ route('public.blog.show', $article->slug) }}">{{ $article->title }}</a></h2>
                                <p>{{ $article->excerpt ?: \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish(strip_tags($article->content)), 160) }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
                @if ($articles->hasPages())
                    <div class="central-blog-pagination">{{ $articles->links() }}</div>
                @endif
            @endif
        @endif
    </main>
    @include('partials.public-footer')
</body>
</html>
