@extends('layouts.app')
@section('title', 'Alamat Pesantren')

@section('content')
<x-pesantren-ui::page-header title="Alamat lokasi utama" description="Kelola alamat internal untuk {{ $organization->name }}.">
    <x-slot:actions><a class="pu-button pu-button--secondary" href="{{ route('platform.organizations.index') }}">Kembali ke daftar</a></x-slot:actions>
</x-pesantren-ui::page-header>

<x-pesantren-ui::card aria-labelledby="organization-address-title">
    <x-slot:header><div><h2 id="organization-address-title">{{ $organization->name }}</h2><p class="field-hint">{{ $organization->canonical_domain }}</p></div></x-slot:header>
    <p class="field-hint">Alamat ini hanya untuk kebutuhan internal platform. Alamat tidak otomatis dibagikan kepada tenant lain atau ditampilkan pada situs publik.</p>
    <form method="post" action="{{ route('platform.organizations.address.update', $organization) }}" class="form-stack">
        @csrf
        @method('PATCH')
        <div class="pu-field">
            <label class="pu-field__label" for="primary_address">Alamat lokasi utama</label>
            <textarea class="pu-input" id="primary_address" name="primary_address" rows="4" maxlength="500" autocomplete="street-address" aria-describedby="primary-address-hint primary-address-error">{{ old('primary_address', $organization->primary_address) }}</textarea>
            <p id="primary-address-hint" class="pu-field__hint">Opsional, maksimal 500 karakter. Kosongkan untuk menghapus alamat.</p>
            @error('primary_address')<p id="primary-address-error" class="pu-field__error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div><x-pesantren-ui::button type="submit">Simpan alamat</x-pesantren-ui::button></div>
    </form>
</x-pesantren-ui::card>
@endsection
