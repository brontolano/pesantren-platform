<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CentralChatResponseStatistics;
use App\Support\CentralChatAccess;
use App\Support\PlatformNavigation;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformChatResponseStatisticsController extends Controller
{
    public function index(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        $user = $this->guard($request);
        $page=base_path('frontend/central/out/platform/chat-statistics/index.html'); if(is_file($page)&&!$request->header('X-Inertia')){ $html=str_replace('</head>','<meta name="csrf-token" content="'.e(csrf_token()).'"></head>',file_get_contents($page)); return response($html)->header('Cache-Control','private, no-store'); }
        $month = $this->month($request->string('month')->toString());

        return Inertia::render('Platform/ChatResponseStatistics', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('chat'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'month' => $month->format('Y-m'),
            'report' => app(CentralChatResponseStatistics::class)->forMonth($month),
            'actions' => [
                'index' => url('/platform/statistik-respons-cs'),
                'csv' => url('/platform/statistik-respons-cs/export.csv'),
                'pdf' => url('/platform/statistik-respons-cs/export.pdf'),
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $this->guard($request); return response()->json(['ok'=>true,'data'=>['report'=>app(CentralChatResponseStatistics::class)->forMonth($this->month($request->string('month')->toString()))]])->header('Cache-Control','private,no-store');
    }

    public function exportCsv(Request $request)
    {
        $this->guard($request);
        $report = $this->report($request);
        $filename = 'statistik-respons-cs-'.$report['month'].'.csv';

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Bulan', 'Zona waktu', 'Chat masuk', 'Mendapat respons', 'Belum terjawab', 'Memenuhi SLA', 'Kepatuhan SLA', 'Rata-rata respons (menit)']);
            fputcsv($out, [
                $report['period_label'], $report['timezone'], $report['totals']['incoming_chats'],
                $report['totals']['responded_chats'], $report['totals']['unanswered_chats'],
                $report['totals']['within_sla_chats'], $report['totals']['sla_rate_percent'] === null ? '' : $report['totals']['sla_rate_percent'].'%',
                $this->minutes($report['totals']['average_response_seconds']),
            ]);
            fputcsv($out, []);
            fputcsv($out, ['Admin', 'Chat terjawab', 'Memenuhi SLA', 'Kepatuhan SLA', 'Rata-rata respons (menit)']);
            foreach ($report['by_agent'] as $agent) {
                fputcsv($out, [$agent['agent_name'], $agent['responded_chats'], $agent['within_sla_chats'], $agent['sla_rate_percent'] === null ? '' : $agent['sla_rate_percent'].'%', $this->minutes($agent['average_response_seconds'])]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Tanggal', 'Chat masuk', 'Mendapat respons', 'Belum terjawab', 'Memenuhi SLA', 'Kepatuhan SLA', 'Rata-rata respons (menit)']);
            foreach ($report['daily'] as $day) {
                fputcsv($out, [$day['date'], $day['incoming_chats'], $day['responded_chats'], $day['unanswered_chats'], $day['within_sla_chats'], $day['sla_rate_percent'] === null ? '' : $day['sla_rate_percent'].'%', $this->minutes($day['average_response_seconds'])]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request)
    {
        $this->guard($request);
        $report = $this->report($request);
        $filename = 'statistik-respons-cs-'.$report['month'];

        if (class_exists('Barryvdh\\DomPDF\\Facade\\Pdf')) {
            return \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.platform-chat-response-statistics', ['report' => $report])->setPaper('a4')->download($filename.'.pdf');
        }

        return response()->streamDownload(fn () => print view('reports.platform-chat-response-statistics', ['report' => $report])->render(), $filename.'.html', ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    private function guard(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && CentralChatAccess::can($user), 403);

        return $user;
    }

    private function report(Request $request): array
    {
        return app(CentralChatResponseStatistics::class)->forMonth($this->month($request->string('month')->toString()));
    }

    private function month(string $value): CarbonImmutable
    {
        return preg_match('/^\d{4}-\d{2}$/', $value) === 1
            ? CarbonImmutable::createFromFormat('!Y-m-d', $value.'-01', CentralChatResponseStatistics::TIMEZONE)
            : CarbonImmutable::now(CentralChatResponseStatistics::TIMEZONE)->startOfMonth();
    }

    private function minutes(?int $seconds): string
    {
        return $seconds === null ? '' : number_format($seconds / 60, 1, ',', '.');
    }
}
