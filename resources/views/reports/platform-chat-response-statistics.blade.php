<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Statistik Respons Customer Service — {{ $report['period_label'] }}</title>
    <style>
        @page { margin: 18mm; }
        body { color: #172033; font-family: Arial, sans-serif; font-size: 11px; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        p { color: #566174; margin: 0 0 18px; }
        table { border-collapse: collapse; margin: 0 0 20px; width: 100%; }
        th, td { border: 1px solid #d6dbe3; padding: 7px; text-align: left; }
        th { background: #f0f3f7; }
        .number { text-align: right; }
    </style>
</head>
<body>
    <h1>Statistik Respons Customer Service</h1>
    <p>Periode {{ $report['period_label'] }} · Zona waktu {{ $report['timezone'] }} · SLA {{ $report['sla_minutes'] }} menit selama jam layanan.</p>

    <table>
        <thead>
            <tr><th>Chat masuk</th><th>Mendapat respons</th><th>Belum terjawab</th><th>Memenuhi SLA</th><th>Kepatuhan SLA</th><th>Rata-rata respons</th></tr>
        </thead>
        <tbody>
            <tr>
                <td class="number">{{ $report['totals']['incoming_chats'] }}</td>
                <td class="number">{{ $report['totals']['responded_chats'] }}</td>
                <td class="number">{{ $report['totals']['unanswered_chats'] }}</td>
                <td class="number">{{ $report['totals']['within_sla_chats'] }}</td>
                <td class="number">{{ $report['totals']['sla_rate_percent'] === null ? 'Belum ada data' : number_format($report['totals']['sla_rate_percent'], 1, ',', '.').'%' }}</td>
                <td class="number">{{ $report['totals']['average_response_seconds'] === null ? 'Belum ada data' : number_format($report['totals']['average_response_seconds'] / 60, 1, ',', '.').' menit' }}</td>
            </tr>
        </tbody>
    </table>

    <h2>Tren Harian</h2>
    <table>
        <thead><tr><th>Tanggal</th><th>Chat masuk</th><th>Mendapat respons</th><th>Belum terjawab</th><th>Memenuhi SLA</th><th>Kepatuhan SLA</th><th>Rata-rata respons</th></tr></thead>
        <tbody>
            @foreach ($report['daily'] as $day)
                <tr>
                    <td>{{ $day['date'] }}</td>
                    <td class="number">{{ $day['incoming_chats'] }}</td>
                    <td class="number">{{ $day['responded_chats'] }}</td>
                    <td class="number">{{ $day['unanswered_chats'] }}</td>
                    <td class="number">{{ $day['within_sla_chats'] }}</td>
                    <td class="number">{{ $day['sla_rate_percent'] === null ? 'Belum ada data' : number_format($day['sla_rate_percent'], 1, ',', '.').'%' }}</td>
                    <td class="number">{{ $day['average_response_seconds'] === null ? 'Belum ada data' : number_format($day['average_response_seconds'] / 60, 1, ',', '.').' menit' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Perbandingan Admin Customer Service</h2>
    <table>
        <thead><tr><th>Admin</th><th>Chat terjawab</th><th>Memenuhi SLA</th><th>Kepatuhan SLA</th><th>Rata-rata respons</th></tr></thead>
        <tbody>
            @forelse ($report['by_agent'] as $agent)
                <tr>
                    <td>{{ $agent['agent_name'] }}</td>
                    <td class="number">{{ $agent['responded_chats'] }}</td>
                    <td class="number">{{ $agent['within_sla_chats'] }}</td>
                    <td class="number">{{ $agent['sla_rate_percent'] === null ? 'Belum ada data' : number_format($agent['sla_rate_percent'], 1, ',', '.').'%' }}</td>
                    <td class="number">{{ $agent['average_response_seconds'] === null ? 'Belum ada data' : number_format($agent['average_response_seconds'] / 60, 1, ',', '.').' menit' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada data respons petugas pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
