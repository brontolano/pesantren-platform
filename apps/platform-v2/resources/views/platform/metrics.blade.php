@extends('layouts.app')
@section('title', 'Metrik SaaS')

@section('content')
<x-pesantren-ui::page-header title="Metrik SaaS" description="Ringkasan operasional dari registri pusat dan log audit 30 hari terakhir." />

<section class="dashboard-metrics" aria-label="Metrik platform">
    <x-pesantren-ui::metric-card label="Pesantren terdaftar" :value="number_format($metrics['organizations'], 0, ',', '.')" description="Semua organisasi di registri pusat" icon="mosque" tone="green" />
    <x-pesantren-ui::metric-card label="Layanan aktif" :value="number_format($metrics['active_organizations'], 0, ',', '.')" description="Status layanan platform" icon="check-circle" tone="mint" />
    <x-pesantren-ui::metric-card label="Penyiapan berjalan" :value="number_format($metrics['pending_setup'], 0, ',', '.')" description="Menunggu atau sedang disiapkan" icon="activity" tone="gold" />
    <x-pesantren-ui::metric-card label="Perlu ditinjau" :value="number_format($metrics['failed_setup'], 0, ',', '.')" description="Penyiapan berstatus gagal" icon="settings" tone="gold" />
    <x-pesantren-ui::metric-card label="Donasi terkonfirmasi · 30 hari" :value="'Rp'.number_format($metrics['donations_30d'], 0, ',', '.')" description="Diperiksa manual oleh operator" icon="receipt" tone="mint" />
    <x-pesantren-ui::metric-card label="Permintaan donasi terbuka" :value="number_format($metrics['donations_waiting'], 0, ',', '.')" description="Tidak memengaruhi layanan pesantren" icon="heart" tone="gold" />
</section>

<div class="dashboard-insights">
    <x-pesantren-ui::card class="dashboard-trend" aria-labelledby="metrics-audit-title">
        <x-slot:header><div><h2 id="metrics-audit-title">Aktivitas operator</h2><p class="field-hint">Jumlah event audit pusat selama 30 hari.</p></div></x-slot:header>
        <p class="dashboard-trend__summary"><strong>{{ number_format($auditTotal, 0, ',', '.') }}</strong><span>event tercatat</span></p>
        @if($auditTotal > 0)
            @php($maximum = max(1, ...array_column($activitySeries, 'total')))
            <div class="metrics-bar-list" role="img" aria-label="Grafik jumlah event audit harian">
                @foreach($activitySeries as $point)
                    <span title="{{ $point['label'] }}: {{ $point['total'] }}" style="--bar-height: {{ max(2, round($point['total'] / $maximum * 100)) }}%"></span>
                @endforeach
            </div>
            <div class="dashboard-chart__labels"><span>30 hari lalu</span><span>Hari ini</span></div>
        @else
            <x-pesantren-ui::empty-state title="Belum ada aktivitas tercatat" description="Aktivitas operator akan muncul setelah perubahan pertama dicatat." icon="activity" />
        @endif
    </x-pesantren-ui::card>

    <x-pesantren-ui::card aria-labelledby="metrics-availability-title">
        <x-slot:header><div><h2 id="metrics-availability-title">Sumber metrik</h2><p class="field-hint">Angka yang belum dikumpulkan tetap ditandai.</p></div></x-slot:header>
        <dl class="configuration-facts">
            <div><dt>Operator aktif</dt><dd>{{ number_format($metrics['operators'], 0, ',', '.') }}</dd></div>
            <div><dt>Layanan siap</dt><dd>{{ number_format($metrics['available_modules'], 0, ',', '.') }}</dd></div>
            <div><dt>Pesantren ditangguhkan</dt><dd>{{ number_format($metrics['suspended_organizations'], 0, ',', '.') }}</dd></div>
            <div><dt>Pemakaian fitur tenant</dt><dd>Belum dikumpulkan</dd></div>
            <div><dt>Performa aplikasi runtime</dt><dd>Belum terhubung</dd></div>
            <div><dt>Pendapatan billing</dt><dd>Belum terhubung</dd></div>
            <div><dt>Sumber angka donasi</dt><dd>Konfirmasi transfer manual</dd></div>
        </dl>
    </x-pesantren-ui::card>
</div>
@endsection
