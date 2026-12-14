<div class="space-y-3">
    @forelse ($references as $reference)
        <div class="rounded-xl border border-gray-200 p-3 dark:border-gray-700">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-semibold text-gray-900 dark:text-gray-100">
                    {{ $reference->article?->title ?: 'Artikel tidak tersedia' }}
                </span>
                <span class="text-xs text-gray-500">
                    {{ $reference->version === 'published' ? 'Terbit' : 'Draf' }}
                </span>
            </div>
            <p class="mt-1 text-xs text-gray-500">Pemakaian: {{ $reference->usage }}</p>
        </div>
    @empty
        <p class="text-sm text-gray-500">Media ini belum dipakai artikel mana pun.</p>
    @endforelse
</div>
