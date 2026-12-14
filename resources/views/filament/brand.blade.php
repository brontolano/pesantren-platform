@php
    // Filament mengharapkan view brandLogo hanya menghasilkan markup logo.
    // Katalog asset/maskot tidak boleh ikut dirender di topbar karena akan
    // menutupi halaman panel dan memblokir interaksi form.
    $brandName = $name ?? 'pesantren.online';
    // Panel pusat selalu memakai logo utama Pesantren.online. Panel tenant
    // tetap dapat menggantinya dengan logo lembaga melalui $logoUrl.
    $logo = $logoUrl ?? asset('assets/brand/pesantren-online-logo-primary.png');
@endphp
<img
    src="{{ $logo }}"
    alt="{{ $brandName }}"
    class="h-10 max-w-[228px] object-contain"
/>
