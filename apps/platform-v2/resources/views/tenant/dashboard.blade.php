@extends('layouts.app')
@section('title','Beranda organisasi')
@section('panelType','tenant')
@section('content')
<div class="demo-banner"><strong>Ruang kerja organisasi.</strong> Informasi di bawah hanya berasal dari {{ $organization->name }}.</div>
<x-pesantren-ui::page-header title="Selamat datang, {{ $admin->name }}" description="Pantau domain, status layanan, kesehatan teknis, dan aktivitas situs lembaga Anda." />
<section class="tenant-overview" aria-label="Ringkasan layanan">
    <article class="tenant-overview-card"><span class="tenant-overview-card__icon"><x-pesantren-ui::icon name="building" /></span><div><span class="tenant-overview-card__label">Lembaga</span><strong>{{ $organization->name }}</strong><span class="tenant-overview-card__hint">{{ ucfirst(str_replace('_',' ',$organization->organization_type)) }}</span></div></article>
    <article class="tenant-overview-card"><span class="tenant-overview-card__icon tenant-overview-card__icon--status"><x-pesantren-ui::icon name="activity" /></span><div><span class="tenant-overview-card__label">Status layanan</span><strong>{{ ['active'=>'Aktif','inactive'=>'Nonaktif','suspended'=>'Ditangguhkan'][$organization->service_state] ?? 'Belum diketahui' }}</strong><span class="tenant-overview-card__hint">Status operasional ruang lembaga</span></div></article>
    <article class="tenant-overview-card"><span class="tenant-overview-card__icon tenant-overview-card__icon--health"><x-pesantren-ui::icon name="shield-check" /></span><div><span class="tenant-overview-card__label">Kesehatan ruang kerja</span><strong>@if(! $healthIsFresh) Belum diperiksa @elseif($latestHealthCheck->state === 'healthy') Sehat @else Perlu ditinjau @endif</strong><span class="tenant-overview-card__hint">Koneksi database tenant · @if($healthIsFresh)Diperiksa {{ $latestHealthCheck->checked_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}@else Belum ada pemeriksaan baru dalam 24 jam terakhir @endif</span></div></article>
</section>

<div class="tenant-dashboard-grid">
    <x-pesantren-ui::card aria-labelledby="tenant-domains-title">
        <x-slot:header><div class="tenant-panel-heading"><div><h2 id="tenant-domains-title">Domain lembaga</h2><p class="field-hint">Alamat yang terdaftar untuk ruang kerja dan situs publik.</p></div><a class="pu-button pu-button--secondary pu-button--sm" href="{{ route('tenant.support-tickets.index', ['category' => 'domain']) }}">Ajukan perubahan domain</a></div></x-slot:header>
        @if($domains->isNotEmpty())
            <ul class="tenant-domain-list">
                @foreach($domains as $domain)
                    <li><span class="tenant-domain-list__icon"><x-pesantren-ui::icon name="globe" /></span><span class="tenant-domain-list__copy"><strong>{{ $domain->domain }}</strong><span>{{ $domain->purpose === 'login' ? ($domain->is_canonical ? 'Domain login utama' : 'Domain login') : 'Situs publik' }}</span>
                        @if($domain->purpose === 'public')
                            @php($siteCheck = $domain->latestWebsiteCheck)
                            <span class="tenant-domain-list__health">Kesehatan situs · {{ ! $domain->verified_at ? 'Belum terverifikasi' : (['healthy' => 'Sehat', 'degraded' => 'Dialihkan', 'failed' => 'Bermasalah'][$siteCheck?->state ?? ''] ?? 'Belum diperiksa') }}</span>
                            @if($siteCheck)<small>Terakhir diperiksa {{ $siteCheck->checked_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}</small>@endif
                        @endif
                    </span></span><x-pesantren-ui::badge :tone="$domain->verified_at ? 'success' : 'warning'">{{ $domain->verified_at ? 'Terverifikasi' : 'Menunggu verifikasi' }}</x-pesantren-ui::badge></li>
                @endforeach
            </ul>
        @else
            <x-pesantren-ui::status title="Domain belum tercatat" tone="info">Hubungi tim Pesantren.online untuk menambahkan atau memeriksa domain lembaga.</x-pesantren-ui::status>
        @endif
    </x-pesantren-ui::card>

    <x-pesantren-ui::card aria-labelledby="tenant-system-events-title">
        <x-slot:header><div class="tenant-panel-heading"><div><h2 id="tenant-system-events-title">Aktivitas sistem dan situs</h2><p class="field-hint">Ringkasan aktivitas aman. Rincian teknis dan data pribadi tidak ditampilkan.</p></div><x-pesantren-ui::badge tone="neutral">Terbaru</x-pesantren-ui::badge></div></x-slot:header>
        @if($systemEvents->isNotEmpty())
            <ul class="tenant-system-event-list">
                @foreach($systemEvents as $event)
                    <li><span class="tenant-system-event-list__marker"><x-pesantren-ui::icon name="check-circle" size="sm" /></span><span><strong>{{ $event['label'] }}</strong><time>{{ $event['at']->timezone(config('app.timezone'))->format('d M Y, H:i') }}</time></span></li>
                @endforeach
            </ul>
        @else
            <div class="tenant-empty-activity"><span class="tenant-empty-activity__icon"><x-pesantren-ui::icon name="activity" /></span><strong>Belum ada aktivitas tercatat</strong><span>Perubahan domain dan layanan akan muncul setelah tercatat.</span></div>
        @endif
    </x-pesantren-ui::card>
</div>

<section class="card panel" id="modul"><div class="panel-head"><h2>Modul Anda</h2><a class="pu-button pu-button--secondary pu-button--sm" href="{{ route('tenant.modules.catalog') }}">Lihat katalog dan prasyarat</a></div>
    @if($modules->isNotEmpty())
        <ul class="tenant-module-list">@foreach($modules as $module)<li><div><strong>{{ $module->name }}</strong><p>{{ $module->description }}</p></div><a class="pu-button pu-button--secondary pu-button--sm" href="{{ route('tenant.modules.show',$module->key) }}">Buka modul</a></li>@endforeach</ul>
    @else
        <p>Belum ada modul yang diaktifkan untuk organisasi Anda. Hubungi operator platform jika Anda memerlukan layanan tambahan.</p>
    @endif
    <div class="notice notice-info" role="status">PPDB, Kesantrian, Keuangan, dan Portal Orang Tua belum tersedia pada tahap fondasi ini.</div>
</section>
@endsection
