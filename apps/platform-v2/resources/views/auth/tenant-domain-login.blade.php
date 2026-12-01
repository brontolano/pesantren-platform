<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk pelanggan · Pesantren.online</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<a class="skip-link" href="#main">Lewati ke formulir</a>
<main id="main" class="login-wrap">
    <section class="login-card card" aria-labelledby="login-title">
        <a class="brand" href="{{ route('tenant-access.create') }}" aria-label="Pesantren.online, halaman masuk pelanggan">
            <span class="brand-mark"><x-pesantren-ui::icon name="mosque" /></span>
            <span>Pesantren<span class="brand-dot">.</span>online</span>
        </a>

        <p class="eyebrow">Area pelanggan</p>
        <h1 id="login-title">Masuk ke ruang lembaga</h1>
        <p>Masukkan domain resmi pesantren yang diberikan admin Anda. Kami akan membuka halaman masuk lembaga tersebut.</p>

        @if($errors->has('canonical_domain'))
            <div class="notice notice-error" id="domain-error" role="alert">{{ $errors->first('canonical_domain') }}</div>
        @endif

        <form class="login-form" method="post" action="{{ route('tenant-access.redirect') }}">
            @csrf
            <div class="pu-field">
                <label class="pu-field__label" for="canonical_domain">Domain lembaga</label>
                <input
                    id="canonical_domain"
                    name="canonical_domain"
                    class="pu-input"
                    type="text"
                    inputmode="url"
                    autocomplete="url"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="pesantrenanda.id"
                    value="{{ old('canonical_domain') }}"
                    aria-describedby="domain-hint{{ $errors->has('canonical_domain') ? ' domain-error' : '' }}"
                    @if($errors->has('canonical_domain')) aria-invalid="true" @endif
                    required
                >
                <span class="field-hint" id="domain-hint">Masukkan nama domain saja, tanpa https:// atau alamat halaman.</span>
            </div>

            <x-pesantren-ui::button type="submit">Lanjut ke lembaga</x-pesantren-ui::button>
        </form>

        <p class="field-hint tenant-domain-login__operator">Tim platform? <a href="{{ route('platform.login') }}">Masuk ke konsol operator</a>.</p>
    </section>
</main>
</body>
</html>
