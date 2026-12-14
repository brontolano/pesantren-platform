<?php

namespace App\Filament\Pages;

use App\Filament\Resources\CentralChatConversations\CentralChatConversationResource;
use App\Services\PlatformOperationsSnapshot;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Modules\AI\Services\Gateway\AiRuntimeResolver;

/**
 * DASH-01 — rincian kesehatan AI pusat.
 *
 * Tidak mengaktifkan provider atau mengarang metrik. Snapshot menjadi sumber
 * tunggal dan adapter yang belum disepakati tetap terlihat sebagai unknown.
 */
class PlatformAi extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationLabel = 'AI';

    protected static string|\UnitEnum|null $navigationGroup = 'AI Khadim Digital';

    protected static ?int $navigationSort = -1;

    protected static ?string $title = 'Kondisi AI Platform';

    protected static ?string $slug = 'ai-platform';

    protected string $view = 'filament.pages.platform-ai';

    public static function canAccess(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin'
            && (auth()->user()?->isPlatformSuperAdmin() ?? false);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    /** @return array<string, mixed> */
    public function getViewData(): array
    {
        $snapshot = app(PlatformOperationsSnapshot::class)->capture();

        return [
            'aiHealth' => $snapshot['ai_health'] ?? [],
            'checkedAt' => $snapshot['checked_at'] ?? now(),
            'chatUrl' => CentralChatConversationResource::getUrl('index'),
            'runtimeStatus' => app(AiRuntimeResolver::class)->status(),
        ];
    }
}
