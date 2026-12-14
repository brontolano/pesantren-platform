<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\LogGangguan;
use App\Filament\Pages\PlatformAi;
use App\Filament\Pages\PlatformDomainWebsite;
use App\Filament\Pages\PlatformServer;
use App\Filament\Pages\SupportDesk;
use App\Filament\Resources\CentralChatConversations\CentralChatConversationResource;
use App\Filament\Resources\CentralArticles\CentralArticleResource;
use App\Filament\Resources\CentralMediaFiles\CentralMediaFileResource;
use App\Filament\Resources\PlatformInstitutionLeads\PlatformInstitutionLeadResource;
use App\Filament\Resources\PlatformBroadcasts\PlatformBroadcastResource;
use App\Filament\Resources\PlatformMaintenanceWindows\PlatformMaintenanceWindowResource;
use App\Filament\Resources\PlatformVisitSchedules\PlatformVisitScheduleResource;
use App\Filament\Resources\Tenants\TenantResource;
use App\Services\PlatformOperationsSnapshot;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;

class PlatformOverview extends Widget
{
    protected string $view = 'filament.widgets.platform-overview';

    // Keep the central dashboard useful when Livewire's lazy request is delayed
    // or unavailable; this snapshot makes only a small set of central queries.
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = -20;

    public string $calendarMonth;

    public string $metricRange = '24h';

    public function mount(): void
    {
        $this->calendarMonth = now()->format('Y-m');
    }

    public static function canView(): bool
    {
        return auth()->user()?->isPlatformSuperAdmin() ?? false;
    }

    public function previousCalendarMonth(): void
    {
        $this->calendarMonth = $this->calendarReference()->subMonth()->format('Y-m');
    }

    public function nextCalendarMonth(): void
    {
        $this->calendarMonth = $this->calendarReference()->addMonth()->format('Y-m');
    }

    public function currentCalendarMonth(): void
    {
        $this->calendarMonth = now()->format('Y-m');
    }

    public function setMetricRange(string $range): void
    {
        $this->metricRange = in_array($range, ['24h', '7d', '30d'], true) ? $range : '24h';
    }

    protected function calendarReference(): Carbon
    {
        try {
            return Carbon::createFromFormat('!Y-m', $this->calendarMonth)->startOfMonth();
        } catch (\Throwable) {
            return now()->startOfMonth();
        }
    }

    protected function getViewData(): array
    {
        $snapshot = app(PlatformOperationsSnapshot::class)->capture($this->calendarReference(), $this->metricRange);

        return [
            'snapshot' => $snapshot,
            'tenantsUrl' => TenantResource::getUrl('index'),
            'leadsUrl' => PlatformInstitutionLeadResource::getUrl('index'),
            'visitsUrl' => PlatformVisitScheduleResource::getUrl('index'),
            'leadStatusUrls' => collect(['new', 'processing', 'accepted', 'rejected'])
                ->mapWithKeys(fn (string $status): array => [$status => PlatformInstitutionLeadResource::getUrl('index', [
                    'tableFilters' => ['status' => ['value' => $status]],
                ])])
                ->all(),
            'visitStatusUrls' => collect(['waiting_contact', 'coordinating', 'scheduled'])
                ->mapWithKeys(fn (string $status): array => [$status => PlatformVisitScheduleResource::getUrl('index', [
                    'tableFilters' => ['status' => ['value' => $status]],
                ])])
                ->all(),
            'createTenantUrl' => TenantResource::getUrl('create'),
            'serverUrl' => PlatformServer::getUrl(),
            'aiUrl' => PlatformAi::getUrl(),
            'domainWebsiteUrl' => PlatformDomainWebsite::getUrl(),
            'broadcastUrl' => PlatformBroadcastResource::getUrl('index'),
            'blogUrl' => CentralArticleResource::getUrl('index'),
            'mediaUrl' => CentralMediaFileResource::getUrl('index'),
            'chatUrl' => CentralChatConversationResource::getUrl('index'),
            'maintenanceUrl' => PlatformMaintenanceWindowResource::getUrl('index'),
            'supportUrl' => SupportDesk::getUrl(),
            'logUrl' => LogGangguan::getUrl(),
        ];
    }
}
