<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f5132">
    <title>{{ $title ?? 'Masuk - Pesantren.online' }}</title>
    @vite('resources/css/filament/pesantren/theme.css')
    @livewireStyles
    @livewireScriptConfig
    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::HEAD_END, scopes: $this->getRenderHookScopes()) }}
</head>
<body class="fi-simple fi-ta-center antialiased">
    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::BODY_START, scopes: $this->getRenderHookScopes()) }}

    <div class="fi-simple-layout">
        <main class="fi-simple-main-ctn">
            <div class="fi-simple-main fi-width-lg">
                <div class="platform-login-page">
                    {{-- Background image layer --}}
                    <div class="platform-login-bg" aria-hidden="true"></div>

                    {{-- Foreground card --}}
                    <div class="platform-login-card" role="main">
                        {{-- Brand header --}}
                        <header class="platform-login-header">
                            <div class="platform-login-brandmark" aria-hidden="true">
                                <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" width="64" height="64">
                                    <rect width="64" height="64" rx="16" fill="currentColor"/>
                                    <path d="M32 12L50 28V44L32 60L14 44V28L32 12Z" stroke="white" stroke-width="3" fill="none"/>
                                    <circle cx="32" cy="36" r="6" fill="white"/>
                                </svg>
                            </div>
                            <h1 class="platform-login-title">Pesantren.online</h1>
                            <p class="platform-login-subtitle">Dashboard Platform</p>
                        </header>

                        {{-- Form --}}
                        <form wire:submit.prevent="authenticate" class="platform-login-form" novalidate>
                            @csrf

                            {{-- Email field --}}
                            <div class="platform-login-field">
                                <label for="email" class="platform-login-label">Email</label>
                                <div class="platform-login-input-wrapper">
                                    <span class="platform-login-input-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20">
                                            <rect x="2" y="4" width="20" height="16" rx="2"/>
                                            <path d="M22 7L12 13L2 7"/>
                                        </svg>
                                    </span>
                                    <input
                                        type="email"
                                        id="email"
                                        name="email"
                                        wire:model.defer="data.email"
                                        autocomplete="username"
                                        required
                                        autofocus
                                        class="platform-login-input @error('data.email') platform-login-input--error @enderror"
                                        placeholder="nama@pesantren.id"
                                        aria-describedby="email-error"
                                    >
                                </div>
                                @error('data.email')
                                    <p id="email-error" class="platform-login-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Password field --}}
                            <div class="platform-login-field">
                                <label for="password" class="platform-login-label">Kata Sandi</label>
                                <div class="platform-login-input-wrapper">
                                    <span class="platform-login-input-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20">
                                            <rect x="3" y="11" width="18" height="11" rx="2"/>
                                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                        </svg>
                                    </span>
                                    <input
                                        type="password"
                                        id="password"
                                        name="password"
                                        wire:model.defer="data.password"
                                        autocomplete="current-password"
                                        required
                                        class="platform-login-input @error('data.password') platform-login-input--error @enderror"
                                        placeholder="********"
                                        aria-describedby="password-error"
                                    >
                                    <button
                                        type="button"
                                        class="platform-login-toggle"
                                        id="password-toggle"
                                        aria-label="Tampilkan kata sandi"
                                        aria-pressed="false"
                                    >
                                        <svg id="password-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </button>
                                </div>
                                @error('data.password')
                                    <p id="password-error" class="platform-login-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Remember me --}}
                            <div class="platform-login-remember">
                                <input
                                    type="checkbox"
                                    id="remember"
                                    name="remember"
                                    wire:model.defer="data.remember"
                                    class="platform-login-checkbox"
                                >
                                <label for="remember" class="platform-login-remember-label">Ingat saya</label>
                            </div>

                            {{-- Submit button --}}
                            <button
                                type="submit"
                                class="platform-login-submit"
                                wire:loading.attr="disabled"
                            >
                                <span wire:loading.remove>Masuk</span>
                                <span wire:loading class="platform-login-spinner" aria-hidden="true"></span>
                                <span wire:loading class="sr-only">Memproses...</span>
                            </button>

                            {{-- Forgot password link --}}
                            @if(filament()->hasPasswordReset())
                                <p class="platform-login-forgot">
                                    <a href="{{ filament()->getRequestPasswordResetUrl() }}" class="platform-login-link">Lupa kata sandi?</a>
                                </p>
                            @endif
                        </form>

                        {{-- Footer --}}
                        <footer class="platform-login-footer">
                            <p>&copy; {{ date('Y') }} Pesantren.online &middot; <a href="/kebijakan-privasi" class="platform-login-link">Kebijakan Privasi</a></p>
                        </footer>
                    </div>
                </div>
            </div>
        </main>
    </div>

    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::FOOTER, scopes: $this->getRenderHookScopes()) }}
    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::BODY_END, scopes: $this->getRenderHookScopes()) }}
    @livewireScripts
    <script>
        document.getElementById('password-toggle')?.addEventListener('click', function () {
            const password = document.getElementById('password');
            const visible = password.type === 'password';
            password.type = visible ? 'text' : 'password';
            this.setAttribute('aria-pressed', String(visible));
            this.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    </script>
</body>
</html>
