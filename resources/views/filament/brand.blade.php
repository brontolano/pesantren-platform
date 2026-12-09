@php
    $brandName = $name ?? 'pesantren.online';
    $logo = $logoUrl ?? asset('assets/brand/pesantren-online-logo-primary.png');
    $brandAssets = [
        ['label' => 'Logo utama', 'path' => 'assets/brand/pesantren-online-logo-primary.png', 'note' => 'Latar terang, header, dokumen.'],
        ['label' => 'Logo reverse', 'path' => 'assets/brand/pesantren-online-logo-reverse.png', 'note' => 'Latar gelap atau bidang emerald.'],
        ['label' => 'Logo monokrom', 'path' => 'assets/brand/pesantren-online-logo-mono-black.png', 'note' => 'Cetak satu warna dan latar terang.'],
        ['label' => 'Favicon / icon', 'path' => 'assets/brand/pesantren-online-icon.png', 'note' => 'Favicon 192/512 px, app tile, avatar.'],
    ];
    $mascots = [
        ['key' => 'khadim', 'label' => 'Maskot utama', 'path' => 'assets/brand/mascot-khadim.png'],
        ['key' => 'core', 'label' => 'Core', 'path' => 'assets/brand/mascot-core.png'],
        ['key' => 'akademik', 'label' => 'Akademik', 'path' => 'assets/brand/mascot-akademik.png'],
        ['key' => 'kesantrian', 'label' => 'Kesantrian', 'path' => 'assets/brand/mascot-kesantrian.png'],
        ['key' => 'keuangan', 'label' => 'Keuangan', 'path' => 'assets/brand/mascot-keuangan.png'],
        ['key' => 'ai', 'label' => 'AI', 'path' => 'assets/brand/mascot-ai.png'],
    ];
@endphp
<div class="space-y-6">
    <div class="flex items-center gap-3">
        <img src="{{ $logo }}" alt="{{ $brandName }}" class="h-10 max-w-[220px] object-contain" />
        <span class="text-base font-bold tracking-tight">{{ $brandName }}</span>
    </div>
    <section aria-labelledby="brand-assets-title" class="space-y-3">
        <div><h2 id="brand-assets-title" class="text-lg font-bold">Logo dan favicon</h2><p class="text-sm text-gray-500">Gunakan asset resmi. Jangan menggambar ulang, meregangkan, atau mengubah warna.</p></div>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ($brandAssets as $asset)
                <div class="rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900"><div class="flex h-24 items-center justify-center rounded-lg bg-[#fff9ef] p-3"><img src="{{ asset($asset['path']) }}" alt="{{ $asset['label'] }}" class="max-h-full max-w-full object-contain" loading="lazy"></div><p class="mt-2 font-semibold">{{ $asset['label'] }}</p><p class="text-xs text-gray-500">{{ $asset['note'] }}</p></div>
            @endforeach
        </div>
    </section>
    <section aria-labelledby="mascot-title" class="space-y-3"><div><h2 id="mascot-title" class="text-lg font-bold">Maskot modul</h2><p class="text-sm text-gray-500">Maskot resmi dipakai sebelum dokumentasi icon. Key harus mengikuti registry modul.</p></div><div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">@foreach ($mascots as $mascot)<div class="rounded-xl border border-gray-200 p-2 text-center dark:border-gray-700"><img src="{{ asset($mascot['path']) }}" alt="Maskot {{ $mascot['label'] }}" class="mx-auto h-24 w-24 object-contain" loading="lazy"><p class="mt-1 text-xs font-semibold">{{ $mascot['label'] }}</p><code class="text-[10px] text-gray-500">{{ $mascot['key'] }}</code></div>@endforeach</div></section>
    <section aria-labelledby="brand-guide-title" class="space-y-3"><h2 id="brand-guide-title" class="text-lg font-bold">Panduan brand</h2><div class="grid gap-3 sm:grid-cols-2"><a class="rounded-xl border border-gray-200 p-4 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800" href="{{ url('/docs/brand/BRAND_GUIDELINES.md') }}"><strong>Brand Guidelines</strong><span class="mt-1 block text-sm text-gray-500">Logo, warna, tipografi, suara brand, dan penerapan digital.</span></a><a class="rounded-xl border border-gray-200 p-4 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800" href="{{ url('/docs/brand/BRAND-ICON-SYSTEM.md') }}"><strong>Icon System</strong><span class="mt-1 block text-sm text-gray-500">Aturan SVG, PNG, aksesibilitas, dan reuse icon.</span></a><a class="rounded-xl border border-gray-200 p-4 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800" href="{{ url('/docs/brand/BRAND-MODULE-MASCOTS.md') }}"><strong>Module Mascots</strong><span class="mt-1 block text-sm text-gray-500">Pemetaan key, format, dan aturan maskot modul.</span></a><a class="rounded-xl border border-gray-200 p-4 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800" href="{{ url('/docs/brand/BRAND_PORTAL.md') }}"><strong>Brand Portal</strong><span class="mt-1 block text-sm text-gray-500">Peta asset dan checklist handoff.</span></a></div></section>
</div>
