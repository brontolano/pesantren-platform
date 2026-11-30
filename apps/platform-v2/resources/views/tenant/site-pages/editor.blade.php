@extends('layouts.app')

@section('title', $page ? 'Ubah halaman situs' : 'Buat halaman situs')

@section('content')
<header class="pu-page-header">
    <div class="pu-page-header__copy">
        <h1 class="pu-page-header__title">{{ $page ? 'Ubah halaman' : 'Buat halaman' }}</h1>
        <p class="pu-page-header__description">Isi teks biasa; tag HTML tidak dijalankan. Simpan draf, tinjau pratinjau, lalu terbitkan jika sudah benar.</p>
    </div>
    @if($page?->published_revision_id)<div class="pu-page-header__actions"><a class="pu-button pu-button--secondary" href="{{ rtrim((string) config('app.url'), '/').route('tenant.sites.pages.show', [$organization->slug, $page->slug], false) }}" target="_blank" rel="noopener">Lihat versi publik</a></div>@endif
</header>

<div class="pu-card">
    <div class="pu-card__header">Isi halaman</div>
    <form method="post" action="{{ $page ? route('tenant.site-pages.update', $page->getKey()) : route('tenant.site-pages.store') }}">
        @csrf
        @if($page) @method('PUT') <input type="hidden" name="draft_version" value="{{ old('draft_version', $page->draft_version) }}"> @endif
        <div class="pu-card__body" style="display:grid;gap:1.1rem">
            <label class="pu-field"><span class="pu-field__label">Judul halaman <span class="pu-field__required">(wajib)</span></span><input class="pu-input" name="title" value="{{ old('title', $page?->draft_snapshot['title'] ?? '') }}" maxlength="160" required></label>
            <label class="pu-field"><span class="pu-field__label">Alamat halaman <span class="pu-field__required">(wajib)</span></span><div style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap"><span style="color:var(--pu-color-ink-600)">/p/</span><input class="pu-input" name="slug" value="{{ old('slug', $page?->draft_snapshot['slug'] ?? '') }}" maxlength="120" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="sejarah-pesantren" required></div><span class="pu-field__hint">Gunakan huruf kecil, angka, dan tanda hubung.</span></label>
            <label class="pu-field"><span class="pu-field__label">Deskripsi singkat</span><input class="pu-input" name="description" value="{{ old('description', $page?->draft_snapshot['description'] ?? '') }}" maxlength="160"><span class="pu-field__hint">Maksimal 160 karakter untuk ringkasan halaman.</span></label>
            <label class="pu-field"><span class="pu-field__label">Isi halaman <span class="pu-field__required">(wajib)</span></span><textarea class="pu-input" name="body" rows="14" maxlength="12000" style="resize:vertical" required>{{ old('body', $page?->draft_snapshot['body'] ?? '') }}</textarea><span class="pu-field__hint">Teks akan ditampilkan apa adanya. Baris baru dipertahankan; HTML dan skrip tidak dieksekusi.</span></label>
            <label style="display:flex;gap:.55rem;align-items:center"><input type="checkbox" name="show_in_navigation" value="1" @checked(old('show_in_navigation', $page?->draft_snapshot['show_in_navigation'] ?? false))> Tampilkan tautan di navigasi publik</label>
            <p class="pu-field__hint" style="margin:0">Admin kontak, data santri, dan informasi internal tidak masuk ke halaman ini kecuali Anda tulis sendiri.</p>
        </div>
        <div class="pu-card__footer" style="display:flex;justify-content:flex-end"><button class="pu-button pu-button--secondary" type="submit">Simpan draf</button></div>
    </form>
    @if($page)<div class="pu-card__footer" style="display:flex;justify-content:flex-end"><form method="post" action="{{ route('tenant.site-pages.preview.create', $page->getKey()) }}">@csrf<button class="pu-button pu-button--primary" type="submit">Lihat pratinjau draf tersimpan</button></form></div>@endif
</div>

@if($page)
<div class="pu-card" style="margin-top:1.25rem">
    <div class="pu-card__header">Riwayat publikasi</div>
    @if($revisions->isEmpty())<div class="pu-card__body"><p class="pu-field__hint" style="margin:0">Belum ada versi yang diterbitkan.</p></div>
    @else<div class="pu-card__body" style="display:grid;gap:1rem">@foreach($revisions as $revision)<div style="display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap;border-bottom:1px solid var(--pu-color-border);padding-bottom:1rem"><div><strong>Versi {{ $revision->draft_version }}</strong><p class="pu-field__hint" style="margin:.25rem 0 0">{{ $revision->published_at->format('d M Y, H:i') }} WIB · {{ $revision->snapshot['title'] }}</p></div>@if($revision->getKey() !== $page->published_revision_id)<form method="post" action="{{ route('tenant.site-pages.revisions.restore', [$page->getKey(), $revision->getKey()]) }}" style="display:flex;gap:.65rem;align-items:center;flex-wrap:wrap">@csrf<label style="display:flex;gap:.45rem;align-items:center;font-size:.875rem"><input type="checkbox" name="confirmation" value="1" required> Pulihkan versi ini</label><button class="pu-button pu-button--secondary" type="submit">Pulihkan</button></form>@else<span class="pu-status pu-status--success" style="padding:.35rem .65rem">Versi aktif</span>@endif</div>@endforeach</div>@endif
</div>
@endif
@endsection
