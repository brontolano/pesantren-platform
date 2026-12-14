<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Filament\Resources\Tenants\TenantResource;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Services\AuditLogger;
use App\Services\PlatformTenantManagementService;
use App\Services\PlatformTenantLocationHistoryService;
use App\Support\PlatformNavigation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformTenantController extends Controller
{
    public function create(Request $request): Response
    {
        $user = $request->user();
        $this->guard($user);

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

    public function edit(Request $request, Tenant $tenant): Response
    {
        $user = $request->user();
        $this->guard($user);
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

        $redirect = redirect()->to(url('/platform/tenants/'.$result['tenant']->getKey()))
            ->with('success', 'Mitra baru berhasil dibuat dan ruang kerjanya sedang disiapkan.');
        if ($credentials['password'] !== null) {
            $redirect->with('tenant_credentials', $credentials);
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

    public function index(Request $request): Response
    {
        $user = $request->user();
        $this->guard($user);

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

    public function show(Request $request, Tenant $tenant): Response
    {
        $user = $request->user();
        $this->guard($user);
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
        $history = Schema::connection($this->centralConnection())->hasTable('platform_tenant_location_histories')
            ? app(PlatformTenantLocationHistoryService::class)->historyLines($tenant)
            : [];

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
                'location' => [
                    'coordinates' => TenantResource::locationCoordinates($tenant),
                    'maps_url' => TenantResource::googleMapsUrl($tenant),
                    'history' => $history,
                ],
                'modules' => $modules->all(),
                'visits' => $this->mapVisits($tenant->visitSchedules ?? collect()),
            ],
            'credentials' => $request->session()->pull('tenant_credentials'),
            'permissions' => ['manage' => TenantResource::canRecovery($user)],
            'actions' => [
                'list' => url('/platform/tenants'),
                'status' => url('/platform/tenants/'.$tenant->getKey().'/status'),
                'edit' => url('/platform/tenants/'.$tenant->getKey().'/edit'),
                'modules' => url('/platform/tenants/'.$tenant->getKey().'/modules'),
                'legacy_edit' => url('/platform/tenants/'.$tenant->getKey().'/edit'),
            ],
        ]);
    }

    public function updateStatus(Request $request, Tenant $tenant): RedirectResponse
    {
        $user = $request->user();
        $this->guard($user);

        $data = $request->validate([
            'status' => ['required', Rule::in(['registered', 'active', 'suspended', 'inactive'])],
            'reason' => ['nullable', 'string', 'max:1000', 'required_if:status,suspended,inactive'],
        ]);

        $before = $tenant->status;
        $status = (string) $data['status'];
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
            'reason' => $data['reason'] ?? null,
            'source' => 'platform_theme_1',
        ]);

        return redirect()->to(url('/platform/tenants/'.$tenant->getKey()))
            ->with('success', 'Status mitra diperbarui.');
    }

    private function guard(?object $user): void
    {
        abort_unless($user instanceof \App\Models\User && TenantResource::canRecovery($user), 403);
    }

    /** @return array<string, mixed> */
    private function editorProps(\App\Models\User $user): array
    {
        return [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('tenants'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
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
            'contact_person' => $tenant->getAttribute('contact_person'),
            'contact_email' => $tenant->getAttribute('contact_email'),
            'contact_phone' => $tenant->getAttribute('contact_phone'),
            'contact_address' => $tenant->getAttribute('contact_address') ?? $tenant->getAttribute('address'),
            'location_latitude' => $tenant->getAttribute('location_latitude'),
            'location_longitude' => $tenant->getAttribute('location_longitude'),
            'status' => $tenant->status ?: ($tenant->is_active ? 'active' : 'inactive'),
            'primary_domain' => $tenant->domains->firstWhere('type', 'subdomain')?->domain,
            'website_domain' => $tenant->domains->firstWhere('type', 'website')?->domain,
            'sistem_domain' => $tenant->domains->firstWhere('type', 'sistem')?->domain,
        ];
    }

    /** @return array<string, mixed> */
    private function validateForm(Request $request, ?Tenant $tenant = null): array
    {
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

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'contact_address' => ['nullable', 'string', 'max:500'],
            'location_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:location_longitude'],
            'location_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:location_latitude'],
            'status' => ['required', Rule::in(['registered', 'active', 'suspended', 'inactive'])],
            'primary_domain' => ['required', 'string', 'max:255', $domainRule],
            'website_domain' => ['nullable', 'string', 'max:255', $domainRule],
            'sistem_domain' => ['nullable', 'string', 'max:255', $domainRule],
        ];
        if ($tenant === null) {
            $rules['id'] = ['required', 'alpha_dash', 'max:255', 'unique:tenants,id'];
        }

        return $request->validate($rules);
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
            'status' => $tenant->status ?: ($tenant->is_active ? 'active' : 'inactive'),
            'status_label' => self::statusLabel($tenant->status ?: ($tenant->is_active ? 'active' : 'inactive')),
            'domain' => $domain?->domain,
            'domains' => $tenant->domains->map(fn ($item): array => [
                'domain' => $item->domain,
                'type' => $item->type,
                'verified' => filled($item->verified_at),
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
