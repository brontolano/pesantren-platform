<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ruang kerja') · Pesantren.online</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php($panelType = request()->routeIs('tenant.*') ? 'tenant' : 'platform')
<x-pesantren-ui::app-shell title="Pesantren.online" :context="$panelType === 'platform' ? auth('platform')->user()?->platformRole()->label() : 'Admin pesantren'">
    <x-slot:sidebar>
        @if(($panelType ?? 'platform') === 'platform')
            <a class="pu-shell__brand" href="{{ route('platform.dashboard') }}">
                <span class="pu-shell__brand-icon"><x-pesantren-ui::icon name="mosque" size="lg" /></span>
                <span>Pesantren.online</span>
            </a>
            <span class="pu-shell__panel-label"><x-pesantren-ui::icon name="crown" size="sm" />{{ auth('platform')->user()?->platformRole()->label() }}</span>
            <nav class="pu-shell__nav" aria-label="Ruang platform">
                <p class="pu-shell__nav-label">Menu utama</p>
                <ul class="pu-shell__nav-list">
                    <li><a class="pu-shell__nav-link" @if(request()->routeIs('platform.dashboard')) aria-current="page" @endif href="{{ route('platform.dashboard') }}"><x-pesantren-ui::icon name="dashboard" />Ringkasan Platform</a></li>
                    @if(auth('platform')->user()->hasPlatformPermission('organizations.view'))
                        <li><a class="pu-shell__nav-link" @if(request()->routeIs('platform.organizations.*')) aria-current="page" @endif href="{{ route('platform.organizations.index') }}"><x-pesantren-ui::icon name="mosque" />Pesantren</a></li>
                    @endif
                    @if(auth('platform')->user()->hasPlatformPermission('support.accounts.view'))
                        <li><a class="pu-shell__nav-link" @if(request()->routeIs('platform.support.organizations', 'platform.support.accounts*')) aria-current="page" @endif href="{{ route('platform.support.organizations') }}"><x-pesantren-ui::icon name="search" />Akun pesantren</a></li>
                    @endif
                    @if(auth('platform')->user()->hasPlatformPermission('support.tickets.view'))
                        <li><a class="pu-shell__nav-link" @if(request()->routeIs('platform.support.tickets.*')) aria-current="page" @endif href="{{ route('platform.support.tickets.index') }}"><x-pesantren-ui::icon name="inbox" />Tiket dukungan</a></li>
                    @endif
                    @if(auth('platform')->user()->hasPlatformPermission('communications.manage'))
                        <li><a class="pu-shell__nav-link" @if(request()->routeIs('platform.announcements.*')) aria-current="page" @endif href="{{ route('platform.announcements.index') }}"><x-pesantren-ui::icon name="mail" />Pengumuman</a></li>
                    @endif
                    @if(auth('platform')->user()->hasPlatformPermission('operators.view'))
                        <li><a class="pu-shell__nav-link" @if(request()->routeIs('platform.accounts*')) aria-current="page" @endif href="{{ route('platform.accounts') }}"><x-pesantren-ui::icon name="users" />Akun operator</a></li>
                    @endif
                    @if(auth('platform')->user()->hasPlatformPermission('modules.view'))
                        <li><a class="pu-shell__nav-link" @if(request()->routeIs('platform.modules')) aria-current="page" @endif href="{{ route('platform.modules') }}"><x-pesantren-ui::icon name="layers" />Layanan</a></li>
                    @endif
                    @if(auth('platform')->user()->hasPlatformPermission('subscriptions.view'))
                        <li><a class="pu-shell__nav-link" @if(request()->routeIs('platform.donations')) aria-current="page" @endif href="{{ route('platform.donations') }}"><x-pesantren-ui::icon name="receipt" />Donasi platform</a></li>
                    @endif
                    @if(auth('platform')->user()->hasPlatformPermission('settings.view'))
                        <li><a class="pu-shell__nav-link" @if(request()->routeIs('platform.configuration*')) aria-current="page" @endif href="{{ route('platform.configuration') }}"><x-pesantren-ui::icon name="settings" />Konfigurasi sistem</a></li>
                    @endif
                    @if(auth('platform')->user()->hasPlatformPermission('metrics.view'))
                        <li><a class="pu-shell__nav-link" @if(request()->routeIs('platform.metrics')) aria-current="page" @endif href="{{ route('platform.metrics') }}"><x-pesantren-ui::icon name="activity" />Metrik SaaS</a></li>
                    @endif
                    @if(auth('platform')->user()->hasPlatformPermission('activity.view'))
                        <li><a class="pu-shell__nav-link" @if(request()->routeIs('platform.activity')) aria-current="page" @endif href="{{ route('platform.activity') }}"><x-pesantren-ui::icon name="activity" />Laporan</a></li>
                    @endif
                    <li><a class="pu-shell__nav-link" @if(request()->routeIs('platform.security.mfa')) aria-current="page" @endif href="{{ route('platform.security.mfa') }}"><x-pesantren-ui::icon name="settings" />Keamanan akun</a></li>
                </ul>
            </nav>
            <p class="pu-shell__sidebar-note">@if(auth('platform')->user()->hasPlatformPermission('support.tickets.view')) Dukungan akun dan tiket pesantren. Data santri tidak tersedia. @elseif(auth('platform')->user()->hasPlatformPermission('support.accounts.view')) Dukungan akses admin pesantren. Data santri tidak tersedia. @else Panel operator pusat. Data santri tidak tersedia di ruang ini. @endif</p>
        @else
            <a class="pu-shell__brand" href="{{ route('tenant.dashboard') }}">
                <span class="pu-shell__brand-icon"><x-pesantren-ui::icon name="mosque" size="lg" /></span>
                <span>{{ $organization->name }}</span>
            </a>
            <nav class="pu-shell__nav" aria-label="Ruang organisasi">
                <p class="pu-shell__nav-label">Ruang organisasi</p>
                <ul class="pu-shell__nav-list">
                    <li><a class="pu-shell__nav-link" @if(request()->routeIs('tenant.dashboard')) aria-current="page" @endif href="{{ route('tenant.dashboard') }}"><x-pesantren-ui::icon name="dashboard" />Beranda</a></li>
                    <li><a class="pu-shell__nav-link" @if(request()->routeIs('tenant.modules.catalog')) aria-current="page" @endif href="{{ route('tenant.modules.catalog') }}"><x-pesantren-ui::icon name="layers" />Katalog modul</a></li>
                    <li><a class="pu-shell__nav-link" @if(request()->routeIs('tenant.site.*')) aria-current="page" @endif href="{{ route('tenant.site.edit') }}"><x-pesantren-ui::icon name="globe" />Situs publik</a></li>
                    <li><a class="pu-shell__nav-link" @if(request()->routeIs('tenant.site-pages.*')) aria-current="page" @endif href="{{ route('tenant.site-pages.index') }}"><x-pesantren-ui::icon name="layers" />Halaman situs</a></li>
                    <li><a class="pu-shell__nav-link" @if(request()->routeIs('tenant.donations')) aria-current="page" @endif href="{{ route('tenant.donations') }}"><x-pesantren-ui::icon name="receipt" />Donasi platform</a></li>
                    <li><a class="pu-shell__nav-link" @if(request()->routeIs('tenant.support-tickets.*')) aria-current="page" @endif href="{{ route('tenant.support-tickets.index') }}"><x-pesantren-ui::icon name="inbox" />Dukungan</a></li>
                    <li><a class="pu-shell__nav-link" @if(request()->routeIs('tenant.announcements.*')) aria-current="page" @endif href="{{ route('tenant.announcements.index') }}"><x-pesantren-ui::icon name="mail" />Kotak masuk</a></li>
                </ul>
            </nav>
            <p class="pu-shell__sidebar-note">Ruang kerja {{ $organization->name }}.</p>
        @endif
    </x-slot:sidebar>
    <x-slot:topbar>
        <div class="pu-shell__topbar">
            @if(($panelType ?? 'platform') === 'platform')
                <div class="pu-shell__topbar-greeting">Assalamu’alaikum, <strong>{{ auth('platform')->user()?->platformRole()->label() }}</strong></div>
                <div class="pu-shell__topbar-actions">
                    @if(auth('platform')->user()->hasPlatformPermission('activity.view'))
                        <a class="pu-shell__icon-link" href="{{ route('platform.activity') }}" aria-label="Lihat laporan aktivitas"><x-pesantren-ui::icon name="bell" /></a>
                    @else
                        <a class="pu-shell__icon-link" href="{{ route('platform.security.mfa') }}" aria-label="Buka keamanan akun"><x-pesantren-ui::icon name="settings" /></a>
                    @endif
                    <div class="pu-shell__profile" aria-label="Akun operator">
                        <span class="pu-shell__avatar"><x-pesantren-ui::icon name="user" /></span>
                        <span class="pu-shell__profile-copy"><span>{{ auth('platform')->user()?->platformRole()->label() }}</span><strong>{{ auth('platform')->user()?->name }}</strong></span>
                    </div>
                    <form method="post" action="{{ route('platform.logout') }}">
                        @csrf
                        <x-pesantren-ui::button type="submit" variant="secondary" size="sm">Keluar</x-pesantren-ui::button>
                    </form>
                </div>
            @else
                <div class="pu-shell__topbar-actions">
                    <span class="pu-shell__user">Assalamu’alaikum, {{ auth('tenant')->user()?->name }}</span>
                    <form method="post" action="{{ route('tenant.logout') }}">
                        @csrf
                        <x-pesantren-ui::button type="submit" variant="secondary" size="sm">Keluar</x-pesantren-ui::button>
                    </form>
                </div>
            @endif
        </div>
    </x-slot:topbar>
    @if(session('success')) <x-pesantren-ui::status title="{{ session('success') }}" tone="success" /> @endif
    @if(session('error')) <x-pesantren-ui::status title="{{ session('error') }}" tone="danger" /> @endif
    @if($errors->any())
        <x-pesantren-ui::status title="Periksa kembali formulir." tone="danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></x-pesantren-ui::status>
    @endif
    @yield('content')
</x-pesantren-ui::app-shell>
</body>
</html>
