<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Filament\Resources\Tenants\TenantResource;
use App\Filament\Pages\SetupPesantren;
use App\Http\Controllers\Controller;
use App\Models\PlatformAnnouncement;
use App\Models\PlatformSupportTicket;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\DomainVerificationService;
use App\Services\PlatformTenantLocationHistoryService;
use App\Services\PlatformTenantManagementService;
use App\Support\PlatformNavigation;
use App\Support\PlatformTenantDomain;
use Carbon\CarbonImmutable;
use App\Services\PlatformSupportAccessService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Throwable;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Stancl\Tenancy\Database\Models\Domain;

final class PlatformTenantController extends Controller
{
    public function editorPage(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $this->guard($request->user());
        $page = base_path('frontend/central/out/platform/tenant-editor/index.html');
        abort_unless(is_file($page), 404);
        $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
        return response($html)->header('Cache-Control', 'private, no-store');
    }

    public function editorData(Request $request, ?Tenant $tenant = null): JsonResponse
    {
        $user = $this->guard($request->user());
        return response()->json(['ok' => true, 'data' => ['tenant' => $tenant ? $this->formTenant($tenant->load('domains')) : null, 'actions' => ['store'=>url('/platform/tenants'),'update'=>$tenant?url('/platform/tenants/'.$tenant->getKey()):null], 'editor' => $this->editorProps($user)]])->header('Cache-Control', 'private, no-store');
    }
    public function detailPage(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $this->guard($request->user());
        $page = base_path('frontend/central/out/platform/tenant-detail/index.html');
        abort_unless(is_file($page), 404);
        $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
        return response($html)->header('Cache-Control', 'private, no-store');
    }

    public function detailData(Request $request, Tenant $tenant): JsonResponse
    {
        $this->guard($request->user());
        $tenant->load(['domains']);
        $this->loadOperationalRelations($tenant);
        $modules = TenantModule::query()->where('tenant_id', $tenant->getKey())->where('is_active', true)->orderBy('module_name')->get(['module_name', 'installed_at'])->map(fn (TenantModule $module): array => ['name' => $module->module_name, 'installed_at' => $module->installed_at?->toIso8601String()])->values();
        return response()->json(['ok' => true, 'data' => ['tenant' => $this->mapTenant($tenant, $modules), 'modules' => $modules, 'contact' => ['person'=>$tenant->getAttribute('contact_person'),'email'=>$tenant->getAttribute('contact_email'),'phone'=>$tenant->getAttribute('contact_phone'),'address'=>$tenant->getAttribute('contact_address') ?? $tenant->getAttribute('address')]]])->header('Cache-Control', 'private, no-store');
    }
    public function create(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        $user = $request->user();
        $this->guard($user);
        if (is_file(base_path('frontend/central/out/platform/tenant-editor/index.html'))) return redirect()->to(url('/platform/tenant-editor'));
        abort(404, 'Next tenant editor export is missing.');

        return Inertia::render('Platform/TenantEditor', [
            ...$this->editorProps($user),
            'mode' => 'create',
            'tenant' => null,
            'actions' => [
                'list' => url('/platform/tenants'),
                'save' => url('/platform/tenants'),
            ],
        ]);
    }

    public function edit(Request $request, Tenant $tenant): Response|\Symfony\Component\HttpFoundation\Response
    {
        $user = $request->user();
        $this->guard($user);
        if (is_file(base_path('frontend/central/out/platform/tenant-editor/index.html'))) return redirect()->to(url('/platform/tenant-editor?id='.$tenant->getKey()));
        abort(404, 'Next tenant editor export is missing.');
        $tenant->load('domains');

        return Inertia::render('Platform/TenantEditor', [
            ...$this->editorProps($user),
            'mode' => 'edit',
            'tenant' => $this->formTenant($tenant),
            'actions' => [
                'list' => url('/platform/tenants'),
                'save' => url('/platform/tenants/'.$tenant->getKey()),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->guard($user);
        $data = $this->validateForm($request);
        $result = app(PlatformTenantManagementService::class)->create($data, $user);
        $credentials = $result['credentials'];
        // The service has already validated and persisted primary_domain. Use
        // that canonical input as a safe fallback when a just-created relation
        // is not visible through a stale model/connection relation immediately.
        $managedSubdomain = $result['tenant']->domains()->where('type', 'subdomain')->value('domain')
            ?: ($data['primary_domain'] ?? null);
        if (filled($managedSubdomain)) {
            $credentials['admin_url'] = 'https://'.$managedSubdomain.'/admin';
        }

        $redirect = redirect()->to(url('/platform/tenants/'.$result['tenant']->getKey()))
            ->with('success', 'Mitra baru berhasil dibuat dan ruang kerjanya sedang disiapkan.');
        if ($credentials['password'] !== null) {
            $redirect->with('tenant_credentials_ciphertext', Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)));
        }

        return $redirect;
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $user = $request->user();
        $this->guard($user);
        $data = $this->validateForm($request, $tenant);
        app(PlatformTenantManagementService::class)->update($tenant, $data, $user);

        return redirect()->to(url('/platform/tenants/'.$tenant->getKey()))
            ->with('success', 'Profil mitra diperbarui.');
    }

    public function index(Request $request): Response|HttpResponse
    {
        $user = $request->user();
        $this->guard($user);

        $nextPage = base_path('frontend/central/out/platform/tenants/index.html');
        if (is_file($nextPage)) {
            $html = str_replace(
                '</head>',
                '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>',
                file_get_contents($nextPage),
            );

            return response($html)->header('Cache-Control', 'private, no-store');
        }

        $status = $request->string('status')->toString();
        $status = in_array($status, ['registered', 'active', 'suspended', 'inactive'], true) ? $status : 'all';
        $search = mb_substr(trim($request->string('q')->toString()), 0, 120);
        $issue = $request->string('issue')->toString();
        $issue = in_array($issue, ['all', 'active', 'attention'], true) ? $issue : 'all';

        $query = Tenant::query()->with(['domains']);
        $this->withOperationalRelations($query);

        $tenants = $query
            ->when($status !== 'all', fn ($builder) => $builder->where('status', $status))
            ->when($search !== '', function ($builder) use ($search): void {
                $builder->where(function ($nested) use ($search): void {
                    $nested
                        ->where('id', 'like', '%'.$search.'%')
                        ->orWhere('name', 'like', '%'.$search.'%')
                        ->orWhereHas('domains', fn ($domains) => $domains->where('domain', 'like', '%'.$search.'%'));
                });
            })
            ->limit(1000)
            ->get();

        $moduleMap = $this->moduleMap($tenants->pluck('id')->all());
        $rows = $tenants
            ->map(fn (Tenant $tenant): array => $this->mapTenant($tenant, $moduleMap->get($tenant->getKey(), collect())))
            ->when($issue === 'active', fn (Collection $items) => $items->filter(fn (array $row): bool => $row['issue_count'] > 0))
            ->when($issue === 'attention', fn (Collection $items) => $items->filter(fn (array $row): bool => in_array($row['highest_impact'], ['critical', 'high'], true)))
            ->sort(function (array $a, array $b): int {
                $impact = $b['impact_rank'] <=> $a['impact_rank'];

                return $impact !== 0 ? $impact : strcasecmp($a['name'], $b['name']);
            })
            ->values();

        $paginator = $this->paginate($rows, 12, $request);
        $summary = [
            'all' => Tenant::query()->count(),
            'registered' => Tenant::query()->where('status', 'registered')->count(),
            'active' => Tenant::query()->where('status', 'active')->count(),
            'suspended' => Tenant::query()->where('status', 'suspended')->count(),
            'inactive' => Tenant::query()->where('status', 'inactive')->count(),
            'with_issues' => $rows->where('issue_count', '>', 0)->count(),
        ];

        return Inertia::render('Platform/Tenants', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('tenants'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'filters' => ['status' => $status, 'q' => $search, 'issue' => $issue],
            'summary' => $summary,
            'tenants' => $paginator,
            'actions' => ['detail_base' => url('/platform/tenants')],
        ]);
    }

    public function show(Request $request, Tenant $tenant): Response|HttpResponse
    {
        $user = $request->user();
        $this->guard($user);
        if (is_file(base_path('frontend/central/out/platform/tenant-detail/index.html'))) return $this->detailPage($request);
        $tenant->load(['domains']);
        $this->loadOperationalRelations($tenant);

        $modules = TenantModule::query()
            ->where('tenant_id', $tenant->getKey())
            ->where('is_active', true)
            ->orderBy('module_name')
            ->get(['module_name', 'installed_at'])
            ->map(fn (TenantModule $module): array => [
                'name' => $module->module_name,
                'installed_at' => $module->installed_at?->toIso8601String(),
            ])
            ->values();

        $row = $this->mapTenant($tenant, $modules);
        $overview = $this->tenantOverview($tenant, $modules);
        $primaryAdmin = $this->primaryTenantAdmin($tenant);
        $history = Schema::connection($this->centralConnection())->hasTable('platform_tenant_location_histories')
            ? app(PlatformTenantLocationHistoryService::class)->historyLines($tenant)
            : [];
        $supportTickets = PlatformSupportTicket::query()
            ->where('tenant_id', (string) $tenant->getKey())
            ->whereIn('status', ['open', 'waiting'])
            ->orderByDesc('last_reply_at')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get(['id', 'ticket_number', 'status', 'priority', 'category'])
            ->map(fn (PlatformSupportTicket $ticket): array => [
                'id' => $ticket->getKey(),
                'ticket_number' => (string) $ticket->ticket_number,
                'status' => (string) $ticket->status,
                'priority' => (string) $ticket->priority,
                'category' => (string) $ticket->category,
            ])->values()->all();

        return Inertia::render('Platform/TenantDetail', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('tenants'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'tenant' => [
                ...$row,
                'contact' => [
                    'person' => $tenant->getAttribute('contact_person'),
                    'email' => $tenant->getAttribute('contact_email'),
                    'phone' => $tenant->getAttribute('contact_phone'),
                    'address' => $tenant->getAttribute('contact_address') ?? $tenant->getAttribute('address'),
                ],
                'primary_admin' => $primaryAdmin,
                'location' => [
                    'coordinates' => TenantResource::locationCoordinates($tenant),
                    'maps_url' => TenantResource::googleMapsUrl($tenant),
                    'history' => $history,
                ],
                'modules' => $modules->all(),
                'visits' => $this->mapVisits($tenant->visitSchedules ?? collect()),
                'overview' => $overview,
            ],
            'credentials' => $this->pullTenantCredentials($request),
            'domainChallenge' => $this->pullDomainChallenge($request),
            'supportTickets' => $supportTickets,
            'permissions' => ['manage' => TenantResource::canRecovery($user)],
            'actions' => [
                'list' => url('/platform/tenants'),
                'status' => url('/platform/tenants/'.$tenant->getKey().'/status'),
                'edit' => url('/platform/tenants/'.$tenant->getKey().'/edit'),
                'modules' => url('/platform/tenants/'.$tenant->getKey().'/modules'),
                'legacy_edit' => url('/platform/tenants/'.$tenant->getKey().'/edit'),
                'support_access_start' => url('/platform/tenants/'.$tenant->getKey().'/support-access'),
            ],
        ]);
    }

    /**
     * Resolve the tenant's canonical onboarding owner without querying a
     * tenant database from the central connection. The registry PIC remains a
     * deliberate fallback for tenants that predate the onboarding setting.
     *
     * @return array{name: ?string, email: ?string, phone: ?string, source: string}
     */
    private function primaryTenantAdmin(Tenant $tenant): array
    {
        $fallback = [
            'name' => $tenant->getAttribute('contact_person'),
            'email' => $tenant->getAttribute('contact_email'),
            'phone' => $tenant->getAttribute('contact_phone'),
            'source' => 'registry_pic',
        ];

        try {
            $admin = $tenant->run(function (): ?array {
                $owner = SetupPesantren::penanggungJawab();

                return $owner?->only(['name', 'email', 'phone']);
            });
        } catch (Throwable) {
            return $fallback;
        }

        if (! is_array($admin) || blank($admin['name'] ?? null)) {
            return $fallback;
        }

        return [
            'name' => $admin['name'],
            'email' => $admin['email'] ?? null,
            'phone' => $admin['phone'] ?? null,
            'source' => 'tenant_setup',
        ];
    }

    public function verifyDomain(Request $request, Tenant $tenant, int $domain): RedirectResponse
    {
        $user = $request->user();
        $this->guard($user);

        $data = $request->validate([
            'action' => ['required', Rule::in(['check', 'rotate'])],
            'confirmation' => ['required_if:action,rotate', 'nullable', Rule::in(['PUTAR'])],
        ]);
        $domainRecord = $tenant->domains()->whereKey($domain)->firstOrFail();
        abort_unless((string) $domainRecord->type !== 'subdomain', 422, 'Subdomain platform dikelola otomatis.');

        $rotate = $data['action'] === 'rotate';
        if (! $rotate && filled($domainRecord->verified_at)) {
            return redirect()->to(url('/platform/tenants/'.$tenant->getKey()))
                ->with('info', 'Domain ini sudah terverifikasi. Putar challenge hanya bila bukti kepemilikan perlu diulang.');
        }

        $wasVerified = filled($domainRecord->verified_at);
        $hadChallenge = filled($domainRecord->verification_token);
        $verification = app(DomainVerificationService::class);
        $token = $rotate
            ? $verification->rotateToken($domainRecord)
            : $verification->issueToken($domainRecord);
        $result = $verification->verifyTxt($domainRecord->fresh());
        $freshDomain = $domainRecord->fresh();

        app(AuditLogger::class)->log(
            $rotate ? 'domain.verification_token_rotated' : 'domain.verification_checked',
            $user,
            $freshDomain,
            [
                'tenant_id' => $tenant->getKey(),
                'domain' => $domainRecord->domain,
                'domain_type' => (string) $domainRecord->type,
                'challenge' => $rotate ? 'rotated' : ($hadChallenge ? 'reused' : 'issued'),
                'verified_before' => $wasVerified,
                'verified_after' => filled($freshDomain->verified_at),
                'method' => $result['method'],
            ],
        );

        $redirect = redirect()->to(url('/platform/tenants/'.$tenant->getKey()));
        if ($result['verified']) {
            return $redirect->with('success', 'Bukti TXT cocok. Domain berhasil diverifikasi.');
        }

        $challenge = [
            'domain' => $domainRecord->domain,
            'txt_value' => DomainVerificationService::TXT_PREFIX.$token,
        ];
        $request->session()->flash(
            'domain_verification_challenge_ciphertext',
            Crypt::encryptString(json_encode($challenge, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)),
        );

        return $redirect->with('warning', 'Bukti TXT belum ditemukan. Pasang nilai challenge berikut pada DNS domain, lalu periksa kembali.');
    }

    public function updateStatus(Request $request, Tenant $tenant): RedirectResponse
    {
        $user = $request->user();
        $this->guard($user);

        $data = $request->validate([
            'status' => ['required', Rule::in(['registered', 'active', 'suspended', 'inactive'])],
            'reason' => ['nullable', 'string', 'max:1000', 'required_if:status,suspended,inactive'],
        ]);

        $status = (string) $data['status'];
        $connection = (string) config('tenancy.database.central_connection', config('database.default'));
        DB::connection($connection)->transaction(function () use ($tenant, $user, $status, $data): void {
            $tenant = Tenant::query()->whereKey($tenant->getKey())->lockForUpdate()->firstOrFail();
            $before = (string) $tenant->status;
            $tenant->forceFill([
                'status' => $status,
                'is_active' => in_array($status, ['registered', 'active'], true),
                'suspended_at' => $status === 'suspended' ? now() : null,
                'suspended_by_user_id' => $status === 'suspended' ? $user->getKey() : null,
                'suspended_reason' => in_array($status, ['suspended', 'inactive'], true) ? trim((string) ($data['reason'] ?? '')) : null,
            ])->save();

            app(AuditLogger::class)->log('tenant.status_changed', $user, $tenant, [
                'before' => $before,
                'after' => $status,
                'reason_provided' => filled($data['reason'] ?? null),
                'source' => 'platform_theme_1',
            ]);
        });

        return redirect()->to(url('/platform/tenants/'.$tenant->getKey()))
            ->with('success', 'Status mitra diperbarui.');
    }

    private function guard(?object $user): void
    {
        abort_unless($user instanceof User && TenantResource::canRecovery($user), 403);
    }

    /** @return array<string, mixed> */
    private function editorProps(User $user): array
    {
        return [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('tenants'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'subdomainSuffix' => PlatformTenantDomain::SUFFIX,
            'statusOptions' => [
                ['value' => 'registered', 'label' => 'Terdaftar'],
                ['value' => 'active', 'label' => 'Aktif'],
                ['value' => 'suspended', 'label' => 'Ditangguhkan'],
                ['value' => 'inactive', 'label' => 'Nonaktif'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function formTenant(Tenant $tenant): array
    {
        return [
            'id' => $tenant->getKey(),
            'name' => $tenant->name,
            'public_name' => $tenant->getAttribute('public_name'),
            'contact_person' => $tenant->getAttribute('contact_person'),
            'contact_email' => $tenant->getAttribute('contact_email'),
            'contact_phone' => $tenant->getAttribute('contact_phone'),
            'contact_address' => $tenant->getAttribute('contact_address') ?? $tenant->getAttribute('address'),
            'support_access_policy' => app(PlatformSupportAccessService::class)->ticketContentPolicy($tenant),
            'location_latitude' => $tenant->getAttribute('location_latitude'),
            'location_longitude' => $tenant->getAttribute('location_longitude'),
            'status' => $tenant->status ?: ($tenant->is_active ? 'active' : 'inactive'),
            'primary_domain' => $tenant->domains->firstWhere('type', 'subdomain')?->domain
                ?? PlatformTenantDomain::subdomain((string) $tenant->getKey()),
            'website_domain' => $tenant->domains->firstWhere('type', 'website')?->domain,
            'sistem_domain' => $tenant->domains->firstWhere('type', 'sistem')?->domain,
        ];
    }

    /** @return array<string, mixed> */
    private function validateForm(Request $request, ?Tenant $tenant = null): array
    {
        if ($request->has('public_name')) {
            $request->merge(['public_name' => trim((string) $request->input('public_name')) ?: null]);
        }

        foreach (['primary_domain', 'website_domain', 'sistem_domain'] as $field) {
            if ($request->has($field)) {
                $request->merge([$field => Str::lower(trim((string) $request->input($field))) ?: null]);
            }
        }
        if ($request->filled('primary_domain') && ! str_contains((string) $request->input('primary_domain'), '.')) {
            $request->merge(['primary_domain' => PlatformTenantDomain::subdomain((string) $request->input('primary_domain'))]);
        }

        $domainRule = static function (string $attribute, mixed $value, \Closure $fail) use ($tenant): void {
            if (! filled($value)) {
                return;
            }

            $query = DB::table('domains')->where('domain', (string) $value);
            if ($tenant !== null) {
                $query->where('tenant_id', '!=', $tenant->getKey());
            }
            if ($query->exists()) {
                $fail('Domain tersebut sudah digunakan oleh mitra lain.');
            }
        };
        $platformSubdomainRule = static function (string $attribute, mixed $value, \Closure $fail) use ($tenant): void {
            $host = Str::lower(trim((string) $value));
            if ($host === '') {
                return;
            }

            $existing = $tenant?->domains()->where('type', 'subdomain')->value('domain');
            if ($existing !== null && Str::lower((string) $existing) === $host) {
                return;
            }

            $suffix = PlatformTenantDomain::SUFFIX;
            if (! str_ends_with($host, $suffix)) {
                $fail('Subdomain fallback harus memakai domain platform '.ltrim($suffix, '.').'.');

                return;
            }

            $slug = substr($host, 0, -strlen($suffix));
            if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
                $fail('Gunakan slug subdomain berisi huruf kecil, angka, dan tanda hubung.');
            }
        };

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'public_name' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'contact_address' => ['nullable', 'string', 'max:500'],
            'support_access_policy' => ['sometimes', 'string', Rule::in(['case_assigned_audited', 'tenant_approval_required'])],
            'location_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:location_longitude'],
            'location_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:location_latitude'],
            'status' => ['required', Rule::in(['registered', 'active', 'suspended', 'inactive'])],
            'primary_domain' => ['required', 'string', 'max:255', 'different:website_domain', 'different:sistem_domain', $platformSubdomainRule, $domainRule],
            'website_domain' => ['nullable', 'string', 'max:255', 'different:primary_domain', 'different:sistem_domain', $domainRule],
            'sistem_domain' => ['nullable', 'string', 'max:255', 'different:primary_domain', 'different:website_domain', $domainRule],
            'confirm_changes' => ['sometimes', 'accepted'],
            'confirm_domain_change' => ['sometimes', 'accepted'],
        ];
        if ($tenant === null) {
            $rules['id'] = ['required', 'alpha_dash', 'max:255', 'unique:tenants,id'];
        }

        $data = $request->validate($rules);
        unset($data['confirm_changes'], $data['confirm_domain_change']);

        return $data;
    }

    private function withOperationalRelations($query): void
    {
        $with = [];
        $schema = Schema::connection($this->centralConnection());
        foreach ([
            'platform_domain_health_checks' => 'domainHealthChecks',
            'platform_support_tickets' => 'supportTickets',
            'platform_visit_schedules' => 'visitSchedules',
        ] as $table => $relation) {
            if ($schema->hasTable($table)) {
                $with[] = $relation;
            }
        }
        if ($with !== []) {
            $query->with($with);
        }
    }

    private function loadOperationalRelations(Tenant $tenant): void
    {
        $schema = Schema::connection($this->centralConnection());
        foreach ([
            'platform_domain_health_checks' => 'domainHealthChecks',
            'platform_support_tickets' => 'supportTickets',
            'platform_visit_schedules' => 'visitSchedules',
        ] as $table => $relation) {
            if ($schema->hasTable($table) && ! $tenant->relationLoaded($relation)) {
                $tenant->load($relation);
            } elseif (! $schema->hasTable($table)) {
                $tenant->setRelation($relation, collect());
            }
        }
    }

    /** @return Collection<string, Collection<int, TenantModule>> */
    private function moduleMap(array $tenantIds): Collection
    {
        if ($tenantIds === [] || ! Schema::connection($this->centralConnection())->hasTable('tenant_modules')) {
            return collect();
        }

        return TenantModule::query()
            ->whereIn('tenant_id', $tenantIds)
            ->where('is_active', true)
            ->orderBy('module_name')
            ->get(['tenant_id', 'module_name', 'installed_at'])
            ->groupBy('tenant_id');
    }

    /** @return array<string, mixed> */
    private function mapTenant(Tenant $tenant, Collection $modules): array
    {
        $this->loadOperationalRelations($tenant);
        $issues = $tenant->getActiveIssues()->map(fn (array $issue): array => [
            'category' => $issue['category'],
            'label' => $issue['label'],
            'impact' => $issue['impact'],
        ])->values();
        $highest = $tenant->getHighestImpact();
        $visit = ($tenant->visitSchedules ?? collect())
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->whereNotNull('scheduled_at')
            ->sortBy('scheduled_at')
            ->first();
        $domain = $tenant->domains->first(fn ($item): bool => (string) $item->type !== 'sistem') ?? $tenant->domains->first();

        return [
            'id' => $tenant->getKey(),
            'name' => $tenant->name,
            'public_name' => $tenant->getAttribute('public_name'),
            'status' => $tenant->status ?: ($tenant->is_active ? 'active' : 'inactive'),
            'status_label' => self::statusLabel($tenant->status ?: ($tenant->is_active ? 'active' : 'inactive')),
            'domain' => $domain?->domain,
            'domains' => $tenant->domains->map(fn ($item): array => [
                'id' => $item->getKey(),
                'domain' => $item->domain,
                'type' => $item->type,
                'verified' => filled($item->verified_at),
                'has_challenge' => filled($item->verification_token),
            ])->values()->all(),
            'issue_count' => $issues->count(),
            'highest_impact' => $highest,
            'impact_rank' => ['critical' => 4, 'high' => 3, 'medium' => 2, 'low' => 1, 'none' => 0][$highest] ?? 0,
            'issues' => $issues->all(),
            'next_visit' => $visit ? [
                'type' => $visit->type,
                'scheduled_at' => $visit->scheduled_at?->toIso8601String(),
                'status' => $visit->status,
                'location' => $visit->location,
            ] : null,
            'module_count' => $modules->count(),
            'last_health_check_at' => $tenant->last_health_check_at?->toIso8601String(),
            'created_at' => $tenant->created_at?->toIso8601String(),
            'updated_at' => $tenant->updated_at?->toIso8601String(),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function mapVisits(Collection $visits): array
    {
        return $visits
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->sortBy('scheduled_at')
            ->take(10)
            ->map(fn ($visit): array => [
                'type' => $visit->type,
                'status' => $visit->status,
                'scheduled_at' => $visit->scheduled_at?->toIso8601String(),
                'location' => $visit->location,
                'officer' => $visit->officer?->name,
            ])->values()->all();
    }

    /** @return array<string, mixed> */
    private function tenantOverview(Tenant $tenant, Collection $modules): array
    {
        $dateTimestamp = static function (mixed $date): int {
            if ($date instanceof \DateTimeInterface) {
                return $date->getTimestamp();
            }

            if (is_string($date)) {
                $timestamp = strtotime($date);

                return $timestamp === false ? 0 : $timestamp;
            }

            return 0;
        };
        $toIso = static function (mixed $date) use ($dateTimestamp): ?string {
            if ($date instanceof \DateTimeInterface) {
                return $date->format(DATE_ATOM);
            }

            return $dateTimestamp($date) > 0 ? date(DATE_ATOM, $dateTimestamp($date)) : null;
        };
        $domains = $tenant->domains;
        $healthChecks = $tenant->relationLoaded('domainHealthChecks') ? $tenant->domainHealthChecks : collect();
        $tickets = $tenant->relationLoaded('supportTickets') ? $tenant->supportTickets : collect();
        $healthByDomain = $healthChecks->keyBy('domain');
        $auditHistory = $this->tenantAuditHistory($tenant);
        $attentionStatuses = ['monitoring', 'slow', 'dns_mismatch', 'https_expired', 'unavailable'];
        $healthLabel = static fn (?string $status): string => match ($status) {
            'normal' => 'Normal',
            'monitoring' => 'Dalam pemantauan',
            'slow' => 'Lambat',
            'dns_mismatch' => 'DNS salah arah',
            'https_expired' => 'HTTPS bermasalah',
            'unavailable' => 'Tidak dapat diakses',
            default => 'Belum ada sample',
        };

        $announcementCount = 0;
        $announcements = collect();
        if (Schema::connection($this->centralConnection())->hasTable('platform_announcements')) {
            $announcementQuery = PlatformAnnouncement::query()
                ->visibleTo((string) $tenant->getKey())
                ->whereIn('priority', ['penting', 'mendesak']);
            $announcementCount = (clone $announcementQuery)->count();
            $announcements = $announcementQuery
                ->latest('published_at')
                ->limit(5)
                ->get(['id', 'title', 'category', 'priority', 'published_at']);
        }

        $latestTickets = $tickets
            ->sortByDesc(fn ($ticket): int => optional($ticket->last_reply_at ?? $ticket->updated_at ?? $ticket->created_at)->timestamp ?? 0)
            ->take(4)
            ->map(fn ($ticket): array => [
                'id' => $ticket->getKey(),
                'ticket_number' => $ticket->ticket_number,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'priority' => $ticket->priority,
                'last_activity_at' => optional($ticket->last_reply_at ?? $ticket->updated_at ?? $ticket->created_at)?->toIso8601String(),
            ])
            ->values()
            ->all();

        $lastCheckedAt = $healthChecks
            ->pluck('last_checked_at')
            ->filter()
            ->sortByDesc($dateTimestamp)
            ->first();
        $lastActivityAt = collect([$tenant->updated_at, $tenant->last_health_check_at])
            ->merge($modules->pluck('installed_at'))
            ->merge($tickets->flatMap(fn ($ticket): array => [$ticket->last_reply_at, $ticket->updated_at, $ticket->created_at]))
            ->merge($announcements->pluck('published_at'))
            ->merge(collect($auditHistory)->pluck('created_at'))
            ->filter(fn ($date): bool => $dateTimestamp($date) > 0)
            ->sortByDesc($dateTimestamp)
            ->first();

        $pendingDomains = $domains->filter(fn ($domain): bool => (string) $domain->type !== 'subdomain' && blank($domain->verified_at))->count();
        $attentionDomains = $healthChecks->whereIn('status', $attentionStatuses)->count();
        $attentionDomain = $healthChecks->first(fn ($health): bool => in_array($health->status, $attentionStatuses, true))?->domain
            ?? $domains->first()?->domain
            ?? $tenant->name;
        $openTickets = $tickets->whereIn('status', ['open', 'waiting'])->count();

        $nextSteps = [];
        if ($pendingDomains > 0) {
            $nextSteps[] = [
                'label' => 'Tinjau verifikasi domain',
                'detail' => "{$pendingDomains} domain custom menunggu bukti kepemilikan.",
                'href' => url('/platform/tenants/'.$tenant->getKey().'/edit'),
            ];
        }
        if ($attentionDomains > 0) {
            $nextSteps[] = [
                'label' => 'Periksa kesehatan website',
                'detail' => "{$attentionDomains} hasil pemeriksaan domain perlu ditinjau.",
                'href' => url('/platform/domain-website?search='.rawurlencode((string) $attentionDomain)),
            ];
        }
        if ($openTickets > 0) {
            $latestTicketId = $latestTickets[0]['id'] ?? null;
            $nextSteps[] = [
                'label' => 'Tindak lanjuti support',
                'detail' => "{$openTickets} kasus support belum selesai.",
                'href' => url('/platform/support-desk'.($latestTicketId ? '?ticket='.$latestTicketId : '?q='.rawurlencode((string) $tenant->name))),
            ];
        }
        if ($nextSteps === []) {
            $nextSteps[] = [
                'label' => 'Buka profil tenant',
                'detail' => 'Tidak ada tindak lanjut berprioritas tinggi dari ringkasan ini.',
                'href' => url('/platform/tenants/'.$tenant->getKey().'/edit'),
            ];
        }

        return [
            'activity' => [
                'last_at' => $toIso($lastActivityAt),
                'definition' => 'Perubahan profil, modul, support, pengumuman, atau pemeriksaan teknis terakhir yang tercatat di pusat.',
            ],
            'domains' => [
                'total' => $domains->count(),
                'verified' => $domains->filter(fn ($domain): bool => (string) $domain->type === 'subdomain' || filled($domain->verified_at))->count(),
                'pending' => $pendingDomains,
                'health_attention' => $attentionDomains,
                'last_checked_at' => $toIso($lastCheckedAt),
                'items' => $domains->map(function ($domain) use ($healthByDomain, $healthLabel, $tenant, $toIso): array {
                    $isSubdomain = (string) $domain->type === 'subdomain';
                    $verified = $isSubdomain || filled($domain->verified_at);
                    $healthRecord = $healthByDomain->get($domain->domain);
                    $health = $healthRecord?->status ?? 'no_sample';
                    $probe = is_array($healthRecord?->evidence) ? ($healthRecord->evidence[0] ?? null) : null;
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
                        'id' => $domain->getKey(),
                        'domain' => $domain->domain,
                        'type' => (string) $domain->type,
                        'verified' => $verified,
                        'has_challenge' => filled($domain->verification_token),
                        'verification_action' => url('/platform/tenants/'.$tenant->getKey().'/domains/'.$domain->getKey().'/verify'),
                        'purpose' => match ((string) $domain->type) {
                            'website' => 'Website publik',
                            'sistem' => 'Sistem / login',
                            default => 'Subdomain platform',
                        },
                        'verification' => $isSubdomain
                            ? 'Dikelola platform'
                            : ($verified ? 'Terverifikasi' : 'Menunggu bukti'),
                        'health' => $health,
                        'health_label' => $healthLabel($health),
                        'health_source' => 'platform_domain_health_checks',
                        'dns_status' => $dnsStatus,
                        'https_status' => $httpsStatus,
                        'https_expires_at' => $toIso($healthRecord?->https_expires_at),
                        'owner' => $isSubdomain ? 'Platform' : 'PIC tenant / operator domain',
                        'next_action' => $isSubdomain
                            ? 'Dikelola platform; tidak perlu bukti manual.'
                            : ($verified
                                ? 'Pantau DNS, HTTPS, dan ketersediaan pada ledger Domain & Website.'
                                : 'PIC tenant memasang record TXT; operator memeriksa ulang.'),
                    ];
                })->values()->all(),
            ],
            'modules' => [
                'total' => $modules->count(),
                'latest_installed_at' => $toIso($modules->pluck('installed_at')->filter()->sortByDesc($dateTimestamp)->first()),
            ],
            'support' => [
                'total' => $tickets->count(),
                'open' => $tickets->where('status', 'open')->count(),
                'waiting' => $tickets->where('status', 'waiting')->count(),
                'urgent' => $tickets->where('priority', 'urgent')->whereIn('status', ['open', 'waiting'])->count(),
                'latest' => $latestTickets,
            ],
            'notifications' => [
                'important' => $announcementCount,
                'latest' => $announcements->map(fn ($announcement): array => [
                    'id' => $announcement->getKey(),
                    'title' => $announcement->title,
                    'category' => $announcement->category,
                    'priority' => $announcement->priority,
                    'published_at' => $announcement->published_at?->toIso8601String(),
                ])->values()->all(),
            ],
            'history' => $auditHistory,
            'next_steps' => $nextSteps,
        ];
    }

    /** @return list<array{id:int, action_label:string, subject_label:string, actor:string, created_at:string}> */
    private function tenantAuditHistory(Tenant $tenant): array
    {
        $connection = $this->centralConnection();
        if (! Schema::connection($connection)->hasTable('audit_logs')) {
            return [];
        }

        $domainLabels = $tenant->domains->mapWithKeys(fn (Domain $domain): array => [
            (string) $domain->getKey() => (string) $domain->domain,
        ]);
        $actions = [
            'tenant.created' => 'Tenant dibuat',
            'tenant.updated' => 'Profil tenant diperbarui',
            'tenant.status_changed' => 'Status tenant diubah',
            'tenant.modules_synced' => 'Aktivasi modul disinkronkan',
            'domain.verification_checked' => 'Bukti domain diperiksa',
            'domain.verification_token_rotated' => 'Challenge domain diputar',
        ];

        $rows = DB::connection($connection)->table('audit_logs as logs')
            ->leftJoin('users as actors', 'actors.id', '=', 'logs.user_id')
            ->whereNull('logs.tenant_id')
            ->whereIn('logs.action', array_keys($actions))
            ->where(function ($query) use ($tenant, $domainLabels): void {
                $query->where(function ($tenantEvents) use ($tenant): void {
                    $tenantEvents->where('logs.subject_type', Tenant::class)
                        ->where('logs.subject_id', (string) $tenant->getKey());
                });

                if ($domainLabels->isNotEmpty()) {
                    $query->orWhere(function ($domainEvents) use ($domainLabels): void {
                        $domainEvents->where('logs.subject_type', Domain::class)
                            ->whereIn('logs.subject_id', $domainLabels->keys()->all());
                    });
                }
            })
            ->orderByDesc('logs.created_at')
            ->limit(8)
            ->get(['logs.id', 'logs.action', 'logs.subject_type', 'logs.subject_id', 'actors.name as actor_name', 'logs.created_at']);

        return $rows->map(function ($row) use ($actions, $domainLabels, $tenant): array {
            $subjectLabel = $row->subject_type === Tenant::class
                ? (string) ($tenant->public_name ?: $tenant->name)
                : (string) ($domainLabels->get((string) $row->subject_id) ?? 'Domain tenant');

            return [
                'id' => (int) $row->id,
                'action_label' => $actions[$row->action],
                'subject_label' => $subjectLabel,
                'actor' => filled($row->actor_name) ? (string) $row->actor_name : 'Sistem',
                'created_at' => CarbonImmutable::parse((string) $row->created_at)->toIso8601String(),
            ];
        })->values()->all();
    }

    /** @return array{email:string,password:string,admin_url?:string}|null */
    private function pullTenantCredentials(Request $request): ?array
    {
        $ciphertext = $request->session()->pull('tenant_credentials_ciphertext');
        if (is_string($ciphertext) && $ciphertext !== '') {
            try {
                $credentials = json_decode(Crypt::decryptString($ciphertext), true, 512, JSON_THROW_ON_ERROR);
            } catch (DecryptException|\JsonException) {
                return null;
            }

            if (is_array($credentials)
                && is_string($credentials['email'] ?? null)
                && is_string($credentials['password'] ?? null)) {
                return array_filter([
                    'email' => $credentials['email'],
                    'password' => $credentials['password'],
                    'admin_url' => is_string($credentials['admin_url'] ?? null) ? $credentials['admin_url'] : null,
                ], static fn (mixed $value): bool => $value !== null);
            }

            return null;
        }

        // Consume one-time plaintext flashes created before the encrypted payload rollout.
        $legacy = $request->session()->pull('tenant_credentials');
        if (is_array($legacy)
            && is_string($legacy['email'] ?? null)
            && is_string($legacy['password'] ?? null)) {
            return array_filter([
                'email' => $legacy['email'],
                'password' => $legacy['password'],
                'admin_url' => is_string($legacy['admin_url'] ?? null) ? $legacy['admin_url'] : null,
            ], static fn (mixed $value): bool => $value !== null);
        }

        return null;
    }

    /** @return array{domain:string,txt_value:string}|null */
    private function pullDomainChallenge(Request $request): ?array
    {
        $ciphertext = $request->session()->pull('domain_verification_challenge_ciphertext');
        if (is_string($ciphertext) && $ciphertext !== '') {
            try {
                $challenge = json_decode(Crypt::decryptString($ciphertext), true, 512, JSON_THROW_ON_ERROR);
            } catch (DecryptException|\JsonException) {
                return null;
            }

            if (is_array($challenge)
                && is_string($challenge['domain'] ?? null)
                && is_string($challenge['txt_value'] ?? null)) {
                return ['domain' => $challenge['domain'], 'txt_value' => $challenge['txt_value']];
            }

            return null;
        }

        // Consume one-time plaintext flashes created before the encrypted payload rollout.
        $legacy = $request->session()->pull('domain_verification_challenge');
        if (is_array($legacy)
            && is_string($legacy['domain'] ?? null)
            && is_string($legacy['txt_value'] ?? null)) {
            return ['domain' => $legacy['domain'], 'txt_value' => $legacy['txt_value']];
        }

        return null;
    }

    private function centralConnection(): string
    {
        return (string) config('tenancy.database.central_connection', config('database.default'));
    }

    private function paginate(Collection $items, int $perPage, Request $request): LengthAwarePaginator
    {
        $page = max(1, (int) $request->integer('page', 1));
        $slice = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return new \Illuminate\Pagination\LengthAwarePaginator(
            $slice,
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );
    }

    private static function statusLabel(?string $status): string
    {
        return match ($status) {
            'registered' => 'Terdaftar',
            'active' => 'Aktif',
            'suspended' => 'Ditangguhkan',
            'inactive' => 'Nonaktif',
            default => 'Belum ada data',
        };
    }
}
