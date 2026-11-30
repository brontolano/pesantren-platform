@extends('layouts.app')
@section('title', 'Identitas Pesantren')

@section('content')
<x-pesantren-ui::page-header title="Identitas Pesantren" description="Kelola nama dan kontak internal untuk {{ $organization->name }}.">
    <x-slot:actions><a class="pu-button pu-button--secondary" href="{{ route('platform.organizations.index') }}">Kembali ke daftar</a></x-slot:actions>
</x-pesantren-ui::page-header>

<x-pesantren-ui::card aria-labelledby="organization-identity-title">
    <x-slot:header><div><h2 id="organization-identity-title">{{ $organization->name }}</h2><p class="field-hint">Pengenal sistem: <code>{{ $organization->slug }}</code></p></div></x-slot:header>
    <p class="field-hint">Kontak ini dipakai untuk koordinasi internal platform. Nilainya tidak otomatis tampil di tenant atau situs publik.</p>
    <form method="post" action="{{ route('platform.organizations.identity.update', $organization) }}" class="form-stack">
        @csrf
        @method('PATCH')
        <div class="form-grid">
            <div class="pu-field">
                <label class="pu-field__label" for="name">Nama publik <span class="pu-field__required">(wajib)</span></label>
                <input class="pu-input" id="name" name="name" required maxlength="160" value="{{ old('name', $organization->name) }}" autocomplete="organization" aria-describedby="name-error">
                @error('name')<p id="name-error" class="pu-field__error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="pu-field">
                <label class="pu-field__label" for="official_name">Nama resmi lembaga <span class="field-hint">(opsional)</span></label>
                <input class="pu-input" id="official_name" name="official_name" maxlength="160" value="{{ old('official_name', $organization->official_name) }}" autocomplete="organization-title" aria-describedby="official-name-error">
                @error('official_name')<p id="official-name-error" class="pu-field__error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="pu-field">
                <label class="pu-field__label" for="contact_name">Nama penanggung jawab kontak <span class="field-hint">(opsional)</span></label>
                <input class="pu-input" id="contact_name" name="contact_name" maxlength="120" value="{{ old('contact_name', $organization->contact_name) }}" autocomplete="name" aria-describedby="contact-name-error">
                @error('contact_name')<p id="contact-name-error" class="pu-field__error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="pu-field">
                <label class="pu-field__label" for="contact_email">Email kontak utama <span class="field-hint">(opsional)</span></label>
                <input class="pu-input" id="contact_email" name="contact_email" type="email" maxlength="190" value="{{ old('contact_email', $organization->contact_email) }}" autocomplete="email" aria-describedby="contact-email-error">
                @error('contact_email')<p id="contact-email-error" class="pu-field__error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="pu-field">
                <label class="pu-field__label" for="contact_phone">Nomor kontak utama <span class="field-hint">(opsional)</span></label>
                <input class="pu-input" id="contact_phone" name="contact_phone" type="tel" maxlength="32" value="{{ old('contact_phone', $organization->contact_phone) }}" autocomplete="tel" aria-describedby="contact-phone-hint contact-phone-error">
                <p id="contact-phone-hint" class="pu-field__hint">Gunakan angka dan kode negara bila ada, misalnya +62 812-3456-7890.</p>
                @error('contact_phone')<p id="contact-phone-error" class="pu-field__error" role="alert">{{ $message }}</p>@enderror
            </div>
        </div>
        <div><x-pesantren-ui::button type="submit">Simpan identitas</x-pesantren-ui::button></div>
    </form>
</x-pesantren-ui::card>
@endsection
