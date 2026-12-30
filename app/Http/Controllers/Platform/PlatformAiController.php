<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Filament\Resources\CentralChatConversations\CentralChatConversationResource;
use App\Http\Controllers\Controller;
use App\Services\PlatformOperationsSnapshot;
use App\Support\PlatformNavigation;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\AI\Services\Gateway\AiRuntimeResolver;

final class PlatformAiController extends Controller
{
    public function __invoke(
        Request $request,
        PlatformOperationsSnapshot $snapshot,
        AiRuntimeResolver $runtimeResolver,
    ): Response|\Symfony\Component\HttpFoundation\Response {
        $user = $request->user();

        abort_unless($user?->isPlatformSuperAdmin(), 403);
        $page = base_path('frontend/central/out/platform/ai-platform/index.html');
        if (is_file($page) && ! $request->header('X-Inertia')) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }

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

    public function data(Request $request, PlatformOperationsSnapshot $snapshot, AiRuntimeResolver $runtimeResolver): JsonResponse
    {
        abort_unless($request->user()?->isPlatformSuperAdmin(), 403); $captured=$snapshot->capture();
        return response()->json(['ok'=>true,'data'=>['checked_at'=>$captured['checked_at']??now(),'ai_health'=>$captured['ai_health']??[],'runtime_status'=>$runtimeResolver->status()]])->header('Cache-Control','private, no-store');
    }
}
