<?php

namespace App\Http\Controllers;

use App\Models\CentralArticle;
use App\Support\CentralBlogAccess;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CentralBlogController extends Controller
{
    public function index(): View
    {
        $this->ensureCentralHost();

        $articlesAvailable = true;

        try {
            $articles = CentralArticle::query()
                ->published()
                ->with('featuredMedia')
                ->latest('published_at')
                ->paginate(9);
        } catch (\Throwable $exception) {
            report($exception);
            $articlesAvailable = false;
            $articles = new LengthAwarePaginator([], 0, 9);
        }

        return view('public.blog.index', compact('articles', 'articlesAvailable'));
    }

    public function show(string $slug): View
    {
        $this->ensureCentralHost();

        $article = CentralArticle::query()->published()->where('slug', $slug)->firstOrFail();
        $relatedArticles = $this->relatedArticles($article);

        return view('public.blog.show', compact('article', 'relatedArticles'));
    }

    public function preview(int $id): View
    {
        $this->ensureCentralHost();
        abort_unless(CentralBlogAccess::can(auth()->user(), CentralBlogAccess::PREVIEW), 403);

        $article = CentralArticle::query()->findOrFail($id);

        if ($article->hasDraftChanges()) {
            $preview = $article->replicate();
            $preview->forceFill($article->draftPayload());
            $preview->setAttribute('id', $article->getKey());
        } else {
            $preview = $article;
        }

        $previewViewport = in_array(request()->query('viewport'), ['desktop', 'mobile'], true)
            ? request()->query('viewport')
            : 'desktop';
        $relatedArticles = $this->relatedArticles($preview);

        return view('public.blog.show', [
            'article' => $preview,
            'relatedArticles' => $relatedArticles,
            'isPreview' => true,
            'previewViewport' => $previewViewport,
        ]);
    }

    private function relatedArticles(CentralArticle $article): Collection
    {
        $tags = collect($article->tags ?? [])
            ->filter(fn ($tag): bool => is_string($tag) && trim($tag) !== '')
            ->unique()
            ->values();
        $related = collect();

        if (filled($article->category) || $tags->isNotEmpty()) {
            $related = CentralArticle::query()
                ->published()
                ->where('id', '!=', $article->getKey())
                ->where(function ($query) use ($article, $tags): void {
                    if (filled($article->category)) {
                        $query->orWhere('category', $article->category);
                    }

                    foreach ($tags as $tag) {
                        $query->orWhereJsonContains('tags', $tag);
                    }
                })
                ->with('featuredMedia')
                ->latest('published_at')
                ->limit(3)
                ->get();
        }

        $remaining = 3 - $related->count();

        if ($remaining <= 0) {
            return $related;
        }

        $relatedIds = $related->pluck('id')->all();
        $recent = CentralArticle::query()
            ->published()
            ->where('id', '!=', $article->getKey())
            ->when($relatedIds !== [], fn ($query) => $query->whereNotIn('id', $relatedIds))
            ->with('featuredMedia')
            ->latest('published_at')
            ->limit($remaining)
            ->get();

        return $related->concat($recent)->values();
    }

    private function ensureCentralHost(): void
    {
        abort_unless(in_array(request()->getHost(), config('tenancy.central_domains', []), true), 404);
    }
}
