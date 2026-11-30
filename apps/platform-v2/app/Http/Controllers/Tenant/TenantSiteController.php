<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\ModuleCatalogItem;
use App\Models\Organization;
use App\Models\TenantModuleEntitlement;
use App\Models\TenantSiteProfile;
use App\Models\TenantSiteRevision;
use App\Services\Tenancy\PublicTenantSiteCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TenantSiteController extends Controller
{
    public function edit(): View
    {
        $organization = app('current-organization');
        $this->ensureIdentityModuleEnabled($organization);
        $profile = $this->profile($organization);
        $profile->load(['publishedRevision', 'revisions' => fn ($query) => $query->latest('published_at')->limit(8)]);

        return view('tenant.site-editor', [
            'organization' => $organization,
            'profile' => $profile,
            'publishedProfile' => $profile->publishedRevision?->snapshot,
            'publicUrl' => $profile->published_revision_id ? route('tenant.sites.show', $organization->slug) : null,
        ]);
    }

    public function saveDraft(Request $request): RedirectResponse
    {
        $organization = app('current-organization');
        $this->ensureIdentityModuleEnabled($organization);
        $data = $this->validatedProfile($request);
        $profile = $this->profile($organization);
        $draft = $profile->draft_profile;

        if ($request->boolean('remove_logo')) {
            $draft['logo_path'] = null;
        }
        if ($request->hasFile('public_logo')) {
            $draft['logo_path'] = $request->file('public_logo')->store('branding', 'tenant');
        }

        $draft = [
            'public_name' => trim($data['public_name']),
            'description' => trim((string) ($data['description'] ?? '')),
            'address' => trim((string) ($data['address'] ?? '')),
            'email' => $data['email'] ?? null,
            'phone' => trim((string) ($data['phone'] ?? '')),
            'links' => $data['links'],
            'logo_path' => $draft['logo_path'] ?? null,
        ];
        $profile->forceFill([
            'draft_profile' => $draft,
            'draft_version' => $profile->draft_version + 1,
        ])->save();

        $this->audit($organization, $request, 'cms.site_draft_saved', $profile, [
            'draft_version' => $profile->draft_version,
            'logo_changed' => $request->hasFile('public_logo') || $request->boolean('remove_logo'),
        ]);

        return back()->with('success', 'Draf situs tersimpan. Perubahan belum tampil di halaman publik.');
    }

    public function draftLogo(Request $request, ?string $token = null): BinaryFileResponse
    {
        $organization = app('current-organization');
        $this->ensureIdentityModuleEnabled($organization);
        $profile = $this->profile($organization);
        if ($token !== null) {
            $this->validPreview($token, $request, $profile);
        }
        $logoPath = $profile->draft_profile['logo_path'] ?? null;
        abort_unless(is_string($logoPath) && str_starts_with($logoPath, 'branding/'), 404);
        abort_unless(Storage::disk('tenant')->exists($logoPath), 404);

        return response()->file(Storage::disk('tenant')->path($logoPath), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function createPreview(Request $request): RedirectResponse
    {
        $organization = app('current-organization');
        $this->ensureIdentityModuleEnabled($organization);
        $profile = $this->profile($organization);
        $token = Str::random(64);
        $request->session()->put($this->previewSessionKey($token), [
            'profile_id' => $profile->getKey(),
            'draft_version' => $profile->draft_version,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->route('tenant.site.preview', $token);
    }

    public function preview(string $token, Request $request): View
    {
        $organization = app('current-organization');
        $this->ensureIdentityModuleEnabled($organization);
        $profile = $this->profile($organization);
        $preview = $this->validPreview($token, $request, $profile);

        return view('tenant.site-preview', [
            'organization' => $organization,
            'profile' => $profile->draft_profile,
            'publishedProfile' => $profile->publishedRevision?->snapshot,
            'changedFields' => $this->changedFields($profile->draft_profile, $profile->publishedRevision?->snapshot),
            'token' => $token,
            'expiresAt' => $preview['expires_at'],
            'publicUrl' => route('tenant.sites.show', $organization->slug),
        ]);
    }

    public function publish(string $token, Request $request): RedirectResponse
    {
        $request->validate(['confirmation' => ['accepted']]);
        $organization = app('current-organization');
        $this->ensureIdentityModuleEnabled($organization);
        $profile = $this->profile($organization);
        $preview = $this->validPreview($token, $request, $profile);
        $actorId = (int) $request->user('tenant')->getAuthIdentifier();

        $revision = DB::connection('tenant')->transaction(function () use ($profile, $preview, $actorId): TenantSiteRevision {
            $lockedProfile = TenantSiteProfile::query()->lockForUpdate()->findOrFail($profile->getKey());
            abort_if($lockedProfile->draft_version !== $preview['draft_version'], 409, 'Draf berubah setelah pratinjau dibuat. Periksa kembali sebelum menerbitkan.');

            $revision = $lockedProfile->revisions()->create([
                'draft_version' => $lockedProfile->draft_version,
                'snapshot' => $lockedProfile->draft_profile,
                'published_by_tenant_admin_id' => $actorId,
                'published_at' => now(),
            ]);
            $lockedProfile->forceFill([
                'published_revision_id' => $revision->getKey(),
                'published_at' => $revision->published_at,
            ])->save();

            return $revision;
        });

        PublicTenantSiteCache::forgetProfile($organization);

        $this->audit($organization, $request, 'cms.site_published', $profile, [
            'draft_version' => $revision->draft_version,
            'revision_id' => $revision->getKey(),
        ]);
        $request->session()->forget($this->previewSessionKey($token));

        return redirect()->route('tenant.site.edit')->with('success', 'Profil situs diterbitkan. Versi sebelumnya tetap tersedia untuk dipulihkan.');
    }

    public function restore(int $revisionId, Request $request): RedirectResponse
    {
        $request->validate(['confirmation' => ['accepted']]);
        $organization = app('current-organization');
        $this->ensureIdentityModuleEnabled($organization);
        $profile = $this->profile($organization);
        $actorId = (int) $request->user('tenant')->getAuthIdentifier();

        $revision = DB::connection('tenant')->transaction(function () use ($profile, $revisionId, $actorId): TenantSiteRevision {
            $lockedProfile = TenantSiteProfile::query()->lockForUpdate()->findOrFail($profile->getKey());
            $sourceRevision = $lockedProfile->revisions()->findOrFail($revisionId);
            $newVersion = $lockedProfile->draft_version + 1;
            $restored = $lockedProfile->revisions()->create([
                'draft_version' => $newVersion,
                'snapshot' => $sourceRevision->snapshot,
                'published_by_tenant_admin_id' => $actorId,
                'published_at' => now(),
            ]);
            $lockedProfile->forceFill([
                'draft_profile' => $sourceRevision->snapshot,
                'draft_version' => $newVersion,
                'published_revision_id' => $restored->getKey(),
                'published_at' => $restored->published_at,
            ])->save();

            return $restored;
        });

        PublicTenantSiteCache::forgetProfile($organization);

        $this->audit($organization, $request, 'cms.site_revision_restored', $profile, [
            'source_revision_id' => $revisionId,
            'revision_id' => $revision->getKey(),
            'draft_version' => $revision->draft_version,
        ]);

        return redirect()->route('tenant.site.edit')->with('success', 'Versi situs dipulihkan sebagai versi baru. Riwayat sebelumnya tetap tersimpan.');
    }

    private function profile(Organization $organization): TenantSiteProfile
    {
        return TenantSiteProfile::query()->firstOrCreate(['id' => 1], [
            'draft_profile' => [
                'public_name' => $organization->name,
                'description' => '',
                'address' => '',
                'email' => '',
                'phone' => '',
                'links' => [],
                'logo_path' => null,
            ],
            'draft_version' => 1,
        ]);
    }

    private function ensureIdentityModuleEnabled(Organization $organization): void
    {
        $module = ModuleCatalogItem::query()->where('key', 'identity')->where('available', true)->where('implemented', true)->first();
        abort_unless($module && TenantModuleEntitlement::query()
            ->where('organization_id', $organization->getKey())
            ->where('module_catalog_item_id', $module->getKey())
            ->exists(), 404);
    }

    private function validatedProfile(Request $request): array
    {
        $data = $request->validate([
            'public_name' => ['required', 'string', 'min:2', 'max:160'],
            'description' => ['nullable', 'string', 'max:1200'],
            'address' => ['nullable', 'string', 'max:500'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:32'],
            'links' => ['nullable', 'array', 'max:5'],
            'links.*' => ['array'],
            'links.*.label' => ['nullable', 'string', 'max:60'],
            'links.*.url' => ['nullable', 'url', 'max:2048'],
            'public_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);
        $links = [];

        foreach ($data['links'] ?? [] as $link) {
            $label = trim((string) ($link['label'] ?? ''));
            $url = trim((string) ($link['url'] ?? ''));
            if ($label === '' && $url === '') {
                continue;
            }
            if ($label === '' || $url === '' || ! in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) {
                throw ValidationException::withMessages(['links' => 'Setiap tautan harus memiliki nama dan alamat web HTTPS atau HTTP yang lengkap.']);
            }
            $links[] = ['label' => $label, 'url' => $url];
        }
        $data['links'] = $links;

        return $data;
    }

    private function validPreview(string $token, Request $request, TenantSiteProfile $profile): array
    {
        $key = $this->previewSessionKey($token);
        $preview = $request->session()->get($key);
        abort_unless(is_array($preview)
            && (int) ($preview['profile_id'] ?? 0) === (int) $profile->getKey()
            && (int) ($preview['expires_at'] ?? 0) >= now()->timestamp, 404);
        abort_if((int) $preview['draft_version'] !== $profile->draft_version, 409, 'Draf berubah setelah pratinjau dibuat. Buat pratinjau baru.');

        return $preview;
    }

    private function previewSessionKey(string $token): string
    {
        return 'tenant-site-preview.'.hash('sha256', $token);
    }

    private function changedFields(array $draft, ?array $published): array
    {
        if ($published === null) {
            return ['Profil publik baru'];
        }

        $labels = [
            'public_name' => 'Nama publik',
            'description' => 'Deskripsi',
            'address' => 'Alamat publik',
            'email' => 'Email publik',
            'phone' => 'Telepon publik',
            'links' => 'Tautan resmi',
            'logo_path' => 'Logo',
        ];

        return collect($labels)
            ->filter(fn (string $label, string $key): bool => ($draft[$key] ?? null) !== ($published[$key] ?? null))
            ->values()
            ->all();
    }

    private function audit(Organization $organization, Request $request, string $event, TenantSiteProfile $profile, array $metadata): void
    {
        AuditEvent::query()->create([
            'organization_id' => $organization->getKey(),
            'actor_type' => 'tenant_admin',
            'actor_id' => $request->user('tenant')?->getAuthIdentifier(),
            'event' => $event,
            'subject_type' => TenantSiteProfile::class,
            'subject_id' => (string) $profile->getKey(),
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
