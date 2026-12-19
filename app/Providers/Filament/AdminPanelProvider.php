<?php

namespace App\Providers\Filament;

use App\Filament\Auth\PlatformAppAuthentication;
use App\Filament\Auth\PlatformEmailAuthentication;
use App\Filament\Pages\Auth\PlatformEditProfile;
use App\Filament\Pages\Auth\PlatformLogin;
use App\Http\Middleware\EnsureCentralPlatformHost;
use Filament\Enums\ThemeMode;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('platform')
            ->login(PlatformLogin::class)
            ->passwordReset()
            ->profile(PlatformEditProfile::class)
            ->authGuard((string) config('auth.defaults.guard', 'web'))
            ->emailChangeVerification()
            ->multiFactorAuthentication(
                [
                    PlatformAppAuthentication::make()->recoverable()->codeWindow(1),
                    PlatformEmailAuthentication::make(),
                ],
                // Provider ini hanya untuk panel pusat. Status wajib statis agar
                // route penyiapan MFA terdaftar sebelum sesi pengguna tersedia.
                isRequired: true,
            )
            ->spa()
            ->defaultThemeMode(ThemeMode::Light)
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('15.75rem')
            // Dashboard pusat /platform memakai shell Tema 1 berbasis
            // Inertia/Vue. Resource Filament tetap terdaftar sebagai jembatan
            // migrasi per modul, tetapi tidak lagi menerima shell visual lama.
            // Font panel memakai berkas lokal agar login tidak menunggu
            // koneksi ke Bunny Fonts. Auth/profile tetap memakai Filament,
            // tetapi dependensi font eksternal tidak ikut menghambat render.
            ->font('Plus Jakarta Sans', provider: LocalFontProvider::class)
            ->brandName('pesantren.online')
            ->brandLogo(fn () => view('filament.brand', ['name' => 'pesantren.online']))
            ->brandLogoHeight('2.25rem')
            ->colors([
                'primary' => Color::hex('#087A58'),
                'gray' => Color::Slate,
            ])
            // Surface pusat dirender oleh controller + Inertia/Vue Theme 1 dari
            // route web. Resource/page Filament lama tidak lagi diregistrasikan
            // pada panel pusat; kelas bridge tetap tersedia untuk helper URL,
            // service, dan regresi domain yang masih membutuhkannya.
            ->middleware([
                EnsureCentralPlatformHost::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
