<x-filament-panels::page>
    <div class="fi-section rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
        <p class="text-sm text-gray-600 dark:text-gray-300">
            Hasil ini berasal dari pemeriksaan scheduler setiap lima menit. Membuka halaman tidak menjalankan probe jaringan baru.
            Domain yang belum diperiksa ditampilkan sebagai <strong>Belum Ada Data</strong>.
        </p>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
