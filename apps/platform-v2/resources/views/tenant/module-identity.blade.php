@extends('layouts.app')

@section('title', $module->name)

@section('content')
    <x-pesantren-ui::page-header title="{{ $module->name }}" description="Identitas organisasi yang terdaftar pada ruang kerja Anda." />
    <section class="card panel">
        <dl class="tenant-identity-list">
            <div><dt>Nama organisasi</dt><dd>{{ $organization->name }}</dd></div>
            <div><dt>Jenis organisasi</dt><dd>{{ ucfirst(str_replace('_',' ',$organization->organization_type)) }}</dd></div>
            <div><dt>Domain utama</dt><dd>{{ $organization->canonical_domain }}</dd></div>
            <div><dt>Status layanan</dt><dd>{{ ['active'=>'Aktif','inactive'=>'Nonaktif','suspended'=>'Ditangguhkan'][$organization->service_state] ?? 'Belum diketahui' }}</dd></div>
        </dl>
    </section>
@endsection
