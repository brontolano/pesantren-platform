<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\CentralMediaFile;
use App\Models\CentralMediaUploadAttempt;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CentralMediaLibrary;
use App\Support\CentralBlogAccess;
use App\Support\PlatformNavigation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformMediaController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->guard($request, CentralBlogAccess::PREVIEW);
        $page = base_path('frontend/central/out/platform/media/index.html');
        if (is_file($page) && ! $request->header('X-Inertia')) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }
        $query = CentralMediaFile::query()->withCount('references')->latest('created_at');
        $search = trim($request->string('q')->toString());
        $kind = $request->string('kind')->toString();
        $status = $request->string('status')->toString();

        $query
            ->when($search !== '', fn ($query) => $query->where(function ($nested) use ($search): void {
                $nested->where('original_name', 'like', '%'.$search.'%')->orWhere('alt_text', 'like', '%'.$search.'%');
            }))
            ->when(in_array($kind, ['image', 'document', 'audio', 'video'], true), fn ($query) => $query->where('mime_type', 'like', $kind === 'document' ? 'application/%' : $kind.'/%'))
            ->when(in_array($status, ['ready', 'scanning', 'rejected'], true), fn ($query) => $query->where('status', $status));

        $paginator = $query->paginate(24)->withQueryString();
        $paginator->setCollection($paginator->getCollection()->map(fn (CentralMediaFile $media): array => $this->mapMedia($media)));
        $base = CentralMediaFile::query();

        return Inertia::render('Platform/Media', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('blog'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'filters' => ['q' => $search, 'kind' => $kind ?: 'all', 'status' => $status ?: 'all'],
            'summary' => [
                'all' => (clone $base)->count(),
                'ready' => (clone $base)->where('status', 'ready')->count(),
                'scanning' => (clone $base)->where('status', 'scanning')->count(),
                'used' => (clone $base)->whereHas('references')->count(),
                'failed_uploads' => CentralMediaUploadAttempt::query()->whereIn('status', [
                    CentralMediaUploadAttempt::STATUS_FAILED,
                    CentralMediaUploadAttempt::STATUS_REJECTED,
                    CentralMediaUploadAttempt::STATUS_EXHAUSTED,
                    CentralMediaUploadAttempt::STATUS_EXPIRED,
                ])->count(),
            ],
            'media' => $paginator,
            'permissions' => [
                'write' => CentralBlogAccess::can($user, CentralBlogAccess::WRITE),
                'preview' => CentralBlogAccess::can($user, CentralBlogAccess::PREVIEW),
                'settings' => $user->isPlatformSuperAdmin(),
            ],
            'actions' => [
                'upload' => url('/platform/central-media-files'),
                'list' => url('/platform/central-articles'),
                'settings' => route('filament.admin.pages.platform-media-storage-settings'),
                'failed_uploads' => url('/platform/central-media-upload-attempts'),
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $this->guard($request, CentralBlogAccess::PREVIEW); $base=CentralMediaFile::query();
        $rows=(clone $base)->withCount('references')->latest('created_at')->limit(100)->get()->map(fn(CentralMediaFile $media):array=>$this->mapMedia($media))->values();
        return response()->json(['ok'=>true,'data'=>['rows'=>$rows,'summary'=>['all'=>$base->count(),'ready'=>(clone $base)->where('status','ready')->count(),'scanning'=>(clone $base)->where('status','scanning')->count(),'used'=>(clone $base)->whereHas('references')->count()]]])->header('Cache-Control','private,no-store');
    }

    public function upload(Request $request, CentralMediaLibrary $library): JsonResponse
    {
        $user = $this->guard($request, CentralBlogAccess::WRITE);
        $request->validate(['file' => ['required', 'file', 'max:1048576'], 'alt_text' => ['nullable', 'string', 'max:500']]);
        $altText = filled($request->input('alt_text')) ? trim((string) $request->input('alt_text')) : null;
        $media = $library->storeUploadedFile($request->file('file'), $user->getKey(), $altText);

        return response()->json($this->mapMedia($media), 201);
    }

    public function update(Request $request, CentralMediaFile $media): RedirectResponse
    {
        $user = $this->guard($request, CentralBlogAccess::WRITE);
        $data = $request->validate(['alt_text' => ['nullable', 'string', 'max:500']]);
        $altText = filled($data['alt_text'] ?? null) ? trim((string) $data['alt_text']) : null;
        $central = (string) config('tenancy.database.central_connection', config('database.default'));
        DB::connection($central)->transaction(function () use ($media, $altText, $user): void {
            $media = CentralMediaFile::query()->whereKey($media->getKey())->lockForUpdate()->firstOrFail();
            $changed = (string) $media->alt_text !== (string) $altText;
            $media->forceFill(['alt_text' => $altText])->save();
            app(AuditLogger::class)->log('platform.media.alt_text_updated', $user, $media, [
                'changed' => $changed,
            ]);
        });

        return back()->with('success', 'Metadata media diperbarui.');
    }

    /** @return array<string, mixed> */
    private function mapMedia(CentralMediaFile $media): array
    {
        return [
            'id' => $media->getKey(),
            'key' => $media->key,
            'name' => $media->original_name,
            'mime_type' => $media->mime_type,
            'kind' => $this->kind($media->mime_type),
            'size_bytes' => (int) $media->size_bytes,
            'size_label' => $this->humanBytes((int) $media->size_bytes),
            'dimensions' => $media->width && $media->height ? $media->width.' × '.$media->height.' px' : null,
            'duration' => $media->duration_seconds !== null ? gmdate('H:i:s', (int) $media->duration_seconds) : null,
            'status' => $media->status,
            'status_label' => match ($media->status) {
                'ready' => 'Siap dipakai', 'scanning' => 'Sedang dipindai', 'rejected' => 'Ditolak scanner', default => Str::headline((string) $media->status)
            },
            'alt_text' => $media->alt_text,
            'references_count' => (int) ($media->references_count ?? $media->references()->count()),
            'preview_url' => route('public.blog.media', ['key' => $media->key]),
            'created_at' => $media->created_at?->toIso8601String(),
        ];
    }

    private function guard(Request $request, string $permission): User
    {
        $user = $request->user();
        abort_unless(CentralBlogAccess::can($user, $permission) || CentralBlogAccess::can($user, CentralBlogAccess::WRITE), 403);

        return $user;
    }

    private function kind(string $mime): string
    {
        return match (true) {
            str_starts_with($mime, 'image/') => 'image',
            str_starts_with($mime, 'audio/') => 'audio',
            str_starts_with($mime, 'video/') => 'video',
            default => 'document',
        };
    }

    private function humanBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return number_format($bytes / 1024 / 1024, 1, ',', '.').' MB';
    }
}
