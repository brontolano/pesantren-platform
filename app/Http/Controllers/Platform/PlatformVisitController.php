<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformVisitSchedule;
use App\Models\User;
use App\Services\PlatformVisitService;
use App\Support\PlatformNavigation;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformVisitController extends Controller
{
    public function index(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        $user = $this->guard($request);
        $page = base_path('frontend/central/out/platform/visits/index.html');
        if (is_file($page)) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }
        abort(404, 'Next visits export is missing.');
        $status = $request->string('status')->toString();
        $status = in_array($status, ['waiting_contact', 'coordinating', 'scheduled', 'completed', 'cancelled'], true) ? $status : 'all';
        $search = mb_substr(trim($request->string('q')->toString()), 0, 120);
        $view = $request->string('view')->toString() === 'week' ? 'week' : 'month';
        $month = $this->month($request->string('month')->toString());
        $base = PlatformVisitSchedule::query();
        $query = (clone $base)->with(['tenant', 'officer', 'reports'])
            ->when($status !== 'all', fn ($builder) => $builder->where('status', $status))
            ->when($search !== '', fn ($builder) => $builder->where(function ($nested) use ($search): void {
                $nested->whereHas('tenant', fn ($tenant) => $tenant->where('name', 'like', '%'.$search.'%'))
                    ->orWhere('type', 'like', '%'.$search.'%');
            }))
            ->orderByRaw("CASE status WHEN 'waiting_contact' THEN 0 WHEN 'coordinating' THEN 1 WHEN 'scheduled' THEN 2 WHEN 'completed' THEN 3 ELSE 4 END")
            ->orderByRaw('scheduled_at IS NULL DESC')
            ->orderBy('scheduled_at')
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        return Inertia::render('Platform/Visits', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('visits'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'filters' => ['status' => $status, 'q' => $search, 'view' => $view, 'month' => $month->format('Y-m')],
            'summary' => [
                'all' => (clone $base)->count(),
                'waiting_contact' => (clone $base)->where('status', 'waiting_contact')->count(),
                'coordinating' => (clone $base)->where('status', 'coordinating')->count(),
                'scheduled' => (clone $base)->where('status', 'scheduled')->count(),
                'completed' => (clone $base)->where('status', 'completed')->count(),
                'cancelled' => (clone $base)->where('status', 'cancelled')->count(),
            ],
            'visits' => $query->map(fn (PlatformVisitSchedule $visit): array => $this->mapVisit($visit))->values(),
            'calendar' => $this->calendar($query, $month, $view),
            'staff' => $this->staff()->map(fn (User $staff): array => ['id' => $staff->getKey(), 'name' => $staff->name])->values(),
            'actions' => [
                'index' => url('/platform/platform-visit-schedules'),
                'reschedule_base' => url('/platform/platform-visit-schedules'),
                'confirm_base' => url('/platform/platform-visit-schedules'),
                'report_base' => url('/platform/platform-visit-schedules'),
                'follow_up_base' => url('/platform/platform-visit-schedules'),
                'cancel_base' => url('/platform/platform-visit-schedules'),
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $user=$this->guard($request); $base=PlatformVisitSchedule::query(); $rows=(clone $base)->with(['tenant','officer','reports'])->orderBy('scheduled_at')->limit(100)->get()->map(fn(PlatformVisitSchedule $visit):array=>$this->mapVisit($visit))->values();
        return response()->json(['ok'=>true,'data'=>['rows'=>$rows,'summary'=>['all'=>$base->count(),'waiting_contact'=>(clone $base)->where('status','waiting_contact')->count(),'coordinating'=>(clone $base)->where('status','coordinating')->count(),'scheduled'=>(clone $base)->where('status','scheduled')->count(),'completed'=>(clone $base)->where('status','completed')->count()]]])->header('Cache-Control','private, no-store');
    }

    public function reschedule(Request $request, PlatformVisitSchedule $visit): RedirectResponse
    {
        $user = $this->guard($request);
        $data = $request->validate(['scheduled_at' => ['required', 'date'], 'reason' => ['required', 'string', 'max:1000']]);
        app(PlatformVisitService::class)->reschedule($visit, $data['scheduled_at'], (int) $user->getKey(), trim($data['reason']));

        return $this->back('Tanggal pengganti ditahan untuk konfirmasi.');
    }

    public function confirm(Request $request, PlatformVisitSchedule $visit): RedirectResponse
    {
        $user = $this->guard($request);
        app(PlatformVisitService::class)->confirm($visit, (int) $user->getKey());

        return $this->back('Kunjungan dikonfirmasi.');
    }

    public function report(Request $request, PlatformVisitSchedule $visit): RedirectResponse
    {
        $user = $this->guard($request);
        $data = $request->validate([
            'objective' => ['required', 'string', 'max:3000'],
            'activities' => ['required', 'string', 'max:3000'],
            'results' => ['required', 'string', 'max:3000'],
            'follow_up' => ['nullable', 'string', 'max:3000'],
            'documentation' => ['nullable', 'string', 'max:3000'],
        ]);
        $lines = static fn (?string $value): array => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $value) ?: [])));
        app(PlatformVisitService::class)->report($visit, (int) $user->getKey(), [
            'objective' => $data['objective'], 'activities' => $lines($data['activities']), 'results' => $lines($data['results']),
            'follow_up' => $lines($data['follow_up'] ?? null), 'documentation' => $lines($data['documentation'] ?? null),
        ]);

        return $this->back('Laporan kunjungan tersimpan.');
    }

    public function followUp(Request $request, PlatformVisitSchedule $visit): RedirectResponse
    {
        $user = $this->guard($request);
        $data = $request->validate(['subject' => ['required', 'string', 'max:180'], 'description' => ['required', 'string', 'max:5000'], 'priority' => ['required', 'in:low,normal,high,urgent']]);
        app(PlatformVisitService::class)->createFollowUpTicket($visit, (int) $user->getKey(), $data);

        return $this->back('Tiket tindak lanjut dibuat.');
    }

    public function cancel(Request $request, PlatformVisitSchedule $visit): RedirectResponse
    {
        $user = $this->guard($request);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        app(PlatformVisitService::class)->cancel($visit, (int) $user->getKey(), trim($data['reason']));

        return $this->back('Kunjungan dibatalkan.');
    }

    private function guard(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isPlatformSuperAdmin(), 403);

        return $user;
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->to(url('/platform/platform-visit-schedules'))->with('success', $message);
    }

    private function month(string $value): Carbon
    {
        try {
            return Carbon::createFromFormat('!Y-m', $value)->startOfMonth();
        } catch (\Throwable) {
            return now()->startOfMonth();
        }
    }

    /** @return array<string, mixed> */
    private function calendar($visits, Carbon $reference, string $view): array
    {
        $start = $view === 'week' ? $reference->copy()->startOfWeek(Carbon::MONDAY) : $reference->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $end = $view === 'week' ? $start->copy()->endOfWeek(Carbon::SUNDAY) : $reference->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $days = [];
        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            $date = $cursor->copy();
            $days[] = [
                'date' => $date->toDateString(), 'label' => $date->format('j'), 'weekday' => $date->translatedFormat('D'),
                'is_today' => $date->isToday(), 'is_current_month' => $date->month === $reference->month && $date->year === $reference->year,
                'visits' => $visits->filter(fn (PlatformVisitSchedule $visit): bool => $visit->scheduled_at !== null && $visit->scheduled_at->isSameDay($date) && $visit->status !== 'cancelled')->map(fn (PlatformVisitSchedule $visit): array => [
                    'id' => $visit->getKey(), 'tenant' => $visit->tenant?->name ?? 'Belum ada mitra', 'type_label' => $this->typeLabel($visit->type), 'status' => $visit->status,
                ])->values()->all(),
            ];
        }

        return ['label' => $view === 'week' ? $start->translatedFormat('d M').' – '.$end->translatedFormat('d M Y') : $reference->translatedFormat('F Y'), 'days' => $days];
    }

    private function staff()
    {
        return User::withoutGlobalScopes()->whereNull('tenant_id')->whereHas('roles', fn ($query) => $query->where('name', 'super_admin')->where('guard_name', 'web'))->orderBy('name')->get(['id', 'name']);
    }

    /** @return array<string, mixed> */
    private function mapVisit(PlatformVisitSchedule $visit): array
    {
        return [
            'id' => $visit->getKey(), 'tenant' => $visit->tenant?->name ?? 'Belum ada mitra', 'type' => $visit->type, 'type_label' => $this->typeLabel($visit->type),
            'status' => $visit->status, 'status_label' => $this->statusLabel($visit->status), 'scheduled_at' => $visit->scheduled_at?->toIso8601String(),
            'pending_scheduled_at' => $visit->pending_scheduled_at?->toIso8601String(), 'officer' => $visit->officer?->name, 'location' => $visit->location,
            'needs' => data_get($visit->needs, 'description') ?? collect((array) $visit->needs)->implode(', '), 'superadmin_contact' => $visit->superadmin_contact,
            'support_ticket_id' => $visit->support_ticket_id, 'report_count' => $visit->reports->count(),
            'reschedule_url' => url('/platform/platform-visit-schedules/'.$visit->getKey().'/reschedule'), 'confirm_url' => url('/platform/platform-visit-schedules/'.$visit->getKey().'/confirm'),
            'report_url' => url('/platform/platform-visit-schedules/'.$visit->getKey().'/report'), 'follow_up_url' => url('/platform/platform-visit-schedules/'.$visit->getKey().'/follow-up'),
            'cancel_url' => url('/platform/platform-visit-schedules/'.$visit->getKey().'/cancel'),
        ];
    }

    private function typeLabel(?string $type): string
    {
        return match ($type) { 'technical' => 'Teknis', 'workshop' => 'Workshop', 'tutoring' => 'Tutor', 'case_handling' => 'Kasus lapangan', default => $type ?: 'Belum ada data' };
    }

    private function statusLabel(?string $status): string
    {
        return match ($status) { 'waiting_contact' => 'Menunggu dihubungi', 'coordinating' => 'Koordinasi', 'scheduled' => 'Terjadwal', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan', default => $status ?: 'Belum ada data' };
    }
}
