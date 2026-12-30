<?php

namespace App\Http\Controllers;

use App\Models\CentralArticle;
use App\Services\CentralArticleContentRenderer;
use App\Support\CentralBlogAccess;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CentralBlogController extends Controller
{
    public function index(): mixed
    {
        $this->ensureCentralHost();

        $search = request()->query('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 120) : '';
        $category = request()->query('category');
        $category = is_string($category) ? mb_substr(trim($category), 0, 100) : '';

        $articlesAvailable = true;
        $categories = collect();

        try {
            $categories = CentralArticle::query()
                ->published()
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->distinct()
                ->orderBy('category')
                ->pluck('category');

            $articlesQuery = CentralArticle::query()
                ->published()
                ->when($search !== '', function ($query) use ($search): void {
                    $term = '%'.mb_strtolower($search).'%';
                    $query->where(function ($nested) use ($term): void {
                        $nested
                            ->whereRaw('LOWER(title) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(excerpt) LIKE ?', [$term]);
                    });
                })
                ->when($category !== '', fn ($query) => $query->where('category', $category))
                ->with('featuredMedia')
                ->latest('published_at');

            $paginationFilters = [];
            if ($search !== '') {
                $paginationFilters['q'] = $search;
            }
            if ($category !== '') {
                $paginationFilters['category'] = $category;
            }

            $articles = $articlesQuery->paginate(9)->appends($paginationFilters);
        } catch (\Throwable $exception) {
            report($exception);
            $articlesAvailable = false;
            $articles = new LengthAwarePaginator([], 0, 9);
        }

        if (request()->expectsJson()) {
            return response()->json([
                'articlesAvailable' => $articlesAvailable,
                'categories' => $categories->values(),
                'search' => $search,
                'category' => $category,
                'articles' => collect($articles->items())->map(fn (CentralArticle $article): array => [
                    'slug' => $article->slug,
                    'title' => $article->title,
                    'excerpt' => $article->excerpt,
                    'category' => $article->category,
                    'publishedAt' => $article->published_at?->toIso8601String(),
                    'coverUrl' => \App\Support\PublicBlogCover::url($article),
                    'coverAlt' => \App\Support\PublicBlogCover::alt($article),
                ])->values(),
                'pagination' => [
                    'currentPage' => $articles->currentPage(),
                    'lastPage' => $articles->lastPage(),
                    'total' => $articles->total(),
                ],
            ]);
        }

        return view('public.blog.index', compact(
            'articles',
            'articlesAvailable',
            'categories',
            'search',
            'category',
        ));
    }

    public function show(string $slug): mixed
    {
        $this->ensureCentralHost();

        $article = CentralArticle::query()->published()->where('slug', $slug)->firstOrFail();
        $relatedArticles = $this->relatedArticles($article);

        if (request()->expectsJson()) {
            return response()->json([
                'article' => [
                    'slug' => $article->slug,
                    'title' => $article->title,
                    'excerpt' => $article->excerpt,
                    'contentHtml' => CentralArticleContentRenderer::render($article, $article->content),
                    'category' => $article->category,
                    'publishedAt' => $article->published_at?->toIso8601String(),
                ],
                'relatedArticles' => $relatedArticles->map(fn (CentralArticle $related): array => [
                    'slug' => $related->slug,
                    'title' => $related->title,
                    'excerpt' => $related->excerpt,
                ])->values(),
            ]);
        }

        return response()->file(base_path('frontend/central/out/artikel-detail/index.html'));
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
