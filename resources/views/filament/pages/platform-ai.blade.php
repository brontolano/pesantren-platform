<x-filament-panels::page>
    <div class="space-y-6">
        <div class="fi-section rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Ringkasan AI pusat dari pemeriksaan terakhir pada
                <time datetime="{{ $checkedAt->toIso8601String() }}">{{ $checkedAt->format('d M Y, H:i') }}</time>.
                Status provider di bawah berasal dari probe endpoint terjadwal dan circuit-breaker; halaman ini tidak menjalankan inferensi.
            </p>
        </div>

        <section class="po-ai-health" aria-labelledby="platform-ai-heading">
            <div class="po-table-header">
                <div>
                    <p class="po-overline">AI PLATFORM</p>
                    <h2 id="platform-ai-heading">Kesehatan, token, dan gangguan</h2>
                </div>
                <a href="{{ $chatUrl }}" class="po-text-action">Buka Live Chat Pusat <span aria-hidden="true">↗</span></a>
            </div>
            <div class="po-ai-grid">
                @foreach ([
                    'providers' => 'Kesehatan penyedia',
                    'tokens_per_tenant' => 'Token per mitra',
                    'active_incidents' => 'Gangguan AI',
                ] as $key => $label)
                    @php($item = $aiHealth[$key] ?? ['status' => 'unknown', 'detail' => 'Belum ada data', 'source' => 'adapter'])
                    <article class="po-ai-card">
                        <h3>{{ $label }}</h3>
                        <div class="po-ai-status {{ $item['status'] ?? 'unknown' }}">{{ $item['detail'] ?? 'Belum ada data' }}</div>
                        <small>Sumber: {{ $item['source'] ?? 'Belum ditentukan' }}</small>
                    </article>
                @endforeach
            </div>
        </section>

        @php($runtime = $runtimeStatus ?? ['status' => 'unknown', 'detail' => 'Belum ada data'])
        <section class="fi-section rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900" aria-labelledby="platform-ai-runtime-heading">
            <h2 id="platform-ai-runtime-heading" class="text-base font-semibold text-gray-950 dark:text-white">Pemisahan sumber AI</h2>
            <dl class="mt-3 grid gap-3 sm:grid-cols-3 text-sm">
                <div><dt class="text-gray-500">AI pusat</dt><dd class="font-medium text-gray-900 dark:text-white">{{ $runtime['status'] === 'central' ? 'Aktif sebagai runtime pusat' : 'Belum ada data' }}</dd></div>
                <div><dt class="text-gray-500">AI mandiri tenant</dt><dd class="font-medium text-gray-900 dark:text-white">Dikelola terpisah per tenant</dd></div>
                <div><dt class="text-gray-500">Aturan fallback</dt><dd class="font-medium text-gray-900 dark:text-white">Mandiri gagal → rekomendasi AI pusat</dd></div>
            </dl>
            <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">{{ $runtime['detail'] ?? 'Belum ada data' }} Semua permintaan tetap melewati AiGateway.</p>
        </section>

        @php($providerRows = collect($aiHealth['providers']['metadata']['providers'] ?? []))
        @if ($providerRows->isNotEmpty())
            <section class="fi-section rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900" aria-labelledby="platform-ai-providers-heading">
                <div>
                    <h2 id="platform-ai-providers-heading" class="text-base font-semibold text-gray-950 dark:text-white">Detail provider AI</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Probe ringan dijalankan oleh scheduler; halaman ini tidak mengirim prompt ke provider.</p>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[940px] text-left text-sm">
                        <thead class="border-b border-gray-200 text-xs uppercase tracking-wide text-gray-500 dark:border-gray-700">
                            <tr>
                                <th class="px-2 py-2 font-medium">Provider</th>
                                <th class="px-2 py-2 font-medium">Status</th>
                                <th class="px-2 py-2 font-medium">Latency</th>
                                <th class="px-2 py-2 font-medium">Model</th>
                                <th class="px-2 py-2 font-medium">Circuit</th>
                                <th class="px-2 py-2 font-medium">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($providerRows as $providerName => $provider)
                                <tr>
                                    <td class="px-2 py-3 font-medium text-gray-950 dark:text-white">{{ $providerName }}</td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">{{ ($provider['status'] ?? 'unknown') === 'ok' ? 'Sehat' : 'Belum Ada Data / Error' }}</td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">{{ isset($provider['latency_ms']) ? $provider['latency_ms'].' ms' : 'Belum Ada Data' }}</td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">{{ isset($provider['models_count']) ? number_format((int) $provider['models_count'], 0, ',', '.') : 'Belum Ada Data' }}</td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">{{ $provider['circuit'] ?? 'Belum Ada Data' }}</td>
                                    <td class="px-2 py-3 text-gray-500 dark:text-gray-400">{{ $provider['detail'] ?? 'Belum Ada Data' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @php($tenantProviderRows = collect($aiHealth['providers']['metadata']['tenant_providers'] ?? []))
        @if ($tenantProviderRows->isNotEmpty())
            <section class="fi-section rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900" aria-labelledby="platform-ai-tenant-providers-heading">
                <div>
                    <h2 id="platform-ai-tenant-providers-heading" class="text-base font-semibold text-gray-950 dark:text-white">Health AI mandiri per mitra</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Status dibaca dari pemeriksaan terjadwal provider tenant; membuka dashboard tidak mengirim request baru.</p>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="border-b border-gray-200 text-xs uppercase tracking-wide text-gray-500 dark:border-gray-700">
                            <tr>
                                <th class="px-2 py-2 font-medium">Mitra</th>
                                <th class="px-2 py-2 font-medium">Provider</th>
                                <th class="px-2 py-2 font-medium">Status</th>
                                <th class="px-2 py-2 font-medium">Model</th>
                                <th class="px-2 py-2 font-medium">Pemeriksaan</th>
                                <th class="px-2 py-2 font-medium">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($tenantProviderRows as $tenantProvider)
                                <tr>
                                    <td class="px-2 py-3 font-medium text-gray-950 dark:text-white">{{ $tenantProvider['tenant_name'] }}</td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">{{ $tenantProvider['provider'] }}</td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">{{ match ($tenantProvider['status']) { 'ok' => 'Sehat', 'stale' => 'Kedaluwarsa', 'error' => 'Gagal', 'skipped' => 'Dilewati', default => 'Belum ada data' } }}</td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">{{ $tenantProvider['models_count'] > 0 ? number_format((int) $tenantProvider['models_count'], 0, ',', '.') : 'Belum ada data' }}</td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">{{ $tenantProvider['last_health_at'] ? \Illuminate\Support\Carbon::parse($tenantProvider['last_health_at'])->format('d M Y H:i') : 'Belum diperiksa' }}</td>
                                    <td class="px-2 py-3 text-gray-500 dark:text-gray-400">{{ $tenantProvider['detail'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @php($tokenTenants = collect($aiHealth['tokens_per_tenant']['metadata']['tenants'] ?? []))
        @if ($tokenTenants->isNotEmpty())
            <section class="fi-section rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900" aria-labelledby="platform-ai-tokens-heading">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="platform-ai-tokens-heading" class="text-base font-semibold text-gray-950 dark:text-white">Token AI per mitra</h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Periode {{ data_get($aiHealth, 'tokens_per_tenant.metadata.period.label', 'bulan berjalan') }}. Token masuk dan keluar dijumlahkan dari event AI tenant.</p>
                    </div>
                    <span class="text-xs text-gray-500">{{ $tokenTenants->where('status', 'ok')->count() }} terukur · {{ $tokenTenants->where('status', '!=', 'ok')->count() }} belum tersedia</span>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[680px] text-left text-sm">
                        <thead class="border-b border-gray-200 text-xs uppercase tracking-wide text-gray-500 dark:border-gray-700">
                            <tr>
                                <th class="px-2 py-2 font-medium">Mitra</th>
                                <th class="px-2 py-2 font-medium">Status data</th>
                                <th class="px-2 py-2 font-medium">Total token</th>
                                <th class="px-2 py-2 font-medium">AI pusat</th>
                                <th class="px-2 py-2 font-medium">AI mandiri</th>
                                <th class="px-2 py-2 font-medium">Belum terklasifikasi</th>
                                <th class="px-2 py-2 font-medium">Permintaan</th>
                                <th class="px-2 py-2 font-medium">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($tokenTenants as $tenantToken)
                                <tr>
                                    <td class="px-2 py-3 font-medium text-gray-950 dark:text-white">{{ $tenantToken['tenant_name'] }}</td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">{{ $tenantToken['status'] === 'ok' ? 'Terukur' : 'Belum Ada Data' }}</td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">{{ isset($tenantToken['total_tokens']) ? number_format((int) $tenantToken['total_tokens'], 0, ',', '.') : 'Belum Ada Data' }}</td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">{{ isset($tenantToken['central_tokens']) ? number_format((int) $tenantToken['central_tokens'], 0, ',', '.') : 'Belum Ada Data' }}</td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">{{ isset($tenantToken['independent_tokens']) ? number_format((int) $tenantToken['independent_tokens'], 0, ',', '.') : 'Belum Ada Data' }}</td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">{{ isset($tenantToken['unclassified_tokens']) ? number_format((int) $tenantToken['unclassified_tokens'], 0, ',', '.') : 'Belum Ada Data' }}</td>
                                    <td class="px-2 py-3 text-gray-600 dark:text-gray-300">{{ isset($tenantToken['requests']) ? number_format((int) $tenantToken['requests'], 0, ',', '.') : 'Belum Ada Data' }}</td>
                                    <td class="px-2 py-3 text-gray-500 dark:text-gray-400">{{ $tenantToken['detail'] ?? 'Belum Ada Data' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <div class="fi-section rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">Batas saat ini</h2>
            <ul class="mt-3 list-disc space-y-2 ps-5 text-sm text-gray-600 dark:text-gray-300">
                <li>Probe endpoint hanya memeriksa kesehatan ringan provider melalui gateway AI; model tidak diberi prompt dari halaman ini.</li>
                <li>Token per mitra dibaca bulanan dari event AI tenant dan akan tetap tampil sebagai Belum Ada Data bila tabel atau koneksi tenant belum siap.</li>
                <li>Live Chat Pusat dapat ditinjau dari inbox, tetapi AI tetap default OFF sampai provider dan knowledge disetujui pada runtime.</li>
            </ul>
        </div>
    </div>
</x-filament-panels::page>
