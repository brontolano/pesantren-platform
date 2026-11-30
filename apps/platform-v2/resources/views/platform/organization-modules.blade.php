@extends('layouts.app')

@section('title', 'Modul organisasi')

@section('content')
    <x-pesantren-ui::page-header title="Modul organisasi" description="Atur akses modul untuk {{ $organization->name }}." />
    <p class="field-hint"><a href="{{ route('platform.organizations.index') }}">Kembali ke organisasi</a> · {{ $organization->canonical_domain }}</p>
    @if(! $canManage)
        <x-pesantren-ui::status title="Akses hanya lihat" tone="info">Perubahan modul organisasi hanya tersedia bagi tim berwenang.</x-pesantren-ui::status>
    @endif
    @if($organization->setup_state !== 'ready')
        <x-pesantren-ui::status title="Tenant belum siap" tone="warning">Selesaikan penyiapan tenant sebelum mengubah akses modul.</x-pesantren-ui::status>
    @endif
    <section class="cards" aria-label="Modul untuk organisasi">
        @forelse($modules as $module)
            @php($enabled = $module->entitlements->isNotEmpty())
            @php($required = $module->key === 'identity')
            @php($readinessLabel = $required ? 'Wajib' : ($enabled && $module->available && $module->implemented ? 'Aktif' : (! $module->implemented ? 'Belum didukung' : (! $module->available ? 'Nonaktif di platform' : ($organization->setup_state !== 'ready' ? 'Menunggu penyiapan' : 'Tersedia untuk aktivasi')))))
            <article class="card panel">
                <div class="panel-head"><h2>{{ $module->name }}</h2><span class="status {{ $required || ($enabled && $module->available && $module->implemented) ? 'status-green':'status-yellow' }}">{{ $readinessLabel }}</span></div>
                <p>{{ $module->description }}</p>
                <p><strong>Pengguna utama:</strong> {{ $module->primary_users ?: 'Belum ditentukan' }}</p>
                <div class="field-hint"><strong>Prasyarat:</strong>
                    @if($module->prerequisites)
                        <ul>@foreach($module->prerequisites as $prerequisite)<li>{{ $prerequisite }}</li>@endforeach</ul>
                    @else
                        <span>Belum ditentukan.</span>
                    @endif
                </div>
                <p class="field-hint">Platform: {{ $module->available ? 'Tersedia':'Nonaktif' }} · Implementasi: {{ $module->implemented ? 'Siap':'Belum siap' }}</p>
                @if($required)
                    <p class="field-hint">Modul identitas wajib tersedia untuk setiap organisasi.</p>
                    @if($canManage && ! $enabled && $module->available && $module->implemented && $organization->setup_state === 'ready')
                        <form method="post" action="{{ route('platform.organizations.modules.update',[$organization,$module]) }}">@csrf @method('PUT')<input type="hidden" name="enabled" value="1"><x-pesantren-ui::button type="submit" size="sm">Pulihkan modul identitas</x-pesantren-ui::button></form>
                    @endif
                @elseif(! $canManage)
                    <p class="field-hint">Status akses ditampilkan tanpa izin untuk mengubahnya.</p>
                @elseif($enabled)
                    <form method="post" action="{{ route('platform.organizations.modules.update',[$organization,$module]) }}">@csrf @method('PUT')<input type="hidden" name="enabled" value="0"><x-pesantren-ui::button type="submit" variant="secondary" size="sm">Nonaktifkan untuk organisasi</x-pesantren-ui::button></form>
                @elseif(! $module->implemented)
                    <p class="field-hint">Modul belum memiliki implementasi. Statusnya tidak dapat diubah untuk organisasi.</p>
                @elseif(! $module->available)
                    <p class="field-hint">Platform belum membuka modul ini. Aktivasi tenant tidak dapat melewati pengaturan platform.</p>
                @elseif($organization->setup_state !== 'ready')
                    <p class="field-hint">Selesaikan penyiapan tenant sebelum meminta aktivasi modul ini.</p>
                @elseif($module->available && $module->implemented && $organization->setup_state === 'ready')
                    <form method="post" action="{{ route('platform.organizations.modules.update',[$organization,$module]) }}">@csrf @method('PUT')<input type="hidden" name="enabled" value="1"><x-pesantren-ui::button type="submit" size="sm">Aktifkan untuk organisasi</x-pesantren-ui::button></form>
                @endif
            </article>
        @empty
            <p class="empty">Katalog modul belum diisi.</p>
        @endforelse
    </section>
@endsection
