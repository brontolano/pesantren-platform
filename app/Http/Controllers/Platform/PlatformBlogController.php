<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\CentralArticle;
use App\Models\CentralMediaFile;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CentralArticleConcurrencyGuard;
use App\Services\CentralArticleRevisionService;
use App\Services\CentralMediaLibrary;
use App\Support\CentralBlogAccess;
use App\Support\PlatformNavigation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformBlogController extends Controller
{
    public function editorPage(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $this->guard($request, $request->filled('id') ? CentralBlogAccess::PREVIEW : CentralBlogAccess::WRITE);
        $page = base_path('frontend/central/out/platform/blog-editor/index.html');
        abort_unless(is_file($page), 404);
        $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
        return response($html)->header('Cache-Control', 'private, no-store');
    }

    public function editorData(Request $request): JsonResponse
    {
        $user = $this->guard($request, $request->filled('id') ? CentralBlogAccess::PREVIEW : CentralBlogAccess::WRITE);
        $article = $request->filled('id') ? CentralArticle::query()->findOrFail($request->integer('id')) : null;
        $payload = $article ? ($article->status === 'published' ? $article->draftPayload() : ['title'=>$article->title,'slug'=>$article->slug,'excerpt'=>$article->excerpt,'content'=>$article->content,'category'=>$article->category,'tags'=>$article->tags ?? [],'meta_title'=>$article->meta_title,'meta_description'=>$article->meta_description,'featured_image_url'=>$article->featured_image_url,'featured_alt_text'=>$article->featured_alt_text,'featured_media_id'=>$article->featured_media_id]) : ['title'=>'','slug'=>'','excerpt'=>'','content'=>'<p></p>','category'=>'','tags'=>[],'meta_title'=>'','meta_description'=>'','featured_image_url'=>null,'featured_alt_text'=>'','featured_media_id'=>null];
        return response()->json(['ok'=>true,'data'=>['article'=>$article ? ['id'=>$article->getKey(),'status'=>$article->status,'editor_loaded_at'=>app(CentralArticleConcurrencyGuard::class)->token($article)] : null,'form'=>$payload,'media'=>CentralMediaFile::query()->whereIn('status',['ready','scanning'])->latest('created_at')->limit(48)->get()->map(fn(CentralMediaFile $m):array=>$this->mapMedia($m))->values(),'permissions'=>['write'=>CentralBlogAccess::can($user,CentralBlogAccess::WRITE),'publish'=>CentralBlogAccess::can($user,CentralBlogAccess::PUBLISH)]]])->header('Cache-Control','private,no-store');
    }
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($this->canList($user), 403);
        $page = base_path('frontend/central/out/platform/blog/index.html');
        if (is_file($page) && ! $request->header('X-Inertia')) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }

        $status = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $baseQuery = CentralArticle::query();
        $query = (clone $baseQuery)
            ->with(['featuredMedia', 'draftFeaturedMedia'])
            ->when(in_array($status, ['draft', 'scheduled', 'published'], true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested
                        ->where('title', 'like', '%'.$search.'%')
                        ->orWhere('slug', 'like', '%'.$search.'%')
                        ->orWhere('excerpt', 'like', '%'.$search.'%');
                });
            })
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        $paginator = $query->paginate(12)->withQueryString();
        $paginator->setCollection($paginator->getCollection()->map(fn (CentralArticle $article): array => $this->mapArticle($article)));

        return Inertia::render('Platform/Blog', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('blog'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'filters' => [
                'status' => in_array($status, ['draft', 'scheduled', 'published'], true) ? $status : 'all',
                'q' => $search,
            ],
            'summary' => [
                'all' => (clone $baseQuery)->count(),
                'draft' => (clone $baseQuery)->where('status', 'draft')->count(),
                'scheduled' => (clone $baseQuery)->where('status', 'scheduled')->count(),
                'published' => (clone $baseQuery)->where('status', 'published')->count(),
            ],
            'articles' => $paginator,
            'permissions' => [
                'create' => CentralBlogAccess::can($user, CentralBlogAccess::WRITE),
                'preview' => CentralBlogAccess::can($user, CentralBlogAccess::PREVIEW),
                'publish' => CentralBlogAccess::can($user, CentralBlogAccess::PUBLISH),
            ],
            'actions' => [
                'create' => url('/platform/central-articles/create'),
                'media' => url('/platform/central-media-files'),
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $user=$request->user(); abort_unless($this->canList($user),403); $base=CentralArticle::query();
        $rows=(clone $base)->with(['featuredMedia','draftFeaturedMedia'])->latest('updated_at')->limit(100)->get()->map(fn(CentralArticle $article):array=>$this->mapArticle($article))->values();
        return response()->json(['ok'=>true,'data'=>['rows'=>$rows,'summary'=>['all'=>$base->count(),'draft'=>(clone $base)->where('status','draft')->count(),'scheduled'=>(clone $base)->where('status','scheduled')->count(),'published'=>(clone $base)->where('status','published')->count()]]])->header('Cache-Control','private,no-store');
    }

    public function createEditor(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        if (is_file(base_path('frontend/central/out/platform/blog-editor/index.html')) && ! $request->header('X-Inertia')) return redirect()->to(url('/platform/blog-editor'));
        return $this->editorResponse($request, null);
    }

    public function editEditor(Request $request, CentralArticle $article): Response|\Symfony\Component\HttpFoundation\Response
    {
        if (is_file(base_path('frontend/central/out/platform/blog-editor/index.html')) && ! $request->header('X-Inertia')) return redirect()->to(url('/platform/blog-editor?id='.$article->getKey()));
        return $this->editorResponse($request, $article);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->guard($request, CentralBlogAccess::WRITE);
        $data = $this->validatedEditorData($request);

        $article = DB::connection($this->centralConnection())->transaction(function () use ($data, $user): CentralArticle {
            $article = CentralArticle::query()->create([
                ...$this->editorFields($data),
                'status' => 'draft',
                'published_at' => null,
                'created_by_user_id' => $user->getKey(),
                'updated_by_user_id' => $user->getKey(),
            ]);

            $library = app(CentralMediaLibrary::class);
            $library->syncArticleReferences($article, 'draft', $article->content);
            $library->syncFeaturedReference($article, 'draft', $article->featured_media_id);
            app(CentralArticleRevisionService::class)->record($article, 'created');
            app(AuditLogger::class)->log('platform.article.draft_created', $user, $article, [
                'status' => $article->status,
                'revision' => (int) $article->editor_revision,
            ]);

            return $article->fresh();
        });

        return redirect()->to($this->editorUrl($article))->with('success', 'Draf baru dibuat.');
    }

    public function update(Request $request, CentralArticle $article): RedirectResponse
    {
        $user = $this->guard($request, CentralBlogAccess::WRITE);
        $article = DB::connection($this->centralConnection())->transaction(function () use ($request, $user, $article): CentralArticle {
            $article = CentralArticle::query()->whereKey($article->getKey())->lockForUpdate()->firstOrFail();
            app(CentralArticleConcurrencyGuard::class)->assertUnchanged($article, $request->string('editor_loaded_at')->toString());
            $data = $this->validatedEditorData($request, $article);
            $fields = $this->editorFields($data);

            if ($article->status === 'published') {
                $article->forceFill([
                    'draft_title' => $fields['title'],
                    'draft_slug' => $fields['slug'],
                    'draft_excerpt' => $fields['excerpt'],
                    'draft_content' => $fields['content'],
                    'draft_featured_image_url' => $fields['featured_image_url'],
                    'draft_featured_alt_text' => $fields['featured_alt_text'],
                    'draft_featured_media_id' => $fields['featured_media_id'],
                    'draft_featured_media_cleared' => $fields['featured_media_id'] === null,
                    'draft_meta_title' => $fields['meta_title'],
                    'draft_meta_description' => $fields['meta_description'],
                    'draft_category' => $fields['category'],
                    'draft_category_cleared' => $fields['category'] === null,
                    'draft_tags' => $fields['tags'],
                    'draft_updated_at' => now(),
                    'draft_updated_by_user_id' => $user->getKey(),
                    'updated_by_user_id' => $user->getKey(),
                ])->save();

                $library = app(CentralMediaLibrary::class);
                $library->syncArticleReferences($article, 'draft', $article->draft_content);
                $library->syncFeaturedReference($article, 'draft', $article->draft_featured_media_cleared ? null : $article->draft_featured_media_id);
            } else {
                $status = $data['status'] ?? $article->status;
                if ($status !== 'draft') {
                    abort_unless(CentralBlogAccess::can($user, CentralBlogAccess::PUBLISH), 403);
                }
                $this->assertPublicationData($data);
                $article->forceFill([
                    ...$fields,
                    'status' => $status,
                    'published_at' => $status === 'scheduled' ? $data['published_at'] : ($status === 'published' ? ($data['published_at'] ?: now()) : null),
                    'published_by_user_id' => in_array($status, ['published', 'scheduled'], true) ? $user->getKey() : null,
                    'updated_by_user_id' => $user->getKey(),
                ])->save();

                $library = app(CentralMediaLibrary::class);
                $version = in_array($article->status, ['published', 'scheduled'], true) ? 'published' : 'draft';
                $library->assertPublishableContent($article->content, $article->featured_media_id);
                $library->syncArticleReferences($article, $version, $article->content);
                $library->syncFeaturedReference($article, $version, $article->featured_media_id);
            }

            app(CentralArticleRevisionService::class)->record($article, 'saved');
            app(AuditLogger::class)->log('platform.article.updated', $user, $article, [
                'status' => $article->status,
                'draft_overlay' => $article->status === 'published',
                'revision' => (int) $article->editor_revision,
            ]);

            return $article->fresh();
        });

        return redirect()->to($this->editorUrl($article))->with('success', $article->status === 'published' ? 'Perubahan draf tersimpan.' : 'Draf tersimpan.');
    }

    public function publish(Request $request, CentralArticle $article): RedirectResponse
    {
        $user = $this->guard($request, CentralBlogAccess::PUBLISH);
        $article = DB::connection($this->centralConnection())->transaction(function () use ($article, $user): CentralArticle {
            $article = CentralArticle::query()->whereKey($article->getKey())->lockForUpdate()->firstOrFail();
            $payload = $article->status === 'published' ? $article->draftPayload() : [
                'title' => $article->title,
                'slug' => $article->slug,
                'excerpt' => $article->excerpt,
                'content' => $article->content,
                'featured_image_url' => $article->featured_image_url,
                'featured_alt_text' => $article->featured_alt_text,
                'featured_media_id' => $article->featured_media_id,
                'meta_title' => $article->meta_title,
                'meta_description' => $article->meta_description,
                'category' => $article->category,
                'tags' => $article->tags ?? [],
            ];
            $this->assertPublicationData([...$payload, 'status' => 'published']);
            app(CentralMediaLibrary::class)->assertPublishableContent($payload['content'] ?? null, isset($payload['featured_media_id']) ? (int) $payload['featured_media_id'] : null);

            $article->forceFill([
                'title' => $payload['title'],
                'excerpt' => $payload['excerpt'],
                'content' => $payload['content'],
                'featured_image_url' => $payload['featured_image_url'],
                'featured_alt_text' => $payload['featured_alt_text'],
                'featured_media_id' => $payload['featured_media_id'],
                'meta_title' => $payload['meta_title'],
                'meta_description' => $payload['meta_description'],
                'category' => $payload['category'] ?? null,
                'tags' => $payload['tags'] ?? [],
                'status' => 'published',
                'published_at' => $article->published_at ?: now(),
                'published_by_user_id' => $user->getKey(),
                'updated_by_user_id' => $user->getKey(),
                'draft_title' => null,
                'draft_slug' => null,
                'draft_excerpt' => null,
                'draft_content' => null,
                'draft_featured_image_url' => null,
                'draft_featured_alt_text' => null,
                'draft_featured_media_id' => null,
                'draft_featured_media_cleared' => false,
                'draft_meta_title' => null,
                'draft_meta_description' => null,
                'draft_category' => null,
                'draft_category_cleared' => false,
                'draft_tags' => null,
                'draft_updated_at' => null,
                'draft_updated_by_user_id' => null,
            ])->save();

            $library = app(CentralMediaLibrary::class);
            $library->syncArticleReferences($article, 'published', $article->content);
            $library->syncArticleReferences($article, 'draft', null);
            $library->syncFeaturedReference($article, 'published', $article->featured_media_id);
            $library->syncFeaturedReference($article, 'draft', null);
            app(CentralArticleRevisionService::class)->record($article, 'published');
            app(AuditLogger::class)->log('platform.article.published', $user, $article, [
                'status' => $article->status,
                'revision' => (int) $article->editor_revision,
            ]);

            return $article->fresh();
        });

        return redirect()->to($this->editorUrl($article))->with('success', 'Artikel diterbitkan.');
    }

    public function cancelSchedule(Request $request, CentralArticle $article): RedirectResponse
    {
        $user = $this->guard($request, CentralBlogAccess::PUBLISH);
        $article = DB::connection($this->centralConnection())->transaction(function () use ($article, $user): CentralArticle {
            $article = CentralArticle::query()->whereKey($article->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($article->status === 'scheduled', 409, 'Artikel ini tidak sedang terjadwal.');
            $article->forceFill([
                'status' => 'draft',
                'published_at' => null,
                'updated_by_user_id' => $user->getKey(),
            ])->save();

            $library = app(CentralMediaLibrary::class);
            $library->syncArticleReferences($article, 'published', null);
            $library->syncFeaturedReference($article, 'published', null);
            $library->syncArticleReferences($article, 'draft', $article->content);
            $library->syncFeaturedReference($article, 'draft', $article->featured_media_id);
            app(CentralArticleRevisionService::class)->record($article, 'schedule_cancelled');
            app(AuditLogger::class)->log('platform.article.schedule_cancelled', $user, $article, [
                'status' => $article->status,
                'revision' => (int) $article->editor_revision,
            ]);

            return $article->fresh();
        });

        return redirect()->to($this->editorUrl($article))->with('success', 'Jadwal artikel dibatalkan. Artikel kembali menjadi draf.');
    }

    public function withdraw(Request $request, CentralArticle $article): RedirectResponse
    {
        $user = $this->guard($request, CentralBlogAccess::PUBLISH);
        $article = DB::connection($this->centralConnection())->transaction(function () use ($article, $user): CentralArticle {
            $article = CentralArticle::query()->whereKey($article->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($article->status === 'published', 409, 'Artikel ini tidak sedang terbit.');
            $article->forceFill([
                'status' => 'draft',
                'published_at' => null,
                'updated_by_user_id' => $user->getKey(),
            ])->save();

            $library = app(CentralMediaLibrary::class);
            $library->syncArticleReferences($article, 'published', null);
            $library->syncFeaturedReference($article, 'published', null);
            $library->syncArticleReferences($article, 'draft', $article->content);
            $library->syncFeaturedReference($article, 'draft', $article->featured_media_id);
            app(CentralArticleRevisionService::class)->record($article, 'withdrawn');
            app(AuditLogger::class)->log('platform.article.withdrawn', $user, $article, [
                'status' => $article->status,
                'revision' => (int) $article->editor_revision,
            ]);

            return $article->fresh();
        });

        return redirect()->to($this->editorUrl($article))->with('success', 'Artikel ditarik dari publik dan kembali menjadi draf.');
    }

    public function uploadMedia(Request $request, CentralMediaLibrary $library): JsonResponse
    {
        $user = $this->guard($request, CentralBlogAccess::WRITE);
        $request->validate(['file' => ['required', 'file', 'max:1048576']]);
        $media = $library->storeUploadedFile($request->file('file'), $user->getKey());

        return response()->json($this->mapMedia($media), 201);
    }

    /** @return array<string, mixed> */
    private function mapArticle(CentralArticle $article): array
    {
        $isPublic = $article->isPubliclyAvailable();

        return [
            'id' => $article->getKey(),
            'title' => $article->title ?: 'Tanpa judul',
            'slug' => $article->slug ?: 'Belum ada slug',
            'excerpt' => $article->excerpt,
            'status' => $article->status,
            'status_label' => match ($article->status) {
                'published' => $isPublic ? 'Terbit' : 'Menunggu waktu terbit',
                'scheduled' => 'Terjadwal',
                default => 'Draf',
            },
            'is_public' => $isPublic,
            'has_draft_changes' => $article->hasDraftChanges(),
            'published_at' => $article->published_at?->toIso8601String(),
            'updated_at' => $article->updated_at?->toIso8601String(),
            'cover_url' => $isPublic ? $article->featuredImageUrl() : null,
            'cover_alt' => $article->featuredImageAltText(),
            'edit_url' => url('/platform/central-articles/'.$article->getKey().'/edit'),
            'public_url' => $isPublic ? route('public.blog.show', $article->slug) : null,
            'preview_url' => route('public.blog.preview', $article->getKey()),
        ];
    }

    private function editorResponse(Request $request, ?CentralArticle $article): Response
    {
        $user = $this->guard($request, $article === null ? CentralBlogAccess::WRITE : CentralBlogAccess::PREVIEW);
        if ($article !== null) {
            abort_unless(CentralBlogAccess::can($user, CentralBlogAccess::WRITE) || CentralBlogAccess::can($user, CentralBlogAccess::PREVIEW), 403);
            $article->load(['featuredMedia', 'draftFeaturedMedia']);
        }

        $payload = $article === null ? [
            'title' => '', 'slug' => '', 'excerpt' => '', 'content' => '<p></p>',
            'featured_image_url' => null, 'featured_alt_text' => '', 'featured_media_id' => null,
            'meta_title' => '', 'meta_description' => '', 'category' => '', 'tags' => [],
        ] : ($article->status === 'published' ? $article->draftPayload() : [
            'title' => $article->title,
            'slug' => $article->slug,
            'excerpt' => $article->excerpt,
            'content' => $article->content,
            'featured_image_url' => $article->featured_image_url,
            'featured_alt_text' => $article->featured_alt_text,
            'featured_media_id' => $article->featured_media_id,
            'meta_title' => $article->meta_title,
            'meta_description' => $article->meta_description,
            'category' => $article->category,
            'tags' => $article->tags ?? [],
        ]);

        return Inertia::render('Platform/BlogEditor', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('blog'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'article' => $article === null ? null : [
                'id' => $article->getKey(),
                'status' => $article->status,
                'status_label' => $article->status === 'published' ? 'Terbit' : ($article->status === 'scheduled' ? 'Terjadwal' : 'Draf'),
                'has_draft_changes' => $article->hasDraftChanges(),
                'editor_loaded_at' => app(CentralArticleConcurrencyGuard::class)->token($article),
                'public_url' => $article->isPubliclyAvailable() ? route('public.blog.show', $article->slug) : null,
                'preview_url' => route('public.blog.preview', $article->getKey()),
                'edit_url' => $this->editorUrl($article),
            ],
            'form' => $payload,
            'media' => CentralMediaFile::query()
                ->whereIn('status', ['ready', 'scanning'])
                ->latest('created_at')
                ->limit(48)
                ->get()
                ->map(fn (CentralMediaFile $media): array => $this->mapMedia($media))
                ->values()
                ->all(),
            'permissions' => [
                'write' => CentralBlogAccess::can($user, CentralBlogAccess::WRITE),
                'preview' => CentralBlogAccess::can($user, CentralBlogAccess::PREVIEW),
                'publish' => CentralBlogAccess::can($user, CentralBlogAccess::PUBLISH),
            ],
            'actions' => [
                'store' => url('/platform/central-articles'),
                'list' => url('/platform/central-articles'),
                'upload_media' => url('/platform/central-articles/media'),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function validatedEditorData(Request $request, ?CentralArticle $article = null): array
    {
        return $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:255',
                Rule::unique('central_articles', 'slug')->ignore($article?->getKey()),
            ],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string'],
            'status' => ['nullable', 'in:draft,scheduled,published'],
            'published_at' => ['nullable', 'date'],
            'featured_image_url' => ['nullable', 'string', 'max:2048'],
            'featured_alt_text' => ['nullable', 'string', 'max:500'],
            'featured_media_id' => ['nullable', 'integer', 'exists:central_media_files,id'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:100'],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['string', 'max:48'],
            'editor_loaded_at' => ['nullable', 'string'],
        ]);
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function editorFields(array $data): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        $slug = trim((string) ($data['slug'] ?? ''));

        return [
            'title' => $title !== '' ? $title : null,
            'slug' => $slug !== '' ? Str::slug($slug) : null,
            'excerpt' => filled($data['excerpt'] ?? null) ? trim((string) $data['excerpt']) : null,
            'content' => filled($data['content'] ?? null) ? (string) $data['content'] : null,
            'featured_image_url' => filled($data['featured_image_url'] ?? null) ? (string) $data['featured_image_url'] : null,
            'featured_alt_text' => filled($data['featured_alt_text'] ?? null) ? trim((string) $data['featured_alt_text']) : null,
            'featured_media_id' => filled($data['featured_media_id'] ?? null) ? (int) $data['featured_media_id'] : null,
            'meta_title' => filled($data['meta_title'] ?? null) ? trim((string) $data['meta_title']) : null,
            'meta_description' => filled($data['meta_description'] ?? null) ? trim((string) $data['meta_description']) : null,
            'category' => filled($data['category'] ?? null) ? Str::squish((string) $data['category']) : null,
            'tags' => collect($data['tags'] ?? [])
                ->map(fn ($tag): string => Str::lower(Str::squish((string) $tag)))
                ->filter()
                ->unique()
                ->take(10)
                ->values()
                ->all(),
        ];
    }

    /** @param array<string, mixed> $data */
    private function assertPublicationData(array $data): void
    {
        $errors = [];
        if (blank(trim((string) ($data['title'] ?? '')))) {
            $errors['title'] = 'Judul wajib diisi sebelum artikel diterbitkan.';
        }
        if (blank(trim((string) ($data['slug'] ?? '')))) {
            $errors['slug'] = 'Slug URL wajib diisi sebelum artikel diterbitkan.';
        }
        $content = preg_replace('/\s+/u', '', strip_tags((string) ($data['content'] ?? ''))) ?? '';
        if ($content === '') {
            $errors['content'] = 'Isi artikel wajib diisi sebelum artikel diterbitkan.';
        }
        if (($data['status'] ?? null) === 'scheduled' && (! filled($data['published_at'] ?? null) || ! Carbon::parse((string) $data['published_at'])->isFuture())) {
            $errors['published_at'] = 'Waktu jadwal harus berada di masa depan.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** @return array<string, mixed> */
    private function mapMedia(CentralMediaFile $media): array
    {
        return [
            'id' => $media->getKey(),
            'key' => $media->key,
            'name' => $media->original_name,
            'mime_type' => $media->mime_type,
            'status' => $media->status,
            'alt_text' => $media->alt_text,
            'preview_url' => route('public.blog.media', ['key' => $media->key]),
        ];
    }

    private function editorUrl(CentralArticle $article): string
    {
        return url('/platform/central-articles/'.$article->getKey().'/edit');
    }

    private function centralConnection(): string
    {
        return (string) config('tenancy.database.central_connection', config('database.default'));
    }

    private function guard(Request $request, string $permission): User
    {
        $user = $request->user();
        abort_unless(CentralBlogAccess::can($user, $permission), 403);

        return $user;
    }

    private function canList(?User $user): bool
    {
        return CentralBlogAccess::can($user, CentralBlogAccess::WRITE)
            || CentralBlogAccess::can($user, CentralBlogAccess::PREVIEW)
            || CentralBlogAccess::can($user, CentralBlogAccess::PUBLISH);
    }
}
