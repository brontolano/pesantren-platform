<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\PlatformOperationsSnapshot;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

final class PlatformServerController extends Controller
{
    public function __invoke(Request $request, PlatformOperationsSnapshot $snapshot): HttpResponse
    {
        $user = $request->user();

        abort_unless($user?->isPlatformSuperAdmin(), 403);

        $nextPage = base_path('frontend/central/out/platform/server/index.html');
        abort_unless(is_file($nextPage), 404);
        $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($nextPage));
        return response($html)->header('Cache-Control', 'private, no-store');
    }
}
