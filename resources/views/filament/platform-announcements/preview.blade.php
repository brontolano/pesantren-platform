<div class="space-y-5">
    <div class="flex items-start justify-between gap-4">
        <div>
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Pratinjau pengumuman</p>
            <h2 class="mt-1 text-xl font-semibold text-gray-950 dark:text-white">{{ $announcement->title }}</h2>
        </div>
        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700 dark:bg-white/10 dark:text-gray-200">
            {{ match ($announcement->priority) {
                'mendesak' => 'Mendesak',
                'penting' => 'Penting',
                default => 'Biasa',
            } }}
        </span>
    </div>

    <dl class="grid gap-3 rounded-xl bg-gray-50 p-4 text-sm dark:bg-white/5 sm:grid-cols-2">
        <div>
            <dt class="text-gray-500 dark:text-gray-400">Penerima</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ \App\Filament\Resources\PlatformAnnouncements\PlatformAnnouncementResource::audienceLabel($announcement) }}</dd>
        </div>
        <div>
            <dt class="text-gray-500 dark:text-gray-400">Jenis</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ match ($announcement->category) {
                'teknis' => 'Informasi teknis',
                'pembaruan' => 'Pembaruan layanan',
                default => 'Informasi',
            } }}</dd>
        </div>
        <div>
            <dt class="text-gray-500 dark:text-gray-400">Mulai tampil</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $announcement->published_at?->translatedFormat('d M Y, H:i') ?? 'Saat diterbitkan' }}</dd>
        </div>
        <div>
            <dt class="text-gray-500 dark:text-gray-400">Akhir tampil</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $announcement->ends_at?->translatedFormat('d M Y, H:i') ?? 'Tidak ditentukan' }}</dd>
        </div>
    </dl>

    <div class="whitespace-pre-line rounded-xl border border-gray-200 p-4 text-sm leading-6 text-gray-700 dark:border-white/10 dark:text-gray-200">{{ $announcement->body }}</div>

    @if ($announcement->status === 'draft')
        <p class="text-sm text-gray-500 dark:text-gray-400">Pengumuman ini masih draf. Terbitkan melalui aksi Terbitkan setelah isi dan penerimanya dipastikan benar.</p>
    @endif
</div>
