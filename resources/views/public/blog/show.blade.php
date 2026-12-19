<!doctype html>
<html lang="id">
<head>
    @php($publicCoverUrl = \App\Support\PublicBlogCover::url($article))
    @include('partials.favicon')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $article->meta_title ?: $article->title }} · pesantren.online</title>
    <meta name="description" content="{{ $article->meta_description ?: $article->excerpt }}">
    @if ($isPreview ?? false)
        <meta name="robots" content="noindex, nofollow">
    @else
        <meta name="robots" content="index, follow">
        <link rel="canonical" href="{{ route('public.blog.show', $article->slug) }}">
        <meta property="og:type" content="article">
        <meta property="og:url" content="{{ route('public.blog.show', $article->slug) }}">
        <meta property="og:title" content="{{ $article->meta_title ?: $article->title }} · pesantren.online">
        <meta property="og:description" content="{{ $article->meta_description ?: $article->excerpt }}">
        @if ($publicCoverUrl)
            <meta property="og:image" content="{{ $publicCoverUrl }}">
        @endif
        @include('partials.public-structured-data', ['name' => ($article->meta_title ?: $article->title).' · pesantren.online', 'description' => $article->meta_description ?: $article->excerpt, 'url' => route('public.blog.show', $article->slug), 'blogArticle' => $article, 'coverImage' => $publicCoverUrl])
    @endif
    @vite(['resources/css/public-home.css'])
    <style>
        .central-article{width:min(820px,calc(100% - 32px));margin:0 auto;padding:4rem 0 5rem}
        .central-article--preview-mobile{width:min(390px,calc(100% - 32px));padding-inline:1rem;border:1px solid #d8e4dc;border-radius:20px;background:#fff;box-shadow:0 12px 30px rgba(8,118,83,.08)}
        .central-preview-controls{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:1.25rem;padding:.75rem 1rem;border:1px solid #d8e4dc;border-radius:12px;background:#f4faf6;font-size:.9rem}
        .central-preview-controls a{color:#087a58;font-weight:700}.central-preview-controls a[aria-current="page"]{text-decoration:underline;text-underline-offset:3px}
        .central-article-meta{color:#087a58;font-size:.8rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase}
        .central-article h1{font-size:clamp(2rem,5vw,4rem);line-height:1.08;margin:.6rem 0 1rem}
        .central-article-excerpt{color:#52665e;font-size:1.2rem}.central-article-content{margin-top:2.5rem;white-space:pre-line;line-height:1.85}
        .central-article-cover{margin:2rem 0 0}.central-article-cover img{display:block;width:100%;aspect-ratio:16/9;max-height:480px;object-fit:cover;border-radius:20px}
        .central-article-content .central-media{margin:2rem 0}.central-article-content .central-media img,.central-article-content .central-media video{display:block;width:100%;height:auto;border-radius:16px}.central-article-content .central-media audio{width:100%}.central-article-content .central-media figcaption{margin-top:.5rem;color:#52665e;font-size:.9rem}.central-article-content iframe{display:block;width:100%;aspect-ratio:16/9;border:0;border-radius:16px;margin:2rem 0}
        .central-article-taxonomy{display:flex;flex-wrap:wrap;align-items:center;gap:.6rem 1rem;margin-top:2rem;padding-top:1.25rem;border-top:1px solid #d8e4dc}
        .central-article-taxonomy-group{display:flex;flex-wrap:wrap;align-items:center;gap:.45rem}.central-article-taxonomy-label{color:#52665e;font-size:.85rem;font-weight:700}
        .central-article-chip{display:inline-flex;align-items:center;border:1px solid #d8e4dc;border-radius:999px;background:#f4faf6;padding:.35rem .7rem;color:#087a58;font-size:.85rem;font-weight:650}
        .central-article-related{margin-top:3rem;padding-top:2rem;border-top:1px solid #d8e4dc}.central-article-related h2{margin:0;font-size:clamp(1.5rem,3vw,2rem)}
        .central-article-related-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:1rem;margin-top:1.25rem}
        .central-article-related-card{overflow:hidden;border:1px solid #d8e4dc;border-radius:16px;background:#fff;color:inherit}
        .central-article-related-card img{display:block;width:100%;aspect-ratio:16/9;object-fit:cover;background:#eef5ef}
        .central-article-related-body{padding:1rem}.central-article-related-date{margin:0;color:#087a58;font-size:.78rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase}
        .central-article-related-card h3{margin:.5rem 0;font-size:1.08rem;line-height:1.35}.central-article-related-card a{color:inherit;text-decoration:none}
        .central-article-related-card a:hover,.central-article-related-card a:focus-visible{text-decoration:underline;text-underline-offset:3px}
        .central-article-related-card p:last-child{margin-bottom:0;color:#52665e}
        .central-article-back{display:inline-block;margin-top:2rem;color:#087a58;font-weight:700}
    </style>
</head>
<body>
    <a class="skip-link" href="#main">Lewati ke isi utama</a>
    @include('partials.public-header')
    <main id="main" class="central-article{{ ($isPreview ?? false) && ($previewViewport ?? 'desktop') === 'mobile' ? ' central-article--preview-mobile' : '' }}" tabindex="-1">
        @if ($isPreview ?? false)
            <nav class="central-preview-controls" aria-label="Lebar pratinjau">
                <span>Lebar pratinjau:</span>
                <a href="{{ request()->fullUrlWithQuery(['viewport' => 'desktop']) }}" @if (($previewViewport ?? 'desktop') === 'desktop') aria-current="page" @endif>Desktop</a>
                <a href="{{ request()->fullUrlWithQuery(['viewport' => 'mobile']) }}" @if (($previewViewport ?? 'desktop') === 'mobile') aria-current="page" @endif>Ponsel</a>
            </nav>
            <p class="notice" role="status">Pratinjau internal: artikel ini belum tentu tampil untuk pengunjung.</p>
        @endif
        <p class="central-article-meta">{{ $article->published_at?->translatedFormat('d F Y') }}</p>
        <h1>{{ $article->title }}</h1>
        @if ($article->excerpt)<p class="central-article-excerpt">{{ $article->excerpt }}</p>@endif
        @if ($publicCoverUrl)
            <figure class="central-article-cover">
                <img src="{{ $publicCoverUrl }}" alt="{{ \App\Support\PublicBlogCover::alt($article) }}" loading="eager">
            </figure>
        @endif
        <div class="central-article-content">{!! \App\Services\CentralArticleContentRenderer::render($article, $article->content) !!}</div>
        @if (filled($article->category) || ! empty($article->tags))
            <section class="central-article-taxonomy" aria-label="Kategori dan tag artikel">
                @if (filled($article->category))
                    <div class="central-article-taxonomy-group"><span class="central-article-taxonomy-label">Kategori</span><span class="central-article-chip">{{ $article->category }}</span></div>
                @endif
                @if (! empty($article->tags))
                    <div class="central-article-taxonomy-group"><span class="central-article-taxonomy-label">Tag</span>@foreach ($article->tags as $tag)<span class="central-article-chip">{{ $tag }}</span>@endforeach</div>
                @endif
            </section>
        @endif
        @if (($relatedArticles ?? collect())->isNotEmpty())
            <section class="central-article-related" aria-labelledby="central-related-heading">
                <h2 id="central-related-heading">Artikel terkait</h2>
                <div class="central-article-related-grid">
                    @foreach ($relatedArticles as $relatedArticle)
                        @php($relatedCoverUrl = \App\Support\PublicBlogCover::url($relatedArticle))
                        <article class="central-article-related-card">
                            @if ($relatedCoverUrl)
                                <a href="{{ route('public.blog.show', $relatedArticle->slug) }}" aria-label="Baca {{ $relatedArticle->title }}">
                                    <img src="{{ $relatedCoverUrl }}" alt="{{ \App\Support\PublicBlogCover::alt($relatedArticle) }}" loading="lazy">
                                </a>
                            @endif
                            <div class="central-article-related-body">
                                <p class="central-article-related-date">{{ $relatedArticle->published_at?->translatedFormat('d F Y') }}</p>
                                <h3><a href="{{ route('public.blog.show', $relatedArticle->slug) }}">{{ $relatedArticle->title }}</a></h3>
                                @if ($relatedArticle->excerpt)<p>{{ $relatedArticle->excerpt }}</p>@endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
        <a class="central-article-back" href="{{ route('public.blog.index') }}">← Kembali ke blog</a>
    </main>
    @include('partials.public-footer')
</body>
</html>
