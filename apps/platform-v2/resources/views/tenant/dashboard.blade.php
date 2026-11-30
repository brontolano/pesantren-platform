@extends('layouts.app')
@section('title','Beranda organisasi')
@section('panelType','tenant')
@section('content')
<div class="demo-banner"><strong>Ruang kerja organisasi.</strong> Data di sini hanya milik {{ $organization->name }}.</div>
<x-pesantren-ui::page-header title="Selamat datang, {{ $admin->name }}" description="{{ $organization->canonical_domain }} · Ini ruang kerja dasar organisasi Anda." />
<section class="cards"><article class="card metric"><div class="metric-label">Identitas</div><div class="metric-value" style="font-size:1.2rem">{{ $organization->name }}</div><div class="metric-hint">{{ ucfirst(str_replace('_',' ',$organization->organization_type)) }}</div></article><article class="card metric"><div class="metric-label">Status layanan</div><div class="metric-value" style="font-size:1.2rem">{{ ['active'=>'Aktif','inactive'=>'Nonaktif','suspended'=>'Ditangguhkan'][$organization->service_state] ?? 'Belum diketahui' }}</div><div class="metric-hint">Dikelola melalui platform</div></article></section>
<section class="card panel" id="modul"><div class="panel-head"><h2>Modul Anda</h2><a class="pu-button pu-button--secondary pu-button--sm" href="{{ route('tenant.modules.catalog') }}">Lihat katalog dan prasyarat</a></div>
    @if($modules->isNotEmpty())
        <ul class="tenant-module-list">@foreach($modules as $module)<li><div><strong>{{ $module->name }}</strong><p>{{ $module->description }}</p></div><a class="pu-button pu-button--secondary pu-button--sm" href="{{ route('tenant.modules.show',$module->key) }}">Buka modul</a></li>@endforeach</ul>
    @else
        <p>Belum ada modul yang diaktifkan untuk organisasi Anda. Hubungi operator platform jika Anda memerlukan layanan tambahan.</p>
    @endif
    <div class="notice notice-info" role="status">PPDB, Kesantrian, Keuangan, dan Portal Orang Tua belum tersedia pada tahap fondasi ini.</div>
</section>
@endsection
