<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk ke ruang platform · Pesantren.online</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<main class="login-wrap">
    <div class="login-portal">
        <aside class="login-aside" aria-label="Informasi Pesantren.online">
            <a class="login-brand" href="{{ route('platform.login') }}" aria-label="Pesantren.online, halaman masuk">
                <span class="login-brand__icon"><x-pesantren-ui::icon name="mosque" size="lg" /></span>
                <span class="login-brand__name">Pesantren<span>.online</span></span>
            </a>

            <div class="login-aside__main">
                <p class="login-aside__eyebrow">RUANG KERJA INTERNAL</p>
                <h2>Kelola platform dengan tenang dan terarah.</h2>
                <p>Ruang khusus tim untuk merawat layanan dan mendukung pesantren.</p>

                <div class="login-aside__trust">
                    <span class="login-aside__trust-icon"><x-pesantren-ui::icon name="shield-check" /></span>
                    <p><strong>Akses khusus tim</strong><span>Masuk dengan akun operator Pesantren.online.</span></p>
                </div>
            </div>

            <p class="login-aside__footer">Pesantren.online <span aria-hidden="true">·</span> Platform operasional</p>
            <span class="login-aside__art" aria-hidden="true"><x-pesantren-ui::icon name="mosque" /></span>
        </aside>

        <section class="login-panel" aria-labelledby="login-title">
            <div class="login-panel__inner">
                <div class="login-panel__mark" aria-hidden="true"><x-pesantren-ui::icon name="lock" /></div>
                <p class="login-panel__eyebrow">Akses operator</p>
                <h1 id="login-title">Selamat datang kembali</h1>
                <p class="login-panel__intro">Masuk untuk membuka ruang pengelolaan platform.</p>

                <form class="login-form" method="post" action="{{ route('platform.login.store') }}" data-platform-login>
                    @csrf
                    <div class="login-field">
                        <label for="email">Email operator</label>
                        <div class="login-input-wrap">
                            <span class="login-input-icon" aria-hidden="true"><x-pesantren-ui::icon name="mail" /></span>
                            <input
                                id="email"
                                name="email"
                                class="login-input"
                                type="email"
                                inputmode="email"
                                autocomplete="username"
                                autocapitalize="none"
                                spellcheck="false"
                                required
                                value="{{ old('email') }}"
                                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                @if($errors->has('email')) aria-describedby="email-error" @endif
                            >
                        </div>
                        @error('email')<p class="login-field__error" id="email-error" role="alert">{{ $message }}</p>@enderror
                    </div>

                    <div class="login-field">
                        <label for="password">Kata sandi</label>
                        <div class="login-input-wrap">
                            <span class="login-input-icon" aria-hidden="true"><x-pesantren-ui::icon name="lock" /></span>
                            <input
                                id="password"
                                name="password"
                                class="login-input"
                                type="password"
                                autocomplete="current-password"
                                required
                                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                @if($errors->has('password')) aria-describedby="password-error" @endif
                            >
                        </div>
                        @error('password')<p class="login-field__error" id="password-error" role="alert">{{ $message }}</p>@enderror
                    </div>

                    <x-pesantren-ui::button type="submit" size="lg" class="login-submit" data-login-submit>
                        <span data-login-label>Masuk</span>
                        <x-pesantren-ui::icon name="arrow-right" />
                    </x-pesantren-ui::button>
                    <span class="pu-sr-only" data-login-status role="status" aria-live="polite"></span>
                </form>

                <p class="login-panel__footer">Akun ini khusus untuk tim internal Pesantren.online.</p>
                <p class="field-hint"><a href="{{ route('platform.password.request') }}">Lupa kata sandi?</a></p>
            </div>
        </section>
    </div>
</main>
</body>
</html>
