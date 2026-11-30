<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pemulihan kata sandi · Pesantren.online</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<main class="login-wrap">
    <section class="login-card card" aria-labelledby="recovery-title">
        <a class="brand" href="{{ route($loginRoute) }}" aria-label="Kembali ke halaman masuk">
            <span class="brand-mark"><x-pesantren-ui::icon name="mosque" /></span>
            <span>{{ $scope === 'tenant' ? $organization->name : 'Pesantren.online' }}</span>
        </a>
        <p class="eyebrow">Pemulihan akun</p>
        <h1 id="recovery-title">Lupa kata sandi?</h1>
        <p>Masukkan email akun Anda. Jika alamat tersebut terdaftar, kami akan mengirim tautan pemulihan.</p>

        @if(session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="notice notice-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <form class="login-form" method="post" action="{{ route($requestRoute) }}">
            @csrf
            <div class="pu-field">
                <label class="pu-field__label" for="email">Email akun</label>
                <input id="email" name="email" class="pu-input" type="email" inputmode="email" autocomplete="username" autocapitalize="none" required value="{{ old('email') }}" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
            </div>
            <x-pesantren-ui::button type="submit" size="lg">Kirim tautan pemulihan</x-pesantren-ui::button>
        </form>
        <p class="field-hint"><a href="{{ route($loginRoute) }}">Kembali ke halaman masuk</a></p>
    </section>
</main>
</body>
</html>
