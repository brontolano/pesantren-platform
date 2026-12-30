<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformTenantInstallationDraft;
use App\Models\PlatformTenantInstallationAttempt;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PlatformTenantInstallationService;
use App\Support\PlatformNavigation;
use App\Support\PlatformTenantDomain;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

final class PlatformTenantInstallationController extends Controller
{
    public function page(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $this->guard($request->user());
        $page = base_path('frontend/central/out/platform/tenant-installation/index.html');
        abort_unless(is_file($page), 404);
        $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
        return response($html)->header('Cache-Control', 'private, no-store');
    }

    public function data(Request $request): JsonResponse
    {
        $user = $this->guard($request->user());
        $draft = $this->loadDraftData($request, $user);
        return response()->json(['ok' => true, 'data' => ['draft' => $draft['data'], 'draft_step' => $draft['step'], 'reserved_slugs' => PlatformTenantInstallationService::RESERVED_SLUGS, 'subdomain_suffix' => PlatformTenantDomain::SUFFIX]])->header('Cache-Control', 'private, no-store');
    }

    public function create(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        if (is_file(base_path('frontend/central/out/platform/tenant-installation/index.html'))) return $this->page($request);
        abort(404, 'Next tenant installation export is missing.');
        $user = $this->guard($request->user());
        $centralConnection = config('tenancy.database.central_connection', config('database.default'));
        $installationAttempts = Schema::connection($centralConnection)->hasTable('platform_tenant_installation_attempts')
            ? PlatformTenantInstallationAttempt::on($centralConnection)
                ->with('actor:id,name')
                ->latest('created_at')
                ->limit(8)
                ->get()
                ->map(fn (PlatformTenantInstallationAttempt $attempt): array => [
                    'id' => (string) $attempt->getKey(),
                    'tenant_id' => (string) $attempt->tenant_id,
                    'status' => $attempt->status,
                    'status_label' => match ($attempt->status) {
                        PlatformTenantInstallationAttempt::STATUS_COMPLETED => 'Selesai',
                        PlatformTenantInstallationAttempt::STATUS_NEEDS_MANUAL_REVIEW => 'Perlu ditinjau',
                        default => 'Belum terkonfirmasi',
                    },
                    'stage_label' => $this->stageLabel($attempt->stage),
                    'operator' => $attempt->actor?->name ?? 'Operator tidak tersedia',
                    'started_at' => $attempt->started_at?->toIso8601String(),
                    'finished_at' => $attempt->finished_at?->toIso8601String(),
                ])
                ->all()
            : [];
        $draft = $this->loadDraftData($request, $user);

        return Inertia::render('Platform/TenantInstallation', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('tenants', $user),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl($user),
            'result' => $this->pullInstallationResult($request),
            'draft' => $draft['data'],
            'draftStep' => $draft['step'],
            'hasDraft' => $draft['data'] !== [],
            'draftPersistent' => $this->draftStorageReady(),
            'draftSaved' => (bool) $request->session()->pull('installation_draft_saved', false),
            'installationAttempts' => $installationAttempts,
            'reservedSlugs' => PlatformTenantInstallationService::RESERVED_SLUGS,
            'subdomainSuffix' => PlatformTenantDomain::SUFFIX,
            'actions' => [
                'store' => url('/platform/instalasi-tenant'),
                'draft' => url('/platform/instalasi-tenant/draft'),
                'clear_draft' => url('/platform/instalasi-tenant/draft'),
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
        } catch (Throwable $exception) {
            report($exception);
            $this->preserveDraftData($request, $user, $data, 4);

            return back()
                ->withErrors(['installation' => 'Instalasi belum selesai. Tenant tidak diaktifkan otomatis. Periksa statusnya di daftar Mitra dan koordinasikan pemulihan teknis sebelum mencoba ID yang sama kembali.'])
                ->withInput();
        }

        $tenant = $result['tenant'];
        $subdomain = PlatformTenantDomain::subdomain((string) $data['slug']);
        $systemDomain = trim((string) ($data['sistem_domain'] ?? ''));
        $allChecksPassed = collect($result['checks'])->every(fn (array $check): bool => $check['ok']);

        if ($allChecksPassed) {
            try {
                $this->forgetDraftData($request, $user);
            } catch (Throwable $exception) {
                // The tenant is already healthy. Keep the completed result and
                // let the operator clear a stale encrypted draft after recovery.
                report($exception);
            }
        } else {
            $this->preserveDraftData($request, $user, $data, 4);
        }

        $installationResult = [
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
            'credentials' => $allChecksPassed ? $result['credentials'] : null,
            'checks' => $result['checks'],
            'all_ok' => $allChecksPassed,
        ];

        return redirect()->to(url('/platform/instalasi-tenant'))->with(
            'installation_result_ciphertext',
            Crypt::encryptString(json_encode($installationResult, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)),
        );
    }

    public function saveDraft(Request $request): RedirectResponse
    {
        $user = $this->guard($request->user());
        $data = $this->validateForm($request);
        $step = max(1, min(4, (int) $request->input('step', 1)));

        $this->persistDraftData($request, $user, $data, $step);

        return redirect()->to(url('/platform/instalasi-tenant'))->with('installation_draft_saved', true);
    }

    public function destroyDraft(Request $request): RedirectResponse
    {
        $user = $this->guard($request->user());
        $this->forgetDraftData($request, $user);

        return redirect()->to(url('/platform/instalasi-tenant'));
    }

    /** @return array{step:int,data:array<string,mixed>} */
    private function loadDraftData(Request $request, User $user): array
    {
        $key = $this->draftKey($user);

        if ($this->draftStorageReady()) {
            $centralConnection = config('tenancy.database.central_connection', config('database.default'));
            $storedDraft = PlatformTenantInstallationDraft::on($centralConnection)
                ->where('actor_id', $user->getKey())
                ->first();

            if ($storedDraft !== null) {
                try {
                    $data = json_decode(Crypt::decryptString($storedDraft->data_ciphertext), true, 512, JSON_THROW_ON_ERROR);
                } catch (DecryptException|\JsonException) {
                    $storedDraft->delete();
                    $storedDraft = null;
                }

                if ($storedDraft !== null && is_array($data)) {
                    return ['step' => max(1, min(4, (int) $storedDraft->step)), 'data' => $data];
                }

                $storedDraft?->delete();
            }
        }

        $draft = $request->session()->get($key, []);
        $draft = is_array($draft) ? $draft : [];
        $step = max(1, min(4, (int) ($draft['step'] ?? 1)));
        $ciphertext = $draft['data_ciphertext'] ?? null;

        if (is_string($ciphertext) && $ciphertext !== '') {
            try {
                $data = json_decode(Crypt::decryptString($ciphertext), true, 512, JSON_THROW_ON_ERROR);
            } catch (DecryptException|\JsonException) {
                $request->session()->forget($key);

                return ['step' => 1, 'data' => []];
            }

            if (is_array($data)) {
                $this->persistDraftData($request, $user, $data, $step);

                return ['step' => $step, 'data' => $data];
            }

            $request->session()->forget($key);
        }

        // Migrate plaintext session drafts left by the previous implementation.
        $legacyData = $draft['data'] ?? null;
        if (is_array($legacyData)) {
            $this->persistDraftData($request, $user, $legacyData, $step);

            return ['step' => $step, 'data' => $legacyData];
        }

        return ['step' => $step, 'data' => []];
    }

    /** @param array<string, mixed> $data */
    private function persistDraftData(Request $request, User $user, array $data, int $step): void
    {
        $ciphertext = Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));

        if ($this->draftStorageReady()) {
            $centralConnection = config('tenancy.database.central_connection', config('database.default'));
            PlatformTenantInstallationDraft::on($centralConnection)->updateOrCreate(
                ['actor_id' => $user->getKey()],
                ['step' => max(1, min(4, $step)), 'data_ciphertext' => $ciphertext],
            );
            $request->session()->forget($this->draftKey($user));

            return;
        }

        $request->session()->put($this->draftKey($user), [
            'step' => max(1, min(4, $step)),
            'data_ciphertext' => $ciphertext,
        ]);
    }

    /** @param array<string, mixed> $data */
    private function preserveDraftData(Request $request, User $user, array $data, int $step): void
    {
        try {
            $this->persistDraftData($request, $user, $data, $step);
        } catch (Throwable $exception) {
            report($exception);
            $request->session()->put($this->draftKey($user), [
                'step' => max(1, min(4, $step)),
                'data_ciphertext' => Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)),
            ]);
        }
    }

    private function forgetDraftData(Request $request, User $user): void
    {
        if ($this->draftStorageReady()) {
            $centralConnection = config('tenancy.database.central_connection', config('database.default'));
            PlatformTenantInstallationDraft::on($centralConnection)
                ->where('actor_id', $user->getKey())
                ->delete();
        }

        $request->session()->forget($this->draftKey($user));
    }

    private function draftStorageReady(): bool
    {
        $centralConnection = config('tenancy.database.central_connection', config('database.default'));

        return Schema::connection($centralConnection)->hasTable('platform_tenant_installation_drafts');
    }

    /** @return array<string,mixed>|null */
    private function pullInstallationResult(Request $request): ?array
    {
        $ciphertext = $request->session()->pull('installation_result_ciphertext');
        if (is_string($ciphertext) && $ciphertext !== '') {
            try {
                $result = json_decode(Crypt::decryptString($ciphertext), true, 512, JSON_THROW_ON_ERROR);
            } catch (DecryptException|\JsonException) {
                return null;
            }

            return is_array($result) ? $result : null;
        }

        // Consume one-time plaintext flashes created before the encrypted payload rollout.
        $legacy = $request->session()->pull('installation_result');

        return is_array($legacy) ? $legacy : null;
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

    private function stageLabel(string $stage): string
    {
        return match ($stage) {
            'tenant_record_and_database_setup' => 'Pembuatan tenant dan database',
            'tenant_contact_details' => 'Penyimpanan kontak tenant',
            'domain_setup' => 'Penyiapan domain',
            'foundation_provisioning' => 'Provisioning fondasi',
            'initial_profile_setup' => 'Penyiapan profil awal',
            'foundational_health_checks' => 'Pemeriksaan fondasi',
            'activation_and_render_check' => 'Aktivasi dan pemeriksaan render',
            'platform_audit' => 'Pencatatan audit platform',
            'readiness_checks_failed' => 'Pemeriksaan kesiapan belum lulus',
            'completed' => 'Instalasi selesai',
            default => 'Tahap perlu ditinjau',
        };
    }
}
