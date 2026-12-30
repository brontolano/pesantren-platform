<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\CentralMediaUploadAttempt;
use App\Services\CentralMediaLibrary;
use App\Support\CentralBlogAccess;
use App\Support\PlatformNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformMediaUploadAttemptController extends Controller
{
    private const STATUSES = [
        CentralMediaUploadAttempt::STATUS_FAILED,
        CentralMediaUploadAttempt::STATUS_REJECTED,
        CentralMediaUploadAttempt::STATUS_EXHAUSTED,
        CentralMediaUploadAttempt::STATUS_EXPIRED,
    ];

    public function index(Request $request): Response
    {
        $user = $this->guard($request);
        $page=base_path('frontend/central/out/platform/media-attempts/index.html'); if(is_file($page)&&!$request->header('X-Inertia')){ $html=str_replace('</head>','<meta name="csrf-token" content="'.e(csrf_token()).'"></head>',file_get_contents($page)); return response($html)->header('Cache-Control','private,no-store'); }
        $search = trim($request->string('q')->toString());
        $status = $request->string('status')->toString();
        $query = CentralMediaUploadAttempt::query()
            ->whereIn('status', self::STATUSES)
            ->when($search !== '', fn ($query) => $query->where(function ($nested) use ($search): void {
                $nested->where('original_name', 'like', '%'.$search.'%')->orWhere('failure_reason', 'like', '%'.$search.'%');
            }))
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->latest('created_at');

        $attempts = $query->paginate(20)->withQueryString();
        $attempts->setCollection($attempts->getCollection()->map(fn (CentralMediaUploadAttempt $attempt): array => $this->mapAttempt($attempt)));

        return Inertia::render('Platform/MediaUploadAttempts', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('blog', $user),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl($user),
            'filters' => ['q' => $search, 'status' => in_array($status, self::STATUSES, true) ? $status : 'all'],
            'summary' => [
                'all' => CentralMediaUploadAttempt::query()->whereIn('status', self::STATUSES)->count(),
                'retryable' => CentralMediaUploadAttempt::query()->where('status', CentralMediaUploadAttempt::STATUS_FAILED)->count(),
            ],
            'attempts' => $attempts,
            'actions' => ['library' => url('/platform/central-media-files')],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $this->guard($request); $base=CentralMediaUploadAttempt::query()->whereIn('status',self::STATUSES); $rows=(clone $base)->latest('created_at')->limit(100)->get()->map(fn(CentralMediaUploadAttempt $a):array=>$this->mapAttempt($a))->values();
        return response()->json(['ok'=>true,'data'=>['rows'=>$rows,'summary'=>['all'=>$base->count(),'retryable'=>(clone $base)->where('status',CentralMediaUploadAttempt::STATUS_FAILED)->count()]]])->header('Cache-Control','private,no-store');
    }

    public function retry(Request $request, CentralMediaUploadAttempt $attempt, CentralMediaLibrary $library): RedirectResponse
    {
        $this->guard($request);
        $result = $library->retryRegistration($attempt->token);

        return back()->with(
            $result['status'] === CentralMediaUploadAttempt::STATUS_REGISTERED ? 'success' : 'error',
            $result['message'],
        );
    }

    /** @return array<string, mixed> */
    private function mapAttempt(CentralMediaUploadAttempt $attempt): array
    {
        $maxAttempts = max(1, (int) config('central_media.registration_retry_max_attempts', 3));

        return [
            'id' => $attempt->getKey(),
            'name' => $attempt->original_name,
            'status' => $attempt->status,
            'status_label' => match ($attempt->status) {
                CentralMediaUploadAttempt::STATUS_FAILED => 'Gagal, dapat dicoba lagi',
                CentralMediaUploadAttempt::STATUS_REJECTED => 'Gagal permanen, unggah ulang',
                CentralMediaUploadAttempt::STATUS_EXHAUSTED => 'Batas retry tercapai, unggah ulang',
                CentralMediaUploadAttempt::STATUS_EXPIRED => 'Kedaluwarsa, unggah ulang',
                default => $attempt->status,
            },
            'reason' => $attempt->failure_reason ?: 'Belum ada alasan terukur.',
            'attempts' => (int) $attempt->attempts,
            'expires_at' => $attempt->expires_at?->toIso8601String(),
            'created_at' => $attempt->created_at?->toIso8601String(),
            'can_retry' => $attempt->status === CentralMediaUploadAttempt::STATUS_FAILED
                && $attempt->expires_at?->isFuture()
                && $attempt->attempts < $maxAttempts,
            'retry_url' => url('/platform/central-media-upload-attempts/'.$attempt->getKey().'/retry'),
        ];
    }

    private function guard(Request $request): \App\Models\User
    {
        $user = $request->user();
        abort_unless(CentralBlogAccess::can($user, CentralBlogAccess::WRITE), 403);

        return $user;
    }
}
