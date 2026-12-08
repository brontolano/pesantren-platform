<!doctype html>
<html lang="id">
<head>
    @include('partials.favicon')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $article->meta_title ?: $article->title }} — Pesantren.online</title>
    <meta name="description" content="{{ $article->meta_description ?: $article->excerpt }}">
    @vite(['resources/css/public-home.css'])
    <style>
        .central-article{width:min(820px,calc(100% - 32px));margin:0 auto;padding:4rem 0 5rem}
        .central-article-meta{color:#087653;font-size:.8rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase}
        .central-article h1{font-size:clamp(2rem,5vw,4rem);line-height:1.08;margin:.6rem 0 1rem}
        .central-article-excerpt{color:#52665e;font-size:1.2rem}.central-article-content{margin-top:2.5rem;white-space:pre-line;line-height:1.85}
        .central-article-back{display:inline-block;margin-top:2rem;color:#087653;font-weight:700}
    </style>
</head>
<body>
    <a class="skip-link" href="#main">Lewati ke isi utama</a>
    @include('partials.public-header')
    <main id="main" class="central-article" tabindex="-1">
        @if ($isPreview ?? false)
            <p class="notice" role="status">Pratinjau internal — artikel ini belum tentu tampil untuk pengunjung.</p>
        @endif
        <p class="central-article-meta">{{ $article->published_at?->translatedFormat('d F Y') }}</p>
        <h1>{{ $article->title }}</h1>
        @if ($article->excerpt)<p class="central-article-excerpt">{{ $article->excerpt }}</p>@endif
        <div class="central-article-content">{{ $article->content }}</div>
        <a class="central-article-back" href="{{ route('public.blog.index') }}">← Kembali ke blog</a>
    </main>
    @include('partials.public-footer')
</body>
</html>
