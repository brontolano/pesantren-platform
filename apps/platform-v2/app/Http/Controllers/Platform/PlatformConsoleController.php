<?php

namespace App\Http\Controllers\Platform;

use App\Auth\PlatformRole;
use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\ModuleCatalogItem;
use App\Models\Organization;
use App\Models\PlatformOperator;
use App\Models\PlatformOperatorInvitation;
use App\Models\SupportTicket;
use App\Models\TenantDomain;
use App\Models\TenantModuleEntitlement;
use App\Services\Platform\PlatformConfiguration;
use App\Services\Platform\PlatformOwnerAccessLock;
use App\Services\Platform\TechnicalMonitor;
use App\Services\Provisioning\CreateTenantDraft;
use App\Services\Provisioning\TenantProvisioningService;
use App\Support\PlatformAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PlatformConsoleController extends Controller
{
    public function dashboard(): View
    {
        $role = request()->user('platform')->platformRole();
        if ($role === PlatformRole::Support) {
            return view('platform.dashboard', ['role' => $role, 'supportOnly' => true]);
        }

        $canViewOrganizations = $role->allows('organizations.view');
        $canViewSupportTickets = request()->user('platform')->hasPlatformPermission('support.tickets.view');
        $followUpCounts = [
            'draft_setup' => 0,
            'pending_setup' => 0,
            'running_setup' => 0,
            'failed_setup' => 0,
            'suspended_service' => 0,
            'unverified_domains' => 0,
        ];
        $websiteHealthCounts = ['healthy' => 0, 'degraded' => 0, 'failed' => 0, 'not_checked' => 0];

        if ($canViewOrganizations) {
            $setupCounts = Organization::query()
                ->selectRaw('SUM(CASE WHEN setup_state = ? THEN 1 ELSE 0 END) AS draft_setup', ['draft'])
                ->selectRaw('SUM(CASE WHEN setup_state = ? THEN 1 ELSE 0 END) AS pending_setup', ['pending'])
                ->selectRaw('SUM(CASE WHEN setup_state = ? THEN 1 ELSE 0 END) AS running_setup', ['running'])
                ->selectRaw('SUM(CASE WHEN setup_state = ? THEN 1 ELSE 0 END) AS failed_setup', ['failed'])
                ->selectRaw('SUM(CASE WHEN service_state = ? THEN 1 ELSE 0 END) AS suspended_service', ['suspended'])
                ->first();

            $followUpCounts = [
                'draft_setup' => (int) $setupCounts->draft_setup,
                'pending_setup' => (int) $setupCounts->pending_setup,
                'running_setup' => (int) $setupCounts->running_setup,
                'failed_setup' => (int) $setupCounts->failed_setup,
                'suspended_service' => (int) $setupCounts->suspended_service,
                'unverified_domains' => Organization::query()->whereHas('domains', fn ($domains) => $domains->where('is_canonical', true)->whereNull('verified_at'))->count(),
            ];

            $publicDomains = TenantDomain::query()
                ->where('purpose', 'public')
                ->whereNotNull('verified_at')
                ->whereHas('organization', fn ($organizations) => $organizations->where('setup_state', 'ready')->where('service_state', 'active'));
            $websiteHealthCounts = [
                'healthy' => (clone $publicDomains)->whereHas('latestWebsiteCheck', fn ($checks) => $checks->where('state', 'healthy'))->count(),
                'degraded' => (clone $publicDomains)->whereHas('latestWebsiteCheck', fn ($checks) => $checks->where('state', 'degraded'))->count(),
                'failed' => (clone $publicDomains)->whereHas('latestWebsiteCheck', fn ($checks) => $checks->where('state', 'failed'))->count(),
                'not_checked' => (clone $publicDomains)->whereDoesntHave('latestWebsiteCheck')->count(),
            ];
        }

        $openSupportTicketCount = $canViewSupportTickets
            ? SupportTicket::query()->whereNotIn('status', ['resolved', 'closed'])->count()
            : null;

        // The superadmin dashboard reads only the central registry and its audit trail.
        $range = (int) request()->query('range', 30);
        $range = in_array($range, [7, 30, 90], true) ? $range : 30;
        $start = now()->startOfDay()->subDays($range - 1);
        $end = now();
        $databaseDriver = DB::connection('central')->getDriverName();
        $dateExpression = $databaseDriver === 'pgsql'
            ? "TO_CHAR(created_at, 'YYYY-MM-DD')"
            : 'DATE(created_at)';
        $dailyTotals = AuditEvent::query()
            ->selectRaw($dateExpression.' as activity_day, COUNT(*) as total')
            ->whereBetween('created_at', [$start, $end])
            ->groupByRaw($dateExpression)
            ->pluck('total', 'activity_day');

        $activitySeries = [];
        for ($offset = 0; $offset < $range; $offset++) {
            $day = $start->copy()->addDays($offset);
            $date = $day->toDateString();
            $activitySeries[] = ['date' => $date, 'label' => $day->format('j M'), 'total' => (int) ($dailyTotals[$date] ?? 0)];
        }

        $maximum = max(1, ...array_column($activitySeries, 'total'));
        $chartPoints = collect($activitySeries)->values()->map(function (array $point, int $index) use ($activitySeries, $maximum): string {
            $x = count($activitySeries) < 2 ? 50 : round(1 + ($index / (count($activitySeries) - 1) * 98), 2);
            $y = round(76 - ($point['total'] / $maximum * 64), 2);

            return $x.','.$y;
        });
        $chartMarks = collect([0, (int) floor(($range - 1) / 4), (int) floor(($range - 1) / 2), (int) floor((($range - 1) * 3) / 4), $range - 1])
            ->unique()
            ->map(fn (int $index): array => ['position' => $range < 2 ? 50 : round($index / ($range - 1) * 100, 2), 'label' => $activitySeries[$index]['label']]);

        $recentEvents = AuditEvent::query()->latest('created_at')->limit(4)->get(['id', 'organization_id', 'actor_type', 'event', 'created_at']);
        $organizationNames = Organization::query()
            ->whereIn('id', $recentEvents->pluck('organization_id')->filter()->unique())
            ->pluck('name', 'id');
        $eventTitles = [
            'organization.draft_created' => 'Pesantren baru didaftarkan',
            'organization.service_state_changed' => 'Status layanan diubah',
            'organization.setup_ready' => 'Penyiapan pesantren selesai',
            'organization.setup_failed' => 'Penyiapan pesantren gagal',
            'organization.technical_check' => 'Pemeriksaan teknis selesai',
            'organization.website_check' => 'Kondisi website berubah',
            'organization.admin_invitation_sent' => 'Undangan admin dikirim',
            'organization.domain_verification_issued' => 'Tantangan verifikasi domain dibuat',
            'organization.domain_verified' => 'Domain organisasi terverifikasi',
            'organization.module_enabled' => 'Layanan diaktifkan untuk pesantren',
            'organization.module_disabled' => 'Layanan dinonaktifkan untuk pesantren',
            'module.availability_changed' => 'Ketersediaan layanan diubah',
            'operator.mfa_enabled' => 'Verifikasi dua langkah diaktifkan',
            'operator.mfa_disabled' => 'Verifikasi dua langkah dinonaktifkan',
        ];
        $recentActivities = $recentEvents->map(fn (AuditEvent $event): array => [
            'title' => $eventTitles[$event->event] ?? 'Aktivitas platform',
            'organization' => $event->organization_id ? ($organizationNames[$event->organization_id] ?? 'Pesantren') : 'Platform',
            'actor' => $event->actor_type === 'platform_operator' ? 'Superadmin' : 'Proses platform',
            'time' => $event->created_at?->timezone('Asia/Jakarta')->diffForHumans(),
        ]);

        return view('platform.dashboard', [
            'counts' => [
                'pesantren' => Organization::query()->count(),
                'operators' => PlatformOperator::query()->where('is_active', true)->count(),
                'services' => ModuleCatalogItem::query()->where('available', true)->where('implemented', true)->count(),
            ],
            'range' => $range,
            'activitySeries' => $activitySeries,
            'activityTotal' => array_sum(array_column($activitySeries, 'total')),
            'chartPoints' => $chartPoints->implode(' '),
            'chartAreaPoints' => '0,86 '.$chartPoints->implode(' ').' 100,86',
            'chartMarks' => $chartMarks,
            'recentActivities' => $recentActivities,
            'canViewOrganizations' => $canViewOrganizations,
            'followUpCounts' => $followUpCounts,
            'websiteHealthCounts' => $websiteHealthCounts,
            'canViewSupportTickets' => $canViewSupportTickets,
            'openSupportTicketCount' => $openSupportTicketCount,
            'role' => $role,
            'supportOnly' => false,
        ]);
    }

    public function accounts(): View
    {
        return view('platform.accounts', [
            'accounts' => PlatformOperator::query()->orderBy('name')->paginate(15),
            'roleOptions' => PlatformRole::options(),
            'currentOperatorId' => request()->user('platform')->getKey(),
            'activeOwnerCount' => PlatformOperator::query()->where('role', 'owner')->where('is_active', true)->count(),
            'canManageOperators' => request()->user('platform')->hasPlatformPermission('operators.manage'),
            'operatorInvitationTtlMinutes' => config('tenancy.operator_invitation_ttl_minutes'),
            'operatorInvitations' => request()->user('platform')->hasPlatformPermission('operators.manage')
                ? PlatformOperatorInvitation::query()->whereNull('accepted_at')->where('expires_at', '>', now())->latest()->get()
                : collect(),
        ]);
    }

    public function updateOperatorAccess(PlatformOperator $operator, Request $request, PlatformAudit $audit, PlatformOwnerAccessLock $ownerAccessLock): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'in:'.implode(',', array_keys(PlatformRole::options()))],
            'is_active' => ['required', 'boolean'],
        ]);
        $actor = $request->user('platform');

        DB::connection('central')->transaction(function () use ($operator, $data, $actor, $audit, $ownerAccessLock): void {
            $ownerAccessLock->acquire();
            $lockedOperator = PlatformOperator::query()->lockForUpdate()->findOrFail($operator->getKey());
            $nextActive = (bool) $data['is_active'];
            $nextRole = (string) $data['role'];

            abort_if($lockedOperator->is($actor) && ($nextActive === false || $nextRole !== 'owner'), 409, 'Minta pemilik platform lain mengubah akses akun Anda.');

            if ($lockedOperator->role === 'owner' && $lockedOperator->is_active && ($nextRole !== 'owner' || $nextActive === false)) {
                $otherActiveOwners = PlatformOperator::query()
                    ->where('id', '<>', $lockedOperator->getKey())
                    ->where('role', 'owner')
                    ->where('is_active', true)
                    ->count();

                abort_if($otherActiveOwners < 1, 409, 'Tetapkan pemilik platform aktif lain sebelum mengubah akses ini.');
            }

            $previous = ['role' => $lockedOperator->role, 'is_active' => $lockedOperator->is_active];
            $next = ['role' => $nextRole, 'is_active' => $nextActive];
            $lockedOperator->forceFill($next + ['access_version' => $lockedOperator->access_version + ($previous !== $next ? 1 : 0)])->save();
            $audit->record('operator.access_changed', null, [
                'from' => $previous,
                'to' => ['role' => $nextRole, 'is_active' => $nextActive],
            ], PlatformOperator::class, $lockedOperator->getKey());
        });

        return back()->with('success', 'Peran dan status akun operator diperbarui.');
    }

    public function organizations(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:160'],
            'setup_state' => ['nullable', 'in:draft,pending,running,ready,failed'],
            'service_state' => ['nullable', 'in:inactive,active,suspended'],
            'module_id' => ['nullable', 'integer', 'min:1'],
            'domain_status' => ['nullable', 'in:unverified,verified,missing'],
            'website_health' => ['nullable', 'in:healthy,degraded,failed,not_checked'],
        ]);
        $modules = ModuleCatalogItem::query()->where('available', true)->orderBy('name')->get(['id', 'name']);

        $operator = DB::connection('central')->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $query = Organization::query()
            ->with('domains.latestWebsiteCheck')
            ->withCount(['moduleEntitlements as enabled_modules_count' => fn ($query) => $query->whereHas('module', fn ($module) => $module->where('available', true)->where('implemented', true))])
            ->withExists(['domains as has_unverified_canonical_domain' => fn ($domains) => $domains->where('is_canonical', true)->whereNull('verified_at')])
            ->withExists(['domains as has_verified_canonical_domain' => fn ($domains) => $domains->where('is_canonical', true)->whereNotNull('verified_at')])
            ->when(trim((string) ($filters['q'] ?? '')) !== '', function ($builder) use ($filters, $operator): void {
                $term = '%'.trim($filters['q']).'%';
                $builder->where(fn ($nested) => $nested->where('name', $operator, $term)->orWhere('canonical_domain', $operator, $term));
            })->when(filled($filters['setup_state'] ?? null), fn ($builder) => $builder->where('setup_state', $filters['setup_state']))
            ->when(filled($filters['service_state'] ?? null), fn ($builder) => $builder->where('service_state', $filters['service_state']))
            ->when(($filters['domain_status'] ?? null) === 'unverified', fn ($builder) => $builder->whereHas('domains', fn ($domains) => $domains->where('is_canonical', true)->whereNull('verified_at')))
            ->when(($filters['domain_status'] ?? null) === 'verified', fn ($builder) => $builder->whereHas('domains', fn ($domains) => $domains->where('is_canonical', true)->whereNotNull('verified_at')))
            ->when(($filters['domain_status'] ?? null) === 'missing', fn ($builder) => $builder->whereDoesntHave('domains', fn ($domains) => $domains->where('is_canonical', true)))
            ->when(in_array($filters['website_health'] ?? null, ['healthy', 'degraded', 'failed'], true), fn ($builder) => $builder->whereHas('domains', fn ($domains) => $domains->where('purpose', 'public')->whereNotNull('verified_at')->whereHas('latestWebsiteCheck', fn ($checks) => $checks->where('state', $filters['website_health']))))
            ->when(($filters['website_health'] ?? null) === 'not_checked', fn ($builder) => $builder->whereHas('domains', fn ($domains) => $domains->where('purpose', 'public')->whereNotNull('verified_at')->whereDoesntHave('latestWebsiteCheck')))
            ->when(filled($filters['module_id'] ?? null) && $modules->contains('id', (int) $filters['module_id']), function ($builder) use ($filters): void {
                $builder->whereHas('moduleEntitlements', fn ($entitlements) => $entitlements->where('module_catalog_item_id', (int) $filters['module_id']));
            });

        return view('platform.organizations', [
            'organizations' => $query->latest('id')->paginate(15)->withQueryString(),
            'modules' => $modules,
            'filters' => $filters,
            'onboardingEnabled' => app(PlatformConfiguration::class)->onboardingEnabled(),
        ]);
    }

    public function storeDraft(Request $request, CreateTenantDraft $drafts, PlatformConfiguration $configuration): RedirectResponse
    {
        if ($configuration->onboardingEnabled() === false) {
            return redirect()->route('platform.organizations.index')->with('error', 'Pembuatan draf pesantren sedang dihentikan sementara.');
        }

        $input = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:160'],
            'official_name' => ['nullable', 'string', 'min:3', 'max:160'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'contact_phone' => ['nullable', 'string', 'max:32', 'regex:/^\+?[0-9 ().-]{8,32}$/'],
            'organization_type' => ['required', 'in:pesantren,yayasan,organisasi_islam,majelis_taklim'],
            'primary_address' => ['nullable', 'string', 'max:500'],
            'canonical_domain' => ['required', 'string', 'max:253'],
            'public_domain' => ['nullable', 'string', 'max:253'],
            'first_admin_email' => ['required', 'email', 'max:190'],
        ], [
            'name.required' => 'Isi nama organisasi.',
            'organization_type.required' => 'Pilih jenis organisasi.',
            'first_admin_email.email' => 'Masukkan alamat email yang valid.',
        ]);

        $draft = $drafts->handle($input);

        return redirect()->route('platform.organizations.index')->with('success', 'Draf organisasi tersimpan. Lanjutkan penyiapan dari daftar organisasi.')->with('created_organization_id', $draft->id);
    }

    public function editOrganizationAddress(Organization $organization): View
    {
        return view('platform.organization-address', compact('organization'));
    }

    public function updateOrganizationAddress(Organization $organization, Request $request, PlatformAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'primary_address' => ['nullable', 'string', 'max:500'],
        ], [
            'primary_address.max' => 'Alamat lokasi utama maksimal 500 karakter.',
        ]);
        $address = filled($data['primary_address'] ?? null) ? trim($data['primary_address']) : null;

        DB::connection('central')->transaction(function () use ($organization, $address, $audit): void {
            $locked = Organization::query()->lockForUpdate()->findOrFail($organization->getKey());
            $previousSet = filled($locked->primary_address);
            $nextSet = filled($address);

            if ($locked->primary_address === $address) {
                return;
            }

            $locked->forceFill(['primary_address' => $address])->save();
            $audit->record('organization.primary_address_updated', $locked->id, [
                'from_set' => $previousSet,
                'to_set' => $nextSet,
            ], Organization::class, $locked->id);
        });

        return redirect()->route('platform.organizations.index')
            ->with('success', 'Alamat lokasi utama pesantren diperbarui.');
    }

    public function editOrganizationIdentity(Organization $organization): View
    {
        return view('platform.organization-identity', compact('organization'));
    }

    public function updateOrganizationIdentity(Organization $organization, Request $request, PlatformAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:160'],
            'official_name' => ['nullable', 'string', 'min:3', 'max:160'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'contact_phone' => ['nullable', 'string', 'max:32', 'regex:/^\\+?[0-9 ().-]{8,32}$/'],
        ], [
            'contact_phone.regex' => 'Masukkan nomor kontak yang valid, termasuk kode negara bila diperlukan.',
        ]);

        $data = [
            'name' => trim($data['name']),
            'official_name' => filled($data['official_name'] ?? null) ? trim($data['official_name']) : null,
            'contact_name' => filled($data['contact_name'] ?? null) ? trim($data['contact_name']) : null,
            'contact_email' => filled($data['contact_email'] ?? null) ? mb_strtolower(trim($data['contact_email'])) : null,
            'contact_phone' => filled($data['contact_phone'] ?? null) ? trim($data['contact_phone']) : null,
        ];

        DB::connection('central')->transaction(function () use ($organization, $data, $audit): void {
            $locked = Organization::query()->lockForUpdate()->findOrFail($organization->getKey());
            $changedFields = collect($data)
                ->filter(fn ($value, string $field): bool => $locked->{$field} !== $value)
                ->keys()
                ->values()
                ->all();

            if ($changedFields === []) {
                return;
            }

            $locked->forceFill($data)->save();
            $audit->record('organization.identity_updated', $locked->id, [
                'changed_fields' => $changedFields,
            ], Organization::class, $locked->id);
        });

        return redirect()->route('platform.organizations.index')
            ->with('success', 'Identitas dan kontak pesantren diperbarui.');
    }

    public function setup(Organization $organization, Request $request, TenantProvisioningService $provisioning): RedirectResponse
    {
        abort_unless(in_array($organization->setup_state, ['draft', 'failed', 'pending', 'running'], true), 409, 'Status penyiapan ini tidak dapat dilanjutkan.');
        $operator = $request->user('platform');
        abort_unless($operator instanceof PlatformOperator, 403);

        $result = $provisioning->retry($organization, (string) $organization->provisioning_key, $operator);
        if ($result->setup_state !== 'ready') {
            return back()->with('error', 'Penyiapan belum selesai. Periksa langkah pemulihan lalu lanjutkan organisasi yang sama.');
        }

        return back()->with('success', 'Tenant siap. Undangan admin pertama dikirim ke penampung email yang dikonfigurasi.');
    }

    public function updateServiceState(Organization $organization, Request $request, PlatformAudit $audit): RedirectResponse
    {
        $data = $request->validate(['service_state' => ['required', 'in:inactive,active,suspended']]);
        DB::connection('central')->transaction(function () use ($organization, $data, $audit): void {
            $locked = Organization::query()->lockForUpdate()->findOrFail($organization->getKey());
            abort_if($data['service_state'] === 'active' && $locked->setup_state !== 'ready', 409, 'Lanjutkan penyiapan tenant sebelum mengaktifkan layanan.');
            $previous = $locked->service_state;
            $locked->forceFill(['service_state' => $data['service_state']])->save();
            if ($previous !== $locked->service_state) {
                $audit->record('organization.service_state_changed', $locked->id, ['from' => $previous, 'to' => $locked->service_state], Organization::class, $locked->id);
            }
        });

        return back()->with('success', 'Status layanan organisasi diperbarui.');
    }

    public function check(Organization $organization, TechnicalMonitor $monitor): RedirectResponse
    {
        $result = $monitor->check($organization);
        $websiteStates = $organization->domains()
            ->where('purpose', 'public')
            ->whereNotNull('verified_at')
            ->with('latestWebsiteCheck')
            ->get()
            ->map(fn ($domain) => $domain->latestWebsiteCheck?->state ?? 'not_checked');
        $websiteFailed = $websiteStates->contains('failed') || $websiteStates->contains('degraded');
        $websiteSummary = $websiteStates->isEmpty()
            ? 'Belum ada domain situs publik terverifikasi.'
            : ($websiteFailed ? 'Ada domain situs yang perlu ditinjau.' : 'Domain situs merespons melalui HTTPS.');

        return back()->with($result->state === 'healthy' && ! $websiteFailed ? 'success' : 'error', 'Database tenant: '.$result->state.'. '.$websiteSummary);
    }

    public function modules(): View
    {
        return view('platform.modules', [
            'modules' => ModuleCatalogItem::query()->orderBy('name')->get(),
            'canManageCatalog' => request()->user('platform')->hasPlatformPermission('modules.catalog.manage'),
        ]);
    }

    public function updateModuleAvailability(ModuleCatalogItem $module, Request $request, PlatformAudit $audit): RedirectResponse
    {
        $data = $request->validate(['available' => ['required', 'boolean']]);
        $available = (bool) $data['available'];
        $changed = DB::connection('central')->transaction(function () use ($module, $available, $audit): bool {
            $locked = ModuleCatalogItem::query()->lockForUpdate()->findOrFail($module->getKey());
            abort_if($available && $locked->implemented === false, 409, 'Modul belum memiliki implementasi yang dapat diaktifkan.');
            abort_if($locked->key === 'identity' && $available === false, 409, 'Modul identitas wajib tersedia untuk setiap organisasi.');

            $previous = $locked->available;
            if ($previous === $available) {
                return false;
            }

            $locked->forceFill(['available' => $available])->save();
            $audit->record('module.availability_changed', null, [
                'module_key' => $locked->key,
                'from' => $previous,
                'to' => $available,
            ], ModuleCatalogItem::class, $locked->getKey());

            return true;
        });

        if ($changed === false) {
            return back()->with('success', 'Ketersediaan modul tidak berubah.');
        }

        return back()->with('success', 'Ketersediaan modul diperbarui.');
    }

    public function organizationModules(Organization $organization): View
    {
        $modules = ModuleCatalogItem::query()
            ->with(['entitlements' => fn ($query) => $query->where('organization_id', $organization->id)])
            ->orderBy('name')
            ->get();

        return view('platform.organization-modules', [
            'organization' => $organization,
            'modules' => $modules,
            'canManage' => request()->user('platform')->hasPlatformPermission('organizations.modules.manage'),
        ]);
    }

    public function updateOrganizationModule(Organization $organization, ModuleCatalogItem $module, Request $request, PlatformAudit $audit): RedirectResponse
    {
        $data = $request->validate(['enabled' => ['required', 'boolean']]);
        $enabled = (bool) $data['enabled'];
        abort_unless($organization->setup_state === 'ready', 409, 'Siapkan tenant sebelum mengatur modul organisasi.');
        abort_if($module->key === 'identity' && $enabled === false, 409, 'Modul identitas wajib tersedia untuk setiap organisasi.');
        abort_if($enabled && ($module->available === false || $module->implemented === false), 409, 'Modul belum tersedia untuk diaktifkan.');

        DB::connection('central')->transaction(function () use ($organization, $module, $enabled, $request, $audit): void {
            $lockedOrganization = Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $lockedModule = ModuleCatalogItem::query()->lockForUpdate()->findOrFail($module->id);
            abort_unless($lockedOrganization->setup_state === 'ready', 409, 'Siapkan tenant sebelum mengatur modul organisasi.');
            abort_if($lockedModule->key === 'identity' && $enabled === false, 409, 'Modul identitas wajib tersedia untuk setiap organisasi.');
            abort_if($enabled && ($lockedModule->available === false || $lockedModule->implemented === false), 409, 'Modul belum tersedia untuk diaktifkan.');

            $entitlement = TenantModuleEntitlement::query()
                ->where('organization_id', $lockedOrganization->id)
                ->where('module_catalog_item_id', $lockedModule->id)
                ->first();

            if ($enabled && $entitlement === null) {
                TenantModuleEntitlement::query()->create([
                    'organization_id' => $lockedOrganization->id,
                    'module_catalog_item_id' => $lockedModule->id,
                    'enabled_by' => $request->user('platform')?->getAuthIdentifier(),
                    'enabled_at' => now(),
                ]);
                $audit->record('organization.module_enabled', $lockedOrganization->id, ['module_key' => $lockedModule->key], Organization::class, $lockedOrganization->id);
            } elseif ($enabled === false && $entitlement !== null) {
                $entitlement->delete();
                $audit->record('organization.module_disabled', $lockedOrganization->id, ['module_key' => $lockedModule->key], Organization::class, $lockedOrganization->id);
            }
        });

        return back()->with('success', $enabled ? 'Modul diaktifkan untuk organisasi.' : 'Modul dinonaktifkan untuk organisasi.');
    }

    public function activity(): View
    {
        return view('platform.activity', ['events' => AuditEvent::query()->latest('created_at')->paginate(25)]);
    }
}
