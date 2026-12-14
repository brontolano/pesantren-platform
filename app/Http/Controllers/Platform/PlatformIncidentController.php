<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformIncident;
use App\Models\User;
use App\Support\PlatformNavigation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformIncidentController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isPlatformSuperAdmin(), 403);
        $status = $request->string('status')->toString();
        $status = in_array($status, ['active', 'recovering', 'recovered'], true) ? $status : 'all';
        $component = $request->string('component')->toString();
        $components = ['dns', 'https', 'website', 'database', 'application', 'storage'];
        $component = in_array($component, $components, true) ? $component : 'all';
        $search = mb_substr(trim($request->string('q')->toString()), 0, 120);
        $base = PlatformIncident::query();
        $incidents = (clone $base)->with(['tenant', 'ticket', 'resolver'])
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
        $incidents->setCollection($incidents->getCollection()->map(fn (PlatformIncident $incident): array => $this->mapIncident($incident)));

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
        ]);
    }

    /** @return array<string, mixed> */
    private function mapIncident(PlatformIncident $incident): array
    {
        return [
            'id' => $incident->getKey(), 'tenant' => $incident->tenant?->name ?? 'Platform pusat', 'component' => $incident->component,
            'component_label' => match ($incident->component) { 'dns' => 'DNS', 'https' => 'HTTPS', 'website' => 'Situs', 'database' => 'Database', 'application' => 'Aplikasi', 'storage' => 'Storage', default => ucfirst((string) $incident->component) },
            'incident_key' => $incident->incident_key, 'status' => $incident->status,
            'status_label' => match ($incident->status) { 'active' => 'Aktif', 'recovering' => 'Pemulihan', 'recovered' => 'Pulih', default => $incident->status },
            'impact' => $incident->impact, 'impact_label' => match ($incident->impact) { 'critical' => 'Kritis', 'high' => 'Tinggi', 'medium' => 'Sedang', 'low' => 'Rendah', default => $incident->impact },
            'source' => $incident->source, 'started_at' => $incident->started_at?->toIso8601String(), 'resolved_at' => $incident->resolved_at?->toIso8601String(),
            'normal_results' => (int) $incident->consecutive_normal_results, 'reopen_count' => (int) $incident->reopen_count,
            'ticket_number' => $incident->ticket?->ticket_number, 'ticket_status' => $incident->ticket?->status, 'resolver' => $incident->resolver?->name,
            'evidence' => collect($incident->evidence ?? [])->filter(fn (mixed $item): bool => is_array($item))->take(3)->values()->all(),
        ];
    }
}
