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
            'reservedSlugs' => PlatformTenantInstallationService::RESERVED_SLUGS,
            'subdomainSuffix' => PlatformTenantDomain::SUFFIX,
            'actions' => [
                'store' => url('/platform/instalasi-tenant'),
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
            $tenant = $result['tenant'];
            $subdomain = PlatformTenantDomain::subdomain((string) $data['slug']);
            $systemDomain = trim((string) ($data['sistem_domain'] ?? ''));

            return redirect()->to(url('/platform/instalasi-tenant'))->with('installation_result', [
                'tenant_id' => $tenant->getKey(),
                'tenant_name' => $tenant->name,
                'admin_url' => 'https://'.($systemDomain !== '' ? $systemDomain : $subdomain).'/admin',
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

    /** @return array<string, mixed> */
    private function validateForm(Request $request): array
    {
        $domainRule = static function (string $attribute, mixed $value, \Closure $fail): void {
            if (! filled($value)) {
                return;
            }

            if (DB::table('domains')->where('domain', (string) $value)->exists()) {
                $fail('Domain tersebut sudah digunakan oleh mitra lain.');
            }
        };

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required', 'string', 'max:40', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(PlatformTenantInstallationService::RESERVED_SLUGS),
                'unique:tenants,id',
            ],
            'admin_email' => ['required', 'email', 'max:255'],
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
}
