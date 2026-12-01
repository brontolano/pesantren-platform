<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\DonationRequest;
use App\Models\ModuleCatalogItem;
use App\Models\Organization;
use App\Models\PlatformOperator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PlatformInsightsController extends Controller
{
    public function metrics(): View
    {
        $start = now()->startOfDay()->subDays(29);
        $dailyTotals = AuditEvent::query()
            ->selectRaw('DATE(created_at) as activity_day, COUNT(*) as total')
            ->where('created_at', '>=', $start)
            ->groupBy('activity_day')
            ->pluck('total', 'activity_day');
        $activitySeries = [];

        for ($offset = 0; $offset < 30; $offset++) {
            $day = $start->copy()->addDays($offset);
            $date = $day->toDateString();
            $activitySeries[] = ['label' => $day->format('j M'), 'total' => (int) ($dailyTotals[$date] ?? 0)];
        }

        $setupStates = Organization::query()->select('setup_state', DB::raw('COUNT(*) as total'))->groupBy('setup_state')->pluck('total', 'setup_state');
        $serviceStates = Organization::query()->select('service_state', DB::raw('COUNT(*) as total'))->groupBy('service_state')->pluck('total', 'service_state');

        return view('platform.metrics', [
            'metrics' => [
                'organizations' => Organization::query()->count(),
                'active_organizations' => Organization::query()->where('service_state', 'active')->count(),
                'pending_setup' => (int) ($setupStates['pending'] ?? 0) + (int) ($setupStates['running'] ?? 0),
                'failed_setup' => (int) ($setupStates['failed'] ?? 0),
                'operators' => PlatformOperator::query()->where('is_active', true)->count(),
                'available_modules' => ModuleCatalogItem::query()->where('available', true)->where('implemented', true)->count(),
                'suspended_organizations' => (int) ($serviceStates['suspended'] ?? 0),
                'donations_30d' => (int) DonationRequest::query()->where('status', 'confirmed')->where('confirmed_at', '>=', $start)->sum('confirmed_amount'),
                'donations_confirmed_30d' => DonationRequest::query()->where('status', 'confirmed')->where('confirmed_at', '>=', $start)->count(),
                'donations_waiting' => DonationRequest::query()->whereIn('status', ['pending', 'reported'])->count(),
            ],
            'activitySeries' => $activitySeries,
            'auditTotal' => array_sum(array_column($activitySeries, 'total')),
        ]);
    }

    public function subscriptions(): RedirectResponse
    {
        return redirect()->route('platform.donations');
    }
}
