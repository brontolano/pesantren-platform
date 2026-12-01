@extends('layouts.app')
@section('title','Modul')
@section('content')
<x-pesantren-ui::page-header title="Modul" description="Ketersediaan katalog dibedakan dari implementasi dan status tiap organisasi." />
<section class="cards" aria-label="Katalog modul">
@forelse($modules as $module)
    <article class="card panel">
        @php($readinessLabel = ! $module->implemented ? 'Belum didukung' : (! $module->available ? 'Nonaktif di platform' : 'Tersedia untuk aktivasi'))
        <div class="panel-head"><h2>{{ $module->name }}</h2><span class="status {{ $module->available && $module->implemented ? 'status-green':'status-yellow' }}">{{ $readinessLabel }}</span></div>
        <p>{{ $module->description }}</p>
        <p><strong>Pengguna utama:</strong> {{ $module->primary_users ?: 'Belum ditentukan' }}</p>
        <div class="field-hint"><strong>Prasyarat:</strong>
            @if($module->prerequisites)
                <ul>@foreach($module->prerequisites as $prerequisite)<li>{{ $prerequisite }}</li>@endforeach</ul>
            @else
                <span>Belum ditentukan.</span>
            @endif
        </div>
        <p class="field-hint">Status platform: {{ $module->available ? 'Aktif' : 'Nonaktif' }} · Implementasi: {{ $module->implemented ? 'Siap' : 'Belum siap' }}</p>
        @if($module->key === 'identity')
            <p class="field-hint">Modul identitas wajib untuk semua organisasi.</p>
        @elseif(! $canManageCatalog)
            <p class="field-hint">Katalog hanya dapat diubah oleh pemilik platform atau tim produk.</p>
        @elseif($module->available)
            <form method="post" action="{{ route('platform.modules.availability', $module) }}">@csrf @method('PUT')<input type="hidden" name="available" value="0"><x-pesantren-ui::button type="submit" variant="secondary" size="sm">Nonaktifkan untuk semua</x-pesantren-ui::button></form>
        @elseif($module->implemented)
            <form method="post" action="{{ route('platform.modules.availability', $module) }}">@csrf @method('PUT')<input type="hidden" name="available" value="1"><x-pesantren-ui::button type="submit" size="sm">Aktifkan untuk platform</x-pesantren-ui::button></form>
        @else
            <x-pesantren-ui::button type="button" size="sm" disabled>Menunggu implementasi</x-pesantren-ui::button>
        @endif
    </article>
@empty<p class="empty">Katalog belum diisi.</p>@endforelse
</section>
@endsection
