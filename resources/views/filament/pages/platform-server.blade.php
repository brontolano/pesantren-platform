<x-filament-panels::page>
    <div class="space-y-6">
        <div class="fi-section rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Data dibaca dari pemeriksaan pusat terakhir pada
                <time datetime="{{ $checkedAt->toIso8601String() }}">{{ $checkedAt->format('d M Y, H:i') }}</time>.
                Angka yang belum memiliki sumber terukur tidak ditampilkan sebagai kondisi sehat.
            </p>
        </div>

        <section class="po-tech-health" aria-labelledby="platform-server-heading">
            <div class="po-table-header">
                <div>
                    <p class="po-overline">SERVER PLATFORM</p>
                    <h2 id="platform-server-heading">Kondisi layanan dan resource</h2>
                </div>
            </div>
            <div class="po-tech-grid">
                @foreach ($serverHealth as $key => $item)
                    @php
                        $label = match ($key) {
                            'storage_total' => 'Storage total',
                            'storage_per_tenant' => 'Storage per mitra',
                            'online_accounts_5min' => 'Akun online 5 menit',
                            default => ucfirst(str_replace('_', ' ', $key)),
                        };
                    @endphp
                    <article class="po-tech-card {{ ($item['status'] ?? 'unknown') === 'unknown' ? 'is-unknown' : '' }}">
                        <div class="po-tech-label">{{ $label }}</div>
                        <div class="po-tech-status {{ $item['status'] ?? 'unknown' }}">
                            @if (($item['status'] ?? 'unknown') !== 'unknown' && isset($item['value']) && is_scalar($item['value']))
                                <span class="po-tech-value">{{ $item['value'] }} <small>{{ $item['unit'] ?? '' }}</small></span>
                            @elseif (($item['status'] ?? 'unknown') === 'unknown')
                                <span class="po-tech-value">Belum ada data</span>
                            @else
                                <span class="po-tech-value">{{ $item['detail'] ?? 'Belum ada data' }}</span>
                            @endif
                        </div>
                        @if (($item['status'] ?? 'unknown') === 'unknown' && ! empty($item['detail']))
                            <small class="po-tech-detail">{{ $item['detail'] }}</small>
                        @endif
                        <small class="po-tech-source">
                            Sumber: {{ $item['source'] ?? 'Belum ditentukan' }}
                            @if (($item['status'] ?? null) === 'stale')
                                · Data basi
                            @endif
                            @if (! empty($item['measured_at']))
                                · Diukur {{ \Illuminate\Support\Carbon::parse($item['measured_at'])->format('d M Y H:i:s') }}
                            @endif
                        </small>
                    </article>
                @endforeach
            </div>
        </section>

        @php($metricHistory = $metricHistory ?? [])
        <section class="fi-section rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900" aria-labelledby="platform-traffic-heading">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">TELEMETRI PLATFORM</p>
                    <h2 id="platform-traffic-heading" class="mt-1 text-base font-semibold text-gray-950 dark:text-white">Grafik penggunaan</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Rentang aktif: {{ $metricRange }}. Grafik hanya menggambar sample yang tersedia dari adapter terukur.</p>
                </div>
                <div class="flex gap-1" role="group" aria-label="Rentang grafik">
                    @foreach (['24h' => '24 jam', '7d' => '7 hari', '30d' => '30 hari'] as $rangeKey => $rangeLabel)
                        <button type="button" wire:click="setMetricRange('{{ $rangeKey }}')" class="rounded-lg border px-3 py-2 text-xs {{ $metricRange === $rangeKey ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-gray-200 text-gray-600' }}">{{ $rangeLabel }}</button>
                    @endforeach
                </div>
            </div>
            <div class="mt-4 grid gap-3 md:grid-cols-3">
                @foreach (['site_visits_central' => 'Kunjungan situs pusat', 'site_visits_tenants' => 'Kunjungan seluruh situs tenant', 'application_requests' => 'Permintaan aplikasi', 'bandwidth' => 'Bandwidth'] as $metricKey => $metricLabel)
                    @php($metric = $metricHistory[$metricKey] ?? ['status' => 'unknown', 'points' => [], 'detail' => 'Belum ada data.'])
                    <article class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                        <h3 class="text-sm font-semibold text-gray-950 dark:text-white">{{ $metricLabel }}</h3>
                        @if (($metric['status'] ?? 'unknown') === 'ok' && ! empty($metric['points']))
                            <svg viewBox="0 0 100 44" role="img" aria-label="{{ $metricLabel }} {{ $metricRange }}" class="mt-3 h-24 w-full text-blue-600">
                                <polyline points="{{ $metric['svg_points'] ?? '' }}" fill="none" stroke="currentColor" stroke-width="1.8" vector-effect="non-scaling-stroke" />
                            </svg>
                            <p class="mt-2 text-sm text-gray-700 dark:text-gray-200">Puncak {{ number_format((float) ($metric['max_value'] ?? 0), 2, ',', '.') }} {{ $metric['unit'] ?? '' }}</p>
                            <small class="text-gray-500">{{ $metric['detail'] }} · {{ $metric['source'] }}</small>
                        @else
                            <p class="mt-4 text-sm font-medium text-gray-500">Belum Ada Data</p>
                            <small class="text-gray-500">{{ $metric['detail'] ?? 'Belum ada sample pada rentang ini.' }}</small>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>

        @php($storageTenants = collect($serverHealth['storage_per_tenant']['metadata']['tenants'] ?? []))
        @if ($storageTenants->isNotEmpty())
            <section class="fi-section rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900" aria-labelledby="platform-storage-tenants-heading">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="platform-storage-tenants-heading" class="text-base font-semibold text-gray-950 dark:text-white">Rincian storage per mitra</h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Footprint dihitung dari file, database, dan kuota yang terbaca pada sample scheduler terakhir.</p>
                    </div>
                    <span class="text-xs text-gray-500">{{ $storageTenants->where('status', 'ok')->count() }} terukur · {{ $storageTenants->where('status', '!=', 'ok')->count() }} belum tersedia</span>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[680px] text-left text-sm">
                        <thead class="border-b border-gray-200 text-xs uppercase tracking-wide text-gray-500 dark:border-gray-700">
                            <tr>
                                <th class="px-2 py-2 font-medium">Mitra</th>
                                <th class="px-2 py-2 font-medium">Status data</th>
                                <th class="px-2 py-2 font-medium">Footprint</th>
                                <th class="px-2 py-2 font-medium">Kuota terpakai</th>
                                <th class="px-2 py-2 font-medium">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($storageTenants as $tenantStorage)
                                <tr>
                                    <td class="px-2 py-3 font-medium text-gray-950 dark:text-white">{{ $tenantStorage['tenant_name'] }}</td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">{{ $tenantStorage['status'] === 'ok' ? 'Terukur' : 'Belum Ada Data' }}</td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">
                                        {{ isset($tenantStorage['footprint_bytes']) ? \App\Services\StorageQuotaService::humanBytes((int) $tenantStorage['footprint_bytes']) : 'Belum Ada Data' }}
                                    </td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">
                                        @if (isset($tenantStorage['quota_percent']))
                                            {{ $tenantStorage['quota_percent'] }}% dari {{ $tenantStorage['quota_gb'] }} GB
                                        @else
                                            Belum Ada Data
                                        @endif
                                    </td>
                                    <td class="px-2 py-3 text-gray-500 dark:text-gray-400">{{ $tenantStorage['detail'] ?? 'Belum Ada Data' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="fi-section rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900" aria-labelledby="platform-runtime-heading">
            <h2 id="platform-runtime-heading" class="text-base font-semibold text-gray-950 dark:text-white">Heartbeat runtime</h2>
            <div class="mt-4 grid gap-3 md:grid-cols-2">
                @foreach (collect($checks)->concat($runtime) as $service)
                    <article class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                        <div class="flex items-center justify-between gap-3">
                            <strong class="text-sm text-gray-900 dark:text-white">{{ $service['label'] }}</strong>
                            <span class="text-xs text-gray-500">{{ $service['status'] }}</span>
                        </div>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $service['detail'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>
    </div>
</x-filament-panels::page>
