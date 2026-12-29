<section class="landing-blog" aria-labelledby="landing-blog-title">
    <div class="landing-blog-heading">
        <div>
            <p class="eyebrow">CATATAN TERBARU</p>
            <h2 id="landing-blog-title">Dari ruang <em>pesantren.</em></h2>
        </div>
        <a href="{{ route('public.blog.index') }}">Lihat semua artikel <span aria-hidden="true">↗</span></a>
    </div>
    @if ($landingArticles->isEmpty())
        <p class="landing-blog-empty">Belum ada artikel terbaru.</p>
    @else
        <div class="landing-blog-grid">
            @foreach ($landingArticles as $article)
                <article class="landing-blog-card">
                    <p class="landing-blog-meta">{{ $article->published_at?->translatedFormat('d F Y') }}</p>
                    <h3><a href="{{ route('public.blog.show', $article->slug) }}">{{ $article->title }}</a></h3>
                    <p>{{ $article->excerpt ?: \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish(strip_tags($article->content)), 150) }}</p>
                    <a class="landing-blog-read" href="{{ route('public.blog.show', $article->slug) }}">Baca artikel <span aria-hidden="true">↗</span></a>
                </article>
            @endforeach
        </div>
    @endif
</section>
