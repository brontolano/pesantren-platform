<div class="space-y-4" data-central-article-revisions>
    @forelse ($revisions as $revision)
        @php($snapshot = (array) ($revision->snapshot ?? []))
        <article class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="font-semibold text-gray-950 dark:text-white">Revisi #{{ $revision->revision_number }}</span>
                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700 dark:bg-gray-800 dark:text-gray-200">{{ $revision->version }}</span>
                    <span class="text-xs text-gray-500">{{ $revision->event }}</span>
                </div>
                <time class="text-xs text-gray-500" datetime="{{ optional($revision->created_at)->toIso8601String() }}">
                    {{ optional($revision->created_at)->format('d M Y H:i') }} WIB
                </time>
            </div>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                Oleh: {{ $revision->actor?->name ?: 'Sistem / akun yang sudah dihapus' }}
            </p>
            <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                <div><dt class="font-medium text-gray-500">Judul</dt><dd class="text-gray-900 dark:text-white">{{ $snapshot['title'] ?? 'Tanpa judul' }}</dd></div>
                <div><dt class="font-medium text-gray-500">Status</dt><dd class="text-gray-900 dark:text-white">{{ $snapshot['status'] ?? '—' }}</dd></div>
            </dl>
            @if (filled($snapshot['content'] ?? null))
                <details class="mt-3">
                    <summary class="cursor-pointer text-sm font-medium text-primary-600">Lihat ringkasan isi</summary>
                    <p class="mt-2 whitespace-pre-line text-sm text-gray-600 dark:text-gray-300">
                        {{ \Illuminate\Support\Str::limit(strip_tags((string) $snapshot['content']), 500) }}
                    </p>
                </details>
            @endif
        </article>
    @empty
        <p class="text-sm text-gray-600 dark:text-gray-300">Belum ada riwayat revisi tersimpan.</p>
    @endforelse
</div>
