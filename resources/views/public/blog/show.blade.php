<!doctype html>
<html lang="id">
<head>
    @include('partials.favicon')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $article->meta_title ?: $article->title }} — Pesantren.online</title>
    <meta name="description" content="{{ $article->meta_description ?: $article->excerpt }}">
    @if ($isPreview ?? false)
        <meta name="robots" content="noindex, nofollow">
    @else
        <meta name="robots" content="index, follow">
        <link rel="canonical" href="{{ route('public.blog.show', $article->slug) }}">
        <meta property="og:type" content="article">
        <meta property="og:url" content="{{ route('public.blog.show', $article->slug) }}">
        <meta property="og:title" content="{{ $article->meta_title ?: $article->title }} — Pesantren.online">
        <meta property="og:description" content="{{ $article->meta_description ?: $article->excerpt }}">
        @if ($article->featuredImageUrl())
            <meta property="og:image" content="{{ $article->featuredImageUrl() }}">
        @endif
        @include('partials.public-structured-data', ['name' => ($article->meta_title ?: $article->title).' — Pesantren.online', 'description' => $article->meta_description ?: $article->excerpt, 'url' => route('public.blog.show', $article->slug)])
    @endif
    @vite(['resources/css/public-home.css'])
    <style>
        .central-article{width:min(820px,calc(100% - 32px));margin:0 auto;padding:4rem 0 5rem}
        .central-article--preview-mobile{width:min(390px,calc(100% - 32px));padding-inline:1rem;border:1px solid #d8e4dc;border-radius:20px;background:#fff;box-shadow:0 12px 30px rgba(8,118,83,.08)}
        .central-preview-controls{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:1.25rem;padding:.75rem 1rem;border:1px solid #d8e4dc;border-radius:12px;background:#f4faf6;font-size:.9rem}
        .central-preview-controls a{color:#087653;font-weight:700}.central-preview-controls a[aria-current="page"]{text-decoration:underline;text-underline-offset:3px}
        .central-article-meta{color:#087653;font-size:.8rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase}
        .central-article h1{font-size:clamp(2rem,5vw,4rem);line-height:1.08;margin:.6rem 0 1rem}
        .central-article-excerpt{color:#52665e;font-size:1.2rem}.central-article-content{margin-top:2.5rem;white-space:pre-line;line-height:1.85}
        .central-article-cover{margin:2rem 0 0}.central-article-cover img{display:block;width:100%;max-height:480px;object-fit:cover;border-radius:20px}
        .central-article-content .central-media{margin:2rem 0}.central-article-content .central-media img,.central-article-content .central-media video{display:block;width:100%;height:auto;border-radius:16px}.central-article-content .central-media audio{width:100%}.central-article-content .central-media figcaption{margin-top:.5rem;color:#52665e;font-size:.9rem}.central-article-content iframe{display:block;width:100%;aspect-ratio:16/9;border:0;border-radius:16px;margin:2rem 0}
        .central-article-back{display:inline-block;margin-top:2rem;color:#087653;font-weight:700}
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
            <p class="notice" role="status">Pratinjau internal — artikel ini belum tentu tampil untuk pengunjung.</p>
        @endif
        <p class="central-article-meta">{{ $article->published_at?->translatedFormat('d F Y') }}</p>
        <h1>{{ $article->title }}</h1>
        @if ($article->excerpt)<p class="central-article-excerpt">{{ $article->excerpt }}</p>@endif
        @if ($article->featuredImageUrl())
            <figure class="central-article-cover">
                <img src="{{ $article->featuredImageUrl() }}" alt="{{ $article->featuredImageAltText() }}" loading="eager">
            </figure>
        @endif
        <div class="central-article-content">{!! \App\Services\CentralArticleContentRenderer::render($article, $article->content) !!}</div>
        <a class="central-article-back" href="{{ route('public.blog.index') }}">← Kembali ke blog</a>
    </main>
    @include('partials.public-footer')
</body>
</html>
