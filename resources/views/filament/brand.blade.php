{{-- Logo brand adaptif: jika tenant sudah mengunggah logo (branding_logo),
     tampilkan logo itu; jika belum, fallback ke glyph masjid emerald.
     Wordmark pakai currentColor → putih di sidebar gelap, gelap di login.
     $name: nama brand (central = Pesantren.online; tenant = branding_name).
     $logoUrl: URL logo terunggah (opsional). --}}
@php($brandName = $name ?? 'Pesantren.online')
@php($logo = $logoUrl ?? null)
<div class="flex items-center gap-2.5">
    @if ($logo)
        <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-black/5">
            <img src="{{ $logo }}" alt="{{ $brandName }}" class="h-full w-full object-contain" />
        </span>
    @else
        <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-black/5">
            <img src="{{ asset('assets/brand/pesantren-online-icon.png') }}" alt="{{ $brandName }}" class="h-full w-full object-contain" />
        </span>
    @endif
    <span class="text-base font-bold leading-none tracking-tight">
        {{ $brandName }}
    </span>
</div>
