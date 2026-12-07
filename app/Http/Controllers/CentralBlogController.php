<?php

namespace App\Http\Controllers;

use App\Models\CentralArticle;
use Illuminate\View\View;

class CentralBlogController extends Controller
{
    public function index(): View
    {
        $this->ensureCentralHost();

        return view('public.blog.index', [
            'articles' => CentralArticle::query()->published()->latest('published_at')->paginate(9),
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
        abort_unless(auth()->check() && auth()->user()->isPlatformSuperAdmin(), 403);

        $article = CentralArticle::query()->findOrFail($id);

        return view('public.blog.show', [
            'article' => $article,
            'isPreview' => true,
        ]);
    }

    private function ensureCentralHost(): void
    {
        abort_unless(in_array(request()->getHost(), config('tenancy.central_domains', []), true), 404);
    }
}
