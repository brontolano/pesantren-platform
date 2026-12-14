<div class="space-y-4 text-sm text-gray-700">
    <div>
        <p class="font-semibold text-gray-950">{{ $preview['title'] }}</p>
        <p>{{ $preview['service'] }} · {{ $preview['audience'] }}</p>
    </div>
    <div class="rounded-lg border border-gray-200 bg-gray-50 p-3">
        <p class="whitespace-pre-line">{{ $window->description }}</p>
    </div>
    <dl class="grid gap-2 sm:grid-cols-2">
        <div><dt class="font-medium">Mulai</dt><dd>{{ $preview['starts_at']?->format('d M Y H:i') ?? 'Belum diatur' }}</dd></div>
        <div><dt class="font-medium">Selesai</dt><dd>{{ $preview['ends_at']?->format('d M Y H:i') ?? 'Belum diatur' }}</dd></div>
        <div><dt class="font-medium">Pengingat H-24</dt><dd>{{ $preview['reminder_24h_at']?->format('d M Y H:i') ?? 'Belum diatur' }}</dd></div>
        <div><dt class="font-medium">Pengingat H-1</dt><dd>{{ $preview['reminder_1h_at']?->format('d M Y H:i') ?? 'Belum diatur' }}</dd></div>
        <div><dt class="font-medium">Status</dt><dd>{{ $preview['status'] }}</dd></div>
        <div><dt class="font-medium">Kanal</dt><dd>{{ collect($preview['channels'] ?? [])->map(fn ($channel) => match ($channel) { 'inbox' => 'Kotak masuk', 'whatsapp' => 'WhatsApp', 'push' => 'Push opt-in', default => $channel })->implode(', ') }}</dd></div>
        <div>
            <dt class="font-medium">Pengiriman</dt>
            <dd>{{ $preview['delivery_enabled'] ? 'Aktif' : 'Belum aktif — menunggu keputusan kanal' }}</dd>
        </div>
    </dl>
    @if ($window->change_note)
        <div><p class="font-medium">Catatan perubahan</p><p class="whitespace-pre-line">{{ $window->change_note }}</p></div>
    @endif
</div>
