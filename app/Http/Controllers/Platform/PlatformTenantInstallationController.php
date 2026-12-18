<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PlatformTenantInstallationService;
use App\Support\PlatformNavigation;
use App\Support\PlatformTenantDomain;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

final class PlatformTenantInstallationController extends Controller
{
    public function create(Request $request): Response
    {
        $user = $this->guard($request->user());

        return Inertia::render('Platform/TenantInstallation', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('tenants', $user),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl($user),
            'result' => $request->session()->pull('installation_result'),
            'draft' => $request->session()->get($this->draftKey($user), [])['data'] ?? [],
            'draftStep' => (int) ($request->session()->get($this->draftKey($user), [])['step'] ?? 1),
            'draftSaved' => (bool) $request->session()->pull('installation_draft_saved', false),
            'reservedSlugs' => PlatformTenantInstallationService::RESERVED_SLUGS,
            'subdomainSuffix' => PlatformTenantDomain::SUFFIX,
            'actions' => [
                'store' => url('/platform/instalasi-tenant'),
                'draft' => url('/platform/instalasi-tenant/draft'),
                'list' => url('/platform/tenants'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->guard($request->user());
        $data = $this->validateForm($request);

        try {
            $result = app(PlatformTenantInstallationService::class)->install($data, $user);
            $request->session()->forget($this->draftKey($user));
            $tenant = $result['tenant'];
            $subdomain = PlatformTenantDomain::subdomain((string) $data['slug']);
            $systemDomain = trim((string) ($data['sistem_domain'] ?? ''));

            return redirect()->to(url('/platform/instalasi-tenant'))->with('installation_result', [
                'tenant_id' => $tenant->getKey(),
                'tenant_name' => $tenant->name,
                'tenant_public_name' => $tenant->getAttribute('public_name'),
                // Custom login domains are unverified when this wizard creates them.
                // Keep the first admin link on the platform-managed subdomain.
                'admin_url' => 'https://'.$subdomain.'/admin',
                'pending_custom_domains' => array_values(array_filter([
                    trim((string) ($data['website_domain'] ?? '')),
                    $systemDomain,
                ])),
                'credentials' => $result['credentials'],
                'checks' => $result['checks'],
                'all_ok' => collect($result['checks'])->every(fn (array $check): bool => $check['ok']),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withErrors(['installation' => 'Instalasi belum selesai. Periksa log teknis atau jalankan kembali dengan ID tenant yang sama setelah penyebabnya diperbaiki.'])
                ->withInput();
        }
    }

    public function saveDraft(Request $request): RedirectResponse
    {
        $user = $this->guard($request->user());
        $data = $this->validateForm($request);
        $step = max(1, min(4, (int) $request->input('step', 1)));

        $request->session()->put($this->draftKey($user), [
            'step' => $step,
            'data' => $data,
        ]);

        return redirect()->to(url('/platform/instalasi-tenant'))->with('installation_draft_saved', true);
    }

    /** @return array<string, mixed> */
    private function validateForm(Request $request): array
    {
        foreach (['website_domain', 'sistem_domain'] as $field) {
            if ($request->has($field)) {
                $request->merge([$field => Str::lower(trim((string) $request->input($field))) ?: null]);
            }
        }
        if ($request->has('public_name')) {
            $request->merge(['public_name' => trim((string) $request->input('public_name')) ?: null]);
        }
        foreach (['contact_person', 'contact_email', 'contact_phone'] as $field) {
            if ($request->has($field)) {
                $request->merge([$field => trim((string) $request->input($field)) ?: null]);
            }
        }

        $managedSubdomain = PlatformTenantDomain::subdomain(Str::lower(trim((string) $request->input('slug', ''))));
        $domainRule = static function (string $attribute, mixed $value, \Closure $fail) use ($managedSubdomain): void {
            if (! filled($value)) {
                return;
            }

            if (Str::lower(trim((string) $value)) === $managedSubdomain) {
                $fail('Gunakan subdomain platform otomatis pada kolom subdomain, bukan sebagai domain khusus.');

                return;
            }

            if (Str::endsWith(Str::lower(trim((string) $value)), PlatformTenantDomain::SUFFIX)) {
                $fail('Domain platform hanya dapat dipakai sebagai subdomain kelolaan.');

                return;
            }

            if (DB::table('domains')->where('domain', (string) $value)->exists()) {
                $fail('Domain tersebut sudah digunakan oleh mitra lain.');
            }
        };

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'public_name' => ['nullable', 'string', 'max:255'],
            'slug' => [
                'required', 'string', 'max:40', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(PlatformTenantInstallationService::RESERVED_SLUGS),
                'unique:tenants,id',
            ],
            'admin_email' => ['required', 'email', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'website_domain' => ['nullable', 'string', 'max:255', 'regex:/^(?!https?:)[a-z0-9.-]+\.[a-z]{2,}$/i', 'different:sistem_domain', $domainRule],
            'sistem_domain' => ['nullable', 'string', 'max:255', 'regex:/^(?!https?:)[a-z0-9.-]+\.[a-z]{2,}$/i', 'different:website_domain', $domainRule],
            'primary_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'secondary_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);
    }

    private function guard(?User $user): User
    {
        abort_unless($user instanceof User && $user->isPlatformSuperAdmin(), 403);

        return $user;
    }

    private function draftKey(User $user): string
    {
        return 'platform.tenant_installation.draft.'.(string) $user->getAuthIdentifier();
    }
}
