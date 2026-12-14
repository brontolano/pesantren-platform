<div class="space-y-4 text-sm text-gray-700">
    <div>
        <p class="font-semibold text-gray-950">{{ $broadcast->title }}</p>
        <p>{{ \App\Filament\Resources\PlatformBroadcasts\PlatformBroadcastResource::audienceLabel($broadcast) }}</p>
    </div>
    <div class="rounded-lg border border-gray-200 bg-gray-50 p-3">
        <p class="whitespace-pre-line">{{ $broadcast->body }}</p>
    </div>
    <dl class="grid gap-2 sm:grid-cols-2">
        <div><dt class="font-medium">Jenis</dt><dd>{{ $broadcast->category }}</dd></div>
        <div><dt class="font-medium">Perhatian</dt><dd>{{ $broadcast->priority }}</dd></div>
        <div><dt class="font-medium">Status</dt><dd>{{ $broadcast->status }}</dd></div>
        <div><dt class="font-medium">Kanal</dt><dd>{{ collect($broadcast->channels ?? [])->implode(', ') }}</dd></div>
    </dl>
</div>
