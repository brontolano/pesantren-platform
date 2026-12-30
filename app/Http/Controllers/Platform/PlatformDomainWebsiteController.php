<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformDomainHealth;
use App\Support\PlatformNavigation;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformDomainWebsiteController extends Controller
{
    public function __invoke(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        $user = $request->user();

        abort_unless($user?->isPlatformSuperAdmin(), 403);
        $page = base_path('frontend/central/out/platform/domain-website/index.html');
        if (is_file($page) && ! $request->header('X-Inertia')) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }

        $status = $request->string('status')->toString();
        $status = in_array($status, [
            'normal', 'attention', 'monitoring', 'slow', 'dns_mismatch', 'https_expired', 'unavailable',
        ], true) ? $status : 'all';

        $domainType = $request->string('domainType')->toString();
        $domainType = in_array($domainType, ['website', 'subdomain'], true) ? $domainType : 'all';

        $search = trim($request->string('search')->toString());
        $search = mb_substr($search, 0, 120);

        $query = PlatformDomainHealth::query()->with('tenant');

        if ($status === 'attention') {
            $query->problematic();
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($domainType !== 'all') {
            $query->where('domain_type', $domainType);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('domain', 'like', '%'.$search.'%')
                    ->orWhere('active_issue_key', 'like', '%'.$search.'%')
                    ->orWhereHas('tenant', fn ($tenantQuery) => $tenantQuery->where('name', 'like', '%'.$search.'%'));
            });
        }

        $statusOrder = "CASE status
            WHEN 'dns_mismatch' THEN 1
            WHEN 'https_expired' THEN 2
            WHEN 'unavailable' THEN 3
            WHEN 'slow' THEN 4
            WHEN 'monitoring' THEN 5
            WHEN 'normal' THEN 6
            ELSE 7 END";

        $rows = $query
            ->orderByRaw($statusOrder)
            ->orderBy('domain')
            ->limit(500)
            ->get()
            ->map(function (PlatformDomainHealth $health): array {
                $probe = is_array($health->evidence) ? ($health->evidence[0] ?? null) : null;
                $expectedDnsTargets = (array) data_get($probe, 'dns_expected_addresses', []);
                $dnsStatus = match (data_get($probe, 'dns_ok')) {
                    true => $expectedDnsTargets === [] ? 'Ada record DNS' : 'Sesuai target',
                    false => $expectedDnsTargets === [] ? 'Tidak ditemukan' : 'Tidak sesuai target',
                    default => is_array($probe) ? 'Belum ada data' : 'Belum diperiksa',
                };
                $httpsStatus = match (data_get($probe, 'https_ok')) {
                    true => 'Sertifikat valid',
                    false => 'Sertifikat bermasalah',
                    default => is_array($probe) ? 'Tidak diperiksa' : 'Belum diperiksa',
                };

                return [
                    'id' => $health->getKey(),
                    'tenant_id' => $health->tenant_id,
                    'tenant_url' => $health->tenant_id ? url('/platform/tenants/'.$health->tenant_id) : null,
                    'tenant' => $health->tenant?->name ?: 'Platform',
                    'domain' => $health->domain,
                    'domain_type' => $health->domain_type,
                    'status' => $health->status,
                    'status_label' => self::statusLabel($health->status),
                    'dns_status' => $dnsStatus,
                    'https_status' => $httpsStatus,
                    'response_ms' => $health->response_ms,
                    'http_status' => $health->http_status,
                    'https_expires_at' => optional($health->https_expires_at)?->toIso8601String(),
                    'last_checked_at' => optional($health->last_checked_at)?->toIso8601String(),
                    'active_issue' => $health->active_issue_key,
                    'fallback_active' => (bool) $health->fallback_active,
                    'fallback_domain' => $health->fallback_domain,
                ];
            })
            ->values();

        $summaryQuery = PlatformDomainHealth::query();

        return Inertia::render('Platform/DomainWebsite', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('domains'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'domains' => $rows,
            'summary' => [
                'total' => (clone $summaryQuery)->count(),
                'normal' => (clone $summaryQuery)->where('status', 'normal')->count(),
                'attention' => (clone $summaryQuery)->problematic()->count(),
                'last_checked_at' => (clone $summaryQuery)->max('last_checked_at'),
            ],
            'filters' => [
                'status' => $status,
                'domainType' => $domainType,
                'search' => $search,
            ],
        ]);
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
