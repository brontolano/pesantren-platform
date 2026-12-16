<!doctype html>
<html lang="id">
<head>
    @include('partials.favicon')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Blog Pesantren.online</title>
    <meta name="description" content="Catatan, pembaruan, dan wawasan dari Pesantren.online.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ route('public.blog.index') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ route('public.blog.index') }}">
    <meta property="og:title" content="Blog Pesantren.online">
    <meta property="og:description" content="Catatan, pembaruan, dan wawasan dari Pesantren.online.">
    @include('partials.public-structured-data', ['name' => 'Blog Pesantren.online', 'description' => 'Catatan, pembaruan, dan wawasan dari Pesantren.online.', 'url' => route('public.blog.index')])
    @vite(['resources/css/public-home.css'])
    <style>
        .central-blog{width:min(1120px,calc(100% - 32px));margin:0 auto;padding:4rem 0 5rem}
        .central-blog-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:1rem;margin-top:2rem}
        .central-blog-card{border:1px solid #d8e4dc;border-radius:1rem;background:#fff;overflow:hidden}
        .central-blog-card-body{padding:1.4rem}
        .central-blog-cover{display:block;width:100%;aspect-ratio:16/9;object-fit:cover;background:#eef5ef}
        .central-blog-card h2{margin:.5rem 0;font-size:1.25rem}.central-blog-card p{color:#52665e}
        .central-blog-meta{color:#087653;font-size:.8rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase}
        .central-blog-card a{color:inherit;text-decoration:none}.central-blog-card a:hover,.central-blog-card a:focus-visible{text-decoration:underline}
        .central-blog-pagination{margin-top:2rem}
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
        @elseif ($articles->isEmpty())
            <p class="notice" role="status">Belum ada artikel yang diterbitkan.</p>
        @else
            <div class="central-blog-grid">
                @foreach ($articles as $article)
                    <article class="central-blog-card">
                        @if ($article->featuredImageUrl())
                            <a href="{{ route('public.blog.show', $article->slug) }}" aria-label="Baca {{ $article->title }}">
                                <img class="central-blog-cover" src="{{ $article->featuredImageUrl() }}" alt="{{ $article->featuredImageAltText() }}" loading="lazy">
                            </a>
                        @endif
                        <div class="central-blog-card-body">
                            <p class="central-blog-meta">{{ $article->published_at?->translatedFormat('d F Y') }}</p>
                            <h2><a href="{{ route('public.blog.show', $article->slug) }}">{{ $article->title }}</a></h2>
                            <p>{{ $article->excerpt ?: \Illuminate\Support\Str::limit($article->content, 160) }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="central-blog-pagination">{{ $articles->links() }}</div>
        @endif
    </main>
    @include('partials.public-footer')
</body>
</html>
