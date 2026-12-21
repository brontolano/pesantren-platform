@php
    $statusLabels = [
        'waiting_contact' => 'Menunggu dihubungi',
        'coordinating' => 'Koordinasi',
        'scheduled' => 'Terjadwal',
        'cancelled' => 'Dibatalkan',
        'completed' => 'Selesai',
    ];
    $typeLabels = [
        'technical' => 'Dukungan teknis',
        'workshop' => 'Workshop',
        'tutoring' => 'Tutor',
        'case_handling' => 'Penanganan kasus lapangan',
    ];
    $eventLabels = [
        'created' => 'Kunjungan dibuat',
        'request_created' => 'Permintaan pendampingan dikirim',
        'rescheduled' => 'Tanggal diubah',
        'schedule_confirmed' => 'Jadwal dikonfirmasi',
        'cancelled' => 'Kunjungan dibatalkan',
        'completed' => 'Kunjungan diselesaikan',
        'follow_up_ticket_created' => 'Tiket tindak lanjut dibuat',
    ];
@endphp

<div class="space-y-5 text-sm text-gray-700 dark:text-gray-200">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-lg font-semibold text-gray-950 dark:text-white">{{ $record->tenant?->name ?? 'Mitra tidak tersedia' }}</p>
            <p class="mt-1 text-gray-500">{{ $typeLabels[$record->type] ?? $record->type }} · {{ $statusLabels[$record->status] ?? $record->status }}</p>
        </div>
        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-200">VIS-{{ $record->getKey() }}</span>
    </div>

    <dl class="grid gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 sm:grid-cols-2 dark:border-gray-700 dark:bg-gray-800/60">
        <div><dt class="font-medium text-gray-500">Jadwal resmi</dt><dd>{{ $record->scheduled_at?->format('d M Y H:i') ?? 'Menunggu koordinasi tim pusat' }}</dd></div>
        <div><dt class="font-medium text-gray-500">Tanggal pengganti</dt><dd>{{ $record->pending_scheduled_at?->format('d M Y H:i') ?? 'Tidak ada' }}</dd></div>
        <div><dt class="font-medium text-gray-500">Petugas</dt><dd>{{ $record->officer?->name ?? 'Belum ditetapkan' }}</dd></div>
        <div><dt class="font-medium text-gray-500">Dibuat</dt><dd>{{ $record->created_at?->format('d M Y H:i') ?? '—' }}</dd></div>
        <div class="sm:col-span-2"><dt class="font-medium text-gray-500">Lokasi</dt><dd class="whitespace-pre-line">{{ $record->location ?: 'Belum tersedia' }}</dd></div>
    </dl>

    <div>
        <h3 class="font-semibold text-gray-950 dark:text-white">Kebutuhan</h3>
        <p class="mt-2 whitespace-pre-line rounded-lg border border-gray-200 p-3 dark:border-gray-700">{{ data_get($record->needs, 'description', is_string($record->needs) ? $record->needs : 'Uraian kebutuhan belum tersedia.') }}</p>
    </div>

    <div>
        <h3 class="font-semibold text-gray-950 dark:text-white">Kontak Superadmin Mitra</h3>
        <p class="mt-2 rounded-lg border border-gray-200 p-3 dark:border-gray-700">
            {{ data_get($record->superadmin_contact, 'name', 'Belum ada nama') }}
            @if (filled(data_get($record->superadmin_contact, 'wa'))) · {{ data_get($record->superadmin_contact, 'wa') }} @endif
            @if (filled(data_get($record->superadmin_contact, 'email'))) · {{ data_get($record->superadmin_contact, 'email') }} @endif
        </p>
    </div>

    <div>
        <h3 class="font-semibold text-gray-950 dark:text-white">Riwayat perubahan</h3>
        @forelse ($history as $event)
            @php
                $scope = ($event['actor_scope'] ?? 'central') === 'tenant' ? 'tenant' : 'central';
                $actorName = $scope === 'tenant'
                    ? data_get($event, 'actor_snapshot.name', 'Akun tenant')
                    : ($centralActors[(int) ($event['actor_user_id'] ?? 0)] ?? 'Akun pusat / sistem');
            @endphp
            <article class="mt-2 rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <strong>{{ $eventLabels[$event['event'] ?? ''] ?? ($event['event'] ?? 'Perubahan') }}</strong>
                    <time class="text-xs text-gray-500">{{ filled($event['recorded_at'] ?? null) ? \Carbon\Carbon::parse($event['recorded_at'])->format('d M Y H:i') : 'Waktu tidak tersedia' }}</time>
                </div>
                <p class="mt-1 text-xs text-gray-500">Oleh {{ $actorName }} · {{ $scope === 'tenant' ? 'Akun tenant' : 'Tim pusat' }}</p>
                @if (filled($event['reason'] ?? null))<p class="mt-2 whitespace-pre-line">Alasan: {{ $event['reason'] }}</p>@endif
                @if (! empty($event['details']))<p class="mt-1 text-xs text-gray-500">{{ collect($event['details'])->map(fn ($value, $key): string => $key.': '.$value)->implode(' · ') }}</p>@endif
            </article>
        @empty
            <p class="mt-2 rounded-lg border border-dashed border-gray-300 p-3 text-gray-500 dark:border-gray-700">Belum ada perubahan tersimpan.</p>
        @endforelse
    </div>

    @if ($record->reports->isNotEmpty())
        <div>
            <h3 class="font-semibold text-gray-950 dark:text-white">Laporan kunjungan</h3>
            @foreach ($record->reports as $report)
                <article class="mt-2 rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                    <p><strong>Tujuan:</strong> {{ $report->objective ?: '—' }}</p>
                    <p class="mt-1"><strong>Hasil:</strong> {{ collect($report->results ?? [])->implode('; ') ?: '—' }}</p>
                    <p class="mt-1"><strong>Tindak lanjut:</strong> {{ collect($report->follow_up ?? [])->implode('; ') ?: '—' }}</p>
                </article>
            @endforeach
        </div>
    @endif
</div>
