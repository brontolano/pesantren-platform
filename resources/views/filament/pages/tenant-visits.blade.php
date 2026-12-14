<x-filament-panels::page>
    <div class="space-y-5">
        <section class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900 sm:p-5">
            <h2 class="text-base font-bold text-gray-950 dark:text-white">Ajukan kunjungan onsite</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Pilih kebutuhan kunjungan dan jelaskan bantuan yang diperlukan. Lokasi lembaga serta kontak Superadmin Mitra diambil otomatis dari profil lembaga.</p>
            <form wire:submit="requestVisit" class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <label for="tenant-visit-type" class="mb-1 block text-sm font-medium">Jenis kunjungan</label>
                    <select id="tenant-visit-type" wire:model="type" class="min-h-11 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800"><option value="technical">Dukungan teknis</option><option value="workshop">Workshop</option><option value="tutoring">Tutor</option><option value="case_handling">Penanganan kasus lapangan</option></select>
                    @error('type')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-2">
                    <label for="tenant-visit-needs" class="mb-1 block text-sm font-medium">Uraian kebutuhan</label>
                    <textarea id="tenant-visit-needs" wire:model="needs" rows="5" maxlength="5000" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800" placeholder="Contoh: pendampingan konfigurasi modul dan pelatihan admin."></textarea>
                    @error('needs')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-2"><x-filament::button type="submit" wire:loading.attr="disabled" wire:target="requestVisit">Kirim permintaan</x-filament::button></div>
            </form>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900 sm:p-5" aria-label="Kalender dan riwayat pendampingan">
            <h2 class="text-base font-bold text-gray-950 dark:text-white">Kalender dan riwayat pendampingan</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Jadwal resmi dibuat dan diubah oleh tim pusat. Anda dapat melihat proses, laporan, dan tindak lanjutnya.</p>
            @php($typeLabels = ['technical' => 'Dukungan teknis', 'workshop' => 'Workshop', 'tutoring' => 'Tutor', 'case_handling' => 'Penanganan kasus lapangan'])
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <x-filament::button size="sm" color="gray" wire:click="previousCalendarMonth" aria-label="Bulan sebelumnya">←</x-filament::button>
                    <strong class="min-w-36 text-center text-sm">{{ $calendarLabel }}</strong>
                    <x-filament::button size="sm" color="gray" wire:click="nextCalendarMonth" aria-label="Bulan berikutnya">→</x-filament::button>
                    <x-filament::button size="sm" color="gray" wire:click="currentCalendarMonth">Bulan ini</x-filament::button>
                </div>
                <div class="flex gap-2" role="group" aria-label="Tampilan kalender">
                    <x-filament::button size="sm" color="{{ $calendarView === 'week' ? 'primary' : 'gray' }}" wire:click="setCalendarView('week')" aria-pressed="{{ $calendarView === 'week' ? 'true' : 'false' }}">Minggu</x-filament::button>
                    <x-filament::button size="sm" color="{{ $calendarView === 'month' ? 'primary' : 'gray' }}" wire:click="setCalendarView('month')" aria-pressed="{{ $calendarView === 'month' ? 'true' : 'false' }}">Bulan</x-filament::button>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-7 gap-px overflow-hidden rounded-lg border border-gray-200 bg-gray-200 dark:border-white/10">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $weekday)
                    <div class="bg-gray-50 p-2 text-center text-xs font-semibold text-gray-500 dark:bg-gray-800 dark:text-gray-300">{{ $weekday }}</div>
                @endforeach
                @foreach ($calendarDays as $day)
                    <div class="min-h-24 bg-white p-2 dark:bg-gray-900 {{ $day['is_current_month'] ? '' : 'opacity-50' }} {{ $day['is_today'] ? 'ring-2 ring-inset ring-primary-500' : '' }}">
                        <time datetime="{{ $day['date'] }}" class="text-xs font-semibold">{{ $day['label'] }}</time>
                        @foreach ($day['visits'] as $calendarVisit)
                            <div class="mt-1 rounded bg-primary-50 px-1.5 py-1 text-xs text-primary-800 dark:bg-primary-950/30 dark:text-primary-200">
                                {{ $calendarVisit->scheduled_at?->format('H:i') }} · {{ $typeLabels[$calendarVisit->type] ?? $calendarVisit->type }}
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
            @if ($visits->contains(fn ($visit): bool => $visit->status === 'waiting_contact'))
                <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3 dark:border-amber-900/60 dark:bg-amber-950/20">
                    <label for="tenant-visit-cancel-reason" class="block text-sm font-medium text-amber-950 dark:text-amber-100">Alasan pembatalan (untuk permintaan yang masih menunggu dihubungi)</label>
                    <input id="tenant-visit-cancel-reason" wire:model="cancellationReason" maxlength="1000" class="mt-2 min-h-11 w-full rounded-lg border-amber-300 text-sm dark:border-amber-800 dark:bg-gray-900" placeholder="Contoh: kebutuhan sudah selesai melalui chat.">
                    @error('cancellationReason')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
            @endif
            <div class="mt-4 space-y-3">
                @forelse ($visits as $visit)
                    <article class="rounded-lg border border-gray-200 p-4 dark:border-white/10">
                        <div class="flex flex-wrap items-start justify-between gap-3"><div><div class="flex flex-wrap items-center gap-2 text-xs text-gray-500"><span>{{ $typeLabels[$visit->type] ?? $visit->type }}</span><span aria-hidden="true">·</span><span>{{ $statusLabels[$visit->status] ?? $visit->status }}</span></div><p class="mt-1 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ data_get($visit->needs, 'description', is_string($visit->needs) ? $visit->needs : 'Uraian kebutuhan belum tersedia.') }}</p></div>@if ($visit->status === 'waiting_contact')<x-filament::button size="sm" color="danger" wire:click="cancelVisit({{ $visit->id }})" wire:loading.attr="disabled" wire:target="cancelVisit">Batalkan permintaan</x-filament::button>@endif</div>
                        <dl class="mt-3 grid gap-2 text-sm text-gray-600 dark:text-gray-300 sm:grid-cols-3"><div><dt class="text-xs text-gray-500">Jadwal</dt><dd>{{ $visit->scheduled_at?->translatedFormat('l, d M Y H:i') ?? 'Menunggu koordinasi tim pusat' }}</dd></div><div><dt class="text-xs text-gray-500">Lokasi</dt><dd class="whitespace-pre-line">{{ $visit->location ?: 'Mengikuti profil lembaga' }}</dd></div><div><dt class="text-xs text-gray-500">Dibuat</dt><dd>{{ $visit->created_at?->translatedFormat('d M Y H:i') }}</dd></div></dl>
                        @if ($visit->reports->isNotEmpty())<div class="mt-4 border-t border-gray-200 pt-3 dark:border-white/10"><p class="text-sm font-semibold">Laporan kunjungan</p>@foreach ($visit->reports as $report)<div class="mt-2 grid gap-2 text-sm text-gray-600 dark:text-gray-300 md:grid-cols-2"><p><strong>Tujuan:</strong> {{ $report->objective ?: '—' }}</p><p><strong>Hasil:</strong> {{ collect($report->results ?? [])->implode('; ') ?: '—' }}</p><p><strong>Tindak lanjut:</strong> {{ collect($report->follow_up ?? [])->implode('; ') ?: '—' }}</p><p><strong>Dokumentasi:</strong> {{ collect($report->documentation ?? [])->implode('; ') ?: '—' }}</p></div>@endforeach</div>@endif
                    </article>
                @empty
                    <div class="rounded-lg border border-dashed border-gray-300 p-8 text-center dark:border-gray-700"><h3 class="font-semibold">Belum ada kunjungan</h3><p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Permintaan baru yang Anda kirim akan muncul di sini.</p></div>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>
