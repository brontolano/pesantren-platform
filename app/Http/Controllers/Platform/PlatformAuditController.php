<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\PlatformNavigation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformAuditController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isPlatformSuperAdmin(), 403);

        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:120'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'until' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $action = trim((string) ($filters['action'] ?? ''));
        $search = trim((string) ($filters['q'] ?? ''));
        $from = $filters['from'] ?? null;
        $until = $filters['until'] ?? null;

        // This page is the platform ledger. Tenant audit records stay in their
        // own tenant database and are never included in this query.
        $base = AuditLog::query()->whereNull('tenant_id');
        $logs = (clone $base)
            ->with('user:id,name')
            ->when($action !== '', fn ($query) => $query->where('action', $action))
            ->when($search !== '', fn ($query) => $query->where(function ($nested) use ($search): void {
                $nested->where('action', 'like', '%'.$search.'%')
                    ->orWhere('subject_type', 'like', '%'.$search.'%')
                    ->orWhere('subject_id', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($actor) => $actor->where('name', 'like', '%'.$search.'%'));
            }))
            ->when($from, fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($until, fn ($query) => $query->whereDate('created_at', '<=', $until))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        $logs->setCollection($logs->getCollection()->map(fn (AuditLog $log): array => [
            'id' => $log->getKey(),
            'action' => $log->action,
            'subject' => $log->subject_type
                ? class_basename((string) $log->subject_type).($log->subject_id ? ' #'.$log->subject_id : '')
                : '—',
            'actor' => $log->user?->name ?: 'Sistem',
            'created_at' => $log->created_at?->toIso8601String(),
        ]));

        return Inertia::render('Platform/Audit', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('audit'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'filters' => [
                'action' => $action,
                'q' => $search,
                'from' => $from,
                'until' => $until,
            ],
            'actions' => (clone $base)->select('action')->distinct()->orderBy('action')->pluck('action')->values(),
            'logs' => $logs,
            'summary' => [
                'total' => (clone $base)->count(),
                'last_24_hours' => (clone $base)->where('created_at', '>=', now()->subDay())->count(),
            ],
        ]);
    }
}
