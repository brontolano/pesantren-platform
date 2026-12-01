<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\ModuleCatalogItem;
use App\Models\Organization;
use App\Models\TenantModuleEntitlement;
use App\Models\TenantSitePage;
use App\Models\TenantSitePageRevision;
use App\Models\TenantSiteProfile;
use App\Services\Tenancy\PublicTenantSiteCache;
use App\Services\Tenancy\TenantConnection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TenantSitePageController extends Controller
{
    public function index(): View
    {
        $organization = app('current-organization');
        $this->ensureIdentityModuleEnabled($organization);

        return view('tenant.site-pages.index', [
            'organization' => $organization,
            'pages' => TenantSitePage::query()->with('publishedRevision')->orderBy('slug')->paginate(20),
        ]);
    }

    public function create(): View
    {
        $organization = app('current-organization');
        $this->ensureIdentityModuleEnabled($organization);

        return view('tenant.site-pages.editor', [
            'organization' => $organization,
            'page' => null,
            'revisions' => collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $organization = app('current-organization');
        $this->ensureIdentityModuleEnabled($organization);
        $data = $this->validatedPage($request);
        $this->ensureUniqueSlug($data['slug']);

        $page = TenantSitePage::query()->create([
            'slug' => $data['slug'],
            'draft_snapshot' => $this->snapshot($data),
            'draft_version' => 1,
        ]);
        $this->audit($organization, $request, 'cms.site_page_draft_created', $page, ['draft_version' => 1]);

        return redirect()->route('tenant.site-pages.edit', $page->getKey())
            ->with('success', 'Draf halaman tersimpan. Halaman belum tampil di situs publik.');
    }

    public function edit(int $pageId): View
    {
        $organization = app('current-organization');
        $this->ensureIdentityModuleEnabled($organization);
        $page = TenantSitePage::query()->with('publishedRevision')->findOrFail($pageId);

        return view('tenant.site-pages.editor', [
            'organization' => $organization,
            'page' => $page,
            'revisions' => $page->revisions()->latest('published_at')->limit(12)->get(),
        ]);
    }

    public function update(int $pageId, Request $request): RedirectResponse
    {
        $organization = app('current-organization');
        $this->ensureIdentityModuleEnabled($organization);
        $page = TenantSitePage::query()->findOrFail($pageId);
        $data = $this->validatedPage($request);
        $this->ensureUniqueSlug($data['slug'], $page->getKey());
        $submittedVersion = $request->integer('draft_version');
        abort_unless($submittedVersion > 0, 422, 'Versi draf tidak valid. Muat ulang halaman sebelum menyimpan.');

        DB::connection('tenant')->transaction(function () use ($page, $data, $submittedVersion): void {
            $locked = TenantSitePage::query()->lockForUpdate()->findOrFail($page->getKey());
            abort_if($locked->draft_version !== $submittedVersion, 409, 'Draf berubah di sesi lain. Muat ulang sebelum menyimpan.');
            $locked->forceFill([
                'slug' => $data['slug'],
                'draft_snapshot' => $this->snapshot($data),
                'draft_version' => $locked->draft_version + 1,
            ])->save();
        });

        $page->refresh();
        $this->audit($organization, $request, 'cms.site_page_draft_saved', $page, ['draft_version' => $page->draft_version]);

        return back()->with('success', 'Draf halaman tersimpan. Perubahan belum tampil di situs publik.');
    }

    public function createPreview(int $pageId, Request $request): RedirectResponse
    {
        $organization = app('current-organization');
        $this->ensureIdentityModuleEnabled($organization);
        $page = TenantSitePage::query()->findOrFail($pageId);
        $token = Str::random(64);
        $request->session()->put($this->previewSessionKey($token), [
            'page_id' => $page->getKey(),
            'draft_version' => $page->draft_version,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->route('tenant.site-pages.preview', [$page->getKey(), $token]);
    }

    public function preview(int $pageId, string $token, Request $request, TenantConnection $connections): View
    {
        $organization = app('current-organization');
        $this->ensureIdentityModuleEnabled($organization);
        $page = TenantSitePage::query()->with('publishedRevision')->findOrFail($pageId);
        $preview = $this->validPreview($page, $token, $request);
        $connections->forOrganization($organization);
        try {
            $profile = TenantSiteProfile::query()->with('publishedRevision')->find(1);
            $profileSnapshot = $profile?->publishedRevision?->snapshot ?? $profile?->draft_profile ?? [];
        } finally {
            $connections->clear();
        }

        return view('tenant.site-pages.preview', [
            'organization' => $organization,
            'page' => $page,
            'profile' => $profileSnapshot,
            'snapshot' => $page->draft_snapshot,
            'changedFields' => $this->changedFields($page->draft_snapshot, $page->publishedRevision?->snapshot),
            'token' => $token,
            'expiresAt' => $preview['expires_at'],
            'publicUrl' => route('tenant.sites.pages.show', [$organization->slug, $page->slug]),
        ]);
    }

    public function publish(int $pageId, string $token, Request $request): RedirectResponse
    {
        $request->validate(['confirmation' => ['accepted']]);
        $organization = app('current-organization');
        $this->ensureIdentityModuleEnabled($organization);
        $page = TenantSitePage::query()->findOrFail($pageId);
        $previousSlug = $page->publishedRevision?->snapshot['slug'] ?? $page->slug;
        $preview = $this->validPreview($page, $token, $request);
        $actorId = (int) $request->user('tenant')->getAuthIdentifier();

        $revision = DB::connection('tenant')->transaction(function () use ($page, $preview, $actorId): TenantSitePageRevision {
            $locked = TenantSitePage::query()->lockForUpdate()->findOrFail($page->getKey());
            abort_if($locked->draft_version !== $preview['draft_version'], 409, 'Draf halaman berubah setelah pratinjau dibuat.');

            $revision = $locked->revisions()->create([
                'draft_version' => $locked->draft_version,
                'snapshot' => $locked->draft_snapshot,
                'published_by_tenant_admin_id' => $actorId,
                'published_at' => now(),
            ]);
            $locked->forceFill([
                'published_revision_id' => $revision->getKey(),
                'published_at' => $revision->published_at,
            ])->save();

            return $revision;
        });

        PublicTenantSiteCache::forgetPage($organization, $previousSlug);
        PublicTenantSiteCache::forgetPage($organization, $page->slug);
        PublicTenantSiteCache::forgetNavigation($organization);

        $page->refresh();
        $this->audit($organization, $request, 'cms.site_page_published', $page, [
            'draft_version' => $revision->draft_version,
            'revision_id' => $revision->getKey(),
        ]);
        $request->session()->forget($this->previewSessionKey($token));

        return redirect()->route('tenant.site-pages.edit', $page->getKey())->with('success', 'Halaman diterbitkan. Versi sebelumnya tetap tersedia untuk dipulihkan.');
    }

    public function restore(int $pageId, int $revisionId, Request $request): RedirectResponse
    {
        $request->validate(['confirmation' => ['accepted']]);
        $organization = app('current-organization');
        $this->ensureIdentityModuleEnabled($organization);
        $page = TenantSitePage::query()->findOrFail($pageId);
        $previousSlug = $page->publishedRevision?->snapshot['slug'] ?? $page->slug;
        $actorId = (int) $request->user('tenant')->getAuthIdentifier();

        $revision = DB::connection('tenant')->transaction(function () use ($page, $revisionId, $actorId): TenantSitePageRevision {
            $locked = TenantSitePage::query()->lockForUpdate()->findOrFail($page->getKey());
            $source = $locked->revisions()->findOrFail($revisionId);
            $this->ensureUniqueSlug($source->snapshot['slug'], $locked->getKey());
            $newVersion = $locked->draft_version + 1;
            $restored = $locked->revisions()->create([
                'draft_version' => $newVersion,
                'snapshot' => $source->snapshot,
                'published_by_tenant_admin_id' => $actorId,
                'published_at' => now(),
            ]);
            $locked->forceFill([
                'slug' => $source->snapshot['slug'],
                'draft_snapshot' => $source->snapshot,
                'draft_version' => $newVersion,
                'published_revision_id' => $restored->getKey(),
                'published_at' => $restored->published_at,
            ])->save();

            return $restored;
        });

        PublicTenantSiteCache::forgetPage($organization, $previousSlug);
        PublicTenantSiteCache::forgetPage($organization, $revision->snapshot['slug']);
        PublicTenantSiteCache::forgetNavigation($organization);

        $page->refresh();
        $this->audit($organization, $request, 'cms.site_page_revision_restored', $page, [
            'source_revision_id' => $revisionId,
            'revision_id' => $revision->getKey(),
            'draft_version' => $revision->draft_version,
        ]);

        return redirect()->route('tenant.site-pages.edit', $page->getKey())->with('success', 'Versi halaman dipulihkan sebagai versi baru. Riwayat lama tetap tersimpan.');
    }

    private function validatedPage(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:160'],
            'slug' => ['required', 'string', 'min:2', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'description' => ['nullable', 'string', 'max:160'],
            'body' => ['required', 'string', 'min:1', 'max:12000'],
            'show_in_navigation' => ['nullable', 'boolean'],
        ]);
        $data['title'] = trim($data['title']);
        $data['slug'] = strtolower(trim($data['slug']));
        $data['description'] = trim((string) ($data['description'] ?? ''));
        $data['body'] = trim($data['body']);
        $data['show_in_navigation'] = $request->boolean('show_in_navigation');

        return $data;
    }

    private function snapshot(array $data): array
    {
        return [
            'title' => $data['title'],
            'slug' => $data['slug'],
            'description' => $data['description'],
            'body' => $data['body'],
            'show_in_navigation' => (bool) $data['show_in_navigation'],
        ];
    }

    private function ensureUniqueSlug(string $slug, ?int $exceptPageId = null): void
    {
        $exists = TenantSitePage::query()->where('slug', $slug)
            ->when($exceptPageId, fn ($query) => $query->where('id', '<>', $exceptPageId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['slug' => 'Alamat halaman tersebut sudah dipakai. Pilih alamat lain.']);
        }
    }

    private function validPreview(TenantSitePage $page, string $token, Request $request): array
    {
        $key = $this->previewSessionKey($token);
        $preview = $request->session()->get($key);
        abort_unless(is_array($preview)
            && (int) ($preview['page_id'] ?? 0) === (int) $page->getKey()
            && (int) ($preview['expires_at'] ?? 0) >= now()->timestamp, 404);
        abort_if((int) $preview['draft_version'] !== $page->draft_version, 409, 'Draf halaman berubah setelah pratinjau dibuat. Buat pratinjau baru.');

        return $preview;
    }

    private function changedFields(array $draft, ?array $published): array
    {
        if ($published === null) {
            return ['Halaman publik baru'];
        }

        $labels = [
            'title' => 'Judul',
            'slug' => 'Alamat halaman',
            'description' => 'Deskripsi mesin pencari',
            'body' => 'Isi halaman',
            'show_in_navigation' => 'Navigasi situs',
        ];

        return collect($labels)
            ->filter(fn (string $label, string $key): bool => ($draft[$key] ?? null) !== ($published[$key] ?? null))
            ->values()
            ->all();
    }

    private function previewSessionKey(string $token): string
    {
        return 'tenant-site-page-preview.'.hash('sha256', $token);
    }

    private function ensureIdentityModuleEnabled(Organization $organization): void
    {
        $module = ModuleCatalogItem::query()->where('key', 'identity')->where('available', true)->where('implemented', true)->first();
        abort_unless($module && TenantModuleEntitlement::query()
            ->where('organization_id', $organization->getKey())
            ->where('module_catalog_item_id', $module->getKey())
            ->exists(), 404);
    }

    private function audit(Organization $organization, Request $request, string $event, TenantSitePage $page, array $metadata): void
    {
        AuditEvent::query()->create([
            'organization_id' => $organization->getKey(),
            'actor_type' => 'tenant_admin',
            'actor_id' => $request->user('tenant')?->getAuthIdentifier(),
            'event' => $event,
            'subject_type' => TenantSitePage::class,
            'subject_id' => (string) $page->getKey(),
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
