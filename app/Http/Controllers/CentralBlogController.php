<?php

namespace App\Http\Controllers;

use App\Models\CentralArticle;
use App\Support\CentralBlogAccess;
use Illuminate\View\View;

class CentralBlogController extends Controller
{
    public function index(): View
    {
        $this->ensureCentralHost();

        return view('public.blog.index', [
            'articles' => CentralArticle::query()
                ->published()
                ->with('featuredMedia')
                ->latest('published_at')
                ->paginate(9),
        ]);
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
