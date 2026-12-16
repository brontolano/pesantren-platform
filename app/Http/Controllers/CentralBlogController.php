<?php

namespace App\Http\Controllers;

use App\Models\CentralArticle;
use App\Support\CentralBlogAccess;
use Illuminate\Pagination\LengthAwarePaginator;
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

        return view('public.blog.show', compact('article'));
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

        return view('public.blog.show', [
            'article' => $preview,
            'isPreview' => true,
            'previewViewport' => $previewViewport,
        ]);
    }

    private function ensureCentralHost(): void
    {
        abort_unless(in_array(request()->getHost(), config('tenancy.central_domains', []), true), 404);
    }
}
