@extends('layouts.app')

@section('title', 'Keamanan akun')

@section('content')
    <x-pesantren-ui::page-header title="Keamanan akun" description="Lindungi akses operator dengan kode autentikator dan kode pemulihan." />

    @if($operator->mfa_enabled)
        <x-pesantren-ui::status title="Verifikasi dua langkah aktif" tone="success">Setiap masuk membutuhkan kata sandi dan kode dari aplikasi autentikator.</x-pesantren-ui::status>

        @if($recoveryCodes)
            <x-pesantren-ui::card class="mfa-panel" aria-labelledby="recovery-title">
                <x-slot:header><h2 id="recovery-title">Simpan kode pemulihan</h2></x-slot:header>
                <p>Simpan kode ini di tempat aman. Masing-masing hanya dapat digunakan sekali. Kode tidak akan ditampilkan lagi setelah Anda meninggalkan halaman.</p>
                <ul class="recovery-code-list">@foreach($recoveryCodes as $code)<li><code>{{ $code }}</code></li>@endforeach</ul>
            </x-pesantren-ui::card>
        @endif

        @if(!config('security.platform_mfa_required'))
            <x-pesantren-ui::card class="mfa-panel" aria-labelledby="disable-mfa-title">
                <x-slot:header><div><h2 id="disable-mfa-title">Matikan verifikasi dua langkah</h2><p class="field-hint">Kode pemulihan yang tersisa akan dihapus.</p></div></x-slot:header>
                <p>Masukkan kata sandi dan kode autentikator untuk menonaktifkan perlindungan ini.</p>
                <form class="mfa-form" method="post" action="{{ route('platform.security.mfa.disable') }}">@csrf
                    <div class="pu-field"><label class="pu-field__label" for="disable-password">Kata sandi saat ini</label><input id="disable-password" name="password" class="pu-input" type="password" autocomplete="current-password" required></div>
                    <div class="pu-field"><label class="pu-field__label" for="disable-code">Kode autentikator atau pemulihan</label><input id="disable-code" name="code" class="pu-input" autocomplete="one-time-code" required></div>
                    <x-pesantren-ui::button type="submit" variant="danger">Matikan MFA</x-pesantren-ui::button>
                </form>
            </x-pesantren-ui::card>
        @endif
    @elseif($pendingSecret)
        <x-pesantren-ui::card class="mfa-panel" aria-labelledby="setup-mfa-title">
            <x-slot:header><div><h2 id="setup-mfa-title">Hubungkan aplikasi autentikator</h2><p class="field-hint">Gunakan TOTP berbasis waktu, SHA-1, 6 digit, dan periode 30 detik.</p></div></x-slot:header>
            <p>Tambahkan akun secara manual di aplikasi autentikator dengan kunci berikut.</p>
            <div class="pu-field mfa-secret-field"><label class="pu-field__label" for="mfa-secret">Kunci rahasia</label><input id="mfa-secret" class="pu-input mfa-secret" type="text" readonly value="{{ $pendingSecret }}" autocomplete="off"></div>
            <p class="field-hint">Jangan kirim atau bagikan kunci ini. Kunci tersimpan di sesi sementara sampai Anda menyelesaikan verifikasi.</p>
            <form class="mfa-form" method="post" action="{{ route('platform.security.mfa.confirm') }}">@csrf
                <div class="pu-field"><label class="pu-field__label" for="confirm-code">Kode 6 digit</label><input id="confirm-code" name="code" class="pu-input" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></div>
                <x-pesantren-ui::button type="submit">Aktifkan MFA</x-pesantren-ui::button>
            </form>
        </x-pesantren-ui::card>
    @else
        <x-pesantren-ui::card class="mfa-panel" aria-labelledby="start-mfa-title">
            <x-slot:header><div><h2 id="start-mfa-title">Aktifkan verifikasi dua langkah</h2><p class="field-hint">Siapkan aplikasi autentikator di ponsel sebelum memulai.</p></div></x-slot:header>
            <p>Setelah aktif, setiap masuk membutuhkan kode 6 digit.</p>
            <form class="mfa-form" method="post" action="{{ route('platform.security.mfa.start') }}">@csrf
                <div class="pu-field"><label class="pu-field__label" for="current-password">Kata sandi saat ini</label><input id="current-password" name="password" class="pu-input" type="password" autocomplete="current-password" required></div>
                <x-pesantren-ui::button type="submit">Siapkan MFA</x-pesantren-ui::button>
            </form>
        </x-pesantren-ui::card>
    @endif
@endsection
