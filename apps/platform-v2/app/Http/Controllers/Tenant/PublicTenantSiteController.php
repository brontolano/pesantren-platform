<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ModuleCatalogItem;
use App\Models\Organization;
use App\Models\TenantDomain;
use App\Models\TenantModuleEntitlement;
use App\Models\TenantSitePage;
use App\Models\TenantSiteProfile;
use App\Services\Tenancy\PublicTenantSiteCache;
use App\Services\Tenancy\TenantConnection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicTenantSiteController extends Controller
{
    public function root(Request $request, TenantConnection $connections): View|RedirectResponse
    {
        $domain = TenantDomain::query()->where('domain', strtolower(rtrim($request->getHost(), '.')))->where('purpose', 'public')->first();
        if (! $domain) {
            return redirect($this->centralPublicUrl(route('platform.dashboard', [], false)));
        }

        return $this->showForPublicDomain($domain, $connections, $request);
    }

    public function show(string $organizationSlug, TenantConnection $connections, Request $request): View
    {
        [$organization, $profile] = $this->publishedProfile($organizationSlug, $connections);
        $customPublicDomain = $this->usesPublicDomain($organization, $request);

        return view('tenant.public-site', [
            'organization' => $organization,
            'profile' => $profile,
            'logoUrl' => ! empty($profile['logo_path']) ? ($customPublicDomain ? $request->getSchemeAndHttpHost().'/logo' : $this->centralPublicUrl(route('tenant.sites.logo', $organization->slug, false))) : null,
            'siteUrl' => $customPublicDomain ? $request->getSchemeAndHttpHost().'/' : $this->centralPublicUrl(route('tenant.sites.show', $organization->slug, false)),
            'pages' => $this->publicNavigation($organization, $connections, $customPublicDomain, $request),
            'customPublicDomain' => $customPublicDomain,
        ]);
    }

    public function showCustomDomainPage(string $pageSlug, Request $request, TenantConnection $connections): View
    {
        $domain = $this->verifiedPublicDomain($request);

        return $this->showPage($domain->organization->slug, $pageSlug, $connections, $request);
    }

    public function showCustomDomainLogo(Request $request, TenantConnection $connections): BinaryFileResponse
    {
        $domain = $this->verifiedPublicDomain($request);

        return $this->logo($domain->organization->slug, $connections);
    }

    public function showPage(string $organizationSlug, string $pageSlug, TenantConnection $connections, Request $request): View
    {
        [$organization, $profile] = $this->publishedProfile($organizationSlug, $connections);
        $customPublicDomain = $this->usesPublicDomain($organization, $request);
        $snapshot = PublicTenantSiteCache::page($organization, $pageSlug, function () use ($organization, $pageSlug, $connections): array {
            $connections->forOrganization($organization);
            try {
                $page = TenantSitePage::query()->where('slug', $pageSlug)->with('publishedRevision')->firstOrFail();
                abort_unless($page->publishedRevision, 404);

                return $page->publishedRevision->snapshot;
            } finally {
                $connections->clear();
            }
        });

        return view('tenant.public-site-page', [
            'organization' => $organization,
            'profile' => $profile,
            'page' => $snapshot,
            'logoUrl' => ! empty($profile['logo_path']) ? ($customPublicDomain ? $request->getSchemeAndHttpHost().'/logo' : $this->centralPublicUrl(route('tenant.sites.logo', $organization->slug, false))) : null,
            'siteUrl' => $customPublicDomain ? $request->getSchemeAndHttpHost().'/' : $this->centralPublicUrl(route('tenant.sites.show', $organization->slug, false)),
            'pageUrl' => $customPublicDomain ? $request->getSchemeAndHttpHost().'/p/'.$pageSlug : $this->centralPublicUrl(route('tenant.sites.pages.show', [$organization->slug, $pageSlug], false)),
            'pages' => $this->publicNavigation($organization, $connections, $customPublicDomain, $request),
            'customPublicDomain' => $customPublicDomain,
        ]);
    }

    private function showForPublicDomain(TenantDomain $domain, TenantConnection $connections, Request $request): View
    {
        return $this->show($domain->organization->slug, $connections, $request);
    }

    private function verifiedPublicDomain(Request $request): TenantDomain
    {
        return TenantDomain::query()
            ->where('domain', strtolower(rtrim($request->getHost(), '.')))
            ->where('purpose', 'public')
            ->whereNotNull('verified_at')
            ->with('organization')
            ->firstOrFail();
    }

    private function usesPublicDomain(Organization $organization, Request $request): bool
    {
        return TenantDomain::query()
            ->where('organization_id', $organization->getKey())
            ->where('domain', strtolower(rtrim($request->getHost(), '.')))
            ->where('purpose', 'public')
            ->whereNotNull('verified_at')
            ->exists();
    }

    public function logo(string $organizationSlug, TenantConnection $connections): BinaryFileResponse
    {
        [$organization, $profile] = $this->publishedProfile($organizationSlug, $connections);
        $logoPath = $profile['logo_path'] ?? null;
        abort_unless(is_string($logoPath) && str_starts_with($logoPath, 'branding/'), 404);

        $connections->forOrganization($organization);
        try {
            abort_unless(Storage::disk('tenant')->exists($logoPath), 404);

            return response()->file(Storage::disk('tenant')->path($logoPath), [
                'Cache-Control' => 'public, max-age='.PublicTenantSiteCache::TTL_SECONDS,
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } finally {
            $connections->clear();
        }
    }

    private function publishedProfile(string $organizationSlug, TenantConnection $connections): array
    {
        $organization = Organization::query()->where('slug', $organizationSlug)
            ->where('setup_state', 'ready')->where('service_state', 'active')
            ->whereHas('domains', fn ($query) => $query->whereColumn('tenant_domains.domain', 'organizations.canonical_domain')->where('purpose', 'login')->where('is_canonical', true)->whereNotNull('verified_at'))
            ->firstOrFail();
        $module = ModuleCatalogItem::query()->where('key', 'identity')->where('available', true)->where('implemented', true)->first();
        abort_unless($module && TenantModuleEntitlement::query()
            ->where('organization_id', $organization->getKey())
            ->where('module_catalog_item_id', $module->getKey())
            ->exists(), 404);

        $profile = PublicTenantSiteCache::profile($organization, function () use ($organization, $connections): array {
            $connections->forOrganization($organization);
            try {
                $profile = TenantSiteProfile::query()->with('publishedRevision')->find(1);
                abort_unless($profile?->publishedRevision, 404);

                return $profile->publishedRevision->snapshot;
            } finally {
                $connections->clear();
            }
        });

        return [$organization, $profile];
    }

    private function publishedNavigation(Organization $organization, TenantConnection $connections): array
    {
        return PublicTenantSiteCache::navigation($organization, function () use ($organization, $connections): array {
            $connections->forOrganization($organization);
            try {
                return TenantSitePage::query()->whereNotNull('published_revision_id')
                    ->with('publishedRevision')
                    ->orderBy('slug')
                    ->limit(30)
                    ->get()
                    ->map(fn (TenantSitePage $page): ?array => $page->publishedRevision?->snapshot)
                    ->filter(fn (?array $snapshot): bool => $snapshot !== null && (bool) ($snapshot['show_in_navigation'] ?? false))
                    ->values()
                    ->all();
            } finally {
                $connections->clear();
            }
        });
    }

    private function publicNavigation(Organization $organization, TenantConnection $connections, bool $customPublicDomain, Request $request): array
    {
        return array_map(function (array $page) use ($organization, $customPublicDomain, $request): array {
            $relativeUrl = $customPublicDomain
                ? $request->getSchemeAndHttpHost().'/p/'.$page['slug']
                : $this->centralPublicUrl(route('tenant.sites.pages.show', [$organization->slug, $page['slug']], false));

            return [...$page, 'url' => $relativeUrl];
        }, $this->publishedNavigation($organization, $connections));
    }

    private function centralPublicUrl(string $path): string
    {
        return rtrim((string) config('app.url', 'http://localhost'), '/').'/'.ltrim($path, '/');
    }
}
