<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Masuk · {{ $organization->name }}</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body>
<main class="login-wrap">
    <section class="login-card card" aria-labelledby="login-title">
        <a class="brand" href="/"><span class="brand-mark"><x-pesantren-ui::icon name="mosque" /></span><span>{{ $organization->name }}</span></a>
        <p class="eyebrow">Ruang organisasi</p>
        <h1 id="login-title">Masuk ke panel organisasi</h1>
        <p>Akun ini hanya berlaku untuk {{ $organization->canonical_domain }}.</p>
        @if($errors->any())<div class="notice notice-error" role="alert">{{ $errors->first() }}</div>@endif
        <form class="login-form" method="post" action="{{ route('tenant.login.store') }}">@csrf
            <div class="pu-field"><label class="pu-field__label" for="email">Email admin</label><input id="email" name="email" class="pu-input" type="email" autocomplete="username" required value="{{ old('email') }}"></div>
            <div class="pu-field"><label class="pu-field__label" for="password">Kata sandi</label><input id="password" name="password" class="pu-input" type="password" autocomplete="current-password" required></div>
            <x-pesantren-ui::button type="submit">Masuk</x-pesantren-ui::button>
        </form>
        <p class="field-hint"><a href="{{ route('tenant.password.request') }}">Lupa kata sandi?</a></p>
    </section>
</main>
</body>
</html>
