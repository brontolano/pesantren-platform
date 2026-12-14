<div class="mx-auto w-full max-w-7xl px-4 pb-4 sm:px-6 lg:px-8">
    <div
        x-data="{ status: 'idle', savedAt: null }"
        x-on:central-article-autosaving.window="status = 'saving'"
        x-on:central-article-autosaved.window="status = 'saved'; savedAt = $event.detail.at"
        x-on:central-article-autosave-failed.window="status = 'error'"
        class="text-sm"
        aria-live="polite"
    >
        <p x-show="status === 'saving'" class="text-amber-700 dark:text-amber-300">Menyimpan…</p>
        <p x-show="status === 'saved'" class="text-emerald-700 dark:text-emerald-300">
            Draf tersimpan pukul <span x-text="savedAt"></span>.
        </p>
        <p x-show="status === 'error'" class="text-rose-700 dark:text-rose-300">
            Gagal menyimpan otomatis. Periksa perubahan lalu tekan Simpan.
        </p>
    </div>
</div>
