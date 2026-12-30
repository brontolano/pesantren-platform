<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformBroadcast;
use App\Models\PlatformBroadcastDelivery;
use App\Models\PlatformMaintenanceWindow;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PlatformBroadcastService;
use App\Services\PlatformMaintenanceDeliveryService;
use App\Services\PlatformMaintenanceService;
use App\Support\PlatformBroadcastAccess;
use App\Support\PlatformNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformNotificationController extends Controller
{
    public function editorPage(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $this->broadcastGuard($request);
        $page = base_path('frontend/central/out/platform/notification-editor/index.html');
        abort_unless(is_file($page), 404);
        $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
        return response($html)->header('Cache-Control', 'private, no-store');
    }

    public function editorData(Request $request): JsonResponse
    {
        $kind = $request->string('kind')->toString() === 'maintenance' ? 'maintenance' : 'broadcasts';
        $kind === 'maintenance' ? $this->maintenanceGuard($request) : $this->broadcastGuard($request);
        $record = null;
        if ($request->filled('id')) {
            $record = $kind === 'maintenance'
                ? PlatformMaintenanceWindow::query()->findOrFail($request->integer('id'))
                : PlatformBroadcast::query()->findOrFail($request->integer('id'));
            abort_if($record->status !== ($kind === 'maintenance' ? PlatformMaintenanceWindow::STATUS_DRAFT : PlatformBroadcast::STATUS_DRAFT), 403);
        }
        return response()->json(['ok' => true, 'data' => ['kind' => $kind, 'record' => $record ? $this->mapEditorRecord($record, $kind) : null, 'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name'])]])->header('Cache-Control', 'private, no-store');
    }

    public function createBroadcast(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        if (is_file(base_path('frontend/central/out/platform/notification-editor/index.html'))) return redirect()->to(url('/platform/notification-editor'));
        abort(404, 'Next notification editor export is missing.');
        return $this->editor($request, 'broadcasts');
    }

    public function editBroadcast(Request $request, PlatformBroadcast $broadcast): Response|\Symfony\Component\HttpFoundation\Response
    {
        if (is_file(base_path('frontend/central/out/platform/notification-editor/index.html'))) return redirect()->to(url('/platform/notification-editor?id='.$broadcast->getKey()));
        abort(404, 'Next notification editor export is missing.');
        $user = $this->broadcastGuard($request);
        abort_unless($broadcast->status === PlatformBroadcast::STATUS_DRAFT, 403);

        return $this->editor($request, 'broadcasts', $broadcast, $user);
    }

    public function storeBroadcast(Request $request): RedirectResponse
    {
        $user = $this->broadcastGuard($request);
        $broadcast = DB::connection($this->centralConnection())->transaction(function () use ($request, $user): PlatformBroadcast {
            $broadcast = PlatformBroadcast::query()->create([
                ...$this->validateBroadcast($request),
                'status' => PlatformBroadcast::STATUS_DRAFT,
                'created_by_user_id' => $user->getKey(),
                'updated_by_user_id' => $user->getKey(),
            ]);
            app(AuditLogger::class)->log('platform.broadcast.draft_created', $user, $broadcast, [
                'broadcast_id' => $broadcast->getKey(),
                'status' => $broadcast->status,
            ]);

            return $broadcast;
        });

        return redirect()->to(url('/platform/platform-broadcasts/'.$broadcast->getKey().'/edit'))
            ->with('success', 'Draf broadcast tersimpan. Periksa kembali sebelum diterbitkan.');
    }

    public function updateBroadcast(Request $request, PlatformBroadcast $broadcast): RedirectResponse
    {
        $user = $this->broadcastGuard($request);
        $broadcast = DB::connection($this->centralConnection())->transaction(function () use ($request, $broadcast, $user): PlatformBroadcast {
            $broadcast = PlatformBroadcast::query()->whereKey($broadcast->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($broadcast->status === PlatformBroadcast::STATUS_DRAFT, 403);
            $data = $this->validateBroadcast($request);
            $broadcast->forceFill([
                ...$data,
                'status' => PlatformBroadcast::STATUS_DRAFT,
                'updated_by_user_id' => $user->getKey(),
            ])->save();
            $changed = array_values(array_filter(
                array_keys($data),
                fn (string $field): bool => $broadcast->wasChanged($field),
            ));
            app(AuditLogger::class)->log('platform.broadcast.draft_updated', $user, $broadcast, [
                'broadcast_id' => $broadcast->getKey(),
                'changed_fields' => $changed,
                'status' => $broadcast->status,
            ]);

            return $broadcast;
        });

        return redirect()->to(url('/platform/platform-broadcasts/'.$broadcast->getKey().'/edit'))
            ->with('success', 'Draf broadcast diperbarui.');
    }

    public function createMaintenance(Request $request): Response
    {
        if (is_file(base_path('frontend/central/out/platform/notification-editor/index.html'))) return redirect()->to(url('/platform/notification-editor?kind=maintenance'));
        abort(404, 'Next notification editor export is missing.');
        return $this->editor($request, 'maintenance');
    }

    public function editMaintenance(Request $request, PlatformMaintenanceWindow $window): Response
    {
        if (is_file(base_path('frontend/central/out/platform/notification-editor/index.html'))) return redirect()->to(url('/platform/notification-editor?kind=maintenance&id='.$window->getKey()));
        abort(404, 'Next notification editor export is missing.');
        $user = $this->maintenanceGuard($request);
        abort_unless(in_array($window->status, [PlatformMaintenanceWindow::STATUS_DRAFT, PlatformMaintenanceWindow::STATUS_SCHEDULED], true), 403);

        return $this->editor($request, 'maintenance', $window, $user);
    }

    public function storeMaintenance(Request $request): RedirectResponse
    {
        $user = $this->maintenanceGuard($request);
        $window = app(PlatformMaintenanceService::class)->createDraft($this->validateMaintenance($request), $user);

        return redirect()->to(url('/platform/platform-maintenance-windows/'.$window->getKey().'/edit'))
            ->with('success', 'Draf jadwal pemeliharaan tersimpan.');
    }

    public function updateMaintenance(Request $request, PlatformMaintenanceWindow $window): RedirectResponse
    {
        $user = $this->maintenanceGuard($request);
        $service = app(PlatformMaintenanceService::class);
        $changedFields = ['service_key', 'service_label', 'target_scope', 'tenant_id', 'title', 'description', 'change_note', 'starts_at', 'ends_at', 'channels'];
        $data = $this->validateMaintenance($request);
        $queueChangedEvent = false;
        $window = DB::connection($this->centralConnection())->transaction(function () use ($window, $user, $data, $service, $changedFields, &$queueChangedEvent): PlatformMaintenanceWindow {
            $window = PlatformMaintenanceWindow::query()->whereKey($window->getKey())->lockForUpdate()->firstOrFail();
            abort_unless(in_array($window->status, [PlatformMaintenanceWindow::STATUS_DRAFT, PlatformMaintenanceWindow::STATUS_SCHEDULED], true), 403);
            $attributes = $window->status === PlatformMaintenanceWindow::STATUS_SCHEDULED
                ? $service->prepareScheduledAttributes($data)
                : $service->prepareDraftAttributes($data);
            $window->forceFill([
                ...$attributes,
                'status' => $window->status,
                'announced_at' => $window->announced_at,
                'updated_by_user_id' => $user->getKey(),
            ])->save();
            $changed = array_values(array_filter(
                $changedFields,
                fn (string $field): bool => $window->wasChanged($field),
            ));
            $queueChangedEvent = $window->status === PlatformMaintenanceWindow::STATUS_SCHEDULED && $changed !== [];
            if ($queueChangedEvent) {
                $window->increment('delivery_revision');
                $window->refresh();
            }
            app(AuditLogger::class)->log('platform.maintenance.updated', $user, $window, [
                'window_id' => $window->getKey(),
                'changed_fields' => $changed,
                'delivery_revision' => (int) $window->delivery_revision,
            ]);

            return $window;
        });

        if ($queueChangedEvent) {
            app(PlatformMaintenanceDeliveryService::class)->queueEvent($window, PlatformMaintenanceDeliveryService::EVENT_CHANGED);
        }

        return redirect()->to(url('/platform/platform-maintenance-windows/'.$window->getKey().'/edit'))
            ->with('success', 'Jadwal pemeliharaan diperbarui.');
    }

    public function broadcasts(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        $user = $this->broadcastGuard($request);
        $page = base_path('frontend/central/out/platform/notifications/index.html');
        if (is_file($page)) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }
        abort(404, 'Next notifications export is missing.');
        $status = $this->status($request, ['draft', 'published', 'withdrawn']);
        $search = $this->search($request);
        $base = PlatformBroadcast::query();
        $broadcasts = (clone $base)
            ->with('tenant')
            ->with(['announcement' => fn ($query) => $query->withCount('reads')])
            ->withCount([
                'deliveries',
                'deliveries as delivery_sent_count' => fn ($query) => $query->where('status', PlatformBroadcastDelivery::STATUS_SENT),
                'deliveries as delivery_failed_count' => fn ($query) => $query->where('status', PlatformBroadcastDelivery::STATUS_FAILED),
                'deliveries as delivery_skipped_count' => fn ($query) => $query->where('status', PlatformBroadcastDelivery::STATUS_SKIPPED),
                'deliveries as delivery_not_configured_count' => fn ($query) => $query->where('status', PlatformBroadcastDelivery::STATUS_NOT_CONFIGURED),
                'deliveries as retryable_failed_count' => fn ($query) => $query
                    ->where('status', PlatformBroadcastDelivery::STATUS_FAILED)
                    ->where('recipient_key', '!=', 'manual:one-time'),
            ])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(function ($nested) use ($search): void {
                $nested->where('title', 'like', '%'.$search.'%')
                    ->orWhere('body', 'like', '%'.$search.'%');
            }))
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString();
        $broadcastIds = $broadcasts->getCollection()->modelKeys();
        $deliveryStats = $broadcastIds === []
            ? collect()
            : PlatformBroadcastDelivery::query()
                ->select(['platform_broadcast_id', 'channel', 'status'])
                ->selectRaw('COUNT(*) AS delivery_count')
                ->whereIn('platform_broadcast_id', $broadcastIds)
                ->groupBy('platform_broadcast_id', 'channel', 'status')
                ->get()
                ->groupBy('platform_broadcast_id');
        $broadcasts->setCollection($broadcasts->getCollection()->map(
            fn (PlatformBroadcast $broadcast): array => $this->mapBroadcast(
                $broadcast,
                $deliveryStats->get($broadcast->getKey(), collect()),
            ),
        ));

        return Inertia::render('Platform/Notifications', $this->shared($user, [
            'activeTab' => 'broadcasts',
            'filters' => ['status' => $status, 'q' => $search],
            'summary' => $this->broadcastSummary($base),
            'broadcasts' => $broadcasts,
            'maintenance' => null,
            'permissions' => ['broadcast' => PlatformBroadcastAccess::can($user), 'maintenance' => $user->isPlatformSuperAdmin()],
            'actions' => $this->tabActions('broadcasts'),
        ]));
    }

    public function data(Request $request): JsonResponse
    {
        $user=$this->broadcastGuard($request); $base=PlatformBroadcast::query();
        $rows=(clone $base)->with('tenant')->latest('created_at')->limit(100)->get()->map(fn(PlatformBroadcast $broadcast):array=>$this->mapBroadcast($broadcast,collect()))->values();
        return response()->json(['ok'=>true,'data'=>['rows'=>$rows,'summary'=>$this->broadcastSummary($base)]])->header('Cache-Control','private,no-store');
    }

    public function maintenance(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        $user = $this->maintenanceGuard($request);
        $page = base_path('frontend/central/out/platform/notifications/index.html');
        if (is_file($page)) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }
        abort(404, 'Next notifications export is missing.');
        $status = $this->status($request, ['draft', 'scheduled', 'active', 'completed', 'cancelled']);
        $search = $this->search($request);
        $base = PlatformMaintenanceWindow::query();
        $windows = (clone $base)
            ->with('tenant')
            ->withCount('deliveries')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(function ($nested) use ($search): void {
                $nested->where('title', 'like', '%'.$search.'%')
                    ->orWhere('service_label', 'like', '%'.$search.'%');
            }))
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'scheduled' THEN 1 WHEN 'draft' THEN 2 WHEN 'completed' THEN 3 WHEN 'cancelled' THEN 4 ELSE 5 END")
            ->orderBy('starts_at')
            ->paginate(12)
            ->withQueryString();
        $windows->setCollection($windows->getCollection()->map(fn (PlatformMaintenanceWindow $window): array => $this->mapMaintenance($window)));

        return Inertia::render('Platform/Notifications', $this->shared($user, [
            'activeTab' => 'maintenance',
            'filters' => ['status' => $status, 'q' => $search],
            'summary' => $this->maintenanceSummary($base),
            'broadcasts' => null,
            'maintenance' => $windows,
            'permissions' => ['broadcast' => PlatformBroadcastAccess::can($user), 'maintenance' => $user->isPlatformSuperAdmin()],
            'actions' => $this->tabActions('maintenance'),
        ]));
    }

    public function publish(Request $request, PlatformBroadcast $broadcast): RedirectResponse
    {
        $user = $this->broadcastGuard($request);
        $data = $request->validate([
            'manual_whatsapp' => ['nullable', 'string', 'max:24'],
            'confirm_recipient' => ['accepted'],
        ]);
        app(PlatformBroadcastService::class)->publish($broadcast, $user, $data['manual_whatsapp'] ?? null, true, true);

        return redirect()->to(url('/platform/platform-broadcasts'))->with('success', 'Broadcast diterbitkan dan masuk antrean pengiriman.');
    }

    public function withdraw(Request $request, PlatformBroadcast $broadcast): RedirectResponse
    {
        $user = $this->broadcastGuard($request);
        app(PlatformBroadcastService::class)->withdraw($broadcast, $user);

        return redirect()->to(url('/platform/platform-broadcasts'))->with('success', 'Broadcast ditarik dari kotak masuk.');
    }

    public function retry(Request $request, PlatformBroadcast $broadcast): RedirectResponse
    {
        $user = $this->broadcastGuard($request);
        $service = app(PlatformBroadcastService::class);
        if ($broadcast->delivery_dispatch_status === PlatformBroadcast::DISPATCH_FAILED) {
            $service->retryDispatch($broadcast, $user);

            return redirect()->to(url('/platform/platform-broadcasts'))
                ->with('success', 'Pengiriman yang belum selesai masuk antrean ulang. Delivery yang sudah berhasil tidak dikirim ulang.');
        }

        $summary = $service->retryFailed($broadcast, $user);

        return redirect()->to(url('/platform/platform-broadcasts'))->with(
            'success',
            sprintf(
                'Retry broadcast selesai: %d terkirim, %d gagal, %d dilewati.',
                $summary['sent'],
                $summary['failed'],
                $summary['skipped'] + $summary['not_configured'],
            ),
        );
    }

    public function schedule(Request $request, PlatformMaintenanceWindow $window): RedirectResponse
    {
        $user = $this->maintenanceGuard($request);
        $scheduled = app(PlatformMaintenanceService::class)->schedule($window, $user);
        app(PlatformMaintenanceDeliveryService::class)->queueEvent($scheduled, PlatformMaintenanceDeliveryService::EVENT_ANNOUNCED);

        return redirect()->to(url('/platform/platform-maintenance-windows'))->with('success', 'Jadwal pemeliharaan diumumkan dan masuk antrean notifikasi.');
    }

    public function start(Request $request, PlatformMaintenanceWindow $window): RedirectResponse
    {
        $user = $this->maintenanceGuard($request);
        app(PlatformMaintenanceService::class)->start($window, $user);

        return redirect()->to(url('/platform/platform-maintenance-windows'))->with('success', 'Pemeliharaan ditandai sedang berlangsung.');
    }

    public function recover(Request $request, PlatformMaintenanceWindow $window): RedirectResponse
    {
        $user = $this->maintenanceGuard($request);
        $data = $request->validate(['recovery_note' => ['nullable', 'string', 'max:5000']]);
        $completed = app(PlatformMaintenanceService::class)->recover($window, $user, (string) ($data['recovery_note'] ?? ''));
        app(PlatformMaintenanceDeliveryService::class)->queueEvent($completed, PlatformMaintenanceDeliveryService::EVENT_RECOVERED);

        return redirect()->to(url('/platform/platform-maintenance-windows'))->with('success', 'Layanan ditandai pulih dan notifikasi pemulihan masuk antrean.');
    }

    public function cancel(Request $request, PlatformMaintenanceWindow $window): RedirectResponse
    {
        $user = $this->maintenanceGuard($request);
        $data = $request->validate(['cancellation_reason' => ['required', 'string', 'max:5000']]);
        $cancelled = app(PlatformMaintenanceService::class)->cancel($window, $user, $data['cancellation_reason']);
        app(PlatformMaintenanceDeliveryService::class)->queueEvent($cancelled, PlatformMaintenanceDeliveryService::EVENT_CANCELLED);

        return redirect()->to(url('/platform/platform-maintenance-windows'))->with('success', 'Jadwal pemeliharaan dibatalkan dan notifikasi masuk antrean.');
    }

    /** @return array<string, mixed> */
    private function shared(User $user, array $props): array
    {
        return [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('notifications'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            ...$props,
        ];
    }

    /** @return array<string, string> */
    private function tabActions(string $tab): array
    {
        return [
            'broadcasts' => url('/platform/platform-broadcasts'),
            'maintenance' => url('/platform/platform-maintenance-windows'),
            'create_broadcast' => url('/platform/platform-broadcasts/create'),
            'create_maintenance' => url('/platform/platform-maintenance-windows/create'),
            'publish_base' => url('/platform/platform-broadcasts'),
            'maintenance_base' => url('/platform/platform-maintenance-windows'),
            'active_tab' => $tab,
        ];
    }

    private function editor(Request $request, string $kind, PlatformBroadcast|PlatformMaintenanceWindow|null $record = null, ?User $user = null): Response
    {
        $user ??= $kind === 'broadcasts' ? $this->broadcastGuard($request) : $this->maintenanceGuard($request);

        return Inertia::render('Platform/NotificationEditor', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('notifications'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'kind' => $kind,
            'mode' => $record ? 'edit' : 'create',
            'record' => $record ? $this->mapEditorRecord($record, $kind) : null,
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name'])->map(fn (Tenant $tenant): array => ['id' => $tenant->getKey(), 'name' => $tenant->name])->values(),
            'actions' => $kind === 'broadcasts'
                ? ['list' => url('/platform/platform-broadcasts'), 'save' => $record ? url('/platform/platform-broadcasts/'.$record->getKey()) : url('/platform/platform-broadcasts')]
                : ['list' => url('/platform/platform-maintenance-windows'), 'save' => $record ? url('/platform/platform-maintenance-windows/'.$record->getKey()) : url('/platform/platform-maintenance-windows')],
        ]);
    }

    /** @return array<string, mixed> */
    private function validateBroadcast(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:10000'],
            'impact_summary' => ['required_if:category,teknis', 'nullable', 'string', 'max:2000'],
            'action_required' => ['required_if:category,teknis', 'nullable', 'string', 'max:2000'],
            'support_note' => ['nullable', 'string', 'max:500'],
            'internal_note' => ['nullable', 'string', 'max:5000'],
            'category' => ['required', 'in:informasi,teknis,pembaruan'],
            'priority' => ['required', 'in:normal,penting,mendesak'],
            'target_scope' => ['required', 'in:all,tenant'],
            'tenant_id' => ['nullable', 'string', 'exists:tenants,id'],
            'ends_at' => ['nullable', 'date'],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => ['string', 'in:inbox,whatsapp,push'],
        ]);
        if ($data['target_scope'] === PlatformBroadcast::TARGET_ALL) {
            $data['tenant_id'] = null;
        } elseif (! filled($data['tenant_id'] ?? null)) {
            throw ValidationException::withMessages(['tenant_id' => 'Pesantren penerima wajib dipilih.']);
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function validateMaintenance(Request $request): array
    {
        $data = $request->validate([
            'service_key' => ['required', 'string', 'max:80'],
            'service_label' => ['required', 'string', 'max:180'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:10000'],
            'change_note' => ['nullable', 'string', 'max:5000'],
            'target_scope' => ['required', 'in:all,tenant'],
            'tenant_id' => ['nullable', 'string', 'exists:tenants,id'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => ['string', 'in:inbox,whatsapp,push'],
        ]);
        $data['channels'] = array_values(array_unique($data['channels']));

        return $data;
    }

    /** @return array<string, mixed> */
    private function mapEditorRecord(PlatformBroadcast|PlatformMaintenanceWindow $record, string $kind): array
    {
        if ($kind === 'broadcasts' && $record instanceof PlatformBroadcast) {
            return [
                'id' => $record->getKey(), 'title' => $record->title, 'body' => $record->body,
                'impact_summary' => $record->impact_summary, 'action_required' => $record->action_required,
                'support_note' => $record->support_note,
                'internal_note' => $record->internal_note,
                'category' => $record->category, 'priority' => $record->priority, 'target_scope' => $record->target_scope,
                'tenant_id' => $record->tenant_id, 'channels' => $record->channels ?? [], 'status' => $record->status,
                'ends_at' => $record->ends_at?->format('Y-m-d\\TH:i'),
            ];
        }
        if ($record instanceof PlatformMaintenanceWindow) {
            return [
                'id' => $record->getKey(), 'service_key' => $record->service_key, 'service_label' => $record->service_label,
                'title' => $record->title, 'description' => $record->description, 'change_note' => $record->change_note,
                'target_scope' => $record->target_scope, 'tenant_id' => $record->tenant_id, 'starts_at' => $record->starts_at?->format('Y-m-d\\TH:i'),
                'ends_at' => $record->ends_at?->format('Y-m-d\\TH:i'), 'channels' => $record->channels ?? [], 'status' => $record->status,
            ];
        }

        return [];
    }

    private function broadcastGuard(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && PlatformBroadcastAccess::can($user), 403);

        return $user;
    }

    private function maintenanceGuard(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isPlatformSuperAdmin(), 403);

        return $user;
    }

    private function centralConnection(): string
    {
        return (string) config('tenancy.database.central_connection', config('database.default'));
    }

    private function status(Request $request, array $allowed): string
    {
        $status = $request->string('status')->toString();

        return in_array($status, $allowed, true) ? $status : 'all';
    }

    private function search(Request $request): string
    {
        return mb_substr(trim($request->string('q')->toString()), 0, 120);
    }

    /** @return array<string, int> */
    private function broadcastSummary($base): array
    {
        return [
            'all' => (clone $base)->count(),
            'draft' => (clone $base)->where('status', PlatformBroadcast::STATUS_DRAFT)->count(),
            'published' => (clone $base)->where('status', PlatformBroadcast::STATUS_PUBLISHED)->count(),
            'withdrawn' => (clone $base)->where('status', PlatformBroadcast::STATUS_WITHDRAWN)->count(),
        ];
    }

    /** @return array<string, int> */
    private function maintenanceSummary($base): array
    {
        return [
            'all' => (clone $base)->count(),
            'draft' => (clone $base)->where('status', PlatformMaintenanceWindow::STATUS_DRAFT)->count(),
            'scheduled' => (clone $base)->where('status', PlatformMaintenanceWindow::STATUS_SCHEDULED)->count(),
            'active' => (clone $base)->where('status', PlatformMaintenanceWindow::STATUS_ACTIVE)->count(),
            'completed' => (clone $base)->where('status', PlatformMaintenanceWindow::STATUS_COMPLETED)->count(),
            'cancelled' => (clone $base)->where('status', PlatformMaintenanceWindow::STATUS_CANCELLED)->count(),
        ];
    }

    /** @return array<string, mixed> */
    /** @param Collection<int, PlatformBroadcastDelivery> $deliveryStats */
    private function mapBroadcast(PlatformBroadcast $broadcast, Collection $deliveryStats): array
    {
        $statusCountsByChannel = $deliveryStats
            ->groupBy('channel')
            ->map(fn (Collection $rows): Collection => $rows->keyBy('status'));
        $deliveryChannels = collect($broadcast->channels ?? [])
            ->map(fn ($channel): string => (string) $channel)
            ->unique()
            ->values()
            ->map(function (string $channel) use ($broadcast, $statusCountsByChannel): array {
                $statusCounts = $statusCountsByChannel->get($channel, collect());
                $count = fn (string $status): int => (int) ($statusCounts->get($status)?->delivery_count ?? 0);

                return [
                    'channel' => $channel,
                    'label' => match ($channel) {
                        PlatformBroadcast::CHANNEL_INBOX => 'Kotak masuk',
                        PlatformBroadcast::CHANNEL_WHATSAPP => 'WhatsApp',
                        PlatformBroadcast::CHANNEL_PUSH => 'Push',
                        default => $channel,
                    },
                    'delivery_count' => $statusCounts->sum(fn ($row): int => (int) $row->delivery_count),
                    'processing_count' => $count(PlatformBroadcastDelivery::STATUS_PROCESSING),
                    'sent_count' => $count(PlatformBroadcastDelivery::STATUS_SENT),
                    'failed_count' => $count(PlatformBroadcastDelivery::STATUS_FAILED),
                    'skipped_count' => $count(PlatformBroadcastDelivery::STATUS_SKIPPED),
                    'not_configured_count' => $count(PlatformBroadcastDelivery::STATUS_NOT_CONFIGURED),
                    'read_count' => $channel === PlatformBroadcast::CHANNEL_INBOX
                        ? (int) ($broadcast->announcement?->reads_count ?? 0)
                        : null,
                ];
            });
        $processingCount = $deliveryChannels->sum('processing_count');
        $dispatchStatus = $broadcast->delivery_dispatch_status;

        return [
            'id' => $broadcast->getKey(),
            'title' => $broadcast->title,
            'body' => $broadcast->body,
            'internal_note' => $broadcast->internal_note,
            'target' => $broadcast->target_scope === PlatformBroadcast::TARGET_ALL ? 'Semua mitra aktif atau ditangguhkan' : ($broadcast->tenant?->name ?? 'Pesantren terpilih'),
            'channels' => collect($broadcast->channels ?? [])->map(fn (string $channel): string => match ($channel) {
                'inbox' => 'Kotak masuk', 'whatsapp' => 'WhatsApp', 'push' => 'Push', default => $channel,
            })->values()->all(),
            'priority' => $broadcast->priority,
            'priority_label' => match ($broadcast->priority) {
                'mendesak' => 'Mendesak', 'penting' => 'Penting', default => 'Biasa'
            },
            'status' => $broadcast->status,
            'status_label' => match ($broadcast->status) {
                'published' => 'Terbit', 'withdrawn' => 'Ditarik', default => 'Draf'
            },
            'created_at' => $broadcast->created_at?->toIso8601String(),
            'published_at' => $broadcast->published_at?->toIso8601String(),
            'ends_at' => $broadcast->ends_at?->toIso8601String(),
            'delivery_dispatch_status' => $dispatchStatus,
            'delivery_dispatch_status_label' => match ($dispatchStatus) {
                PlatformBroadcast::DISPATCH_QUEUED => 'Terantre',
                PlatformBroadcast::DISPATCH_PROCESSING => 'Sedang diproses',
                PlatformBroadcast::DISPATCH_COMPLETED => 'Selesai diproses',
                PlatformBroadcast::DISPATCH_FAILED => 'Worker gagal',
                PlatformBroadcast::DISPATCH_NOT_QUEUED => 'Belum masuk antrean',
                default => 'Riwayat antrean belum tersedia',
            },
            'delivery_dispatch_queued_at' => $broadcast->delivery_dispatch_queued_at?->toIso8601String(),
            'delivery_dispatch_started_at' => $broadcast->delivery_dispatch_started_at?->toIso8601String(),
            'delivery_dispatch_completed_at' => $broadcast->delivery_dispatch_completed_at?->toIso8601String(),
            'delivery_count' => (int) ($broadcast->deliveries_count ?? 0),
            'delivery_processing_count' => (int) $processingCount,
            'delivery_sent_count' => (int) ($broadcast->delivery_sent_count ?? 0),
            'delivery_failed_count' => (int) ($broadcast->delivery_failed_count ?? 0),
            'delivery_skipped_count' => (int) ($broadcast->delivery_skipped_count ?? 0),
            'delivery_not_configured_count' => (int) ($broadcast->delivery_not_configured_count ?? 0),
            'delivery_channels' => $deliveryChannels->all(),
            'read_count' => (int) ($broadcast->announcement?->reads_count ?? 0),
            'retryable_failed_count' => $broadcast->ends_at !== null && $broadcast->ends_at->lessThanOrEqualTo(now())
                ? 0
                : (int) ($broadcast->retryable_failed_count ?? 0),
            'retry_dispatch_available' => $dispatchStatus === PlatformBroadcast::DISPATCH_FAILED
                && $processingCount === 0
                && ! ($broadcast->ends_at !== null && $broadcast->ends_at->lessThanOrEqualTo(now())),
            'edit_url' => url('/platform/platform-broadcasts/'.$broadcast->getKey().'/edit'),
            'publish_url' => url('/platform/platform-broadcasts/'.$broadcast->getKey().'/publish'),
            'retry_url' => url('/platform/platform-broadcasts/'.$broadcast->getKey().'/retry'),
            'withdraw_url' => url('/platform/platform-broadcasts/'.$broadcast->getKey().'/withdraw'),
        ];
    }

    /** @return array<string, mixed> */
    private function mapMaintenance(PlatformMaintenanceWindow $window): array
    {
        return [
            'id' => $window->getKey(),
            'title' => $window->title,
            'service_label' => $window->service_label,
            'description' => $window->description,
            'target' => $window->target_scope === PlatformMaintenanceWindow::TARGET_ALL ? 'Semua pesantren' : ($window->tenant?->name ?? 'Pesantren terpilih'),
            'channels' => collect($window->channels ?? [])->map(fn (string $channel): string => match ($channel) {
                'inbox' => 'Kotak masuk', 'whatsapp' => 'WhatsApp', 'push' => 'Push', default => $channel,
            })->values()->all(),
            'status' => $window->status,
            'status_label' => match ($window->status) {
                'scheduled' => 'Terjadwal', 'active' => 'Berlangsung', 'completed' => 'Pulih', 'cancelled' => 'Dibatalkan', default => 'Draf',
            },
            'starts_at' => $window->starts_at?->toIso8601String(),
            'ends_at' => $window->ends_at?->toIso8601String(),
            'delivery_count' => (int) ($window->deliveries_count ?? 0),
            'edit_url' => url('/platform/platform-maintenance-windows/'.$window->getKey().'/edit'),
            'schedule_url' => url('/platform/platform-maintenance-windows/'.$window->getKey().'/schedule'),
            'start_url' => url('/platform/platform-maintenance-windows/'.$window->getKey().'/start'),
            'recover_url' => url('/platform/platform-maintenance-windows/'.$window->getKey().'/recover'),
            'cancel_url' => url('/platform/platform-maintenance-windows/'.$window->getKey().'/cancel'),
        ];
    }
}
