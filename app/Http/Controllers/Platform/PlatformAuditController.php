<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PlatformNavigation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PlatformAuditController extends Controller
{
    private const MAX_EXPORT_ROWS = 5000;

    public function index(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        $user = $this->authorizePlatformAudit($request);
        $page = base_path('frontend/central/out/platform/audit/index.html');
        if (is_file($page)) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }
        abort(404, 'Next audit export is missing.');
        $filters = $this->validatedFilters($request);
        $query = $this->filteredQuery($filters);
        $logs = (clone $query)
            ->with('user:id,name')
            ->latest('audit_logs.created_at')
            ->paginate(25)
            ->withQueryString();

        $logs->setCollection($logs->getCollection()->map(fn (AuditLog $log): array => [
            'id' => $log->getKey(),
            'action' => $log->action,
            'subject' => $this->subjectLabel($log->subject_type, $log->subject_id),
            'actor' => $log->user?->name ?: 'Sistem',
            'created_at' => $log->created_at?->toIso8601String(),
        ]));

        $filterQuery = array_filter($filters, static fn (mixed $value): bool => $value !== null && $value !== '');

        return Inertia::render('Platform/Audit', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('audit'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'filters' => $filters,
            'actions' => AuditLog::query()->whereNull('tenant_id')->select('action')->distinct()->orderBy('action')->pluck('action')->values(),
            'operators' => $this->operatorOptions(),
            'tenants' => Tenant::query()
                ->orderBy('name')
                ->get(['id', 'name', 'public_name'])
                ->map(fn (Tenant $tenant): array => [
                    'id' => (string) $tenant->getKey(),
                    'name' => (string) ($tenant->public_name ?: $tenant->name),
                ])
                ->values(),
            'exportUrl' => route('platform.audit.export', $filterQuery),
            'logs' => $logs,
            'summary' => [
                'total' => AuditLog::query()->whereNull('tenant_id')->count(),
                'last_24_hours' => AuditLog::query()->whereNull('tenant_id')->where('created_at', '>=', now()->subDay())->count(),
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorizePlatformAudit($request); $filters = $this->validatedFilters($request);
        $logs = $this->filteredQuery($filters)->with('user:id,name')->latest('audit_logs.created_at')->limit(100)->get()->map(fn (AuditLog $log): array => ['id'=>$log->getKey(),'action'=>$log->action,'subject'=>$this->subjectLabel($log->subject_type,$log->subject_id),'actor'=>$log->user?->name ?: 'Sistem','created_at'=>$log->created_at?->toIso8601String()])->values();
        $base = AuditLog::query()->whereNull('tenant_id');
        return response()->json(['ok'=>true,'data'=>['logs'=>$logs,'summary'=>['total'=>$base->count(),'last_24_hours'=>(clone $base)->where('created_at','>=',now()->subDay())->count()]]])->header('Cache-Control','private, no-store');
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $this->authorizePlatformAudit($request);
        $filters = $this->validatedFilters($request);
        $query = $this->filteredQuery($filters)
            ->leftJoin('users as audit_actors', 'audit_actors.id', '=', 'audit_logs.user_id')
            ->select([
                'audit_logs.action',
                'audit_logs.subject_type',
                'audit_logs.subject_id',
                'audit_logs.created_at',
                'audit_actors.name as actor_name',
            ])
            ->latest('audit_logs.created_at')
            ->limit(self::MAX_EXPORT_ROWS);

        $exportEvent = app(AuditLogger::class)->log('platform.audit.exported', $user, null, [
            'filter_action' => $filters['action'],
            'filter_operator_id' => $filters['operator'],
            'filter_tenant_id' => $filters['tenant'],
            'filter_from' => $filters['from'],
            'filter_until' => $filters['until'],
            'row_limit' => self::MAX_EXPORT_ROWS,
        ]);
        $query->where('audit_logs.id', '<>', $exportEvent->getKey());

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Waktu', 'Aksi', 'Objek', 'Operator'], ',', '"', '\\');

            foreach ($query->cursor() as $row) {
                $cells = [
                    (string) $row->created_at,
                    (string) $row->action,
                    $this->subjectLabel($row->subject_type, $row->subject_id),
                    (string) ($row->actor_name ?: 'Sistem'),
                ];

                fputcsv($output, array_map(fn (string $cell): string => $this->spreadsheetSafeCell($cell), $cells), ',', '"', '\\');
            }

            fclose($output);
        }, 'platform-audit-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** @param array{action:?string,q:?string,operator:?string,tenant:?string,from:?string,until:?string} $filters */
    private function filteredQuery(array $filters): Builder
    {
        $query = AuditLog::query()->whereNull('audit_logs.tenant_id');

        if ($filters['action'] !== null) {
            $query->where('audit_logs.action', $filters['action']);
        }

        if ($filters['operator'] !== null) {
            $query->where('audit_logs.user_id', $filters['operator']);
        }

        if ($filters['tenant'] !== null) {
            $tenantId = $filters['tenant'];
            $domainModel = config('tenancy.domain_model');
            $domainIds = is_string($domainModel) && class_exists($domainModel)
                ? $domainModel::query()->where('tenant_id', $tenantId)->pluck('id')->map(static fn (mixed $id): string => (string) $id)->all()
                : [];

            $query->where(function (Builder $subjectQuery) use ($tenantId, $domainModel, $domainIds): void {
                $subjectQuery->where(function (Builder $tenantQuery) use ($tenantId): void {
                    $tenantQuery->where('audit_logs.subject_type', Tenant::class)
                        ->where('audit_logs.subject_id', $tenantId);
                });

                if ($domainIds !== [] && is_string($domainModel)) {
                    $subjectQuery->orWhere(function (Builder $domainQuery) use ($domainModel, $domainIds): void {
                        $domainQuery->where('audit_logs.subject_type', $domainModel)
                            ->whereIn('audit_logs.subject_id', $domainIds);
                    });
                }

                $subjectQuery->orWhereJsonContains('audit_logs.metadata->tenant_id', $tenantId);
            });
        }

        if ($filters['q'] !== null) {
            $search = $filters['q'];
            $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery->where('audit_logs.action', 'like', '%'.$search.'%')
                    ->orWhere('audit_logs.subject_type', 'like', '%'.$search.'%')
                    ->orWhere('audit_logs.subject_id', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn (Builder $actorQuery) => $actorQuery->where('name', 'like', '%'.$search.'%'));
            });
        }

        if ($filters['from'] !== null) {
            $query->whereDate('audit_logs.created_at', '>=', $filters['from']);
        }

        if ($filters['until'] !== null) {
            $query->whereDate('audit_logs.created_at', '<=', $filters['until']);
        }

        return $query;
    }

    /** @return list<array{id:int|string,name:string}> */
    private function operatorOptions(): array
    {
        $loggedOperatorIds = AuditLog::query()
            ->whereNull('audit_logs.tenant_id')
            ->whereNotNull('audit_logs.user_id')
            ->select('audit_logs.user_id');

        return User::query()
            ->whereNull('tenant_id')
            ->whereIn('id', $loggedOperatorIds)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user): array => ['id' => $user->getKey(), 'name' => (string) $user->name])
            ->all();
    }

    /** @return array{action:?string,q:?string,operator:?string,tenant:?string,from:?string,until:?string} */
    private function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:120'],
            'operator' => ['nullable', 'integer', Rule::exists('users', 'id')->whereNull('tenant_id')],
            'tenant' => ['nullable', 'string', 'max:255', 'exists:tenants,id'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'until' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return [
            'action' => filled($filters['action'] ?? null) ? trim((string) $filters['action']) : null,
            'q' => filled($filters['q'] ?? null) ? trim((string) $filters['q']) : null,
            'operator' => filled($filters['operator'] ?? null) ? (string) $filters['operator'] : null,
            'tenant' => filled($filters['tenant'] ?? null) ? (string) $filters['tenant'] : null,
            'from' => $filters['from'] ?? null,
            'until' => $filters['until'] ?? null,
        ];
    }

    private function authorizePlatformAudit(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isPlatformSuperAdmin(), 403);

        return $user;
    }

    private function subjectLabel(?string $subjectType, int|string|null $subjectId): string
    {
        return $subjectType
            ? class_basename($subjectType).($subjectId ? ' #'.$subjectId : '')
            : '—';
    }

    private function spreadsheetSafeCell(string $value): string
    {
        return preg_match('/^[\x00-\x20]*[=+\-@]/u', $value) === 1
            ? "'".$value
            : $value;
    }
}
