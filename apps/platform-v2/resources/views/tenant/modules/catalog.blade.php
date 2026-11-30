@extends('layouts.app')
@section('title', 'Katalog modul')
@section('panelType', 'tenant')
@section('content')
<x-pesantren-ui::page-header title="Katalog modul" description="Tinjau fungsi, pengguna utama, prasyarat, dan status sebelum mengajukan aktivasi." />

<section class="cards" aria-label="Kesiapan modul untuk organisasi">
    @forelse($modules as $module)
        @php($enabled = $module->entitlements->isNotEmpty())
        @php($isReady = $module->available && $module->implemented)
        @php($canRequestActivation = $isReady && $organization->setup_state === 'ready' && ! $enabled)
        @php($status = $enabled && $isReady ? 'Aktif' : (! $module->implemented ? 'Belum didukung' : (! $module->available ? 'Belum dibuka platform' : ($organization->setup_state !== 'ready' ? 'Menunggu penyiapan' : 'Perlu aktivasi'))))
        <article class="card panel">
            <div class="panel-head"><h2>{{ $module->name }}</h2><span class="status {{ $enabled && $isReady ? 'status-green' : 'status-yellow' }}">{{ $status }}</span></div>
            <p>{{ $module->description }}</p>
            <p><strong>Pengguna utama:</strong> {{ $module->primary_users ?: 'Belum ditentukan' }}</p>
            <div class="field-hint"><strong>Prasyarat:</strong>
                @if($module->prerequisites)
                    <ul>@foreach($module->prerequisites as $prerequisite)<li>{{ $prerequisite }}</li>@endforeach</ul>
                @else
                    <span>Belum ditentukan.</span>
                @endif
            </div>

            @if($enabled && $isReady)
                <a class="pu-button pu-button--secondary pu-button--sm" href="{{ route('tenant.modules.show', $module->key) }}">Buka modul</a>
            @elseif($canRequestActivation)
                <a class="pu-button pu-button--primary pu-button--sm" href="{{ route('tenant.support-tickets.index', ['module' => $module->key]) }}">Ajukan aktivasi</a>
                <p class="field-hint">Permintaan ditinjau tim platform. Modul tidak langsung aktif setelah tiket dikirim.</p>
            @elseif($isReady && $organization->setup_state !== 'ready')
                <p class="field-hint">Selesaikan penyiapan tenant sebelum meminta aktivasi.</p>
            @else
                <a class="pu-button pu-button--secondary pu-button--sm" href="{{ route('tenant.support-tickets.index', ['module' => $module->key]) }}">Tanyakan kesiapan modul</a>
                <p class="field-hint">Permintaan informasi tidak mengaktifkan modul yang belum didukung atau belum dibuka platform.</p>
            @endif
        </article>
    @empty
        <x-pesantren-ui::empty-state title="Katalog modul belum tersedia" description="Hubungi tim platform jika Anda membutuhkan informasi tentang layanan." icon="layers" />
    @endforelse
</section>
@endsection
