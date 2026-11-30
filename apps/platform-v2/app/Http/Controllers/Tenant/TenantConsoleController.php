<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class TenantConsoleController extends Controller
{
    public function dashboard(): View
    {
        $organization = app('current-organization');
        $modules = $organization->moduleEntitlements()
            ->with('module')
            ->get()
            ->pluck('module')
            ->filter(fn ($module) => $module && $module->available && $module->implemented)
            ->values();

        return view('tenant.dashboard', [
            'organization' => $organization,
            'admin' => request()->user('tenant'),
            'modules' => $modules,
        ]);
    }
}
