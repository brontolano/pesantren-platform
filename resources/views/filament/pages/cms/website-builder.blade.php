<x-filament-panels::page>

    @php($themeOptions = \App\Support\PublicWebsiteThemeRegistry::options())

    {{-- ============================================================
         PUBLIC WEBSITE THEME
         ============================================================ --}}
    <x-filament::section>
        <x-slot name="heading">Tema situs publik</x-slot>
        <x-slot name="description">Pilih tampilan situs. Pilihan ini ikut tersimpan dalam draf dan baru terlihat setelah Anda menerbitkannya.</x-slot>

        @if (count($themeOptions) > 1)
            <div class="grid gap-3 md:grid-cols-2" role="radiogroup" aria-label="Pilihan tema situs publik">
                @foreach ($themeOptions as $option)
                    <label @class([
                        'flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition',
                        'border-primary-500 bg-primary-50 ring-2 ring-primary-200 dark:border-primary-400 dark:bg-primary-950/30 dark:ring-primary-900' => $theme === $option['key'],
                        'border-gray-200 bg-white hover:border-gray-400 dark:border-gray-700 dark:bg-gray-800 dark:hover:border-gray-500' => $theme !== $option['key'],
                    ])>
                        <input
                            type="radio"
                            wire:model="theme"
                            value="{{ $option['key'] }}"
                            class="mt-1 h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-500"
                        >
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $option['label'] }}</span>
                            <span class="mt-1 block text-sm leading-6 text-gray-600 dark:text-gray-300">{{ $option['description'] }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        @else
            <div role="note" class="rounded-lg border border-gray-200 bg-gray-50 p-3 text-sm leading-6 text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                Tenant ini memakai tema bawaan. Tema custom hanya ditampilkan jika tersedia untuk tenant tersebut.
            </div>
        @endif

        @error('theme')
            <p class="mt-2 text-sm text-danger-600">{{ $message }}</p>
        @enderror
        <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">Setelah memilih tema, klik <span class="font-semibold">Simpan Draf Website</span> di bagian pengaturan section.</p>
    </x-filament::section>

    {{-- ============================================================
         SECTION MANAGER
         ============================================================ --}}
    <x-filament::section>
        <x-slot name="heading">Kelola Section Website</x-slot>
        <x-slot name="description">Aktifkan/nonaktifkan bagian situs dan atur urutannya. Simpan sebagai draf, lihat pratinjau, lalu terbitkan jika hasilnya sudah sesuai.</x-slot>

        @if ($hasDraft)
            <div role="status" class="mb-4 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-100">
                @if ($hasUnsavedChanges)
                    Ada perubahan yang belum disimpan ke draf. Simpan sebelum membuat pratinjau atau menerbitkannya.
                @else
                    Ada draf website yang belum diterbitkan. Pengunjung masih melihat versi yang sudah terbit.
                @endif
            </div>
        @else
            <div role="note" class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                Perubahan disimpan sebagai draf terlebih dahulu. Website publik tidak berubah sampai Anda memilih Terbitkan Perubahan.
            </div>
        @endif

        <div class="space-y-3">
            @foreach ($sections as $i => $section)
                <div @class([
                    'flex items-center gap-3 rounded-xl border p-4 transition',
                    'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700' => $section['is_active'],
                    'bg-gray-50 dark:bg-gray-900 border-dashed border-gray-300 dark:border-gray-600 opacity-60' => ! $section['is_active'],
                ])>
                    {{-- Toggle --}}
                    <div class="flex-shrink-0">
                        <button wire:click="toggleSection({{ $i }})" type="button"
                            role="switch" aria-checked="{{ $section['is_active'] ? 'true' : 'false' }}"
                            aria-label="{{ ($section['is_active'] ? 'Nonaktifkan bagian ' : 'Aktifkan bagian ') . $section['label'] }}"
                            @class([
                                'relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 focus-visible:ring-offset-2',
                                'bg-primary-600' => $section['is_active'],
                                'bg-gray-300 dark:bg-gray-600' => ! $section['is_active'],
                            ])>
                            <span @class([
                                'inline-block h-4 w-4 transform rounded-full bg-white transition-transform',
                                'translate-x-6' => $section['is_active'],
                                'translate-x-1' => ! $section['is_active'],
                            ])></span>
                        </button>
                    </div>

                    {{-- Label + type --}}
                    <div class="flex-1 min-w-0">
                        <p class="font-medium text-sm text-gray-900 dark:text-gray-100">{{ $section['label'] }}</p>
                    </div>

                    {{-- Status badge --}}
                    <span @class([
                        'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium',
                        'bg-success-100 text-success-700 dark:bg-success-900 dark:text-success-300' => $section['is_active'],
                        'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400' => ! $section['is_active'],
                    ])>
                        {{ $section['is_active'] ? 'Aktif' : 'Nonaktif' }}
                    </span>

                    {{-- Reorder buttons --}}
                    <div class="flex flex-col gap-0.5">
                        <button wire:click="moveSectionUp({{ $i }})" type="button"
                            aria-label="Naikkan bagian {{ $section['label'] }}"
                            @disabled($i === 0)
                            class="min-h-6 min-w-6 rounded p-1 text-gray-400 hover:text-gray-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-600 dark:hover:text-gray-200 disabled:opacity-30 disabled:cursor-not-allowed">
                            <x-heroicon-s-chevron-up class="w-4 h-4"/>
                        </button>
                        <button wire:click="moveSectionDown({{ $i }})" type="button"
                            aria-label="Turunkan bagian {{ $section['label'] }}"
                            @disabled($i === count($sections) - 1)
                            class="min-h-6 min-w-6 rounded p-1 text-gray-400 hover:text-gray-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-600 dark:hover:text-gray-200 disabled:opacity-30 disabled:cursor-not-allowed">
                            <x-heroicon-s-chevron-down class="w-4 h-4"/>
                        </button>
                    </div>
                </div>

                <div class="mt-3 grid gap-4 rounded-xl bg-gray-50 p-4 dark:bg-gray-900/40">
                    @if ($section['section_type'] === 'hero')
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Teks Kecil di Atas Judul</label>
                                <input type="text" wire:model="sections.{{ $i }}.config.eyebrow"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            </div>
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Judul</label>
                                <input type="text" wire:model="sections.{{ $i }}.config.title"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            </div>
                            <div class="md:col-span-2">
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Deskripsi</label>
                                <textarea wire:model="sections.{{ $i }}.config.description" rows="3"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"></textarea>
                            </div>
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Teks Tombol Utama</label>
                                <input type="text" wire:model="sections.{{ $i }}.config.primaryCtaLabel"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            </div>
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Tautan Tombol Utama</label>
                                <input type="text" wire:model="sections.{{ $i }}.config.primaryCtaHref"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            </div>
                            <div class="md:col-span-2">
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Statistik (Angka Sorotan)</label>
                                <textarea wire:model="sections.{{ $i }}.config.stats_text" rows="3"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-mono dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"
                                    placeholder="Program|Muadalah&#10;Asrama|Putra & Putri"></textarea>
                                <p class="mt-1 text-xs text-gray-500">Format: satu baris per item, `Label|Value`.</p>
                            </div>
                        </div>
                    @elseif ($section['section_type'] === 'profile')
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Judul</label>
                                <input type="text" wire:model="sections.{{ $i }}.config.title"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            </div>
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Tentang</label>
                                <textarea wire:model="sections.{{ $i }}.config.about" rows="4"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"></textarea>
                            </div>
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Visi</label>
                                <textarea wire:model="sections.{{ $i }}.config.vision" rows="3"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"></textarea>
                            </div>
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Misi</label>
                                <textarea wire:model="sections.{{ $i }}.config.mission_text" rows="4"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"
                                    placeholder="Satu misi per baris"></textarea>
                            </div>
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Sorotan</label>
                                <textarea wire:model="sections.{{ $i }}.config.highlights_text" rows="3"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"
                                    placeholder="Satu highlight per baris"></textarea>
                            </div>
                        </div>
                    @elseif ($section['section_type'] === 'blog')
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Judul</label>
                                <input type="text" wire:model="sections.{{ $i }}.config.title"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            </div>
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Limit Artikel</label>
                                <input type="number" min="1" wire:model="sections.{{ $i }}.config.limit"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            </div>
                            <div class="md:col-span-2">
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Deskripsi</label>
                                <textarea wire:model="sections.{{ $i }}.config.description" rows="3"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"></textarea>
                            </div>
                        </div>
                    @elseif ($section['section_type'] === 'gallery')
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Judul</label>
                                <input type="text" wire:model="sections.{{ $i }}.config.title"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            </div>
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Limit Galeri</label>
                                <input type="number" min="1" wire:model="sections.{{ $i }}.config.limit"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            </div>
                            <div class="md:col-span-2">
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Deskripsi</label>
                                <textarea wire:model="sections.{{ $i }}.config.description" rows="3"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"></textarea>
                            </div>
                        </div>
                    @elseif ($section['section_type'] === 'faq')
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Judul</label>
                                <input type="text" wire:model="sections.{{ $i }}.config.title"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            </div>
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Deskripsi</label>
                                <textarea wire:model="sections.{{ $i }}.config.description" rows="3"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"></textarea>
                            </div>
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Daftar FAQ</label>
                                <textarea wire:model="sections.{{ $i }}.config.items_text" rows="4"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-mono dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"
                                    placeholder="Kapan pendaftaran dibuka?|Setiap hari selama kuota tersedia."></textarea>
                                <p class="mt-1 text-xs text-gray-500">Format: satu baris per item, `Pertanyaan|Jawaban`.</p>
                            </div>
                        </div>
                    @elseif ($section['section_type'] === 'testimonial')
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Judul</label>
                                <input type="text" wire:model="sections.{{ $i }}.config.title"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            </div>
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Nama Pimpinan</label>
                                <input type="text" wire:model="sections.{{ $i }}.config.leaderName"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            </div>
                            <div class="md:col-span-2">
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Deskripsi</label>
                                <textarea wire:model="sections.{{ $i }}.config.description" rows="2"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"></textarea>
                            </div>
                            <div class="md:col-span-2">
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Quote</label>
                                <textarea wire:model="sections.{{ $i }}.config.quote" rows="3"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"></textarea>
                            </div>
                            <div class="md:col-span-2">
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Sorotan</label>
                                <textarea wire:model="sections.{{ $i }}.config.highlights_text" rows="3"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"
                                    placeholder="Satu highlight per baris"></textarea>
                            </div>
                        </div>
                    @elseif ($section['section_type'] === 'ppdb_cta')
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Judul</label>
                                <input type="text" wire:model="sections.{{ $i }}.config.title"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            </div>
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Label Tombol</label>
                                <input type="text" wire:model="sections.{{ $i }}.config.buttonLabel"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            </div>
                            <div class="md:col-span-2">
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Isi Teks</label>
                                <textarea wire:model="sections.{{ $i }}.config.body" rows="3"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"></textarea>
                            </div>
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Link Tombol</label>
                                <input type="text" wire:model="sections.{{ $i }}.config.buttonHref"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            </div>
                            <div>
                                <label class="fi-fo-field-wrp-label mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Teks Bantuan</label>
                                <input type="text" wire:model="sections.{{ $i }}.config.helperText"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="mt-4 flex justify-end">
            <x-filament::button wire:click="saveSections" icon="heroicon-o-check" wire:loading.attr="disabled" wire:target="saveSections">
                Simpan Draf Website
            </x-filament::button>
        </div>
    </x-filament::section>

    {{-- ============================================================
         KONTAK PESANTREN
         ============================================================ --}}
    <x-filament::section class="mt-6">
        <x-slot name="heading">Kontak Pesantren</x-slot>
        <x-slot name="description">Informasi kontak publik. Perubahan disimpan sebagai draf dan terlihat pengunjung setelah diterbitkan.</x-slot>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="fi-fo-field-wrp-label block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Alamat</label>
                <textarea wire:model="contact.address" rows="3"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                    placeholder="Jl. Contoh No. 1, Kota, Provinsi"></textarea>
            </div>
            <div class="space-y-3">
                <div>
                    <label class="fi-fo-field-wrp-label block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Telepon / WA</label>
                    <input type="tel" wire:model="contact.phone"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                        placeholder="08xx-xxxx-xxxx">
                </div>
                <div>
                    <label class="fi-fo-field-wrp-label block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Email</label>
                    <input type="email" wire:model="contact.email"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                        placeholder="info@pesantren.sch.id">
                    @error('contact.email')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="fi-fo-field-wrp-label block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Link Google Maps</label>
                    <input type="url" wire:model="contact.maps_url"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                        placeholder="https://maps.google.com/...">
                    @error('contact.maps_url')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <div class="border-t border-gray-200 pt-3 dark:border-gray-700">
                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">Tautan resmi</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Kosongkan bila belum ada. Hanya URL HTTP(S) yang akan ditampilkan kepada publik.</p>
                </div>
                <div>
                    <label class="fi-fo-field-wrp-label block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Website resmi</label>
                    <input type="url" wire:model="contact.website_url"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                        placeholder="https://pesantren.sch.id">
                    @error('contact.website_url')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="fi-fo-field-wrp-label block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Instagram resmi</label>
                    <input type="url" wire:model="contact.instagram_url"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                        placeholder="https://instagram.com/nama-akun">
                    @error('contact.instagram_url')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="fi-fo-field-wrp-label block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Facebook resmi</label>
                    <input type="url" wire:model="contact.facebook_url"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                        placeholder="https://facebook.com/nama-halaman">
                    @error('contact.facebook_url')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="fi-fo-field-wrp-label block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">YouTube resmi</label>
                    <input type="url" wire:model="contact.youtube_url"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                        placeholder="https://youtube.com/@nama-kanal">
                    @error('contact.youtube_url')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        <div class="mt-4 flex justify-end">
            <x-filament::button wire:click="saveContact" icon="heroicon-o-check" wire:loading.attr="disabled" wire:target="saveContact">
                Simpan Kontak ke Draf
            </x-filament::button>
        </div>
    </x-filament::section>

    {{-- ============================================================
         SEO
         ============================================================ --}}
    <x-filament::section class="mt-6">
        <x-slot name="heading">SEO & Meta Tags</x-slot>
        <x-slot name="description">Metadata halaman utama website. Perubahan disimpan sebagai draf dan berlaku setelah diterbitkan.</x-slot>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="fi-fo-field-wrp-label block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Meta Title <span class="text-gray-400 font-normal">(maks 70 karakter)</span></label>
                <input type="text" wire:model="seo.meta_title" maxlength="70"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                    placeholder="Biarkan kosong untuk pakai nama pesantren">
                @error('seo.meta_title')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="fi-fo-field-wrp-label block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Robots</label>
                <input type="text" wire:model="seo.robots"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                    placeholder="index,follow">
                @error('seo.robots')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
            </div>
            <div class="md:col-span-2">
                <label class="fi-fo-field-wrp-label block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Meta Description <span class="text-gray-400 font-normal">(maks 160 karakter)</span></label>
                <textarea wire:model="seo.meta_description" rows="2" maxlength="160"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                    placeholder="Deskripsi singkat pesantren untuk mesin pencari."></textarea>
                @error('seo.meta_description')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
            </div>
            <div class="md:col-span-2">
                <label class="fi-fo-field-wrp-label block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">OG Image URL <span class="text-gray-400 font-normal">(untuk share sosmed)</span></label>
                <input type="url" wire:model="seo.image_url"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                    placeholder="https://...">
                @error('seo.image_url')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="mt-4 flex justify-end">
            <x-filament::button wire:click="saveSeo" icon="heroicon-o-check" wire:loading.attr="disabled" wire:target="saveSeo">
                Simpan SEO ke Draf
            </x-filament::button>
        </div>
    </x-filament::section>

    {{-- ============================================================
         RIWAYAT VERSI
         ============================================================ --}}
    <x-filament::section class="mt-6">
        <x-slot name="heading">Riwayat Versi Terbit</x-slot>
        <x-slot name="description">Pulihkan versi sebelumnya sebagai draf. Website publik tidak berubah sampai draf diperiksa dan diterbitkan.</x-slot>

        @if (count($history) > 0)
            <div class="space-y-2">
                @foreach ($history as $index => $version)
                    <div class="flex flex-col gap-3 rounded-lg border border-gray-200 bg-white p-3 sm:flex-row sm:items-center sm:justify-between dark:border-gray-700 dark:bg-gray-800">
                        <div>
                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                Versi {{ count($history) - $index }}
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Terbit {{ isset($version['published_at']) ? \Illuminate\Support\Carbon::parse($version['published_at'])->translatedFormat('d M Y, H:i') : 'waktu tidak tersedia' }}
                            </p>
                        </div>
                        <x-filament::button
                            wire:click="restoreVersion({{ $index }})"
                            wire:confirm="Muat versi ini sebagai draf? Website publik tidak berubah."
                            color="gray"
                            size="sm"
                            icon="heroicon-o-arrow-uturn-left">
                            Muat sebagai Draf
                        </x-filament::button>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada versi terbit yang bisa dipulihkan.</p>
        @endif
    </x-filament::section>

</x-filament-panels::page>
