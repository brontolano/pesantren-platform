@extends('layouts.app')

@section('title', 'Situs publik')

@section('content')
<header class="pu-page-header">
    <div class="pu-page-header__copy">
        <h1 class="pu-page-header__title">Situs publik pesantren</h1>
        <p class="pu-page-header__description">Kelola informasi yang ingin ditampilkan kepada masyarakat. Perubahan disimpan sebagai draf sampai Anda meninjau dan menerbitkannya.</p>
    </div>
    @if($publicUrl)<div class="pu-page-header__actions"><a class="pu-button pu-button--secondary" href="{{ $publicUrl }}" target="_blank" rel="noopener">Lihat situs publik <x-pesantren-ui::icon name="arrow-right" /></a></div>@endif
</header>

<div class="pu-card" style="margin-bottom:1.25rem">
    <div class="pu-card__body" style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
        <span style="display:grid;place-items:center;width:2.75rem;height:2.75rem;border-radius:999px;background:var(--pu-color-brand-50);color:var(--pu-color-brand-700)"><x-pesantren-ui::icon name="globe" /></span>
        <div style="flex:1 1 15rem"><strong>{{ $publicUrl ? 'Situs Anda sudah diterbitkan' : 'Situs belum diterbitkan' }}</strong><p class="pu-field__hint" style="margin:.25rem 0 0">{{ $publicUrl ? 'Draf berikutnya tidak mengubah versi publik sebelum diterbitkan.' : 'Lengkapi profil, simpan draf, lalu lihat pratinjau sebelum publikasi.' }}</p></div>
        <span class="pu-status pu-status--{{ $publicUrl ? 'success' : 'warning' }}" style="padding:.4rem .7rem">{{ $publicUrl ? 'Terbit' : 'Draf' }}</span>
    </div>
</div>

<div class="pu-card">
    <div class="pu-card__header">Informasi yang tampil untuk publik</div>
    <form method="post" action="{{ route('tenant.site.draft') }}" enctype="multipart/form-data">
        @csrf
        <div class="pu-card__body" style="display:grid;gap:1.25rem">
            <label class="pu-field"><span class="pu-field__label">Nama resmi yang ditampilkan <span class="pu-field__required">(wajib)</span></span><input class="pu-input" name="public_name" value="{{ old('public_name', $profile->draft_profile['public_name'] ?? $organization->name) }}" maxlength="160" required autocomplete="organization"><span class="pu-field__hint">Nama pada situs publik, terpisah dari nama akun administrasi.</span></label>
            <label class="pu-field"><span class="pu-field__label">Tentang pesantren</span><textarea class="pu-input" name="description" rows="5" maxlength="1200" style="resize:vertical">{{ old('description', $profile->draft_profile['description'] ?? '') }}</textarea><span class="pu-field__hint">Maksimal 1.200 karakter. Teks akan ditampilkan apa adanya.</span></label>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,18rem),1fr));gap:1rem">
                <label class="pu-field"><span class="pu-field__label">Alamat publik</span><textarea class="pu-input" name="address" rows="3" maxlength="500" style="resize:vertical">{{ old('address', $profile->draft_profile['address'] ?? '') }}</textarea></label>
                <div style="display:grid;gap:1rem;align-content:start">
                    <label class="pu-field"><span class="pu-field__label">Email publik</span><input class="pu-input" type="email" name="email" value="{{ old('email', $profile->draft_profile['email'] ?? '') }}" maxlength="190" autocomplete="email"></label>
                    <label class="pu-field"><span class="pu-field__label">Telepon publik</span><input class="pu-input" type="tel" name="phone" value="{{ old('phone', $profile->draft_profile['phone'] ?? '') }}" maxlength="32" autocomplete="tel"></label>
                </div>
            </div>
            <div class="pu-field">
                <span class="pu-field__label">Logo publik</span>
                @if(!empty($profile->draft_profile['logo_path']))<div style="display:flex;align-items:center;gap:1rem"><img src="{{ route('tenant.site.logo') }}?draft={{ $profile->draft_version }}" alt="Logo {{ $profile->draft_profile['public_name'] }}" style="width:4rem;height:4rem;object-fit:contain;border:1px solid var(--pu-color-border);border-radius:.75rem;padding:.35rem"><label style="display:flex;gap:.5rem;align-items:center"><input type="checkbox" name="remove_logo" value="1"> Hapus logo dari draf</label></div>@endif
                <input class="pu-input" type="file" name="public_logo" accept="image/png,image/jpeg,image/webp"><span class="pu-field__hint">PNG, JPG, atau WebP; maksimal 1 MB. Logo hanya tampil setelah publikasi.</span>
            </div>
            <fieldset style="border:0;padding:0;margin:0;display:grid;gap:.8rem">
                <legend class="pu-field__label" style="margin-bottom:.65rem">Tautan resmi (maksimal 5)</legend>
                @for($i = 0; $i < 5; $i++)
                    @php($link = old("links.$i", $profile->draft_profile['links'][$i] ?? []))
                    <div style="display:grid;grid-template-columns: minmax(10rem, .7fr) minmax(15rem, 1.3fr);gap:.75rem">
                        <label class="pu-field"><span class="pu-field__hint">Nama tautan {{ $i + 1 }}</span><input class="pu-input" name="links[{{ $i }}][label]" value="{{ $link['label'] ?? '' }}" maxlength="60" placeholder="Contoh: Instagram"></label>
                        <label class="pu-field"><span class="pu-field__hint">Alamat web</span><input class="pu-input" type="url" name="links[{{ $i }}][url]" value="{{ $link['url'] ?? '' }}" maxlength="2048" placeholder="https://"></label>
                    </div>
                @endfor
                <span class="pu-field__hint">Tautan harus menggunakan alamat web lengkap dengan http:// atau https://.</span>
            </fieldset>
            <p class="pu-field__hint" style="margin:0">Kontak internal, email admin, data santri, dan pengaturan tenant tidak akan disalin ke halaman publik.</p>
        </div>
        <div class="pu-card__footer" style="display:flex;justify-content:flex-end;gap:.75rem;flex-wrap:wrap">
            <button class="pu-button pu-button--secondary" type="submit">Simpan draf</button>
        </div>
    </form>
    <div class="pu-card__footer" style="display:flex;justify-content:flex-end;gap:.75rem;flex-wrap:wrap"><form method="post" action="{{ route('tenant.site.preview.create') }}">@csrf<button class="pu-button pu-button--primary" type="submit">Lihat pratinjau draf tersimpan</button></form></div>
</div>

<div class="pu-card" style="margin-top:1.25rem">
    <div class="pu-card__header">Riwayat publikasi</div>
    @if($profile->revisions->isEmpty())
        <div class="pu-card__body"><p class="pu-field__hint" style="margin:0">Belum ada versi yang diterbitkan. Versi akan tercatat setelah publikasi pertama.</p></div>
    @else
        <div class="pu-card__body" style="display:grid;gap:1rem">
            @foreach($profile->revisions as $revision)
                <div style="display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap;border-bottom:1px solid var(--pu-color-border);padding-bottom:1rem">
                    <div><strong>Versi {{ $revision->draft_version }}</strong><p class="pu-field__hint" style="margin:.25rem 0 0">{{ $revision->published_at->format('d M Y, H:i') }} WIB · {{ $revision->snapshot['public_name'] ?? $organization->name }}</p></div>
                    @if($revision->getKey() !== $profile->published_revision_id)
                        <form method="post" action="{{ route('tenant.site.revisions.restore', $revision->getKey()) }}" style="display:flex;gap:.65rem;align-items:center;flex-wrap:wrap">@csrf<label style="display:flex;gap:.45rem;align-items:center;font-size:.875rem"><input type="checkbox" name="confirmation" value="1" required> Pulihkan versi ini</label><button class="pu-button pu-button--secondary" type="submit">Pulihkan</button></form>
                    @else<span class="pu-status pu-status--success" style="padding:.35rem .65rem">Versi aktif</span>@endif
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
