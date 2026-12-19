<?php

namespace App\Services;

use App\Models\PlatformInstitutionLead;
use App\Models\PlatformIncident;
use App\Models\PlatformBroadcastDelivery;
use App\Models\PlatformMaintenanceWindow;
use App\Models\PlatformRuntimeHeartbeat;
use App\Models\PlatformSupportTicket;
use App\Models\PlatformVisitSchedule;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Carbon;
use Modules\AI\Models\CentralChatConversation;
use Throwable;

class PlatformOperationsSnapshot
{
    /** @return array<string, mixed> */
    public function capture(?Carbon $calendarReference = null, string $metricRange = '24h'): array
    {
        $central = (string) config('tenancy.database.central_connection', config('database.default'));
        $database = ['label' => 'Database pusat', 'status' => 'ok', 'detail' => 'Koneksi dan query berhasil'];
        try {
            DB::connection($central)->select('select 1');
        } catch (Throwable) {
            $database = ['label' => 'Database pusat', 'status' => 'error', 'detail' => 'Koneksi database pusat gagal'];
        }

        $queueConfig = (string) config('queue.default');
        $queueDriver = (string) config("queue.connections.{$queueConfig}.driver", $queueConfig);
        $queue = $this->getQueueHealth();

        $checkedAt = now();
        $database += [
            'source' => 'probe koneksi database pusat',
            'measured_at' => $checkedAt,
            'action_url' => '/platform/server',
        ];
        $queue += [
            'source' => 'probe antrean aplikasi',
            'measured_at' => $checkedAt,
            'action_url' => '/platform/server',
        ];

        $notifications = [
            'label' => 'Delivery notifikasi',
            'status' => 'unknown',
            'detail' => 'Status delivery notifikasi belum dapat dibaca.',
            'source' => 'platform_broadcast_deliveries',
            'measured_at' => $checkedAt,
            'action_url' => '/platform/platform-broadcasts?status=published',
        ];
        try {
            if (Schema::connection($central)->hasTable('platform_broadcast_deliveries')) {
                $failedDeliveries = PlatformBroadcastDelivery::query()
                    ->where('status', PlatformBroadcastDelivery::STATUS_FAILED)
                    ->count();
                $queuedDeliveries = PlatformBroadcastDelivery::query()
                    ->where('status', PlatformBroadcastDelivery::STATUS_PROCESSING)
                    ->count();
                $notifications['status'] = $failedDeliveries > 0 ? 'warning' : 'ok';
                $notifications['detail'] = $failedDeliveries > 0
                    ? number_format($failedDeliveries, 0, ',', '.').' delivery gagal perlu ditinjau'
                    : number_format($queuedDeliveries, 0, ',', '.').' delivery masih dalam antrean';
            }
        } catch (Throwable) {
            $notifications['status'] = 'error';
            $notifications['detail'] = 'Delivery notifikasi gagal dibaca dari database pusat.';
        }

        $failedJobs = null;
        try {
            if (Schema::connection($central)->hasTable('failed_jobs')) {
                $failedJobs = DB::connection($central)->table('failed_jobs')->count();
                if ($failedJobs > 0 && $queue['status'] === 'ok') {
                    $queue['status'] = 'warning';
                    $queue['detail'] .= '; '.number_format($failedJobs, 0, ',', '.').' pekerjaan gagal perlu ditinjau';
                }
            }
        } catch (Throwable) {
            $failedJobs = null;
        }

        $support = ['available' => false, 'open' => null, 'urgent' => null];
        try {
            if (Schema::connection($central)->hasTable('platform_support_tickets')) {
                $pending = PlatformSupportTicket::query()->whereIn('status', ['open', 'waiting']);
                $support = [
                    'available' => true,
                    'open' => (clone $pending)->count(),
                    'urgent' => (clone $pending)->whereIn('priority', ['high', 'urgent'])->count(),
                ];
            }
        } catch (Throwable) {
            // Indikator ketersediaan tetap false bila tabel/DB komunikasi belum siap.
        }

        $tenants = ['available' => true, 'total' => null, 'enabled' => null, 'disabled' => null];
        try {
            // One aggregate round-trip is enough for all three dashboard totals.
            $summary = Tenant::query()
                ->selectRaw('COUNT(*) AS total')
                ->selectRaw('COALESCE(SUM(CASE WHEN is_active = ? THEN 1 ELSE 0 END), 0) AS enabled', [true])
                ->selectRaw('COALESCE(SUM(CASE WHEN is_active = ? THEN 0 ELSE 1 END), 0) AS disabled', [true])
                ->first();

            $tenants['total'] = (int) $summary->total;
            $tenants['enabled'] = (int) $summary->enabled;
            $tenants['disabled'] = (int) $summary->disabled;
        } catch (Throwable) {
            $tenants['available'] = false;
        }

        $dataStatus = [
            'registration' => ['status' => 'unknown', 'detail' => 'Data pendaftaran belum dapat dibaca.'],
            'calendar_visits' => ['status' => 'unknown', 'detail' => 'Agenda kunjungan belum dapat dibaca.'],
            'maintenance' => ['status' => 'unknown', 'detail' => 'Jadwal pemeliharaan belum dapat dibaca.'],
            'mentoring' => ['status' => 'unknown', 'detail' => 'Data pendampingan belum dapat dibaca.'],
            'chat' => ['status' => 'unknown', 'detail' => 'Antrean Live Chat belum dapat dibaca.'],
            'critical_alerts' => ['status' => 'unknown', 'detail' => 'Peringatan kritis belum dapat dibaca.'],
            'incidents' => ['status' => 'unknown', 'detail' => 'Log insiden belum dapat dibaca.'],
        ];

        $runtime = [];
        $services = [
            ['key' => 'scheduler', 'label' => 'Scheduler Laravel', 'detail' => 'Pekerjaan terjadwal dan heartbeat aplikasi'],
        ];

        $workerConnections = [
            ['key' => 'worker-default', 'label' => 'Worker antrean umum', 'detail' => 'Antrean default dan notifikasi', 'connection' => $queueDriver],
            ['key' => 'worker-broadcast', 'label' => 'Worker siaran', 'detail' => 'Antrean broadcast WhatsApp', 'connection' => 'redis'],
            ['key' => 'worker-ai', 'label' => 'Worker modul AI', 'detail' => 'Antrean pekerjaan AI', 'connection' => 'redis-ai'],
        ];
        foreach ($workerConnections as $worker) {
            $driver = (string) config("queue.connections.{$worker['connection']}.driver", $worker['connection']);
            if (! in_array($driver, ['sync', 'null'], true)) {
                $services[] = [
                    'key' => $worker['key'],
                    'label' => $worker['label'],
                    'detail' => $worker['detail'],
                ];
            }
        }
        foreach ($services as $service) {
            try {
                $heartbeat = PlatformRuntimeHeartbeat::query()->find($service['key']);
                $ageSeconds = $heartbeat?->last_seen_at?->diffInSeconds(now());
                $status = match (true) {
                    $heartbeat === null => 'missing',
                    $ageSeconds > 180 => 'stale',
                    default => 'ok',
                };
                $runtime[] = [
                    'label' => $service['label'],
                    'status' => $status,
                    'detail' => $heartbeat
                        ? ($status === 'ok' ? ($heartbeat->detail ?: $service['detail']) : 'Heartbeat terakhir '.($ageSeconds === null ? 'tidak diketahui' : floor($ageSeconds / 60).' menit lalu'))
                        : 'Belum ada heartbeat; periksa scheduler, worker, dan migrasi runtime.',
                    'last_seen_at' => $heartbeat?->last_seen_at,
                    'source' => 'platform_runtime_heartbeats',
                    'measured_at' => $heartbeat?->last_seen_at ?? $checkedAt,
                    'action_url' => '/platform/server',
                ];
            } catch (Throwable) {
                $runtime[] = [
                    'label' => $service['label'],
                    'status' => 'unknown',
                    'detail' => 'Tabel heartbeat belum tersedia; jalankan migrasi pusat.',
                    'last_seen_at' => null,
                    'source' => 'platform_runtime_heartbeats',
                    'measured_at' => $checkedAt,
                    'action_url' => '/platform/server',
                ];
            }
        }

        // === DASH-01: Data tambahan untuk dashboard ===

        // Registration summary
        $registration = [
            'new' => 0,
            'processing' => 0,
            'accepted' => 0,
            'rejected' => 0,
        ];
        try {
            if (Schema::connection($central)->hasTable('platform_institution_leads')) {
                $registration = [
                    'new' => PlatformInstitutionLead::where('status', 'new')->count(),
                    'processing' => PlatformInstitutionLead::where('status', 'processing')->count(),
                    'accepted' => PlatformInstitutionLead::where('status', 'accepted')->count(),
                    'rejected' => PlatformInstitutionLead::where('status', 'rejected')->count(),
                ];
                $dataStatus['registration'] = ['status' => 'ok', 'detail' => 'Data pendaftaran tersedia.'];
            } else {
                $dataStatus['registration'] = ['status' => 'unknown', 'detail' => 'Tabel pendaftaran belum tersedia.'];
            }
        } catch (Throwable) {
            $dataStatus['registration'] = ['status' => 'error', 'detail' => 'Pendaftaran gagal dibaca dari database pusat.'];
        }

        // DASH-01: keep the selected month available for the week/month agenda view.
        $calendarVisits = [];
        $calendarReference ??= now();
        $calendarMonthReference = $calendarReference->copy()->startOfMonth();
        $calendarStart = $calendarMonthReference->copy()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = $calendarMonthReference->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        try {
            if (Schema::connection($central)->hasTable('platform_visit_schedules')) {
                $calendarVisits = PlatformVisitSchedule::query()
                    ->whereBetween('scheduled_at', [$calendarStart, $calendarEnd])
                    ->with(['tenant:id,name', 'officer:id,name'])
                    ->orderBy('scheduled_at')
                    ->limit(100)
                    ->get()
                    ->map(fn (PlatformVisitSchedule $visit): array => [
                        'id' => $visit->getKey(),
                        'tenant_name' => $visit->tenant?->name ?? 'Pesantren tidak ditemukan',
                        'tenant_id' => $visit->tenant_id,
                        'type' => $visit->type,
                        'status' => $visit->status,
                        'status_label' => match ($visit->status) {
                            'scheduled' => 'Terjadwal',
                            'waiting_contact' => 'Menunggu dihubungi',
                            'coordinating' => 'Koordinasi',
                            'cancelled' => 'Dibatalkan',
                            'completed' => 'Selesai',
                            default => (string) $visit->status,
                        },
                        'type_label' => match ($visit->type) {
                            'technical' => 'Dukungan teknis',
                            'workshop' => 'Workshop',
                            'tutoring' => 'Tutor',
                            'case_handling' => 'Penanganan kasus lapangan',
                            default => ucfirst(str_replace('_', ' ', (string) $visit->type)),
                        },
                        'scheduled_at' => $visit->scheduled_at,
                        'scheduled_label' => $visit->scheduled_at?->format('D, d M Y H:i'),
                        'scheduled_time' => $visit->scheduled_at?->format('H:i'),
                        'location' => $visit->location,
                        'maps_url' => filled($visit->location)
                            ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode((string) $visit->location)
                            : null,
                        'contact' => $visit->superadmin_contact ?? [],
                        'officer_name' => $visit->officer?->name,
                        'is_this_week' => $visit->scheduled_at?->between(now()->startOfWeek(), now()->endOfWeek()),
                    ])
                    ->all();
                $dataStatus['calendar_visits'] = ['status' => 'ok', 'detail' => 'Agenda kunjungan tersedia.'];
            } else {
                $dataStatus['calendar_visits'] = ['status' => 'unknown', 'detail' => 'Tabel agenda kunjungan belum tersedia.'];
            }
        } catch (Throwable) {
            $calendarVisits = [];
            $dataStatus['calendar_visits'] = ['status' => 'error', 'detail' => 'Agenda kunjungan gagal dibaca dari database pusat.'];
        }

        $visitsByDate = collect($calendarVisits)->groupBy(
            fn (array $visit): string => $visit['scheduled_at']?->format('Y-m-d') ?? '',
        );
        $calendarWeeks = [];
        $weekdayLabels = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $cursor = $calendarStart->copy();
        while ($cursor->lte($calendarEnd)) {
            $week = [];
            for ($day = 0; $day < 7; $day++) {
                $date = $cursor->copy();
                $dateKey = $date->toDateString();
                $week[] = [
                    'date' => $dateKey,
                    'day' => $date->day,
                    'weekday' => $weekdayLabels[$day],
                    'is_current_month' => $date->month === $calendarMonthReference->month
                        && $date->year === $calendarMonthReference->year,
                    'is_today' => $dateKey === now()->toDateString(),
                    'visits' => $visitsByDate->get($dateKey, collect())->values()->all(),
                ];
                $cursor->addDay();
            }
            $calendarWeeks[] = $week;
        }

        // MSG-01: upcoming/active maintenance is read-only dashboard context.
        $maintenanceWindows = [];
        try {
            if (Schema::connection($central)->hasTable('platform_maintenance_windows')) {
                $maintenanceWindows = PlatformMaintenanceWindow::query()
                    ->whereIn('status', [
                        PlatformMaintenanceWindow::STATUS_SCHEDULED,
                        PlatformMaintenanceWindow::STATUS_ACTIVE,
                    ])
                    ->whereNotNull('starts_at')
                    ->whereNotNull('ends_at')
                    ->where('ends_at', '>=', now())
                    ->with('tenant:id,name')
                    ->orderBy('starts_at')
                    ->limit(10)
                    ->get()
                    ->map(fn (PlatformMaintenanceWindow $window): array => [
                        'id' => $window->getKey(),
                        'title' => $window->title,
                        'service_label' => $window->service_label,
                        'target_scope' => $window->target_scope,
                        'tenant_id' => $window->tenant_id,
                        'tenant_name' => $window->tenant?->name,
                        'status' => $window->status,
                        'starts_at' => $window->starts_at,
                        'ends_at' => $window->ends_at,
                    ])
                    ->all();
                $dataStatus['maintenance'] = ['status' => 'ok', 'detail' => 'Jadwal pemeliharaan tersedia.'];
            } else {
                $dataStatus['maintenance'] = ['status' => 'unknown', 'detail' => 'Tabel pemeliharaan belum tersedia.'];
            }
        } catch (Throwable) {
            $maintenanceWindows = [];
            $dataStatus['maintenance'] = ['status' => 'error', 'detail' => 'Jadwal pemeliharaan gagal dibaca dari database pusat.'];
        }

        // Mentoring summary
        $mentoring = [
            'waiting_contact' => 0,
            'coordinating' => 0,
            'scheduled' => 0,
        ];
        try {
            if (Schema::connection($central)->hasTable('platform_visit_schedules')) {
                $mentoring = [
                    'waiting_contact' => PlatformVisitSchedule::where('status', 'waiting_contact')->count(),
                    'coordinating' => PlatformVisitSchedule::where('status', 'coordinating')->count(),
                    'scheduled' => PlatformVisitSchedule::where('status', 'scheduled')->count(),
                ];
                $dataStatus['mentoring'] = ['status' => 'ok', 'detail' => 'Data pendampingan tersedia.'];
            } else {
                $dataStatus['mentoring'] = ['status' => 'unknown', 'detail' => 'Tabel pendampingan belum tersedia.'];
            }
        } catch (Throwable) {
            $dataStatus['mentoring'] = ['status' => 'error', 'detail' => 'Pendampingan gagal dibaca dari database pusat.'];
        }

        // CHAT-01: antrean Customer Service pusat sebagai metrik operasional
        // baca-saja. Tidak memberi label SLA atau status sehat; angka hanya
        // berasal dari conversation handoff/follow-up yang benar-benar tersimpan.
        $chat = [
            'available' => false,
            'handoff_count' => null,
            'oldest_handoff_at' => null,
            'oldest_wait_seconds' => null,
        ];
        try {
            if (Schema::connection($central)->hasTable('central_chat_conversations')) {
                $handoffQuery = CentralChatConversation::query()
                    ->where(function ($query): void {
                        $query->where('status', CentralChatConversation::STATUS_HANDOFF)
                            ->orWhere(fn ($followUpQuery) => $followUpQuery->pendingFollowUp());
                    });
                $oldestHandoff = (clone $handoffQuery)
                    ->whereNotNull('handoff_at')
                    ->orderBy('handoff_at')
                    ->first(['handoff_at']);

                $oldestHandoffAt = $oldestHandoff?->handoff_at;
                $oldestWaitSeconds = $oldestHandoffAt === null
                    ? null
                    : max(0, $oldestHandoffAt->diffInSeconds(now()));

                $chat = [
                    'available' => true,
                    'handoff_count' => (clone $handoffQuery)->count(),
                    'oldest_handoff_at' => $oldestHandoffAt,
                    'oldest_wait_seconds' => $oldestWaitSeconds,
                ];
                $dataStatus['chat'] = ['status' => 'ok', 'detail' => 'Antrean Live Chat tersedia.'];
            } else {
                $dataStatus['chat'] = ['status' => 'unknown', 'detail' => 'Tabel Live Chat belum tersedia.'];
            }
        } catch (Throwable) {
            $dataStatus['chat'] = ['status' => 'error', 'detail' => 'Antrean Live Chat gagal dibaca dari database pusat.'];
        }

        // Critical alerts (high/urgent tickets)
        $criticalAlerts = [];
        try {
            if (Schema::connection($central)->hasTable('platform_support_tickets')) {
                $criticalAlerts = PlatformSupportTicket::query()
                    ->whereIn('status', ['open', 'waiting'])
                    ->whereIn('priority', ['high', 'urgent'])
                    ->with(['tenant:id,name', 'activeIncident'])
                    ->latest()
                    ->limit(5)
                    ->get()
                    ->map(fn ($t) => [
                        'id' => $t->getKey(),
                        'ticket_number' => $t->ticket_number,
                        'tenant' => $t->tenant?->name,
                        'tenant_id' => $t->tenant_id,
                        'title' => 'Kasus dukungan prioritas tinggi',
                        'priority' => $t->priority,
                        'category' => $t->category ?? 'system',
                        'created_at' => $t->created_at,
                        'incident' => $t->activeIncident ? [
                            'service_scope' => match ($t->activeIncident->component) {
                                'dns', 'https', 'website' => 'Domain & Website',
                                'database', 'application', 'storage' => 'Layanan teknis',
                                'ai' => 'AI',
                                default => 'Layanan platform',
                            },
                            'started_at' => $t->activeIncident->started_at,
                            'last_evidence_at' => data_get(collect((array) $t->activeIncident->evidence)->last(), 'recorded_at'),
                        ] : null,
                    ])
                    ->toArray();
                $dataStatus['critical_alerts'] = ['status' => 'ok', 'detail' => 'Peringatan kritis tersedia.'];
            } else {
                $dataStatus['critical_alerts'] = ['status' => 'unknown', 'detail' => 'Tabel dukungan belum tersedia.'];
            }
        } catch (Throwable) {
            $criticalAlerts = [];
            $dataStatus['critical_alerts'] = ['status' => 'error', 'detail' => 'Peringatan kritis gagal dibaca dari database pusat.'];
        }

        // Tenants table with issues
        $tenantsTable = [];
        $tenantsTableAvailable = true;
        try {
            $impactOrder = ['critical' => 4, 'high' => 3, 'medium' => 2, 'low' => 1, 'none' => 0];

            $tenantQuery = Tenant::with([
                'domains',
                'supportTickets' => fn ($q) => $q
                    ->whereIn('status', ['open', 'waiting'])
                    ->whereIn('priority', ['high', 'urgent']),
                'visitSchedules' => fn ($q) => $q
                    ->whereIn('status', ['waiting_contact', 'coordinating', 'scheduled'])
                    ->orderBy('scheduled_at'),
            ]);
            if (Schema::connection($central)->hasTable('platform_domain_health_checks')) {
                $tenantQuery->with('domainHealthChecks');
            }
            $tenantsTable = $tenantQuery
                ->get()
                ->map(function ($tenant) use ($impactOrder): array {
                    $issues = $tenant->getActiveIssues();
                    $highestImpact = $issues->reduce(
                        function (string $current, array $issue) use ($impactOrder): string {
                            return ($impactOrder[$issue['impact']] ?? 0) > ($impactOrder[$current] ?? 0)
                                ? (string) $issue['impact']
                                : $current;
                        },
                        'none',
                    );

                    // Request waiting_contact boleh belum memiliki tanggal dan
                    // tetap harus muncul sebagai kendala aktif. Ia tidak boleh
                    // menjadi "kunjungan terdekat" sampai pusat menjadwalkannya.
                    $nextVisit = $tenant->visitSchedules
                        ->filter(fn (PlatformVisitSchedule $visit): bool => in_array($visit->status, ['coordinating', 'scheduled'], true)
                            && $visit->scheduled_at !== null)
                        ->first();
                    $primaryDomain = $tenant->domains->where('is_canonical', true)->value('domain')
                        ?? $tenant->domains->where('type', 'website')->value('domain')
                        ?? $tenant->domains->value('domain');

                    return [
                        'id' => $tenant->id,
                        'name' => $tenant->name,
                        'status' => $tenant->status,
                        'status_label' => match ($tenant->status) {
                            'registered' => 'Terdaftar',
                            'active' => 'Aktif',
                            'suspended' => 'Ditangguhkan',
                            'inactive' => 'Nonaktif',
                            default => 'Belum ada status',
                        },
                        'primary_domain' => $primaryDomain,
                        'domains' => $tenant->domains->pluck('domain')->implode(', '),
                        'issues' => $issues->map(fn (array $issue): array => [
                            'category' => $issue['category'],
                            'label' => $issue['label'],
                            'impact' => $issue['impact'],
                        ])->values()->all(),
                        'highest_impact' => $highestImpact,
                        'next_visit' => $nextVisit ? [
                            'scheduled_at' => $nextVisit->scheduled_at,
                            'type' => $nextVisit->type,
                            'type_label' => match ($nextVisit->type) {
                                'technical' => 'Dukungan teknis',
                                'workshop' => 'Workshop',
                                'tutoring' => 'Tutor',
                                'case_handling' => 'Penanganan kasus lapangan',
                                default => ucfirst(str_replace('_', ' ', (string) $nextVisit->type)),
                            },
                            'officer_user_id' => $nextVisit->officer_user_id,
                        ] : null,
                        'last_health_check' => $tenant->last_health_check_at,
                    ];
                })
                ->sort(function (array $left, array $right) use ($impactOrder): int {
                    $impactComparison = ($impactOrder[$right['highest_impact']] ?? 0)
                        <=> ($impactOrder[$left['highest_impact']] ?? 0);

                    return $impactComparison !== 0
                        ? $impactComparison
                        : strcasecmp((string) $left['name'], (string) $right['name']);
                })
                ->values()
                ->toArray();
        } catch (Throwable) {
            $tenantsTable = [];
            $tenantsTableAvailable = false;
        }

        // OPS-01-UJI: active incidents and recovery history. Keep the
        // dashboard available while the optional incident migration is absent.
        $activeIncidents = [];
        $recoveredIncidents = [];
        try {
            if (Schema::connection($central)->hasTable('platform_incidents')) {
                $activeIncidents = PlatformIncident::query()
                    ->active()
                    ->with(['tenant:id,name'])
                    ->latest('started_at')
                    ->get()
                    ->map(fn (PlatformIncident $incident): array => [
                        'id' => $incident->getKey(),
                        'tenant' => $incident->tenant?->name,
                        'tenant_id' => $incident->tenant_id,
                        'component' => $incident->component,
                        'incident_key' => $incident->incident_key,
                        'impact' => $incident->impact,
                        'status' => $incident->status,
                        'started_at' => $incident->started_at,
                        'consecutive_normal_results' => $incident->consecutive_normal_results,
                        'ticket_id' => $incident->support_ticket_id,
                        'service_scope' => match ($incident->component) {
                            'dns', 'https', 'website' => 'Domain & Website',
                            'database', 'application', 'storage' => 'Layanan teknis',
                            'ai' => 'AI',
                            default => 'Layanan platform',
                        },
                    ])
                    ->all();

                $recoveredIncidents = PlatformIncident::query()
                    ->recovered()
                    ->with(['tenant:id,name'])
                    ->latest('resolved_at')
                    ->limit(10)
                    ->get()
                    ->map(fn (PlatformIncident $incident): array => [
                        'id' => $incident->getKey(),
                        'tenant' => $incident->tenant?->name,
                        'component' => $incident->component,
                        'impact' => $incident->impact,
                        'started_at' => $incident->started_at,
                        'resolved_at' => $incident->resolved_at,
                        'ticket_id' => $incident->support_ticket_id,
                        'reopen_count' => $incident->reopen_count,
                    ])
                    ->all();
                $dataStatus['incidents'] = ['status' => 'ok', 'detail' => 'Log insiden tersedia.'];
            } else {
                $dataStatus['incidents'] = ['status' => 'unknown', 'detail' => 'Tabel log insiden belum tersedia.'];
            }
        } catch (Throwable) {
            $dataStatus['incidents'] = ['status' => 'error', 'detail' => 'Log insiden gagal dibaca dari database pusat.'];
        }

        // Server health (internal + placeholder adapters)
        $serverHealth = $this->captureServerHealth();

        // AI health (placeholder)
        $aiHealth = $this->captureAiHealth();
        $metricHistory = app(PlatformMetricSampleStore::class)->history([
            'site_visits_central',
            'site_visits_tenants',
            'application_requests',
            'bandwidth',
        ], $metricRange);

        return [
            'checked_at' => now(),
            'checks' => [$database, $queue, $notifications],
            'runtime' => $runtime,
            'failed_jobs' => $failedJobs,
            'support' => $support,
            'tenants' => $tenants,
            'data_status' => $dataStatus,
            'registration' => $registration,
            'mentoring' => $mentoring,
            'calendar_visits' => $calendarVisits,
            'calendar_month' => $calendarMonthReference->format('Y-m'),
            'calendar_month_label' => $calendarMonthReference->format('F Y'),
            'calendar_weeks' => $calendarWeeks,
            'maintenance_windows' => $maintenanceWindows,
            'chat' => $chat,
            'critical_alerts' => $criticalAlerts,
            'tenants_table' => $tenantsTable,
            'tenants_table_available' => $tenantsTableAvailable,
            'active_incidents' => $activeIncidents,
            'recovered_incidents' => $recoveredIncidents,
            'server_health' => $serverHealth,
            'ai_health' => $aiHealth,
            'metric_range' => $metricRange,
            'metric_history' => $metricHistory,
        ];
    }

    /** @return array<string, mixed> */
    protected function captureServerHealth(): array
    {
        return [
            'app' => $this->checkAppHealth(),
            'cpu' => $this->getCpuUsage(),
            'ram' => $this->getRamUsage(),
            'database' => $this->getDbHealth(),
            'queue' => $this->getQueueHealth(),
            'storage_total' => $this->getTotalStorage(),
            'storage_per_tenant' => $this->getStoragePerTenant(),
            'online_accounts_5min' => $this->countOnlineAccounts(),
        ];
    }

    /** @return array<string, mixed> */
    protected function captureAiHealth(): array
    {
        return [
            'providers' => $this->getAiProvidersHealth(),
            'tokens_per_tenant' => $this->getTokensPerTenant(),
            'active_incidents' => $this->getActiveAiIncidents(),
        ];
    }

    // === Adapter-backed readings ===

    protected function checkAppHealth(): array
    {
        return [
            'status' => 'ok',
            'detail' => 'Aplikasi merespons saat dashboard dimuat.',
            'source' => 'dashboard request',
            'measured_at' => now(),
        ];
    }

    protected function getCpuUsage(): array
    {
        return $this->latestMetric('cpu', '%', 'Belum ada sample CPU; scheduler telemetry belum berjalan.');
    }

    protected function getRamUsage(): array
    {
        return $this->latestMetric('ram', 'MB', 'Belum ada sample RAM; scheduler telemetry belum berjalan.');
    }

    protected function getDbHealth(): array
    {
        $central = (string) config('tenancy.database.central_connection', config('database.default'));

        try {
            DB::connection($central)->select('select 1');

            return ['status' => 'ok', 'detail' => 'Database pusat terhubung', 'source' => 'probe database'];
        } catch (Throwable) {
            return ['status' => 'error', 'detail' => 'Database pusat gagal dihubungi', 'source' => 'probe database'];
        }
    }

    protected function getQueueHealth(): array
    {
        $defaultConnection = (string) config('queue.default');
        $definitions = [
            'default' => ['label' => 'Umum', 'connection' => $defaultConnection, 'queue' => 'default'],
            'broadcast' => ['label' => 'Broadcast', 'connection' => 'redis', 'queue' => 'broadcast'],
            'ai' => ['label' => 'AI', 'connection' => 'redis-ai', 'queue' => 'ai'],
        ];
        $queues = [];
        $total = 0;
        $hasError = false;

        foreach ($definitions as $key => $definition) {
            $driver = (string) config('queue.connections.'. $definition['connection'].'.driver', $definition['connection']);

            try {
                $pending = (int) Queue::connection($definition['connection'])->size($definition['queue']);
                $total += $pending;
                $queues[$key] = [
                    'label' => $definition['label'],
                    'status' => 'ok',
                    'pending' => $pending,
                    'detail' => $driver === 'sync'
                        ? 'Mode sinkron; pekerjaan dijalankan langsung'
                        : number_format($pending, 0, ',', '.').' pekerjaan menunggu',
                    'connection' => $definition['connection'],
                    'queue' => $definition['queue'],
                ];
            } catch (Throwable) {
                $hasError = true;
                $queues[$key] = [
                    'label' => $definition['label'],
                    'status' => 'error',
                    'pending' => null,
                    'detail' => 'Antrean tidak dapat dihubungi',
                    'connection' => $definition['connection'],
                    'queue' => $definition['queue'],
                ];
            }
        }

        return [
            'label' => 'Antrean pekerjaan',
            'status' => $hasError ? 'error' : 'ok',
            'detail' => collect($queues)->map(fn (array $item): string => $item['label'].': '.$item['detail'])->implode(' · '),
            'value' => $hasError ? null : $total,
            'unit' => 'pekerjaan',
            'pending' => $hasError ? null : $total,
            'queues' => $queues,
            'source' => 'probe antrean default, broadcast, dan AI',
        ];
    }

    protected function getTotalStorage(): array
    {
        return $this->latestMetric('storage_total', 'GB', 'Belum ada sample storage; scheduler telemetry belum berjalan.');
    }

    protected function getStoragePerTenant(): array
    {
        return $this->latestMetric(
            'storage_per_tenant',
            'GB',
            'Belum ada sample storage lintas tenant; scheduler telemetry belum berjalan.',
        );
    }

    protected function countOnlineAccounts(): array
    {
        try {
            return app(PlatformOnlineAccountsCollector::class)->capture();
        } catch (Throwable) {
            return ['status' => 'unknown', 'detail' => 'Telemetry sesi lintas tenant belum tersedia.', 'value' => null, 'unit' => 'akun', 'source' => 'session telemetry'];
        }
    }

    protected function getAiProvidersHealth(): array
    {
        return $this->latestMetric(
            'ai_provider_health',
            'provider',
            'Belum ada sample probe provider AI; scheduler telemetry belum berjalan.',
        );
    }

    protected function getTokensPerTenant(): array
    {
        return $this->latestMetric(
            'tokens_per_tenant',
            'token',
            'Belum ada sample token lintas tenant; scheduler telemetry belum berjalan.',
        );
    }

    protected function getActiveAiIncidents(): array
    {
        $central = (string) config('tenancy.database.central_connection', config('database.default'));

        try {
            if (! Schema::connection($central)->hasTable('platform_incidents')) {
                return ['status' => 'unknown', 'detail' => 'Tabel insiden belum tersedia.', 'source' => 'platform_incidents'];
            }

            $count = PlatformIncident::query()
                ->active()
                ->where('component', 'ai')
                ->count();

            return [
                'status' => $count > 0 ? 'warning' : 'ok',
                'detail' => $count > 0 ? "{$count} gangguan AI aktif." : 'Tidak ada gangguan AI aktif.',
                'value' => $count,
                'unit' => 'gangguan',
                'source' => 'platform_incidents',
            ];
        } catch (Throwable) {
            return ['status' => 'unknown', 'detail' => 'Gangguan AI belum dapat dibaca.', 'source' => 'platform_incidents'];
        }
    }

    protected function latestMetric(string $key, string $unit, string $emptyDetail): array
    {
        try {
            $reading = app(PlatformMetricSampleStore::class)->latest([$key])[$key] ?? null;
            if (is_array($reading)) {
                return $reading;
            }
        } catch (Throwable) {
            // Dashboard tetap fail-closed bila migration telemetry belum tersedia.
        }

        return [
            'status' => 'unknown',
            'detail' => $emptyDetail,
            'value' => null,
            'unit' => $unit,
            'source' => 'platform_metric_samples',
            'measured_at' => null,
            'stale' => false,
        ];
    }
}
