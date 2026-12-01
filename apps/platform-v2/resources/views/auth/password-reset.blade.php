<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Atur kata sandi baru · Pesantren.online</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<main class="login-wrap">
    <section class="login-card card" aria-labelledby="reset-title">
        <a class="brand" href="{{ route($loginRoute) }}" aria-label="Kembali ke halaman masuk">
            <span class="brand-mark"><x-pesantren-ui::icon name="mosque" /></span>
            <span>{{ $scope === 'tenant' ? $organization->name : 'Pesantren.online' }}</span>
        </a>
        <p class="eyebrow">Keamanan akun</p>
        <h1 id="reset-title">Atur kata sandi baru</h1>
        <p>Gunakan sedikitnya 12 karakter. Tautan hanya dapat dipakai satu kali.</p>

        @if($errors->any())
            <div class="notice notice-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <form class="login-form" method="post" action="{{ route($resetRoute) }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="pu-field">
                <label class="pu-field__label" for="email">Email akun</label>
                <input id="email" name="email" class="pu-input" type="email" autocomplete="username" required value="{{ old('email', $email) }}">
            </div>
            <div class="pu-field">
                <label class="pu-field__label" for="password">Kata sandi baru</label>
                <input id="password" name="password" class="pu-input" type="password" autocomplete="new-password" minlength="12" required>
            </div>
            <div class="pu-field">
                <label class="pu-field__label" for="password_confirmation">Ulangi kata sandi baru</label>
                <input id="password_confirmation" name="password_confirmation" class="pu-input" type="password" autocomplete="new-password" minlength="12" required>
            </div>
            <x-pesantren-ui::button type="submit" size="lg">Simpan kata sandi baru</x-pesantren-ui::button>
        </form>
        <p class="field-hint"><a href="{{ route($loginRoute) }}">Kembali ke halaman masuk</a></p>
    </section>
</main>
</body>
</html>
