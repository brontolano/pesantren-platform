@extends('layouts.app')
@section('title', 'Pratinjau pengumuman')
@section('content')
<x-pesantren-ui::page-header title="Periksa sebelum menerbitkan" description="Pastikan audiens, isi, dan waktu berlakunya benar. Pratinjau berakhir setelah 20 menit." />
<div class="announcement-preview-grid">
    <x-pesantren-ui::card aria-labelledby="announcement-preview-title">
        <x-slot:header><div class="dashboard-section-heading"><div><h2 id="announcement-preview-title">{{ $draft['title'] }}</h2><p class="field-hint">{{ ['informasi'=>'Informasi','teknis'=>'Pembaruan teknis','pemeliharaan'=>'Pemeliharaan'][$draft['category']] }} · {{ ['normal'=>'Normal','penting'=>'Penting','mendesak'=>'Mendesak'][$draft['urgency']] }}</p></div></div></x-slot:header>
        <p class="announcement-preview-body">{{ $draft['body'] }}</p>
    </x-pesantren-ui::card>
    <x-pesantren-ui::card aria-labelledby="announcement-audience-title">
        <x-slot:header><h2 id="announcement-audience-title">Audiens dan waktu</h2></x-slot:header>
        <dl class="tenant-identity-list announcement-summary"><div><dt>Tujuan</dt><dd>{{ $draft['audience'] === 'all' ? 'Semua pesantren siap' : $draft['organization_name'] }}</dd></div><div><dt>Perkiraan jumlah pesantren</dt><dd>{{ $recipientCount }}</dd></div><div><dt>Mulai</dt><dd>{{ \Carbon\CarbonImmutable::parse($draft['starts_at'])->format('d M Y H:i') }}</dd></div><div><dt>Berakhir</dt><dd>{{ $draft['expires_at'] ? \Carbon\CarbonImmutable::parse($draft['expires_at'])->format('d M Y H:i') : 'Tidak diatur' }}</dd></div></dl>
        <div class="notice notice-warning" role="note">Tujuan dibekukan saat pengumuman diterbitkan. Pesan mendesak tetap ada di kotak masuk dan tidak dapat diarsipkan.</div>
        @if($recipientChanged)
            <div class="notice notice-error" role="alert">Daftar pesantren siap berubah setelah pratinjau dibuat. Buat pratinjau baru agar jumlah tujuan sesuai.</div>
            <a class="pu-button pu-button--secondary" href="{{ route('platform.announcements.create') }}">Buat pratinjau baru</a>
        @else
            <form method="post" action="{{ route('platform.announcements.publish') }}" class="stack-form">@csrf<input type="hidden" name="preview_token" value="{{ $draft['token'] }}"><label class="announcement-confirm"><input type="checkbox" name="confirmation" value="1" required> Saya sudah memeriksa sasaran dan isi pengumuman.</label><div class="form-actions"><a class="pu-button pu-button--secondary" href="{{ route('platform.announcements.create') }}">Kembali dan ubah</a><x-pesantren-ui::button type="submit">Terbitkan ke kotak masuk</x-pesantren-ui::button></div></form>
        @endif
    </x-pesantren-ui::card>
</div>
@endsection
