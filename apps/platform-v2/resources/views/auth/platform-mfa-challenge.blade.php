<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Verifikasi operator · Pesantren.online</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body>
<main class="login-wrap">
    <section class="login-card card" aria-labelledby="mfa-title">
        <a class="brand" href="{{ route('platform.login') }}"><span class="brand-mark"><x-pesantren-ui::icon name="mosque" /></span><span>Pesantren.online</span></a>
        <p class="eyebrow">Verifikasi keamanan</p>
        <h1 id="mfa-title">Satu langkah lagi</h1>
        <p>Masukkan kode 6 digit dari aplikasi autentikator. Anda juga dapat memakai kode pemulihan yang belum digunakan.</p>
        @if($errors->any())<div class="notice notice-error" role="alert">{{ $errors->first() }}</div>@endif
        <form class="login-form" method="post" action="{{ route('platform.mfa.challenge.store') }}">@csrf
            <div class="pu-field"><label class="pu-field__label" for="code">Kode autentikator atau pemulihan</label><input id="code" name="code" class="pu-input" inputmode="numeric" autocomplete="one-time-code" autocapitalize="characters" required autofocus value="{{ old('code') }}"><p class="pu-field__hint">Kode autentikator berlaku singkat. Kode pemulihan hanya dapat dipakai satu kali.</p></div>
            <x-pesantren-ui::button type="submit">Verifikasi dan masuk</x-pesantren-ui::button>
        </form>
        <p class="field-hint"><a href="{{ route('platform.login') }}">Kembali ke halaman masuk</a></p>
    </section>
</main>
</body>
</html>
