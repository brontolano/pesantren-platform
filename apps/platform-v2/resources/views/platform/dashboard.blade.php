@extends('layouts.app')
@section('title', 'Ringkasan Platform')

@section('content')
@if($supportOnly)
<x-pesantren-ui::page-header title="Ruang dukungan" description="Cari pesantren dan bantu admin memulihkan akses akun dengan aman." />
<x-pesantren-ui::card aria-labelledby="support-start-title">
    <x-slot:header><div><h2 id="support-start-title">Mulai dari pesantren</h2><p class="field-hint">Pilih satu pesantren untuk melihat akun adminnya. Data santri dan isi ruang kerja tidak ditampilkan.</p></div></x-slot:header>
    <a class="pu-button pu-button--primary" href="{{ route('platform.support.organizations') }}"><x-pesantren-ui::icon name="search" size="sm" />Cari akun admin pesantren</a>
</x-pesantren-ui::card>
@else
<p class="dashboard-mobile-greeting">Assalamu’alaikum 👋 <strong>Superadmin</strong></p>

<x-pesantren-ui::page-header title="Ringkasan Platform" description="Gambaran pengelolaan Pesantren.online di seluruh pesantren.">
    <x-slot:actions>
        @if(auth('platform')->user()->hasPlatformPermission('organizations.manage'))<a class="pu-button pu-button--primary" href="{{ route('platform.organizations.index') }}#add-pesantren"><x-pesantren-ui::icon name="plus" size="sm" />Tambah pesantren</a>@endif
    </x-slot:actions>
</x-pesantren-ui::page-header>

<section class="dashboard-metrics" aria-label="Ringkasan platform">
    <x-pesantren-ui::metric-card class="dashboard-metric dashboard-metric--green" label="Pesantren" :value="number_format($counts['pesantren'], 0, ',', '.')" hint="Terdaftar di platform" icon="mosque" />
    <x-pesantren-ui::metric-card class="dashboard-metric dashboard-metric--mint" label="Akun operator" :value="number_format($counts['operators'], 0, ',', '.')" hint="Akun pusat yang aktif" icon="users" />
    <x-pesantren-ui::metric-card class="dashboard-metric dashboard-metric--gold" label="Layanan" :value="number_format($counts['services'], 0, ',', '.')" hint="Tersedia dan siap dikelola" icon="layers" />
</section>

@if($canViewOrganizations || $canViewSupportTickets)
<section class="dashboard-followup" aria-labelledby="followup-title">
    <div class="dashboard-section-heading">
        <div>
            <h2 id="followup-title">Perlu tindak lanjut</h2>
            <p class="field-hint">Status berasal dari catatan platform, bukan pemantauan langsung isi pesantren.</p>
        </div>
    </div>
    @if($canViewOrganizations)
    <div class="dashboard-followup__grid">
        <x-pesantren-ui::card class="dashboard-followup-card" aria-labelledby="draft-setup-title">
            <div class="dashboard-followup-card__content">
                <div>
                    <h3 id="draft-setup-title">Draf penyiapan</h3>
                    <p class="field-hint">Draf pesantren yang dapat dilanjutkan dari daftar.</p>
                </div>
                <strong class="dashboard-followup-card__count">{{ number_format($followUpCounts['draft_setup'], 0, ',', '.') }}</strong>
            </div>
            @if($followUpCounts['draft_setup'] > 0)
                <a class="dashboard-followup-card__link" href="{{ route('platform.organizations.index', ['setup_state' => 'draft']) }}">Lanjutkan penyiapan <span aria-hidden="true">→</span></a>
            @else
                <p class="field-hint">Tidak ada draf penyiapan yang tertunda.</p>
            @endif
        </x-pesantren-ui::card>

        <x-pesantren-ui::card class="dashboard-followup-card" aria-labelledby="pending-setup-title">
            <div class="dashboard-followup-card__content">
                <div>
                    <h3 id="pending-setup-title">Menunggu penyiapan</h3>
                    <p class="field-hint">Permintaan penyiapan yang belum mulai diproses.</p>
                </div>
                <strong class="dashboard-followup-card__count">{{ number_format($followUpCounts['pending_setup'], 0, ',', '.') }}</strong>
            </div>
            @if($followUpCounts['pending_setup'] > 0)
                <a class="dashboard-followup-card__link" href="{{ route('platform.organizations.index', ['setup_state' => 'pending']) }}">Tinjau antrean <span aria-hidden="true">→</span></a>
            @else
                <p class="field-hint">Tidak ada penyiapan yang menunggu.</p>
            @endif
        </x-pesantren-ui::card>

        <x-pesantren-ui::card class="dashboard-followup-card" aria-labelledby="running-setup-title">
            <div class="dashboard-followup-card__content">
                <div>
                    <h3 id="running-setup-title">Penyiapan berlangsung</h3>
                    <p class="field-hint">Pesantren yang sedang melalui proses penyiapan.</p>
                </div>
                <strong class="dashboard-followup-card__count">{{ number_format($followUpCounts['running_setup'], 0, ',', '.') }}</strong>
            </div>
            @if($followUpCounts['running_setup'] > 0)
                <a class="dashboard-followup-card__link" href="{{ route('platform.organizations.index', ['setup_state' => 'running']) }}">Lihat proses <span aria-hidden="true">→</span></a>
            @else
                <p class="field-hint">Tidak ada penyiapan yang sedang berlangsung.</p>
            @endif
        </x-pesantren-ui::card>

        <x-pesantren-ui::card class="dashboard-followup-card" aria-labelledby="failed-setup-title">
            <div class="dashboard-followup-card__content">
                <div>
                    <h3 id="failed-setup-title">Penyiapan perlu ditinjau</h3>
                    <p class="field-hint">Pesantren yang proses penyiapannya berstatus gagal.</p>
                </div>
                <strong class="dashboard-followup-card__count">{{ number_format($followUpCounts['failed_setup'], 0, ',', '.') }}</strong>
            </div>
            @if($followUpCounts['failed_setup'] > 0)
                <a class="dashboard-followup-card__link" href="{{ route('platform.organizations.index', ['setup_state' => 'failed']) }}">Tinjau penyiapan gagal <span aria-hidden="true">→</span></a>
            @else
                <p class="field-hint">Tidak ada penyiapan gagal yang perlu ditinjau.</p>
            @endif
        </x-pesantren-ui::card>

        <x-pesantren-ui::card class="dashboard-followup-card" aria-labelledby="suspended-service-title">
            <div class="dashboard-followup-card__content">
                <div>
                    <h3 id="suspended-service-title">Layanan ditangguhkan</h3>
                    <p class="field-hint">Periksa alasan dan tindak lanjut yang sudah disepakati.</p>
                </div>
                <strong class="dashboard-followup-card__count">{{ number_format($followUpCounts['suspended_service'], 0, ',', '.') }}</strong>
            </div>
            @if($followUpCounts['suspended_service'] > 0)
                <a class="dashboard-followup-card__link" href="{{ route('platform.organizations.index', ['service_state' => 'suspended']) }}">Tinjau layanan <span aria-hidden="true">→</span></a>
            @else
                <p class="field-hint">Tidak ada layanan yang ditangguhkan.</p>
            @endif
        </x-pesantren-ui::card>

        <x-pesantren-ui::card class="dashboard-followup-card" aria-labelledby="unverified-domains-title">
            <div class="dashboard-followup-card__content">
                <div>
                    <h3 id="unverified-domains-title">Domain belum diverifikasi</h3>
                    <p class="field-hint">Domain kanonis yang tercatat tanpa verifikasi.</p>
                </div>
                <strong class="dashboard-followup-card__count">{{ number_format($followUpCounts['unverified_domains'], 0, ',', '.') }}</strong>
            </div>
            @if($followUpCounts['unverified_domains'] > 0)
                <a class="dashboard-followup-card__link" href="{{ route('platform.organizations.index', ['domain_status' => 'unverified']) }}">Tinjau domain <span aria-hidden="true">→</span></a>
            @else
                <p class="field-hint">Tidak ada domain kanonis yang menunggu verifikasi.</p>
            @endif
        </x-pesantren-ui::card>
    </div>
    @endif
    @if($canViewSupportTickets)
        <div class="dashboard-followup__grid dashboard-followup__grid--support">
            <x-pesantren-ui::card class="dashboard-followup-card" aria-labelledby="open-support-tickets-title">
                <div class="dashboard-followup-card__content">
                    <div>
                        <h3 id="open-support-tickets-title">Tiket dukungan belum selesai</h3>
                        <p class="field-hint">Jumlah tiket yang belum berstatus selesai atau ditutup.</p>
                    </div>
                    <strong class="dashboard-followup-card__count">{{ number_format($openSupportTicketCount, 0, ',', '.') }}</strong>
                </div>
                @if($openSupportTicketCount > 0)
                    <a class="dashboard-followup-card__link" href="{{ route('platform.support.tickets.index', ['status' => 'active']) }}">Buka antrean tiket <span aria-hidden="true">→</span></a>
                @else
                    <p class="field-hint">Tidak ada tiket yang belum selesai.</p>
                @endif
            </x-pesantren-ui::card>
        </div>
    @endif
</section>
@endif

@if($canViewOrganizations)
<section class="dashboard-followup" aria-labelledby="website-health-title">
    <div class="dashboard-section-heading"><div><h2 id="website-health-title">Kesehatan situs pesantren</h2><p class="field-hint">Pemeriksaan HTTPS berkala untuk domain publik terverifikasi pada layanan aktif.</p></div><a class="dashboard-view-all" href="{{ route('platform.organizations.index') }}">Kelola domain</a></div>
    <div class="dashboard-followup__grid dashboard-followup__grid--health">
        @foreach(['healthy'=>['Sehat','Merespons normal'],'degraded'=>['Perlu ditinjau','Situs mengalihkan pengunjung'],'failed'=>['Bermasalah','HTTPS atau respons situs gagal'],'not_checked'=>['Belum diperiksa','Pemeriksaan berkala belum tercatat']] as $state=>$copy)
            <x-pesantren-ui::card class="dashboard-followup-card" aria-labelledby="website-health-{{ $state }}">
                <div class="dashboard-followup-card__content"><div><h3 id="website-health-{{ $state }}">{{ $copy[0] }}</h3><p class="field-hint">{{ $copy[1] }}</p></div><strong class="dashboard-followup-card__count">{{ number_format($websiteHealthCounts[$state], 0, ',', '.') }}</strong></div>
                <a class="dashboard-followup-card__link" href="{{ route('platform.organizations.index', ['website_health' => $state]) }}">Lihat domain <span aria-hidden="true">→</span></a>
            </x-pesantren-ui::card>
        @endforeach
    </div>
</section>
@endif

<div class="dashboard-insights">
    <x-pesantren-ui::card class="dashboard-trend" aria-labelledby="trend-title">
        <x-slot:header>
            <div class="dashboard-section-heading">
                <div>
                    <h2 id="trend-title">Tren Aktivitas Platform</h2>
                    <p class="field-hint">Jumlah perubahan yang tercatat setiap hari.</p>
                </div>
                <form method="get" action="{{ route('platform.dashboard') }}" class="dashboard-range-form">
                    <label class="pu-sr-only" for="activity-range">Rentang aktivitas</label>
                    <select class="pu-input" id="activity-range" name="range" onchange="this.form.submit()">
                        <option value="7" @selected($range === 7)>7 hari terakhir</option>
                        <option value="30" @selected($range === 30)>30 hari terakhir</option>
                        <option value="90" @selected($range === 90)>90 hari terakhir</option>
                    </select>
                </form>
            </div>
        </x-slot:header>

        <div class="dashboard-trend__summary"><strong>{{ number_format($activityTotal, 0, ',', '.') }}</strong><span>aktivitas tercatat</span></div>
        @if($activityTotal > 0)
            <figure class="dashboard-chart" aria-labelledby="trend-title">
                <svg class="dashboard-chart__plot" viewBox="0 0 100 90" preserveAspectRatio="none" role="img" aria-label="Grafik aktivitas audit harian selama {{ $range }} hari">
                    <defs>
                        <linearGradient id="activity-fill" x1="0" x2="0" y1="0" y2="1">
                            <stop offset="0%" stop-color="var(--po-brand)" stop-opacity=".2" />
                            <stop offset="100%" stop-color="var(--po-brand)" stop-opacity=".01" />
                        </linearGradient>
                    </defs>
                    <line x1="0" y1="12" x2="100" y2="12" />
                    <line x1="0" y1="32" x2="100" y2="32" />
                    <line x1="0" y1="52" x2="100" y2="52" />
                    <line x1="0" y1="76" x2="100" y2="76" />
                    <polygon class="dashboard-chart__area" points="{{ $chartAreaPoints }}" />
                    <polyline class="dashboard-chart__line" points="{{ $chartPoints }}" />
                </svg>
                <figcaption class="dashboard-chart__labels">
                    @foreach($chartMarks as $mark)<span style="inset-inline-start: {{ $mark['position'] }}%">{{ $mark['label'] }}</span>@endforeach
                </figcaption>
            </figure>
        @else
            <div class="dashboard-chart-empty"><span class="dashboard-chart-empty__icon"><x-pesantren-ui::icon name="activity" /></span><strong>Belum ada aktivitas pada rentang ini</strong><span>Perubahan platform akan muncul setelah tercatat.</span></div>
        @endif
    </x-pesantren-ui::card>

    @if(auth('platform')->user()->hasPlatformPermission('activity.view'))<x-pesantren-ui::card class="dashboard-activity" aria-labelledby="activity-title">
        <x-slot:header>
            <div class="dashboard-section-heading">
                <div><h2 id="activity-title">Aktivitas Terbaru</h2><p class="field-hint">Catatan perubahan di ruang superadmin.</p></div>
                <a class="dashboard-view-all" href="{{ route('platform.activity') }}">Lihat semua</a>
            </div>
        </x-slot:header>

        @if($recentActivities->isNotEmpty())
            <ul class="dashboard-activity-list">
                @foreach($recentActivities as $activity)
                    <li class="dashboard-activity-item">
                        <span class="dashboard-activity-item__icon"><x-pesantren-ui::icon name="activity" size="sm" /></span>
                        <span class="dashboard-activity-item__copy"><strong>{{ $activity['title'] }}</strong><span>{{ $activity['organization'] }} · {{ $activity['actor'] }}</span></span>
                        <time class="dashboard-activity-item__time">{{ $activity['time'] }}</time>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="dashboard-activity-empty"><strong>Belum ada aktivitas terbaru</strong><span>Catatan akan tampil di sini setelah ada perubahan platform.</span></div>
        @endif
    </x-pesantren-ui::card>@endif
</div>

<section class="dashboard-quick-actions" aria-labelledby="quick-actions-title">
    <div class="dashboard-quick-actions__heading"><div><h2 id="quick-actions-title">Aksi Cepat</h2><p class="field-hint">Pintasan untuk tugas yang sering dilakukan.</p></div></div>
    <div class="dashboard-quick-actions__grid">
        @if(auth('platform')->user()->hasPlatformPermission('organizations.manage'))<a class="dashboard-quick-action dashboard-quick-action--primary" href="{{ route('platform.organizations.index') }}#add-pesantren"><span><x-pesantren-ui::icon name="plus" /></span><strong>Tambah Pesantren</strong></a>@endif
        @if(auth('platform')->user()->hasPlatformPermission('operators.view'))<a class="dashboard-quick-action" href="{{ route('platform.accounts') }}"><span><x-pesantren-ui::icon name="users" /></span><strong>Lihat Akun Operator</strong></a>@endif
        @if(auth('platform')->user()->hasPlatformPermission('modules.view'))<a class="dashboard-quick-action" href="{{ route('platform.modules') }}"><span><x-pesantren-ui::icon name="layers" /></span><strong>Kelola Layanan</strong></a>@endif
    </div>
</section>
@endif
@endsection

