<div class="space-y-3">
    @if ($hasOlderMessages)
        <button type="button" wire:click="loadOlder" class="w-full rounded-lg bg-gray-50 px-3 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
            Muat pesan sebelumnya
        </button>
    @elseif ($olderPages > 0)
        <p class="rounded-lg bg-gray-50 px-3 py-2 text-center text-xs text-gray-500 dark:bg-gray-800">Semua pesan lama sudah dimuat.</p>
    @endif

    @forelse ($messages as $message)
        <div class="rounded-xl border border-gray-200 p-3 dark:border-gray-700">
            <div class="flex items-center justify-between gap-3 text-xs text-gray-500">
                <span class="font-semibold uppercase">{{ match ($message->sender) {
                    'guest' => 'Tamu',
                    'ai' => 'AI',
                    'agent' => 'Petugas',
                    'system' => 'Sistem',
                    default => $message->sender,
                } }}</span>
                <time datetime="{{ $message->created_at?->toIso8601String() }}">
                    {{ $message->created_at?->format('d M Y H:i') }}
                </time>
            </div>
            <p class="mt-1 whitespace-pre-wrap text-sm text-gray-900 dark:text-gray-100">{{ $message->body_redacted }}</p>
        </div>
    @empty
        <p class="text-sm text-gray-500">Belum ada pesan pada percakapan ini.</p>
    @endforelse
</div>
