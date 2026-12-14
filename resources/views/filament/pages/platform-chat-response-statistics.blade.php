<x-filament-panels::page>
    <div class="space-y-6">
        <div class="fi-section rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        Laporan bulanan berbasis zona waktu {{ $timezone }}. SLA respons pertama berlaku selama jam layanan petugas.
                    </p>
                </div>
                <label class="text-sm font-medium text-gray-700 dark:text-gray-200">
                    Bulan laporan
                    <input
                        type="month"
                        wire:model.live="month"
                        class="mt-1 block rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-800"
                        aria-label="Bulan laporan statistik respons"
                    >
                </label>
            </div>
        </div>

        <section aria-labelledby="response-stats-heading">
            <div class="mb-3">
                <p class="po-overline">CUSTOMER SERVICE</p>
                <h2 id="response-stats-heading" class="text-lg font-semibold text-gray-950 dark:text-white">
                    Respons {{ $period_label }}
                </h2>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                @foreach ([
                    'incoming_chats' => ['Chat masuk', 'bg-slate-50 dark:bg-slate-900/40'],
                    'responded_chats' => ['Mendapat respons', 'bg-blue-50 dark:bg-blue-900/20'],
                    'within_sla_chats' => ['Memenuhi SLA', 'bg-emerald-50 dark:bg-emerald-900/20'],
                    'unanswered_chats' => ['Belum terjawab', 'bg-amber-50 dark:bg-amber-900/20'],
                    'sla_rate_percent' => ['Kepatuhan SLA', 'bg-violet-50 dark:bg-violet-900/20'],
                ] as $key => [$label, $class])
                    <article class="rounded-xl border border-gray-200 p-4 {{ $class }} dark:border-gray-700">
                        <p class="text-sm text-gray-600 dark:text-gray-300">{{ $label }}</p>
                        <p class="mt-2 text-2xl font-semibold text-gray-950 dark:text-white">
                            @if ($key === 'sla_rate_percent')
                                {{ $totals[$key] === null ? 'Belum ada data' : number_format($totals[$key], 1, ',', '.').'%' }}
                            @else
                                {{ number_format((int) ($totals[$key] ?? 0), 0, ',', '.') }}
                            @endif
                        </p>
                    </article>
                @endforeach
            </div>
        </section>

        @php
            $dailyChartWidth = 760;
            $dailyChartHeight = 280;
            $dailyPlotLeft = 46;
            $dailyPlotRight = 16;
            $dailyPlotTop = 24;
            $dailyPlotBottom = 42;
            $dailyPlotWidth = $dailyChartWidth - $dailyPlotLeft - $dailyPlotRight;
            $dailyPlotHeight = $dailyChartHeight - $dailyPlotTop - $dailyPlotBottom;
            $dailyMax = max(1, (int) (collect($daily)->max('incoming_chats') ?? 0));
            $dailyCount = count($daily);
            $dailyLines = [];
            $dailyPoints = [];
            $dailySeries = [
                'incoming_chats' => 'Chat masuk',
                'responded_chats' => 'Mendapat respons',
                'unanswered_chats' => 'Belum terjawab',
            ];
            foreach ($daily as $index => $day) {
                $x = $dailyPlotLeft + ($dailyCount > 1 ? ($index / ($dailyCount - 1)) * $dailyPlotWidth : $dailyPlotWidth / 2);
                $point = ['date' => $day['date'], 'x' => $x];
                foreach (array_keys($dailySeries) as $key) {
                    $value = (int) ($day[$key] ?? 0);
                    $point[$key] = [
                        'value' => $value,
                        'y' => $dailyPlotTop + $dailyPlotHeight - (($value / $dailyMax) * $dailyPlotHeight),
                    ];
                    $dailyLines[$key][] = sprintf('%.2f,%.2f', $x, $point[$key]['y']);
                }
                $dailyPoints[] = $point;
            }
            foreach (array_keys($dailySeries) as $key) {
                $dailyLines[$key] = implode(' ', $dailyLines[$key] ?? []);
            }
            $dailyLabelIndexes = array_values(array_unique(array_filter([
                0,
                $dailyCount > 1 ? 7 : null,
                $dailyCount > 1 ? 14 : null,
                $dailyCount > 1 ? 21 : null,
                $dailyCount > 1 ? $dailyCount - 1 : null,
            ], fn ($index) => $index !== null && $index < $dailyCount)));
            $agentChartWidth = 760;
            $agentLabelX = 12;
            $agentBarX = 220;
            $agentBarWidth = 490;
            $agentRowHeight = 66;
            $agentMax = max(1, (int) (collect($by_agent)->max('responded_chats') ?? 0));
            $agentChartHeight = max(160, (count($by_agent) * $agentRowHeight) + 34);
        @endphp

        <style>
            .pc-stat-chart-point { cursor: pointer; outline: none; }
            .pc-stat-chart-point circle { transition: r .15s ease, stroke-width .15s ease; }
            .pc-stat-chart-point:hover circle,
            .pc-stat-chart-point:focus circle { r: 5; stroke: #172033; stroke-width: 2; }
            .pc-stat-chart-grid { stroke: #d6dbe3; stroke-dasharray: 3 4; }
            .pc-stat-chart-axis { fill: #667085; font-size: 11px; }
            .pc-stat-line-incoming { stroke: #2563eb; }
            .pc-stat-line-responded { stroke: #059669; }
            .pc-stat-line-unanswered { stroke: #d97706; }
            .pc-stat-bar-responded { fill: #2563eb; }
            .pc-stat-bar-sla { fill: #7c3aed; }
        </style>

        <section class="grid gap-4 xl:grid-cols-2" aria-labelledby="response-charts-heading">
            <h2 id="response-charts-heading" class="sr-only">Grafik statistik respons</h2>
            <article class="fi-section rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900 xl:col-span-2">
                <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-gray-950 dark:text-white">Tren respons harian</h3>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Jumlah chat masuk, mendapat respons, dan belum terjawab per hari.</p>
                    </div>
                    <div class="flex flex-wrap gap-x-4 gap-y-2 text-xs text-gray-600 dark:text-gray-300" aria-label="Legenda tren harian">
                        <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-blue-600" aria-hidden="true"></i>Chat masuk</span>
                        <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-emerald-600" aria-hidden="true"></i>Mendapat respons</span>
                        <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-amber-600" aria-hidden="true"></i>Belum terjawab</span>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <svg viewBox="0 0 {{ $dailyChartWidth }} {{ $dailyChartHeight }}" class="h-auto min-w-[620px] w-full" role="img" aria-labelledby="daily-chart-title daily-chart-description">
                        <title id="daily-chart-title">Tren respons harian {{ $period_label }}</title>
                        <desc id="daily-chart-description">Grafik garis jumlah chat masuk, mendapat respons, dan belum terjawab setiap hari selama {{ $period_label }}. Titik grafik dapat difokuskan dengan keyboard untuk membaca nilainya.</desc>
                        <g aria-hidden="true">
                            <line x1="{{ $dailyPlotLeft }}" y1="{{ $dailyPlotTop }}" x2="{{ $dailyPlotLeft + $dailyPlotWidth }}" y2="{{ $dailyPlotTop }}" class="pc-stat-chart-grid" />
                            <line x1="{{ $dailyPlotLeft }}" y1="{{ $dailyPlotTop + $dailyPlotHeight / 2 }}" x2="{{ $dailyPlotLeft + $dailyPlotWidth }}" y2="{{ $dailyPlotTop + $dailyPlotHeight / 2 }}" class="pc-stat-chart-grid" />
                            <line x1="{{ $dailyPlotLeft }}" y1="{{ $dailyPlotTop + $dailyPlotHeight }}" x2="{{ $dailyPlotLeft + $dailyPlotWidth }}" y2="{{ $dailyPlotTop + $dailyPlotHeight }}" class="pc-stat-chart-grid" />
                            <text x="8" y="{{ $dailyPlotTop + 4 }}" class="pc-stat-chart-axis">{{ $dailyMax }}</text>
                            <text x="18" y="{{ $dailyPlotTop + $dailyPlotHeight / 2 + 4 }}" class="pc-stat-chart-axis">{{ (int) ceil($dailyMax / 2) }}</text>
                            <text x="28" y="{{ $dailyPlotTop + $dailyPlotHeight + 4 }}" class="pc-stat-chart-axis">0</text>
                        </g>
                        @foreach (['incoming_chats' => 'pc-stat-line-incoming', 'responded_chats' => 'pc-stat-line-responded', 'unanswered_chats' => 'pc-stat-line-unanswered'] as $key => $lineClass)
                            <polyline points="{{ $dailyLines[$key] }}" fill="none" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" class="{{ $lineClass }}" />
                        @endforeach
                        @foreach ($dailyPoints as $point)
                            @foreach ($dailySeries as $key => $seriesLabel)
                                <g class="pc-stat-chart-point" tabindex="0" role="img" aria-label="{{ $point['date'] }} — {{ $seriesLabel }}: {{ $point[$key]['value'] }}">
                                    <title>{{ $point['date'] }} — {{ $seriesLabel }}: {{ $point[$key]['value'] }}</title>
                                    <circle cx="{{ $point['x'] }}" cy="{{ $point[$key]['y'] }}" r="3.5" class="{{ $key === 'incoming_chats' ? 'fill-blue-600' : ($key === 'responded_chats' ? 'fill-emerald-600' : 'fill-amber-600') }}" />
                                </g>
                            @endforeach
                        @endforeach
                        <g aria-hidden="true">
                            @foreach ($dailyLabelIndexes as $index)
                                <text x="{{ $dailyPoints[$index]['x'] }}" y="{{ $dailyChartHeight - 12 }}" text-anchor="middle" class="pc-stat-chart-axis">{{ substr($dailyPoints[$index]['date'], 8, 2) }}</text>
                            @endforeach
                        </g>
                    </svg>
                </div>
            </article>

            <article class="fi-section rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900 xl:col-span-2">
                <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-gray-950 dark:text-white">Perbandingan kinerja Admin CS</h3>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Jumlah chat terjawab dibandingkan dengan chat yang memenuhi SLA 15 menit.</p>
                    </div>
                    <div class="flex gap-4 text-xs text-gray-600 dark:text-gray-300" aria-label="Legenda perbandingan Admin CS">
                        <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-sm bg-blue-600" aria-hidden="true"></i>Chat terjawab</span>
                        <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-sm bg-violet-600" aria-hidden="true"></i>Memenuhi SLA</span>
                    </div>
                </div>
                @if (count($by_agent) > 0)
                    <div class="overflow-x-auto">
                        <svg viewBox="0 0 {{ $agentChartWidth }} {{ $agentChartHeight }}" class="h-auto min-w-[620px] w-full" role="img" aria-labelledby="agent-chart-title agent-chart-description">
                            <title id="agent-chart-title">Perbandingan kinerja Admin Customer Service {{ $period_label }}</title>
                            <desc id="agent-chart-description">Grafik batang horizontal membandingkan chat terjawab dan chat yang memenuhi SLA untuk setiap Admin Customer Service. Setiap batang dapat difokuskan dengan keyboard untuk membaca nilainya.</desc>
                            <line x1="{{ $agentBarX }}" y1="10" x2="{{ $agentBarX }}" y2="{{ $agentChartHeight - 10 }}" class="pc-stat-chart-grid" />
                            @foreach ($by_agent as $index => $agent)
                                @php
                                    $agentY = 18 + ($index * $agentRowHeight);
                                    $respondedWidth = ($agent['responded_chats'] / $agentMax) * $agentBarWidth;
                                    $slaWidth = ($agent['within_sla_chats'] / $agentMax) * $agentBarWidth;
                                    $agentName = (string) $agent['agent_name'];
                                @endphp
                                <text x="{{ $agentLabelX }}" y="{{ $agentY + 16 }}" class="pc-stat-chart-axis">{{ $agentName }}</text>
                                <g class="pc-stat-chart-point" tabindex="0" role="img" aria-label="{{ $agentName }} — chat terjawab: {{ $agent['responded_chats'] }}, memenuhi SLA: {{ $agent['within_sla_chats'] }}">
                                    <title>{{ $agentName }} — chat terjawab: {{ $agent['responded_chats'] }}, memenuhi SLA: {{ $agent['within_sla_chats'] }}</title>
                                    <rect x="{{ $agentBarX }}" y="{{ $agentY }}" width="{{ $respondedWidth }}" height="14" rx="4" class="pc-stat-bar-responded" />
                                    <text x="{{ $agentBarX + $respondedWidth + 8 }}" y="{{ $agentY + 11 }}" class="pc-stat-chart-axis">{{ $agent['responded_chats'] }}</text>
                                    <rect x="{{ $agentBarX }}" y="{{ $agentY + 23 }}" width="{{ $slaWidth }}" height="14" rx="4" class="pc-stat-bar-sla" />
                                    <text x="{{ $agentBarX + $slaWidth + 8 }}" y="{{ $agentY + 34 }}" class="pc-stat-chart-axis">{{ $agent['within_sla_chats'] }}</text>
                                </g>
                            @endforeach
                        </svg>
                    </div>
                @else
                    <p class="rounded-lg bg-gray-50 p-6 text-center text-sm text-gray-500 dark:bg-gray-800/50 dark:text-gray-400">Belum ada data per Admin Customer Service pada bulan ini.</p>
                @endif
            </article>
        </section>

        <section class="fi-section overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900" aria-labelledby="response-daily-heading">
            <div class="border-b border-gray-200 p-4 dark:border-gray-700">
                <h2 id="response-daily-heading" class="text-base font-semibold text-gray-950 dark:text-white">Tren Harian</h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Tabel ini menjadi ringkasan aksesibel untuk seluruh hari pada periode laporan.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <caption class="sr-only">Tren harian statistik respons {{ $period_label }}</caption>
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800/60 dark:text-gray-400">
                        <tr>
                            <th scope="col" class="px-4 py-3">Tanggal</th>
                            <th scope="col" class="px-4 py-3">Chat masuk</th>
                            <th scope="col" class="px-4 py-3">Mendapat respons</th>
                            <th scope="col" class="px-4 py-3">Belum terjawab</th>
                            <th scope="col" class="px-4 py-3">Memenuhi SLA</th>
                            <th scope="col" class="px-4 py-3">Kepatuhan SLA</th>
                            <th scope="col" class="px-4 py-3">Rata-rata respons</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($daily as $day)
                            <tr>
                                <th scope="row" class="whitespace-nowrap px-4 py-3 font-medium text-gray-950 dark:text-white">{{ $day['date'] }}</th>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ number_format($day['incoming_chats'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ number_format($day['responded_chats'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ number_format($day['unanswered_chats'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ number_format($day['within_sla_chats'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $day['sla_rate_percent'] === null ? 'Belum ada data' : number_format($day['sla_rate_percent'], 1, ',', '.').'%' }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                    {{ $day['average_response_seconds'] === null ? 'Belum ada data' : number_format($day['average_response_seconds'] / 60, 1, ',', '.').' menit' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="fi-section overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900" aria-labelledby="response-agents-heading">
            <div class="border-b border-gray-200 p-4 dark:border-gray-700">
                <h2 id="response-agents-heading" class="text-base font-semibold text-gray-950 dark:text-white">Perbandingan Admin Customer Service</h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Waktu rata-rata dihitung dari pesan guest pertama sampai respons agent pertama.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800/60 dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-3">Admin</th>
                            <th class="px-4 py-3">Chat terjawab</th>
                            <th class="px-4 py-3">Memenuhi SLA</th>
                            <th class="px-4 py-3">Kepatuhan SLA</th>
                            <th class="px-4 py-3">Rata-rata respons</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($by_agent as $agent)
                            <tr>
                                <td class="px-4 py-3 font-medium text-gray-950 dark:text-white">{{ $agent['agent_name'] }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ number_format($agent['responded_chats'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ number_format($agent['within_sla_chats'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $agent['sla_rate_percent'] === null ? 'Belum ada data' : number_format($agent['sla_rate_percent'], 1, ',', '.').'%' }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                    @if ($agent['average_response_seconds'] === null)
                                        Belum ada data
                                    @else
                                        {{ number_format($agent['average_response_seconds'] / 60, 1, ',', '.') }} menit
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada data respons petugas pada bulan ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <p class="text-xs text-gray-500 dark:text-gray-400">
            Data percakapan pusat dibaca dari koneksi pusat. Statistik agregat tidak menampilkan isi percakapan.
        </p>
    </div>
</x-filament-panels::page>
