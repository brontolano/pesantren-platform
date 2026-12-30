<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformDomainHealth;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

final class PlatformDomainWebsiteController extends Controller
{
    public function __invoke(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $user = $request->user();

        abort_unless($user?->isPlatformSuperAdmin(), 403);
        $page = base_path('frontend/central/out/platform/domain-website/index.html');
        abort_unless(is_file($page), 404);
        $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
        return response($html)->header('Cache-Control', 'private, no-store');
    }

    public function data(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isPlatformSuperAdmin(), 403);
        $rows = PlatformDomainHealth::query()->with('tenant:id,name')->orderBy('domain')->limit(500)->get()->map(fn (PlatformDomainHealth $h): array => ['id'=>$h->getKey(),'tenant'=>$h->tenant?->name ?: 'Platform','domain'=>$h->domain,'domain_type'=>$h->domain_type,'status'=>$h->status,'status_label'=>self::statusLabel($h->status),'response_ms'=>$h->response_ms,'http_status'=>$h->http_status,'last_checked_at'=>optional($h->last_checked_at)?->toIso8601String(),'active_issue'=>$h->active_issue_key])->values();
        $base=PlatformDomainHealth::query(); return response()->json(['ok'=>true,'data'=>['rows'=>$rows,'summary'=>['total'=>$base->count(),'normal'=>(clone $base)->where('status','normal')->count(),'attention'=>(clone $base)->problematic()->count(),'last_checked_at'=>(clone $base)->max('last_checked_at')]]])->header('Cache-Control','private, no-store');
    }

    private static function statusLabel(?string $status): string
    {
        return match ($status) {
            'normal' => 'Normal',
            'monitoring' => 'Dalam pemantauan',
            'slow' => 'Lambat',
            'dns_mismatch' => 'DNS salah arah',
            'https_expired' => 'HTTPS bermasalah',
            'unavailable' => 'Tidak dapat diakses',
            default => 'Belum ada data',
        };
    }
}
