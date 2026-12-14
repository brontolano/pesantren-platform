<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Filament\Resources\CentralChatConversations\CentralChatConversationResource;
use App\Http\Controllers\Controller;
use App\Services\PlatformOperationsSnapshot;
use App\Support\PlatformNavigation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\AI\Services\Gateway\AiRuntimeResolver;

final class PlatformAiController extends Controller
{
    public function __invoke(
        Request $request,
        PlatformOperationsSnapshot $snapshot,
        AiRuntimeResolver $runtimeResolver,
    ): Response {
        $user = $request->user();

        abort_unless($user?->isPlatformSuperAdmin(), 403);

        $captured = $snapshot->capture();

        return Inertia::render('Platform/AI', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('ai'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'chatUrl' => CentralChatConversationResource::getUrl('index'),
            'providerConfigUrl' => url('/platform/platform-ai-provider-configs'),
            'checkedAt' => $captured['checked_at'] ?? now(),
            'aiHealth' => $captured['ai_health'] ?? [],
            'runtimeStatus' => $runtimeResolver->status(),
        ]);
    }
}
