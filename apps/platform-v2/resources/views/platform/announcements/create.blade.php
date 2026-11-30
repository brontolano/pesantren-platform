@extends('layouts.app')
@section('title', 'Buat pengumuman')
@section('content')
<x-pesantren-ui::page-header title="Buat pengumuman" description="Tinjau konten dan sasaran di halaman pratinjau sebelum menerbitkan." />
<x-pesantren-ui::card aria-labelledby="announcement-form-title">
    <x-slot:header><h2 id="announcement-form-title">Isi pengumuman</h2></x-slot:header>
    <form method="post" action="{{ route('platform.announcements.preview.create') }}" class="stack-form">
        @csrf
        <fieldset class="announcement-audience"><legend>Audiens</legend>
            <label><input type="radio" name="audience" value="all" @checked(old('audience', 'all') === 'all')> Semua pesantren yang sudah siap</label>
            <label><input type="radio" name="audience" value="organization" @checked(old('audience') === 'organization')> Satu pesantren tertentu</label>
            <div class="field"><label for="organization_domain">Domain kanonis pesantren</label><input class="pu-input" id="organization_domain" name="organization_domain" value="{{ old('organization_domain') }}" placeholder="pesantren.example" autocomplete="off" spellcheck="false"><span class="field-hint">Hanya dipakai jika audiens satu pesantren. Tujuan diverifikasi ulang sebelum pratinjau dan terbit.</span></div>
        </fieldset>
        <div class="field"><label for="title">Judul</label><input class="pu-input" id="title" name="title" maxlength="160" value="{{ old('title') }}" required></div>
        <div class="field"><label for="body">Isi pengumuman</label><textarea class="pu-input" id="body" name="body" rows="8" maxlength="10000" required>{{ old('body') }}</textarea><span class="field-hint">Teks ditampilkan apa adanya sebagai teks; tautan perlu ditulis lengkap agar mudah dibuka.</span></div>
        <div class="announcement-form-grid">
            <div class="field"><label for="category">Kategori</label><select class="pu-input" id="category" name="category" required><option value="informasi">Informasi</option><option value="teknis">Pembaruan teknis</option><option value="pemeliharaan">Pemeliharaan</option></select></div>
            <div class="field"><label for="urgency">Urgensi</label><select class="pu-input" id="urgency" name="urgency" required><option value="normal">Normal</option><option value="penting">Penting</option><option value="mendesak">Mendesak — selalu ditampilkan dan tidak dapat diarsipkan tenant</option></select></div>
            <div class="field"><label for="starts_at">Mulai berlaku</label><input class="pu-input" id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', now()->format('Y-m-d\\TH:i')) }}" required></div>
            <div class="field"><label for="expires_at">Berakhir (opsional)</label><input class="pu-input" id="expires_at" name="expires_at" type="datetime-local" value="{{ old('expires_at') }}"><span class="field-hint">Pengumuman hilang dari kotak masuk setelah waktu ini.</span></div>
        </div>
        <div class="notice notice-info" role="note">Pengumuman hanya muncul di kotak masuk Pesantren.online. Tidak ada email atau WhatsApp yang dikirim.</div>
        <x-pesantren-ui::button type="submit"><x-pesantren-ui::icon name="mail" /> Tinjau pratinjau</x-pesantren-ui::button>
    </form>
</x-pesantren-ui::card>
@endsection
