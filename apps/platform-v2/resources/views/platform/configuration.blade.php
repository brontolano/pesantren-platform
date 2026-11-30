@extends('layouts.app')
@section('title', 'Konfigurasi sistem')

@section('content')
<x-pesantren-ui::page-header title="Konfigurasi sistem" description="Atur kebijakan operasional yang diizinkan dari konsol." />

<x-pesantren-ui::card aria-labelledby="onboarding-setting-title">
    <x-slot:header><div><h2 id="onboarding-setting-title">Pendaftaran pesantren</h2><p class="field-hint">Kontrol apakah tim dapat membuat draf pesantren baru.</p></div></x-slot:header>
    <div class="setting-row">
        <div><strong>{{ $onboardingEnabled ? 'Penerimaan dibuka' : 'Penerimaan dihentikan sementara' }}</strong><p class="field-hint">{{ $onboardingEnabled ? 'Operator yang berizin dapat membuat draf baru.' : 'Pembuatan draf baru ditolak sampai penerimaan dibuka kembali.' }}</p></div>
        @if($canManage)
            <form method="post" action="{{ route('platform.configuration.onboarding') }}">@csrf @method('PATCH')<input type="hidden" name="enabled" value="{{ $onboardingEnabled ? 0 : 1 }}"><x-pesantren-ui::button type="submit" variant="{{ $onboardingEnabled ? 'secondary' : 'primary' }}">{{ $onboardingEnabled ? 'Hentikan sementara' : 'Buka penerimaan' }}</x-pesantren-ui::button></form>
        @else
            <span class="field-hint">Pengaturan ini hanya dapat diubah oleh pemilik atau tim produk.</span>
        @endif
    </div>
</x-pesantren-ui::card>

<x-pesantren-ui::card aria-labelledby="security-setting-title">
    <x-slot:header><div><h2 id="security-setting-title">Kebijakan akses</h2><p class="field-hint">Ringkasan nilai aman yang dipakai aplikasi.</p></div></x-slot:header>
    <dl class="configuration-facts">
        <div><dt>MFA operator</dt><dd><x-pesantren-ui::badge :tone="$mfaRequired ? 'success' : 'warning'">{{ $mfaRequired ? 'Wajib' : 'Tidak diwajibkan di lingkungan lokal' }}</x-pesantren-ui::badge></dd></div>
        <div><dt>Masa berlaku undangan admin</dt><dd>{{ number_format($invitationTtlMinutes, 0, ',', '.') }} menit</dd></div>
        <div><dt>Secret dan kredensial</dt><dd>Tidak ditampilkan di konsol</dd></div>
    </dl>
    <p class="field-hint">Nilai keamanan dan kredensial runtime dikelola melalui konfigurasi server. Konsol hanya mengubah pengaturan yang tercantum sebagai pilihan aman.</p>
</x-pesantren-ui::card>
@endsection
