@php
    $tenantSummary = $snapshot['tenants'];
    $supportSummary = $snapshot['support'];
    $failedJobs = $snapshot['failed_jobs'];
    $registration = $snapshot['registration'] ?? ['new' => 0, 'processing' => 0, 'accepted' => 0, 'rejected' => 0];
    $mentoring = $snapshot['mentoring'] ?? ['waiting_contact' => 0, 'coordinating' => 0, 'scheduled' => 0];
    $chatSummary = $snapshot['chat'] ?? ['available' => false, 'handoff_count' => null, 'oldest_handoff_at' => null, 'oldest_wait_seconds' => null];
    $maintenanceWindows = $snapshot['maintenance_windows'] ?? [];
    $criticalAlerts = $snapshot['critical_alerts'] ?? [];
    $activeIncidents = $snapshot['active_incidents'] ?? [];
    $recoveredIncidents = $snapshot['recovered_incidents'] ?? [];
    $tenantsTable = $snapshot['tenants_table'] ?? [];
    $tenantsTableAvailable = $snapshot['tenants_table_available'] ?? true;
    $serverHealth = $snapshot['server_health'] ?? [];
    $aiHealth = $snapshot['ai_health'] ?? [];
    $dataStatus = $snapshot['data_status'] ?? [];
    $dataAvailable = static fn (string $key): bool => ($dataStatus[$key]['status'] ?? 'unknown') === 'ok';
    $dataIssues = collect($dataStatus)->filter(fn (array $state): bool => ($state['status'] ?? 'unknown') !== 'ok');

    $serviceStatus = static fn (string $status): array => match ($status) {
        'ok' => ['class' => 'is-good', 'label' => 'Berjalan'],
        'warning', 'stale', 'missing' => ['class' => 'is-warning', 'label' => 'Perlu ditinjau'],
        'error' => ['class' => 'is-danger', 'label' => 'Gangguan'],
        'unknown' => ['class' => 'is-neutral', 'label' => 'Belum ada data'],
        default => ['class' => 'is-neutral', 'label' => 'Belum diketahui'],
    };
    $serviceRows = collect($snapshot['checks'])->concat($snapshot['runtime']);
    $attentionCount = $serviceRows->filter(fn (array $service): bool => $service['status'] !== 'ok')->count();
    $enabledPercent = ($tenantSummary['available'] && $tenantSummary['total'] > 0)
        ? min(100, max(0, (int) round(($tenantSummary['enabled'] / $tenantSummary['total']) * 100)))
        : 0;

    $impactOrder = ['critical' => 4, 'high' => 3, 'medium' => 2, 'low' => 1, 'none' => 0];
    $impactLabel = ['critical' => 'Kritis', 'high' => 'Tinggi', 'medium' => 'Sedang', 'low' => 'Rendah', 'none' => 'Sehat'];
    $impactClass = ['critical' => 'is-critical', 'high' => 'is-high', 'medium' => 'is-medium', 'low' => 'is-low', 'none' => 'is-none'];
    $issueCategoryLabel = [
        'domain' => 'Domain & Website',
        'system' => 'Tiket Sistem',
        'mentoring' => 'Pendampingan',
    ];
    $alertPriorityLabel = ['urgent' => 'Kritis', 'high' => 'Tinggi'];
    $oldestWaitSeconds = max(0, (int) ($chatSummary['oldest_wait_seconds'] ?? 0));
    $waitMinutes = intdiv($oldestWaitSeconds, 60);
    $waitHours = intdiv($waitMinutes, 60);
    $remainingMinutes = $waitMinutes % 60;
    $waitLabel = $oldestWaitSeconds < 60
        ? 'kurang dari 1 menit'
        : ($waitHours > 0 ? $waitHours.' jam '.$remainingMinutes.' menit' : $waitMinutes.' menit');
    $todayVisitCount = collect($snapshot['calendar_visits'] ?? [])
        ->filter(fn (array $visit): bool => \Carbon\Carbon::parse($visit['scheduled_at'])->isToday())
        ->count();
    $techLabels = [
        'app' => 'Aplikasi',
        'cpu' => 'CPU server',
        'ram' => 'Memori server',
        'database' => 'Database',
        'queue' => 'Antrean pekerjaan',
        'storage_total' => 'Penyimpanan total',
        'storage_per_tenant' => 'Penyimpanan per mitra',
        'online_accounts_5min' => 'Akun aktif 5 menit',
    ];
@endphp

<div
    class="po-dashboard"
    wire:poll.60s
    x-data="{
        tenantDetail: null,
        visitDetail: null,
        tenantTrigger: null,
        visitTrigger: null,
        openTenantDetail(id, trigger) {
            this.tenantTrigger = trigger;
            this.tenantDetail = id;
            this.$nextTick(() => this.$refs.tenantClose?.focus());
        },
        closeTenantDetail() {
            const trigger = this.tenantTrigger;
            this.tenantDetail = null;
            this.tenantTrigger = null;
            this.$nextTick(() => trigger?.focus());
        },
        openVisitDetail(visit, trigger) {
            this.visitTrigger = trigger;
            this.visitDetail = visit;
            this.$nextTick(() => this.$refs.visitClose?.focus());
        },
        closeVisitDetail() {
            const trigger = this.visitTrigger;
            this.visitDetail = null;
            this.visitTrigger = null;
            this.$nextTick(() => trigger?.focus());
        },
        trapFocus(event, panel) {
            if (event.key !== 'Tab') return;
            const focusable = [...panel.querySelectorAll('a[href], button:not([disabled]), [tabindex]')]
                .filter((element) => element.getAttribute('tabindex') !== '-1' && !element.hasAttribute('hidden') && element.offsetParent !== null);
            if (focusable.length === 0) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    }"
    x-on:keydown.escape.window="tenantDetail !== null ? closeTenantDetail() : closeVisitDetail()"
>
    <header class="po-dashboard-header">
        <div class="po-dashboard-intro">
            <p class="po-overline">Ruang kerja <span aria-hidden="true">/</span> Superadmin</p>
            <h1>Selamat datang, {{ auth()->user()?->name ?? 'Pengelola' }}</h1>
            <p class="po-dashboard-summary">Pantau kesiapan layanan dan lanjutkan pekerjaan platform dari satu tempat.</p>
        </div>
        <div class="po-dashboard-header-actions">
            <p class="po-last-checked">Pemeriksaan terakhir <time datetime="{{ $snapshot['checked_at']->toIso8601String() }}">{{ $snapshot['checked_at']->format('d M Y, H:i') }} WIB</time></p>
            <a href="{{ $createTenantUrl }}" class="po-primary-action">
                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none"><path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                <span>Tambah mitra</span>
            </a>
        </div>
    </header>

    <div wire:loading.flex class="po-empty-state" role="status" aria-live="polite">
        Memuat pemeriksaan terbaru…
    </div>

    @if ($dataIssues->isNotEmpty())
        <aside class="po-data-warning" role="status" aria-label="Data dashboard yang perlu ditinjau">
            <strong>Beberapa data belum siap</strong>
            <span>{{ $dataIssues->first()['detail'] ?? 'Periksa modul terkait untuk melihat penyebabnya.' }}</span>
            @if ($dataIssues->count() > 1)
                <small>{{ $dataIssues->count() }} sumber data memerlukan pemeriksaan.</small>
            @endif
        </aside>
    @endif

    <section class="po-focus" aria-labelledby="po-focus-heading">
        <div class="po-focus-heading">
            <div>
                <p class="po-overline">Fokus hari ini</p>
                <h2 id="po-focus-heading">Yang perlu diperhatikan</h2>
                <p>Mulai dari pekerjaan yang paling membutuhkan tindakan.</p>
            </div>
            <span class="po-focus-caption">Diperbarui otomatis setiap menit</span>
        </div>
        <div class="po-focus-grid">
            <a href="{{ $supportUrl }}" class="po-focus-item {{ count($criticalAlerts) > 0 ? 'has-attention' : '' }}">
                <span class="po-focus-value">{{ $dataAvailable('critical_alerts') ? number_format(count($criticalAlerts), 0, ',', '.') : '—' }}</span>
                <span class="po-focus-label">Gangguan mendesak</span>
                <span class="po-focus-action">Buka dukungan ↗</span>
            </a>
            <a href="{{ $supportUrl }}" class="po-focus-item {{ ($supportSummary['available'] ?? false) && ($supportSummary['open'] ?? 0) > 0 ? 'has-attention' : '' }}">
                <span class="po-focus-value">{{ ($supportSummary['available'] ?? false) ? number_format((int) ($supportSummary['open'] ?? 0), 0, ',', '.') : '—' }}</span>
                <span class="po-focus-label">Kasus menunggu</span>
                <span class="po-focus-action">Lihat antrean ↗</span>
            </a>
            <a href="{{ $leadStatusUrls['new'] }}" class="po-focus-item {{ $dataAvailable('registration') && $registration['new'] > 0 ? 'has-attention' : '' }}">
                <span class="po-focus-value">{{ $dataAvailable('registration') ? number_format($registration['new'], 0, ',', '.') : '—' }}</span>
                <span class="po-focus-label">Pendaftaran baru</span>
                <span class="po-focus-action">Periksa pendaftar ↗</span>
            </a>
            <a href="{{ $visitsUrl }}" class="po-focus-item {{ $dataAvailable('calendar_visits') && $todayVisitCount > 0 ? 'has-attention' : '' }}">
                <span class="po-focus-value">{{ $dataAvailable('calendar_visits') ? number_format($todayVisitCount, 0, ',', '.') : '—' }}</span>
                <span class="po-focus-label">Kunjungan hari ini</span>
                <span class="po-focus-action">Buka agenda ↗</span>
            </a>
        </div>
    </section>

    {{-- 8 Pintasan utama --}}
    <nav class="po-shortcuts" aria-label="Pintasan utama dashboard">
        <a href="{{ $tenantsUrl }}" class="po-shortcut" title="Mitra">
            <svg viewBox="0 0 24 24" fill="none"><path d="M4 20V9l8-5 8 5v11M2.5 20.5h19M9 20v-5h6v5M8 10h.01M16 10h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span>Mitra</span>
        </a>
        <a href="{{ $leadsUrl }}" class="po-shortcut" title="Pendaftaran">
            <svg viewBox="0 0 24 24" fill="none"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8a2.5 2.5 0 0 1-2.5 2.5H11l-5 4v-4.3A2.5 2.5 0 0 1 4 13.5v-8Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M8 8h8M8 11.5h5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            <span>Pendaftaran</span>
        </a>
        <a href="{{ $domainWebsiteUrl }}" class="po-shortcut" title="Domain & Website">
            <svg viewBox="0 0 24 24" fill="none"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" stroke="currentColor" stroke-width="1.7"/><path d="M21 3v5h-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            <span>Domain & Website</span>
        </a>
        <a href="{{ $supportUrl }}" class="po-shortcut" title="Tiket Sistem">
            <svg viewBox="0 0 24 24" fill="none"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="currentColor" stroke-width="1.7"/><path d="M14 2v6h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            <span>Tiket Sistem</span>
        </a>
        <a href="{{ $visitsUrl }}" class="po-shortcut" title="Pendampingan">
            <svg viewBox="0 0 24 24" fill="none"><rect x="3" y="4" width="18" height="18" rx="2" ry="2" stroke="currentColor" stroke-width="1.7"/><path d="M16 2v4M8 2v4M3 10h18" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            <span>Pendampingan</span>
        </a>
        <a href="{{ $serverUrl }}" class="po-shortcut" title="Server">
            <svg viewBox="0 0 24 24" fill="none"><rect x="2" y="3" width="20" height="14" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M6 17h12M10 17v-4M14 17v-2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            <span>Server</span>
        </a>
        <a href="{{ $aiUrl }}" class="po-shortcut" title="AI">
            <svg viewBox="0 0 24 24" fill="none"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm0 18a8 8 0 1 1 8-8 8 8 0 0 1-8 8z" stroke="currentColor" stroke-width="1.7"/><path d="M12 6v6l4 2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            <span>AI</span>
        </a>
        <a href="{{ $logUrl }}" class="po-shortcut" title="Log Gangguan">
            <svg viewBox="0 0 24 24" fill="none"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke="currentColor" stroke-width="1.7"/><path d="M12 9v4M12 17h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            <span>Log Gangguan</span>
        </a>
    </nav>

    {{-- Ringkasan pekerjaan --}}
    <section class="po-work-summary" aria-label="Ringkasan pekerjaan">
        <div class="po-work-group">
            <h2 class="po-work-heading">Pendaftaran lembaga</h2>
            <div class="po-work-row" aria-label="Pendaftaran">
            <a href="{{ $leadStatusUrls['new'] }}" class="po-work-card {{ $dataAvailable('registration') && $registration['new'] > 0 ? 'has-count' : '' }}">
                <span class="po-work-label">Baru</span>
                <span class="po-work-value">{{ $dataAvailable('registration') ? number_format($registration['new'], 0, ',', '.') : '—' }}</span>
            </a>
            <a href="{{ $leadStatusUrls['processing'] }}" class="po-work-card {{ $dataAvailable('registration') && $registration['processing'] > 0 ? 'has-count' : '' }}">
                <span class="po-work-label">Diproses</span>
                <span class="po-work-value">{{ $dataAvailable('registration') ? number_format($registration['processing'], 0, ',', '.') : '—' }}</span>
            </a>
            <a href="{{ $leadStatusUrls['accepted'] }}" class="po-work-card {{ $dataAvailable('registration') && $registration['accepted'] > 0 ? 'has-count' : '' }}">
                <span class="po-work-label">Diterima</span>
                <span class="po-work-value">{{ $dataAvailable('registration') ? number_format($registration['accepted'], 0, ',', '.') : '—' }}</span>
            </a>
            <a href="{{ $leadStatusUrls['rejected'] }}" class="po-work-card {{ $dataAvailable('registration') && $registration['rejected'] > 0 ? 'has-count' : '' }}">
                <span class="po-work-label">Ditolak</span>
                <span class="po-work-value">{{ $dataAvailable('registration') ? number_format($registration['rejected'], 0, ',', '.') : '—' }}</span>
            </a>
            </div>
        </div>
        <div class="po-work-group">
            <h2 class="po-work-heading">Pendampingan</h2>
            <div class="po-work-row" aria-label="Pendampingan">
            <a href="{{ $visitStatusUrls['waiting_contact'] }}" class="po-work-card {{ $dataAvailable('mentoring') && $mentoring['waiting_contact'] > 0 ? 'has-count' : '' }}">
                <span class="po-work-label">Menunggu Dihubungi</span>
                <span class="po-work-value">{{ $dataAvailable('mentoring') ? number_format($mentoring['waiting_contact'], 0, ',', '.') : '—' }}</span>
            </a>
            <a href="{{ $visitStatusUrls['coordinating'] }}" class="po-work-card {{ $dataAvailable('mentoring') && $mentoring['coordinating'] > 0 ? 'has-count' : '' }}">
                <span class="po-work-label">Koordinasi</span>
                <span class="po-work-value">{{ $dataAvailable('mentoring') ? number_format($mentoring['coordinating'], 0, ',', '.') : '—' }}</span>
            </a>
            <a href="{{ $visitStatusUrls['scheduled'] }}" class="po-work-card {{ $dataAvailable('mentoring') && $mentoring['scheduled'] > 0 ? 'has-count' : '' }}">
                <span class="po-work-label">Terjadwal</span>
                <span class="po-work-value">{{ $dataAvailable('mentoring') ? number_format($mentoring['scheduled'], 0, ',', '.') : '—' }}</span>
            </a>
            </div>
        </div>
    </section>

    {{-- Peringatan gangguan kritis --}}
    <section class="po-critical-alerts" aria-label="Gangguan kritis">
    @if (! $dataAvailable('critical_alerts'))
        <h3 class="po-alerts-heading">Gangguan kritis</h3>
        <p class="po-data-unavailable" role="status">{{ $dataStatus['critical_alerts']['detail'] ?? 'Peringatan kritis belum tersedia.' }}</p>
    @elseif (!empty($criticalAlerts))
        <h3 class="po-alerts-heading">Gangguan kritis berlangsung</h3>
        <div class="po-alerts-list">
                @foreach ($criticalAlerts as $alert)
                <article class="po-alert-card {{ $alert['priority'] === 'urgent' ? 'is-urgent' : '' }}">
                    <div class="po-alert-meta">
                    <span class="po-alert-tenant">{{ $alert['tenant'] ?? 'Platform' }}</span>
                    <span class="po-alert-priority {{ $alert['priority'] }}">{{ $alertPriorityLabel[$alert['priority']] ?? 'Perlu ditinjau' }}</span>
                    </div>
                    <p class="po-alert-title">{{ $alert['title'] }}</p>
                    <span class="po-alert-category">{{ $alert['category'] }}</span>
                    @if (! empty($alert['incident']))
                        <span class="po-alert-category">Layanan terdampak: {{ $alert['incident']['service_scope'] }}</span>
                        @if (! empty($alert['incident']['last_evidence_at']))
                            <span class="po-alert-category">Bukti terakhir: {{ \Carbon\Carbon::parse($alert['incident']['last_evidence_at'])->format('d M Y H:i') }} WIB</span>
                        @endif
                    @endif
                    <a href="{{ $supportUrl }}?ticket={{ (int) $alert['id'] }}" class="po-alert-action">Buka kasus <span aria-hidden="true">↗</span></a>
                </article>
            @endforeach
        </div>
    @else
        <p class="po-empty-state">Tidak ada gangguan kritis aktif.</p>
    @endif
    </section>

    <section class="po-incidents" aria-labelledby="po-incidents-heading">
        <div class="po-table-header">
            <div>
                <h2 id="po-incidents-heading">Insiden operasional</h2>
                <p class="po-table-note">Gangguan yang sedang dipulihkan atau menunggu pemeriksaan.</p>
            </div>
            <a href="{{ $logUrl }}" class="po-text-action">Buka log gangguan <span aria-hidden="true">↗</span></a>
        </div>

        @if (! $dataAvailable('incidents'))
            <p class="po-data-unavailable" role="status">{{ $dataStatus['incidents']['detail'] ?? 'Log insiden belum tersedia.' }}</p>
        @elseif (!empty($activeIncidents))
            <div class="po-alerts-list">
                @foreach ($activeIncidents as $incident)
                    <article class="po-alert-card">
                        <div class="po-alert-meta">
                            <span class="po-alert-tenant">{{ $incident['tenant'] ?? 'Platform' }}</span>
                            <span class="po-alert-priority {{ $incident['impact'] }}">{{ $impactLabel[$incident['impact']] ?? $incident['impact'] }}</span>
                        </div>
                        <p class="po-alert-title">{{ ucfirst($incident['component']) }} · {{ $incident['incident_key'] }}</p>
                        <span class="po-alert-category">Layanan terdampak: {{ $incident['service_scope'] ?? 'Layanan platform' }}</span>
                        <span class="po-alert-category">Normal: {{ $incident['consecutive_normal_results'] }}/2</span>
                        <a href="{{ $logUrl }}" class="po-alert-action">Lihat log <span aria-hidden="true">↗</span></a>
                    </article>
                @endforeach
            </div>
        @else
            <p class="po-empty-state">Tidak ada insiden aktif.</p>
        @endif

        @if (!empty($recoveredIncidents))
            <details class="po-recovery-history">
                <summary>Riwayat pemulihan terakhir</summary>
                <ul>
                    @foreach ($recoveredIncidents as $incident)
                        <li>
                            {{ $incident['tenant'] ?? 'Platform' }} · {{ ucfirst($incident['component']) }}
                            — pulih {{ \Carbon\Carbon::parse($incident['resolved_at'])->format('d M Y H:i') }}
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </section>

    {{-- Tabel kondisi semua mitra --}}
    <section class="po-tenants-table" aria-labelledby="po-tenants-table-heading">
        <div class="po-table-header">
            <h2 id="po-tenants-table-heading">Kondisi semua mitra</h2>
            <p class="po-table-note">Urut: dampak tertinggi → nama. Klik kendala untuk detail.</p>
        </div>
        @if (!$tenantsTableAvailable)
            <div class="po-empty-state" role="status">Data kondisi mitra belum tersedia. Periksa koneksi database pusat.</div>
        @elseif (!empty($tenantsTable))
            <div class="po-table-wrapper">
                <table class="po-table">
                    <thead>
                        <tr>
                            <th scope="col">Nama Mitra</th>
                            <th scope="col">Status</th>
                            <th scope="col">Domain</th>
                            <th scope="col">Kendala Aktif</th>
                            <th scope="col">Kunjungan Terdekat</th>
                            <th scope="col">Pemeriksaan terakhir</th>
                            <th scope="col">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tenantsTable as $tenant)
                            <tr class="{{ $tenant['highest_impact'] !== 'none' ? 'has-issues' : '' }}">
                                <td class="po-tenant-name" data-label="Nama mitra">{{ $tenant['name'] }}</td>
                                <td data-label="Status">
                                    <span class="po-status-badge {{ $tenant['status'] }}">{{ $tenant['status_label'] ?? 'Belum ada status' }}</span>
                                </td>
                                <td class="po-domain-cell" data-label="Domain">
                                    @if (filled($tenant['primary_domain'] ?? null))
                                        <span title="{{ $tenant['domains'] }}">{{ $tenant['primary_domain'] }}</span>
                                    @else
                                        <span class="po-no-domain">Belum ada domain</span>
                                    @endif
                                </td>
                                <td class="po-issues-cell" data-label="Kendala aktif">
                                    @if (!empty($tenant['issues']))
                                        @foreach (collect($tenant['issues'])->groupBy('category') as $category => $categoryIssues)
                                            <div class="po-issue-group">
                                                <span class="po-issue-category">{{ $issueCategoryLabel[$category] ?? 'Layanan lain' }}</span>
                                                @foreach ($categoryIssues as $issue)
                                                    <button
                                                        type="button"
                                                        class="po-issue-badge {{ $impactClass[$issue['impact']] ?? '' }}"
                                                        data-category="{{ $issue['category'] }}"
                                                        aria-label="Buka detail {{ $issue['label'] }}"
                                                        x-on:click="openTenantDetail(@js((string) $tenant['id']), $event.currentTarget)"
                                                    >
                                                        {{ $issue['label'] }}
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    @else
                                        <span class="po-no-issues">Sehat</span>
                                    @endif
                                </td>
                                <td class="po-next-visit" data-label="Kunjungan terdekat">
                                    @if ($tenant['next_visit'])
                                        <time datetime="{{ $tenant['next_visit']['scheduled_at'] }}">
                                            {{ \Carbon\Carbon::parse($tenant['next_visit']['scheduled_at'])->format('d M Y') }}
                                        </time>
                                        <small>{{ $tenant['next_visit']['type_label'] ?? $tenant['next_visit']['type'] }}</small>
                                    @else
                                        <span class="po-no-visit">—</span>
                                    @endif
                                </td>
                                <td class="po-last-check" data-label="Pemeriksaan terakhir">
                                    @if ($tenant['last_health_check'])
                                        <time datetime="{{ \Carbon\Carbon::parse($tenant['last_health_check'])->toIso8601String() }}">
                                            {{ \Carbon\Carbon::parse($tenant['last_health_check'])->format('d M Y, H:i') }} WIB
                                        </time>
                                    @else
                                        <span class="po-no-visit">Belum ada data</span>
                                    @endif
                                </td>
                                <td data-label="Detail">
                                    <a href="{{ route('filament.admin.resources.tenants.view', ['tenant' => $tenant['id']]) }}" class="po-detail-link">Buka</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="po-empty-state" role="status">Belum ada data mitra.</div>
        @endif
    </section>

    {{-- Panel baca-saja detail kendala mitra --}}
    <div
        x-cloak
        x-show="tenantDetail !== null"
        x-transition.opacity
        class="po-detail-overlay"
        role="presentation"
        x-on:click.self="closeTenantDetail()"
    >
        <aside class="po-detail-panel" role="dialog" aria-modal="true" aria-labelledby="po-tenant-detail-title" x-on:keydown.tab="trapFocus($event, $el)" x-on:click.stop>
            <div class="po-detail-header">
                <div>
                    <p class="po-overline">Detail mitra</p>
                    <h2 id="po-tenant-detail-title">Detail kondisi mitra</h2>
                    <p class="po-detail-subtitle">Kendala dan kunjungan</p>
                </div>
                <button type="button" class="po-detail-close" aria-label="Tutup detail kondisi mitra" x-ref="tenantClose" x-on:click="closeTenantDetail()">Tutup</button>
            </div>

            @foreach ($tenantsTable as $tenant)
                <section x-cloak x-show="tenantDetail === @js((string) $tenant['id'])" class="po-detail-body">
                    <div class="po-detail-tenant-heading">
                        <h3>{{ $tenant['name'] }}</h3>
                        <span class="po-status-badge {{ $tenant['status'] }}">{{ $tenant['status_label'] ?? 'Belum ada status' }}</span>
                    </div>

                    <h4>Kendala aktif</h4>
                    @if (!empty($tenant['issues']))
                        <ul class="po-detail-issues">
                            @foreach ($tenant['issues'] as $issue)
                                <li>
                                    <span class="po-issue-badge {{ $impactClass[$issue['impact']] ?? '' }}">{{ $impactLabel[$issue['impact']] ?? $issue['impact'] }}</span>
                                    <span>{{ $issue['label'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="po-empty-state">Tidak ada kendala aktif.</p>
                    @endif

                    <dl class="po-detail-facts">
                        <div>
                            <dt>Domain</dt>
                            <dd>{{ $tenant['domains'] ?: 'Belum ada domain' }}</dd>
                        </div>
                        <div>
                            <dt>Kunjungan terdekat</dt>
                            <dd>
                                @if ($tenant['next_visit'])
                                    {{ \Carbon\Carbon::parse($tenant['next_visit']['scheduled_at'])->format('d M Y, H:i') }} · {{ $tenant['next_visit']['type_label'] ?? $tenant['next_visit']['type'] }}
                                @else
                                    Belum ada jadwal
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Pemeriksaan terakhir</dt>
                            <dd>{{ $tenant['last_health_check'] ? \Carbon\Carbon::parse($tenant['last_health_check'])->format('d M Y, H:i') : 'Belum ada data' }}</dd>
                        </div>
                    </dl>

                    <a href="{{ route('filament.admin.resources.tenants.view', ['tenant' => $tenant['id']]) }}" class="po-detail-link">Buka Detail Mitra</a>
                </section>
            @endforeach
        </aside>
    </div>

    {{-- Agenda kunjungan --}}
    <section class="po-agenda" aria-labelledby="po-agenda-heading" x-data="{ calendarView: 'week' }">
        <div class="po-table-header">
            <div>
                <h2 id="po-agenda-heading">Agenda kunjungan</h2>
                <p class="po-table-note">Jadwal berjalan dan terkonfirmasi pada bulan ini.</p>
            </div>
            <div class="po-segmented-control" aria-label="Tampilan agenda">
                <button type="button" :aria-pressed="calendarView === 'week'" :class="{ 'is-active': calendarView === 'week' }" x-on:click="calendarView = 'week'">Pekan</button>
                <button type="button" :aria-pressed="calendarView === 'month'" :class="{ 'is-active': calendarView === 'month' }" x-on:click="calendarView = 'month'">Bulan</button>
            </div>
        </div>
        <div class="po-calendar-nav" x-show="calendarView === 'month'" x-cloak>
            <button type="button" class="po-calendar-nav-button" wire:click="previousCalendarMonth" wire:loading.attr="disabled" aria-label="Bulan sebelumnya">←</button>
            <strong>{{ $snapshot['calendar_month_label'] ?? 'Bulan ini' }}</strong>
            <button type="button" class="po-calendar-nav-button" wire:click="nextCalendarMonth" wire:loading.attr="disabled" aria-label="Bulan berikutnya">→</button>
            <button type="button" class="po-calendar-current" wire:click="currentCalendarMonth" wire:loading.attr="disabled">Kembali ke bulan ini</button>
        </div>
        <div class="po-agenda-list" x-show="calendarView === 'week'" x-cloak>
            @forelse ($snapshot['calendar_visits'] ?? [] as $visit)
                <article
                    class="po-agenda-item"
                    role="button"
                    tabindex="0"
                    aria-label="Buka detail kunjungan {{ $visit['tenant_name'] }}"
                    x-show="calendarView === 'month' || @js($visit['is_this_week'])"
                    x-on:click="openVisitDetail(@js($visit), $event.currentTarget)"
                    x-on:keydown.enter.prevent="openVisitDetail(@js($visit), $event.currentTarget)"
                    x-on:keydown.space.prevent="openVisitDetail(@js($visit), $event.currentTarget)"
                >
                    <time datetime="{{ \Carbon\Carbon::parse($visit['scheduled_at'])->toIso8601String() }}">
                        {{ \Carbon\Carbon::parse($visit['scheduled_at'])->format('D, d M Y H:i') }}
                    </time>
                    <div class="po-agenda-info">
                        <strong>{{ $visit['tenant_name'] }}</strong>
                        <span>{{ $visit['type_label'] ?? $visit['type'] }} · {{ $visit['status_label'] ?? $visit['status'] }}{{ $visit['officer_name'] ? ' · '.$visit['officer_name'] : '' }}</span>
                    </div>
                </article>
            @empty
                <p class="po-empty-state">Tidak ada kunjungan pada bulan ini.</p>
            @endforelse
            @if (! collect($snapshot['calendar_visits'] ?? [])->contains(fn (array $visit): bool => (bool) $visit['is_this_week']))
                <p class="po-empty-state" x-show="calendarView === 'week'">Tidak ada kunjungan dijadwalkan pekan ini.</p>
            @endif
        </div>
        <div class="po-calendar-grid-wrap" x-show="calendarView === 'month'" x-cloak>
            <div class="po-calendar-weekdays" role="row" aria-hidden="true">
                @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $weekday)
                    <span role="columnheader">{{ $weekday }}</span>
                @endforeach
            </div>
            <div class="po-calendar-grid" role="grid" aria-label="Kalender agenda {{ $snapshot['calendar_month_label'] ?? 'bulan terpilih' }}">
                @foreach ($snapshot['calendar_weeks'] ?? [] as $week)
                    @foreach ($week as $day)
                        <div
                            class="po-calendar-day {{ $day['is_current_month'] ? '' : 'is-outside' }} {{ $day['is_today'] ? 'is-today' : '' }}"
                            role="gridcell"
                            aria-label="{{ $day['weekday'].' '.$day['day'] }}"
                        >
                            <div class="po-calendar-day-header">
                                <time datetime="{{ $day['date'] }}">{{ $day['day'] }}</time>
                                @if ($day['is_today'])
                                    <span class="po-calendar-today">Hari ini</span>
                                @endif
                            </div>
                            <div class="po-calendar-day-visits">
                                @foreach ($day['visits'] as $visit)
                                    <button
                                        type="button"
                                        class="po-calendar-visit"
                                        aria-label="Buka detail kunjungan {{ $visit['tenant_name'] }} {{ $visit['scheduled_label'] }}"
                                        x-on:click="openVisitDetail(@js($visit), $event.currentTarget)"
                                    >
                                        <span class="po-calendar-visit-tenant">{{ $visit['tenant_name'] }}</span>
                                        <span class="po-calendar-visit-time">{{ $visit['scheduled_time'] ?? '—' }} · {{ $visit['status_label'] ?? $visit['status'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                @endforeach
            </div>
            @if (! $dataAvailable('calendar_visits'))
                <p class="po-data-unavailable" role="status">{{ $dataStatus['calendar_visits']['detail'] ?? 'Agenda kunjungan belum tersedia.' }}</p>
            @elseif (empty($snapshot['calendar_visits']))
                <p class="po-empty-state">Tidak ada kunjungan pada bulan ini.</p>
            @endif
        </div>
    </section>

    {{-- Panel baca-saja detail kunjungan --}}
    <div
        x-cloak
        x-show="visitDetail !== null"
        x-transition.opacity
        class="po-detail-overlay"
        role="presentation"
        x-on:click.self="closeVisitDetail()"
    >
        <aside class="po-detail-panel" role="dialog" aria-modal="true" aria-labelledby="po-visit-detail-title" x-on:keydown.tab="trapFocus($event, $el)" x-on:click.stop>
            <div class="po-detail-header">
                <div>
                    <p class="po-overline">Detail kunjungan</p>
                    <h2 id="po-visit-detail-title" x-text="visitDetail ? visitDetail.tenant_name : ''"></h2>
                </div>
                <button type="button" class="po-detail-close" aria-label="Tutup detail kunjungan" x-ref="visitClose" x-on:click="closeVisitDetail()">Tutup</button>
            </div>

            <dl class="po-detail-facts" x-show="visitDetail !== null">
                <div>
                    <dt>Jadwal</dt>
                    <dd x-text="visitDetail ? visitDetail.scheduled_label : ''"></dd>
                </div>
                <div>
                    <dt>Jenis dan status</dt>
                    <dd x-text="visitDetail ? (visitDetail.type_label || visitDetail.type) + ' · ' + visitDetail.status_label : ''"></dd>
                </div>
                <div>
                    <dt>Lokasi</dt>
                    <dd x-text="visitDetail && visitDetail.location ? visitDetail.location : 'Belum ada lokasi'"></dd>
                </div>
                <div>
                    <dt>Petugas</dt>
                    <dd x-text="visitDetail && visitDetail.officer_name ? visitDetail.officer_name : 'Belum ditetapkan'"></dd>
                </div>
                <div>
                    <dt>Kontak Superadmin Mitra</dt>
                    <dd>
                        <span x-text="visitDetail && visitDetail.contact && visitDetail.contact.name ? visitDetail.contact.name : 'Belum ada nama kontak'"></span>
                        <span x-show="visitDetail && visitDetail.contact && visitDetail.contact.whatsapp" x-text="visitDetail && visitDetail.contact && visitDetail.contact.whatsapp ? ' · ' + visitDetail.contact.whatsapp : ''"></span>
                        <span x-show="visitDetail && visitDetail.contact && visitDetail.contact.email" x-text="visitDetail && visitDetail.contact && visitDetail.contact.email ? ' · ' + visitDetail.contact.email : ''"></span>
                    </dd>
                </div>
            </dl>

            <a
                x-show="visitDetail && visitDetail.maps_url"
                x-bind:href="visitDetail ? visitDetail.maps_url : null"
                class="po-detail-link"
                target="_blank"
                rel="noopener"
            >Buka arah di Google Maps ↗</a>
        </aside>
    </div>

    {{-- Pengingat pemeliharaan pusat --}}
    <section class="po-agenda" aria-labelledby="po-maintenance-heading">
        <div class="po-table-header">
            <div>
                <h2 id="po-maintenance-heading">Pengingat pemeliharaan</h2>
                <p class="po-table-note">Jadwal yang sudah diumumkan atau sedang berlangsung. Pengiriman kanal dikelola dari modul pusat.</p>
            </div>
            <a href="{{ $maintenanceUrl }}" class="po-text-action">Kelola jadwal <span aria-hidden="true">↗</span></a>
        </div>
        <div class="po-agenda-list">
            @if (! $dataAvailable('maintenance'))
                <p class="po-data-unavailable" role="status">{{ $dataStatus['maintenance']['detail'] ?? 'Jadwal pemeliharaan belum tersedia.' }}</p>
            @else
            @forelse ($maintenanceWindows as $maintenance)
                @php
                    $maintenanceStatus = $maintenance['status'] === 'active' ? 'Berlangsung' : 'Terjadwal';
                        $maintenanceAudience = $maintenance['target_scope'] === 'tenant'
                        ? ($maintenance['tenant_name'] ?? 'Mitra terpilih')
                        : 'Semua mitra';
                @endphp
                <article class="po-agenda-item">
                    <time datetime="{{ \Carbon\Carbon::parse($maintenance['starts_at'])->toIso8601String() }}">
                        {{ \Carbon\Carbon::parse($maintenance['starts_at'])->format('D, d M Y H:i') }}
                    </time>
                    <div class="po-agenda-info">
                        <strong>{{ $maintenance['title'] }}</strong>
                        <span>{{ $maintenance['service_label'] }} · {{ $maintenanceAudience }} · {{ $maintenanceStatus }}</span>
                    </div>
                </article>
            @empty
                <p class="po-empty-state">Belum ada jadwal pemeliharaan yang diumumkan.</p>
            @endforelse
            @endif
        </div>
    </section>

    {{-- Grafik historis platform --}}
    @php($metricHistory = $snapshot['metric_history'] ?? [])
    <section class="po-panel" aria-labelledby="po-metrics-heading">
        <div class="po-panel-heading">
            <div>
                <p class="po-overline">Telemetri platform</p>
                <h2 id="po-metrics-heading">Grafik penggunaan</h2>
                <p class="po-panel-description">Hanya sample yang benar-benar tersedia yang digambar. Rentang aktif: {{ $snapshot['metric_range'] ?? '24h' }}.</p>
            </div>
            <div class="flex gap-1" role="group" aria-label="Rentang grafik">
                @foreach (['24h' => '24 jam', '7d' => '7 hari', '30d' => '30 hari'] as $rangeKey => $rangeLabel)
                    <button type="button" wire:click="setMetricRange('{{ $rangeKey }}')" aria-pressed="{{ ($snapshot['metric_range'] ?? '24h') === $rangeKey ? 'true' : 'false' }}" class="po-filter-button {{ ($snapshot['metric_range'] ?? '24h') === $rangeKey ? 'is-active' : '' }}">{{ $rangeLabel }}</button>
                @endforeach
            </div>
        </div>
        <div class="po-ai-grid">
            @foreach (['site_visits_central' => 'Kunjungan situs pusat', 'site_visits_tenants' => 'Kunjungan seluruh situs tenant', 'application_requests' => 'Permintaan aplikasi', 'bandwidth' => 'Bandwidth'] as $metricKey => $metricLabel)
                @php($metric = $metricHistory[$metricKey] ?? ['status' => 'unknown', 'points' => [], 'detail' => 'Belum ada data.'])
                <article class="po-ai-card">
                    <h3>{{ $metricLabel }}</h3>
                    @if (($metric['status'] ?? 'unknown') === 'ok' && ! empty($metric['points']))
                        <svg viewBox="0 0 100 44" role="img" aria-label="{{ $metricLabel }} {{ $snapshot['metric_range'] ?? '24h' }}" class="mt-3 h-24 w-full text-blue-600">
                            <polyline points="{{ $metric['svg_points'] ?? '' }}" fill="none" stroke="currentColor" stroke-width="1.8" vector-effect="non-scaling-stroke" />
                        </svg>
                        <ol class="sr-only">
                            @foreach (($metric['points'] ?? []) as $point)
                                <li>{{ \Carbon\Carbon::parse($point['measured_at'])->format('d M Y H:i') }} WIB: {{ number_format((float) $point['value'], 2, ',', '.') }} {{ $metric['unit'] ?? '' }}</li>
                            @endforeach
                        </ol>
                        <div class="po-ai-status ok">{{ number_format((float) ($metric['max_value'] ?? 0), 2, ',', '.') }} {{ $metric['unit'] ?? '' }} puncak</div>
                        <small>{{ $metric['detail'] }} · Sumber: {{ $metric['source'] }}</small>
                    @else
                        <div class="po-ai-status unknown">Belum Ada Data</div>
                        <small>{{ $metric['detail'] ?? 'Belum ada sample pada rentang ini.' }}</small>
                    @endif
                </article>
            @endforeach
        </div>
    </section>

    {{-- Kondisi teknis --}}
    <section class="po-tech-health" aria-labelledby="po-tech-heading">
        <h2 id="po-tech-heading">Kondisi teknis</h2>
        <div class="po-tech-grid">
            @foreach (['app', 'cpu', 'ram', 'database', 'queue', 'storage_total', 'storage_per_tenant', 'online_accounts_5min'] as $key)
                @if (isset($serverHealth[$key]))
                    @php($item = $serverHealth[$key])
                    <article class="po-tech-card {{ $item['status'] === 'unknown' ? 'is-unknown' : '' }}">
                        <div class="po-tech-label">{{ $techLabels[$key] ?? ucfirst(str_replace('_', ' ', $key)) }}</div>
                        <div class="po-tech-status {{ $item['status'] }}">
                            @if ($item['status'] !== 'unknown' && isset($item['value']))
                                <span class="po-tech-value">{{ $item['value'] }} <small>{{ $item['unit'] ?? '' }}</small></span>
                            @elseif ($item['status'] === 'unknown')
                                <span class="po-tech-value">Belum ada data</span>
                            @else
                                <span class="po-tech-value">{{ $item['detail'] }}</span>
                            @endif
                        </div>
                        @if ($item['status'] === 'unknown' && ! empty($item['detail']))
                            <small class="po-tech-detail">{{ $item['detail'] }}</small>
                        @endif
                        @if ($key === 'queue' && ! empty($item['queues']))
                            <div class="po-tech-detail" aria-label="Rincian antrean">
                                @foreach ($item['queues'] as $queueItem)
                                    <span class="po-queue-line">{{ $queueItem['label'] }}: {{ $queueItem['detail'] }}</span>
                                @endforeach
                            </div>
                        @endif
                        <small class="po-tech-source">
                            Sumber: {{ $item['source'] }}
                            @if (($item['status'] ?? null) === 'stale')
                                · Belum diperbarui
                            @endif
                            @if (! empty($item['measured_at']))
                                · Diukur {{ \Illuminate\Support\Carbon::parse($item['measured_at'])->format('d M Y H:i:s') }}
                            @endif
                        </small>
                    </article>
                @endif
            @endforeach
        </div>
        <p class="po-tech-note">Metrik terukur diperbarui tiap menit oleh scheduler. Data tanpa collector tetap ditampilkan sebagai Belum ada data.</p>
    </section>

    {{-- AI dan gangguan --}}
    <section class="po-ai-health" aria-labelledby="po-ai-heading">
        <h2 id="po-ai-heading">AI dan gangguan</h2>
        <div class="po-ai-grid">
            <article class="po-ai-card">
                <h3>Kesehatan penyedia</h3>
                @if (isset($aiHealth['providers']))
                    @php($p = $aiHealth['providers'])
                    <div class="po-ai-status {{ $p['status'] }}">{{ $p['detail'] }}</div>
                    <small>Sumber: {{ $p['source'] }}</small>
                @endif
            </article>
            <article class="po-ai-card">
                <h3>Pemakaian AI per mitra</h3>
                @if (isset($aiHealth['tokens_per_tenant']))
                    @php($t = $aiHealth['tokens_per_tenant'])
                    <div class="po-ai-status {{ $t['status'] }}">{{ $t['detail'] }}</div>
                    <small>Sumber: {{ $t['source'] }}</small>
                    @if (isset($t['metadata']['central_tokens']) || isset($t['metadata']['independent_tokens']))
                        <small>AI pusat: {{ number_format((int) ($t['metadata']['central_tokens'] ?? 0), 0, ',', '.') }} token · AI mandiri: {{ number_format((int) ($t['metadata']['independent_tokens'] ?? 0), 0, ',', '.') }} token</small>
                        @if (($t['metadata']['unclassified_tokens'] ?? 0) > 0)
                            <small class="po-muted-note">Belum terklasifikasi: {{ number_format((int) $t['metadata']['unclassified_tokens'], 0, ',', '.') }} token</small>
                        @endif
                    @endif
                @endif
            </article>
            <article class="po-ai-card">
                <h3>Gangguan AI aktif</h3>
                @if (isset($aiHealth['active_incidents']))
                    @php($i = $aiHealth['active_incidents'])
                    <div class="po-ai-status {{ $i['status'] }}">{{ $i['detail'] }}</div>
                    <small>Sumber: {{ $i['source'] }}</small>
                @endif
            </article>
        </div>
    </section>

    {{-- Kesehatan layanan (existing) --}}
    <section class="po-panel po-health-panel" aria-labelledby="po-health-heading">
        <div class="po-panel-heading">
            <div>
                <p class="po-overline">Kesehatan layanan</p>
                <h2 id="po-health-heading">Kondisi operasional</h2>
                <p class="po-panel-description">Koneksi diperiksa langsung. Heartbeat yang hilang atau lebih lama dari 3 menit perlu ditinjau.</p>
            </div>
            <div class="po-panel-heading-actions">
                <span class="po-attention-pill {{ $attentionCount > 0 ? 'has-attention' : 'is-clear' }}">
                    <span class="po-indicator" aria-hidden="true"></span>
                    {{ $attentionCount > 0 ? $attentionCount.' perlu ditinjau' : 'Semua sinyal aktif' }}
                </span>
                <button type="button" wire:click="$refresh" wire:loading.attr="disabled" wire:target="$refresh" aria-label="Periksa ulang kondisi operasional platform" class="po-refresh-action">
                    <svg wire:loading wire:target="$refresh" aria-hidden="true" class="po-spinner" viewBox="0 0 20 20" fill="none"><path d="M16.7 8A7 7 0 0 0 4.4 5.2L3 6.5M3 3.5v3h3M3.3 12A7 7 0 0 0 15.6 14.8l1.4-1.3m0 3v-3h-3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <svg wire:loading.remove wire:target="$refresh" aria-hidden="true" viewBox="0 0 20 20" fill="none"><path d="M16.7 8A7 7 0 0 0 4.4 5.2L3 6.5M3 3.5v3h3M3.3 12A7 7 0 0 0 15.6 14.8l1.4-1.3m0 3v-3h-3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span wire:loading.remove wire:target="$refresh">Periksa ulang</span>
                    <span wire:loading wire:target="$refresh" aria-live="polite">Memeriksa…</span>
                </button>
            </div>
        </div>

        <div class="po-service-grid">
            @foreach ($serviceRows as $service)
                @php($state = $serviceStatus($service['status']))
                <article class="po-service-card {{ $state['class'] }}">
                    <div class="po-service-heading">
                        <span class="po-service-dot" aria-hidden="true"></span>
                        <h3>{{ $service['label'] }}</h3>
                    </div>
                    <span class="po-service-status">{{ $state['label'] }}</span>
                    <p>{{ $service['detail'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <div class="po-dashboard-columns">
        <section class="po-panel po-tenants-panel" aria-labelledby="po-tenants-heading">
            <div class="po-panel-heading compact">
                <div>
                <p class="po-overline">Jaringan mitra</p>
                    <h2 id="po-tenants-heading">Mitra terdaftar</h2>
                    <p class="po-panel-description">Status layanan mengikuti pengaturan setiap lembaga.</p>
                </div>
                <a href="{{ $tenantsUrl }}" class="po-text-action">Lihat daftar <span aria-hidden="true">↗</span></a>
            </div>

            @if ($tenantSummary['available'])
                <div class="po-tenant-bar" role="img" aria-label="{{ number_format($tenantSummary['enabled'], 0, ',', '.') }} mitra aktif dan {{ number_format($tenantSummary['disabled'], 0, ',', '.') }} nonaktif">
                    <span class="is-active" style="width: {{ $enabledPercent }}%"></span>
                    <span class="is-inactive" style="width: {{ 100 - $enabledPercent }}%"></span>
                </div>
                <dl class="po-tenant-breakdown">
                    <div>
                        <dt><span class="po-legend-dot is-active" aria-hidden="true"></span>Aktif</dt>
                        <dd>{{ number_format($tenantSummary['enabled'], 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt><span class="po-legend-dot is-inactive" aria-hidden="true"></span>Nonaktif</dt>
                        <dd>{{ number_format($tenantSummary['disabled'], 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt>Total</dt>
                        <dd>{{ number_format($tenantSummary['total'], 0, ',', '.') }}</dd>
                    </div>
                </dl>
            @else
                <div class="po-empty-state" role="status">Ringkasan belum tersedia. Buka daftar mitra untuk memeriksa koneksi data.</div>
            @endif
        </section>

        <section class="po-panel po-support-panel" aria-labelledby="po-support-heading">
            <div class="po-panel-heading compact">
                <div>
                <p class="po-overline">Bantuan mitra</p>
                    <h2 id="po-support-heading">Dukungan</h2>
                </div>
                <a href="{{ $supportUrl }}" class="po-text-action">Buka meja dukungan <span aria-hidden="true">↗</span></a>
            </div>
            @if ($supportSummary['available'])
                <p class="po-support-count">{{ number_format($supportSummary['open'], 0, ',', '.') }} <span>kasus menunggu tindak lanjut</span></p>
                <p class="po-support-note">{{ number_format($supportSummary['urgent'], 0, ',', '.') }} kasus berdampak tinggi atau mendesak.</p>
            @else
                <div class="po-empty-state" role="status">Data dukungan belum tersedia. Periksa migrasi komunikasi platform.</div>
            @endif
        </section>

        <section class="po-panel po-support-panel" aria-labelledby="po-chat-heading">
            <div class="po-panel-heading compact">
                <div>
                <p class="po-overline">Customer Service pusat</p>
                    <h2 id="po-chat-heading">Antrean Live Chat</h2>
                </div>
                <a href="{{ $chatUrl }}" class="po-text-action">Buka inbox <span aria-hidden="true">↗</span></a>
            </div>
            @if ($chatSummary['available'])
                <p class="po-support-count">{{ number_format((int) $chatSummary['handoff_count'], 0, ',', '.') }} <span>chat menunggu petugas</span></p>
                @if ($chatSummary['oldest_handoff_at'])
                    <p class="po-support-note">Menunggu sejak {{ \Carbon\Carbon::parse($chatSummary['oldest_handoff_at'])->format('d M Y H:i') }} WIB (durasi antrean {{ $waitLabel }}). Ini informasi antrean, bukan penetapan SLA.</p>
                @else
                    <p class="po-support-note">Belum ada chat yang menunggu petugas.</p>
                @endif
            @else
                <div class="po-empty-state" role="status">Data Live Chat belum tersedia. Periksa migrasi pusat.</div>
            @endif
        </section>
    </div>

    <section class="po-quick-work" aria-labelledby="po-quick-heading">
        <div class="po-quick-heading">
            <div>
                <p class="po-overline">Lanjutkan pekerjaan</p>
                <h2 id="po-quick-heading">Tindakan cepat</h2>
            </div>
            <p class="po-panel-description">Pintasan untuk tugas platform yang sering dilakukan.</p>
        </div>

        <nav class="po-action-grid" aria-label="Tindakan cepat platform">
            <a href="{{ $leadStatusUrls['new'] }}" class="po-action-card">
                <span class="po-action-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 20V9l8-5 8 5v11M2.5 20.5h19M9 20v-5h6v5M8 10h.01M16 10h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                <span class="po-action-copy"><strong>Periksa pendaftaran baru</strong><small>Lihat lembaga yang menunggu pemeriksaan</small></span>
                <span class="po-action-arrow" aria-hidden="true">↗</span>
            </a>
            <a href="{{ $broadcastUrl }}" class="po-action-card">
                <span class="po-action-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 10v4a2 2 0 0 0 2 2h2l8 4V4l-8 4H6a2 2 0 0 0-2 2ZM8 16l1.5 4M18 9a4 4 0 0 1 0 6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                <span class="po-action-copy"><strong>Kirim pesan broadcast</strong><small>Informasi untuk mitra terpilih</small></span>
                <span class="po-action-arrow" aria-hidden="true">↗</span>
            </a>
            <a href="{{ $blogUrl }}" class="po-action-card">
                <span class="po-action-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M5 4.5A2.5 2.5 0 0 1 7.5 2H20v17.5A2.5 2.5 0 0 0 17.5 17H5V4.5Z" stroke="currentColor" stroke-width="1.7"/><path d="M5 17h12.5A2.5 2.5 0 0 1 20 19.5V22H7.5A2.5 2.5 0 0 1 5 19.5V17ZM9 7h7M9 10.5h5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                <span class="po-action-copy"><strong>Kelola Blog Pusat</strong><small>Tulis, jadwalkan, dan terbitkan artikel</small></span>
                <span class="po-action-arrow" aria-hidden="true">↗</span>
            </a>
            <a href="{{ $supportUrl }}" class="po-action-card">
                <span class="po-action-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8a2.5 2.5 0 0 1-2.5 2.5H11l-5 4v-4.3A2.5 2.5 0 0 1 4 13.5v-8Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M8 8h8M8 11.5h5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span>
                <span class="po-action-copy"><strong>Tindak lanjuti bantuan</strong><small>Kasus dan komunikasi tenant</small></span>
                <span class="po-action-arrow" aria-hidden="true">↗</span>
            </a>
        </nav>
    </section>
</div>
