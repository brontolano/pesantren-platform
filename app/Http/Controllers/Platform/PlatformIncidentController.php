<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformAnnouncement;
use App\Models\PlatformIncident;
use App\Models\PlatformMaintenanceWindow;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PlatformNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformIncidentController extends Controller
{
    public function index(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isPlatformSuperAdmin(), 403);
        $page = base_path('frontend/central/out/platform/incidents/index.html');
        if (is_file($page) && ! $request->header('X-Inertia')) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }
        $status = $request->string('status')->toString();
        $status = in_array($status, ['active', 'recovering', 'recovered'], true) ? $status : 'all';
        $component = $request->string('component')->toString();
        $components = ['dns', 'https', 'website', 'database', 'application', 'storage'];
        $component = in_array($component, $components, true) ? $component : 'all';
        $search = mb_substr(trim($request->string('q')->toString()), 0, 120);
        $base = PlatformIncident::query();
        $incidents = (clone $base)->with([
            'tenant', 'ticket', 'resolver', 'announcement',
            'maintenanceWindow:id,title,status,target_scope,tenant_id,starts_at,ends_at',
        ])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($component !== 'all', fn ($query) => $query->where('component', $component))
            ->when($search !== '', fn ($query) => $query->where(function ($nested) use ($search): void {
                $nested->where('incident_key', 'like', '%'.$search.'%')
                    ->orWhereHas('tenant', fn ($tenant) => $tenant->where('name', 'like', '%'.$search.'%'));
            }))
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'recovering' THEN 1 ELSE 2 END")
            ->orderByRaw("CASE impact WHEN 'critical' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->orderByDesc('started_at')
            ->paginate(15)
            ->withQueryString();
        $maintenanceOptions = $this->maintenanceOptions($incidents->getCollection());
        $incidents->setCollection($incidents->getCollection()->map(
            fn (PlatformIncident $incident): array => $this->mapIncident($incident, $maintenanceOptions),
        ));

        return Inertia::render('Platform/Incidents', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('incidents'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'filters' => ['status' => $status, 'component' => $component, 'q' => $search],
            'summary' => [
                'all' => (clone $base)->count(),
                'active' => (clone $base)->where('status', 'active')->count(),
                'recovering' => (clone $base)->where('status', 'recovering')->count(),
                'recovered' => (clone $base)->where('status', 'recovered')->count(),
            ],
            'incidents' => $incidents,
            'components' => array_map(fn (string $value): array => ['key' => $value, 'label' => ucfirst($value)], $components),
            'announcementOptions' => PlatformAnnouncement::query()
                ->with('tenant:id,name')
                ->whereIn('status', ['draft', 'published'])
                ->latest('created_at')
                ->get()
                ->map(fn (PlatformAnnouncement $announcement): array => [
                    'id' => $announcement->getKey(),
                    'title' => $announcement->title,
                    'status' => $announcement->status,
                    'target_scope' => $announcement->target_scope,
                    'tenant_id' => $announcement->tenant_id,
                    'tenant' => $announcement->tenant?->name,
                ])
                ->values()
                ->all(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $user = $request->user(); abort_unless($user instanceof User && $user->isPlatformSuperAdmin(), 403);
        $status = $request->string('status')->toString(); $status = in_array($status, ['active','recovering','recovered'], true) ? $status : 'all';
        $rows = PlatformIncident::query()->with('tenant:id,name')->when($status !== 'all', fn ($q) => $q->where('status', $status))->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'recovering' THEN 1 ELSE 2 END")->orderByDesc('started_at')->limit(100)->get()->map(fn (PlatformIncident $incident): array => $this->mapIncident($incident, collect()))->values();
        $base = PlatformIncident::query();
        return response()->json(['ok' => true, 'data' => ['rows' => $rows, 'summary' => ['all' => $base->count(), 'active' => (clone $base)->where('status','active')->count(), 'recovering' => (clone $base)->where('status','recovering')->count(), 'recovered' => (clone $base)->where('status','recovered')->count()]]])->header('Cache-Control', 'private, no-store');
    }

    public function updateAnnouncement(Request $request, PlatformIncident $incident): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isPlatformSuperAdmin(), 403);

        $data = $request->validate([
            'announcement_id' => ['nullable', 'integer'],
        ]);
        $announcementId = $data['announcement_id'] ?? null;
        $announcement = null;

        if ($announcementId !== null) {
            $announcement = PlatformAnnouncement::query()
                ->whereKey((int) $announcementId)
                ->whereIn('status', ['draft', 'published'])
                ->where(fn ($query) => $query
                    ->where('target_scope', 'all')
                    ->orWhere(fn ($tenantQuery) => $tenantQuery
                        ->where('target_scope', 'tenant')
                        ->where('tenant_id', $incident->tenant_id)))
                ->firstOrFail();
        }

        $centralConnection = (string) config('tenancy.database.central_connection', config('database.default'));
        DB::connection($centralConnection)->transaction(function () use ($incident, $announcement, $user): void {
            $before = $incident->platform_announcement_id;
            $incident->forceFill(['platform_announcement_id' => $announcement?->getKey()])->save();
            app(AuditLogger::class)->log('platform_incident.announcement_linked', $user, $incident, [
                'before_announcement_id' => $before,
                'announcement_id' => $announcement?->getKey(),
                'tenant_id' => $incident->tenant_id,
            ]);
        });

        return redirect()->to(url('/platform/log-gangguan'))->with('success', $announcement
            ? 'Pengumuman berhasil ditautkan ke insiden.'
            : 'Tautan pengumuman dari insiden dilepas.');
    }

    public function updateMaintenanceWindow(Request $request, PlatformIncident $incident): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isPlatformSuperAdmin(), 403);

        $data = $request->validate([
            'maintenance_window_id' => ['present', 'nullable', 'integer'],
        ]);
        $maintenanceWindowId = $data['maintenance_window_id'] ?? null;
        $maintenanceWindow = null;

        if ($maintenanceWindowId !== null) {
            $maintenanceWindow = PlatformMaintenanceWindow::query()
                ->whereKey((int) $maintenanceWindowId)
                ->whereIn('status', [
                    PlatformMaintenanceWindow::STATUS_SCHEDULED,
                    PlatformMaintenanceWindow::STATUS_ACTIVE,
                    PlatformMaintenanceWindow::STATUS_COMPLETED,
                ])
                ->where(function ($query) use ($incident): void {
                    $query->where('target_scope', PlatformMaintenanceWindow::TARGET_ALL);

                    if ($incident->tenant_id !== null) {
                        $query->orWhere(fn ($tenantQuery) => $tenantQuery
                            ->where('target_scope', PlatformMaintenanceWindow::TARGET_TENANT)
                            ->where('tenant_id', $incident->tenant_id));
                    }
                })
                ->firstOrFail();
        }

        $centralConnection = (string) config('tenancy.database.central_connection', config('database.default'));
        DB::connection($centralConnection)->transaction(function () use ($incident, $maintenanceWindow, $user): void {
            $before = $incident->platform_maintenance_window_id;
            $incident->forceFill(['platform_maintenance_window_id' => $maintenanceWindow?->getKey()])->save();
            app(AuditLogger::class)->log('platform_incident.maintenance_window_linked', $user, $incident, [
                'before_maintenance_window_id' => $before,
                'maintenance_window_id' => $maintenanceWindow?->getKey(),
                'tenant_id' => $incident->tenant_id,
            ]);
        });

        return redirect()->to(url('/platform/log-gangguan'))->with('success', $maintenanceWindow
            ? 'Jadwal pemeliharaan ditautkan ke insiden.'
            : 'Tautan jadwal pemeliharaan dari insiden dilepas.');
    }

    /** @return array<string, mixed> */
    private function mapIncident(PlatformIncident $incident, Collection $maintenanceOptions): array
    {
        $evidence = collect($incident->evidence ?? [])->filter(fn (mixed $item): bool => is_array($item));
        $recoveryEvidence = collect($incident->recovery_evidence ?? [])->filter(fn (mixed $item): bool => is_array($item));
        $lastEvidenceAt = $this->latestEvidenceTimestamp($evidence->all());
        $lastRecoveryEvidenceAt = $this->latestEvidenceTimestamp($recoveryEvidence->all());
        $evidenceMeasuredAt = $lastEvidenceAt ? Carbon::parse($lastEvidenceAt) : null;
        $evidenceStatus = in_array($incident->status, ['active', 'recovering'], true)
            ? ($evidenceMeasuredAt === null
                ? 'unknown'
                : ($evidenceMeasuredAt->lt(now()->subSeconds(max(1, (int) config('platform.incidents.evidence_stale_after_seconds', 900)))) ? 'stale' : 'fresh'))
            : 'not_applicable';

        return [
            'id' => $incident->getKey(), 'tenant_id' => $incident->tenant_id, 'tenant' => $incident->tenant?->name ?? 'Platform pusat', 'component' => $incident->component,
            'component_label' => match ($incident->component) {
                'dns' => 'DNS', 'https' => 'HTTPS', 'website' => 'Situs', 'database' => 'Database', 'application' => 'Aplikasi', 'storage' => 'Storage', default => ucfirst((string) $incident->component)
            },
            'incident_key' => $incident->incident_key, 'status' => $incident->status,
            'status_label' => match ($incident->status) {
                'active' => 'Aktif', 'recovering' => 'Pemulihan', 'recovered' => 'Pulih', default => $incident->status
            },
            'impact' => $incident->impact, 'impact_label' => match ($incident->impact) {
                'critical' => 'Kritis', 'high' => 'Tinggi', 'medium' => 'Sedang', 'low' => 'Rendah', default => $incident->impact
            },
            'source' => $incident->source, 'started_at' => $incident->started_at?->toIso8601String(), 'resolved_at' => $incident->resolved_at?->toIso8601String(),
            'last_evidence_at' => $lastEvidenceAt,
            'last_recovery_evidence_at' => $lastRecoveryEvidenceAt,
            'evidence_status' => $evidenceStatus,
            'normal_results' => (int) $incident->consecutive_normal_results, 'reopen_count' => (int) $incident->reopen_count,
            'ticket_number' => $incident->ticket?->ticket_number, 'ticket_status' => $incident->ticket?->status, 'resolver' => $incident->resolver?->name,
            'announcement' => $incident->announcement ? [
                'id' => $incident->announcement->getKey(),
                'title' => $incident->announcement->title,
                'status' => $incident->announcement->status,
                'priority' => $incident->announcement->priority,
                'published_at' => $incident->announcement->published_at?->toIso8601String(),
            ] : null,
            'announcement_url' => url('/platform/log-gangguan/'.$incident->getKey().'/announcement'),
            'maintenance_window' => $incident->maintenanceWindow ? $this->mapMaintenanceWindow($incident->maintenanceWindow) : null,
            'maintenance_url' => url('/platform/log-gangguan/'.$incident->getKey().'/maintenance-window'),
            'maintenance_options' => $this->maintenanceOptionsFor($incident, $maintenanceOptions),
            'evidence' => $evidence->take(3)->values()->all(),
        ];
    }

    /** @param array<int, array<string, mixed>> $evidence */
    private function latestEvidenceTimestamp(array $evidence): ?string
    {
        $timestamp = data_get(collect($evidence)->last(), 'recorded_at');
        if (! is_string($timestamp) || trim($timestamp) === '') {
            return null;
        }

        try {
            return Carbon::parse($timestamp)->toIso8601String();
        } catch (\Throwable) {
            return null;
        }
    }

    /** @param Collection<int, PlatformIncident> $incidents
     * @return Collection<int, PlatformMaintenanceWindow>
     */
    private function maintenanceOptions(Collection $incidents): Collection
    {
        $tenantIds = $incidents->pluck('tenant_id')->filter()->unique()->values();
        $linkedIds = $incidents->pluck('platform_maintenance_window_id')->filter()->unique()->values();

        $options = PlatformMaintenanceWindow::query()
            ->select(['id', 'title', 'status', 'target_scope', 'tenant_id', 'starts_at', 'ends_at'])
            ->whereIn('status', [
                PlatformMaintenanceWindow::STATUS_SCHEDULED,
                PlatformMaintenanceWindow::STATUS_ACTIVE,
                PlatformMaintenanceWindow::STATUS_COMPLETED,
            ])
            ->where(function ($query) use ($tenantIds): void {
                $query->where('target_scope', PlatformMaintenanceWindow::TARGET_ALL);
                if ($tenantIds->isNotEmpty()) {
                    $query->orWhere(fn ($tenantQuery) => $tenantQuery
                        ->where('target_scope', PlatformMaintenanceWindow::TARGET_TENANT)
                        ->whereIn('tenant_id', $tenantIds));
                }
            })
            ->orderByDesc('starts_at')
            ->limit(250)
            ->get();

        if ($linkedIds->isNotEmpty()) {
            $options = $options->merge(PlatformMaintenanceWindow::query()
                ->select(['id', 'title', 'status', 'target_scope', 'tenant_id', 'starts_at', 'ends_at'])
                ->whereIn('id', $linkedIds)
                ->get());
        }

        return $options->unique('id')->values();
    }

    /** @param Collection<int, PlatformMaintenanceWindow> $options
     * @return list<array<string, mixed>>
     */
    private function maintenanceOptionsFor(PlatformIncident $incident, Collection $options): array
    {
        return $options
            ->filter(fn (PlatformMaintenanceWindow $window): bool => $window->target_scope === PlatformMaintenanceWindow::TARGET_ALL
                || ($incident->tenant_id !== null
                    && $window->target_scope === PlatformMaintenanceWindow::TARGET_TENANT
                    && (string) $window->tenant_id === (string) $incident->tenant_id))
            ->map(fn (PlatformMaintenanceWindow $window): array => $this->mapMaintenanceWindow($window))
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private function mapMaintenanceWindow(PlatformMaintenanceWindow $window): array
    {
        return [
            'id' => $window->getKey(),
            'title' => $window->title,
            'status' => $window->status,
            'status_label' => match ($window->status) {
                PlatformMaintenanceWindow::STATUS_DRAFT => 'Draf',
                PlatformMaintenanceWindow::STATUS_SCHEDULED => 'Terjadwal',
                PlatformMaintenanceWindow::STATUS_ACTIVE => 'Berlangsung',
                PlatformMaintenanceWindow::STATUS_COMPLETED => 'Selesai',
                PlatformMaintenanceWindow::STATUS_CANCELLED => 'Dibatalkan',
                default => 'Belum diketahui',
            },
            'target_scope' => $window->target_scope,
            'tenant_id' => $window->tenant_id,
            'starts_at' => $window->starts_at?->toIso8601String(),
            'ends_at' => $window->ends_at?->toIso8601String(),
        ];
    }
}
