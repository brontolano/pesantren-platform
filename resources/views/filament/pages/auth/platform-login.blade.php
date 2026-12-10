<div class="platform-login-page">
    <picture class="platform-login-backdrop">
        <source media="(max-width: 47.99rem)" srcset="{{ asset('assets/auth/login-courtyard-mobile.webp') }}">
        <img
            class="platform-login-photo"
            src="{{ asset('assets/auth/login-courtyard.webp') }}"
            alt=""
            width="1536"
            height="1024"
            fetchpriority="high"
        >
    </picture>

    <main class="platform-login-panel">
        <header class="platform-login-masthead">
            <div class="platform-login-brand">
                <div class="platform-login-brandmark">
                    <img
                        class="platform-login-mascot"
                        src="{{ asset('assets/auth/login-khadim.webp') }}"
                        alt=""
                        width="192"
                        height="210"
                        decoding="async"
                    >
                </div>
                <span>Pesantren.online</span>
            </div>

            <a href="/" class="platform-login-home">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" width="18" height="18" aria-hidden="true">
                    <path d="m3 10 9-7 9 7v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zM9 21v-7h6v7"/>
                </svg>
                Beranda
            </a>
        </header>

        @php($isMfaChallenge = filled($this->userUndertakingMultiFactorAuthentication))

        <section class="platform-login-content" aria-labelledby="platform-login-title">
            <header class="platform-login-heading">
                <h1 id="platform-login-title" class="platform-login-title">{{ $isMfaChallenge ? 'Verifikasi akun' : 'Masuk ke platform' }}</h1>
                <p class="platform-login-subtitle">{{ $isMfaChallenge ? $this->getSubheading() : 'Gunakan akun pengelola Pesantren.online.' }}</p>
            </header>

            @if ($isMfaChallenge)
                {{ $this->content }}
            @else
                <form method="post" wire:submit="authenticate" class="platform-login-form" novalidate>
                    @csrf

                    <div class="platform-login-field">
                        <label for="email" class="platform-login-label">Email</label>
                        <div class="platform-login-input-wrapper">
                            <svg class="platform-login-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" aria-hidden="true">
                                <rect x="2" y="4" width="20" height="16" rx="2"/>
                                <path d="m2 7 10 6 10-6"/>
                            </svg>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                wire:model.defer="data.email"
                                autocomplete="username"
                                required
                                class="platform-login-input"
                                placeholder="nama@pesantren.id"
                                @error('data.email') aria-describedby="email-error" aria-invalid="true" @enderror
                            >
                        </div>
                        @error('data.email')
                            <p id="email-error" class="platform-login-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="platform-login-field">
                        <label for="password" class="platform-login-label">Kata sandi</label>
                        <div class="platform-login-input-wrapper" x-data="{ showPassword: false }">
                            <svg class="platform-login-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" aria-hidden="true">
                                <rect x="3" y="11" width="18" height="11" rx="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                            <input
                                type="password"
                                x-bind:type="showPassword ? 'text' : 'password'"
                                id="password"
                                name="password"
                                wire:model.defer="data.password"
                                autocomplete="current-password"
                                required
                                class="platform-login-input platform-login-input--password"
                                @error('data.password') aria-describedby="password-error" aria-invalid="true" @enderror
                            >
                            <button
                                type="button"
                                class="platform-login-toggle"
                                x-on:click="showPassword = ! showPassword"
                                x-bind:aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                aria-label="Tampilkan kata sandi"
                                aria-controls="password"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" aria-hidden="true">
                                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                    <path d="m3 3 18 18" x-show="showPassword" x-cloak/>
                                </svg>
                            </button>
                        </div>
                        @error('data.password')
                            <p id="password-error" class="platform-login-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="platform-login-options">
                        <label class="platform-login-remember">
                            <input
                                type="checkbox"
                                id="remember"
                                name="remember"
                                wire:model.defer="data.remember"
                                class="platform-login-checkbox"
                            >
                            Ingat saya
                        </label>

                        @if (filament()->hasPasswordReset())
                            <a href="{{ filament()->getRequestPasswordResetUrl() }}" class="platform-login-link">Lupa kata sandi?</a>
                        @endif
                    </div>

                    <button
                        type="submit"
                        class="platform-login-submit"
                        wire:loading.attr="disabled"
                        wire:target="authenticate"
                    >
                        <span wire:loading.remove wire:target="authenticate">Masuk</span>
                        <span wire:loading wire:target="authenticate">Memproses…</span>
                    </button>
                </form>
            @endif
        </section>

        <footer class="platform-login-footer">
            <span>&copy; {{ date('Y') }} Pesantren.online</span>
            <a href="/kebijakan-privasi" class="platform-login-link">Kebijakan privasi</a>
        </footer>
    </main>
</div>
