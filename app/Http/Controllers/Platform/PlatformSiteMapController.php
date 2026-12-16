<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PlatformNavigation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformSiteMapController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $navigation = PlatformNavigation::items('site-map', $user);
        abort_unless(count($navigation) > 1, 403);

        $groupLabels = [
            'utama' => 'Ruang kerja',
            'operasional' => 'Operasional',
            'komunikasi' => 'Komunikasi',
            'konten' => 'Konten',
            'akses' => 'Akses',
        ];
        $groups = collect($navigation)
            ->groupBy('group')
            ->map(fn ($items, string $key): array => [
                'key' => $key,
                'label' => $groupLabels[$key] ?? ucfirst($key),
                'items' => $items->values(),
            ])
            ->values();

        return Inertia::render('Platform/SiteMap', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => $navigation,
            'groups' => $groups,
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl($user),
        ]);
    }
}
