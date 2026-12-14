<?php

namespace App\Filament\Pages;

use App\Support\CentralChatAccess;
use App\Services\CentralChatResponseStatistics;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;

class PlatformChatResponseStatistics extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?string $navigationLabel = 'Statistik Respons CS';

    protected static string|\UnitEnum|null $navigationGroup = 'Customer Service';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Statistik Respons Customer Service';

    protected static ?string $slug = 'statistik-respons-cs';

    protected string $view = 'filament.pages.platform-chat-response-statistics';

    public string $month = '';

    public static function canAccess(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin'
            && CentralChatAccess::can(auth()->user());
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function mount(): void
    {
        $this->month = now(CentralChatResponseStatistics::TIMEZONE)->format('Y-m');
    }

    /** @return array<string, mixed> */
    public function getViewData(): array
    {
        return $this->report();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportExcel')
                ->label('Ekspor Excel (CSV)')
                ->icon('heroicon-o-table-cells')
                ->color('gray')
                ->action(fn () => $this->exportCsv()),
            Action::make('exportPdf')
                ->label('Ekspor PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->action(fn () => $this->exportPdf()),
        ];
    }

    public function exportCsv()
    {
        $this->guardAccess();
        $report = $this->report();
        $filename = 'statistik-respons-cs-'.$report['month'].'.csv';

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Bulan', 'Zona waktu', 'Chat masuk', 'Mendapat respons', 'Belum terjawab', 'Memenuhi SLA', 'Kepatuhan SLA', 'Rata-rata respons (menit)']);
            fputcsv($out, [
                $report['period_label'],
                $report['timezone'],
                $report['totals']['incoming_chats'],
                $report['totals']['responded_chats'],
                $report['totals']['unanswered_chats'],
                $report['totals']['within_sla_chats'],
                $report['totals']['sla_rate_percent'] === null ? '' : $report['totals']['sla_rate_percent'].'%',
                $this->minutes($report['totals']['average_response_seconds']),
            ]);
            fputcsv($out, []);
            fputcsv($out, ['Admin', 'Chat terjawab', 'Memenuhi SLA', 'Kepatuhan SLA', 'Rata-rata respons (menit)']);
            foreach ($report['by_agent'] as $agent) {
                fputcsv($out, [
                    $agent['agent_name'],
                    $agent['responded_chats'],
                    $agent['within_sla_chats'],
                    $agent['sla_rate_percent'] === null ? '' : $agent['sla_rate_percent'].'%',
                    $this->minutes($agent['average_response_seconds']),
                ]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Tanggal', 'Chat masuk', 'Mendapat respons', 'Belum terjawab', 'Memenuhi SLA', 'Kepatuhan SLA', 'Rata-rata respons (menit)']);
            foreach ($report['daily'] as $day) {
                fputcsv($out, [
                    $day['date'],
                    $day['incoming_chats'],
                    $day['responded_chats'],
                    $day['unanswered_chats'],
                    $day['within_sla_chats'],
                    $day['sla_rate_percent'] === null ? '' : $day['sla_rate_percent'].'%',
                    $this->minutes($day['average_response_seconds']),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf()
    {
        $this->guardAccess();
        $report = $this->report();
        $filename = 'statistik-respons-cs-'.$report['month'];

        if (class_exists('Barryvdh\\DomPDF\\Facade\\Pdf')) {
            return \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.platform-chat-response-statistics', [
                'report' => $report,
            ])->setPaper('a4')->download($filename.'.pdf');
        }

        return response()->streamDownload(
            fn () => print view('reports.platform-chat-response-statistics', ['report' => $report])->render(),
            $filename.'.html',
            ['Content-Type' => 'text/html; charset=UTF-8'],
        );
    }

    private function report(): array
    {
        $month = preg_match('/^\d{4}-\d{2}$/', $this->month) === 1
            ? CarbonImmutable::createFromFormat('!Y-m-d', $this->month.'-01', CentralChatResponseStatistics::TIMEZONE)
            : CarbonImmutable::now(CentralChatResponseStatistics::TIMEZONE)->startOfMonth();

        return app(CentralChatResponseStatistics::class)->forMonth($month);
    }

    private function guardAccess(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    private function minutes(?int $seconds): string
    {
        return $seconds === null ? '' : number_format($seconds / 60, 1, ',', '.');
    }
}
