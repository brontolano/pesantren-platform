<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Terima undangan · Pesantren.online</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body>
<main class="login-wrap">
    <section class="login-card card" aria-labelledby="invitation-title">
        <a class="brand" href="{{ route('platform.login') }}"><span class="brand-mark"><x-pesantren-ui::icon name="mosque" /></span><span>Pesantren.online</span></a>
        <p class="eyebrow">Undangan operator</p>
        <h1 id="invitation-title">Selesaikan akun Anda</h1>
        <p>Undangan untuk <strong>{{ $invitation->email }}</strong>. Tentukan kata sandi minimal 12 karakter.</p>
        @if($errors->any())<div class="notice notice-error" role="alert">{{ $errors->first() }}</div>@endif
        <form class="login-form" method="post" action="{{ route('platform.operator-invitation.store', ['token' => $token]) }}">@csrf
            <div class="pu-field"><label class="pu-field__label" for="password">Kata sandi baru</label><input id="password" name="password" class="pu-input" type="password" autocomplete="new-password" minlength="12" required></div>
            <div class="pu-field"><label class="pu-field__label" for="password_confirmation">Ulangi kata sandi</label><input id="password_confirmation" name="password_confirmation" class="pu-input" type="password" autocomplete="new-password" minlength="12" required></div>
            <x-pesantren-ui::button type="submit">Aktifkan akun</x-pesantren-ui::button>
        </form>
        <p class="field-hint">Peran yang diberikan: {{ \App\Auth\PlatformRole::from($invitation->role)->label() }}. Akses dibatasi sesuai peran.</p>
    </section>
</main>
</body>
</html>
