<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\CentralBlogAccess;
use App\Support\PlatformNavigation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformMenuSettingsController extends Controller
{
    public function index(Request $request): Response
    {
        $operator = $request->user();
        abort_unless($operator instanceof User && CentralBlogAccess::canEnterPanel($operator), 403);

        return Inertia::render('Platform/MenuSettings', [
            'operator' => PlatformNavigation::operator($operator),
            'navigation' => PlatformNavigation::items('menu-settings', $operator),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl($operator),
        ]);
    }
}
