<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\CentralBlogAccess;
use App\Support\PlatformNavigation;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformMenuSettingsController extends Controller
{
    public function index(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        $operator = $request->user();
        abort_unless($operator instanceof User && CentralBlogAccess::canEnterPanel($operator), 403);
        $page = base_path('frontend/central/out/platform/menu-settings/index.html');
        if (is_file($page) && ! $request->header('X-Inertia')) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }

        return Inertia::render('Platform/MenuSettings', [
            'operator' => PlatformNavigation::operator($operator),
            'navigation' => PlatformNavigation::items('menu-settings', $operator),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl($operator),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $operator=$request->user(); abort_unless($operator instanceof User && CentralBlogAccess::canEnterPanel($operator),403);
        return response()->json(['ok'=>true,'data'=>['operator'=>['id'=>$operator->getKey(),'name'=>$operator->name],'navigation'=>PlatformNavigation::items('menu-settings',$operator)]])->header('Cache-Control','private,no-store');
    }
}
